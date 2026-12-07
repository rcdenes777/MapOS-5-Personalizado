# MOD-CAN — Cancelamento, conferência técnica e acerto financeiro

**Baseline:** d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Fonte primária: [Trifase_cancelamentos.php](../../application/controllers/Trifase_cancelamentos.php), [Trifase_cancelamento_model.php](../../application/models/Trifase_cancelamento_model.php). Estado: leitura estática dos fluxos principais; não é execução de teste.

## Requisitos funcionais

| ID | Regra observada | Critério de aceite | Método |
| --- | --- | --- | --- |
| CAN-001 | Solicitação sem cancelar imediatamente | origem cliente/assistencia, motivo até 2000, cliente real da OS quando origem cliente, sem pendência duplicada, sem bloqueios; gravar solicitar | solicitar |
| CAN-002 | Retirar pedido sem apagar história | Pedido vigente e motivo; evento retirar conserva histórico, não repõe itens nem reverte movimentos já realizados | retirar L177–183, pedido L465–472 |
| CAN-003 | Destino de itens sob conferência | Item pertence à OS e pedido; produto/servico; consumo somente de produto e motivo; quantidade inteira positiva opcional somente de produto | retirarItem |
| CAN-004 | Retirada parcial | Quantidade não excede disponível; atualizar restante ou excluir linha se zero, preservar rateio/desconto | retirarItem |
| CAN-005 | Não devolver estoque sem baixa comprovada | Para peça sem perda, devolvida=processada apenas quando saldoBaixaDaLinha >= quantidade disponível da linha; senão conciliação sem entrada; consumo/perda não devolve saldo | retirarItem, Trifase_estoque_model::saldoBaixaDaLinha |
| CAN-006 | Conferência técnica separada | Hash técnico atual, nenhuma peça restante, confirmação de peças e serviços; não aceitar campo financeiro_conferido | conferirTecnica |
| CAN-007 | Invalidar conferência alterada | Hash técnico inclui OS/status e IDs/quantidades de peças e serviços, não preços; evento técnico do mesmo pedido deve corresponder | hashTecnico, tecnicaValida |
| CAN-008 | Confirmar com estado atual | Hash integral de conferência, técnica válida, bloqueios vazios, financeiro_conferido e confirmar exatamente '1' | confirmar |
| CAN-009 | Acerto consistente | Devido 0..999999999 centavos, desconto 0..devido, devolver/receber conforme cálculo; exigir confirmação e observação quando houver acerto | calcularAcerto, confirmar |
| CAN-010 | Devolução declarada | Exatamente valor calculado, data, forma, referência; sem valor indevido quando não há devolução | confirmar |
| CAN-011 | Encerrar atomicamente | Registrar acerto, evento confirmar com técnico e operador, os_historico e status Cancelado; falha reverte | confirmar, executar |
| CAN-012 | Operação idempotente | Operador positivo, chave 16–64; hash inclui OS, operador e dados; mesma chave/hash retorna evento; conflito recusa | executar |
| CAN-013 | Simulação não grava eventos | confirmar com simular='1' retorna página | controller::mutacao |

## Bloqueios efetivos

`conferencia` lê peças e serviços ordenados; computa resumo financeiro e bloqueios. Recusa encerramentos Cancelado, Faturado legado, Finalizado; financeiro gerido sem projeção; faturamento ou lançamento anterior não conciliado; lançamentos nativos de fatura sem projeção válida; eventos financeiros sem obrigação; cobrança associada; conclusão técnica registrada; entrega ativa; retorno derivado ou solução de garantia executada. **Uma obrigação financeira gerida com projeção válida não é por si só um bloqueio**, pois o acerto financeiro está implementado. Não reutilizar um requisito antigo de cancelamento sem acerto.

Hash integral: SHA256 do JSON com os, status, pecas, servicos, financeiro, bloqueios. Hash técnico: SHA256 do JSON com OS, status, tuplas de ID/item/quantidade de peças e serviços. Não substituir um hash pelo outro.

## Interfaces e autorização

Permissões cumulativas conforme código e mapa. Prefixo `trifase_cancelamentos`; argumento id da OS.

