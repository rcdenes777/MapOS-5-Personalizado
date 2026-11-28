# Aceite condicional HGT016 — candidato 9783f4dd

**Status: aceite técnico CONDICIONAL para o HGT016. NÃO implantado. Nada foi mesclado, migrado ou publicado.**

Este documento cobre apenas o candidato `9783f4dd9608f46d3d011e2a126ef0b8fae2ba2a` (branch `fix/hgt016-portal-cliente`, base `3330058df690ac911f1f028c4ad223770f2a0c97`). Ele **substitui**, somente para o HGT016, a referência de SHA do documento histórico `docs/trifase/DEPLOY_PORTAL_CLIENTE.md`, que permanece preservado e continua válido para `68dcc933`.

## 1. Identidade verificada

- Candidato publicado em `origin/fix/hgt016-portal-cliente` em `9783f4dd`; delta de 27 arquivos e uma migration nova (`20261128020000_trifase_orcamento_ator`).
- Produção real verificada por conteúdo: `application/` idêntico a `3330058d` em 491/491 arquivos. O arquivo `codigo.txt` da instalação (`6133b3ad`) está desatualizado; `6133b3ad` é ancestral da base.
- Instalação: stack Docker local `mapos-v5-trabalho-{nginx,php-fpm,mysql}`; painel `127.0.0.1:8100`, público `127.0.0.1:8110` via túnel Cloudflare `os.trifaseeletronica.com.br`; banco `mapos_ensaio` (MySQL 8.4), migrations `20261128010000`, 17 eventos, 3 clientes, 9 estados, sem colunas de ator; PHP 8.5.13; flags `TRIFASE_PUBLICO_ENABLED`/`TRIFASE_ORCAMENTOS_ENABLED` ativas; `APP_BASEURL` e `TRIFASE_PUBLIC_BASEURL` corretos; `STORAGE_PATH=/private-storage`.
- Máscara de token comprovada no listener do painel: requisição sintética registrada como `/index.php/publico/os/***`, zero ocorrências cruas; rotas de token do listener público não geram log. Erro 5xx induzido em rota de token permaneceu mascarado/ausente.

## 2. Condições de aceite

1. **Nginx**: aplicar o candidato de uma linha que acrescenta `miniatura|imagem|video` à allowlist `publico_cliente`, preservando `limit_except GET`, as rotas legadas `publico/*`/`orcamento_publico/responder` e o mascaramento. Evidência: diff `b8954eaa…`→`a7be1b8d…`, `nginx -t` OK, 16/16 casos HTTP (formas aprovadas passam, segmentos extras/ids inválidos/prefixos desconhecidos bloqueiam, POST 403, HEAD 200), 5xx mascarado e observabilidade não-token preservada. Configuração de produção só muda após backup e com reload validado.
2. **Banco**: backup verificado (dump + app + config, restauração conferida em instância isolada de mesmo motor) antes de qualquer migration. A migration de ator é expansiva, idempotente e recupera estado parcial; `down()` recusa enquanto houver autoria registrada. Nunca executar `down` destrutivo em base com auditoria.
3. **Ordem**: quiescência de escrita → backup verificado → migration → código → reload nginx → smokes. O código sem a migration falha fechado (formulário autenticado indisponível), mas não quebra consulta nem rotas públicas.
4. **Links existentes**: preservar `TRIFASE_PUBLICO_ENABLED` e os links individuais já enviados; nenhuma revogação em massa sem decisão separada.
5. **Rollback**: desligar flag, redeploy do release anterior mantendo o schema aditivo; restauração de dump é último recurso e exige rotação/revogação de links afetados.
6. **Smokes pós-deploy**: somente dados sintéticos; agregado público (index/os/anexo/imagem/miniatura/video, HEAD/Range, negações sem bytes), área autenticada (lista, formulário sem campo nome, decisão única, replay, versão obsoleta), links individuais legados e uma lista/impressão administrativa.
7. **Autorização**: merge, acesso a produção, migration, reload de nginx e deploy exigem decisão explícita e separada do GPT Supervisor; o proprietário delegou essa liberação condicional.

## 3. Evidência

- Baseline final: base 2137 testes/14 defeitos; candidato 2179/11184/14 defeitos, NEW=0; 42 testes novos aprovados; concorrência autenticado×público×equipe 6/6 com uma única decisão.
- Visual: oito capturas no SHA candidato; adjudicação independente refutou as três falhas apontadas (truncamento intencional e artefatos de captura full-page); viewport real da lista e do formulário confirma controles acima da barra fixa; alvo do checkbox 309×72 via label.
- Evidências publicadas em `evidence/HGT016/` (H06) e no relatório H07.

**Limites**: aceite documental e de laboratório; não houve deploy, migration em produção, alteração de nginx nem criação de link real. A topologia de produção foi verificada localmente; CDN/Cloudflare e coletores externos não foram inspecionados além do túnel documentado.
