# Fila controlada de complementação e validação

**Estado:** documento de trabalho; não é uma ordem de execução já enviada ao Hermes. Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. A auditoria atual é estática por GitHub. O histórico anterior não é tratado como autoridade. O benchmark HGT017 foi aceito e recebeu STOP; nenhuma revisão documental pelo Hermes foi iniciada nesta etapa.

## Convenções de evidência

- **V-SRC**: conteúdo observado em fonte primária do SHA; não prova execução.
- **INV**: caminho/nome/assinatura localizada; sem validação semântica.
- **V-SCHEMA**: referência física efetiva DOC-DB-01; checksums e metadados conferidos pelo GPT.
- **V-LAB**: evidência reproduzível em laboratório do mesmo SHA. Na auditoria estática original ainda não produzida; as reproduções posteriores e limitadas de ACH-021, ACH-036, ACH-037, ACH-038, ACH-050 e ACH-046 são descritas abaixo, sem ampliar a classificação dos demais achados.
- **V-PROD**: evidência operacional autorizada do ambiente real; não inferir pela branch.
- **PENDENTE**: falta leitura, decisão, ambiente ou prova. Não transformar hipótese em fato.
- **DIVERGÊNCIA**: contradição entre fontes ou comportamento; registrar ambos e pedir decisão antes de alterar software.

O [registro de achados](ACHADOS_REVISAO.md) contém prioridades e critérios de validação específicos, sem autorização para alterar código. A [fila COR-5](FILA_CORRECOES_MAPOS5.md) consolida todos os 55 achados para reprodução e eventual correção do MapOS 5, com gates, revisão e autorização de produção separados.

## Pacotes de complementação (não são autorização de execução)

