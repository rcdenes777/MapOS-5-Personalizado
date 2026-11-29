# API-OUT-02 — Respostas de autenticação, cadastro, catálogo e endpoints comuns

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC, leitura de 25 handlers; complementa [API-OUT-01](API_SAIDAS_MENSAGENS.md) (seis handlers protegidos do cliente) e [inventário](API_V1.md). [API-OUT-03](API_SAIDAS_OS.md) complementa os 16 handlers OS. Não é OpenAPI validado nem execução HTTP. Status indicados são argumentos explícitos ao response; autenticação, dispatcher, exceptions, driver e formato efetivo podem alterar a resposta. Não padronizar contrato legado implicitamente. Nas tabelas, S=true, F=false são valores de status no corpo, não status HTTP. "sem result" descreve ramo, não schema global.

## 1. Endpoints comuns (quatro handlers)

[ApiController L17–115](../../application/controllers/api/v1/ApiController.php#L17-L115), principal operador. Ver [painel](PAINEL_OPERACIONAL.md).

| ID | Handler e sucesso | Negativa / observações |
|---|---|---|
| OUT-01 | GET raiz: 200 S Dashboard, result.countOs/clientes/produtos/servicos/garantias/vendas | Contagens antes das guardas; com vOs acrescenta osAbertas/osAndamento/estoqueBaixo (lista vazia sem vProduto); vLancamento/vCustoInterno filtram projeções. ACH-025. |
| OUT-02 | GET calendario: 200 S OSs do período., result.start/end/allOs | 401 F Você não está autorizado a Visualizar OSs; defaults primeiro/último dia mês; status opcional; vLancamento controla valores. ACH-026. |
| OUT-03 | GET emitente: 200 S Dados do Map-OS, result.appName/emitente (objeto ou false) | logged_user sem cEmitente explícito; não inferir política de segredo por nome. |
| OUT-04 | GET audit: 200 S Listando Logs, result lista | 401 F Você não está autorizado a Visualizar Auditoria; perPage/page defaults20/0; consultar logs sintéticos, não dados reais. |

## 2. Cadastro de clientes (quatro handlers)

[ClientesController L17–227](../../application/controllers/api/v1/ClientesController.php#L17-L227); [contratos](API_CLIENTES_CONTRATOS.md).

| ID | Sucesso / condição vazia | Erros explícitos e ordem |
|---|---|---|
| OUT-05 | GET: 200 S Lista de Clientes / Detalhes do Cliente; result lista ou objeto com ordensServicos, apiSemSenha recursivo. 200 F result=null, Nenhum cliente localizado com esse ID. / Nenhum cliente localizado. | 401 F Você não está autorizado a Visualizar Clientes. Histórico depende de vCliente, sem check vOs adicional nesse ramo (ACH-042). |
| OUT-06 | POST: 201 S Cliente adicionado com sucesso!, result registro lido por ID, senha removida | 401 F Você não está autorizado a Adicionar Clientes!; 400 validation_errors(); 500 Não foi possível adicionar o Cliente. Senha/default e classificação ACH-004/029. |
| OUT-07 | PUT: 200 S Cliente editado com sucesso!, result registro ou null se inexistente (ACH-047) | 401 F Você não está autorizado a Editar Clientes!; 400 CPF/CNPJ inválido. Verifique o número do documento e tente novamente.; 500 Não foi possível editar o Cliente. Não verifica existência antes de edit. |
| OUT-08 | DELETE: 200 S Cliente excluído com sucesso!, sem result | 403 Cliente com histórico interno não pode ser excluído. antes de dCliente; 401 Você não está autorizado a Apagar Clientes!; 400 Informe o ID do cliente!; 404 Cliente não encontrado.; 409 Não foi possível excluir o Cliente: dependências ou restrições impedem a exclusão. |

## 3. Catálogo (oito handlers)

[ProdutosController L17–269](../../application/controllers/api/v1/ProdutosController.php#L17-L269), [ServicosController L18–196](../../application/controllers/api/v1/ServicosController.php#L18-L196). Ver [contratos](API_CATALOGO_USUARIOS_CONTRATOS.md). Mensagens abaixo preservam termos do código; F e sem result nas negativas salvo indicação.

| ID | Sucesso / vazio | Erros explícitos e distinções |
|---|---|---|
| OUT-09 | GET produtos: 200 S Listando Produtos / Detalhes do Produto, result lista/objeto/null; fallback 200 F Nenhum Produto localizado., result=null | 401 Você não está autorizado a Visualizar Produtos; remove precoCompra sem vCustoInterno. |
| OUT-10 | POST produtos: 201 S Produto adicionado com sucesso!, result produtoParaResposta(insert_id) | 403 Use as operações auditáveis do painel para preservar estoque e custos.; 401 Você não está autorizado a Adicionar Produtos!; 400 validation_errors(); guarda de custo abaixo; 500 Não foi possível adicionar o Produto. Avise ao Administrador. |
| OUT-11 | PUT produtos: 200 S Produto editado com sucesso!, result produtoParaResposta(id) | 403 mesma guarda estoque; 401 Você não está autorizado a Editar Produtos!; 400 Informe o ID do produto! / Preencha todos os campos obrigatórios!; guarda de custo; 500 Não foi possível editar o Produto. Avise ao Administrador. ACH-035/047. |
| OUT-12 | DELETE produtos: 200 S Produto excluído com sucesso! | 403 Cadastro com histórico de custos ou estoque não pode ser excluído. / guarda estoque / Produto usado em orçamento negociado não pode ser excluído.; 401 Você não está autorizado a Apagar Produtos!; 400 Informe o ID do Produto!; 500 Não foi possível excluir o Produto. Avise ao Administrador. |
| OUT-13 | GET servicos: 200 S Listando Serviços / Detalhes do Serviço, result lista/objeto/null; fallback 200 F Nenhum Produto localizado., result=null (texto Produto mesmo para serviço) | 401 Você não está autorizado a Visualizar Serviços. |
| OUT-14 | POST servicos: 201 S Serviço adicionado com sucesso!, result obtido por busca textual não ID (ACH-036) | 401 Você não está autorizado a Adicionar Serviços!; 400 validation_errors(); 500 Não foi possível adicionar o Serviço. Avise ao Administrador. |
| OUT-15 | PUT servicos: 200 S Serviço editado com sucesso!, result objeto/null | 401 Você não está autorizado a Editar Serviços!; 400 Informe o ID do Serviço! / Preencha todos os campos obrigatórios!; 500 Não foi possível editar o Serviço. Avise ao Administrador. ACH-047. |
| OUT-16 | DELETE servicos: 200 S Serviço excluído com sucesso! | 403 Cadastro com histórico de custos ou estoque não pode ser excluído. / Serviço usado em orçamento negociado não pode ser excluído.; 401 Você não está autorizado a Apagar Serviços!; 400 Informe o ID do Serviço!; 500 Não foi possível excluir o Serviço. Avise ao Administrador. |

Guarda custo produto [L184–217](../../application/controllers/api/v1/ProdutosController.php#L184-L217): chave precoCompra presente sem ambas capacidades de custo → 403 Você não tem permissão para alterar o custo interno.; entrada inválida → 400 Informe um preço de compra válido.; ausente preserva. Null/vazio com ambas capacidades não substitui. A ordem das guardas não é uniforme: flag/histórico podem vir antes da autorização de ação. Não inferir vazamento contrário à política só pelo texto.

## 4. Operadores (quatro handlers de cadastro)

[UsuariosController L28–242](../../application/controllers/api/v1/UsuariosController.php#L28-L242).

| ID | Sucesso / vazio | Erros explícitos |
|---|---|---|
| OUT-17 | GET: 200 S Lista de Usuários, result lista ou mapa de pesquisa; Detalhes do usuário, result objeto/null; fallback 200 F Nenhum usuário localizado., sem result | 401 Você não está autorizado a Visualizar Usuários; cUsuario. |
| OUT-18 | POST: 200 S Usuário adicionado com sucesso!, result por insert_id | 401 Você não está autorizado a Adicionar Usuários!; 400 validation_errors() / Escolha um grupo de permissão ativo.; 403 Você só pode escolher grupos com permissões que você também tem.; ramo add=false sem response explícito (ACH-048). |
| OUT-19 | PUT: 200 S Usuário editado com sucesso!, result cadastro | 400 Informe o ID do Usuário!; plano de edição devolve status/message 400/401/403/404 conforme condição; 500 Não foi possível editar o Usuário.; próprio perfil e outro têm guardas distintas. |
| OUT-20 | DELETE: 200 S Usuário excluído com sucesso!, sem result | 401 Você não está autorizado a Excluir Usuários!; 400 Informe o ID do Usuário!; 404 Usuário não encontrado.; 400/403 com motivo dinâmico. Ignora retorno de delete (ACH-038). |

[api_helper L69–162](../../application/helpers/api_helper.php#L69-L162) plano de edição, [L204–213](../../application/helpers/api_helper.php#L204-L213) grava/audita com nome prévio ao token revogado; não inferir que response prova auditoria atômica. [Usuarios_model L134–158](../../application/models/Usuarios_model.php#L134-L158) seleciona campos públicos e add retorna false fora de uma linha afetada.

## 5. Autenticação e conta (cinco handlers)

[UsuariosController L249–477](../../application/controllers/api/v1/UsuariosController.php#L249-L477), [ClientLoginController L21–96](../../application/controllers/api/v1/client/ClientLoginController.php#L21-L96). Não registrar token ou segredo real em fixtures/receipts.

| ID | Ramo | Contrato |
|---|---|---|
| OUT-21 | login operador, entrada inválida | 401 F strip_tags(validation_errors()); email/password requeridos. |
| OUT-21 | limite atingido | 429 F Limite_login::MENSAGEM, Retry-After segundos. |
| OUT-21 | credencial errada, inexistente ou expiração | 401 F Os dados de acesso estão incorretos!; comportamento de contador distinto no ramo expirado com senha válida. |
| OUT-21 | 2FA exigido e não ativado | 403 F mensagem de ativação em Meu perfil; two_factor_setup_required=true na raiz. |
| OUT-21 | código ausente ou inválido | 401 F Informe o código de verificação em dois fatores (campo "totp"). / Código de verificação incorreto.; two_factor_required=true na raiz; falha conta no segundo caso. |
| OUT-21 | login válido | 200 S Login realizado com sucesso!, result.access_token, token_type=Bearer, expires_in, permissions=[permissoes], refresh_token só se emitido. JWT claims uid/email/permissao/type/tv e sid quando família disponível. |
| OUT-22 | refresh | 200 S Token renovado!, result.access_token/refresh_token/token_type/expires_in/permissions; 401 F Faça o login novamente! se rotação/principal inválido. Verificar efeito e replay (ACH-003/030). |
| OUT-23 | logout | 200 S Sessão encerrada., sem result mesmo se token inválido/ausente no caminho normal; contrato de descarte local não comprova revogação. |
| OUT-24 | conta | 200 S Dados do Usuário!, result principal atual e usuario, senha removida, url_image_user absoluta ou null. |
| OUT-25 | login cliente | 429 F Limite_login::MENSAGEM + Retry-After; 401 F Os dados de acesso estão incorretos. (ponto, não exclamação); 200 S Login bem-sucedido, result.access_token apenas. JWT uid/nome/email/type/tv; sem refresh neste handler. |

Não misturar login operador e cliente; [auth](AUTENTICACAO_SESSOES.md) e [API-OUT-01](API_SAIDAS_MENSAGENS.md) cobrem guardas e serialização. Expiração JWT não equivale à expiração administrativa.

## 6. Semântica de sucesso e testes propostos

| ID | Oráculo |
|---|---|
| API-OUT-T06 | Para cliente/produto/serviço, atualizar ID sintético inexistente, existente com alteração e existente sem mudança; assert status/envelope/result e estado. Não trocar affected_rows>=0 por >0 isoladamente: isso quebraria edição sem alteração. ACH-047. |
| API-OUT-T07 | Criação de operador com fixture válida e model retornando false de forma controlada, verificar resposta HTTP completa, ausência de usuário novo e mensagem de falha; controle positivo. Não produzir violação deliberada em dados reais. ACH-048. |
| API-OUT-T08 | Catálogo/cadastro: validação de campos, ausência, preço zero, custo omitido/negado, resultado por ID e no-op; confirmar falsos sucessos conhecidos ACH-035/036/038/047, não multiplicar famílias. |
| API-OUT-T09 | Autenticação: credencial inexistente/errada, conta expirada, 2FA ausente/inválido/configuração exigida, limite e Retry-After, rotação e revogação; cada negativa isolada, sem segredos em logs. |
| API-OUT-T10 | Contratos de cliente vs operador: tipo de token, status HTTP, result ausente/null/lista/objeto, envelope, conteúdo permitido, defaults e paginação; perfil mínimo e positivo. |

25 handlers distintos OUT-01–025, 30 linhas de contrato (OUT-21 tem seis ramos). Somados aos seis handlers de API-OUT-01: 31/47 com este recorte de envelopes; não mede cobertura de todos os ramos, schemas, dispatch nem HTTP. Nenhum teste executado. Complemento OS em [API-OUT-03](API_SAIDAS_OS.md). Residual: OpenAPI condicionado à validação real e busca integral de consumidores legados.

### SEM-REV S03 — mudança de política de autenticação
OUT-21–24: o login novo recusa usuário sem 2FA quando exigido; refresh e access não revalidam essa condição (ACH-030, complemento SEM-21). Testar também grupo inativo com endpoint de capacidade e apenas logged_user, sem confundir status de token com concessão de capacidade. Não tratar logout 200 como prova de revogação. OUT-07/11/15 devem distinguir ausência, no-op e alteração, não usar affected_rows >0 como único oráculo.
