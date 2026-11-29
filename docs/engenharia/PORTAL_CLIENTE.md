# MOD-POR — Especificação funcional e técnica do portal agregado

**Revisão examinada:** `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`. **Verificação:** leitura direta de controller, model, biblioteca, migration, helper, bootstrap e nomes de testes. Não executados testes nesta auditoria. Este módulo descreve o agregado, não o login do cliente nem o link individual.

## Escopo, atores e dados

- Operador autenticado com as quatro permissões exigidas gerencia uma capacidade de leitura de um cliente.
- Portador de link válido consulta OS daquele cliente sem conta autenticada.
- A capacidade não concede autorização de escrita no domínio da OS; o único POST público é a troca de sessão.
- A identidade usada nas consultas é resolvida no servidor, não recebida como cliente_id da URL ou formulário público.

### Requisitos rastreáveis

| ID | Requisito observado | Critério de aceite / exceção | Implementação |
| --- | --- | --- | --- |
| POR-001 | Disponibilidade condicionada à flag e tabela | Desabilitado ou tabela ausente → 404 | Publico_cliente::__construct; Trifase_cliente::__construct |
| POR-002 | Gerenciar acesso por permissão cumulativa | vCliente + eCliente + vOs + vLancamento; cliente existente | Trifase_cliente::__construct, cliente |
| POR-003 | Emitir e substituir uma única capacidade por cliente | Operador positivo; token novo 32 bytes aleatórios hex; gravar hash, cifra, prazo e operador; anterior deixa de resolver | Trifase_cliente::gerar; Trifase_cliente_publico_model::gerar, transacao |
| POR-004 | Revogar acesso | POST; limpar hash, cifra e expiração; preservar linha e operador | Trifase_cliente::revogar; model::revogar |
| POR-005 | Entrada por fragmento | Raiz sempre bootstrap; fragmento novo prevalece sobre cookie; sem fragmento navega painel; sintaxe inválida exibe erro e não navega para sessão anterior | Publico_cliente::index, bootstrap; portal-cliente-bootstrap.js |
| POR-006 | Trocar capacidade por sessão | POST com CSRF habilitado; origem permitida; token válido, vigente; emitir cookie e 303 para painel limpo | Publico_cliente::sessao, origemPermitida |
| POR-007 | Sessão temporária e íntegra | HMAC válido, formato e expiração válidos, hash atual do mesmo cliente; sessão revogada/expirada → 410 | Portal_cliente_sessao::emitir, verificar; model::resolverSessao |
| POR-008 | Listagem exclusiva do cliente | Filtrar os.clientes_id; ordenar idOs desc; contar antes do filtro; totais antes do filtro | model::consultaOrdens, ordens; Publico_cliente::painel, financeiro |
| POR-009 | Detalhe exclusivo | ID positivo; inexistente/de outro cliente → 404; sessão inválida/segmento extra → 410 | Publico_cliente::os; model::ordem |
| POR-010 | Projeção comercial publicada | Somente retrato vigente; não usar preço da OS viva; inválido → ausente ou valores nulos conforme validação | Publico_cliente::orcamentoCliente |
| POR-011 | Anexos autorizados | Sessão, OS do cliente, anexo publicado, arquivo privado e MIME permitido; erro → 404 antes de envio | Publico_cliente::entregar |
| POR-012 | Diferenciar prévia de download | Download arquivo; miniatura/imagem raster; vídeo via helper de Range, HEAD sem envio de corpo pelo helper | Publico_cliente::anexo, miniatura, imagem, video |
| POR-013 | Restringir verbos | POST só sessao; GET/HEAD nas consultas; demais verbos 404 | Publico_cliente::__construct |
| POR-014 | Isolar cache e referência | private/no-store/max-age=0; Pragma no-cache; no-referrer, noindex, nosniff, frame DENY; CSP restritiva | trifasePublicoCabecalhos; Publico_cliente::bootstrap, renderizar |
| POR-015 | Caminho legado não concede acesso | index com argumento → 410; os com segmento extra → 410; demais caminhos precisam de validação conjunta com proxy | Publico_cliente::index, os; regra efetiva de Nginx pendente de auditoria |
| POR-016 | Configurar origem confiável | Base configurada ou base_url; somente http(s) com host; sem usuário, senha, query, fragmento ou controle/espaço | trifasePublicoBase |

## Contratos de interface HTTP

Prefixo do CodeIgniter depende de `index_page`; exemplos abaixo usam caminho relativo ao aplicativo.

