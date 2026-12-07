# MOD-FIN — Obrigação financeira e recebimento da OS

**Baseline:** d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. **Escopo:** formalização, recebimento, resumo e contrato de ações do controller; estorno/retificação/legado/cancelamento financeiro são complementados em [FIN-COR](FINANCEIRO_CORRECOES.md), com validação residual. Fonte: [controller](../../application/controllers/Trifase_financeiro.php), [model](../../application/models/Trifase_financeiro_model.php), [helper garantia](../../application/helpers/trifase_garantia_helper.php).

## Atores e fronteiras

A equipe autorizada registra fatos financeiros; o cliente recebe projeção limitada. Valores em centavos na obrigação/eventos. O lançamento nativo não deve ser somado ao evento como outra receita. O contrato da formalização altera faturado/lancamento da OS, não status técnico. Não inferir pagamento pela existência de obrigação.

| ID | Requisito observado | Aceitação e exceções | Referência de implementação |
| --- | --- | --- | --- |
| FIN-001 | Formalização calculada no servidor | Totais da OS bloqueada; cobrança externa recusa | Trifase_financeiro::formalizar; model::formalizarCalculado |
| FIN-002 | Restringir valores e duplicidade | Operador >0, bruto 1..999999999 centavos, desconto >=0 e menor que bruto, data válida; rejeitar faturado, Faturado, Cancelado, obrigação existente | model::formalizarBloqueada |
| FIN-003 | Faturamento de retorno em garantia | Quando operações de garantia habilitadas e retorno existente, avaliação novo_orcamento, versão ativa aprovada, hash vigente e valor líquido coincide | model::formalizarBloqueada |
| FIN-004 | Projetar obrigação para financeiro nativo | Criar lançamento principal, obrigação, projeção ativa e atualizar os.faturado=1/os.lancamento; devolver resumo | model::formalizarBloqueada |
| FIN-005 | Receber valor real positivo | Data válida; operador >0; valor positivo e <= saldo; forma permitida; obrigação existente | model::receber |
| FIN-006 | Idempotência financeira | Chave 16–64 [a-zA-Z0-9_-], hash inclui OS, tipo, valor, data, forma, operador; chave idêntica devolve evento existente, hash diferente recusa | model::receber, repeticao |
| FIN-007 | Rateio do desconto | Parcela usa desconto restante, proporcional ao saldo anterior; última parcela recebe resíduo integral | model::receber |
| FIN-008 | Cancelada não aceita recebimento indiscriminado | Se Cancelado, exigir cancelamentoAdmiteRecebimento | model::receber |
| FIN-009 | Resumo econômico | Somar receber, subtrair estornar, computar devolução de cancelamento separadamente, aplicar créditos de garantia | model::resumo; trifaseGarantiaResumo |
| FIN-010 | Projeção do cliente | total_c, pago_c, saldo_c, situacao, situacao_variant; não expor registro interno inteiro | model::projecaoCliente, resumosCliente |
| FIN-011 | Correção não movimenta banco automaticamente | Estorno registra correção e recompõe saldo; mensagem explícita de nenhum reembolso bancário | Trifase_financeiro::estornar |
| FIN-012 | Proteção de mutações | POST, permissões por operação, identificação de OS e operador; recusa 405/403; erro domínio 422/runtime 500 | Trifase_financeiro::postOrdem, executar |

## Contratos HTTP verificados

Prefixo `trifase_financeiro/{acao}/{id}`. Mutações abaixo exigem POST e sessão interna. Permissões cumulativas.

| Ação | Permissões | Campos POST lidos |
| --- | --- | --- |
| formalizar | vOs, vLancamento, eOs, aLancamento | vencimento; cálculo obtido da OS sob trava, não dos valores POST |
| receber | vOs, vLancamento, aLancamento | valor, data, forma, operacao |
| estornar | vOs, vLancamento, estornarRecebimento | evento_id inteiro positivo, motivo, data, operacao |
| retificar | vOs, vLancamento, retificarFinanceiroCancelado | evento_id inteiro positivo, tipo_retificacao, motivo, data, operacao |

Recebimento: valor passa por valorDecimal e regex decimal com até duas casas e comprimento até 12; convertido por financeiroCentavos. Formas aceitas pelo model: Pix, Dinheiro, Cartão de Crédito, Cartão de Débito, Transferência. A data é validada por dataValida (calendário/formato; restrições adicionais por ação, ver FIN-COR). Sucesso usa flash e redirect ao visualizar, ou resposta piloto. DomainException: página/resposta piloto com 422 e erro; RuntimeException: 500 e mensagem genérica para conferir histórico antes de repetir.

