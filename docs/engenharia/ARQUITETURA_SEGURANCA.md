# ARC-001 — Arquitetura de execução e controles transversais

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Engenharia reversa estática do bootstrap, configuração, MY_Controller, MY_Security, Permission, rotas e contratos de módulos examinados. Diagramas descrevem componentes lógicos e não inventam uma topologia de produção.

## Contexto e componentes

```mermaid
flowchart LR
 equipe[Equipe autenticada] --> web[Servidor HTTP / PHP]
 cliente[Cliente autenticado] --> web
 visitante[Portador de link] --> web
 api[Consumidor API se habilitada] --> web
 web --> ci[index.php / CodeIgniter 3]
 ci --> painel[MY_Controller e controllers internos]
 ci --> mine[Mine]
 ci --> publico[Publico / Publico_cliente / Orcamento_publico]
 ci --> apiv1[Controllers API v1]
 painel --> regras[Models / libraries / helpers]
 mine --> regras
 publico --> regras
 apiv1 --> regras
 regras --> db[(MySQL)]
 regras --> storage[Storage privado]
 regras --> views[Views e respostas]
 views --> web
```

Processo único de aplicação PHP com MVC, dependências Composer em application/vendor (PHP ^8.5, CodeIgniter ^3.1.13) e assets compilados por Node >=22/Tailwind 4. O frontend não é autoridade de regras de negócio. Componentes de cobrança estão no Composer e nas bibliotecas Gateways; sua presença não prova uma integração ativa. Não confundir API condicional com todos os métodos do painel.

### Sequência de inicialização verificada

1. [index.php](../../index.php) carrega Composer/Dotenv e APP_ENVIRONMENT; default pre_installation. Define caminhos do framework e application; require core/CodeIgniter.php.
2. [config.php](../../application/config/config.php) define sessão, base_url, hooks, cookies, CSRF, encoding, logging; [database.php](../../application/config/database.php) define grupo default, Query Builder, driver mysqli por padrão.
3. [autoload.php](../../application/config/autoload.php) carrega database, session, permission e helpers url, audit, date, dd, validation, general, armazenamento, captcha, escape, tema, js, componente, icone, layout, listagem, status; nenhum model global.
4. [routes.php](../../application/config/routes.php) seleciona mapos por padrão e inclui aliases API se habilitada. Roteamento de painel depende da convenção controller/método. Ver [CAT-ROT](CATALOGO_ROTAS.md).
5. [MY_Controller](../../application/core/MY_Controller.php) protege os controllers derivados; controllers públicos e cliente/API têm barreiras próprias. Models e bibliotecas executam operações; views renderizam apresentação.

## Controle de acesso

```mermaid
flowchart TD
 A[MY_Controller construtor] --> B{Sessao logado?}
 B -- nao --> L[Redirect login]
 B -- sim --> C{Usuario grupo senha e validade atuais?}
 C -- nao --> L
 C -- sim --> D{Migrations pendentes?}
 D -- sim --> E[503 exceto atualizarBanco]
 D -- nao --> F{Cadastro 2FA exigido?}
 F -- sim --> G[Redirecionar ativacao salvo rotas permitidas]
 F -- nao --> H[Carregar configuracao e mapa]
 H --> I{Regra da rota concede acesso?}
 I -- nao --> J[403 AJAX ou redirect painel]
 I -- sim --> K[Controller checa acao objeto e estado]
```

| ID | Controle observado | Fonte exata / condição | Oráculo de validação |
| --- | --- | --- | --- |
| SEG-001 | Sessão interna obrigatória | MY_Controller::__construct; session_id e logado | Usuário não autenticado não chega à ação |
| SEG-002 | Revalidar estado a cada requisição | validarSessaoDoUsuario, motivoDeEncerramento: conta inexistente/inativa, expirada, grupo inativo, sessao_versao alterada | Limpar dados e regenerar sessão, redirecionar |
| SEG-003 | Atualizar grupo/exigência 2FA | validarSessaoDoUsuario; consulta estadoDaSessao | Alteração de grupo reflete na próxima requisição |
| SEG-004 | Banco pendente fecha painel | exigirBancoAtualizado; exceção mapos/atualizarBanco; AJAX JSON 503 e tela 503 | Ação normal não executada |
| SEG-005 | Ativação 2FA exigida pelo grupo | exigirDoisFatores; exceções mapos/doisfatores e mapos/ativardoisfatores | Desviar demais rotas para ativação |
| SEG-006 | Negar por default | verificarPermissaoDaRota, regraDaRota, regraPermite, ehRota | Público roteável fora do mapa, false ou inválido: negar |
| SEG-007 | Grupo inativo não concede | Permission::loadPermission where situacao=1; checkPermission usa valor ==1 | Sem grupo ou atividade: false |
| SEG-008 | Limitar delegação de permissões | MY_Controller::podeDelegar; superadmin/admin exceções, demais só códigos próprios | Testar escalada e alteração de último admin no fluxo completo, não inferir só desta função |
| SEG-009 | CSRF padrão ligado | config.php; exclusões api.*+ e csp/report | POST protegido recusa token inválido; API requer contrato próprio |
| SEG-010 | Cookie CSRF distinto | MY_Security::csrf_set_cookie; HttpOnly=false, SameSite=Strict, Secure conforme config; não emitir Secure em HTTP | JS autorizado lê CSRF, cookie de sessão separado |
| SEG-011 | Upload excessivo | MY_Security::csrf_verify, POST CONTENT_LENGTH acima de post_max_size quando limite >0 | 413 antes de validação CSRF |

