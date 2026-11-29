# MOD-VEN — Venda, itens, estoque e faturamento nativos

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC dos caminhos abaixo; nenhum teste executado. [Controller](../../application/controllers/Vendas.php), [model](../../application/models/Vendas_model.php), [helper](../../application/helpers/vendas_helper.php), [trava](../../application/libraries/Trifase_venda_lock.php). Não atribuir à venda todas as proteções da OS especializada.

| ID | Regra observada | Fonte |
|---|---|---|
| VEN-001 | Formulário data válida, cliente existente, vendedor ativo, status da lista OS_STATUS_VARIANTES, garantia vazia ou 0..9999 dias, observações internas/cliente tratadas como texto. | helper L76–118; controller L137–164 |
| VEN-002 | Nova venda faturado=0; default da UI Orçamento, data hoje e vendedor logado. | controller L187–215 |
| VEN-003 | Faturado, Cancelado ou faturado=1 editáveis somente com control_edit_vendas='1'; itens de Cancelado continuam proibidos; desconto geral pode ser alterado se editável. | model L129–137; controller L412–443, L790–820 |
| VEN-004 | Entrada em Cancelado devolve todos os produtos; saída debita novamente, condicionadas ao control_estoque atual. Não verifica razão histórica por item. | controller L223–277 |
| VEN-005 | Adicionar produto usa osItemDoFormulario; produto existente, quantidade inteira positiva, saldo quando controle ligado, preço e desconto calculados. Inserir linha e baixar se controle ligado; remover desconto geral. | controller L600–651 |
| VEN-006 | Desconto individual usa preço e quantidade persistidos, item da mesma venda, schema necessário; zera desconto geral. | controller L661–711 |
| VEN-007 | Remover item da própria venda; quantidade e produto vêm do banco, não do POST; devolve estoque somente se controle atual ligado; zera desconto geral. | controller L725–763 |
| VEN-008 | Total bruto para desconto geral = soma de subTotal já líquido dos descontos individuais; osTotais aplica desconto geral vigente. | model L214–226 |
| VEN-009 | Faturar exige eVenda, venda editável, não cancelada e faturado !=1, total positivo; descrição, vencimento, forma e, se recebido, data. Valor e cliente vêm do servidor. | controller L830–856; helper L188–195; os_helper L669–723 |
| VEN-010 | Inserir receita em lancamentos.vendas_id, marcar venda faturado=1, status Faturado, gravar valorTotal, valor_desconto e lancamentos_id. Transação. Manter desconto digitado e tipo da venda. | controller L859–893 |
| VEN-011 | Excluir exige dVenda e editabilidade; cobrança associada só removida nesse caminho se status exatamente canceled; demais bloqueiam. Devolver estoque se venda não Cancelado, excluir itens/venda e fatura quando faturado=1. | controller L528–580; model L101–108 |
| VEN-012 | Trava de venda quando flag de estoque ou tabela de eventos existe; mysqli FOR UPDATE. Resposta JSON 2xx confirma, 4xx/5xx desfaz; falha de commit vira 500; destrutor desfaz se ainda aberto. | controller L387–443; Trifase_venda_lock |

VEN-003 descreve o comportamento, não recomenda permitir edição de documentos faturados. VEN-011 não verifica explicitamente todos retornos de delete; a trava e FK podem impedir commit em falha de SQL. Falha lógica sem erro SQL merece teste separado.

## Contratos internos