As demais ações estão no [catálogo](CATALOGO_ROTAS.md). Não tratar as permissões estáticas como descrição integral de suas condições.

## Cálculo e fluxo

Sejam B bruto, D desconto, T = B−D, R = soma(receber)−soma(estornar), A = abatimento_garantia_c e V = reembolsado_c (inclui eventos devolver de cancelamento). O helper retorna total = T−A, recebido líquido = R−V, saldo = total−recebido líquido. Sem créditos: Quitado se R=T, Pendente se R=0, senão Parcialmente pago. Com créditos: se total líquido=0 e abatimento>0, Reembolsado quando reembolso>0, senão Encerrado por garantia; caso contrário Pendente quando retido=0, Quitado quando retido=total líquido, senão Parcialmente pago.

Projeção de cliente: Quitado com total zero vira Sem cobrança; Pendente → Em aberto/warning; Parcialmente pago → Parcialmente paga/warning; Quitado → Quitada/success; Reembolsado → Reembolsada/info; Encerrado por garantia → Encerrada por garantia/info. Demais mantêm neutral. Não calcular saldo a partir de status visual.

### Exemplo sintético de rateio (derivado do algoritmo)

Bruto 10000 centavos, desconto 1000, total 9000. Recebimento de 3000: parcela de desconto intdiv(1000×3000,9000)=333, lançamento bruto 3333. Saldo 6000, desconto restante 667. Recebimento final 6000: parcela 667, lançamento bruto 6667. Soma de descontos = 1000, recebimentos líquidos = 9000. Nenhum arredondamento de parcela anterior é reescrito.

```mermaid
flowchart TD
 A[Receber: validar data valor forma] --> B[Transacao OS]
 B --> C{Chave existente?}
 C -- Mesmo hash --> D[Retornar evento e resumo]
 C -- Outro hash --> E[Recusar]
 C -- Nova --> F{Obrigacao e saldo validos?}
 F -- Nao --> E
 F -- Sim --> G[Ratear desconto restante]
 G --> H[Gravar lancamento e evento]
 H --> I[Atualizar projecao saldoNativo]
 I --> J[Resumo e commit]
```

## Persistência — criação das tabelas

Fonte [migration 20261031120000](../../application/database/migrations/20261031120000_trifase_financeiro_lab.php). Não equivale ao schema final; migrations posteriores adicionam proteções e campos.

| Tabela | Colunas declaradas |
| --- | --- |
| trifase_financeiro_obrigacoes | os_id INT PK; bruto_c INT; desconto_c INT; vencimento DATE; principal_id INT unique declarado; usuario_id INT |
| trifase_financeiro_eventos | id INT auto_increment PK; os_id INT; tipo VARCHAR(16); referencia_id INT NULL unique declarado; valor_c INT; desconto_c INT; data_evento DATE; forma VARCHAR(64); lancamento_id INT NULL unique declarado; usuario_id INT; motivo VARCHAR(500) NULL; operacao VARCHAR(64) unique declarado; payload_hash CHAR(64) |
| trifase_financeiro_projecoes | lancamento_id INT PK; os_id INT; ativo INT DEFAULT 1 |

A migration inicial não declara FKs explicitamente; verificar as migrations de integridade e índices físicos. Seu down lança RuntimeException. Não executar reversão destrutiva por conveniência.

## Casos de aceite derivados (não executados nesta auditoria)

| ID | Cenário | Oráculo |
| --- | --- | --- |
| FIN-T01 | Total zero, desconto igual ao bruto, OS cancelada/faturada, cobrança externa | Recusa sem obrigação/lançamento duplicado |
| FIN-T02 | Formalização autorizada | Uma obrigação/projeção; status técnico preservado |
| FIN-T03 | Parcial e última parcela com resíduo | Descontos somam original; saldo e projeções consistentes |
| FIN-T04 | Valor > saldo ou forma inválida | Nenhuma mutação |
| FIN-T05 | Replay exato e chave conflitante | Mesmo evento ou recusa, sem dupla receita |
| FIN-T06 | Duas tentativas concorrentes de receber saldo restante | Invariante de saldo; sem pagamento acima do total |
| FIN-T07 | Cancelada com/sem saldo autorizado | Recebimento só na condição específica |
| FIN-T08 | Estorno, crédito e devolução | Histórico preservado, resumo líquido correto; não realizar transferência real |
| FIN-T09 | Retorno sem orçamento vigente aprovado | Formalização recusada |