| ID | Escopo e motivo | Entrega verificável |
| --- | --- | --- |
| DOC-DB-01 | **Extração e dicionário físico concluídos (V-SCHEMA).** [Referência e volumes](banco/README.md). | Residual: renderização dos DERs, resolver os 71 campos restantes (11 anteriores e 60 no [inventário legado](ENTIDADES_LEGADAS.md)) do [dicionário semântico](banco/SEMANTICA.md), rastrear leitores/escritores alternativos (recorte 11: 18 fontes focais e BasePaymentGateway/Conecte_model, sem promover campos), relações lógicas restantes (recorte 10: exclusões e identidade financeira; ACH-050), rastreio nominal de origem 70/70 concluído; diferença 59/63 (quatro tabelas legadas); comparar fresh install e upgrade sintético conforme [MIG-001](MIGRACAO_INTEGRIDADE.md). Não repetir extração de produção nem restauração do dump sem motivo. |
| DOC-OS-01 | CRUD nativo, alterações conjuntas de cliente/status, itens, faturamento, exclusão, API. | Rastrear Os.php, Os_model, helpers e API; catálogo de requisitos, métodos/validação/estado, tabelas e testes por método; distinção de regras condicionais e legado. |
| DOC-ORC-01 | Publicação, negociação, comunicação e decisão documentadas por [fonte](ORCAMENTO_PUBLICACAO.md). | Residual: vincular asserts, conferir consumidores/views, testar índices e concorrência MySQL; revisar ordem de replay e diferença entre regularização explícita e resposta interna tardia, sem alterar código automaticamente. |
| DOC-FIN-01 | [Correções, acerto, conciliação e projeções](FINANCEIRO_CORRECOES.md) documentados V-SRC. | Residual: consumidores, contratos HTTP restantes, asserts, concorrência e reconciliação real em laboratório; verificar colisão potencial da chave derivada de devolução. |
| DOC-CAN-01 | Dependências de estoque/financeiro na retirada parcial e acerto. | Validar regra de baixa da linha, quantidade fracionária de serviço, movimento estoque, replay, rollback e estados intermediários; complementar contrato. |
| DOC-MOD-01 | Contratos principais dos módulos especializados publicados (V-SRC); ver [índice](README.md). | Residual: views, helpers, consumidores alternativos, permissões por campo, contratos HTTP completos, asserts, concorrência e evidência operacional. |
| DOC-MOD-02 | Cadastros, itens, vendas, lançamentos, cobranças, arquivos e administração documentados V-SRC. | Residual: [painel, agenda e busca](PAINEL_OPERACIONAL.md) V-SRC, paridade e autorização pendentes; leitores/escritores de entidades legadas e consumidores alternativos; [relatórios](RELATORIOS.md) V-SRC com execução e paridade pendentes; validar ACH-006–011, ACH-015–018 e ACH-019–026/041 com fixtures isoladas, transporte/gateway fake, sem chamadas externas. |
| DOC-SEC-01 | [Autenticação e sessões](AUTENTICACAO_SESSOES.md), permissões, API e [armazenamento](ARQUIVOS_ARMAZENAMENTO.md) com contratos V-SRC. | Residual: CSRF/verbos por rota, último admin, desafios 2FA após mudança de credencial, driver de sessão (fonte lockada examinada; runtime e concorrência pendentes), guardas por recurso, cache/logs e reprodução ACH-012–014/017. Usar credenciais e tokens sintéticos. |
| DOC-API-01 | [47 handlers, 35 aliases e autenticação catalogados](API_V1.md). | [Recorte cliente/cadastro e validade do principal](API_CLIENTES_CONTRATOS.md) V-SRC; [API de OS por operadores](API_OS_CONTRATOS.md) V-SRC; [Catálogo, operadores e endpoints comuns](API_CATALOGO_USUARIOS_CONTRATOS.md) V-SRC; ACH-027–035 pendentes de execução; ACH-025 A+B, ACH-036, ACH-037, ACH-038, ACH-050, ACH-046 e a fatia serviço de ACH-047 têm atualizações focais limitadas descritas abaixo. [API-OUT-01](API_SAIDAS_MENSAGENS.md) V-SRC: envelopes/mensagens da área cliente, projeções e ACH-046. [API-OUT-02](API_SAIDAS_OPERADORES.md) V-SRC: 25 handlers adicionais, ACH-047/048; [API-OUT-03](API_SAIDAS_OS.md) V-SRC: 16 handlers OS, ACH-049; 47/47 com recortes de saída. Residual: contratos exatos de tipos/caminhos indiretos e OpenAPI validado; testar fallback _remap, autorização de objeto, parâmetros indiretos e respostas reais. |
| DOC-UI-01 | Não foi possível ver cada tela real com o conector. | [Manual inicial V-SRC/INV](MANUAL_OPERACIONAL_UI.md): 197 views inventariadas, perfis, cadastros e OS clássica/piloto; [UI-02](MANUAL_OPERACOES_ESPECIALIZADAS.md): 33 operações especializadas, [UI-03](MANUAL_ESTOQUE_ADMIN_CLIENTE.md): 33 entradas/ações adicionais; completar mensagens e capturas desktop/mobile em laboratório. ACH-042/043/044; não usar screenshots de produção. |
| DOC-OPS-01 | [Administração](ADMINISTRACAO_OPERACOES.md) descreve backup SQL, configuração e migrations; runtime externo não inferível apenas pelo repo. | [Rastreabilidade de operação/recuperação](TESTES_OPERACAO_RECUPERACAO.md) V-SRC, ACH-039/040 e QA-020–024/031, ACH-045/051/052; reproduzir instalação descartável, lockfiles, compose/Nginx/flags, gates, backup/restore de banco e storage, rollback e proteção de fila/segredos; verificar ACH-013/018. Não executar mutações reais. |
| DOC-TEST-01 | [Rastreabilidade focal V-SRC](TESTES_RASTREABILIDADE.md): 22 vínculos, inventário 118 PHP/28 JS/2 integração/7 scripts e2e; seis lacunas QA. [Módulos críticos](TESTES_MODULOS_CRITICOS.md): 41 vínculos adicionais (podem sobrepor matriz geral), 3 linhas de lacunas, seis observações QA específicas e cinco jornadas refinadas. [Segurança e portal](TESTES_SEGURANCA_PORTAL.md): 30 vínculos focais, QA-015–019, quatro refinamentos P0; roteiro de mídia agregado antigo exige atualização antes da execução. [Operação e recuperação](TESTES_OPERACAO_RECUPERACAO.md): 18 vínculos focais, QA-020–024 e cinco ensaios. [Relatórios e interface](TESTES_RELATORIOS_INTERFACE.md): 28 vínculos focais, QA-025–030, ACH-041 e cinco refinamentos. [Plano](TESTES_MELHORIAS.md): 55 famílias ACH + 12 transversais. | Residual: matriz integral requisito → método → assert → resultado/evidência, expandir amostra, gates e execução em ambiente autorizado, registrar ignorados/erros/ambiente. Não tratar plano como testes implementados. |
| DOC-RNF-01 | [RNF-01](REQUISITOS_NAO_FUNCIONAIS.md) descreve limites, dependências e nove critérios propostos; nenhuma meta aprovada. | Medidas reproduzíveis em lab e critérios propostos separados de requisitos aprovados; sem alegar SLA/SLO. |
| DOC-ADR-01 | [ADR-CAND](DECISOES_ARQUITETURA_MAPOS7.md): 14 candidatos de destino, não decisões aprovadas; razão histórica não inferível só pela implementação. | Registros ADR verificáveis em commits/recibos originais; distinguir motivo documentado de inferência; não tratar doc antiga como prova sem corroborar. |