**Observação:** as exclusões de CSRF são literais da configuração; não as ampliar por conveniência. A barreira do painel não comprova autorização de objeto. A proteção de último administrador, 2FA completo, login, API, recovery, escaping, storage e auditoria requer revisão do código e testes correspondentes; não declarar tais fluxos integralmente auditados.

## Contrato de configuração (valores padrão no código, não valores reais)

| Variável | Default/efeito observado |
| --- | --- |
| APP_ENVIRONMENT | pre_installation no bootstrap |
| APP_BASEURL | http://localhost:8000/ |
| APP_TIMEZONE | America/Sao_Paulo |
| APP_CHARSET | UTF-8 |
| APP_ENCRYPTION_KEY | sem fallback nesta linha de config; segredo obrigatório; não publicar valor |
| APP_SESS_DRIVER | database |
| APP_SESS_COOKIE_NAME | app_session |
| APP_SESS_EXPIRATION | 7200 segundos |
| APP_SESS_SAVE_PATH | ci_sessions |
| APP_SESS_MATCH_IP | false |
| APP_SESS_TIME_TO_UPDATE | 300 segundos |
| APP_SESS_REGENERATE_DESTROY | true pelo helper |
| APP_COOKIE_PREFIX, DOMAIN, PATH | vazio, vazio, / |
| APP_COOKIE_SECURE | resolvido por cookieSecure conforme requisição/proxy |
| APP_COOKIE_HTTPONLY | true pelo helper |
| APP_COOKIE_SAMESITE | Lax, normalizado por cookieSameSite |
| APP_PROXY_IPS | vazio |
| APP_CSRF_PROTECTION | true |
| APP_CSRF_TOKEN_NAME | MAPOS_TOKEN |
| APP_CSRF_COOKIE_NAME | MAPOS_COOKIE |
| APP_CSRF_EXPIRE | 7200 |
| APP_CSRF_REGENERATE | true |
| API_ENABLED | false no routes.php |
| DB_DRIVER | mysqli |
| DB_DSN, DB_PREFIX | vazio |
| DB_HOSTNAME, DB_USERNAME, DB_PASSWORD, DB_DATABASE | exigem configuração própria; não reproduzir placeholders de instalação |
| DB_CHARSET, DB_COLLATION | utf8, utf8_general_ci na config; schema real pode ter sido migrado |
| TRIFASE_PUBLICO_ENABLED | false no helper |
| TRIFASE_PUBLICO_VALIDADE_DIAS | 120; range 1–365 |
| TRIFASE_PUBLIC_BASEURL | base_url padrão validada pelo helper |

Versão de app declarada 5.2.2 não identifica customização; usar SHA de Git. Não copiar defaults para produção sem verificação. O esquema de storage, demais flags, limites de uploads, hooks, CSP, cookies de proxy e configurações de integração serão completados após auditoria dos arquivos correspondentes. Não incluir .env ou segredos em documentos.

## Requisitos não funcionais: estado verificável

| ID | Área | Evidência atual / lacuna |
| --- | --- | --- |
| RNF-SEG-01 | Autorização | mapa 223 entradas e controles acima; testes negativos por operação pendentes |
| RNF-SEG-02 | Isolamento entre clientes | contrato estático do [portal](PORTAL_CLIENTE.md) e [decisão](ORCAMENTO_DECISAO.md); proxy/HTTP precisam de evidência própria |
| RNF-INT-01 | Integridade concorrente | trava OS transacional em mysqli observada; verificar caminhos de escrita, índices e concorrência real |
| RNF-PRIV-01 | Dados privados | projeções e cabeçalhos de portal verificados; classificação global de dados e retenção pendentes |
| RNF-DES-01 | Desempenho | não há SLO medido nesta auditoria; medir carga realista com fixtures e estabelecer metas com proprietário |
| RNF-DISP-01 | Disponibilidade | não foi medida; não inventar SLA ou redundância |
| RNF-REC-01 | Recuperação | comprovar backup restaurável e RPO/RTO em ambiente isolado; sem meta acordada |
| RNF-UX-01 | Acessibilidade e responsividade | requer leitura de views, testes e capturas desktop/mobile |
| RNF-MAN-01 | Manutenibilidade | código, testes e migrations pinados; regras rastreáveis ainda em elaboração |

Nenhuma meta quantitativa sem requisito formal do proprietário ou evidência. Os IDs são identificadores de documentação, não novos requisitos já aprovados.

### Complemento de configuração e qualidade

[RNF-01](REQUISITOS_NAO_FUNCIONAIS.md) registra limites declarados, dependências e metas candidatas. ACH-045: o Compose gera Nginx a partir do template que não contém todas as proteções do arquivo estático; confirmar configuração efetivamente carregada em lab, sem inferir exposição da produção. [ADR-CAND](DECISOES_ARQUITETURA_MAPOS7.md) contém propostas de destino, não decisões aprovadas.

### Complemento SEM-REV S02B — limites de revalidação

MY_Controller L21–87 revalida estado e sessão_versao do operador antes de ações; a etapa parcial Login::verificarDoisFatores não usa essa classe como garantia de versão da senha inicialmente verificada. Ver ACH-055. SEG-004 verifica migrations pendentes, não integridade física (ACH-039/052/054); as outras fronteiras precisam de verificações próprias. Cookie de Mine, sessão assinada do agregado e token do link individual não têm a mesma identidade, escopo ou política de expiração. Não declarar proteção universal por mapa/CSRF do painel.
