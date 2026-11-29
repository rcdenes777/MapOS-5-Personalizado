# MOD-API-CAT — Catálogo, operadores e endpoints comuns

**Estado V-SRC:** baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Complementa [API_V1](API_V1.md), [cliente](API_CLIENTES_CONTRATOS.md) e [OS](API_OS_CONTRATOS.md). Todos os 10 controllers do inventário foram examinados por fonte ao longo dos recortes; não equivale a homologação de 47 handlers, OpenAPI validado, verificação de dispatch indireto ou teste HTTP. As rotas abaixo são relativas a api/v1.

## 1. Produtos — quatro handlers

[ProdutosController L17–269](../../application/controllers/api/v1/ProdutosController.php#L17-L269). JWT de operador, capacidades vProduto/aProduto/eProduto/dProduto por operação. POST/PUT/DELETE negados quando TRIFASE_ESTOQUE_ENABLED; não confundir flag com control_estoque.

| ID | Método | Entrada / resposta / efeitos |
|---|---|---|
| CAT-API-01 | GET produtos ou produtos/{id} | vProduto; search descrição/código, perPage default 20, page 0, ID desc; 200 result lista ou registro/null. precoCompra omitido sem vCustoInterno. |
| CAT-API-02 | POST produtos | aProduto, grupo produtos; descricao, unidade, precoVenda, estoque requeridos, codDeBarra/estoqueMinimo/entrada/saida opcionais; precoCompra opcional com guarda própria; 201 result por insert_id, 400/403/500. |
| CAT-API-03 | PUT produtos/{id} | eProduto, campos por truthiness, custo opcional; grava descrição/unidade/preços/saldo e acumuladores; 200 result, 400/403/500. Não valida grupo produtos; ACH-035. |
| CAT-API-04 | DELETE produtos/{id} | histórico/flag, dProduto, ID, proteção comercial; no legado sem razão exclui linhas de OS/vendas antes do cadastro; 200/400/403/500. |

[Guarda de custo L184–217](../../application/controllers/api/v1/ProdutosController.php#L184-L217): omitir precoCompra preserva na edição; se chave presente exige vCustoInterno E eCustoInterno mesmo se vazia; null/vazio não substitui; valida valorDecimal após retirar vírgulas. A convenção comentada da API é ponto decimal e vírgula de milhar. Não chamar entrada pt-BR aceita por contrato sem prova. Preço de venda e serviço não usam valorDecimal nessa API; POST valida apenas presença, PUT nem grupo completo. [Form validation L61–114](../../application/config/form_validation.php#L61-L114); web [Produtos L111–128](../../application/controllers/Produtos.php#L111-L128) e [Servicos L95–115](../../application/controllers/Servicos.php#L95-L115) validam preço antes de persistir. ACH-035.

[Produtos_model L103–129](../../application/models/Produtos_model.php#L103-L129): se alteração contém estoque e há tabela de razão, transação, trava produto em mysqli, remove campo estoque quando tem histórico, mas não remove entrada/saida/precoCompra. Não concluir que saldo é alterado diretamente nesse caso: resposta pode ser 200 com saldo preservado. Verificar expectativa do cliente, consistência dos acumuladores e custo após histórico, com flag desligada. Se tabela ausente usa update direto. POST com flag ativa no model teria criação e evento inicial, mas endpoint recusa antes. [L72–101](../../application/models/Produtos_model.php#L72-L101). DELETE verifica histórico antes de dProduto; não tratar diferença de erro como exposição confirmada sem política. [Proteção de exclusão L219–269](../../application/controllers/api/v1/ProdutosController.php#L219-L269) delega ao [helper L223–262](../../application/helpers/trifase_orcamento_helper.php#L223-L262), que busca vínculos e trava catálogo/OS quando aplicável. Não afirmar proteção de todo legado sem verificar FKs, ausência de tabelas e concorrência.

## 2. Serviços — quatro handlers

[ServicosController L18–196](../../application/controllers/api/v1/ServicosController.php#L18-L196). Não tem a mesma barreira global da flag estoque nos handlers de catálogo; regras de custo de serviço especializado são outro caminho.

| ID | Método | Entrada / resposta |
|---|---|---|
| CAT-API-05 | GET servicos ou servicos/{id} | vServico; busca nome/descrição, perPage/page, ID desc; 200 lista/registro/null. |
| CAT-API-06 | POST servicos | aServico, grupo servicos (nome obrigatório até 45, descricao opcional até 45, preco obrigatório); remove vírgulas; 201 result obtido por busca textual indevida, ACH-036. |
| CAT-API-07 | PUT servicos/{id} | eServico, ID, nome/preco truthy, descricao opcional, remove vírgulas; 200 result por ID ou 400/500. Zero numérico pode falhar na presença. |
| CAT-API-08 | DELETE servicos/{id} | histórico de custo/uso se tabela existe, dServico, ID, proteção orçamento; exclusão de linhas servicos_os e cadastro; 200/400/403/500. |

[Servicos_model L10–26](../../application/models/Servicos_model.php#L10-L26) trata where como termo literal de LIKE nome/descrição, não cláusula SQL; POST passa texto "descricao = '...'" para esse parâmetro. A resposta não está ligada ao ID inserido; ACH-036. Não classificar como injeção SQL só pela interpolação: o consumidor usa Query Builder LIKE. [L54–93](../../application/models/Servicos_model.php#L54-L93): getById, add true quando uma linha, edit true com affected_rows>=0, delete true quando uma linha. PUT inexistente pode retornar sucesso/null; GET inexistente numérico já retorna 200 status true/null. Compatibilidade não homologada. Serviço com vínculo protegido não pode ser excluído, mas ramo legado depende da tabela de custo; confirmar preservação de histórico por configuração, não remover dados reais.

## 3. Operadores — oito handlers, incluindo autenticação

[UsuariosController L28–242](../../application/controllers/api/v1/UsuariosController.php#L28-L242).

| ID | Método | Contrato |
|---|---|---|
| USR-API-01 | GET usuarios ou usuarios/{id} | cUsuario; pesquisa de ativos por nome (até 5, objeto id→label/idUsuarios, label composto por nome e telefone; sem ordem explícita e sem filtro de expiração/grupo nessa busca; [Api_model L31–45](../../application/models/Api_model.php#L31-L45)) ou lista perPage/page; registro por ID; campos públicos do model, sem senha; 200, ausência pode ser status false ou result null. |
| USR-API-02 | POST usuarios | cUsuario; grupo usuarios de validação, CPF/email únicos por consulta; grupo existente ativo e delegável; hash senha; 200 result por insert_id; ausência de resposta de falha explícita; ACH-037. |
| USR-API-03 | PUT usuarios/{id} | próprio perfil ou cUsuario para outro; helper plano de edição, grava e audita; 200 registro/400/401/403/404/500 conforme plano. |
| USR-API-04 | DELETE usuarios/{id} | cUsuario, não próprio/super admin, existência, grupo delegável, referências em quatro tabelas; chama delete e ignora retorno, 200 sucesso; ACH-038. |
| USR-API-05 | POST login | email/password, totp quando aplicável; 200 access_token/permissions e refresh opcional; 401/403/429. |
| USR-API-06 | POST refresh | refresh_token; rotação, validação situação/expiração e família; 200 novos tokens, 401 recusa. |
| USR-API-07 | POST logout | refresh_token; revoga, sempre 200 para descarte local; não é prova de revogação em todos os cenários. |
| USR-API-08 | GET conta | logged_user, result principal decodificado + cadastro sem senha, level atual e URL de imagem; 200. |

[api_helper L69–162](../../application/helpers/api_helper.php#L69-L162): próprio usuário ignora grupo/situação/expiração; senha nova exige atual correta e mínimo 8 caracteres; outro exige cUsuario, proteção do principal, alcance do grupo atual e do novo; valida email e duplicidade. Grupo existente não implica ativo em todos os caminhos do helper de delegação ([L174–187](../../application/helpers/api_helper.php#L174-L187)); ver ACH-005 e não afirmar elevação efetiva sem ativação/permite. POST usa grupo de validação com senha required|trim ([L115–184](../../application/config/form_validation.php#L115-L184)), mas não o validador de mínimo do PUT/web ([usuarios_helper L187–238](../../application/helpers/usuarios_helper.php#L187-L238)). Validar também situação, data, UF, normalização de CPF/e-mail; diferença de validações não equivale à ocorrência em todos os registros.

[Usuarios_model L117–141](../../application/models/Usuarios_model.php#L117-L141) referências os/vendas/lancamentos/garantias; não é inventário completo de FKs históricas. [L170–212](../../application/models/Usuarios_model.php#L170-L212) edit revoga refresh e incrementa versão por senha/desativação, senha incrementa versão web quando coluna existe; delete remove códigos de recuperação antes da conta, sem transação explícita nesse método. [usuarioApiGravarEdicao L204–213](../../application/helpers/api_helper.php#L204-L213) captura nome antes de revogar token próprio. Não inferir sucesso de revogação por resposta HTTP isolada. Login/refresh/logout/conta: [L249–477](../../application/controllers/api/v1/UsuariosController.php#L249-L477), [API_V1](API_V1.md) e ACH-003/014/015/030; autenticação de cliente distinta [ClientLoginController L21–96](../../application/controllers/api/v1/client/ClientLoginController.php#L21-L96), sem refresh no handler, limite compartilhado com área cliente e token type client + tv.

## 4. Endpoints comuns e inventário

[ApiController L17–115](../../application/controllers/api/v1/ApiController.php#L17-L115): GET raiz e calendário já detalhados em [painel](PAINEL_OPERACIONAL.md), ACH-025. GET emitente exige logged_user e retorna appName e emitente (ou false), sem guarda cEmitente explícita; confirmar projeção pretendida, não tratar dados comerciais como segredo por definição. GET audit exige cAuditoria, perPage/page, logs do Audit_model, sem filtro adicional do handler. Verificar limite e retenção, nenhum dado real em evidências. [Rotas](../../application/config/routes_api.php) e [REST_Controller](../../application/libraries/REST_Controller.php). Acesso a métodos sem alias, verbos, CORS, limite e configurações de API exigem validação HTTP; inventário não é prova de exposição de todos os métodos.

## 5. Evidência de testes e matriz focal

[ApiProdutosCustosTest L9–15](../../tests/Unit/ApiProdutosCustosTest.php#L9-L15) apenas assert textual da chamada de proteção; [L17–101](../../tests/Unit/ApiProdutosCustosTest.php#L17-L101) controller simulado + SQLite verifica custo omitido, preservado na ausência, 403 sem ambas capacidades e 200 com ambas. [ServicosTest L24–60](../../tests/Unit/ServicosTest.php#L24-L60) valorDecimal, busca, padrões controller e DDL; [ServicoExclusaoSemVinculoTest L28](../../tests/Unit/ServicoExclusaoSemVinculoTest.php#L28) exclusão sem vínculo. [ApiSegurancaTest L52–165](../../tests/Unit/ApiSegurancaTest.php#L52-L165) helper de edição, senha atual/mínimo, grupo, email e proteção principal; [L229–285](../../tests/Unit/ApiSegurancaTest.php#L229-L285) revogação/auditoria e senha omitida; [L318–370](../../tests/Unit/ApiSegurancaTest.php#L318-L370) delegação. Não extrapolar para criação/exclusão HTTP e MySQL.

| ID | Fixture / oráculo — pendente de execução |
|---|---|
| CAT-T01 | Preço válido ponto decimal e vírgula de milhar; negativo, inválido, fora de faixa, zero numérico/string, estoque 0/negativo/fracionário; comparar POST/PUT/web, estado intacto nas recusas, SQL mode real. |
| CAT-T02 | Cadastro serviço com descrição simples e vazia, dois nomes iguais/diferentes; resposta identifica exatamente insert_id e linha; controle sem coincidência textual e concorrência. |
| CAT-T03 | Produto com histórico e flag off, alterar saldo/acumuladores/custo por API autorizada; comparar saldo e razão, resposta explícita para campo ignorado; flags on e sem histórico como controles. |
| CAT-T04 | Custo ausente/vazio/zero, capacidades independentes e válidas, list/detail/write; verificar preço armazenado e ausência de custo na saída negada. |
| CAT-T05 | Exclusão com uso em OS/venda, orçamento negociado e razão; testar cada dependência isolada, rollback, concorrência com inclusão, permissões antes de leitura de estado. |
| USR-T01 | Criar operador com senha sintética abaixo do mínimo versus 8+, demais campos válidos e grupo delegável; comparar POST/PUT/web; hash apenas no banco. |
| USR-T02 | DELETE autorizado com referência impedindo exclusão ou falha controlada, sem outra guarda negativa; verificar HTTP, log, conta e códigos de recuperação; sucesso somente quando efetivamente removida. |
| USR-T03 | Próprio/outro, grupo inativo/inexistente/maior, super admin, troca de senha/expiração/situação, token em uso e histórico; testar revalidação real e ausência de mutações indevidas. |
| CAT-T06 | GET/PUT ID inexistente, paginação vazia/zero/limites, busca textual, emitente/audit por perfil, dispatch e API desabilitada; distinguir status HTTP de status de negócio. |

MapOS 7: comando único de catálogo/identidade, moeda explícita, validação de domínio anterior ao banco, resposta atrelada à PK inserida, invariantes do estoque e privilégio independentes de canal e confirmação somente após persistência. Nenhuma correção autorizada.

### Complemento de respostas

[API-OUT-02](API_SAIDAS_OPERADORES.md) registra envelopes e mensagens; ACH-047 formaliza edição de alvo inexistente e ACH-048 o ramo de falha de criação de operador sem resposta explícita. Testes HTTP e política de erros pendentes; não confundir no-op legítimo com ID ausente.

### SEM-REV S03 — semântica de atualização e autorização
CAT-API-03 pode preservar estoque por histórico mesmo com flag desligada, não inferir sucesso da alteração de saldo por 200; distinguir zero rows de ausência do alvo (ACH-047). USR-API-02, 04 e 07 têm limites distintos de confirmação de persistência (ACH-048/038, revogação). USR-API-05/06/08: login checa 2FA, refresh não revalida grupo ativo/exigência, conta só logged_user. ACH-030 complementado. Capacidade negada por Permission permanece proteção real; testar grupo inativo sem presumir todas rotas abertas. Não transplantar envelopes inconsistentes como requisitos.
