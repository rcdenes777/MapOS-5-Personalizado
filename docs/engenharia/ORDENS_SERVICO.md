# MOD-OS — Criação, edição e transição de ordem de serviço

**Baseline:** d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Escopo V-SRC: formulário interno, criação, edição, mudança de andamento e barreiras de edição. Não cobre integralmente todos os métodos de itens, anexos, exclusão, faturamento, API e impressão. Fontes: [Os.php](../../application/controllers/Os.php), [Os_model.php](../../application/models/Os_model.php), [os_helper.php](../../application/helpers/os_helper.php), [Trifase_atendimento_model.php](../../application/models/Trifase_atendimento_model.php), [trifase_atendimento_helper.php](../../application/helpers/trifase_atendimento_helper.php).

## Estado e formulário

O controller declara os estados Orçamento, Negociação, Orçamento recusado, Aberto, Aprovado, Em Andamento, Aguardando Peças, Finalizado, Faturado e Cancelado. Esta lista não é uma máquina de transições irrestritas. O helper valida OS_STATUS_VARIANTES e exclui Faturado quando o financeiro especializado está ativo. A definição exata da constante e as opções de status visíveis configuradas precisam ser conciliadas com a UI.

| Campo | Validação observada em osDadosDoFormulario / formulario |
| --- | --- |
| clientes_id | ID decimal positivo; cliente existente; compatível com unidade identificada |
| usuarios_id | ID decimal positivo; técnico existente e ativo |
| status | Valor da lista; restrição Faturado conforme flag |
| dataInicial | Data válida via dataIsoParaYmd |
| dataFinal | Data válida e não anterior à inicial |
| garantia | Vazio ou dígitos 0–9999; preservação de prazo histórico na edição |
| garantias_id / termoGarantia | ID opcional; se termo textual preenchido exige seleção válida; conferir existência |
| Campos OS_CAMPOS_TEXTO | Entrada escalar, transformação osTextoParaGravar; catálogo completo de campos e limites pendente da leitura de constante e form_validation |

A ação formulario valida grupo os, remapeia erros de IDs ocultos para cliente/tecnico, executa osDadosDoFormulario e verifica existências. Erros de campo e erro geral são renderizados na view os/formulario. Default de OS nova: técnico da sessão, status Aberto, garantia 90, dataInicial hoje. Não inferir que defaults são regra comercial imutável.

## Requisitos rastreáveis

| ID | Requisito observado | Critério de aceite | Método |
| --- | --- | --- | --- |
| OS-001 | Criar com permissão | aOs; formulário válido e vínculos existentes | Os::adicionar, formulario |
| OS-002 | Editar OS existente e permitida | ID da URL, eOs e isEditable; não usar ID livre de POST como autorização da tela | Os::editar |
| OS-003 | Validar unidade e cliente | Se equipamento de outro cliente ou vínculo histórico incompatível, recusar antes de gravar e revalidar no ramo sob trava | formulario, salvarOs |
| OS-004 | Não simular decisão de orçamento | Criar como Orçamento recusado ou transição direta para recusado é bloqueada | criarOs, salvarOs, trifaseValidarMudancaDeAndamento |
| OS-005 | Cancelamento por fluxo dedicado | Com tabela trifase_cancelamentos, não criar Cancelado nem mudar de/para Cancelado pelo formulário; regra revalidada sob trava | criarOs, salvarOs |
| OS-006 | Criar com vínculo/conclusão atomicamente | Quando entrada de equipamento ou conclusão habilitada, abrir transação; registrar OS, status, vínculo/descrição/conclusão; falha reverte | criarOs |
| OS-007 | Evitar reenvio de entrada de equipamento | operacao 16–64 [a-zA-Z0-9_-]; chave já existente em trifase_os_equipamentos recusa nova OS | criarOs |
| OS-008 | Proteger financeiro | Edição comum não disponível para OS gerida; quando flag financeira ativa e faturado=1 bloquear; revalidar sob trava | Os_model::isEditable; salvarOs |
| OS-009 | Proteger origem de garantia | Mudança de status com retorno derivado bloqueada; retorno não recebe garantia !=0; prazo de conclusão registrada não substituível | salvarOs |
| OS-010 | Bloquear finalização com cancelamento pendente | Se status proposto Finalizado e último evento solicitar/retirar/confirmar é solicitar, recusar | trifaseValidarMudancaDeAndamento |
| OS-011 | Proteger reabertura | Não reabrir Finalizado com derivado, entrega ativa ou sem referência de conclusão/financeira | Trifase_atendimento_model::prepararTransicao |
| OS-012 | Conclusão de retorno | Com operações de garantia ativas, solução troca/devolucao_valor escolhida deve estar executada antes de finalizar | prepararTransicao |
| OS-013 | Registrar conclusão uma vez | Ao transicionar a Finalizado sem conclusão existente, gravar com referência financeira conhecida ou hoje | prepararTransicao |
| OS-014 | Separar edição técnica | Se financeiro ativo/gerido, isEditableTecnico exige eOs, OS existente e não Cancelado; não significa autorização para alterar valores | Os_model::isEditableTecnico |
| OS-015 | Proteger desconto negociado | Versão de orçamento existente e desconto geral ativo: alteração comercial bloqueada com 403 e instrução para renegociar | Os::itemComercialBloqueado |

