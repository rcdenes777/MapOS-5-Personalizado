# MOD-FIN-N — Lançamentos nativos, parcelas e baixa

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [controller](../../application/controllers/Financeiro.php), [model](../../application/models/Financeiro_model.php), [helper](../../application/helpers/financeiro_helper.php), [proteções Trifase](../../application/helpers/trifase_financeiro_helper.php). Não confundir com [obrigação/eventos especializados](FINANCEIRO_OS.md).

| ID | Regra | Fonte |
|---|---|---|
| FNA-001 | Tipo receita/despesa, descrição e nome não vazios até 255, valor positivo, desconto em reais menor que valor, vencimento válido. Calcular líquido em centavos e converter para decimal. | helper L206–293 |
| FNA-002 | Se baixado, data válida e forma obrigatória. control_baixa exige hoje ou mesma data já persistida; sem baixa, pagamento NULL e forma opcional. | helper L256–292 |
| FNA-003 | Vínculo de cliente apenas se ID existente e nome digitado coincide sem diferença de caixa/espaços extremos; caso contrário nome livre e clientes_id NULL. | helper L277–293 |
| FNA-004 | Cadastro permite 1..12 parcelas; entrada só com mais de uma, menor que líquido, data válida; lançamento parcelado não nasce baixado. | helper L307–350 |
| FNA-005 | Entrada é linha separada já baixada; parcelas dividem líquido menos entrada e desconto separadamente, inteiros em centavos, resíduos nas primeiras parcelas. Vencimento mensal mantém dia ou último dia do mês. | helper L157–185, L368–414 |
| FNA-006 | Gravar todas as parcelas em transação, rollback se inserção não afeta uma linha ou status falso; retorno de commit não é checado explicitamente em adicionarVarios. | model L291–313 |
| FNA-007 | Listagem e agregados excluem projeções Trifase inativas, filtros por tipo/status/pesquisa e datas. Movimentações usam data_pagamento; demais usam vencimento. | model L67–137; helper Trifase L4–15 |
| FNA-008 | Líquido em SQL e PHP: valor_desconto se >0; senão valor−desconto. Desconto exibido=max(0,bruto−líquido). Pago se baixado=1; vencido pendente com data antes de hoje. | model const LIQUIDO L16; helper L90–129 |
| FNA-009 | Editar/excluir lançamento com qualquer projeção especializada é recusado, independentemente de flag e ativo. | controller L289–290, L408–409; model L321–345; helper Trifase L12–15 |
| FNA-010 | Excluir lançamento nativo vinculado desfaz faturamento de venda e OS, força status Finalizado, limpa referências; OS recebe histórico. Transação e rollback se delete falhar. | model L342–370 |
| FNA-011 | Se flag financeiro ativa e OS.lancamento aponta ao ID, trava OS durante atualização/exclusão; demais caminhos executam ação direta. | model L373–390 |
| FNA-012 | Criar/editar grava usuarios_id do operador atual; edição não recria parcelas. | controller L310–328 |

## Parcelamento e invariantes

Exemplo sintético: bruto R$ 100,00, desconto R$ 10,00, entrada R$ 20,00, três parcelas. Líquido a parcelar 7000c → 2334/2333/2333. Desconto 1000c → 334/333/333. Brutos 2668/2666/2666. Somando entrada, bruto 10000c, líquido 9000c, desconto 1000c. Não somar bruto e líquido como receitas distintas.

A validação de parcelamento não impede mais parcelas do que centavos líquidos restantes; divisão pode gerar zero. Entrada grava baixado=1 mas validação de data/forma é separada da baixa comum. Ver ACH-011. Não presumir que quantidade de parcelas é identidade persistida: os sufixos estão em descricao, sem coluna de grupo de parcelamento no snapshot.

## Contratos

Adicionar exige aLancamento; editar eLancamento; excluir dLancamento, ID do POST; leitura depende mapa central. Formulário de edição obtém ID da URL. Campos: tipo,descricao,cliente_fornecedor,clientes_id,valor,desconto,data_vencimento,baixado,data_pagamento,forma_pgto,observacoes; cadastro adicional parcelas,entrada,data_entrada. Total líquido e autoria não são aceitos do navegador. O controller renderiza erros ou flash/redirect; 409 para lançamento gerido. Não é contrato JSON API.

A exclusão nativa de um lançamento vinculado pode alterar estado técnico da OS/venda. Não transportar essa convenção automaticamente ao MapOS 7; separar faturamento, pagamentos, andamento e histórico conforme modelo especializado. Ver ACH-007 e os requisitos de integridade de venda.

## Testes

[FinanceiroLancamentoTest](../../tests/Unit/FinanceiroLancamentoTest.php): L184–199 assert de controle de baixa, L201–217 vínculo nome/ID, L221–259 validações de parcelas, L261–314 somas e datas localizados. [FinanceiroListagemTest](../../tests/Unit/FinanceiroListagemTest.php), [FinanceiroTelasTest](../../tests/Unit/FinanceiroTelasTest.php), [FinanceiroOrdensTest](../../tests/Unit/FinanceiroOrdensTest.php). Reproduzir falha transacional, parcelas zero/entrada com controle de baixa, consistência de venda/lançamento, exclusão e flags. Não atribuir resultados de execução ao texto dos testes.

### Exclusão de fatura por canal

[Os_model L213–238](../../application/models/Os_model.php#L213-L238) reconhece baixa por ID ou descrição e exclui somente lançamentos não baixados; [API DELETE L571–575](../../application/controllers/api/v1/OsController.php#L571-L575) não chama esses métodos. ACH-050 em [achados](ACHADOS_REVISAO.md): risco condicional de apagar recebimento/lançamento coincidente ou deixar lançamento legado. Preservar identidade e histórico de baixa; reproduzir antes de patch.

### Complemento SEM-REV S02A — limites de FNA-009/010/011

A guarda de projeção não equivale a uma guarda de baixa do lançamento nativo. FNA-010 atualiza todas as vendas/OS pelo vínculo, independentemente do status anterior, e não chama a transição comercial de estoque da venda; FNA-011 trava uma OS apenas nas condições descritas, não vendas nem todos os vínculos. A transação preserva rollback em falha SQL, mas não torna o status Finalizado um efeito de negócio válido em toda história. Ver sequência alcançável de venda cancelada em ACH-007, preservação de baixa nos canais VEN/FNA em ACH-050. Distinguir receita aberta legítima, receita baixada, avulsa e projeção gerida; não inventar política de retenção nem assumir estado de OS que o fluxo especializado impede.
