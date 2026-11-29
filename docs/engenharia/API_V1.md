# API v1 — Inventário de handlers e contratos de autenticação

Baseline: `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`. Extração estática de `routes_api.php` e dos 10 controllers da API. Estado V-SRC para a existência de handlers/aliases e INV para os contratos completos. **Não é uma especificação OpenAPI homologada**: parâmetros dinâmicos, validações em helpers, corpos JSON, tipos, permissões indiretas e códigos emitidos por dependências precisam de leitura adicional. Ausência de um valor na tabela não significa ausência de controle. 

## 1. Roteamento e limites

A API é condicionada a API_ENABLED; REST_Controller::__construct retorna 404 também para acesso direto quando desligada. Em produção, chave JWT insegura (ausente/curta/placeholder) gera 503. REST_Controller::_remap resolve nome + verbo; se inexistente, tenta index_<verbo> passando o nome como argumento; se nenhum handler, 405. Portanto o mapeamento de aliases por prefixo abaixo **não prova** a validade de cada combinação verbo/número de argumentos. Não assumir que método ausente sempre resulte 405 sem testar fallback. [Rotas](../../application/config/routes_api.php) · [REST_Controller](../../application/libraries/REST_Controller.php#L754).

## 2. Inventário de handlers (47)

Campos listados são literais detectados em chamadas get/post/put/delete/patch no corpo do método; referências de permissão e status HTTP são as constantes/chamadas explícitas detectadas. Não interpretar a lista de permissões como expressão AND/OR. Os links apontam para a linha da declaração.

### ApiController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/ApiController.php#L17) | GET | api/v1 | logged_user | — | vOs, vLancamento, vProduto, vCustoInterno | OK |
| [calendario_get](../../application/controllers/api/v1/ApiController.php#L46) | GET | api/v1/calendario | logged_user | get:status, get:start, get:end | vOs, vLancamento | UNAUTHORIZED, OK |
| [emitente_get](../../application/controllers/api/v1/ApiController.php#L76) | GET | api/v1/emitente | logged_user | — | — | OK |
| [audit_get](../../application/controllers/api/v1/ApiController.php#L92) | GET | api/v1/audit | logged_user | get:perPage, get:page | cAuditoria | UNAUTHORIZED, OK |

### ClientesController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/ClientesController.php#L17) | GET | api/v1/clientes; api/v1/clientes/(:num) | logged_user | get:search, get:perPage, get:page | vCliente | UNAUTHORIZED, OK |
| [index_post](../../application/controllers/api/v1/ClientesController.php#L71) | POST | api/v1/clientes; api/v1/clientes/(:num) | logged_user | post:senha, post:documento, post:nomeCliente, post:contato, post:telefone, post:celular, post:email, post:rua, post:numero, post:complemento, post:bairro, post:cidade, post:estado, post:cep, post:fornecedor | aCliente | UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [index_put](../../application/controllers/api/v1/ClientesController.php#L130) | PUT | api/v1/clientes; api/v1/clientes/(:num) | logged_user | put:documento, put:nomeCliente, put:contato, put:telefone, put:celular, put:email, put:rua, put:numero, put:complemento, put:bairro, put:cidade, put:estado, put:cep, put:fornecedor, put:senha | eCliente | UNAUTHORIZED, BAD_REQUEST, OK, INTERNAL_SERVER_ERROR |
| [index_delete](../../application/controllers/api/v1/ClientesController.php#L182) | DELETE | api/v1/clientes; api/v1/clientes/(:num) | logged_user | — | dCliente | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, NOT_FOUND, OK, CONFLICT |

### OsController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/OsController.php#L102) | GET | api/v1/os; api/v1/os/(:num) | logged_user | get:search, get:status, get:from, get:to, get:perPage, get:page | vOs | UNAUTHORIZED, OK, NOT_FOUND |
| [index_post](../../application/controllers/api/v1/OsController.php#L200) | POST | api/v1/os; api/v1/os/(:num) | logged_user | post:status, post:dataInicial, post:dataFinal, post:termoGarantia, post:garantias_id, post:clientes_id, post:usuarios_id, post:garantia, post:descricaoProduto, post:defeito, post:observacoes, post:laudoTecnico | aOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [index_put](../../application/controllers/api/v1/OsController.php#L327) | PUT | api/v1/os; api/v1/os/(:num) | logged_user | put:status, put:dataInicial, put:dataFinal, put:termoGarantia, put:garantias_id, put:clientes_id, put:usuarios_id, put:garantia, put:descricaoProduto, put:defeito, put:observacoes, put:laudoTecnico | eOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, OK, INTERNAL_SERVER_ERROR |
| [index_delete](../../application/controllers/api/v1/OsController.php#L488) | DELETE | api/v1/os; api/v1/os/(:num) | logged_user | — | dOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, OK, INTERNAL_SERVER_ERROR |
| [desconto_post](../../application/controllers/api/v1/OsController.php#L589) | POST | api/v1/os/(:num)/desconto | logged_user | post:tipoDesconto, post:desconto | eOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [produtos_post](../../application/controllers/api/v1/OsController.php#L651) | POST | api/v1/os/(:num)/produtos; api/v1/os/(:num)/produtos/(:num) | logged_user | post:preco, post:quantidade, post:idProduto | eOs, vCustoInterno | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [produtos_put](../../application/controllers/api/v1/OsController.php#L743) | PUT | api/v1/os/(:num)/produtos; api/v1/os/(:num)/produtos/(:num) | logged_user | put:preco, put:quantidade | eOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, NOT_FOUND, OK, INTERNAL_SERVER_ERROR |
| [produtos_delete](../../application/controllers/api/v1/OsController.php#L826) | DELETE | api/v1/os/(:num)/produtos; api/v1/os/(:num)/produtos/(:num) | logged_user | — | eOs | FORBIDDEN, UNAUTHORIZED, NOT_FOUND, OK, INTERNAL_SERVER_ERROR |
| [servicos_post](../../application/controllers/api/v1/OsController.php#L876) | POST | api/v1/os/(:num)/servicos; api/v1/os/(:num)/servicos/(:num) | logged_user | post:preco, post:quantidade, post:idServico | eOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [servicos_put](../../application/controllers/api/v1/OsController.php#L956) | PUT | api/v1/os/(:num)/servicos; api/v1/os/(:num)/servicos/(:num) | logged_user | put:preco, put:quantidade | eOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, NOT_FOUND, OK, INTERNAL_SERVER_ERROR |
| [servicos_delete](../../application/controllers/api/v1/OsController.php#L1026) | DELETE | api/v1/os/(:num)/servicos; api/v1/os/(:num)/servicos/(:num) | logged_user | — | eOs | FORBIDDEN, UNAUTHORIZED, NOT_FOUND, OK, INTERNAL_SERVER_ERROR |
| [anotacoes_post](../../application/controllers/api/v1/OsController.php#L1071) | POST | api/v1/os/(:num)/anotacoes; api/v1/os/(:num)/anotacoes/(:num) | logged_user | post:anotacao | eOs | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [anotacoes_delete](../../application/controllers/api/v1/OsController.php#L1128) | DELETE | api/v1/os/(:num)/anotacoes; api/v1/os/(:num)/anotacoes/(:num) | logged_user | — | eOs | FORBIDDEN, UNAUTHORIZED, NOT_FOUND, OK, INTERNAL_SERVER_ERROR |
| [anexos_get](../../application/controllers/api/v1/OsController.php#L1168) | GET | api/v1/os/(:num)/anexos; api/v1/os/(:num)/anexos/(:num) | logged_user | get:miniatura | vOs | UNAUTHORIZED, NOT_FOUND |
| [anexos_post](../../application/controllers/api/v1/OsController.php#L1190) | POST | api/v1/os/(:num)/anexos; api/v1/os/(:num)/anexos/(:num) | logged_user | — | eOs | FORBIDDEN, UNAUTHORIZED, NOT_FOUND, INTERNAL_SERVER_ERROR, CREATED |
| [anexos_delete](../../application/controllers/api/v1/OsController.php#L1301) | DELETE | api/v1/os/(:num)/anexos; api/v1/os/(:num)/anexos/(:num) | logged_user | — | eOs | FORBIDDEN, UNAUTHORIZED, OK, INTERNAL_SERVER_ERROR |

### ProdutosController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/ProdutosController.php#L17) | GET | api/v1/produtos; api/v1/produtos/(:num) | logged_user | get:search, get:perPage, get:page | vProduto | UNAUTHORIZED, OK |
| [index_post](../../application/controllers/api/v1/ProdutosController.php#L63) | POST | api/v1/produtos; api/v1/produtos/(:num) | logged_user | post:precoVenda, post:codDeBarra, post:descricao, post:unidade, post:estoque, post:estoqueMinimo, post:saida, post:entrada | aProduto | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [index_put](../../application/controllers/api/v1/ProdutosController.php#L119) | PUT | api/v1/produtos; api/v1/produtos/(:num) | logged_user | put:descricao, put:unidade, put:precoVenda, put:estoque, put:codDeBarra, put:estoqueMinimo, put:saida, put:entrada | eProduto | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, OK, INTERNAL_SERVER_ERROR |
| [index_delete](../../application/controllers/api/v1/ProdutosController.php#L219) | DELETE | api/v1/produtos; api/v1/produtos/(:num) | logged_user | — | dProduto | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, INTERNAL_SERVER_ERROR, OK |

### ServicosController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/ServicosController.php#L18) | GET | api/v1/servicos; api/v1/servicos/(:num) | logged_user | get:search, get:perPage, get:page | vServico | UNAUTHORIZED, OK |
| [index_post](../../application/controllers/api/v1/ServicosController.php#L61) | POST | api/v1/servicos; api/v1/servicos/(:num) | logged_user | post:preco, post:nome, post:descricao | aServico | UNAUTHORIZED, BAD_REQUEST, CREATED, INTERNAL_SERVER_ERROR |
| [index_put](../../application/controllers/api/v1/ServicosController.php#L105) | PUT | api/v1/servicos; api/v1/servicos/(:num) | logged_user | put:nome, put:preco, put:descricao | eServico | UNAUTHORIZED, BAD_REQUEST, OK, INTERNAL_SERVER_ERROR |
| [index_delete](../../application/controllers/api/v1/ServicosController.php#L154) | DELETE | api/v1/servicos; api/v1/servicos/(:num) | logged_user | — | dServico | FORBIDDEN, UNAUTHORIZED, BAD_REQUEST, INTERNAL_SERVER_ERROR, OK |

### UsuariosController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/UsuariosController.php#L28) | GET | api/v1/usuarios; api/v1/usuarios/(:num) | logged_user | get:search, get:perPage, get:page | cUsuario | UNAUTHORIZED, OK |
| [index_post](../../application/controllers/api/v1/UsuariosController.php#L75) | POST | api/v1/usuarios; api/v1/usuarios/(:num) | logged_user | post:permissoes_id, post:nome, post:rg, post:cpf, post:cep, post:rua, post:numero, post:bairro, post:cidade, post:estado, post:email, post:senha, post:telefone, post:celular, post:dataExpiracao, post:situacao | cUsuario | UNAUTHORIZED, BAD_REQUEST, FORBIDDEN, OK |
| [index_put](../../application/controllers/api/v1/UsuariosController.php#L140) | PUT | api/v1/usuarios; api/v1/usuarios/(:num) | logged_user | — | cUsuario | BAD_REQUEST, OK, INTERNAL_SERVER_ERROR |
| [index_delete](../../application/controllers/api/v1/UsuariosController.php#L192) | DELETE | api/v1/usuarios; api/v1/usuarios/(:num) | logged_user | — | cUsuario | UNAUTHORIZED, BAD_REQUEST, NOT_FOUND, FORBIDDEN, OK |
| [login_post](../../application/controllers/api/v1/UsuariosController.php#L249) | POST | api/v1/login | ver corpo/dependências | post:email, post:password | — | UNAUTHORIZED, TOO_MANY_REQUESTS, OK |
| [refresh_post](../../application/controllers/api/v1/UsuariosController.php#L369) | POST | api/v1/refresh | ver corpo/dependências | post:refresh_token | — | UNAUTHORIZED, OK |
| [logout_post](../../application/controllers/api/v1/UsuariosController.php#L411) | POST | api/v1/logout | ver corpo/dependências | post:refresh_token | — | OK |
| [conta_get](../../application/controllers/api/v1/UsuariosController.php#L466) | GET | api/v1/conta | logged_user | — | — | OK |

### ClientCobrancasController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/client/ClientCobrancasController.php#L21) | GET | api/v1/client/cobrancas | logged_client | — | — | NOT_FOUND, OK |

### ClientComprasController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [index_get](../../application/controllers/api/v1/client/ClientComprasController.php#L26) | GET | api/v1/client/compras; api/v1/client/compras/(:num) | logged_client | — | — | NOT_FOUND, OK |

### ClientLoginController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [login_post](../../application/controllers/api/v1/client/ClientLoginController.php#L21) | POST | api/v1/client/auth | ver corpo/dependências | post:email, post:password | — | TOO_MANY_REQUESTS, UNAUTHORIZED, OK |

### ClientOsController.php

| Handler | Verbo | Aliases candidatos | Autenticação explícita | Campos lidos literalmente | Permissões explícitas | Status explícitos |
|---|---|---|---|---|---|---|
| [Index_get](../../application/controllers/api/v1/client/ClientOsController.php#L28) | GET | api/v1/client | logged_client | — | — | OK |
| [os_get](../../application/controllers/api/v1/client/ClientOsController.php#L52) | GET | api/v1/client/os; api/v1/client/os/(:num) | logged_client | — | — | OK, NOT_FOUND |
| [os_post](../../application/controllers/api/v1/client/ClientOsController.php#L131) | POST | api/v1/client/os; api/v1/client/os/(:num) | logged_client | post:descricaoProduto, post:defeito, post:observacoes | — | BAD_REQUEST, INTERNAL_SERVER_ERROR, CREATED |
| [anexo_get](../../application/controllers/api/v1/client/ClientOsController.php#L209) | GET | api/v1/client/os/(:num)/anexos/(:num) | logged_client | get:miniatura | — | NOT_FOUND |

## 3. Autenticação — contratos observados

Fonte: [Authorization_Token](../../application/libraries/Authorization_Token.php), [Refresh_token](../../application/libraries/Refresh_token.php), [UsuariosController](../../application/controllers/api/v1/UsuariosController.php#L249), [ClientLoginController](../../application/controllers/api/v1/client/ClientLoginController.php#L21), [REST_Controller](../../application/libraries/REST_Controller.php#L2278), [jwt.php](../../application/config/jwt.php).

| ID | Endpoint | Entrada/saída observada |
|---|---|---|
| API-AUTH-01 | POST api/v1/login | JSON email/password, totp quando necessário. 200 status/message/result(access_token, token_type, expires_in, permissions, refresh_token quando disponível). 401 credencial inválida/expirada ou 2FA ausente/incorreto; 403 two_factor_setup_required se grupo exige 2FA não ativado; 429 Retry-After por limite de login. |
| API-AUTH-02 | POST api/v1/refresh | JSON refresh_token; 200 novo access_token e refresh_token, token_type Bearer, expires_in, permissions; 401 token recusado ou conta inválida/desativada/expirada. Substituir token anterior. |
| API-AUTH-03 | POST api/v1/logout | JSON refresh_token; revoga família se encontrada; 200 status true/message independentemente de retorno da revogação. Limpar tokens locais. |
| API-AUTH-04 | POST api/v1/client/auth | JSON email/password; 200 result.access_token somente; 401 credencial inválida; 429 Retry-After. Não pressupor refresh para cliente. |
| API-AUTH-05 | Requisição protegida | Authorization: Bearer <access_token>; parser extrai segundo segmento do header. Sem header → 401, inválido/tipo errado/versão incorreta → 403. Operador e cliente são tipos distintos. |

JWT HS256 com API_JWT_KEY, iat/exp/API_TIME; sem tolerância de relógio na decodificação. Token legado sem exp usa API_TIME e duração configurada. Claims de operador: uid,email,permissao,type=user,tv e sid quando refresh; cliente: uid,nome,email,type=client,tv. Token assinado não é criptografado; não inserir segredos nos claims. Permissão efetiva de operador consultada no banco, não confiada ao claim. Versão tv comparada com token_versao; incremento invalida token quando coluna disponível. Operador deve existir e situacao=1; cliente deve existir. A verificação de expiração da conta no login/refresh é explícita; logged_user não chama chk_date no trecho examinado, portanto não alegar que a expiração da conta é revalidada diretamente em todo access token. getById foi conferido no recorte posterior: consulta por ID sem filtro de expiração e inclui dataExpiracao. Ver ACH-030 e [contratos da área do cliente](API_CLIENTES_CONTRATOS.md); reprodução HTTP pendente.

## 4. Renovação, revogação e campos persistidos

Refresh aleatório 32 bytes base64url, armazenar SHA256; família aleatória 16 bytes hex, duração padrão 2592000s configurável. Access token com família tem teto 3600s. Token usado, revogado ou expirado não gira. UPDATE condicionado a usado_em IS NULL permite um vencedor; se token usado reaparece após mais de 10s, revogar família; dentro da tolerância recusar sem revogar. Nova emissão na mesma família. Sem tabela, emitir retorna null e login mantém access token. A marcação e emissão estão em chamadas distintas no trecho examinado; não afirmar atomicidade integral sem teste de falha. familiaAtiva verifica ausência de registros revogados na família; não exige existência de linha por si só. Logout e revogação de usuário atualizam revogado_em. Não reproduzir credenciais no documento.

| Campo(s) | Significado observado |
|---|---|
| api_refresh_tokens.usuario_id/familia | operador e grupo de tokens da sessão; vínculo lógico com usuarios, não FK física |
| token_hash | SHA256 de refresh, nunca token original |
| criado_em/expira_em/usado_em/revogado_em | emissão, prazo, consumo, revogação |
| ip/user_agent | metadados limitados a 45/255 caracteres |
| id | chave do registro usada no UPDATE condicional |
| usuarios.token_versao / clientes.token_versao | versão aceita dos access tokens |

## 5. Recortes aprofundados

[API de clientes, cadastro e validade do principal](API_CLIENTES_CONTRATOS.md): branches de resposta, propriedade, projeções, criação pelo cliente, PIX, CRUD de clientes e expiração administrativa. Mantém o inventário dos 47 handlers; não é homologação integral.

[API de OS por operadores](API_OS_CONTRATOS.md): 16 handlers, guardas condicionais, transação, cabeçalho, itens, descontos, estoque, anotações e anexos; quatro achados adicionais e matriz focal. Execução pendente.

[API de catálogo, operadores e endpoints comuns](API_CATALOGO_USUARIOS_CONTRATOS.md): contratos restantes, validação, privilégios, custo e exclusão; inventário de dez controllers revisto por fonte. Não é OpenAPI ou aceite HTTP.

## 6. Critérios de validação pendentes

Verificar por endpoint: tipo de token, perfil/permissões, posse de objeto, conteúdo permitido, tipo/limite de campo, status e corpo de sucesso/erro, efeito persistido, idempotência, concorrência e fallback _remap. Conferir API desativada, JWT insegura, login/rate limit, 2FA, refresh concorrente/replay, revogação e acesso entre perfis. [ApiAutenticacaoTest](../../tests/Unit/ApiAutenticacaoTest.php), [ApiDesligadaTest](../../tests/Unit/ApiDesligadaTest.php), [ApiSegurancaTest](../../tests/Unit/ApiSegurancaTest.php), [ApiOsSegurancaTest](../../tests/Unit/ApiOsSegurancaTest.php), [ApiPainelPermissoesTest](../../tests/Unit/ApiPainelPermissoesTest.php). Nenhum desses testes foi executado nesta etapa. Completar contrato de payloads de todos os handlers após leitura dos corpos e teste no lab; não usar inventário como SDK.

### SEM-REV S03 — validade do principal e dispatch
API-AUTH-01/02/05 têm guardas diferentes: novo login confere exigência 2FA, refresh confere expiração mas não grupo ativo/2FA, logged_user confere situação, versão e família, não os três controles administrativos. A permissão por ação consulta grupo ativo; conta/emitente só exigem principal. ACH-030 ampliado, sem novo ID. O desafio web ACH-055 não se confunde com login API em uma chamada. AUTH-G01 deve testar troca da política durante família válida, grupo inativo e acesso/refresh em contextos independentes. _remap tenta index_VERBO se nome não existe e passa nome como primeiro argumento; não assumir 405 universal. Completar matriz de aliases x verbos, número/tipo de argumentos e handlers indiretos no HTTP real; não inventar OpenAPI.