## Interfaces

- `os/adicionar`: renderiza formulário e trata POST. Sucesso grava notificação conforme configuração, flash e redirect para os/visualizar/{id}; pode abrir aba produtos se eOs e interface piloto desligada.
- `os/editar/{id}`: valida existência e editabilidade antes de formulário. Sucesso notifica e retorna a os/editar/{id}. Falha do domínio pode renderizar formulário com erro geral. Não atribuir HTTP 422 a todo formulário HTML.
- Alteração de itens e anexos: ações de catálogo em [CAT-ROT](CATALOGO_ROTAS.md). `osParaAlterar` usa idOs do POST, trava quando mudança comercial e extensões relevantes presentes, recusa faturado/cancelado com flag financeira, verifica existência e editabilidade; JSON 404/403. Os contratos individuais de itens devem ser documentados com seus parâmetros reais, não por analogia.
- API v1 tem métodos index_get/index_post/index_put/index_delete e ações de itens, anotações, anexos e desconto em [OsController.php](../../application/controllers/api/v1/OsController.php). Presença de método não prova paridade; há bloqueios específicos para conclusão/edição especializada. Não inferir contratos de payload.

## Transações e compatibilidade

```mermaid
flowchart TD
 A[Formulario e validacao de campos] --> B{Nova OS?}
 B -- Sim --> C[criarOs]
 C --> D[Transacao se equipamento ou conclusao]
 D --> E[OS, historico, vinculo, conclusao]
 B -- Nao --> F[salvarOs]
 F --> G{Extensoes ou vinculos exigem trava?}
 G -- Nao --> H[salvarOsSemTrava legado]
 G -- Sim --> I[Trifase_os_lock]
 I --> J[Revalidar vinculos, status, financeiro e garantia]
 J --> K[Preparar transicao tecnica]
 K --> H
 H --> L[Atualizar OS e registrar status]
 E --> M[Commit quando transacional]
 L --> M
```

O caminho legado sem extensão pode usar salvarOsSemTrava. Neste método, transição para cancelado chama devolucaoEstoque; saída de cancelado chama debitarEstoque, depois edição e histórico. Com módulo de cancelamento instalado, transições comuns são bloqueadas. Não documentar o caminho legado como prática recomendada do módulo especializado.

`salvarOs` clona o registro bloqueado e substitui garantia e dataInicial antes de prepararTransicao; a atualização de dados completos ocorre depois. O helper atual de andamento examinado verifica status e pedido pendente por OS, não autorização baseada em cliente. **Não afirmar que um teste de troca de cliente com finalização de outro projeto/branch demonstra a correção desta revisão.** Auditar autorização de execução e todos os caminhos de transição antes de concluir o contrato de troca de proprietário.

## Valores e garantia

Os_model::totais usa valorTotalOS e osTotais com totalProdutos, totalServico, valor_desconto, tipo_desconto, desconto e descontoItens. Não definir fórmula completa sem ler osTotais e caminhos de item. O helper osVencimentoGarantia recebe dataFinal, dias, status, conclusao e independente; usa conclusao se independente, senão dataFinal; retorna null se prazo <=0, base inválida ou status não Finalizado/Faturado no ramo legado. Retorna data base + dias. Não confundir previsão com conclusão no módulo especializado.

## Testes a rastrear

Localizados [OsFormularioTest.php](../../tests/Unit/OsFormularioTest.php), [OsTelaTest.php](../../tests/Unit/OsTelaTest.php), [OsListagemTest.php](../../tests/Unit/OsListagemTest.php), [ApiOsSegurancaTest.php](../../tests/Unit/ApiOsSegurancaTest.php), [TrifaseAtendimentoTest.php](../../tests/Unit/TrifaseAtendimentoTest.php), [TrifaseCancelamentoTest.php](../../tests/Unit/TrifaseCancelamentoTest.php). Método testPedidoBloqueiaFinalizacaoEEncerradaNaoEntraNaFila foi localizado no teste de cancelamento. Mapear asserts e executar; não declarar sucesso por nome.

Casos de aceite: cliente/técnico/termo inválidos; datas invertidas; unidade de outro cliente; criação com falha do vínculo/conclusão e rollback; reenvio de equipamento; tentativa de alterar Cancelado e orçamento recusado por status; edição faturada; retorno com prazo forjado; finalização com pedido pendente; reabertura com entrega ativa; API/HTTP negativos; concorrência. Casos listados são verificações requeridas, não resultados.

## Pendências

Auditar CRUD integral e campos da view, regras de itens/descontos/estoque, anexos, impressão e email, autorização de execução e API, exclusão transacional, queries de listagem e todos os testes. Documentar estados e exceções restantes com fonte e condição de flag; ver [fila](VALIDACAO_PENDENTE.md).
