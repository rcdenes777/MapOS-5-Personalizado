# Aceite condicional HGT016 — transporte seguro do link agregado

**Status: aceite técnico CONDICIONAL. NÃO implantado.** Este documento cobre a branch `fix/hgt016-aggregate-transport`, commit de código `aac91828` (base `0e501042`, runtime anterior `9783f4dd`), com testes de contrato em `tests/e2e/portal-transport.cjs` e `tests/e2e/portal-transport-security.cjs`. Substitui, apenas para o link agregado do HGT016, o contrato de token no caminho descrito no aceite anterior; o link individual de OS (`publico/*`) permanece inalterado.

## 1. Contrato novo

- Link agregado: `<base>/publico_cliente/#<token>`. O fragmento não é enviado em HTTP (path, query ou Referer). A raiz sempre entrega o bootstrap, mesmo com cookie ativo: um fragmento novo prevalece sobre a sessão anterior. Sem fragmento, o JS navega uma única vez para `/publico_cliente/painel`; fragmento inválido mostra erro e nunca reutiliza a sessão anterior.
- Bootstrap `GET /publico_cliente/` serve página com CSP `default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self'; img-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'` e JS externo que lê o fragmento, limpa o histórico (`history.replaceState`) e faz POST form-urlencoded para `/publico_cliente/sessao`.
- Exchange exige CSRF do CI (cookie double-submit `SameSite=Strict`), valida origem quando presente e só então emite cookie `portal_cliente_sessao`: payload assinado (HKDF/HMAC com `APP_ENCRYPTION_KEY`), nonce aleatório, `cliente_id`, `token_hash`, expiração limitada a 1 h ou ao prazo do token; `HttpOnly`, `Secure` em HTTPS, `SameSite=Lax`, `Path` escopado às rotas públicas. Não compartilha `app_session` nem sessão de cliente autenticado.
- Cada requisição verifica assinatura, expiração, igualdade com o `token_hash` atual (rotação invalida), revogação e posse/publicação por OS/anexo. Rotas limpas: `painel`, `os/<id>`, `anexo|miniatura|imagem|video/<os>/<anexo>`, somente GET/HEAD; POST/PUT/DELETE nelas respondem 404 no controller. O único POST aceito é o exchange, que falha fechado se `csrf_protection` estiver desligado. O redirecionamento pós-exchange usa a origem pública configurada (`TRIFASE_PUBLIC_BASEURL`); se ela não estiver definida, o helper cai para `base_url()` (`APP_BASEURL`), nunca para o Host da requisição. Mídia mantém `HEAD` e `Range` (206 comprovado).
- Caminhos agregados antigos (`/publico_cliente/index|os|anexo|.../<token>`) respondem **410 neutro**, sem redirecionar, sem ecoar o token e sem log; todos os tokens agregados existentes estão expirados.
- Geração no painel passa a emitir a forma com fragmento; o link individual legado e a negociação permanecem como estão.

## 2. Evidência

- Unitário focado: 205 testes / 586 asserções; biblioteca de sessão com 11 testes / 63 asserções; PHPStan limpo; JS 216.
- E2E laboratório: exchange → URL limpa sem token; cookie `HttpOnly/Lax` com path público; `imagem` 200, `miniatura` 200, `video` 206 com `Range`, `anexo` 200; legado 410 sem eco; POST sem CSRF 403; cookie adulterado 410.
- Nginx laboratório (config real + 4 locations novas): `nginx -t` OK e 13/13 casos (bootstrap/painel/os/mídia/exchange, GET no exchange negado, POST em leitura negado, ids inválidos bloqueados, legado 410, `publico/*` preservado).

## 3. Limites e riscos residuais

- Navegadores in-app (WhatsApp) e política de cookies não foram testados em dispositivo real; o fluxo exige JavaScript. Sem JS, a página orienta pedir o link individual.
- Nginx: o candidato de laboratório (`sha256 4cf88de7…`) foi validado com `nginx -t` e 13/13 casos, mas **não está versionado no repositório**. A configuração `docker/etc/nginx/default.conf` não contém máscara/`limit_except`/410; sem aplicar o candidato à instância real antes de expor, não há garantia de log mascarado nem de bloqueio de métodos. A configuração de produção atual já tem `log_format` mascarado no listener do painel.
- O dataset analítico gratuito do Cloudflare continua registrando URIs dos links individuais legados (token no path), que são pré-existentes; o link agregado deixa de colocar bearer em URL. Logpush/outros sinks seguem desconhecidos por falta de permissão de leitura.
- `tests/e2e/portal-cliente-publico.cjs` foi removido por descrever o contrato antigo (token no path); a cobertura foi mapeada em `tests/e2e/TRANSPORT_MIGRATION.md` para `portal-transport.cjs`, `portal-transport-security.cjs`, `aggregate-media-http.py` e testes unitários. A renovação/revogação pela tela administrativa permanece como verificação manual antes do release.
- Nada foi mesclado, migrado, publicado ou aplicado em produção; o release continua condicionado a decisão explícita do GPT.
