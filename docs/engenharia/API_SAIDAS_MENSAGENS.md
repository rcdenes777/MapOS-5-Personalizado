# API-OUT-01 — Contratos de saída, projeções e mensagens da API cliente

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC; leitura de controllers/models/serialização, não OpenAPI homologado, requisições executadas ou política de campos aprovada. Complementa [API cliente](API_CLIENTES_CONTRATOS.md), [API OS](API_OS_CONTRATOS.md) e [API catálogo](API_CATALOGO_USUARIOS_CONTRATOS.md). A matriz descreve exatamente o envelope construído no handler; tipos SQL, aliases duplicados, normalização e formato final dependem do driver e runtime.

## 1. Fronteira de serialização

[REST_Controller L754–772](../../application/libraries/REST_Controller.php#L754-L772) compõe método com verbo e, se ausente, tenta index_VERBO com o nome original como primeiro argumento. [L876–954](../../application/libraries/REST_Controller.php#L876-L954) escolhe formato, chama Format, seta status/header e encerra execução quando continue=false. Com profiling habilitado, emite json_encode e encerra, mas não percorre atribuição de status/content-type do ramo normal; conferir configuração efetiva e HTTP antes de afirmar divergência observada em ambiente. [L965–968](../../application/libraries/REST_Controller.php#L965-L968) set_response usa continue=true. Não tratar corpo status=false como substituto do status HTTP. Não presumir que formato JSON/verbos e erros de método são uniformes em todos ambientes.

[OsController L27–39](../../application/controllers/api/v1/OsController.php#L27-L39) finaliza transação condicional antes de serializar, com sucesso se código<400 e status não false; falha RuntimeException vira 500, mensagem Não foi possível confirmar a alteração. Isso não comprova rollback de filesystem nem entrega de email/gateway. Em [L83–99](../../application/controllers/api/v1/OsController.php#L83-L99), apiSemSenha remove propriedade senha recursivamente, apiProdutoSemCusto remove precoCompra dos produtos quando sem vCustoInterno; sem vLancamento há allow-list do cabeçalho, mas itens têm filtros próprios. [api_helper L15–46](../../application/helpers/api_helper.php#L15-L46) não é filtro geral de privacidade.

## 2. API autenticada do cliente — envelopes e mensagens

As mensagens abaixo são literais de fonte e a pontuação/caixa são parte do observado, não requisito definitivo de compatibilidade. ACI-02/03 e ACI-06/07 compartilham handlers. Autenticação precedente pode impedir a chegada à condição mostrada.

| ACI | Condição / código HTTP passado ao response | Campos e mensagem |
|---|---|---|
| 01 | GET inicial, nenhuma OS / 200 | status=true; message=Nenhuma ordem de serviço encontrada; sem result, mesmo com compras. |
| 01 | GET inicial, OS existente / 200 | status=true; message=Listando resultados; result.Os, result.compras (minúscula). |
| 02 | GET lista OS / 200 | status=true; message=Listando resultados; result.Os, inclusive lista vazia. |
| 03 | GET detalhe OS própria / 200 | status=true; message=Listando resultados; result.pix_key, os, produtos, servicos, anexos, emitente, qrCode, chaveFormatada. |
| 03 | OS ausente ou alheia / 404 | status=false; message=Ordem de serviço não encontrada; sem result. |
| 04 | POST OS, validação / 400 | status=false; message=validation_errors() ou Erro de validação.; sem result. |
| 04 | falha atribuição no ramo sem histórico / 500 | status=false; message=Ocorreu um erro ao atribuir a ordem de serviço. Por favor, contate o administrador do sistema.; verificar ausência de usuário antes da leitura de propriedade. |
| 04 | criação / 201 | status=true; message=Ordem de serviço criada com sucesso.; os_id na raiz (não result). |
| 04 | falha gravação / 500 | status=false; message=Ocorreu um erro ao criar a ordem de serviço.; sem os_id. |
| 05 | anexo próprio, publicado e disponível | Binário via armazenamentoEnviar; miniatura pela presença do parâmetro; headers/status finais do helper. |
| 05 | OS alheia/ausente, anexo privado/inexistente/arquivo inválido / 404 | status=false; message=Anexo não encontrado. Literal não tem ponto final. |
| 06 | compras vazias / 404 | status=false; message=Nenhuma compra encontrada. Literal não tem ponto final. |
| 06 | lista compras / 200 | status=true; message=Listando resultados; result.Compras. |
| 07 | compra ausente/alheia / 404 | status=false; message=Compra Não encontrada (N maiúsculo); sem result. |
| 07 | detalhe compra / 200 | status=true; message=Listando resultados; result.Compras objeto, Produtos lista, QrCode, ChaveFormatada; ACH-027. |
| 08 | cobranças vazias / 404 | status=false; message=Nenhum resultado encontrado. Literal não tem ponto final. |
| 08 | lista cobranças / 200 | status=true; message=Listando resultados; result lista diretamente. |

Fontes: [ClientOs L28–129](../../application/controllers/api/v1/client/ClientOsController.php#L28-L129), [L131–232](../../application/controllers/api/v1/client/ClientOsController.php#L131-L232), [ClientCompras L26–101](../../application/controllers/api/v1/client/ClientComprasController.php#L26-L101), [ClientCobrancas L21–42](../../application/controllers/api/v1/client/ClientCobrancasController.php#L21-L42). Sem uniformizar mensagens ou tipos por inferência.

## 3. Origem das propriedades e filtros

| Projeção | Fonte / seleção | Remoções e limites |
|---|---|---|
| OS últimas/lista | [Conecte_model L17, L33–44, L105–132](../../application/models/Conecte_model.php#L105-L132): os.* + técnico idUsuarios/nome/email/telefone/celular + garantia conforme helper | Não seleciona senha do técnico; observacoes da OS continua no objeto. ACH-044 também se aplica à API, verificar sentinela em lista/detalhe. |
| OS detalhe | [Os_model L239–251](../../application/models/Os_model.php#L239-L251): os.*, clientes.*, aliases celular_cliente/telefone_cliente/contato_cliente, garantia e técnico | ClientOs L111 remove somente senha; token_versao do cliente e observacoes entram na seleção, não provar conteúdo real ou credencial reutilizável. Tipo/colisão de propriedades depende do driver. |
| Itens OS | [Os_model L267–285](../../application/models/Os_model.php#L267-L285): produtos_os.*+produtos.*; servicos_os.*+catálogo | ClientOs L99–107 remove precoCompra, estoque, estoqueMinimo, saida, entrada dos produtos; não há allow-list de linha de serviço. Descrição duplicada e servico legado permanecem residuais. |
| Compras últimas | [Conecte_model L46–57](../../application/models/Conecte_model.php#L46-L57): vendas.*, usuarios.nome | Sem lista se painel não tem OS; não presumir mesma projeção da listagem. |
| Compras lista | [L59–78](../../application/models/Conecte_model.php#L59-L78): vendas.* e campos públicos do técnico | Controller remove senha defensivamente. |
| Compra detalhe | [Vendas_model L110–121](../../application/models/Vendas_model.php#L110-L121): vendas.*, clientes.*, contato_cliente, emailCliente, vencimento, telefone_usuario, email_usuario, nome | Controller L83–91 remove senha, email, telefone, celular, dataCadastro, usuarios_id; alias emailCliente permanece. Produtos passam somente por apiProdutoSemCusto; campos de estoque podem permanecer. Não confundir filtro de custo com allow-list de cliente. |
| Cobranças | [Conecte_model L80–103](../../application/models/Conecte_model.php#L80-L103): cobrancas.* e cliente id/nome/documento/telefone/celular/email/endereço | Quatro campos residuais do dicionário (conditional_discount_date, created_at, custom_id, request_delivery_address) entram na seleção genérica; não demonstra regra semântica. Remove senha defensivamente. |
| Emitente | [Mapos_model L350–353](../../application/models/Mapos_model.php#L350-L353): row inteira emitente | ClientOs retorna objeto; não assumir todos campos seguros por nome da tabela. |

A [estrutura física](banco/CADASTROS_OS.md) confirma observacoes/laudoTecnico na OS e token_versao no cliente. [Cobranças](banco/FINANCEIRO.md) confirma os quatro campos residuais. Seleção genérica prova projeção potencial, não significado operacional nem valor efetivamente preenchido. Não promover esses campos na contagem semântica. ACH-044 cobre o mesmo problema de texto interno; não duplicar ID só por novo canal.

## 4. Cadastro de clientes por operador — resposta e autorização

[ClientesController L27–69](../../application/controllers/api/v1/ClientesController.php#L27-L69) retorna 200 status=true/result lista para busca com resultado; detalhe existente retorna cliente com ordensServicos e apiSemSenha. ID ausente de registro ou lista vazia retorna 200 status=false/result=null e mensagens diferentes (Nenhum cliente localizado com esse ID. / Nenhum cliente localizado.). A API retorna histórico mesmo sem check vOs específico nesse ramo; relacionado a ACH-042. [L71–90](../../application/controllers/api/v1/ClientesController.php#L71-L90) criação exige aCliente, passa 401 e mensagem Você não está autorizado a Adicionar Clientes! na negativa; validação 400 com validation_errors(). A ausência de return após response não é bypass por si só, pois ramo normal encerra execução. Não transformar códigos em padrão desejado do MapOS 7 sem decisão.

## 5. Oráculos de contrato (refinamentos AUTH-G01/POR-G01 e ACH existentes)

- API-OUT-T01: cliente A com compras e nenhuma OS, depois com OS; testar painel/listas, vazio e preenchido, nomes e tipos de propriedades, paginação real e cliente B. Capturar HTTP real, Content-Type e JSON parseado. Não exigir result quando fonte não o constrói.
- API-OUT-T02: sentinelas sintéticas distintas em texto público, observacoes, dados de técnico, custo, estoque, versão de token e metadados de cobrança; verificar lista/detalhe, impressão, links e resposta inteira por canal, sem credenciais reais. Aprovar política antes de alterar contrato.
- API-OUT-T03: erro de posse, anexo privado, credencial inválida e campos ausentes; controle positivo de mesmo recurso e assert do status HTTP, envelope e ausência de efeitos. Testar método/alias e formato suportado em runtime, profiling somente isolado.
- API-OUT-T04: operador com vCliente isolado, comparar ficha web, API e capacidade vOs/vVenda/vLancamento; confirmar projeção permitida antes de corrigir ACH-042.
- API-OUT-T05: duas cobranças sintéticas de mesma OS, uma cancelada e outra não cancelada; excluir por web/API com estados isolados, preservar ambas e demais registros na negativa; ACH-046.

Nenhum caso executado nesta etapa. [API-OUT-02](API_SAIDAS_OPERADORES.md) complementa 25 handlers de operadores/autenticação; [API-OUT-03](API_SAIDAS_OS.md) cobre 16 handlers OS. Validação de tipos e OpenAPI após HTTP real permanecem pendentes. Não alegar API completa por 47 handlers inventariados.

### SEM-REV S03 — contrato de saída por ramo
Conservar diferença status HTTP/status de negócio, result ausente/null/lista/objeto e caixa das propriedades em caracterização; política futura só após consumidores. Não confundir acesso ao recurso próprio com permissão de ver cada campo; ACH-042/044 e QR ACH-027, sem duplicar. API-OUT-T03 deve confrontar alias/verbo/fallback com handler efetivamente alcançado, formato e status real, incluindo profiling isolado.
