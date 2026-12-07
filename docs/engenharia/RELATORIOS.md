# MOD-REL — Relatórios, exportações e critérios de cálculo

**Estado:** V-SRC; baseline de código d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Nenhum arquivo de saída gerado nem teste executado nesta etapa. Ver [achados](ACHADOS_REVISAO.md) e [fila de validação](VALIDACAO_PENDENTE.md).

## 1. Arquitetura e controle de acesso

[Relatorios](../../application/controllers/Relatorios.php#L11-L29) estende MY_Controller, carrega helpers relatorios/financeiro e models Relatorios, Usuarios e Mapos. [Mapa de permissões](../../application/config/permissions_map.php#L269-L300) e handlers verificam autorização. [relatorioDefinicao](../../application/helpers/relatorios_helper.php#L24-L154) centraliza oito telas; [view](../../application/views/relatorios/relatorio.php) e [JS](../../assets/js/modules/relatorios/filtros.js) apresentam os filtros. Ocultar uma tela não substitui autorização do endpoint.

Os formulários são GET. O parâmetro format=xls gera XLSX nas ações que implementam esse ramo; MEI aceita pdf/docx. Os relatórios operacionais, financeiros e de estoque não têm a mesma população nem a mesma data de referência. Exportações contêm dados pessoais e comerciais; validar acesso direto, cache, temporários e política de retenção.

## 2. Contratos por família

| ID | Ações | Permissão | População, filtros e saída |
|---|---|---|---|
| REL-001 | clientes, clientesRapid, clientesCustom | rCliente | clientes; rápido todos, custom dataCadastro não nula, limites inclusivos, fornecedor, busca nome/documento/telefones. Rápido PDF/XLSX; custom PDF. |
| REL-002 | produtos, produtosRapid, produtosRapidMin, produtosCustom, produtosEtiquetas | rProduto; vCustoInterno para exibir custo | produtos; rápido todos; mínimo estoque <= estoqueMinimo; custom estoque >= 0, faixas independentes preço/estoque, descrição/código; etiquetas faixa IDs. PDF. |
| REL-003 | servicos, servicosRapid, servicosCustom | rServico | catálogo por nome/preço, ou linhas servicos_os quando cliente textual informado. PDF. |
| REL-004 | os, osRapid, osCustom | rOs E vLancamento | os/clientes, somas separadas de subTotal produto/serviço; custom dataInicial, cliente ID, usuário ID, status. PDF/XLSX. |
| REL-005 | vendas, vendasRapid, vendasCustom | rVenda | vendas/clientes/usuarios; custom dataVenda, cliente, vendedor. PDF/XLSX. |
| REL-006 | financeiro, financeiroRapid, financeiroCustom | rFinanceiro | lancamentos por vencimento; rápido mês corrente; custom período, tipo, baixado, forma_pgto; exclui projeções inativas. PDF/XLSX. |
| REL-007 | sku, skuRapid, skuCustom | rVenda E rOs | linhas produtos_os e itens_de_vendas; custom data inicial OS/venda, cliente, origem. UNION distinto, preço×quantidade. PDF/XLSX. |
| REL-008 | receitasBrutasMei, receitasBrutasRapid, receitasBrutasCustom | rFinanceiro | emitente, receitas baixadas por vencimento, classificadas por descrição; PDF/DOCX. |

Fontes: [clientes L66–117](../../application/models/Relatorios_model.php#L66-L117), [produtos L119–196](../../application/models/Relatorios_model.php#L119-L196), [SKU L198–272](../../application/models/Relatorios_model.php#L198-L272), [serviços L274–315](../../application/models/Relatorios_model.php#L274-L315), [OS L317–380](../../application/models/Relatorios_model.php#L317-L380), [financeiro L382–434](../../application/models/Relatorios_model.php#L382-L434), [vendas L436–482](../../application/models/Relatorios_model.php#L436-L482), [MEI L484–594](../../application/models/Relatorios_model.php#L484-L594).

## 3. Fórmulas, decisões e diferenças

### REL-001 — Clientes
Rápido não exclui dataCadastro nula; custom exclui mesmo sem datas. O campo sexo integra a seleção e a coluna Sexo da exportação rápida ([controller L84–124](../../application/controllers/Relatorios.php#L84-L124)), embora o formulário atual examinado não o escreva. Não inferir enum ou obrigatoriedade. Busca custom agrupa OR por nome, telefone, celular, documento; % e _ literais no Query Builder.

### REL-002 — Produtos
Valor estoque venda = estoque × precoVenda; custo = estoque × precoCompra, não custo histórico de saídas. [View L1–54](../../application/views/relatorios/imprimir/imprimirProdutos.php#L1-L54) oculta custo sem permissão, distingue NULL de zero e indica subtotal incompleto quando há estoque não zero sem custo. Mínimo inclui igualdade; custom exclui estoque negativo, rápido não. [relatorioFaixa](../../application/helpers/relatorios_helper.php#L158-L184) normaliza limites isolados; entradas inválidas podem resultar em filtro ausente. Etiquetas [L198–220](../../application/controllers/Relatorios.php#L198-L220) validam ordem de de_id/ate_id, não demonstram limite de volume. Não chamar o total de custo de avaliação contábil homologada.

### REL-003 — Serviços
Sem cliente textual, consulta catálogo atual; com cliente, usa preço, quantidade e subtotal da linha histórica da OS. JOIN usa nome/descrição atuais do serviço, logo renomeação pode mudar texto apresentado. Busca por nome de cliente não é identidade imutável.

### REL-004 — OS
Agrega produtos e serviços separadamente por OS para evitar multiplicação de JOIN. Rápido INNER JOIN cliente, data descendente; custom LEFT JOIN, data ascendente, idOs != 0. Sem filtro implícito de cancelamento ou pagamento. Total comercial é valor_desconto se diferente de zero, senão soma de subtotais. [osCalcularDesconto L619–652](../../application/helpers/os_helper.php#L619-L652) recusa desconto global que zere o total pela convenção legada; não classificar fallback como defeito sem caminho válido que viole a convenção. [Controller rápido](../../application/controllers/Relatorios.php#L411-L456), [custom](../../application/controllers/Relatorios.php#L528-L572), [PDF](../../application/views/relatorios/imprimir/imprimirOs.php#L18-L38). Não confundir total comercial com caixa, margem, aprovação ou entrega.

### REL-005 — Vendas
Usa valorTotal e valor_desconto quando diferente de zero ([PDF L2–35](../../application/views/relatorios/imprimir/imprimirVendas.php#L2-L35)); rápido INNER JOIN cliente/usuário, custom LEFT JOIN. Não condiciona pago/faturado. XLSX exporta valor_desconto com fallback zero ([rápido](../../application/controllers/Relatorios.php#L825-L842), [custom](../../application/controllers/Relatorios.php#L920-L937)); PDF usa total efetivo. Verificar significado do cabeçalho e paridade.

### REL-006 — Financeiro
Filtro por vencimento, não pagamento; baixado=0 pendente, 1 pago. [trifaseFinanceiroFiltro](../../application/helpers/trifase_financeiro_helper.php#L3-L10) exclui projeções ativo=0 quando tabela existe. PDF [L2–54](../../application/views/relatorios/imprimir/imprimirFinanceiro.php#L2-L54) soma valor_desconto não zero ou valor, saldo receitas−despesas incluindo pendentes quando filtro permitir. [financeiroLiquido](../../application/helpers/financeiro_helper.php#L90-L96) usa valor_desconto positivo ou valor−desconto; testar diferença com dados admitidos, sem inferir erro de todas as linhas. XLSX rápido/custom invertem a posição de tipo_desconto e valor_desconto frente ao cabeçalho (ACH-021).

### REL-007 — SKU
Combina cliente/produto atuais e linhas comerciais; data é início OS/venda. Não filtra implicitamente faturamento, cancelamento, pagamento ou movimento de estoque. UNION distinto sem identidade de linha pode eliminar multiplicidade (ACH-020); preco×quantidade não considera desconto por item (ACH-022). Permissões rVenda+rOs não incluem vLancamento, ao contrário do relatório OS (ACH-023). [PDF SKU](../../application/views/relatorios/imprimir/imprimirSKU.php#L4-L30), [controller](../../application/controllers/Relatorios.php#L237-L332). Não chamar o relatório de extrato de estoque nem receita realizada.

### REL-008 — MEI
Rápido: mês corrente, baixado=1, tipo receita, data_vencimento; classifica descrição LIKE Fatura de OS/Fatura de Venda e subtrai desconto. Custom: mesma classificação, mas soma valor bruto. totalOutros é calculado porém não compõe totalMes; indústria e categorias com NF fixadas em zero. Não inferir conformidade fiscal. [Trifase_financeiro_model L654–658](../../application/models/Trifase_financeiro_model.php#L654-L658) grava descrições Fatura de OS com Recebimento/Saldo, valores e desconto em reais; recebimentos baixados podem integrar relatório. Devolução por cancelamento é despesa ([L113–119](../../application/models/Trifase_financeiro_model.php#L113-L119)), excluída pelo tipo. MEI não aplica filtro de projeções; estorno simples inativa e zera lançamento ([L233–236](../../application/models/Trifase_financeiro_model.php#L233-L236)). Não afirmar duplicidade sem reprodução. Confirmar critério fiscal, regime temporal, receitas manuais, composição peça/serviço, reversões e NF com responsável. A divergência entre modos independe dessa decisão (ACH-019).

[Controller rápido](../../application/controllers/Relatorios.php#L999-L1057) e [custom](../../application/controllers/Relatorios.php#L1060-L1127) geram PDF/DOCX usando [template](../../assets/relatorios/RELATORIO_MENSAL_DAS_RECEITAS_BRUTAS_MEI.docx), PhpWord/MPDF. [arquivoTemporario](../../application/controllers/Relatorios.php#L1134-L1143) usa tempnam e limpeza no shutdown; confirmar diretório, permissões, falhas e cleanup real.

## 4. Riscos transversais
- osRapid/osCustom usam CREATE TEMPORARY TABLE IF NOT EXISTS total_produtos/total_servicos; skuCustom faz o mesmo com results. Segunda chamada na mesma conexão pode reutilizar dados antigos. [database.php L15](../../application/config/database.php#L15) pconnect=false; não afirmar defeito entre requisições normais. Testar reuso intraconexão (ACH-041), mantendo pconnect=false e comparação em conexão nova. Ver [rastreabilidade e testes de relatórios](TESTES_RELATORIOS_INTERFACE.md).
- [planilhaCelulasSeguras L187–203](../../application/helpers/relatorios_helper.php#L187-L203) prefixa apóstrofo em texto não numérico começando com =,+,-,@, tab ou CR; não altera ordem. Verificar tipo e conteúdo real da célula, zeros iniciais e proteção contra fórmulas.
- Consultas selecionam populações completas; não atribuir metas de memória/latência sem medir grandes volumes sintéticos.
- PDF e XLSX devem preservar mesma população e métrica quando representam o mesmo relatório. Não aceitar download bem-sucedido como prova de conteúdo correto.

## 5. Rastreabilidade dos asserts examinados

| Requisito | Teste e oráculo lidos | Residual |
|---|---|---|
| REL-001 | [RelatoriosTest L239–264](../../tests/Unit/RelatoriosTest.php#L239-L264): busca literal %, _, nome/documento/telefone e entrada adversarial sem resultado | Paridade, datas, sexo, PDF/XLSX |
| REL-002 | [L75–128](../../tests/Unit/RelatoriosTest.php#L75-L128): custo oculto, subtotal parcial, NULL; [L130–181](../../tests/Unit/RelatoriosTest.php#L130-L181): faixas e busca | Papel real, negativo, etiqueta, fronteira NULL/zero |
| REL-003 | [L184–236](../../tests/Unit/RelatoriosTest.php#L184-L236): cliente, preço histórico 55, quantidade 3, subtotal 165 | Renomeação e desconto |
| REL-006 | [L267–283](../../tests/Unit/RelatoriosTest.php#L267-L283): forma Pix/Dinheiro, receita | Projeções, data, conteúdo XLSX, líquido |
| REL-001–008 | [L22–73](../../tests/Unit/RelatoriosTest.php#L22-L73): ações, nomes e mapa; [L304–342](../../tests/Unit/RelatoriosTest.php#L304-L342): formulário e formatos | Não prova autorização real nem fórmulas |
| REL-004/005/007/008 | Lacuna de asserts de cálculo no arquivo examinado | Buscar outras suítes; não afirmar ausência no repo inteiro |

## 6. Cenários de validação (não executados)

| ID | Fixture | Oráculo |
|---|---|---|
| REL-T01 | Papel com/sem cada permissão, acesso direto a cada formato | Mesma política por rota; custo somente com vCustoInterno; decidir ACH-023 |
| REL-T02 | Estoque positivo/zero/negativo; custo NULL/zero/positivo | Subtotal conhecido, populações explícitas; igualdade ao mínimo |
| REL-T03 | OS dois produtos, dois serviços, descontos item/global, cancelado/aberto/finalizado | Sem multiplicação de JOIN; separar total comercial e recebido |
| REL-T04 | Duas linhas idênticas de produto na mesma OS, IDs diferentes, 1×100 | Preservar duas linhas ou agregar quantidade 2; rápido/custom PDF/XLSX |
| REL-T05 | Produto 2×100, desconto 20, subtotal 180 | Bruto 200 e líquido 180 explicitamente identificados |
| REL-T06 | Lançamento 100, desconto 20 reais, líquido 80, tipo real | Coluna E tipo real, F número 80; paridade PDF |
| REL-T07 | Mesma janela mensal, OS 100/20/80, venda 100/10/90 | Modos MEI concordam para mesma população |
| REL-T08 | Recebimento, estorno, devolução, receita manual, NF e datas divergentes | Reconciliação segundo política de negócio/fiscal aprovada |
| REL-T09 | Duas consultas mesma conexão, mutação intermediária | Sem reuso de snapshot temporário obsoleto |
| REL-T10 | Geração com texto formula-like inofensivo e falha de renderer | Células corretas; temporários removidos; nenhum dado público |

Fixar SHA, MySQL, PHP, bibliotecas, papéis e rotas no laboratório. Nenhuma alteração de código ou produção autorizada por este documento.

### SEM-REV S04 — medidas comparáveis e residual de legado
Reabertos MEI L484–594, PDF financeiro e financeiroLiquido L90–112. MEI rápido vs custom difere desconto para a mesma população e usa vencimento, não necessariamente pagamento; política fiscal não definida (ACH-019). PDF financeiro usa valor_desconto !=0 ou valor, helper usa positivo ou valor−desconto. Testar dados históricos admitidos e paridade antes de promover novo ACH; não fabricar lançamento impossível apenas para demonstrar divergência. Distinguir bruto/líquido, total comercial, movimentação e saldo; não somar projeções e eventos. ACH-020/021/022/023/041 mantidos, artefatos reais pendentes.

## Reuso de evidência focal SKU — ACH-020 (07/12/2026)

[ACHADOS](ACHADOS_REVISAO.md) e [VALIDACAO](VALIDACAO_PENDENTE.md) são a fonte de estados e recibos. DSH-071: UI de OS com duas linhas distintas do mesmo SKU, estoque 20→19→18, relatório rapid 3/R$300 (inclui controle), custom alvo 2/R$200 e controle 1/R$100; XLSX preservou dez colunas e multiplicidade. DSH-101 rapid: PDF real; parser antigo falhou por quebra do cabeçalho em três linhas, runtime original RC2/ND preservado. Aceite offline A22 validou PDF original (3/30000c, dez colunas) sem converter runtime original em PASS. Custom A30: run RC0 com quatro provas, alvo 2/20000c e controle 1/10000c, dez colunas, snapshot comercial preservado. Esses recortes não demonstram vendas avulsas, todas as páginas/layouts, concorrência, desempenho, integração ou produção. Não corrigir SQL de relatório com base apenas no defeito de parser.

Regra transferível: preservar multiplicidade/quantidade e identidade de linhas de origens diferentes; métrica bruta de SKU distinta de líquido/recebido. Não utilizar DISTINCT para apagar ocorrências legítimas. Missão 102, recorte de vendas, permanece estacionada pelo foco de uso próprio. Não retomar, repetir ou ampliar os testes comerciais por este adendo. ACH-020 integral não fechado.
