# MOD-FIN — Correções, acerto de cancelamento, legado e projeções

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Complementa [obrigação/recebimento](FINANCEIRO_OS.md) e [cancelamento](CANCELAMENTO_OS.md). V-SRC: leitura direta de [Trifase_financeiro_model.php](../../application/models/Trifase_financeiro_model.php). Nenhuma operação executada em banco real.

## Correção não é devolução

| ID | Regra e aceite | Fonte |
|---|---|---|
| FIN-COR-001 | estornar corrige recebimento registrado, não movimenta dinheiro e não altera obrigação líquida. Motivo UTF-8 não vazio <=500, operador positivo, data válida. | estornar/corrigirRecebimento L155–174 |
| FIN-COR-002 | Replay por chave/hash sob trava OS; mesma operação retorna evento e resumo. Exigir obrigação; evento original da mesma OS, tipo receber, sem referência corretiva prévia; data não anterior à original. | L175–208 |
| FIN-COR-003 | Impedir correção quando existe devolução/reembolso ou, na retificação, abatimento de garantia. Não permitir recebido negativo. | L194–221 |
| FIN-COR-004 | OS cancelada só aceita estorno normal se acerto confirmado a_receber; demais precisam de retificação autorizada. | L185–203 |
| FIN-COR-005 | Estorno grava evento positivo referenciando original; resumo subtrai. Zera lançamento nativo do original, desbaixa e desativa projeção; não exclui registro. Atualiza saldo. | L223–240 |
| FIN-COR-006 | Retificação exclusiva de Cancelado; tipos lancamento_incorreto, nao_compensado, validar_saldo_anterior. Data entre confirmação e hoje; total devido >0 e igual ao total_final_c do acerto. | retificarCancelamento L160–165, L186–204 |
| FIN-COR-007 | validar_saldo_anterior exige saldo anterior pendente não liberado, recebido não negativo e ID do último estorno. Grava regularizar com valores zero, referência ao estorno, sem modificar lançamento original. | L205–237 |
| FIN-COR-008 | Recebimento de Cancelado permitido quando resultado do acerto a_receber ou existe evento estornar/regularizar com retificacao_cancelamento permitida. | cancelamentoAdmiteRecebimento L243–252 |

O método dataValida verifica calendário/formato YYYY-MM-DD, não estabelece por si só data não futura; limites adicionais são definidos por fluxo. Não generalizar regra de data da retificação para todos os recebimentos/estornos.

## Acerto de cancelamento

Chamado pelo cancelamento dentro da sua transação; não é endpoint isolado. Entrada bruto 0..999999999, desconto 0..bruto, devolução >=0, operador positivo. Retido = recebido líquido anterior; L=bruto−desconto; devolução exigida = max(0,retido−L). Divergência recusa.

| ID | Regra | Fonte |
|---|---|---|
| FIN-CAN-001 | Devolução positiva exige data válida, forma permitida e comprovante/referência não vazio; data não anterior ao último evento. | acertarCancelamento L89–112 |
| FIN-CAN-002 | Gravar despesa já baixada e projeção ativa, evento devolver, motivo com comprovante limitado a 500; chave derivada dev_ + primeiros 58 caracteres da operação. | L113–130 |
| FIN-CAN-003 | Preservar desconto já rateado: novoDesconto=desconto do acerto+desconto líquido recebido; novoBruto=L+novoDesconto. Atualizar obrigação e saldo, sem apagar recebimentos. | L132–140 |
| FIN-CAN-004 | Recusar alteração de obrigação com reembolso de garantia ativo. | L136–138 |
| FIN-CAN-005 | Sem obrigação, se bruto>0 e tabelas existem, criar principal e obrigação, vencimento hoje, atualizar faturado/lancamento e saldo. Se não há obrigação ao final, retornar resumo zero/Encerrado. | L141–152 |

Uma devolução de cancelamento é um fato monetário informado, distinto de estorno de registro. Não há envio bancário nessa rotina. Chave derivada/truncada merece teste de colisão e rollback, não inferência de defeito.

## Conciliação de legado