## Consolidação documental

[AUDITORIA_DOCUMENTAL](AUDITORIA_DOCUMENTAL.md) registra o checkpoint auditado, a correção de métricas e referências e os pacotes de revisão independente. Não constitui revisão independente, autorização de execução ou aceite. As lacunas da tabela acima permanecem abertas até prova ou aceitação explícita.

## Protocolo para o Supervisor Hermes (após encerramento do benchmark)

1. Confirmar branch documental, SHA de código e estado de produção por leitura; não mudar software, migrations, dados reais, flags, rotas de agentes ou configuração de produção.
2. Revisar documentos V-SRC contra fonte pinada e corrigir somente documentação na branch dedicada. Evidência por arquivo/método/linha ou trecho, ID de requisito e teste. Não reescrever material correto para gerar volume.
3. Priorizar o residual de DOC-DB-01 e DOC-UI-01, que exigem ambiente local. Não repetir a extração estrutural já concluída. Usar laboratório sintético isolado, mesmo motor, sem acesso a dados/credenciais reais. Reportar ambiente e bloqueios.
4. Completar módulos restantes por fatia vertical, com revisão técnica proporcional. Para cada requisito, diferenciar fato observado, requisito pretendido, caso ainda não comprovado e sugestão de alteração. Proibir criação de regras novas por dedução.
5. Documentar contradições e questões a verificar (por exemplo, ordem de replay de canais distintos, quantidade fracionária de serviço convertida para int no resumo de custo, rotação de refresh em chamadas distintas e índices unique declarados versus instalados), não corrigir código nesta missão. Escalar achados de segurança ou integridade separadamente ao GPT.
6. Entregar revisão exata, inventário de cobertura, documentos novos, evidência da validação e limitações. Nenhum merge/deploy automático. GPT decide aprovação documental após revisão.

## Critérios para considerar completa

Todos os módulos, rotas, ações e requisitos relevantes catalogados com fonte verificável; esquema final e DER conferidos; manual por perfil com exemplos/capturas sintéticas; contratos de API completos; matriz de testes sem falsos PASS; procedimentos reproduzíveis de instalação/backup/recuperação; decisões registradas; lacunas declaradas e aceitas. Documentação não autoriza alterações funcionais. A existência deste checklist não significa conclusão.

Transferência: [TRANS-01](TRANSFERENCIA_MAPOS7.md) consolida critérios de preservação, transformação e não transporte de credenciais; não substitui aprovação dos candidatos A7 nem ensaio LEG-T02. ACH-053 requer adapters fake e política explícita de destino de notificação.

A segunda autoauditoria [DOC-AUD §§5–6](AUDITORIA_DOCUMENTAL.md) lê 61/61 documentos e verifica os 53 IDs da fila/plano; DOC-G01 conferido no recorte, DOC-G02–05 abertos. As correções de contagem e renderização não alteram regras ou testes. Não declarar fechamento de conteúdo pela conferência estrutural; revisão independente e laboratório ainda não autorizados/despachados nesta etapa.

[REV-P0](REVISAO_ADVERSARIAL_P0.md) inicia revisão adversarial (4/36, REC-01): preservar contraprovas, distinguir erro/exceção e estado efetivo, incluir destino de restore com credenciais sintéticas anteriores, falha de leitura DDL e limites de downgrade. 32 pendentes; não acionar laboratório ou Hermes automaticamente. Guia antigo de replay focal não deve ser executado no baseline latest sem plano aprovado.

REV-P0 REC-02 A concluído: 10/36 acumulados e 26 pendentes. Revisar o restante de identidade/segurança antes de REC-03; não tratar comportamento intencional de senha inicial como regra segura a transportar. Oráculos de falha/concorrência em laboratório sintético, sem despacho automático.

