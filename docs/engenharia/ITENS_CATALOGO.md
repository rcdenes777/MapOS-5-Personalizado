# MOD-ITE — Produtos, serviços, valores e itens da OS

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [produtos helper](../../application/helpers/produtos_helper.php#L42-L69), [Produtos controller](../../application/controllers/Produtos.php#L93-L168), [Servicos controller](../../application/controllers/Servicos.php#L89-L132), [OS helper](../../application/helpers/os_helper.php#L363-L453), [Os controller](../../application/controllers/Os.php#L1403-L1573), [Os_model](../../application/models/Os_model.php#L496-L521).

| ID | Regra observada |
|---|---|
| ITE-001 | Catálogo de produto: código de barras, descrição, unidade, preço venda, compra nullable, estoque inteiro não negativo, mínimo nullable, entrada/saída 0/1. Estoque baixo quando mínimo>0 e saldo<=mínimo. |
| ITE-002 | Preço de compra somente com vCustoInterno+eCustoInterno; POST não autorizado contendo campo recusa 403. Em edição, compra vazia não altera valor anterior; com histórico/flag de estoque auditável, saldo não editável por cadastro comum. |
| ITE-003 | Serviço tem nome/descrição/preço comercial, custo interno em definição especializada separada. |
| ITE-004 | Inclusão exige cadastro existente, quantidade positiva; produto inteiro e suficiente no estoque quando controle ativo; serviço aceita quantidade decimal. Preço validado e arredondado 2 casas. |
| ITE-005 | Operador sem consulta financeira não pode enviar preco/descontoItem/tipoDescontoItem; preço vem do cadastro no controller. |
| ITE-006 | Desconto individual opcional; tipo real/porcento; até bruto ou 100%, inclusive item grátis. Calculado no servidor, subTotal = bruto−desconto. Zero remove desconto; tipo NULL. |
| ITE-007 | Gravar ID de cadastro, OS, quantidade, preço, subtotal e desconto quando positivo. Campos legados produtos_os.descricao e servicos_os.servico não preenchidos pelo helper atual examinado. Não afirmar inutilidade sem auditar writers alternativos. |
| ITE-008 | Capturar custo quando módulo ativo; produto com controle estoque exige razão por linha e baixa vinculada ao ID da linha. Ver [estoque](ESTOQUE_CUSTOS.md) e fronteira transacional superior. |
| ITE-009 | Alterar desconto individual exige eOs e consulta de valores; item da mesma OS, bloqueio comercial, schema de desconto; recalcular com preço/quantidade persistidos. Inserção ou alteração do item zera desconto geral. |
| ITE-010 | Total de peças usa subTotal armazenado; serviço sem desconto usa osValorBrutoDoItem (preço persistido ou cadastro fallback, quantidade fallback 1). Serviço com desconto usa subTotal. O total geral considera valor_desconto somente quando >0 e <bruto. |

## Exemplo sintético

Serviço 1,5 unidades × R$ 200,00 = R$ 300,00 bruto; 10% individual = R$ 270,00. O custo unitário interno é um dado diferente. Se R$ 80,00 por unidade, o custo de 1,5 unidades é R$ 120,00. No baseline histórico, o resumo truncava para inteiro e calculava R$ 80,00; no candidato publicado `d80976f8db089db48e2077cec78b3b364a0a4aab`, ACH-001 preserva o decimal persistido e arredonda o custo em centavos uma única vez por linha (HALF_UP), antes da soma. Ver [EST-009/011/012](ESTOQUE_CUSTOS.md), [custoDaLinha](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L245) e o aceite focal DSH-059 registrado em ACH-001. Não confundir custo interno com preço comercial nem ampliar o aceite para outros consumidores. Não modificar dados ou regras nesta documentação.

## Critérios de verificação

Quantidade decimal de serviço preservada na linha e nos valores comerciais; estoque nunca baixa serviço; desconto individual integral permitido, desconto geral não zera total; editar preço sem autorização recusado; item alheio recusado; custo desconhecido não vira zero conhecido; reversão de falha de item/estoque/custo; catálogo com histórico protegido. Validar exclusão de itens e consumidores API/vendas separadamente. Ver [Ordens de serviço](ORDENS_SERVICO.md), [orçamento](ORCAMENTO_PUBLICACAO.md), [testes](INVENTARIO.md). Nenhuma execução nesta etapa.

### Complemento SEM-REV S02B — quantidade, preço e configuração

Reabertos osItemDoFormulario L363–453 e Os::adicionarItem L1403–1483. ITE-004/006 mantêm serviço decimal e desconto individual integral válido; ITE-005 recusa presença dos três campos de preço/desconto sem consulta financeira e usa preço do cadastro, não inferir ausência de persistência de preço. ITE-008: captura de custo condicionada a trifaseEstoqueHabilitado, baixa de produto ao control_estoque e razão por linha disponível; flags não equivalentes. Não transportar regra da OS para venda ou API sem comparar seus writers. Preservar proteção e fixtures isoladas (ACH-001/006/035).

## Evidência focal de composição — DSH-086/089 (06/12/2026)

Candidato `d80976f8db089db48e2077cec78b3b364a0a4aab`. DSH-086 (`dsh/MAPOS-DSH-086/RECIBO-COMPOSICAO-COMERCIAL.md`): produto 2×5000c + serviço 2×2500c, desconto geral 10%; oráculo deriva quantidade/preço relidos do DB, não total pré-fornecido. Os_model::totais com callback real a Trifase_financeiro_model::formalizarCalculado: bruto 15000c, desconto 1500c, líquido/saldo 13500c, obrigação e projeção ativa coerentes. Cinco checks RC0, manifesto 7/7 reportados; duas tentativas anteriores falharam no harness antes da prova final. Não é teste de bordas de arredondamento ou concorrência.

DSH-089 (`dsh/MAPOS-DSH-089/RECIBO-JORNADA-ENTRADA.md`): UI criou OS Aberto, incluiu as mesmas quantidades/valores e desconto 10.00 tipo porcento; DB e UI 15000/1500/13500c, estoque 10→8. Manifesto 22/22 reportado; entrada parcial por equipamento/encoding então não comprovados (ver [EQP](EQUIPAMENTOS_CADASTROS.md), DSH-090). Preservar semântica de preço, quantidade, subtotal e desconto; nenhuma prova geral de fallback legado, custo, edição simultânea, API ou todas as combinações de desconto. Relacionar [FIN](FINANCEIRO_OS.md).