| ID | Regra observada | Fonte |
|---|---|---|
| FIN-LEG-001 | OS existente faturado=1, sem obrigação, não Cancelado, vínculo lancamento explícito. Não localizar por descrição. | legado L508–519 |
| FIN-LEG-002 | Lançamento receita do mesmo cliente, não baixado/sem data de pagamento, líquido >0 <= bruto, bruto <=9999999,99. | L520–526 |
| FIN-LEG-003 | Lançamento exclusivo da OS, sem venda vinculada, sem cobrança externa, sem outros lançamentos de descrição histórica correspondente. | L527–537 |
| FIN-LEG-004 | Operador positivo e andamento real de lista sem Faturado/Cancelado; trava OS e lançamento em mysqli; revalida elegibilidade. | conciliarLegado L543–556 |
| FIN-LEG-005 | Usar valores/vencimento do lançamento existente, converter para centavos, criar obrigação origem='legado' e projeção do mesmo ID; não criar segunda receita. | L557–562 |
| FIN-LEG-006 | Se status mudou, exigir histórico e registrar transição; adicionar anotação de conciliação; não inferir conclusão. | L563–572 |

## Projeções nativas e edição técnica

O principal representa saldo, não valor integral repetido. saldoNativo calcula desconto remanescente = obrigação.desconto_c − SUM(desconto receber − desconto estornar); atualiza lançamento.valor=saldo+desconto remanescente, desconto=remanescente, valor_desconto=saldo; ativo=1 somente se saldo>0. Lançamentos de recebimento são projeções separadas. O campo valor_desconto do lançamento é o **valor líquido**, não a quantia descontada. Sincronizar saldo de garantia recusa total, recebido ou saldo negativos antes de atualizar.

Fonte [saldoNativo e descontoRecebido L576–603](../../application/models/Trifase_financeiro_model.php#L576-L603), [lancamento L653–660](../../application/models/Trifase_financeiro_model.php#L653-L660).

| ID | Regra | Fonte |
|---|---|---|
| FIN-TEC-001 | Se atendimento ativo, registro existente ou retorno derivado, delegar alteração de status/conclusão ao model técnico. | alterarAndamento L405–413, registrarConclusao L477–485 |
| FIN-TEC-002 | Caminho financeiro legado exige obrigação, valida status e guarda histórico. Ao finalizar, registra garantia_inicio hoje apenas se coluna existe e vazia. | L415–433 |
| FIN-TEC-003 | Formulário técnico só descricaoProduto,defeito,observacoes,laudoTecnico,dataFinal; textos <=60000 bytes transformados por osTextoParaGravar; data válida. | salvarTecnico L436–451 |
| FIN-TEC-004 | Sem obrigação e sem conclusão, recusar alteração de dataFinal legada; Cancelado não edita; gravar anotação com operador, não alterar vínculo/valor. | L452–465 |
| FIN-TEC-005 | Metadados exibem conclusão técnica quando disponível, sobrepondo garantia_inicio no objeto de leitura; caminho legado registra referência uma vez, Finalizado e não futura. | metadados L468–475, registrarConclusao L487–499 |

## Critérios adicionais de aceite

- Corrigir recebimento de outra OS, já corrigido, ou com data anterior: recusa sem mutação.
- Estorno válido: evento preservado, lançamento original zerado/desbaixado, projeção inativa, saldo coerente. Repetição não duplica.
- Retificação de Cancelado e validação de saldo anterior: diferenciar evento regularizar de estornar; preservar valor devido.
- Acerto com devolução parcial/total e taxa a receber: despesa registrada apenas quando devolução positiva, desconto já apropriado preservado.
- Legado pago, sem vínculo, duplicado ou compartilhado: recusa; caso elegível não cria novo lançamento.
- Falha em qualquer passo dentro de trava/transação: sem estado parcial. Testar MySQL e reenvios reais em laboratório.
- Data de vencimento futura e data de fato futuro: testar regras por ação em vez de pressupor uma regra comum.

São oráculos a vincular aos asserts existentes; não resultados PASS. Ver [catálogo de testes](INVENTARIO.md) e [fila](VALIDACAO_PENDENTE.md).

### Dependência transversal — cancelamento com acerto positivo

FIN-CAN-005 descreve comportamento observado, não resultado seguro em qualquer schema. ACH-054: em schema com versão latest e tabela de cancelamentos, mas sem tabela de obrigação, acerto positivo pode retornar Encerrado/zero e confirmação não confere equivalência ao devido. Guardas globais de migrations pendentes não verificam presença física. Exigir readiness e testar pós-condição do recebível antes de homologar; sem prova de incidência real. [SEM-REV](REVISAO_SEMANTICA_INTEGRAL.md).
