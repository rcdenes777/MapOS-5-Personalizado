# MOD-RET / MOD-GAR — Retornos, avaliação e execução de garantia

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [Trifase_retorno_model](../../application/models/Trifase_retorno_model.php#L61-L315), [Trifase_garantia_model](../../application/models/Trifase_garantia_model.php), [helper de retorno](../../application/helpers/trifase_retorno_helper.php), [controller](../../application/controllers/Trifase_retornos.php). [Dados físicos](banco/OPERACOES.md). Não pressupor que a flag TRIFASE_RETORNOS_ENABLED esteja ativa; default false.

## Retorno e referência

| ID | Regra observada | Fonte |
|---|---|---|
| RET-001 | Origem raiz = origem_id do vínculo anterior ou a própria OS anterior; exige raiz e anterior Finalizado, mesma linhagem física (inclui substituta) e mesmo cliente. | referencia L61–96 |
| RET-002 | Unidade física atual deve pertencer ao cliente da origem; conclusão real da raiz via atendimento ou garantia_inicio da obrigação. Prazo capturado da conclusão ou garantia da origem. Sem data real, recusa. | referencia L76–96 |
| RET-003 | Vencimento = data de conclusão + prazo se >0; senão null. Não recusa por prazo expirado; cobertura é avaliação separada. | referencia, avaliar |
| RET-004 | Criar com defeito obrigatório, itens recebidos/estado opcionais, cada texto até 10000 chars e 60000 bytes; operador positivo, whitelist, chave 16–64. | criar L105–117, texto |
| RET-005 | Trava raiz, anterior quando diferente, unidade em mysqli; replay idêntico retorna OS, conflito recusa. Revalidar referência; uma unidade não pode ter retorno ativo (status não Finalizado/Cancelado). | criar L118–141 |
| RET-006 | Nova OS Aberto, garantia 0, faturado 0, dataInicial hoje, dataFinal null; cliente da origem, técnico operador, defeito escapado; laudo e observações vazios. | criar L142–148 |
| RET-007 | Reusar unidade, novo retrato de entrada; registrar raiz/anterior, prazo/data/vencimento da origem e autoria; tudo dentro da transação. | criar L149–164 |
| RET-008 | Avaliação cobertura avaliacao/coberto/nao_coberto; diagnóstico obrigatório fora de avaliacao; solução não pode ser escolhida em avaliacao. Validar versão anterior e impedir alteração após solução executada. | avaliar L167–196 |
| RET-009 | Custo interno declarado 0..999999999 centavos e tempo 0..100000 min, não ambos zero; não cria lançamento financeiro. | custo L199–212 |
| RET-010 | Correção de custo referencia evento da mesma OS ainda não corrigido; registra valores originais com tipo corrigir_custo; resumo subtrai, preserva original. | corrigirCusto L214–232, custos L239–249 |
| RET-011 | Alterações de avaliação/custo usam trava OS, exigem vínculo e não Cancelado; replay por chave/hash. | alterar L251–264, reenvio |

Soluções de trifaseRetornoSolucoes: vazio (ainda não definida), reparo_sem_cobranca, novo_orcamento, troca, devolucao_valor. O model não estabelece que cobertura coberto exija sempre reparo gratuito; as condições efetivas devem ser lidas por solução. Não inventar decisão comercial.

## Operações de garantia

| ID | Regra observada | Fonte |
|---|---|---|
| GAR-001 | Troca/reembolso exigem avaliação vigente com solução correspondente e cobertura diferente de avaliacao; bloquear OS Finalizado/Cancelado, obrigação própria, entrega ativa ou orçamento ativo. | disponivel/avaliacaoExigida L198–223 |
| GAR-002 | Troca exige estoque/externa, destino retida_assistencia/devolvida_cliente, motivo e ao menos selo/série/IMEI. | trocar L41–57 |
| GAR-003 | Travar unidade antiga, recusar substituída/solução executada ou outra OS aberta dessa unidade. | trocar L58–73 |
| GAR-004 | Validar catálogo, selo único normalizado. Estoque: baixar exatamente 1, custo compra atual ou null. Externa: nenhum movimento de estoque, custo opcional. | trocar L74–109 |
| GAR-005 | Nova unidade do mesmo cliente; preservar antiga e retrato de entrada, gravar evento e relação antiga/nova com identificação da substituta e custo. | trocar L110–117 |
| GAR-006 | Reembolso parcial/total: valor int 0..999999999 (zero só total), data/forma/referência/motivo obrigatórios; forma Pix, Dinheiro, Cartão de Crédito, Cartão de Débito, Transferência; data real não futura. | reembolsar L120–135 |
| GAR-007 | Revalidar hash financeiro de total/recebido/saldo/reembolsado/abatimento; valor <= recebido líquido; total exige exatamente recebido líquido, data não anterior ao último evento financeiro da origem. | reembolsar L136–156 |
| GAR-008 | Crédito = valor reembolsado no parcial ou total líquido da obrigação no total, deve ser >0. Gravar evento, despesa, projeção e reembolso; baixar despesa só quando valor >0; sincronizar saldo origem. | reembolsar L157–171 |
| GAR-009 | Correção de reembolso ativo da mesma OS exige motivo; evento corretivo, cancelado_id, desativar projeção e desbaixar despesa, sincronizar saldo; não apagar registro nem transferir dinheiro automaticamente. | corrigirReembolso L175–196 |
| GAR-010 | Trava raiz e retorno, recusa Cancelado, commit/rollback de ambos; replay exato por chave/hash, conflito recusa. | transacao L224–250, reenvio L275 |
| GAR-011 | Novo orçamento em retorno exige avaliação de novo_orcamento sem solução executada; evento orcamento refere versão e é chamado sob trava do publicador. | registrarOrcamento L34–39 |

Exemplo sintético: obrigação líquida de R$ 100, recebido R$ 40. Encerramento total registra devolução R$ 40 e crédito R$ 100; não registrar dívida residual de R$ 60. Se recebido líquido zero, total permite valor zero e crédito positivo; despesa não baixada e projeção inativa. Essas operações registram fatos; nenhuma transferência bancária é feita pelo model examinado.

```mermaid
flowchart TD
 A[Origem e anterior finalizadas] --> B[Retorno Aberto]
 B --> C[Avaliacao versionada]
 C --> D{Solucao vigente}
 D --> E[Reparo sem cobranca]
 D --> F[Novo orcamento]
 D --> G[Troca]
 D --> H[Devolucao de valor]
 G --> I[Nova unidade e evento]
 H --> J[Credito e despesa registrada]
 I --> K[Conclusao tecnica]
 J --> K
 E --> K
 F --> K
```

Diagrama conceitual; não implica transição automática ou aprovação de orçamento. A conclusão técnica possui próprias barreiras em [atendimento](ATENDIMENTO_ENTREGA.md).

## Contratos de acesso

Prefixo trifase_retornos. novo/{origem} GET/HEAD/POST exige vOs+aOs+eOs; visualizar/{id} GET/HEAD vOs. Ações abaixo POST, confirmar='1'; operador da sessão.

| Ação | Permissões cumulativas | Entradas principais do model |
|---|---|---|
| avaliar | vOs,eOs | cobertura,diagnostico,solucao,motivo,anterior,operacao |
| custo/corrigirCusto | vOs,eOs,vCustoInterno,eCustoInterno | custo/tempo/descrição ou evento/motivo, operação; nomes de todos campos HTTP ainda a conferir |
| trocar | vOs,eOs,vProduto,trocarGarantia | origem, produto_id,modelo_id,tipo,marca,modelo,selo,serie,imei,destino_antiga,custo_externo,motivo,avaliacao,operacao; custo externo exige autorização específica |
| reembolsar | vOs,eOs,vLancamento,reembolsarGarantia | modo,valor_c,data,forma,referencia,motivo,avaliacao,financeiro_hash,operacao (valor_c convertido pelo controller) |
| corrigirReembolso | vOs,eOs,vLancamento,reembolsarGarantia,estornarRecebimento | reembolso,motivo,operacao |

Os campos da tabela distinguem argumentos do model de campos POST; não constituem OpenAPI. Conferir o formulário e nomes de conversão antes de integração.

## Semântica dos dados

| Tabela/campo | Significado comprovado |
|---|---|
| trifase_garantia_retornos.os_id/origem_id/anterior_id | novo atendimento, raiz de garantia, atendimento imediatamente anterior |
| equipamento_id/cliente_id | unidade física da entrada, cliente da raiz; cliente_id sem FK física no snapshot |
| conclusao_origem/prazo_origem/vencimento_origem | referência congelada da garantia original, não recalcular a partir de dataFinal do retorno |
| usuario_id/criado_em/operacao/payload_hash | operador, instante e identidade idempotente |
| trifase_garantia_eventos.os_id/tipo | vínculo ao retorno, avaliar/custo/corrigir_custo |
| cobertura/diagnostico/solucao/motivo | avaliação técnica, solução selecionada ou descrição de custo |
| valor_c/minutos | custo interno declarado e tempo; correção registra valores positivos, projeção subtrai |
| referencia_id | evento de custo corrigido |
| id/usuario_id/criado_em/operacao/payload_hash | identidade e trilha |
| trifase_garantia_operacoes.os_id/origem_id/avaliacao_id | retorno, raiz, avaliação autorizadora |
| tipo/dados | orcamento/troca/reembolso/corrigir_reembolso e JSON do contexto |
| id/usuario_id/criado_em/operacao/payload_hash | identidade e trilha |
| trifase_garantia_trocas.os_id/origem_id/evento_id | retorno, raiz (relação lógica), evento de execução |
| antiga_id/nova_id/produto_id | unidades substituída/substituta, produto baixado se estoque |
| identificacao/destino_antiga/custo_c | retrato JSON da substituta, destino declarado, custo interno nullable |
| trifase_garantia_reembolsos.os_id/origem_id/evento_id | retorno, raiz (lógica), operação |
| valor_c/credito_c/modo | dinheiro devolvido, abatimento de obrigação, parcial/total |
| data_evento/forma/referencia/motivo | fato financeiro declarado e justificativa |
| despesa_id/cancelado_id | lançamento projetado e operação corretiva nullable |

Campos id de trocas/reembolsos são identidades físicas auto-increment no esquema. Relacionamentos físicos e colunas: [dicionário](banco/OPERACOES.md). Não tratar origem_id de trocas/reembolsos como FK instalada; a origem é escrita pelo model.

## Testes existentes localizados

| Requisitos | Teste |
|---|---|
| RET-006/007 | [testNovaOsReutilizaUnidadeSemCopiarLaudoValoresOuAlterarOrigem](../../tests/Unit/TrifaseRetornoTest.php#L56) |
| RET-008 | [testAvaliacaoVersionadaNaoReembolsaENaoAceitaRevisaoConcorrente](../../tests/Unit/TrifaseRetornoTest.php#L81) |
| RET-009/010 | [testCustosDeclaradosIdempotentesECorrecaoPreservaOriginal](../../tests/Unit/TrifaseRetornoTest.php#L100) |
| RET-001–003 | [testNovoRetornoMantemOrigemEPrazoMesmoDepoisDeFinalizarAnterior](../../tests/Unit/TrifaseRetornoTest.php#L115), [testPrazoExpiradoNaoDefineCoberturaEOrigemComRetornoNaoReabre](../../tests/Unit/TrifaseRetornoTest.php#L184) |
| RET-007 | [testFalhaDepoisDeCriarOsEVinculoReverteTudo](../../tests/Unit/TrifaseRetornoTest.php#L168) |
| GAR-007/008 | [testParcialETotalPreservamOriginalECaixaEAbatemSemNovaDivida](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L83), [testTotalExigeExatamenteRecebidoLiquido](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L209), [testEncerramentoSemDinheiroADevolverCancelaSaldoSemDespesaAtiva](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L215) |
| GAR-004/005 | [testTrocaExternaPreservaEntradaPrazoEFinanceiroERetornoDaSubstituta](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L147), [testTrocaEstoqueBaixaUmaUnidadeECapturaCustoSemCobrar](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L167), [testTrocaSemEstoqueReverteTudo](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L176) |
| GAR-009 | [testCorrecoesDeParcialETotalRecompoemFinanceiroSemApagarHistorico](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L227) |
| GAR-007 | [testFinanceiroMudouRecusaFormularioAntigoSemSaidaDeCaixa](../../tests/Unit/TrifaseGarantiaOperacoesTest.php#L196) |

Nomes localizados; asserts e execução não homologados nesta auditoria. Pendências: anexos de origem, caminhos de avaliação/solução na UI, autorização exata por campo, concorrência real, compatibilidade flags/legado e integridade das projeções financeiras.
