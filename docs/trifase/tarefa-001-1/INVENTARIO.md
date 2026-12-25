# Inventário da página "Financeiro da OS" (estado atual, antes da Tarefa 001.1)
Fonte: página real renderizada no laboratório sintético (código de produção `39f2698a`), em `evidencias/atual/` (capturas em 1280 e 390 px, claro e escuro, e `os*-controles.json`). **Nada pode sumir**: todos os controles abaixo permanecem; a tarefa só acrescenta.

## Caso com saldo a receber (OS fictícia 24, equivale à OS 39)
- `h1`: Financeiro da OS #24
- `h2`: Valor acordado
- `h2`: Total de recebimentos
- `h2`: Total estornado
- `h2`: Recebido líquido
- `h2`: Valor cancelado
- `h2`: Saldo a receber
- `h2`: Registrar recebimento
- `input` [valor]: 
- `input` [data]: 2026-12-25
- `select` [forma]: Pix Dinheiro Cartão de Crédito Cartão de Débito Transferência
- `button`: REGISTRAR RECEBIMENTO
- `h2`: Histórico financeiro
- `h2`: Corrigir recebimento
- `select` [evento_id]: #13 · R$ 40,00 · 24/12/2026
- `button`: CORRIGIR RECEBIMENTO
- `h2` [confirmar-trifase-estorno-titulo]: Estornar este registro?
- `textarea` [motivo]:  (inicia desabilitado)
- `input` [confirmacao]:  (inicia desabilitado)
- `button`: Cancelar
- `button`: Confirmar Estorno (inicia desabilitado)
- `h2`: Estornar recebimento (dinheiro devolvido)
- `select` [destino]: Escolha uma opção Manter a cobrança: o cliente volta a dever o valor C
- `button`: ESTORNAR RECEBIMENTO
- `h2` [confirmar-trifase-devolucao-titulo]: Registrar a devolução ao cliente?
- `button`: Confirmar devolução (inicia desabilitado)

## Caso quitado, com recebimento estornado antes (OS fictícia 25, equivale à OS 24)
- `h1`: Financeiro da OS #25
- `h2`: Valor acordado
- `h2`: Total de recebimentos
- `h2`: Total estornado
- `h2`: Recebido líquido
- `h2`: Valor cancelado
- `h2`: Saldo a receber
- `h2`: Histórico financeiro
- `h2`: Corrigir recebimento
- `select` [evento_id]: #16 · R$ 150,00 · 24/12/2026
- `input` [data]: 2026-12-25
- `input` [valor]: 
- `button`: CORRIGIR RECEBIMENTO
- `h2` [confirmar-trifase-estorno-titulo]: Estornar este registro?
- `textarea` [motivo]:  (inicia desabilitado)
- `input` [confirmacao]:  (inicia desabilitado)
- `button`: Cancelar
- `button`: Confirmar Estorno (inicia desabilitado)
- `h2`: Estornar recebimento (dinheiro devolvido)
- `select` [forma]: Pix Dinheiro Cartão de Crédito Cartão de Débito Transferência
- `select` [destino]: Escolha uma opção Manter a cobrança: o cliente volta a dever o valor C
- `button`: ESTORNAR RECEBIMENTO
- `h2` [confirmar-trifase-devolucao-titulo]: Registrar a devolução ao cliente?
- `button`: Confirmar devolução (inicia desabilitado)

## O que a 001.1 acrescenta (protótipo)
- Cartão **Desconto concedido** (só quando houver desconto).
- Seção **Conceder desconto** (valor, efeito calculado, confirmação com justificativa e `SIM, CONFIRMO`).
- Seção **Corrigir forma de pagamento** (recebimento, forma correta, confirmação com justificativa e `SIM, CONFIRMO`).
- Registros no **Histórico financeiro**: Desconto concedido; Forma de pagamento corrigida; reversões correspondentes.
- Nenhum controle existente é movido, renomeado ou removido.

## Visões e documentos do cliente alcançados pela decisão 3 (estado atual, antes da 001.1)
Os itens 1 a 6 da tabela consomem a projeção do cliente (`Trifase_financeiro_model::projecaoCliente`: lista fechada de campos numéricos e situação), que hoje entrega só `total_c`, `pago_c`, `saldo_c` e situação. O **recibo é um fluxo separado** (dados do evento e do resumo da OS, não a projeção do cliente) e não recebe a projeção bruta. Nenhum mostra desconto. Com a 001.1 passam a mostrar valor original, desconto concedido e valor final **quando houver desconto e a composição fechar (esclarecimento A2)**; sem desconto permanecem como estão.

| Visão ou documento | Arquivo | Mostra hoje | Com a 001.1 (se houver desconto) |
|---|---|---|---|
| Portal autenticado, detalhe da OS (bloco "Pagamento") | `views/conecte/partes/financeiro.php` | Total cobrado, Pago, Saldo a pagar, situação | Valor original, Desconto concedido, Valor final, Pago, Saldo a pagar, situação |
| Link público da OS (bloco "Pagamento") | `views/trifase/publico-financeiro.php` | idem | idem |
| Portal: resumo consolidado da lista e do painel (todas as OS do cliente: `consolidadoCliente`) | `views/conecte/os.php`, `views/conecte/painel.php` | Total cobrado, Total pago, Saldo a pagar | + linhas informativas "Valor original" (soma) e "Descontos concedidos" (não deduzidas de novo) |
| Portal e link público: **tabelas** de OS (por linha) | `helpers/conecte_helper.php` (`conecteColunasOs`) | pílula "Pagamento" e "Saldo a pagar" | **sem mudança** |
| Link público do cliente: resumo (soma das OS entregues à página: `Publico_cliente::financeiro`) e detalhe da OS | `views/trifase/cliente-publico.php` | Total cobrado, Total pago, Saldo a pagar | resumo com linhas informativas "Valor original" e "Descontos concedidos"; detalhe com Valor original, Desconto concedido, Valor final, Total pago, Saldo a pagar |
| Impressão A4 da OS ("SITUAÇÃO FINANCEIRA") | `views/os/partes/impressao-entrega-financeiro.php` | Total cobrado, Pago, Saldo a pagar, Situação | colunas Valor original, Desconto concedido, Valor final, Pago, Saldo a pagar, Situação |
| Cupom térmico da OS | `views/os/partes/impressao-entrega-financeiro-cupom.php` | linha Total cobrado, Pago, Saldo | linha com Valor original, Desconto, Valor final, Pago, Saldo |
| Recibo do recebimento | `views/trifase/recibo.php` | Identificador (OS/recebimento), cliente, data, valor deste recebimento, forma (do evento original), avisos de estorno | Forma **efetiva**; bloco "Cobrança" (resumo atual datado da emissão: valor original, desconto, valor final, recebido, saldo, situação); identificador e avisos da T001 mantidos |
| Orçamento aprovado e resposta do cliente | (orçamento Trifase) | R$ 50,00 | **não muda** |

Nunca exibido ao cliente: justificativa, operador, número de registro dos novos eventos, reversões e a forma original corrigida (esta depende da decisão 13a). O recibo mantém o identificador do recebimento e os avisos da T001.