REV-P0 REC-02 completo: 16/36, 20 pendentes. Expiração administrativa, sessão Mine, autorização e projeções, configuração efetiva do Nginx exigem oráculos isolados; FK legada de revisão de orçamento é fixture candidata ACH-038, sem dados reais.

REV-P0 final: 36/36 P0 revisados estaticamente; zero IDs residuais desta rodada, todos continuam abertos para execução/refutação/decisão. Os 65 oráculos permanecem propostos, não executados; gate de revisão independente, laboratório, 71 campos residuais e decisões de política não encerrados. Priorizar REC-01→REC-02 antes de ensaios dependentes, fake externo sempre. Sem despacho automático.

[SEM-REV](REVISAO_SEMANTICA_INTEGRAL.md) lote S01: 16/62 documentos integrais do checkpoint de entrada; ACH-054 novo (37 P0, 17 P1, 66 famílias propostas). Readiness nominal não basta para acerto positivo; ensaio REC-01/03 e evidência independente pendentes. Os 36 P0 originais continuam com manifesto histórico fechado, não alterar a contagem daquele recorte.

SEM-REV S02A: 19/62 originais integrais, 43 pendentes; extensões ACH-007/046/050 em REC-03 e QA-PLAN, sem novo ID. Confirmar jornada venda faturada→cancelada→exclusão financeira e estoque; permutações de cobranças por venda; baixa e vínculo em exclusão nativa, guardas/rollback. Política de retenção e execução pendentes. S02B mantém sete originais pendentes da rodada interrompida.

SEM-REV S02B: S02 completo, 26/62 originais, 36 pendentes; ACH-055 P0 novo (55 achados, 38 P0/17 P1, 67 famílias propostas), REC-02/QA-PLAN. Reproduzir desafio web 2FA pendente após troca de senha, sem confundir com bypass do segundo fator ou sessão Mine. Próximo S03 API/rotas; nenhuma execução ou revisão independente.

SEM-REV S03: oito originais API/rotas, 34/62 acumulados, 28 pendentes. ACH-030 estendido para política 2FA/grupo; 55 ACH/38 P0/17 P1 e 67 famílias propostas mantidos. Dispatch, tipos, consumidor e OpenAPI dependem de laboratório. Próximo S04 administração/painel/relatórios/manuais/RNF.

SEM-REV S04: sete originais adicionais, 41/62, 21 pendentes. ACH-015 refinado (fila, remoção concorrente, confirmação indevida); corrigidos limites documentais de data/renovação/start_process. Metas RNF ainda candidatas, artefatos e navegador pendentes. Próximo S05 matrizes QA; 55 ACH e 67 famílias mantidos.

SEM-REV S05: seis originais adicionais, 47/62, 15 pendentes. Corrigidos CI/RNF (npm audit previsto, test:js/MySQL/e2e não previstos no CI padrão), QA-012 (origem vazia válida) e precisão de política/timestamps. 55 ACH, 67 famílias propostas e 29 observações QA mantidos. Próximo S06A inventário/DDL/legado/migração, S06B/C banco e S07 ACH/ADV. Sem execução.

SEM-REV S06A: quatro originais adicionais, 51/62, 11 pendentes. DDL inicial corrigido de 27 para 28 definições; 368/368 caminhos/SHA do inventário conferidos. 59 nomes esperados/63 físicos, residual semântico 71 mantido. Próximo S06B/C banco; S07 ACH/ADV. Sem novo ACH ou execução.

SEM-REV S06B: oito originais adicionais, 59/62, três pendentes. Confronto integral estruturado dos cinco volumes com snapshot: 63/574/167/97/75 sem divergência de conteúdo, 75 arestas e catálogo DER, 70 migrations conferidas com JSON. Renderização e runtime não executados. Próximo banco/SEMANTICA e ACH/ADV.

SEM-REV S06C: dicionário semântico integral, 60/62, dois pendentes. 514 pares tabela/campo únicos e existentes; 503 observados, residual 71 confirmado, 49 completas/10 parciais/4 não consolidadas. Corrigidos título, distinções e status de investigação. Nenhuma promoção por inferência.

SEM-REV S07 (checkpoint histórico, anterior à reprodução focal de ACH-021 abaixo): **62/62 originais (100%)**, zero restantes nesta revisão estática; registro ACH e ADV relidos integralmente, correspondência de manifesto/55 IDs/prioridades/67 famílias conferida. Não confundir com critérios de conclusão geral: 55 achados ABERTOS, 71 campos residuais e REV-01–07/ensaios HTTP, MySQL, recuperação, navegador e políticas continuam pendentes. Sem autorização de execução, patch ou despacho.