| ID | Verbo e caminho | Entrada | Saída / falha | Efeito persistente |
| --- | --- | --- | --- | --- |
| POR-HTTP-01 | GET/HEAD publico_cliente/ | Fragmento tratado só no JS | HTML bootstrap; CSP específica | Nenhum |
| POR-HTTP-02 | POST publico_cliente/sessao | Form-urlencoded token; token CSRF conforme config | 303 + Set-Cookie; 403 CSRF/origem; 410 inválido | Cookie no cliente, sem escrita do link |
| POR-HTTP-03 | GET/HEAD publico_cliente/painel | filtro opcional | HTML lista; 410 sem sessão | Nenhum |
| POR-HTTP-04 | GET/HEAD publico_cliente/os/{id} | ID inteiro positivo | HTML detalhe; 404 dono/ID; 410 sessão/segmento extra | Nenhum |
| POR-HTTP-05 | GET/HEAD publico_cliente/anexo/{os}/{anexo} | IDs positivos | Arquivo autorizado; 404/410 | Nenhum |
| POR-HTTP-06 | GET/HEAD publico_cliente/miniatura/{os}/{anexo} | IDs positivos | Miniatura ou imagem original raster válida; 404/410 | Nenhum |
| POR-HTTP-07 | GET/HEAD publico_cliente/imagem/{os}/{anexo} | IDs positivos | Imagem original válida; 404/410 | Nenhum |
| POR-HTTP-08 | GET/HEAD publico_cliente/video/{os}/{anexo} | IDs; Range opcional | Helper de vídeo; Range ignorado se If-Range presente; 404/410 | Nenhum |
| POR-HTTP-09 | trifase_cliente/gerenciar/{id} | ID positivo; sessão interna | Layout; link recuperado se vigente; 404 módulo/cliente | Nenhum |
| POR-HTTP-10 | POST trifase_cliente/gerar/{id} | ID; sessão/CSRF | Flash + redirect; não POST 405 | Inserir/atualizar uma linha |
| POR-HTTP-11 | POST trifase_cliente/revogar/{id} | ID; sessão/CSRF | Flash + redirect; não POST 405 | Limpar acesso existente |

`gerenciar` não contém verificação própria de verbo nesta leitura; não inventar exclusividade GET. Códigos acima são os que o controller explicita; comportamento de HEAD/Range, cookies e status intermediários no proxy precisa de teste HTTP.

## Fluxo de sessão

```mermaid
sequenceDiagram
  participant B as Navegador
  participant C as Publico_cliente
  participant M as Model do link
  participant S as Portal_cliente_sessao
  B->>C: GET raiz (fragmento não enviado)
  C-->>B: Bootstrap + CSRF + JS
  Note over B: Valida formato e remove fragmento válido do histórico
  B->>C: POST sessao com token e CSRF
  C->>M: resolver(token)
  M-->>C: cliente e expiração ou null
  C->>S: emitir e verificar cookie
  C-->>B: 303 para painel + cookie
  B->>C: GET painel / detalhe / mídia
  C->>S: verificar(cookie)
  C->>M: resolverSessao(cliente_id, token_hash)
  M-->>C: cliente vigente ou null
  C-->>B: Conteúdo autorizado ou 410
```

### Cookie e validações

Nome `portal_cliente_sessao`. Segredo de configuração encryption_key, mínimo 32 bytes e não placeholder; derivação HKDF-SHA256, 32 bytes, contexto mapos-portal-cliente-sessao-v1. Payload JSON contém cliente_id (int positivo), token_hash (64 hex), exp (int Unix), nonce (32 bytes aleatórios representados por 64 hex). Base64url sem padding + ponto + HMAC SHA256 hex. É assinado, não criptografado; tratar como credencial.

Expiração = mínimo de agora + 3600 segundos e expiração do link. Verificador recusa entrada não string, comprimento >1024, formato inválido, assinatura diferente, JSON/tipos inválidos e expiração <= agora. Cookie HttpOnly, SameSite=Lax, Secure conforme cookie_secure; path deriva da base pública e index_page, escopado a publico_cliente. Não há garantia de Secure se a instalação estiver mal configurada.

`origemPermitida` recusa Sec-Fetch-Site explícito diferente de same-origin/none; usa o primeiro Origin/Referer concreto e compara **host**, não porta/esquema. Quando ambos ausentes/opacos, permite com a proteção CSRF exigida. Registrar esse comportamento como implementado, não descrevê-lo como validação completa de origem scheme/host/port.

## Dados, projeções e concorrência

### Tabela trifase_cliente_publico_links

Fonte: [migration 20261127010000](../../application/database/migrations/20261127010000_trifase_cliente_publico.php).

| Coluna | Definição declarada | Chave / significado |
| --- | --- | --- |
| cliente_id | INT(11), sem null explícito | PK, uma linha por cliente |
| token_hash | VARCHAR(64) NULL | Índice UNIQUE trifase_cliente_token_unico; hash SHA256 |
| token_cifrado | TEXT NULL | Cópia recuperável pelo painel; nunca publicar em consulta |
| expira_em | BIGINT NULL | Epoch em segundos; vigente se maior que time() |
| usuario_id | INT(11), sem null explícito | Operador emissor |

Migration usa InnoDB em mysqli e verifica índice único inclusive após criação parcial. Não declara FK nessa migration: integridade do vínculo não pode ser atribuída a uma FK inexistente. A criação/revogação abre transação e bloqueia cliente com SELECT FOR UPDATE em mysqli (sem cláusula em sqlite3); erro reverte; não afirmar equivalência de concorrência entre motores. Prazo de emissão: TRIFASE_PUBLICO_VALIDADE_DIAS, 1–365, default/fallback 120. O down da migration remove a tabela; não usá-lo como rollback rotineiro.

