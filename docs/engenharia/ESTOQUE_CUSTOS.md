# MOD-EST — Estoque, razão por linha e custos internos

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [Trifase_estoque_model](../../application/models/Trifase_estoque_model.php) e ações [Trifase_estoque](../../application/controllers/Trifase_estoque.php). [Esquema físico](banco/OPERACOES.md#trifase_estoque_eventos). Não é auditoria de todos os consumidores de estoque.

## Requisitos

| ID | Regra observada e critério | Fonte |
|---|---|---|
| EST-001 | Movimento exige operador positivo e operação 16–64 [a-zA-Z0-9_-]; tipo da lista; quantidade positiva exceto contagem/inicial (aceitam 0); máximo 1.000.000, inicial 99.999.999. | movimentar L36–50 |
| EST-002 | Custo nullable ou 0..9.999.999.999 centavos; entrada exige custo conhecido; data YYYY-MM-DD entre 1900-01-01 e hoje, motivo não vazio até 2000, origem até 100. | movimentar, dataValida L271 |
| EST-003 | Movimento de OS exige vínculo os_id/os_item_id; demais tipos não aceitam vínculo. Conferir linha produtos_os da mesma OS e produto e quantidade <= quantidade da linha. | movimentar L48–68 |
| EST-004 | Razão de baixa por linha = max(0, -SUM(quantidade)) dos tipos os_saida/os_devolucao/os_consumo/os_conciliacao; ausência de tabela/coluna → 0, não prova de baixa. | saldoBaixaDaLinha L23–34 |
| EST-005 | Devolução só com baixa suficiente para toda a quantidade atual da linha; se não, retorna null sem movimento. Devolução/consumo/conciliação limitados ao saldo de baixa, zero retorna null. | movimentar L69–77 |
| EST-006 | Contagem exige saldo esperado exatamente igual ao saldo sob trava; rejeita desatualizado, aceita contagem zero. | movimentar L80–83 |
| EST-007 | Estoque nunca negativo nem acima de 2147483647; entrada altera precoCompra de referência, não preço de venda. | movimentar L84–96 |
| EST-008 | Atualizar saldo e registrar evento em mesma transação; replay idêntico retorna evento existente; conflito de hash recusa. | movimentar L53–102, transacao/reenvio |
| EST-009 | Capturar custo unitário na inclusão do item nativo: produto usa precoCompra vigente ou null, serviço usa última definição ou null. Capturar descrição e quantidade: inteira para produto, decimal persistido para serviço (ACH-001). | [capturarItem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L106), [quantidadeCusto](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L225) |
| EST-010 | Definir custo de serviço com motivo, versão esperada do último evento ou 0, custo inteiro em centavos; gravar novo evento, preservar anteriores. | definirServico L137–154 |
| EST-011 | Complementar/corrigir custo do item sob trava OS, item pertence à OS e tipo, comparar versão anterior, gravar evento com quantidade preservada (inteira para produto, decimal para serviço); não alterar preço comercial. | [registrarCustoItem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L191) |
| EST-012 | Resumo usa a última versão do custo unitário em centavos por linha e a quantidade atual persistida (produto inteiro, serviço decimal sem truncamento). Multiplica e arredonda uma única vez por linha ao centavo mais próximo, meio centavo para cima (HALF_UP); soma os valores de linha, sem arredondar novamente o total. Custo ou quantidade desconhecidos mantêm valor null; zero conhecido é distinto. Em OS Cancelado, mantém linhas e exclui valores e desconhecidos dos agregados. Excesso do limite inteiro é rejeitado. | [resumoOs](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L156), [quantidadeCusto](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L225), [custoDaLinha](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L245) |
| EST-013 | Exibir histórico ordenado ID desc, filtro data/tipo e página de 50 registros. | historico L9–21 |

## Movimento e efeito físico

| Tipo | Efeito em produtos.estoque | quantidade no evento |
|---|---|---|
| entrada | +Q; atualizar precoCompra | +Q |
| saida, os_saida, venda_saida, legado_saida, troca_saida | -Q | -Q |
| os_devolucao, venda_devolucao, legado_entrada | +Q (OS com condições EST-005) | +Q |
| contagem | saldo final = Q | Q - saldo anterior |
| inicial | manter saldo | saldo existente; saldo_antes gravado 0 |
| os_consumo, os_conciliacao | manter saldo | +Q limitado à baixa; encerra parte da razão sem entrada física |

Não somar todos os eventos para deduzir saldo físico: consumo/conciliação registram baixa resolvida sem movimentação física. Exemplo: saída 3 da linha, consumo 1 → razão pendente 2; estoque não volta 1. Se quantidade atual da linha excede a baixa comprovada, os_devolucao retorna null. A chamada superior de cancelamento define como conciliar/excluir a linha; ver [cancelamento](CANCELAMENTO_OS.md). Não equiparar null retornado a sucesso de devolução.

Custo de compra é referência para novos usos, não FIFO/média ponderada. Custo histórico é snapshot ou correção explícita. No baseline histórico d2f9b2e0, o resumo truncava a quantidade de serviço para inteiro. ACH-001 corrigiu esse comportamento: no candidato publicado `d80976f8db089db48e2077cec78b3b364a0a4aab`, captura, correção e resumo preservam a fração persistida e o custo em centavos é arredondado uma vez por linha (HALF_UP). Exemplo aritmético: 0,5 × 15 centavos = 7,5 centavos → 8 centavos; 1,5 × R$ 80,00 = R$ 120,00. O aceite focal DSH-059 permanece intacto; não equivale a homologação de todos os consumidores. Nenhuma mudança de algoritmo nesta documentação.

## Contratos HTTP

GET/HEAD/POST para trifase_estoque/{produto|servico|os}/{id}, demais verbos 405. Permissões cumulativas; erro domínio 422/runtime 500. Sucesso redirect à tela. POST exige confirmar='1'.

| Ação | Leitura | Escrita adicional | Campos POST |
|---|---|---|---|
| produto | vProduto | eProduto; entrada exige vCustoInterno+eCustoInterno | tipo entrada/saida/contagem, quantidade 0..1000000, custo só entrada, data, motivo, operacao, esperado só contagem |
| servico | vServico+vCustoInterno | eServico+eCustoInterno | custo, motivo, anterior>=0, operacao |
| os | vOs+vCustoInterno | eOs+eCustoInterno | tipo, item positivo, custo, anterior>=0, motivo, operacao |

Produto pode mostrar histórico mesmo com flag desligada se há eventos. Serviço/OS exigem flag e tabelas de custo. O controller filtra tipos de consulta por whitelist própria, que não inclui todos os tipos do model (ex.: troca_saida e legado_saida). Não documentar filtro universal.

## Semântica dos campos

| Tabela/campo | Significado observado |
|---|---|
| trifase_estoque_eventos.produto_id | produto movimentado |
| tipo/origem | categoria do evento e origem textual da ação |
| quantidade | delta físico ou quantidade de conciliação/inicial conforme tabela acima |
| saldo_antes/saldo_depois | saldos registrados; inicial usa antes=0 |
| custo_unitario_c | custo informado, nullable, centavos |
| data_movimento/criado_em | data do fato vs instante de registro |
| os_id/os_item_id | vínculo lógico à OS e linha de produto; ambos validados com produto_id |
| motivo/usuario_id/operacao/payload_hash/id | justificativa, autor, chave/hash e identidade do evento |
| trifase_os_custos.os_id/tipo/item_id | linha de OS polimórfica produto→produtos_os.idProdutos_os, servico→servicos_os.idServicos_os; FK apenas OS |
| quantidade/custo_unitario_c | quantidade capturada (produto inteiro, serviço decimal); custo unitário de referência nullable, em centavos. O snapshot físico de 29/11 registra INT; a [migration de 04/12](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/database/migrations/20261204010000_trifase_custo_quantidade.php) do candidato define DOUBLE NOT NULL. Não afirmar schema vivo. |
| descricao/origem | descrição capturada ou motivo de correção, origem distingue inclusão e custo informado |
| id/usuario_id/criado_em/operacao/payload_hash | versão/evento e auditoria |
| trifase_servico_custos.servico_id/valor_c | serviço e custo unitário conhecido em centavos |
| anterior | versão anterior esperada, não FK; 0 para primeira |
| motivo/id/usuario_id/criado_em/operacao/payload_hash | justificativa e auditoria |

A descrição é semântica da escrita observada; campos adicionais não explicados devem ser rastreados em outros writers. Consultar [dicionário físico](banco/OPERACOES.md) para tipos reais e índices.

## Testes localizados (nome, não execução)

[TrifaseEstoqueTest](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php) (candidato publicado):
- EST-002/007/008: [TrifaseEstoqueTest::testEntradaAtualizaReferenciaPreservaVendaEReenvioNaoDuplica](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L45).
- EST-007: [TrifaseEstoqueTest::testSaidaInsuficienteNaoAlteraSaldoOuHistorico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L59).
- EST-006: [TrifaseEstoqueTest::testContagemExigeSaldoEsperadoEAceitaZerar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L69).
- EST-009/010/011: [TrifaseEstoqueTest::testCustoNoUsoNaoMudaComPrecoFuturoNemIncluiLegadoComoZero](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L80), [TrifaseEstoqueTest::testServicoSnapshotMantemCustoAnteriorAposAlteracao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L123), [TrifaseEstoqueTest::testCustoExplicitoLegadoIdempotentePreservaVersoesERecusaItemOutraOs](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L132).
- EST-009/011/012, ACH-001: [TrifaseEstoqueTest::testServicoFracionarioArredondaPorLinhaEPreservaQuantidade](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L92), [TrifaseEstoqueTest::testCapturaECorrecaoPreservamFracaoEHistorico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L107).
- EST-012: [TrifaseEstoqueTest::testCanceladaNaoSomaCustosEReativacaoPreservaReferencia](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L142).
- EST-008: [TrifaseEstoqueTest::testRollbackExternoReverteItemSaldoECusto](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L150).
- EST-004/005: [TrifaseCancelamentoTest::testDevolucaoParcialMantemSaldoDaLinhaECustoEPerdaNaoVoltaAoEstoque](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L470), [TrifaseCancelamentoTest::testLinhaSemBaixaComprovadaConciliaSemUsarMovimentoDeOutraLinha](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L527), [TrifaseCancelamentoTest::testFalhaNaDevolucaoParcialReverteMovimentoEQuantidade](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L553).

Pendências: consumidores em Os, API, Vendas, Produtos, migrations de inicialização e proteção com flag desativada; asserts residuais, concorrência real e consumidores/telas não cobertos pelo aceite focal de quantidade fracionária ACH-001/059. Não propor mudanças funcionais com base apenas na leitura.

## Evidência focal de estoque ordinário — DSH-087/089/098 (06/12/2026)

Candidato `d80976f8db089db48e2077cec78b3b364a0a4aab`. DSH-087, recibo `dsh/MAPOS-DSH-087/RECIBO-ESTOQUE-ORDINARIO.md`: modelos reais/MySQL 8.4.11, linha de duas peças previamente persistida; entrada via Trifase_estoque_model::movimentar, baixa e devolução via Produtos_model::updateEstoque. Estoque 5→8→6→8; saldo líquido da linha 0→0→2→0. Razão: entrada +3, os_saida −2, os_devolucao +2, estes dois ligados à OS/linha; histórico decrescente. Sete checks, RC0, manifesto 7/7 reportados. FKs reabilitadas antes dos movimentos; não prova criação/exclusão da linha, devolução parcial, repetição, concorrência nem custo histórico. Revisão independente limitada, sem rerun.

DSH-089: UI cria OS e inclui duas peças; estoque 10→8. DSH-098: fixture/jornada de publicação e aprovação, estoque 10→8 pela inclusão e 8→8 durante a publicação/aprovação; sem nova baixa. Não somar as duas jornadas como se fossem uma única execução, nem inferir que toda transição de estado preserva saldo. A fonte do movimento permanece a linha e sua razão, não status isolado. Ver [Orçamento](ORCAMENTO_PUBLICACAO.md), [QA core](TESTES_MODULOS_CRITICOS.md) e [reconciliação](RECONCILIACAO_100.md).