Localizados [TrifaseFinanceiroMysql.php](../../tests/Integration/TrifaseFinanceiroMysql.php), [FinanceiroOrdensTest.php](../../tests/Unit/FinanceiroOrdensTest.php), [PortalFinanceiroDisponibilidadeTest.php](../../tests/Unit/PortalFinanceiroDisponibilidadeTest.php). Mapear métodos/asserts e executar em laboratório antes de indicar PASS. Completar estorno, retificação, acerto de cancelamento, legado, projeções de saldo e controles de edição em outro recorte de auditoria.

Revisão S01: resumo L263–279 agrega devolução de cancelamento em reembolsado_c junto aos créditos de garantia; total da obrigação pode ter sido retificado no acerto. total_original_c, quando presente, é o total anterior ao abatimento de garantia do cálculo atual, não prova do valor histórico originalmente faturado. Não usar recebido_original_c como soma bruta de todas as entradas: o argumento recebido já desconta estornos. Ver [SEM-REV](REVISAO_SEMANTICA_INTEGRAL.md).

## Evidência focal de conciliação e fechamento — DSH-092 (06/12/2026)

Candidato `d80976f8db089db48e2077cec78b3b364a0a4aab`. Recibo `dsh/MAPOS-DSH-092/RECIBO-JORNADA-FECHAMENTO.md`, consolidação [ACHADOS](ACHADOS_REVISAO.md). Em OS sintética, obrigação 15000c bruto − 1500c desconto = 13500c líquido. Dois recebimentos 5000c + 8500c, projeções pagas correspondentes; projeção anterior inativa/zerada, ausente da listagem. UI nativa: receitas 13500c, recebido 13500c, pendente 0, despesas 0, descontos 1500c. Oráculo nativo 9 PASS reportados, fonte global exclusiva da fixture, manifesto focal 14/14; revisão independente limitada.

Fechamento observado: Aberto → Em Andamento → Finalizado; conclusão 06/12/2026 distinta da previsão 20/12/2026, garantia 90 dias até 06/03/2027; entrega ativa vinculada e comprovante acessível. Após fechar/entregar, valor recebido e datas preservados, saldo zero, sem repetir pagamentos. Não confundir confirmação da entrega com nova liquidação; não duplicar projeção e evento como duas receitas. Para a evidência de publicação/aprovação sem efeito financeiro ver [Orçamento](ORCAMENTO_PUBLICACAO.md). São ensaios separados, não uma única jornada contínua.

V-LAB focal reportado no recibo e consolidação, não homologação de toda regra financeira. Sem prova de autenticação/CSRF/replay, concorrência, estorno/cancelamento em todos os ramos, gateway ou guardas negativas. Manter FIN-T01..09 e outros cenários nos respectivos recortes, sem marcar todos PASS. Nenhum novo teste executado pelo autor desta atualização.

### Complemento de evidência de modelos e recebimento pela UI — DSH-085/086/091

Mesmo candidato d80976f8. DSH-085 complemento: obrigação 55001c − 5001c = 50000c; recebimentos 20000c e 30000c levam saldo 30000c→0; estorno ordinário da entrada restaura saldo 20000c e recebido 30000c, três eventos preservados e duas linhas nativas após estorno. 19/19 checks em modelos/MySQL reportados; RC final não persistido no log, sem composição de itens, HTTP, repetição ou concorrência. DSH-086 comprova composição e formalização calculada na fixture de 13500c (ver [Itens](ITENS_CATALOGO.md)); não misturar valores dos ensaios. DSH-091 comprova na UI formalização, entrada 5000c (saldo 8500c) e restante 8500c (saldo zero), status técnico permanece Aberto. A ressalva de agregação nativa sem duplicação da 091 foi suprida para a fixture da 092, não para todos os filtros/períodos. Recibos respectivos em `dsh/MAPOS-DSH-085/RECIBO-COMPLEMENTO.md`, `086/RECIBO-COMPOSICAO-COMERCIAL.md` e `091/RECIBO-JORNADA-FINANCEIRA.md`. Não repetir o recorte ordinário apenas para documentação, nem declarar todos FIN-T como PASS.
