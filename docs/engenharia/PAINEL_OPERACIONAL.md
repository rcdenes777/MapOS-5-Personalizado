# MOD-PAI — Painel operacional, agenda, busca global e fronteira API

**Estado:** V-SRC — fontes do baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b; nenhuma execução nova. Separar caminhos efetivamente ligados ao controller, helpers reutilizáveis, views sem rota demonstrada e testes de funções isoladas. [Achados](ACHADOS_REVISAO.md), [API](API_V1.md), [relatórios](RELATORIOS.md).

## 1. Entrada, permissões e gerações de interface

[Mapos::index L15–107](../../application/controllers/Mapos.php#L15-L107) constrói o início comum, condicionado por capacidade. [permissions_map L185–210](../../application/config/permissions_map.php#L185-L210) permite index/pesquisar/buscaRapida a operador autenticado e exige vOs para calendário. A autorização transversal continua no MY_Controller. A flag [trifaseInterfacePiloto L5–9](../../application/helpers/trifase_interface_helper.php#L5-L9) altera apresentação, não habilita automaticamente os módulos de negócio.

| ID | Capacidade / condição | Contrato observado |
|---|---|---|
| PAI-001 | cSistema | Aviso pasta install presente e manutenção; não são medidas de saúde do negócio. |
| PAI-002 | vOs | Contagem por status, agenda e, no piloto, filas operacionais e lista filtrada. |
| PAI-003 | vLancamento | Aviso de lançamentos pendentes vencidos ou vencendo hoje; total/faturamento no evento da agenda. |
| PAI-004 | vProduto | Aviso de estoque baixo; link para listagem com o filtro correspondente. |
| PAI-005 | aOs ou aVenda | Atalho Nova OS tem precedência, senão Nova venda. Não é autorização de gravação por si só. |
| PAI-006 | vVenda, rFinanceiro | Flags computadas no início, mas o caminho atual não produz gráfico de balanço nem bloco de vendas. Não atribuir comportamento anterior ao painel atual. |

[View mapos/painel L1–107](../../application/views/mapos/painel.php#L1-L107): sem piloto, dois KPIs fixos e agenda; com piloto, painel de filas e, ao selecionar filtro, lista no lugar da agenda. Sem qualquer capacidade do vetor pode, mensagem de boas-vindas; ter somente permissão que não produz bloco pode deixar início pouco informativo. Sem pendências, seção de atenção omitida. Não inferir métricas exibidas por nome do helper.

## 2. Filas e semântica operacional (PAI-007)

[Trifase_os_fila L11–69](../../application/libraries/Trifase_os_fila.php#L11-L69) centraliza filtros; [Trifase_painel_model L10–30](../../application/models/Trifase_painel_model.php#L10-L30) conta por status e por fila disponível. [Mapos::index L39–65](../../application/controllers/Mapos.php#L39-L65) valida allow-list de fila, entrega, status; fila tem precedência sobre status. Os_model::contar/listar usam o mesmo aplicador; lista ordenada por idOs DESC, paginação per_page com mínimo 1 e offset limitado à última página. [Os_model L114–205](../../application/models/Os_model.php#L114-L205).

| Fila | Predicado | Pré-condições adicionais ao piloto |
|---|---|---|
| andamento | Aberto, Aprovado, Em Andamento, Aguardando Peças | nenhuma no opcoes |
| orcamentos | Orçamento ou Negociação | nenhuma no opcoes |
| retirada | Finalizado ou Cancelado; sem linha de entrega ativa com evento_id não nulo | flag entrega + tabela estado |
| retornos | status diferente de Finalizado, Cancelado, Faturado; vínculo de retorno e última avaliação cobertura avaliacao (default quando ausente) | flag retorno + tabelas retornos/eventos |
| recusados | status Orçamento recusado, estado ativo, evento recusar da versão ativa e versão ainda vigente conforme model | flag orçamento + estado/eventos/versões |
| cancelamentos | não Cancelado; último evento solicitar/retirar/confirmar é solicitar | tabela cancelamentos |

Recusas vigentes: [L71–91](../../application/libraries/Trifase_os_fila.php#L71-L91) clona Query Builder para preservar consulta original, seleciona candidatas, verifica versaoVigente e filtra IDs; sem IDs usa 1=0. Avaliar custo com volume; não afirmar N+1 sem medir consultas internas. Fila inválida em aplicar retorna sem restrição; controller normal valida antes, verificar outros consumidores antes de reutilizar o método.

[View painel-filas](../../application/views/trifase/painel-filas.php#L3-L56) apresenta Abertos, Em orçamento, Aguardando aprovação do cliente (Negociação), Aprovado, Em andamento, Aguardando peças e filas especializadas disponíveis. Não mostra o total agregado andamento/orcamentos diretamente. Retornos e cancelamentos podem sobrepor outros indicadores; somá-los não representa número de OS únicas. Status de aprovação não equivale a evento de aceite de orçamento; previsão não equivale a entrega efetiva. Não atribuir estados financeiros a nomes técnicos.

[Lista do painel](../../application/views/trifase/painel-lista.php#L2-L39): número, cliente, previsão, status, entrega condicional, ação Continuar conferência em cancelamentos; filtro de entrega todas/pendente/entregue; link de volta ao calendário. [trifaseEntregaFiltrar](../../application/helpers/trifase_entrega_helper.php#L26-L42) limita a Finalizado/Cancelado e usa presença de estado de entrega, exige também tabela eventos. Diferença de pré-condição entre opcoes retirada e filtro entrega não prova falha em esquema completo; testar ausência parcial em lab. [Trifase_cancelamentos](../../application/controllers/Trifase_cancelamentos.php#L20-L33) revalida visualização, não converter link em permissão para confirmar.

## 3. Agenda de previsão (PAI-008)

[Mapos::calendario L832–868](../../application/controllers/Mapos.php#L832-L868): valida start/end via dataIsoParaYmd, responde JSON 400 se ausentes/inválidos/invertidos; status fora de OS_STATUS_VARIANTES é ignorado. [Mapos_model::calendario L309–334](../../application/models/Mapos_model.php#L309-L334) filtra dataFinal entre limites inclusivos e status opcional, INNER JOIN cliente ([L224–233](../../application/models/Mapos_model.php#L224-L233)). Não filtra entrega efetivamente registrada, cancelamento ou faturamento por default. Agenda é previsão de OS, não registro de retirada.

[painelEventoDaOs L132–159](../../application/helpers/painel_helper.php#L132-L159) produz id string, título, start YYYY-MM-DD, allDay true, extendedProps com número, cliente, status/variante, entrada, previsão, equipamento truncado, URLs. urlEditar somente se eOs e isEditable; total/faturado somente vLancamento. Com financeiro, subtotal de linha com desconto positivo; senão preco×quantidade. Total global valor_desconto positivo ou soma. [Os_model::listar L114–146](../../application/models/Os_model.php#L114-L146) usa outra fórmula para produtos e fallback de preço/quantidade de serviços legados (ACH-026). Não chamar valor da agenda de saldo a receber.

[JS L32–49](../../assets/js/modules/painel/painel.js#L32-L49) usa datas locais; [L133–212](../../assets/js/modules/painel/painel.js#L133-L212) FullCalendar pt-br, listMonth até 639px, dayGridMonth acima, alternância e filtro com refetch; modal usa textContent, links condicionais, toast em erro. Confirmar contrato do limite final da versão local da biblioteca (cliente pode tratar fim como exclusivo, servidor inclui), status não previsto no conjunto de pills e acessibilidade real. Não inferir vazamento por data de borda sem reprodução.

## 4. Consultas antigas e projeção financeira (PAI-009)

[Trifase_painel_model L25–55](../../application/models/Trifase_painel_model.php#L25-L55) contém operacional() com listas limitadas a seis, ordenadas por dataFinal, sem data ou zero no fim e ID desc; financeiroOs() retorna null se indisponível, senão quantidade e saldo_c positivo de obrigações formalizadas. [Trifase_financeiro_busca L44–97](../../application/libraries/Trifase_financeiro_busca.php#L44-L97): total_c = bruto − desconto − créditos ativos; recebido_c = receber − estornar − devolver − reembolsos ativos; saldo pendente total_c > recebido_c. Não somar dívida antiga sem apuração nem confundir projeção com caixa.

Existe [view trifase/painel](../../application/views/trifase/painel.php), funções de balanço e gráficos em [painel_helper](../../application/helpers/painel_helper.php) e [painel.js](../../assets/js/modules/painel/painel.js). O Mapos::index lido termina em mapos/painel, chama resumoOperacional, não operacional/financeiroOs; não afirma que a view alternativa seja inalcançável em todo repositório, mas não é saída deste caminho. Testes de helpers/views isolados não provam exposição em runtime. Localizar outros consumidores antes de reaproveitar.

## 5. Busca transversal (PAI-010)

[Mapos::pesquisar L370–394](../../application/controllers/Mapos.php#L370-L394): termo trim e até 100 chars, pesquisa completa vazia não consulta; Mapos_model::pesquisar consulta quatro grupos antes de filtrar pela permissão vCliente/vOs/vProduto/vServico; limites 15/15/50/15. Consulta clientes nome/telefone/celular/documento, OS ID/descrição, produtos código/descrição, serviço nome. Sem paginação integral nesse caminho; não chamar contagem de total de todos os resultados.

[Mapos::buscaRapida L400–447](../../application/controllers/Mapos.php#L400-L447): somente entrada string; termo vazio é permitido para lista inicial; model consulta quatro grupos com 5 por grupo, select limitado, ordem nome/ID/descrição. JSON termo, grupos (somente não vazios e permitidos), todos URL da busca completa; Cache-Control private,no-store. Produto e serviço têm preços condicionados a vLancamento, enquanto [view pesquisa L49–78](../../application/views/mapos/pesquisa.php#L49-L78) exibe preços sem essa condição (ACH-024). Modelo consulta grupos negados antes da filtragem; não equivale a exposição na resposta, mas contraria comentário do controller e princípio de minimização. [Mapos_model L115–174](../../application/models/Mapos_model.php#L115-L174).

Busca rápida OS inclui cliente/status e busca por nome do cliente; completa não tem JOIN cliente nesse grupo. Busca completa permite ações de edição por e*; não verifica isEditable por linha como agenda. Testar acesso direto e coerência entre caminhos. Não afirmar proteção de todos os campos só por ocultar grupos.

## 6. Dashboard API (PAI-011)

[Rotas API L8–11](../../application/config/routes_api.php#L8-L11) e [ApiController L17–74](../../application/controllers/api/v1/ApiController.php#L17-L74): GET api/v1 exige logged_user; responde 200 status/message/result com seis contagens globais antes dos checks de módulo. Com vOs, até 10 OS Aberto e 10 Em Andamento sem ordenação explícita; estoqueBaixo somente dentro do ramo vOs e com vProduto. PrecoVenda condicionado a vLancamento, precoCompra a vCustoInterno. Sem vOs omite listas, mas não contagens (ACH-025). Não generalizar escopo a acesso por cliente; esta é API de operadores.

GET api/v1/calendario requer vOs, nega com 401; usa status livre ou null, defaults start primeiro dia/end último dia do mês, não passa pelo normalizador/validação web; devolve result.start/end/allOs com objetos do model, não eventos FullCalendar. Autorização financeira na seleção. Testar entradas malformadas, limites e status desconhecido; não afirmar mesmo código HTTP ou erro de driver sem executar. Ver [API_V1](API_V1.md).

## 7. Asserts lidos e cenários focais

| Requisito | Fonte de teste e oráculo observado | Limite |
|---|---|---|
| PAI-002/003/004 | [PainelTest L149–180](../../tests/Unit/PainelTest.php#L149-L180): pendentes até hoje, contagens de Aberto e Negociação; [L294–365](../../tests/Unit/PainelTest.php#L294-L365): sem gráfico/saldo, agenda, avisos e ocultação financeira | View/teste focal, não execução real atual |
| PAI-007 | [TrifasePainelTest L49–91](../../tests/Unit/TrifasePainelTest.php#L49-L91): contagem=lista, cancelamentos confirmados/retirados excluídos, correção entrega sem mudar OS/financeiro | MySQL/flags completos e paridade atual a executar |
| PAI-009 | [TrifasePainelTest L93–128](../../tests/Unit/TrifasePainelTest.php#L93-L128): saldo 55000c/3 OS, flags ausentes null, zero de data no fim | Model isolado, não implica presença no início |
| PAI-008 | [PainelTest L71–97](../../tests/Unit/PainelTest.php#L71-L97), [L344–380](../../tests/Unit/PainelTest.php#L344-L380): texto, total, campos omitidos, filtro allow-list; [painel.test.mjs L7–20](../../tests/js/painel.test.mjs#L7-L20) datas locais e URL | Borda de intervalo, valores legados, acessibilidade e contrato real |
| PAI-010 | [BuscaGlobalTest L59–110](../../tests/Unit/BuscaGlobalTest.php#L59-L110): serviços sem detalhe de preço, grupos negados omitidos; [ContaEBuscaTest L188–218](../../tests/Unit/ContaEBuscaTest.php#L188-L218): busca completa, quatro grupos, preço e ocultação de grupos | Não prova paridade de autorização por campo |
| PAI-011 | [ApiPainelPermissoesTest L105–142](../../tests/Unit/ApiPainelPermissoesTest.php#L105-L142): projeção de campos conforme perfil, subtotal, estoque, ausência de listas sem vOs e calendário 401 | Não estabelece política para seis contagens ou vProduto sem vOs |

| ID | Fixture e oráculo (não executados) |
|---|---|
| PAI-T01 | Perfil sem módulos, perfil técnico, balcão, financeiro, estoque: comparar HTML/JSON/consulta, atalhos e autorização real; não aceitar ausência de texto como prova de ausência de consulta. |
| PAI-T02 | OS em cada status, pedido de cancelamento ativo/retirado/confirmado, entrega registrada/corrigida, retorno em avaliação e recusa vigente/superada; contar e listar mesmos IDs por fila; sobreposição explícita. |
| PAI-T03 | Flags on/off, schema completo e ausência sintética de uma tabela em ambiente descartável; sem inventar zero ou consulta inválida. |
| PAI-T04 | Agenda com data limite, nula/zero, cliente ausente, status não reconhecido e intervalos inválidos; conferir previsão, retirada real, data local, links e resposta por perfil. |
| PAI-T05 | OS legado com preço/quantidade serviço nulos/zero, catálogo conhecido, descontos por item e global; comparar listagem, agenda, relatório, detalhe e API; decidir métrica explícita. |
| PAI-T06 | Busca rápida/completa com perfil sem vLancamento mas com vProduto/vServico, dados sintéticos de preço; conferir HTML/JSON, permissões de cada rota e controle positivo. |
| PAI-T07 | API operador sem módulos e operador só estoque; alterar contagens sintéticas por tabela, verificar política de metadados e disponibilidade de estoque. |
| PAI-T08 | Formalização, pagamento parcial, estorno, crédito, devolução e fatura antiga; comparar financeiroOs/model canônico sem confundir valor não apurado com zero; verificar qual consumidor está ligado. |
| PAI-T09 | Mobile 390px e desktop, navegação teclado, foco modal, filtros/erros, transição lista/agenda; capturas de ambas gerações separadas. |

Para MapOS 7: uma fonte de verdade por métrica, filtros autorizados antes de consultar, contrato explícito de campos, filas sobrepostas identificadas e distinção técnica/financeira/entrega. Não copiar função morta nem alegar bug de autorização sem política e reprodução.

### SEM-REV S04 — filtros e significado de métricas
Fila retirada exige flag + tabela de estado; filtro/consulta entrega também exige eventos. Em esquema incompleto, não inferir disponibilidade plena de ação pelo contador (ACH-052/054 e PAI-T03). Agenda JS usa periodo.start/end e o model inclui dataFinal <= end; validar semântica do limite do FullCalendar lockado e não alterar consumidor API que usa o mesmo model sem contrato. KPIs de status e filas podem sobrepor; não confundir saldo de obrigação, valor comercial, retirada e previsão. Ver ACH-024/025/026 e REL-T03/PAI-T05.
