# QA-TRACE-UI — Relatórios, exportações, interface e desempenho

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: leitura focal de asserts e consultas; nenhuma execução de teste, geração de documento ou medição de desempenho. Complementa [relatórios](RELATORIOS.md), [painel](PAINEL_OPERACIONAL.md), [rastreabilidade geral](TESTES_RASTREABILIDADE.md) e [plano](TESTES_MELHORIAS.md). T1 estrutural, T2 lógica/HTML isolado, T3 SQLite/controller simulado, T4 MySQL, T5 HTTP/browser. Não atribuir cobertura integral por nome de teste.

## 1. Relatórios e impressão

| Requisito | Assert inspecionado | Limite e complemento |
|---|---|---|
| REL-001–008 | [RelatoriosTest L22–73](../../tests/Unit/RelatoriosTest.php#L22-L73), [L304–350](../../tests/Unit/RelatoriosTest.php#L304-L350): definição, ações, campos, formulário GET, formatos e ausência de views antigas | T1/T2; não prova despacho, acesso autorizado nem conteúdo do arquivo exportado. |
| REL-002 | [L75–128](../../tests/Unit/RelatoriosTest.php#L75-L128): HTML mostra venda/estoque, oculta custo, custo desconhecido distinto de zero, subtotal parcial | T2; valores derivados são fornecidos prontos à view; não prova cálculo SQL nem autorização HTTP. QA-025. |
| REL-002 | [L161–181](../../tests/Unit/RelatoriosTest.php#L161-L181): limites de preço/estoque independentes, busca por nome/código | T3; incluir zero/negativo/NULL, limites iguais e invertidos, população rápida vs custom. |
| REL-003 | [L216–236](../../tests/Unit/RelatoriosTest.php#L216-L236): catálogo40 e serviço histórico55×3, subtotal165, faixa por preço histórico | T3 forte; renomeação de catálogo, desconto, fração, nulos e múltiplos clientes. |
| REL-006 | [L267–283](../../tests/Unit/RelatoriosTest.php#L267-L283): descrições filtradas por Pix/Dinheiro e tipo | T3 fixture sem valores monetários; não prova líquido, total ou projeções inativas. QA-026. |
| REL-004/005/007/008 | [REL-T03–09](RELATORIOS.md) já propõem oráculos de multiplicidade, líquido, MEI, filtros e temporárias | Não há assert de cálculo dessas famílias no arquivo RelatoriosTest examinado; pesquisar outros antes de escrever. ACH-019–023/041. |
| REL-001–008 | [SegundaLevaSegurancaTest L20–36](../../tests/Unit/SegundaLevaSegurancaTest.php#L20-L36): helper prefixa apóstrofo em três textos formula-like, número preservado; uso no cliente e temp dir por texto | T2/T1; abrir XLSX real com parser independente, fórmulas/tipos, zero inicial, tabs/CR, todas exportações e cleanup. QA-027. |
| REL-001–008 | [relatorios.test.mjs L13–57](../../tests/js/relatorios.test.mjs#L13-L57): máscara moeda, valor preservado, limpar ID oculto/validade/aria-invalid | T2 DOM simulado; submeter formulário real, evitar cliente antigo após editar/limpar, erro de rede e reset; comparar query emitida com filtro aplicado. |
| Impressão OS | [TrifaseImpressaoTest L34–57](../../tests/Unit/TrifaseImpressaoTest.php#L34-L57): A4 inclui entrega, 500/200/300 e parcial, oculta custo/margem; bloco ausente quando financeiro null | T2 fragmento HTML com dados prontos, não PDF completo, renderer nem fonte dos valores. |
| Impressão OS | [L60–71](../../tests/Unit/TrifaseImpressaoTest.php#L60-L71): cupom inclui entrega e valores sem custo | T2; testar documento completo, A4/cupom, imagens longas, quebras, impressão em viewport estreito, papéis permitidos/negados. |

## 2. Painel, busca e projeções

| Requisito | Assert inspecionado | Limite e complemento |
|---|---|---|
| Agenda | [PainelTest L71–98](../../tests/Unit/PainelTest.php#L71-L98): evento com total150/135, data final, status, faturado e link editável | T2; modelo fornece totais prontos; ACH-026 compara cálculo e fallback real. Verificar XSS no DOM, não apenas prefixo de texto. |
| Painel | [L149–181](../../tests/Unit/PainelTest.php#L149-L181): 11 pendências após 10 adicionais, indicadores não misturam status, cancelado ausente | T3/T2; testar fronteiras de vencimento/pagamento e fila com sobreposição, perfil real. |
| Estoque/caixa | [L226–250](../../tests/Unit/PainelTest.php#L226-L250): baixo estoque ordenado, receita190/despesa25/saldo165, pendente NULL incluso | T3; bom oráculo explícito de líquido, mas não prova mesmo período/métrica em relatório MEI. |
| Painel | [L294–342](../../tests/Unit/PainelTest.php#L294-L342): HTML escapado, sem gráficos antigos, sem blocos sem autorização | T2; fixture booleana não prova autorização controller; nome "cada bloco" testa um perfil de vendas sem nenhum dos outros. QA-028. |
| Agenda | [L344–380](../../tests/Unit/PainelTest.php#L344-L380): projeção exclui total/faturado sem vLancamento, HTML técnico sem campos monetários; checks textuais no controller | T2/T1; teste HTTP de resposta inteira, não só campos visíveis; controle positivo com financeiro. |
| API painel | [ApiPainelPermissoesTest L88–142](../../tests/Unit/ApiPainelPermissoesTest.php#L88-L142): cinco perfis, allow-list de campos e valores105/67.2/458.22, preço/custo independentes, sem vOs nega agenda | T3 forte na projeção, mas logged_user/permission simulados; não verifica contagens sem permissões nem estoque isolado no final. QA-028/ACH-025. |
| Filas especializadas | [TrifasePainelTest L49–81](../../tests/Unit/TrifasePainelTest.php#L49-L81): IDs esperados e contagem da lista concordam, cancelamentos pendentes | T3: mantém oráculo independente de IDs; testes de recusado/cancelado e listagem paginada no painel ativo. |
| Entrega | [L84–90](../../tests/Unit/TrifasePainelTest.php#L84-L90): remove projeção entrega, fila passa a5, OS e eventos financeiros intactos | T3: alteração direta de fixture não é execução do comando de correção; complementar jornada real. |
| Saldo especializado | [L93–120](../../tests/Unit/TrifasePainelTest.php#L93-L120): resumos e total fixo55000c/3 OS, flag/tabela ausente null | T3: preservar oráculo fixo, confirmar consumidores ativos e acesso direto, não só modelo alternativo. |
| Busca rápida | [BuscaGlobalTest L59–110](../../tests/Unit/BuscaGlobalTest.php#L59-L110): serviço sem valor, com vLancamento 120, sem grupos nenhum | T3 simulado; cruzar todos os grupos e busca completa no mesmo perfil, ACH-024. |
| Busca literal | [L113–138](../../tests/Unit/BuscaGlobalTest.php#L113-L138): % literal, checks textuais de permissão/JSON e link | T3/T1; testar _/acentos/Unicode e campos de resposta, URL de ação com autorização real. |
| Busca completa | [ContaEBuscaTest L188–215](../../tests/Unit/ContaEBuscaTest.php#L188-L215): quatro grupos, preço99,90, HTML escapado, cliente sem botão editar | T2: fixture não exercita política de preço separada, grupos ausentes já vazios, não valida ACH-024. |
| Busca JS | [busca.test.mjs L9–66](../../tests/js/busca.test.mjs#L9-L66): setas, lista vazia, termo inicial, atalhos permitidos, formulário não perde digitação | T2: navegador real com respostas fora de ordem, abort, erro/retry, foco/escape e seleção por teclado. |
| Agenda JS | [painel.test.mjs L7–49](../../tests/js/painel.test.mjs#L7-L49): dia local, URL/status, formatação, configuração de gráficos e toggle | T2: configuração de gráfico não prova que painel atual renderiza gráfico; testar agenda real, filtro e fronteira fim exclusivo/inclusivo. |

## 3. Interface, acessibilidade e persistência

| Requisito | Assert inspecionado | Limite e complemento |
|---|---|---|
| Títulos e navegação | [AcessibilidadeTest L9–29](../../tests/Unit/AcessibilidadeTest.php#L9-L29): título e breadcrumb por rota, acentos | T2; validar document.title, heading, ordem de foco e anúncio de erro no browser. |
| Layout 320px | [L31–47](../../tests/Unit/AcessibilidadeTest.php#L31-L47), [L89–117](../../tests/Unit/AcessibilidadeTest.php#L89-L117): classes de grid/topbar, aria e tabindex por texto | T1; nenhuma medida de viewport/overflow nesses testes. QA-029. |
| Contraste e movimento | [L50–86](../../tests/Unit/AcessibilidadeTest.php#L50-L86): ausência de classes translúcidas, cálculo de cores fixas, CSS reduced-motion | T1/T2; medir estilos computados nos temas e estados reais; testar foco visível em todas as superfícies, sem alegar conformidade AA integral. |
| Shell | [layout.test.mjs L9–20](../../tests/js/layout.test.mjs#L9-L20), [L37–104](../../tests/js/layout.test.mjs#L37-L104): estado desktop/mobile, dark mode, storage bloqueado, fetch fake | T2; browser com viewport 320/390/1280 e resize, reload, modal/gaveta, armazenamento bloqueado, sessão nova. |
| Preferência pessoal | [TemaCorTest L198–242](../../tests/Unit/TemaCorTest.php#L198-L242): POST grava próprio usuário ignorando IDs alheios, rejeições com estado preservado e coluna ausente | T3; bom oráculo de efeito lateral; validar CSRF/verbos e persistência em nova sessão real. |

## 4. Lacunas QA-025–030

| ID | Observação estática | Melhoria recomendada |
|---|---|---|
| QA-025 | RelatoriosTest L89–128 fornece preco/estoque/valorEstoque prontos à view; TrifaseImpressaoTest L34–71 fornece saldo pronto ao fragmento. | Manter teste de apresentação; adicionar fluxo DB→controller→arquivo, oráculo independente em centavos, perfil real, comparar documento com registro original. |
| QA-026 | RelatoriosTest L267–283 verifica forma de pagamento numa tabela sem valores; não demonstra total nem exclusão de projeção inativa. | Adicionar pagamentos com vencimento e pagamento distintos, desconto, estorno, pendente e projeção inativa, filtros iguais rápido/custom quando equivalentes; conferir linhas e soma. |
| QA-027 | SegundaLevaSegurancaTest L20–36 verifica strings do helper e presença de temp dir, não conteúdo real da planilha/documento. | Gerar XLSX/PDF/DOCX reais no lab, parser independente, tipos/células/valores/ordem, limpeza em sucesso/falha, tokens/segredos ausentes; testar prefixos formula-like sintéticos sem abrir links. |
| QA-028 | ApiPainelPermissoesTest L138–142 não verifica contagens nem estoque para perfil sem vOs; PainelTest L328–342 só fixa perfil vendas; busca completa testa HTML sem grupos fornecidos. | Matriz de permissões por campo/rota, ausência de campos indevidos e presença dos permitidos; comparar API/web/quick/full, financeiro e custos separados; ACH-023–025. |
| QA-029 | AcessibilidadeTest L38–41 e L97–104 testa classes e contagem de ocorrências, não largura real. Contraste L64–77 calcula cores fixas e verifica DESIGN.md. | Teste browser de overflow documentElement, bounding boxes/elementos visíveis, foco, keyboard, reduced-motion computado, contraste em temas ativos. Revisão humana para leitura e fluxo. |
| QA-030 | RelatoriosTest não chama osRapid/osCustom/skuCustom; as consultas usam temporárias MySQL e fixtures SQLite não demonstram ciclo de vida por conexão. | Teste MySQL com duas chamadas e mutação intermediária, mesma e outra conexão, alternar rápido/custom; verificar totais e presença/ausência de linhas, ACH-041. |

Observações limitadas aos arquivos examinados. Não alegar inexistência de cobertura equivalente em todo repositório. QA-025–030 não são novos defeitos confirmados por execução.

## 5. Refinamentos de jornadas e requisitos não funcionais

- REL-J01 (REL-G01): fixture sintética com OS/vendas, linhas duplicadas intencionais, desconto individual/global, pagamento/estorno, datas distintas e custo NULL. Definir métrica e população por relatório; cruzar PDF/XLSX/DOCX com consultas e cálculo independente. Reproduzir ACH-019–023/026/041. Não impor paridade de métricas diferentes (vencimento vs caixa, bruto vs líquido).
- REL-J02 (REL-G01/AUTH-G01): operador de relatório com/sem vLancamento e vCustoInterno, links e exportação direta; resposta e conteúdo integral, não apenas menu. Gerar dados sintéticos de texto formula-like e nomes com Unicode, abrir com parser independente, verificar nenhuma fórmula ativa inesperada, conteúdo válido e temporários removidos.
- UI-J01 (UI-G01): jornadas recepção/técnico/financeiro/cliente; 320, 390 e 1280 CSS px, zoom e teclado, claro/escuro, lista/agenda/formulário/OS/relatório, sem scroll horizontal da página salvo área explicitamente rolável. Capturar screenshots e métricas do DOM; critérios de foco/ação e controle positivo, não declarar AA por screenshot.
- UI-J02 (UI-G01): busca, autocomplete, mudança de tema e agenda com latência artificial, respostas fora de ordem, falha, retry e dupla ação. Provar que filtros e seleção finais correspondem ao último estado, não há mutação duplicada e permissões são revalidadas no servidor.
- PERF-J01 (PERF-G01): volumes sintéticos de 100/1000/10000 OS como faixas iniciais propostas (não volume produtivo), fixar distribuição de itens, histórico, datas e índices; medir consultas, p50/p95, pico de memória, tamanho de saída, tempo de geração e primeira interação. Repetições frias/quentes separadas, mesma engine e hardware, explain dos selects em lab. Medir falhas/timeouts, sem extrapolar SLA. Testar paginação, buscas, relatórios de período amplo e concorrência com operação comum.

Critérios de aceite: nenhum acesso indevido ou divergência aritmética em fixture aprovada; erro específico e sem efeitos indevidos na negativa; sem regressão não explicada contra baseline medido. Metas de latência, memória, volume e disponibilidade ainda precisam de decisão. Não executar carga nem exportar dados reais. Os cinco refinamentos não aumentam a contagem de famílias independentes; ACH-041 acrescenta uma família focal. Próximo recorte: campos semânticos parciais e entidades legadas, manual de interface e consolidação.

### Revisão adversarial REC-05

[REV-P0 §8](REVISAO_ADVERSARIAL_P0.md) confirma diferenças de projeção mas não política de violação: SKU usa rOs+rVenda, OS usa rOs+vLancamento, corrigido oráculo de ACH-023; busca rápida e completa, ficha e ações precisam política por campo e ensaio HTTP real. Preservar provas de ocultação de grupos e controles positivos. Sem execução.

### SEM-REV S05 — oráculos de saída
Preservar população, identidade, bruto/líquido, desconto, precisão e temporalidade; comparar dados fonte com PDF/XLSX/DOCX efetivos, não apenas presença de texto ou classe. Navegador real para ações/visibilidade/teclado e bloqueio no endpoint; UI não é autorização. Medir desempenho apenas com fixture, configuração, ambiente e resultado reproduzíveis; não aprovar RNF quantitativo por estimativa.