| Endpoint | Verbo | Permissões | Campos POST |
| --- | --- | --- | --- |
| visualizar | leitura (verificação própria de método no controller) | vOs | — |
| solicitar | POST | vOs, eOs | origem, motivo, operacao |
| retirar | POST | vOs, eOs | pedido_id, motivo, operacao |
| retirar_item | POST | vOs, eOs | pedido_id, idItem, tipo_item, conferido='1', quantidade opcional, consumida opcional='1', motivo_perda, operacao |
| tecnica | POST | vOs, eOs | pedido_id, operacao, hash_tecnico, pecas_nao_utilizadas, servicos_nao_executados, servicos_executados, observacoes_tecnicas; financeiro_conferido se presente é recusado pelo model |
| confirmar | POST | vOs, eOs, vLancamento, eLancamento | pedido_id, operacao, hash, financeiro_conferido, confirmar, conferencia, valor_devido, desconto, acerto_confirmado, valor_devolucao, data_devolucao, forma_devolucao, referencia_devolucao; simular opcional |

ID de pedido/item deve ser inteiro positivo. Sucesso das mutações gerais redireciona para visualizar, erro de domínio 422, erro runtime 500. retirar_item responde JSON result boolean e message em falha; não POST 405. Permissão insuficiente 403 no controller (barreira MY_Controller pode redirecionar antes). Não incluir parâmetros de finanças na ação técnica.

## Fluxo e condições de mudança

```mermaid
flowchart TD
 A[OS elegivel] --> B[Solicitacao registrada]
 B --> C{Pedido retirado?}
 C -- Sim --> D[Evento retirar / OS preservada]
 C -- Nao --> E[Conferir destino de itens]
 E --> F{Pecas restantes?}
 F -- Sim --> E
 F -- Nao --> G[Conferencia tecnica]
 G --> H{Hash e tecnico vigentes?}
 H -- Nao --> E
 H -- Sim --> I[Conferencia financeira]
 I --> J{Acerto e bloqueios validos?}
 J -- Nao --> I
 J -- Sim --> K[Registrar acerto / evento / historico / Cancelado]
```

Conferência técnica não exige acesso financeiro. Preço alterado sozinho não invalida hash técnico, mas pode alterar hash integral para confirmação. O financeiro só é liberado com zero peças vinculadas e serviços atuais conferidos. A retirada de peça pode já ter alterado o estoque; confirmar não repete retirada de itens.

### Algoritmo de retirada parcial

disponivel = quantidade atual; processada = quantidade solicitada ou toda disponível; restante = disponivel−processada. Para produto, exigir 0 < processada <= disponivel. Se baixa comprovada para toda a linha e não perda, devolver processada; se não, conciliar sem entrada. Se saldoBaixa > 0, chamar movimentar com tipo os_consumo/os_devolucao/os_conciliacao, referência OS e item. Perda pode capturar último custo_unitario_c conhecido. Para restante positivo, recalcular subtotal/desconto e atualizar a linha; restante zero exclui. Rateio de subtotal usa divisão inteira e resíduo; desconto percentual é recalculado, desconto real ajustado. Serviço é retirado integralmente (quantidade parcial não aceita); o retrato conserva quantidade original inclusive fracionária, conforme teste focal abaixo. Se sem financeiro, limpar desconto global da OS. Gravar retrato e evento. A transação deve reverter estoque e linha em falha. Revisar helper de estoque para garantir semântica física completa de saldoBaixa.

### Acerto financeiro

L = devido−desconto. R = recebido líquido já retido. Devolver = max(0,R−L), receber = max(0,L−R). Resultado a_devolver/a_receber/sem_pendencias. Recebido bruto e já devolvido são informativos e não devem ser somados de novo.

| Exemplo sintético | Devido | Desconto | Retido | Resultado |
| --- | ---: | ---: | ---: | --- |
| A | R$ 100 | R$ 0 | R$ 150 | devolver R$ 50 |
| B | R$ 120 | R$ 20 | R$ 50 | receber R$ 50 |
| C | R$ 100 | R$ 10 | R$ 90 | sem pendências |

