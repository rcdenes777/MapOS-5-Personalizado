# SEC-AUTH — Login, sessão, limitação e recuperação de senha

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC dos fluxos lidos. Complementa [API](API_V1.md), [permissões](CLIENTES_USUARIOS_PERMISSOES.md), [arquitetura](ARQUITETURA_SEGURANCA.md). Não declarar segurança operacional sem verificar configuração e testes.

## Operador e cliente: fronteiras diferentes

| ID | Regra | Fonte |
|---|---|---|
| AUTH-001 | Login operador valida email/senha, consulta limite antes da senha, mensagem genérica para credencial incorreta; expiração/grupo depois de senha certa. | [Login L34–79](../../application/controllers/Login.php#L34-L79) |
| AUTH-002 | Com TOTP ativo, regenera sessão e cria desafio pendente com email, expiração e tentativas; senha sozinha não inicia sessão operacional. | Login L81–96 |
| AUTH-003 | Segundo passo exige POST/desafio vigente, verifica bloqueio e conta novamente, aceita TOTP ou recuperação; contador só zera após autenticação completa. | Login L113–172 |
| AUTH-004 | Sessão de operador regenera ID, grava id_admin, grupo, sessao_versao, identidade e logado. Grupo que exige 2FA sem ativação limita acesso à ativação. | Login L191–205 |
| AUTH-005 | MY_Controller revalida conta existente/ativa/não expirada, grupo ativo, versão da sessão; atualiza grupo e exigência 2FA pelo banco a cada requisição. | [MY_Controller L21–87](../../application/core/MY_Controller.php#L21-L87) |
| AUTH-006 | Cliente tem login distinto; limite no escopo cliente; regenera ID e grava cliente_id/conectado/isCliente. | [Mine L219–283](../../application/controllers/Mine.php#L219-L283) |
| AUTH-007 | clienteLogado verifica sessão e marcadores, mas não revalida versão de credencial nem existência da conta neste método. Consultas de cada recurso ainda devem validar titularidade. | Mine L862–869 |
| AUTH-008 | Cliente altera apenas cadastro da própria sessão; troca de email/senha exige senha atual; senha nova incrementa token_versao da API pelo model. | Mine L337–371; [Conecte_model L174–190](../../application/models/Conecte_model.php#L174-L190) |
| AUTH-009 | Logout de operador/cliente destrói sessão; redirecionamento interno. Não equivale automaticamente a revogar família de refresh API. | Login L25–32; Mine L45–49 |

Configuração padrão do framework: driver database, ci_sessions, expiração 7200s, regeneração 300s, destruição da anterior true, comparação de IP false. Cookie HttpOnly e SameSite Lax por default; Secure depende de HTTPS confiável/override. [config L404–444](../../application/config/config.php#L404-L444). Defaults não são recibo do runtime. Chave e cookie jamais documentados com valores reais.

## Limites de tentativas

[Limite_login](../../application/libraries/Limite_login.php) separa usuário, cliente, confirmação de senha e reset. Painel e API compartilham escopo por tipo de identidade. Contadores por email normalizado e IP, HMAC-SHA256 com encryption_key; SHA256 simples quando vazia. Defaults: 5 falhas por email, 20 por IP, janela de inatividade 3600s, bloqueio de 60s dobrando até 3600s. Sucesso apaga contador do email, não do IP. Sem tabela, proteção desliga e registra erro. Limpeza de registros parados >1 dia sem bloqueio vigente.

[registrarFalha L134–178](../../application/libraries/Limite_login.php#L134-L178) faz leitura, incremento em PHP e UPDATE/INSERT separados. Concorrência pode perder incrementos; não confundir com limite geral API, que usa incremento SQL ON DUPLICATE KEY UPDATE por janela fixa de minuto. [REST_Controller L450–477](../../application/libraries/REST_Controller.php#L450-L477): chave HMAC do IP, janela floor(epoch/60), 429 e Retry-After se contador acima do limite; OPTIONS/limite<=0/tabela ausente não contabilizados. Ver ACH-014.

## Recuperação de senha do cliente

| ID | Regra | Fonte |
|---|---|---|
| RESET-001 | Pedido limitado por IP/email no escopo reset, mesmo sucesso para conta ausente ou bloqueio; cada pedido admitido conta. | Mine L165–189 |
| RESET-002 | Token aleatório, persistir hash em resets_de_senha, invalidar pendentes do mesmo email, prazo 3600s. | Mine L17–18,L191–214 |
| RESET-003 | Consulta pelo hash, formato validado, hash_equals, token não utilizado e expiração futura. | Mine L1187–1205 |
| RESET-004 | Link/manual apresenta formulário somente para token vigente e cliente correspondente. | Mine L105–162 |
| RESET-005 | Salvar nova senha 8..72 e confirmação; verificar token e cliente, gravar password_hash e marcar token utilizado em duas operações distintas. | Mine L63–102 |
| RESET-006 | Token original aparece no corpo HTML do email enfileirado, inclusive link e código manual. A tabela de reset guarda hash, mas a fila não é repositório livre de segredos. | Mine L1208–1244; [template L156–164](../../application/views/conecte/emails/clientenovasenha.php#L156-L164) |
| RESET-007 | Migration de 20261009010000 marca tokens antigos pendentes como utilizados; não reativa no down. | [migration](../../application/database/migrations/20261009010000_invalidate_plain_password_reset_tokens.php) |

Consumo e mudança de senha não têm uma fronteira transacional única no caminho lido. O model de reset atualiza por ID sem condição token_utilizado=0 e aceita affected_rows>=0. Ver ACH-012. O link de recuperação contém token no caminho; política de log, referer e cache precisa de validação independente. Não inferir que a mitigação do portal agregado se aplique a esse fluxo.

## Testes a verificar

[LoginTest](../../tests/Unit/LoginTest.php), [LimiteLoginTest](../../tests/Unit/LimiteLoginTest.php), [SessaoELimiteTest](../../tests/Unit/SessaoELimiteTest.php), [TokenRecuperacaoTest](../../tests/Unit/TokenRecuperacaoTest.php). Testes focais: revogação de sessão após senha alterada (painel/cliente/API), desafio TOTP iniciado antes de mudança de credencial, limite concorrente, consumo único sob concorrência, rollback ao falhar marcação de token, expiração/reemissão, isolamento de cliente. Usar somente identidades sintéticas e gateway de email fake; nenhum teste executado nesta etapa.

### Complemento SEM-REV S02B — estado de autenticação parcial

AUTH-002/003: desafio de 5 min guarda email, expiração e tentativas, não ID/versão de senha verificada. O segundo passo relê conta, verifica fator e registra a versão atual em nova sessão; a troca de senha administrativa incrementa versão para invalidar sessões abertas, mas não vincula o desafio prévio. ACH-055, oráculo de troca entre etapas, sem classificar como bypass do fator. AUTH-007/008 e RESET-005: alteração de senha em Mine usa Conecte_model::edit, que incrementa versão API; o reset marca consumo em chamada distinta. Não propagar a proteção de sessão interna para Mine. Logout, revogação de credencial e revogação de uma capacidade pública são operações distintas; matriz de canais em SEM-REV S02B.
