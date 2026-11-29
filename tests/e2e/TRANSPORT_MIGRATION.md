# Migração do e2e do portal agregado

O antigo `portal-cliente-publico.cjs` descrevia o contrato de token no caminho e foi removido porque o contrato mudou para fragmento + troca por cookie. Mapeamento da cobertura:

| Cobertura antiga | Onde está agora |
|---|---|
| Link válido abre a lista; cliente vê apenas as próprias OS; OS de outro cliente 404 | `portal-transport-security.cjs` (dois clientes, cookie independente) e `portal-transport.cjs` |
| Filtros e detalhe da OS; notas privadas ausentes | `TrifaseClientePublicoTest`, `PortalClienteListaTest` e capturas de detalhe |
| Anexo publicado 200; privado/outro cliente 404; vídeo Range | `portal-transport-security.cjs` (mídia cruzada) e `portal-transport.cjs` (imagem/miniatura/vídeo/anexo) |
| Link individual legado continua válido | `portal-transport-security.cjs` e `tests/e2e/aggregate-media-http.py` |
| Renovação/revogação/expiração invalidam acesso | `portal-transport-security.cjs` (rotação, revogação, expiração, mídia) + `TrifaseClientePublicoTest` |
| Renovação/revogação pela tela administrativa | Cobertura de modelo em `TrifaseClientePublicoTest`; o controller `Trifase_cliente` não mudou. Verificação manual antes do release. |
| Login do cliente autenticado e dashboard | `AreaDoClienteTest`, `PortalFinanceiroDisponibilidadeTest` e e2e autenticado existente |

O fluxo agregado agora exige JavaScript para o bootstrap; a página sem JS orienta pedir o link individual. Navegadores in-app continuam não testados em dispositivo real.