Se existe financeiro ou devido/desconto >0, exigir acerto_confirmado e observação de conferência, chamar financeiro::acertarCancelamento na mesma transação. Data, forma e referência obrigatórias se devolver >0. Sem acerto, observação pode ficar vazia. Não confundir o cálculo/registro com execução automática de transferência.

## Persistência

Fonte [migration 20261104010000](../../application/database/migrations/20261104010000_trifase_cancelamentos.php).

| Coluna | Definição na criação |
| --- | --- |
| id | INT auto_increment PK |
| os_id | INT, índice, FK mysqli tf_cancelamento_os → os.idOs RESTRICT/RESTRICT |
| tipo | VARCHAR(16) |
| pedido_id | INT NULL |
| solicitante | VARCHAR(160) |
| motivo | TEXT |
| retrato | TEXT (JSON do evento) |
| usuario_id | INT |
| criado_em | DATETIME |
| operacao | VARCHAR(64), unique declarado |
| payload_hash | CHAR(64) |

Down lança erro para preservar histórico. Verificar índice físico de operacao no schema final. `executar` usa Trifase_os_lock; replay válido retorna antes de ação; commit/rollback unitários. Entidades afetadas: trifase_cancelamentos, produtos_os/servicos_os, os, os_historico e, quando autorizado, estoque e financeiro.

## Testes rastreáveis localizados

Fonte [TrifaseCancelamentoTest.php](../../tests/Unit/TrifaseCancelamentoTest.php). Métodos existentes confirmados pelo nome; asserts e execução ainda pendentes.

| Regras | Método de teste |
| --- | --- |
| CAN-001 | testOrigemDoClienteUsaCadastroDaOsEAssisteciaFicaSeparadaDoOperador |
| CAN-005/006/008 | testPedidoTecnicaEFinanceiroSeparadosSemSegundaDevolucao |
| CAN-006 | testEtapaTecnicaNaoLiberaComPecasPendenciasOuCampoFinanceiroForjado |
| CAN-007 | testMudancaDosItensInvalidaTecnicaSemDependerDePrecos |
| CAN-002 | testRetiradaEncerraPedidoMesmoAposConferenciaTecnica |
| CAN-009/010 | testObrigacaoComRecebimentoExigeAcertoECalculaOsTresCasosAutomaticamente |
| CAN-009 | testAcertoComValorAReceberPermiteQuitacaoPosteriorDaTaxaDeDiagnostico |
| CAN-004/005 | testDevolucaoParcialMantemSaldoDaLinhaECustoEPerdaNaoVoltaAoEstoque |
| CAN-005 | testLinhaSemBaixaComprovadaConciliaSemUsarMovimentoDeOutraLinha |
| CAN-011 | testFalhaNaDevolucaoParcialReverteMovimentoEQuantidade; testFalhaNoHistoricoPreservaConferenciaTecnicaSemCancelarParcialmente |

Complementar: acesso HTTP por perfil, concorrência, estados intermediários e tela real; auditar implementação de retirar, pedido, evento, saldoBaixaDaLinha e acertarCancelamento antes de concluir cobertura integral.

### Revisão semântica S01

[retirar L177–183](../../application/models/Trifase_cancelamento_model.php#L177-L183) apenas encerra pedido por evento, mesmo se o retrato passou a ter bloqueios; não restaura peças/serviços removidos. [TrifaseCancelamentoTest::testRetiradaDeServicoPreservaQuantidadeFracionaria](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L578) verifica 0,5 no motivo/retrato e exclusão da linha, não custo fracionário (ACH-001). [TrifaseCancelamentoTest::testAcertoComValorAReceberPermiteQuitacaoPosteriorDaTaxaDeDiagnostico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L402) verifica saldo de 5000c e quitação com schema íntegro; [ACH-054](ACHADOS_REVISAO.md) registra a condição de ausência de obrigação em schema drift. Entrega registrada após pedido torna confirmação bloqueada, mas retirar pedido não exige bloqueios vazios; política para fato físico real precisa ser definida sem falsificar entrega. Ver [SEM-REV](REVISAO_SEMANTICA_INTEGRAL.md). Sem execução.
