# MOD-API-CLI — API de clientes, cadastro e validade do principal

**Estado:** V-SRC, baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Complementa [API_V1](API_V1.md), que inventaria 47 handlers. Este recorte aprofunda os seis handlers protegidos da área do cliente (quatro em ClientOsController, um em ClientComprasController e um em ClientCobrancasController), os quatro de cadastro de clientes por operador e a revalidação do principal. Não é homologação HTTP, OpenAPI nem execução de testes. [Achados](ACHADOS_REVISAO.md).

## 1. Fronteira de identidade

[REST_Controller::logged_user L2278–2348](../../application/libraries/REST_Controller.php#L2278-L2348): autentica assinatura/expiração JWT via biblioteca, exige type=user, carrega operador atual por uid, exige situacao=1, versão do token vigente e família sid não revogada (sid vazio aceito para legado). level vem do cadastro atual. [Usuarios_model L17–20 e L134–141](../../application/models/Usuarios_model.php#L134-L141) seleciona campos explícitos, incluindo dataExpiracao, sem hash de senha; não filtra expiração na consulta. [Permission L41–77](../../application/libraries/Permission.php#L41-L77) carrega grupo ativo e capacidade marcada; ausência de grupo não concede capacidade. Isso não equivale a rejeitar toda autenticação em endpoints que apenas chamam logged_user.

[logged_client L2350–2397](../../application/libraries/REST_Controller.php#L2350-L2397): exige type=client, cliente atual existente e token_versao vigente; sem refresh de cliente demonstrado. Não cruzar os namespaces de uid de operador/cliente. Header ausente gera 401; token inválido/tipo errado/versão inválida gera 403 nos guardas. Ver [contrato de autenticação](API_V1.md#3-autenticação--contratos-observados).

Login e refresh de operador verificam dataExpiracao ([UsuariosController L280–295](../../application/controllers/api/v1/UsuariosController.php#L280-L295), [L369–403](../../application/controllers/api/v1/UsuariosController.php#L369-L403)); logged_user não verifica, embora a coluna esteja carregada. ACH-030: access token ainda válido após expiração administrativa; comparar expiração natural e mudança administrativa, sem confundir com exp do JWT. Exigência 2FA é checada no login (L327–360); revisar mudança de política durante sessão/refresh em etapa própria. Não reduzir proteção dos operadores ao token assinado.

## 2. Contratos da área do cliente

[Rotas L41–51](../../application/config/routes_api.php#L41-L51). Todos os endpoints abaixo usam identidade do token, não ID de cliente fornecido pelo chamador. Corpos indicados são campos observados; formato de erro depende também de REST_Controller e DB.

| ID | Método e rota | Entrada e seleção | Resposta de sucesso / ausência |
|---|---|---|---|
| ACI-01 | GET api/v1/client | sem parâmetro; últimas OS e compras, limite 10 por tipo | 200 status/message; result.Os/compras apenas se houver OS. Se não houver OS, compras também não aparecem no retorno do handler. |
| ACI-02 | GET api/v1/client/os | per_page de configuracoes, offset uri->segment(3), clientes_id do token | 200 result.Os, inclusive lista vazia |
| ACI-03 | GET api/v1/client/os/{id} | OS existente e pertencente ao cliente; consulta itens, anexos publicados e emitente/PIX | 200 result.pix_key/os/produtos/servicos/anexos/emitente/qrCode/chaveFormatada; 404 inexistente/alheia |
| ACI-04 | POST api/v1/client/os | JSON descricaoProduto obrigatório; defeito e observacoes opcionais; cliente do token | 201 status/message/os_id; validação 400, falha de atribuição/gravação 500 conforme caminho |
| ACI-05 | GET api/v1/client/os/{id}/anexos/{idAnexo} | OS própria, anexo publicado da mesma OS; miniatura selecionada pela presença do parâmetro | arquivo/miniatura via helper armazenamento; 404 ausência/privado/alheio/arquivo inválido |
| ACI-06 | GET api/v1/client/compras | per_page, offset uri->segment(3), cliente token | 200 result.Compras; 404 lista vazia |
| ACI-07 | GET api/v1/client/compras/{idVendas} | venda própria; itens, emitente e PIX | 200 result.Compras/Produtos/QrCode/ChaveFormatada; 404 inexistente/alheia |
| ACI-08 | GET api/v1/client/cobrancas | limite 20, offset uri->segment(3), cliente token | 200 result lista; 404 lista vazia |

Fontes: [ClientOsController L28–129](../../application/controllers/api/v1/client/ClientOsController.php#L28-L129), [L131–232](../../application/controllers/api/v1/client/ClientOsController.php#L131-L232), [ClientComprasController L26–101](../../application/controllers/api/v1/client/ClientComprasController.php#L26-L101), [ClientCobrancasController L21–42](../../application/controllers/api/v1/client/ClientCobrancasController.php#L21-L42). ACI-02/03 e ACI-06/07 são branches de um handler cada, não novos handlers. ACI-01 tem alias explícito api/v1/client (corrige inventário anterior).

## 3. Projeção, propriedade e anexos

[Conecte_model L11–17, L33–132](../../application/models/Conecte_model.php#L11-L132): restringe listas ao cliente autenticado, ordena por ID desc (cobranças também expire_at desc), seleciona os.* ou vendas.* com campos explícitos de técnico; evita usuarios.senha no JOIN. Cobrança seleciona cobrancas.* e campos de endereço/contato do cliente. Model OS getById [L239–285](../../application/models/Os_model.php#L239-L285) lê os.*, clientes.*, aliases técnico e garantia; client detail verifica proprietário e remove senha; produto remove precoCompra, estoque, estoqueMinimo, saida, entrada. Serviço projeta linha, nome atual e precoVenda do catálogo. Venda detalhe usa [Vendas_model L110–121 e L154–162](../../application/models/Vendas_model.php#L110-L162), remove senha/email/telefone/celular/dataCadastro/usuarios_id no registro e aplica apiProdutoSemCusto aos itens. [api_helper L15–46](../../application/helpers/api_helper.php#L15-L46) remove senha recursivamente quando invocado; apiProdutoSemCusto remove somente precoCompra.

A posse do registro não define automaticamente quais campos internos podem ser vistos. os.* e clientes.* podem crescer com migrations; verificar contrato público por campo (observações internas, status, chaves externas, token_versao e metadados de garantia), sem alegar vazamento de segredo não identificado. Anexos listados passam por anexos publicados e osAnexosParaApi; download revalida posse e publicação. Flags e estado de publicação precisam de teste real. Não confundir posse de OS, compartilhamento por link e autenticação cliente. Ver [arquivos](ARQUIVOS_ARMAZENAMENTO.md).

Paginação: três listas usam uri->segment(3) sem campo page explícito. Nas URLs canônicas o terceiro segmento é client; confirmar resolução e coerção do CI lockado, tamanho/offset real e possibilidade de obter a segunda página. Não declarar falha de execução pelo nome do segmento. GET inicial sem OS retorna mensagem mesmo que existam compras; verificar intenção do aplicativo. Empty-state 200/404 varia entre recursos; não padronizar sem compatibilidade.

## 4. Criação de OS pelo cliente (ACI-04)

[ClientOsController L131–205](../../application/controllers/api/v1/client/ClientOsController.php#L131-L205): decodifica JSON para POST, valida descrição obrigatória e normaliza textos via osTextoParaGravar. Seleção do responsável por contagem histórica de OS agrupada por usuarios_id, menor count primeiro; se nenhuma linha, seleciona primeiro usuário situacao=1. Não filtra situação, expiração, grupo ativo, capacidade técnica ou status de OS na primeira consulta. Não inclui usuários com zero OS quando há histórico. ACH-028. Data inicial e final = hoje, status Aberto, faturado=0. Não confundir dataFinal automática com promessa de prazo. [Conecte_model::add L19–31](../../application/models/Conecte_model.php#L19-L31) insere e devolve ID/false; auditoria chamada após tentativa de gravação e antes da verificação is_numeric. Não afirmar atomicidade ou duplicação sem executar; verificar falhas isoladas e ausência de histórico falso em erro.

## 5. PIX por tipo de documento (ACI-03/07)

[ClientOsController L93–98](../../application/controllers/api/v1/client/ClientOsController.php#L93-L98) usa Os_model::getQrCode para OS própria. [ClientComprasController L74–81](../../application/controllers/api/v1/client/ClientComprasController.php#L74-L81) usa o MESMO model de OS com idVendas, apesar de possuir vendas_model. [Os_model L560–601](../../application/models/Os_model.php#L560-L601) usa valorTotalOS, preço com desconto ou soma de itens, descrição OS. [Vendas_model L274–315](../../application/models/Vendas_model.php#L274-L315) possui implementação própria com totais da venda e descrição Venda. ACH-027: compra autorizada não implica autorização sobre OS com mesmo ID; valor incorreto ou QR ausente, além de possível metadado monetário de OS alheia. Não concluir transferência executada: QR é instrução estática, sem pagamento automático pelo código lido. Não gerar QR com chave real nem efetuar pagamentos. Verificar payload offline em lab, sem rede/gateway.

## 6. Cadastro de clientes por operador

[ClientesController API L17–225](../../application/controllers/api/v1/ClientesController.php#L17-L225). Capacidades vCliente/aCliente/eCliente/dCliente por verbo; não inferir que uma inclui outra.

| ID | Operação | Regras de entrada e saída |
|---|---|---|
| ACO-01 | GET clientes | search, perPage default 20, page default 0, offset perPage×page; model get; 200 status true/result registros sem senha ou status false/result null |
| ACO-02 | GET clientes/{id} | getById, últimas 10 OS via getOsByCliente, apiSemSenha recursivo; ausência 200 status false/result null |
| ACO-03 | POST clientes | JSON, validação grupo clientes, pessoa_fisica pelo documento normalizado, senha fornecida ou documento normalizado (ACH-004); dataCadastro hoje; 201 registro sem senha, 400 validação, 500 falha |
| ACO-04 | PUT clientes/{id} | valida documento se fornecido/truthy, monta campos explicitamente mesmo ausentes, senha opcional hash; não recalcula pessoa_fisica; 200 ou 400/500 |
| ACO-05 | DELETE clientes/{id} | verifica histórico protegido antes de dCliente, depois ID/existência e exclusaoComDependencias; 403 histórico, 401 permissão, 400 sem ID, 404 ausência, 409 dependência, 200 sucesso |

[Clientes_model L97–113](../../application/models/Clientes_model.php#L97-L113) incrementa versão do token se gravar senha; affected_rows>=0 também inclui zero linhas, testar ID inexistente. [getOsByCliente L222–229](../../application/models/Clientes_model.php#L222-L229) retorna OS completas sem verificar vOs nesse método; ACO-02 só verifica vCliente, requer política explícita de exposição por módulo (comparar ACH-023/024/025); sem afirmar acesso indevido sem política. DELETE avalia histórico antes de permissão, podendo revelar distinção de estado; não executar tentativa contra produção. PUT não usa helper comum web, que recalcula pessoa_fisica/normaliza UF e trata campos vazios e senha ([clientes_helper L26–49](../../application/helpers/clientes_helper.php#L26-L49), [Clientes::salvarCliente L138–169](../../application/controllers/Clientes.php#L138-L169)). ACH-029: documento e classificação podem divergir. Não afirmar semântica de PATCH para PUT; validar contrato de substituição e nulos antes de aceitar clientes de integração.

## 7. Testes e aceitação focal (não executados nesta etapa)

| ID | Fixture e oráculo |
|---|---|
| ACI-T01 | Tokens cliente/operador com uid numérico igual, cliente A/B, registros próprios/alheios/inexistentes, anexos privados/publicados; verificar isolamento e códigos, sem conteúdo alheio. |
| ACI-T02 | Venda e OS sintéticas com mesmo ID, valores distintos e outra OS ausente; validar offline QR da venda por total e tipo do documento, sem qualquer pagamento. |
| ACI-T03 | Usuário ativo com zero OS, usuário inativo com histórico menor, usuário ativo com histórico maior; POST cliente deve obedecer regra de atribuição aprovada ou negar sem persistir; ausência de elegível retorna erro controlado. |
| ACI-T04 | Mais de per_page OS/compras/cobranças próprias; percorrer páginas reais, sem duplicar/omitir IDs e sem cruzar cliente; caso sem OS mas com compra. |
| ACI-T05 | Validar allow-list por campo de OS/vendas/cobrança/itens, incluindo coluna sintética nova, senha/token/custo; anexos e URLs condicionados a publicação. |
| ACO-T01 | Cadastro CPF sintético válido e edição para CNPJ sintético válido com todos campos restantes válidos; documento/classificação coerentes no DB e nos dois canais. |
| ACO-T02 | PUT sem ID existente, PUT parcial e campo vazio; verificar erros específicos, estado anterior intacto nas recusas; controles válidos completos. |
| ACO-T03 | vCliente sem vOs, dCliente negado com cliente protegido e não protegido; confirmar política por campo e precedência de autorização; não divulgar metadados proibidos. |
| AUTH-T01 | Token válido emitido antes da expiração de conta não admin, manter token_versao e sid; expirar conta via caminho legítimo ou relógio controlado, verificar web/API/login/refresh e nenhuma mutação depois de expirar. |
| AUTH-T02 | Mudança de grupo/situação/2FA exigido, logout e senha durante token ativo; distinguir revogação da família, versão e capacidade atual, testar operador/cliente. |

[ApiAutenticacaoTest L72–270](../../tests/Unit/ApiAutenticacaoTest.php#L72-L270) contém assertions sobre exp JWT, revogação, versão e refresh, mas não comprova expiração de conta em endpoint com access token vivo. [ApiSegurancaTest L268–285](../../tests/Unit/ApiSegurancaTest.php#L268-L285) cobre remoção recursiva de senha; não prova uso em todas as respostas. [ClientesExclusaoApiTest](../../tests/Unit/ClientesExclusaoApiTest.php) e [ApiOsSegurancaTest](../../tests/Unit/ApiOsSegurancaTest.php) são pontos de partida para regressão; não declarar cobertura de QR, atribuição, paginação ou classificação sem localizar assert exato.

MapOS 7: identidade e capacidade revalidadas na mesma fronteira, posse por tipo de recurso, projeções explícitas, preço/PIX vinculados ao documento correto, atribuição elegível, comando único compartilhado web/API. Contratos restantes: operadores OS/itens/anexos, produtos/serviços/usuários; validação HTTP real, compatibilidade e concorrência ainda pendentes.

### Complemento de contratos de saída

[API-OUT-01](API_SAIDAS_MENSAGENS.md) detalha mensagens, envelopes e seleção/remoção por campo. ACH-044 também tem evidência na API cliente: os.* nas listas e detalhe sem filtro de observacoes; política e teste sintético pendentes. Não duplicar achado por canal.

### SEM-REV S03 — propriedade não é projeção nem validade de sessão
ACI-02/03 e 06/07 são branches, não novos handlers. ACI-01 condiciona compras à presença de OS; ACI-T04 deve verificar estado vazio e paginação/offset real sem forçar interpretação do segmento. ACO-02 retorna histórico por vCliente, vincular ACH-042 e testar campos/capacidades; remover senha não é allow-list. ACH-030 agora inclui alteração de exigir_2fa/grupo entre emissão e acesso/refresh, separada do token cliente, cuja guarda verifica existência e versão. QR de venda usa recurso OS indevido (ACH-027), sem pagamento efetuado.