## Atualização focal — ACH-021

A reprodução posterior no baseline `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b` é restrita ao controller com stubs, sem HTTP ou banco, em seis casos nos dois caminhos; detalhes e referências H87/H91/H94 em [ACH-021](ACHADOS_REVISAO.md#ach-021--ordem-de-tipo-desconto-e-valor-com-desc-invertida-na-exportação-financeira). O candidato `2d5e02f1a2020a04c86d0c286f91993eaaa68094` está publicado somente na branch isolada `fix/ach-021-xlsx-financeiro`; integração ao baseline e implantação continuam pendentes. Não há prova E2E HTTP/MySQL ou de produção, nem validação global dos demais achados.

A suíte determinística `tests/Unit`, conforme `messages/HGT019-H92.json` no commit do canal `2fb6c0b71f22404b0a7c8351d1a32e8e2c613ecf`, registrou original 2183 testes/11393 asserções e candidato 2189/11453, ambos exit 0 e um skip cada. São resultados relatados nessa evidência, não uma nova execução nesta atualização.

**Ressalvas de QA, separadas do defeito de produto e sem novo ACH:**
- A fixture nula expõe deprecação de `htmlspecialchars(null)` na biblioteca XLSXWriter travada: deprecações da suíte passam de 1 no original a 2 no candidato; não atribuída às quatro linhas de produto.
- Fragilidade pré-existente de ordem aleatória em `OsFormulario`/`OsTela`/`ApiOsSeguranca`, sensível à permutação: não se pode afirmar segurança para qualquer ordem. H92 registra seed 1 aprovada e falhas com seed 12345 também no original.
- Higiene dos stubs: o teste grava `$GLOBALS` sem `tearDown`; nenhuma colisão foi observada no recorte verificado, o que não elimina a dívida latente. H94 registra as três ressalvas.

## Atualização focal — ACH-036

A reprodução posterior no baseline `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b` usou controller POST real, model real, Query Builder do CodeIgniter e SQLite em memória, com fronteira HTTP/framework stubada; resultados e referências H98/H99/H100/H101 em [ACH-036](ACHADOS_REVISAO.md#ach-036--cadastro-de-serviço-busca-o-registro-de-resposta-por-expressão-textual-em-vez-do-id-inserido). O candidato `7d3f580d421741018fcf9e075997f370c148a452` foi publicado apenas na branch isolada `fix/ach-036-api-servico-id` e aceito somente para integração isolada em desenvolvimento. Integração ao baseline, HTTP/MySQL E2E e implantação continuam pendentes; não há prova em produção nem validação global.

Conforme H100/H101, o teste de regressão no original teve quatro falhas previstas em 5 testes/41 asserções (exit 1); no candidato, 5/44 (exit 0). A suíte completa determinística registrou original 2183 testes/11393 asserções e candidato 2188/11437, ambos exit 0 e um skip cada; o filtro de API registrou 182/756 versus 187/800, ambos exit 0. São resultados relatados nas evidências, não nova execução nesta atualização.

**Ressalvas de QA, separadas do defeito de produto e sem novo ACH:**
- Três deprecações adicionais de propriedades dinâmicas do driver SQLite (`compress`, `stricton`, `failover`) são expostas pelo teste e também ocorrem no original com o teste; não atribuídas à linha de produto.
- `PaginacaoTest` isolado falha por ausência de `base_url()` nos dois lados, dependendo de outro arquivo carregar o helper.
- A suíte apresenta fragilidade pré-existente à ordem reversa nos dois lados; não há garantia para qualquer ordem.

## Atualização focal — ACH-037

VAL-004 reproduziu a aceitação e persistência de senha de 7 caracteres no POST do baseline com validador real configurado; 8 foi aceita e senha vazia rejeitada com 400. Model real e SQLite de memória foram usados pelo deep, com entrada, autenticação e resposta controladas. O seam distinto do terra e a comparação focal com web e PUT estão em [ACH-037](ACHADOS_REVISAO.md#ach-037--criação-de-operador-pela-api-não-aplica-tamanho-mínimo-de-senha). O candidato `ebbf86f7c86c40e2245d6ea8e2a95877065de412` foi publicado apenas no ref isolado `fix/ach-037-api-usuario-senha-minima`; integração ao baseline e implantação pendentes.

Conforme H114, RED focal no original: 4 testes/18 asserções, uma falha esperada, exit 1; GREEN: 4/22, exit 0. Suíte completa baseline: 2183/11393, 1 deprecation, 1 skip, exit 0; candidato: 2187/11415, 12 deprecations, 1 skip, exit 0. Nas duas ordens explícitas dos arquivos relacionados, baseline 28/81 e candidato 32/103, exit 2 em ambos, com os mesmos dois erros pré-existentes de `base_url()` em `PaginacaoTest`. O teste usa `RunTestsInSeparateProcesses` e `PreserveGlobalState(false)`; 11 deprecations adicionais permanecem. Resultados relatados em `messages/HGT019-H114.json` no commit `4b853c3e89e026c3fe388afd44f84896793e95a5`, evidência `evidence/HGT019-G119`; não são nova execução nesta atualização.

Conforme H115, trim, escalares, arrays e multibyte são análise de fonte e sonda de runtime, não casos end-to-end do handler em log cru. O warning de cast de array e a semântica de espaços permanecem residuais; não se afirma paridade completa nem garantia para ordem arbitrária. Não há E2E HTTP/MySQL/JWT; situação, UF e expiração permanecem separadas e não validadas. Publicação: `messages/HGT019-H115.json` em `1693c4cd6b2d0905e52943343acdfa081c51f3a0`, evidência `evidence/HGT019-G120`.

## Atualização focal — ACH-038

VAL-003 confirmou no baseline o falso sucesso e a auditoria com `delete()=false` no handler real com dependências controladas; o caso separado de model real em SQLite de memória não prova MySQL. O candidato `bc67e9a99da98742d2b648b0d6ce3856dc89273d` foi publicado apenas no ref isolado `fix/ach-038-api-usuario-delete` e aceito somente para integração isolada em desenvolvimento. Histórico e referências H104–H108: [ACH-038](ACHADOS_REVISAO.md#ach-038--exclusão-de-usuário-pela-api-ignora-resultado-da-remoção). Integração ao baseline, HTTP/MySQL E2E e implantação seguem pendentes; não há prova de atomicidade 2FA nem validação global.

Conforme H107, RED no controller original: 5 testes/15 asserções, uma falha esperada, exit 1; GREEN: 5/23, exit 0. As duas ordens explícitas Usuários→Clientes e Clientes→Usuários tiveram 8/29 cada, exit 0; ordem aleatória seed `20261201`: 8/29, exit 0. Suíte completa: 2188 testes/11416 asserções, exit 0, 4 deprecations e 1 skip. São resultados relatados na evidência, não nova execução nesta atualização; não garantem qualquer ordem arbitrária.

**Dívidas de QA, separadas do achado e não atribuídas ao código de produto:** erros pré-existentes de `site_url()` em `ApiOsSegurancaTest`; três deprecations do driver SQLite expostas pelo teste (`compress`, `stricton`, `failover`); um skip na suíte.



## Atualização focal — ACH-046

O DELETE API e `Os_model` reais em SQLite, com autenticação/resposta controladas e flags desligadas, reproduziram a exclusão da OS e das duas cobranças (10 cancelada, 20 ativa), com 200 e auditoria, quando o `LIMIT 1` sem ordenação selecionou a cancelada. Status trocados geraram 400 e preservação; inserção reversa ainda selecionou 10, sem demonstrar dependência da ordem de inserção. Controles sem cobrança, uma ou duas canceladas permitidos e só ativa bloqueado. O índice `cobrancas.os_id` não é UNIQUE. Detalhes, limites e candidato em [ACH-046](ACHADOS_REVISAO.md#ach-046--exclusão-de-os-verifica-uma-cobrança-mas-pode-remover-todas-as-cobranças-associadas).

Candidato `bc1cef50058012f777b8bda56a49b533e5a70de3`, parent `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`, publicado somente em `fix/ach-046-api-os-cobrancas-ativas`; integração/implantação pendentes. Um intermediário foi rejeitado por teste fora de `tests/Unit`, builder falso, RED por método inexistente e três logs commitados. A guarda final usa comparação estrita contra `canceled`, bloqueia NULL/desconhecido e retorna 400 com a mensagem legada exata antes de mutar.

Resultados relatados, não reexecutados: RED 1/1, `200 is identical to 400`, exit 1; GREEN 1/42, 3 deprecações, exit 0. Baseline 2183/11393, 1 deprecação, 1 skip, exit 0; candidato 2184/11435, 4 deprecações, 1 skip, exit 0. `ApiOsSegurancaTest` isolada apresentou o mesmo erro `site_url` na L180 em ambos, dependência preexistente de ordem/boot; sem permutações explícitas. Evidências H128 (`a7bf836ad440df8bf01b101cd4cd62364c4a3046`); H129 (`edbbccb517032ac78c83360d9c1d54756031f2c3`); H130 (`7ba632c3bd99dcdf16d33c08baa51d5e50ea6c12`); H131 (`41958efcddd4e5ac539ecb61ca2bdb24ba9ffeb9`); H132 (`b98e3e782562277f57e93aba04e3ba82c6b80e51`), `messages/HGT019-H128.json` a `H132.json` e `evidence/HGT019-G133` a `G137`.

Sem falha de banco injetada, não se afirma fail-open silencioso; `get()` falso tende a levantar `Error`. Há janela TOCTOU entre SELECT e DELETE, sem garantia contra corrida; sem prova de incidência em produção ou E2E HTTP/MySQL/auth. Retenção de histórico, fluxo web/venda e ACH-008/007 deferidos. ACH-046 e ACH-050 tocam o mesmo hunk de `index_delete`: preservar ambas as guardas antes de qualquer mutação na integração futura; nenhum merge foi feito.

## Atualização focal — ACH-050

VAL-007 confirmou em laboratório sintético o DELETE de OS faturada e lançamento baixado apesar de `faturaBaixada` real retornar true; controles de lançamento aberto, estoque ativo e histórico financeiro e limites do harness constam em [ACH-050](ACHADOS_REVISAO.md#ach-050--exclusão-de-os-pela-api-não-protege-lançamento-baixado-como-o-painel). O candidato `3802154d8bc7380d9035289409d58a4d1fd2cd4c` foi publicado apenas na branch isolada `fix/ach-050-api-os-fatura-baixada`, parent `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`; integração ao baseline e implantação pendentes.

Conforme H122–H124, a primeira versão foi reprovada: suíte completa com 7 erros e 2 falhas por vazamento de `$_ENV` e docblock de isolamento ignorado no PHPUnit 12.5.33. A versão reparada usa atributos modernos e restauração de `$_ENV` em `finally`. RED: 1 teste/1 asserção, 1 falha esperada, exit 1; GREEN focal: 1 teste/37 asserções, 3 deprecations, exit 0. Suíte completa baseline: 2183 testes/11393 asserções, 1 deprecation, 1 skip, exit 0; candidato: 2184/11430, 4 deprecations, 1 skip, exit 0. As duas ordens relacionadas do candidato tiveram 84 testes/690 asserções, 3 deprecations e exit 0 cada; não há logs de ordem no baseline nem garantia para ordem arbitrária. Resultados relatados em `messages/HGT019-H120.json` a `H125.json`, commits e `evidence/HGT019-G125` a `G130` indicados no registro; não são execução nova nesta atualização.

O 409 preserva uma linha de serviço no teste, que não prova estorno real nem quantidade de estoque; 403 de estoque é guarda preexistente. Sem E2E HTTP/MySQL/auth. Identidade por descrição legada ou ID vinculado, possível over-block, duplicatas e concorrência de pagamento são residuais herdados não resolvidos. ACH-044 e ACH-006 mantêm política pendente e seus estados não mudam.

## Atualizações focais — ACH-039, ACH-043 e ACH-025 A+B

A fila permanece com 55 IDs (38 P0/17 P1): 10 linhas qualificadas, incluindo as parciais (não são dez fechadas), e 45 linhas ABERTO puras. O contador técnico conservador permanece 27/55 + ACH018A, ACH025 A+B e ACH052 A+B+C parciais. As evidências abaixo são relatos das entregas/adjudicações confrontados nesta consolidação; não foram reexecutados os testes.

- **ACH-043, origem 031:** candidato `cc7204f49972f210e7b44282c5778af3bc49a252` (parent `fbb647417bff3717766ffee7abb6177f4b99d1e6`); entrega `a4cba8cf261ea29a87ee642b12c9484af57b3dfb`, árvore `dsh/MAPOS-DSH-031`. Aceite focal só de navegação: disponibilidade combina helper piloto, módulo, duas tabelas e `registrarEntrega`; mensagem de indisponibilidade sem atalho; comprovante preservado. RED render/GREEN 4/15, MySQL atual e legado, suíte 2378/12701 e PHPStan 0 relatados. Sem HTTP/browser/login/clique/escrita e sem compatibilidade geral.
- **ACH-039, origem 038:** candidato `bf6ad94e94459f864f78604b454e2e60236e9ce1` (parent `ddd29535a4f087678931015e6cf77826591ef67c`); entrega `2272fda7631c6cafdc6ea705fc5ec9d7a9211311`, árvore `dsh/MAPOS-DSH-038`. Aceite focal; compatibilidade legada parcial. Backup único SQL, cinco transitórias DDL-only sem INSERT/sentinelas, restauração nova/existente, 71 grupos FK sem órfãos, migrations/dados persistentes e tabela de terceiro preservados; login web e guardas `cBackup`/`vCustoInterno`, ZIP/audit único/fail explícito relatados. Fixture `admin_created_at` corrigida, modo estrito intacto. Não provadas ações FK ON UPDATE/DELETE, datas zero reais, schema legado incompleto, snapshot concorrente ACH040 ou tokens email_queue ACH013. Focal 10/59, suíte 2387/12743, 3 skips/1 depreciação e PHPStan 0 relatados.
- **ACH-025 A+B, origens 043/044:** A candidato `a2482b28814eb37525a1173c2c0b77d263724196` (parent `acb130457387e3b168decc43456b2f3c54dd5543`), entrega `14f446f72aa36cf25f990ff5236d9b64c9e9471e`, árvore `dsh/MAPOS-DSH-043`; B candidato `441fce485a3955d85c4520d46aa839526d1764fa` (parent `a2482b28814eb37525a1173c2c0b77d263724196`), entrega `5ce7255946709ce489c8b6a0394b444839a39040`, árvore `dsh/MAPOS-DSH-044`. Aceitos tecnicamente no recorte: A condiciona seis contagens às guardas próprias, omite chave negada (ausência não é zero), `result=[]` quando sem conteúdo; HTTP JWT/MySQL e admin idêntico relatados, spies das seis permissões. B torna estoqueBaixo independente de `vOs` quando há `vProduto`, separa guardas de venda/custo e preserva `[]` para `vOs` sem `vProduto`; preço/custo adicional provado por spy/model SQLite, não HTTP. Suíte A 2406/12946, suíte B não-root 2406/12986 e PHPStan 0 relatados; em B, execução root teve quatro falhas FS, repetição não-root passou. App móvel/externo não validado; manter ACH-025 parcial no contador conservador, sem integração/homologação/produção.

## Atualização focal — ACH-047 (parcial)

No estado anterior a esta consolidação, a fila tinha 55 achados (38 P0/17 P1): 7 linhas qualificadas, incluindo ACH-047 parcial, e 48 linhas ABERTO puras. A atualização acima passa o total para 10 qualificadas e 45 ABERTO puras; não representa fechamento de nenhum achado.

Somente o PUT de serviço foi reproduzido em CI SQLite com handler e model reais: ID inexistente 999 retornou 200/true e `result=null`, sem persistência; edição e no-op existentes tiveram sucesso e preservaram os controles. H141 `7496983d761eb45cb5f99a0a2897ee39dca1985e`; 1 teste/16 asserções/exit 0. Candidato H142 `4316506a7bddd59ea860251be5e2ac4984675e14`, commit `e6acb7cb898f0f9bb9d67d6a47ca64240aadccc2`, publicado isoladamente em `fix/ach-047-api-servico-put-inexistente` (H144 `20386b69143079c008c9abec152cabca7d69732a`), responde 404 para alvo ausente ou readback nulo; integração e implantação pendentes. Revisão H143 `cf2a727f6b5290d3f97da973dc22fab37f71cf16` aprovou com ressalva: ID não numérico também passou de falso sucesso 200 para 404, sem teste dedicado ou prova da coerção MySQL; não é política universal de validação sintática. Detalhes, contagens e limites em [ACH-047](ACHADOS_REVISAO.md#ach-047--edição-de-cliente-produto-ou-serviço-inexistente-pode-retornar-sucesso-com-result-nulo).

Cliente e produto seguem sem validação focal nem candidato. Falha de banco com `edit=false` não provada: diagnóstico abortou com `Undefined constant ENVIRONMENT` nas duas pernas. Sem HTTP real, MySQL ou garantia de concorrência/TOCTOU; status HTTP real sob profiling não provado.