Projeção de lista seleciona idOs, status, dataInicial, dataFinal, descricaoProduto; entrega derivada da junção estado/evento quando ambas tabelas existem, caso contrário NULL. Cliente resolvido seleciona idClientes e nomeCliente. Não selecionar linhas de outros clientes.

Filtros aceitos: vazio, pago, pendente, entregue, nao-entregue. Se financeiro indisponível, filtro pago/pendente é descartado; entrega indisponível descarta filtros correlatos. Totais total_c/pago_c/saldo_c somam apenas resumos presentes, antes de filtrar; financeiro indisponível retorna null. Não confundir total calculado com todos os valores conhecidos.

Orçamento: exige módulo ativo e três tabelas. Busca publicadoParaCliente; conteúdo JSON deve ser array. Campos pecas_c, servicos_c, desconto_c, total_c devem ser inteiros 0..100000000000, desconto/total não exceder subtotal, diferença de até 1 centavo em subtotal-desconto-total. Valores inválidos são null, não zero. Projeção retorna situacao, apresentacao, itens, subtotal_c, desconto_c, total_c; não envia ação de aprovação.

## Rastreabilidade de testes

Os métodos abaixo foram localizados diretamente nos arquivos; execução e conteúdo integral dos asserts ainda não verificados nesta auditoria.

| Requisitos | Teste / método existente |
| --- | --- |
| POR-003/004/007 | [TrifaseClientePublicoTest](../../tests/Unit/TrifaseClientePublicoTest.php)::testTokenPorClienteExpiraRenovaERevogaSemAfetarOutroCliente |
| POR-007 | mesmo arquivo ::testSessaoSegueHashAtualEValidadeDoCliente; ::testResolverTokenEntregaValidadeParaLimitarSessao; ::testTokensInvalidosEClienteExcluidoNaoResolvem |
| POR-008/009 | mesmo arquivo ::testListaEDetalheLimitadosAoClienteEEntregaRefleteEstadoAtual; ::testListaSemTabelasDeEntregaMantemOsEEntregaIndisponivel |
| POR-007 | [PortalClienteSessaoTest](../../tests/Unit/PortalClienteSessaoTest.php)::testDuracaoLimitadaAUmaHoraEChavesDistintasNaoAceitamCookie; ::testAssinaturaRejeitaAlteracaoEExpiracao |
| POR-010 | [PublicoClienteOrcamentoProjectionTest](../../tests/Unit/PublicoClienteOrcamentoProjectionTest.php)::testProjetaSessentaComDescontoDeDezESemMotivoInterno; ::testHistoricoIncompletoNaoViraZero; ::testDescontoOuTotalImpossivelFicaIndisponivel; ::testDiferencaNativaDeUmCentavoPermaneceVisivel |
| POR-005/006/011–015 | scripts [portal-transport](../../tests/e2e/portal-transport.cjs), [portal-transport-security](../../tests/e2e/portal-transport-security.cjs), [aggregate-media-http](../../tests/e2e/aggregate-media-http.py); vínculo de casos ainda a auditar |

## Fonte e pontos de verificação

[Controller público](../../application/controllers/Publico_cliente.php) · [controller interno](../../application/controllers/Trifase_cliente.php) · [model](../../application/models/Trifase_cliente_publico_model.php) · [sessão](../../application/libraries/Portal_cliente_sessao.php) · [helper](../../application/helpers/trifase_publico_helper.php) · [bootstrap](../../assets/js/modules/trifase/portal-cliente-bootstrap.js).

Pendente: revisar helper de vídeo/storage e exclusão de cliente; conferir configuração efetiva do Nginx/CDN, contratos de CSRF e navegador real, nomes/ações das telas via views e capturas; não validar por chamadas em produção sem autorização.

### Complemento de interface e privacidade multicanal

[UI-03](MANUAL_ESTOQUE_ADMIN_CLIENTE.md) separa Mine, link individual e agregado. ACH-044: observações rotuladas internas na edição técnica são projetadas no Mine e impressão; não atribuir o mesmo defeito ao portal agregado sem teste. Política legada e teste sintético de todos canais pendentes.

### Complemento SEM-REV S02B — autoridade da capacidade

Reabertos Publico_cliente L62–96, L173–200, L254–275, model L94–112 e Portal_cliente_sessao L19–45. O cookie exige assinatura/prazo e o model compara hash atual e cliente existente; não deriva validade da senha do cliente. Alterar senha em Mine não é por si só revogar o link agregado; tratar como decisão de política e testar separadamente, não como defeito automático. Origem usa host e Sec-Fetch-Site com CSRF obrigatório; não descrevê-la como comparação completa de origem. Mídia passa por posse/publicação/MIME, independentemente da existência de um link individual ativo. Preservar essas guardas e ausência de escrita comercial; no-store não apaga cópia já entregue. Não alegar execução HTTP.