[Mapa](../../application/config/permissions_map.php#L320-L342): visualizar/imprimir vVenda, adicionar aVenda, editar/itens/desconto/faturar eVenda, excluir dVenda. Não presumir que eVenda exige aLancamento; faturamento neste fluxo é permitido por eVenda. Formulário usa GET e POST; mutações de itens e faturamento recebem POST idVendas e respondem JSON. Verificar verbo efetivo em teste HTTP, pois leitura de POST não é em si guarda de método.

| Ação | Entrada principal | Retorno observado |
|---|---|---|
| adicionarProduto | idVendas,idProduto,quantidade,preco,tipoDescontoItem,descontoItem | 200 trechos renderizados/totais; 403/404/422/500 |
| descontoProduto | idVendas,idItem,tipoDescontoItem,descontoItem | idem |
| excluirProduto | idVendas,idItem | quantidade do banco; idem |
| adicionarDesconto | idVendas,tipoDesconto,desconto | 200 trechos/totais ou erro |
| faturar | idVendas,descricao,vencimento,recebido,recebimento,formaPgto,observacoes | 200 result/message/redirecionar ou erro |
| excluir | id | flash/redirect |

## Integridade por cenário

A venda tem vínculo bidirecional lógico com lançamento: vendas.lancamentos_id aponta para lancamentos; lancamentos.vendas_id aponta para venda, sem FK física no segundo sentido no snapshot. Não confundir os dois IDs. O model getById usa LEFT JOIN por vendas_id e limit 1; múltiplos lançamentos exigem cuidado. A venda calcula total vivo pelos itens; faturamento captura uma receita. Não há atualização da receita ou da cobrança nas rotinas de edição de itens/desconto examinadas. Ver ACH-007.

O controle de estoque usado na venda é o vigente no momento da operação. O contexto enviado ao estoque auditável tem tipo/origem/motivo, mas não uma identidade de linha de venda nem saldo de baixa daquela linha. A razão por linha criada para OS não abrange vendas. Ver ACH-006.

```mermaid
flowchart TD
 A[Venda criada] --> B[Itens e descontos]
 B --> C[Total calculado]
 C --> D[Faturar]
 D --> E[Receita nativa e vinculos]
 C --> F[Cancelar se editavel]
 F --> G[Devolver estoque se controle atual ligado]
 G --> H[Reabrir se permitido]
 H --> I[Debitar estoque se controle atual ligado]
 I --> B
```

Cobrança externa e PIX são vias distintas: presença de QR não comprova recebimento. Ver [cobranças](COBRANCAS_GATEWAYS.md), [financeiro nativo](FINANCEIRO_NATIVO.md).

## Testes e limitações

[CobrancaValorTest](../../tests/Unit/CobrancaValorTest.php) verifica valor calculado da venda. [VendasTelaTest L780–859](../../tests/Unit/VendasTelaTest.php#L780-L859) assertions verificam ambos vínculos, total calculado e recusa repetição sequencial/Cancelado/sem itens. [L474–503](../../tests/Unit/VendasTelaTest.php#L474-L503) verifica chamada de estoque com quantidade do banco e ausência de movimento quando controle desligado; usa modelo de estoque simulado. [L863–875](../../tests/Unit/VendasTelaTest.php#L863-L875) apenas verifica texto/ordem do código de exclusão, não executa exclusão real. [VendasFormularioTest](../../tests/Unit/VendasFormularioTest.php) e [VendasListagemTest](../../tests/Unit/VendasListagemTest.php) localizados. Testar transações MySQL, configuração alterada durante ciclo, edição de faturada, cobrança existente, falha de exclusão e concorrência. Nenhum PASS novo declarado.

### Complemento SEM-REV S02A — exclusão e reabertura indireta

VEN-011 verifica **uma** cobrança escolhida sem ordenação e exclui por vendas_id; não garante que todas estejam canceladas (ACH-046). VEN-003 admite faturada/cancelada quando a flag libera; VEN-011 não verifica baixado no lançamento apagado por ID/descrições (ACH-050). O caso de venda já recebida é admitido pelo teste de faturamento existente; seu teste de exclusão é textual. Uma venda faturada pode ser cancelada pelo fluxo de VEN-004, devolvendo estoque e conservando vínculo da receita; excluir essa receita pelo financeiro nativo força Finalizado sem executar o débito de reabertura de VEN-004 (ACH-007, SEM-11). Comparar reabertura comercial e financeira, com razão de estoque, saldo, baixa e histórico. Cenários estáticos, execução/política pendentes.
