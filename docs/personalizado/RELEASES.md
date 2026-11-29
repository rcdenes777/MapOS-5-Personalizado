# Registro de releases e decisões

Este registro distingue a situação de implantação dos documentos históricos de laboratório. Atualizar com revisão e evidência verificáveis; não reescrever retrospectivamente recibos anteriores.

## HGT016 — portal do cliente e transporte seguro

| Item | Resultado |
| --- | --- |
| Data | 28–29/11/2026 (janela local) |
| Revisão funcional | `77e7514019224a98146bc4ef4cfd6f7255a612cf` |
| Revisão final implantada | `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b` |
| Branch de produção | `v5-trifase` |
| Migration | `20261128020000` |
| CI final | [46209821172](https://github.com/rcdenes777/MapOS-5-Personalizado/actions/runs/46209821172), 6/6 |
| Integração de formatação | [PR #9](https://github.com/rcdenes777/MapOS-5-Personalizado/pull/9), FF para revisão final |
| Estado | Implantado e aceito, com verificações manuais residuais |

### Alterações funcionais

- Área autenticada e agregado: melhor uso da largura, consistência visual, filtros e resumo financeiro.
- Área autenticada: resposta do cliente ao orçamento vigente e registro de autoria, sem ampliar autorização do agregado.
- Imagens e vídeos publicados: prévia/reprodução, download separado, posse e publicação verificadas.
- Transporte agregado: fragmento, exchange, cookie assinado separado, URL limpa, revalidação a cada solicitação, invalidação de caminhos agregados antigos.
- Migração aditiva da autoria de eventos; preservar registros legados e hashes.
- Formatação final corrigida em quatro arquivos, sem mudanças funcionais.

### Evidências de implantação

Recibos HGT016-H16, H17, H18, H19 e H20, e encerramento G20 no canal privado de supervisão. H16 registra backup e restauração isolada com 63 tabelas comparadas, migration e configuração Nginx validada. H17 comprova mídia positiva e link individual sintético. H20 registra sincronização final de 982/982 arquivos rastreados e CI verde da branch principal.

| Evidência | Referência imutável |
| --- | --- |
| Implantação funcional | [H16](https://github.com/rcdenes777/Supervisor_communication/blob/96256356241a6b5ecc3831becc38035256d7996e/messages/HGT016-H16.json) |
| Smokes complementares | [H17](https://github.com/rcdenes777/Supervisor_communication/blob/588bbdea7242eda48607e539006f38c3dd71078f/messages/HGT016-H17.json) |
| Correção CI | [H18](https://github.com/rcdenes777/Supervisor_communication/blob/8605bae68e193ab707a9d5a784feeedcd3823a7c/messages/HGT016-H18.json) |
| Release final | [H20](https://github.com/rcdenes777/Supervisor_communication/blob/35d41028388afd65e6a212cdc6df20eef1413cd1/messages/HGT016-H20.json) |
| Aceite final | [G20](https://github.com/rcdenes777/Supervisor_communication/blob/ec88bf7498ba13c51e528bbe37b5b1f84577a61d/messages/HGT016-G20.json) |

O acesso aos recibos privados exige permissão ao repositório de comunicação. Não copiar seus dados operacionais privados para documentação pública.

### Resultado e limites

Foi verificado HTTPS real: sessão e isolamento A/B, revogação, rotação, expiração, detalhe/imagem 200, Range de vídeo 206, HEAD, negativas 404/410, link individual sintético válido, cache privado DYNAMIC e ausência de token sintético cru nos logs locais examinados. O link agregado de teste do proprietário foi revogado com autorização; nenhum cliente recebeu mensagem. Os links individuais preexistentes foram preservados.

Não executados na produção: aprovação autenticada/replay e gerenciamento administrativo completo (contas não usadas), navegadores in-app. A cobertura em laboratório não equivale a essas verificações reais. Não afirmar que todos os testes locais passaram: uma reexecução posterior teve 12 erros e 4 falhas de ambiente, embora o CI exato tenha passado. Escopo de logs externos e regra de cache não integralmente legíveis; comportamento observado privado foi aprovado. Tokens individuais legados continuam em URL; não há garantia de ausência em todos os logs externos.

A configuração Nginx específica foi aplicada e verificada, mas não integra o repositório do MapOS. Conservar cópia aprovada no backup; para reinstalação ou migração de servidor, revalidar a configuração e os smokes. Rollback pronto, sem down destrutivo ou restauração automática de dados. Nenhuma outra feature foi incluída na correção de CI.

### Decisões técnicas

| Decisão | Motivo e consequência |
| --- | --- |
| Agregado continua somente leitura | Não transformar link geral em credencial de aprovação. |
| Transporte com fragmento e cookie | Evitar bearer agregado em URLs HTTP; exigir JS/cookies e testar troca de sessão. |
| Autoria aditiva | Distinguir equipe, link público e cliente autenticado sem reescrever fatos antigos. |
| Preservar link individual | Evitar ruptura do canal existente; risco residual de URL legado documentado. |
| Rollback de código com schema aditivo | Preservar autoria e histórico após release. |
| CI completo antes de release | Incluir formatador; não aceitar apenas testes e análise estática verdes. |

### Documentos históricos

[ACEITE_HGT016_9783F4DD](../trifase/ACEITE_HGT016_9783F4DD.md) e [ACEITE_HGT016_TRANSPORTE](../trifase/ACEITE_HGT016_TRANSPORTE.md) são registros do estado **anterior** à implantação; seus avisos de "não implantado" eram válidos à época e não são o estado atual. O contrato do transporte atual substitui o formato agregado antigo descrito em [PORTAL_CLIENTE_PUBLICO](../trifase/PORTAL_CLIENTE_PUBLICO.md). [DEPLOY_PORTAL_CLIENTE](../trifase/DEPLOY_PORTAL_CLIENTE.md) refere-se a candidato anterior. Não usar instruções antigas como runbook atual sem conferir revisão.

## Releases anteriores e futuras

O histórico funcional anterior está em [CHANGELOG](../../CHANGELOG.md) e [docs/trifase](../trifase/). Não foi reconstruído um inventário completo de implantações anteriores: documentos de laboratório não comprovam deploy. Para uma nova release, acrescentar entrada com data, SHA, migration, CI, backup, validação, autorizações, residual e rollback. Mudanças apenas documentais não representam nova implantação funcional.
