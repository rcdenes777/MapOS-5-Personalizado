# Organização do Git — auditoria de 26/12/2026

Registro da manutenção organizacional do GitHub e dos repositórios locais. Nenhuma funcionalidade, dado financeiro, OS ou banco de produção foi alterado.

## 1. Números

Fotografia do fim da limpeza (26/12/2026 ~00:10): 37 branches remotas (com a `v5-trifase`), 0 PR aberto. Depois, a branch do PR #19 (`docs/organizacao-git-versionamento`) elevou o total para 38 e os PRs abertos para 1.

| | Antes | Depois |
|---|---|---|
| Branches remotas (GitHub) | **113** | **37** |
| Branches locais (repositório principal) | 9 | 7 |
| Worktrees do repositório principal | 7 (2 fantasmas) | 4 |
| PRs abertos | 1 (#18) | 0 |
| Tags | 4 | 4 (nenhuma removida) |

Contagem remota antes: 112 branches + `v5-trifase`. Classificação das 112: **82 integradas por ancestralidade** (todos os commits já estão na `v5-trifase`), **3 integradas por equivalência de patch**, **27 com commits exclusivos** (26 após o merge do PR #18).

## 2. PRs
- **#17** (Tarefa 001.1): mergeado em 25/12/2026, merge commit `a4ffca6d6b351528d06144edd87739d31963b4d4`.
- **#18** (registro da implantação): somente `docs/` (4 arquivos), sem conflito; mergeado em 26/12/2026, merge commit `a04283162766ac62e557c18d30055f1871e5875f`.

## 3. Branches removidas no GitHub (76)

Critério: todo commit da ponta já pertence à `v5-trifase` (`git merge-base --is-ancestor`), nenhum PR aberto e nenhuma citação em docs/registros nem coincidência com SHA de snapshot, backup ou versão implantada.

**Recuperação:** os commits continuam no histórico da `v5-trifase`; para recriar uma branch: `git branch <nome> <sha>`. Além disso há um bundle com todas as referências antes da limpeza (`exportacoes/mapos5-referencias-git-20261226-pre-limpeza.bundle`, 117 referências, verificado).

| Branch removida | Ponta (SHA) |
|---|---|
| `candidate/os-selo-garantia` | `484d766b` |
| `docs/tarefa-001-1-implantada` | `936a5c48` |
| `dsh/mapos-001-selo-json-invalido` | `31845d1b` |
| `dsh/mapos-003-identificacao-indisponivel` | `50e9961e` |
| `dsh/mapos-004-regressoes-identificacao` | `3de7821b` |
| `dsh/mapos-005-ach047-produto-put` | `0032bd80` |
| `dsh/mapos-006-ach032-desconto-put` | `50d65a48` |
| `dsh/mapos-006r-ach032-atomicidade` | `98d8b918` |
| `dsh/mapos-006r2-ach032-guardas` | `e706b654` |
| `dsh/mapos-006r3-ach032-estoque` | `88fe17aa` |
| `dsh/mapos-007-ach033-identidade-post` | `43cd4b75` |
| `dsh/mapos-007r-ach033-provas` | `9fc9e231` |
| `dsh/mapos-008-ach048-usuarios-post` | `f9d17373` |
| `dsh/mapos-009-loader-api` | `e546142d` |
| `dsh/mapos-010-ach047-servico-put` | `18c02a46` |
| `dsh/mapos-011-ach047-cliente-put` | `b694a195` |
| `dsh/mapos-012-ach034-anexos` | `7276fc99` |
| `dsh/mapos-012r-ach034-provas` | `c12191f0` |
| `dsh/mapos-013-ach031-os-put` | `2dc137fe` |
| `dsh/mapos-013r-ach031-http` | `ed584b62` |
| `dsh/mapos-014-ach029-cliente` | `6905f40c` |
| `dsh/mapos-015-ach035-catalogo-put` | `38fc7b62` |
| `dsh/mapos-015r-ach035-catalogo-post` | `de837ceb` |
| `dsh/mapos-016-ach030-expiracao` | `cfb8ae99` |
| `dsh/mapos-018-catalogo-post` | `7d440747` |
| `dsh/mapos-019-ach030b` | `d62fc4e2` |
| `dsh/mapos-019r-ach030b` | `0fc7d88d` |
| `dsh/mapos-020-ach017` | `30c4ba17` |
| `dsh/mapos-020r-ach017` | `3ee78851` |
| `dsh/mapos-021-ach016a` | `0b29296b` |
| `dsh/mapos-021r-ach016a` | `8eb1b287` |
| `dsh/mapos-021r2-ach016a` | `b6f68c7f` |
| `dsh/mapos-021r3-ach016a` | `6cf461b0` |
| `dsh/mapos-021r4-ach016a` | `e3f3ca66` |
| `dsh/mapos-022-ach016b` | `fb5bc493` |
| `dsh/mapos-022r-ach016b` | `2e58c8a1` |
| `dsh/mapos-022v-ach016b` | `043f7ea5` |
| `dsh/mapos-023-ach016c` | `75bbd604` |
| `dsh/mapos-023r-ach016c` | `c4a15b0b` |
| `dsh/mapos-024-ach016d` | `191ea418` |
| `dsh/mapos-024r-ach016d` | `5944af52` |
| `dsh/mapos-024v-ach016d` | `9618a6e1` |
| `dsh/mapos-025-ach016e` | `a966b70c` |
| `dsh/mapos-025r-ach016e` | `7f210267` |
| `dsh/mapos-027-ach020` | `d7669bdc` |
| `dsh/mapos-028-ach041a` | `81a4c0ed` |
| `dsh/mapos-029-ach041b` | `06e54ca3` |
| `dsh/mapos-030-ach027` | `fbb64741` |
| `dsh/mapos-031-ach043` | `cc7204f4` |
| `dsh/mapos-032-ach011` | `3d7096ef` |
| `dsh/mapos-032r-ach011` | `72509efe` |
| `dsh/mapos-033-ach045` | `0b6b3a33` |
| `dsh/mapos-036-ach054` | `2d124544` |
| `dsh/mapos-037-ach018a` | `ddd29535` |
| `dsh/mapos-038-ach039` | `bf6ad94e` |
| `dsh/mapos-039-ach021` | `248eca98` |
| `dsh/mapos-040-ach038` | `78dfae69` |
| `dsh/mapos-041-ach037` | `acb13045` |
| `dsh/mapos-043-ach025a` | `a2482b28` |
| `dsh/mapos-044-ach025b` | `441fce48` |
| `dsh/mapos-045-ach052a` | `377624ea` |
| `dsh/mapos-046-ach052b` | `329228c1` |
| `dsh/mapos-047-ach052c` | `49ff8f41` |
| `dsh/mapos-053-ach001` | `69c9fb90` |
| `dsh/mapos-055-ach001-ui` | `8e16fe9f` |
| `dsh/mapos-057-ach022` | `9d704edc` |
| `dsh/mapos-063-ach046` | `dd014512` |
| `feat/desconto-negociacao` | `6bc69d1a` |
| `feat/financeiro-cliente` | `404e79fa` |
| `feat/os-usabilidade` | `2eab0069` |
| `feat/usabilidade-01-05` | `e219af81` |
| `feat/usabilidade-operacional` | `0abc2bd0` |
| `feature/os-selo-garantia` | `c5c6f867` |
| `fix/auditoria-estabilizacao-v5` | `14019071` |
| `fix/orcamento-resposta-simplificado` | `782a810f` |
| `hgt019/g219-selo-garantia-3d1b6846` | `c729341e` |

## 4. Branches preservadas no GitHub (37) e motivo

| Branch | Classe | Motivo | Commits à frente da v5-trifase |
|---|---|---|---|
| `benchmark-ias` | Exclusiva: experimento / benchmark | Histórico próprio (benchmark de IAs e protótipo "Bancada"); fora do produto. | 1 |
| `benchmark-mapos` | Exclusiva: experimento / benchmark | Histórico próprio (benchmark de IAs e protótipo "Bancada"); fora do produto. | 237 |
| `docs/catalogo-tecnico-equipamentos-placas` | Tarefa suspensa (catálogo técnico): documentação exclusiva | 5 commits de 24/12/2026 (planejamento, regras, protótipo e referência visual do catálogo) ainda não integrados. | 5 |
| `docs/database-reference` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 1 |
| `docs/dsh-mapos-049-luna-doc-l02` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 117 |
| `docs/dsh-mapos-050-luna-doc-l03` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 118 |
| `docs/dsh-mapos-072-paralelo` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 138 |
| `docs/dsh-mapos-081-reconciliacao` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 140 |
| `docs/dsh-mapos-100-atualizacao` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 158 |
| `docs/engenharia-map-os-v5` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 115 |
| `docs/gpt-atlas-visual-2026-12-07` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 200 |
| `docs/gpt-consolidacao-2026-12-07` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 175 |
| `docs/manual-map-os-personalizado` | Documentação com commits exclusivos | Histórico de revisão (DSH/ACH/atlas/manual/banco); não integrado indiscriminadamente. | 8 |
| `docs/tarefa-001-1-especificacao` | Já integrada (referência) | Citada no ZIP da especificação e nos links da revisão externa; commits já na v5-trifase. | 0 |
| `dsh/mapos-034-ach055` | Exclusiva: correção de segurança (2FA) **não integrada** | O desafio do 2FA não é amarrado à credencial na `v5-trifase`; a branch corrige isso. Ver seção 8. | 1 |
| `dsh/mapos-035-ach052a` | Exclusiva, **superada com evidência** por versão integrada | O arquivo final da `v5-trifase` contém a mesma lógica (integrada em `377624ea`). Mantida; sem exclusão. Ver seção 8. | 1 |
| `dsh/mapos-076-ach040` | Já integrada por equivalência de patch | Commit com patch equivalente na v5-trifase; mantida por não ser ancestral (o commit original não está no histórico). | 1 |
| `dsh/mapos-078-ach052` | Já integrada por equivalência de patch | Idem. | 1 |
| `dsh/mapos-080-ach002` | Já integrada por equivalência de patch | Idem. | 1 |
| `dsh/mapos-083-integracao-candidata` | Já integrada (recuperação) | Ponta = d80976f8, versão de produção anterior à Tarefa 001 (registrada no AI Memory). | 0 |
| `dsh/mapos-ach052-version-marker` | Exclusiva: endurecimento de migrations **não integrado** | `MY_Migration` na `v5-trifase` não valida a gravação da versão do schema; a branch valida. Ver seção 8. | 1 |
| `feat/orcamento-canais-entrega` | Já integrada (referência) | Citada 3 vezes nos docs e 183 vezes nos registros operacionais. | 0 |
| `feature/portal-cliente-publico` | Já integrada (referência) | Citada nos docs/registros (portal do cliente). | 0 |
| `fix/ach-021-xlsx-financeiro` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/ach-036-api-servico-id` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/ach-037-api-usuario-senha-minima` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/ach-038-api-usuario-delete` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/ach-046-api-os-cobrancas-ativas` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/ach-047-api-cliente-put-inexistente` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/ach-047-api-servico-put-inexistente` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/ach-050-api-os-fatura-baixada` | Exclusiva: candidata antiga de correção (relação com as versões integradas **não demonstrada**; decisão do proprietário) | Os arquivos alterados NÃO são idênticos aos da v5-trifase e há versões integradas de assunto parecido (dsh/mapos-0xx), mas assunto parecido não prova equivalência de comportamento: **não tratar como duplicada**. Prioridade de revisão: `dsh/mapos-034-ach055` (2FA), `dsh/mapos-035-ach052a` e `dsh/mapos-ach052-version-marker` (migrations). | 1 |
| `fix/hgt016-aggregate-transport` | Já integrada (referência) | Citada nos docs/registros (HGT016). | 0 |
| `fix/hgt016-ci-format` | Já integrada (recuperação) | Ponta = d2f9b2e0, SHA do snapshot app.pre-d2f9b2e0 da produção. | 0 |
| `fix/hgt016-portal-cliente` | Já integrada (referência) | Citada nos docs/registros (HGT016). | 0 |
| `interface-gpt` | Exclusiva: experimento / benchmark | Histórico próprio (benchmark de IAs e protótipo "Bancada"); fora do produto. | 244 |
| `interface-gpt-restore-test` | Exclusiva: experimento / benchmark | Histórico próprio (benchmark de IAs e protótipo "Bancada"); fora do produto. | 237 |
| `v5-trifase` | Principal / produção | Branch padrão; contém o código implantado (a4ffca6d) e a documentação posterior. | — |

### Tags históricas (não movidas)
Os nomes das tags não seguem uma regra única de "tag = deploy desta tarefa": `tarefa-001-implantada` → `95bc6df1`; `tarefa-002-implantada` → `bc1f3d33` (versão **anterior** à visualização da OS); `tarefa-002-os-visualizacao-implantada` → `ac297f12` (a Tarefa 002 propriamente); `tarefa-001-1-implantada` → `a4ffca6d`. Tags existentes são preservadas como estão; esta distinção é só documental.

## 5. Sincronização

| Item | Situação |
|---|---|
| HEAD do GitHub (`v5-trifase`) | `a04283162766ac62e557c18d30055f1871e5875f` |
| Último commit de **código** implantado | `a4ffca6d6b351528d06144edd87739d31963b4d4` |
| Diferença HEAD × implantado | somente 4 arquivos de `docs/trifase/` (documentação) |
| `v5-trifase` local | atualizada por fast-forward (estava 66 commits atrás) |
| `app/` de produção × commit implantado | 1.093 arquivos implantáveis idênticos; único arquivo fora do Git: `application/.env` (privado) |
| `codigo.txt` e `release-git.txt` | corrigidos para `a4ffca6d` (estavam em `bc1f3d33`, de 24/12/2026). **Os pacotes de backup de 25/12 23:53 e 26/12 00:00 guardam `release-git.txt` = `bc1f3d33`** (feitos antes da correção; confirmado por leitura do conteúdo). Intactos; discrepância registrada em `OPERACAO/` |
| Commits só locais (4 repositórios) | 0 |
| Alterações não commitadas | apenas `.gitignore` (linha `.worktrees/`) em 2 repositórios, de 01/12/2026, preservadas |

## 6. Ambientes locais (inventário; nada além do que é descrito foi removido)

| Recurso | Situação | Decisão |
|---|---|---|
| Produção (`mapos-v5-trabalho-*` e túnel `mapos-tunel-cloudflared-1`) | em execução | **manter** |
| Backups (`producao/mapos-v5/backup`: 56 pacotes, 15 `pre-*`, 21 GB) e snapshots `app.pre-*` (10, 1,6 GB) | válidos | **manter** (cobertura de rollback e histórico) |
| `t0021-db` e `laboratorio/tarefa-002-1-lab`, `testes/tarefa-002-1` | Tarefa 002.1 **suspensa**; cópia dos dados reais, só local | **manter** |
| `testes/tarefa-001-1`, `tarefa-001`, `tarefa-002` e seus roteiros/evidências | evidências de homologação | **manter** |
| Containers `t0011-db`, `t002s-app`, `t002s-db`, túnel e proxy da homologação 001.1 | exclusivos da Tarefa 001.1 | **removidos** (dados fictícios; roteiros preservados) |
| Worktree `mapos5-tarefa-001-1-impl` e 2 worktrees fantasmas | integradas/inexistentes | **removidas** |
| Containers parados `mapos-g218-*`, `mapos-g219-*`, `mapos-native-synthetic-lab-*` (454 MB) | laboratórios antigos de tarefas concluídas | **candidatos à remoção; aguardam aprovação** |
| 17 volumes Docker órfãos (~205 MB cada, 3,5 GB) | bancos descartáveis de laboratórios antigos, sem container | **candidatos à remoção; aguardam aprovação** |
| Imagens Docker não usadas (12,7 GB recuperáveis) | `mapos7-playwright`, `phpmyadmin`, `docker-php-fpm` etc. | **aguardam aprovação**; `mapos5-preview-php:8.5.13`, `mysql:8.4`, `nginx:alpine` e `mapos7-playwright` são usadas pelos testes |
| `desenvolvimento/mapos5-correcoes-retro-20261122` (28 branches locais) | fornece o `application/vendor` usado por todos os testes; `.gitignore` local alterado | **manter** |
| Worktrees `mapos5-tarefa-001`, `-001-1`, `-002` (detached/documentação) | referência de bases já implantadas | **manter** até decisão do proprietário |

Disco: 180 GB livres de 697 GB (73% em uso); 21 GB de backups e 3,5 GB de volumes órfãos são os maiores itens.

## 7. Pendências e divergências
1. **Versionamento:** convenção `5.2.2.N` **aprovada** (26/12/2026); implementação pronta no [PR #20](https://github.com/rcdenes777/MapOS-5-Personalizado/pull/20), **rascunho, não implantada**; `app_version` em produção continua `5.2.2`. Número inicial proposto: `5.2.2.1`. "5.0.53/5.0.54" não existe em nenhuma fonte verificada.
2. **Tela "Atualização"** é informativa ("Consultar versão oficial"): mostra a release do upstream ao lado da versão instalada; não oferece nem compara atualização, e a aplicação está bloqueada (403). No PR #20 os rótulos ficam separados.
3. **26 branches** com commits exclusivos (docs de revisão, experimentos, 11 candidatas antigas de correção e a documentação do catálogo técnico, de tarefa suspensa) foram **mantidas por decisão do proprietário**; nenhuma foi tratada como duplicada ou obsoleta. Não integrar nem implementar essas funcionalidades sem nova decisão. Ver seção 8.
4. **Débitos de CI pré-existentes:** `npm audit` (2 altas e 2 moderadas, só build), `composer audit` (1 alta, sem críticas) e 2 testes antigos fora do padrão do php-cs-fixer.
5. **Backups com marcador antigo:** resolvido sem alterar nenhum pacote: gerado `mapos-v5-2026-12-26-pos-a4ffca6d.tar.gpg`, com marcadores corretos e manifesto de identidade (seção 9).
6. **Remoções locais pendentes de aprovação:** containers parados, volumes órfãos e imagens.
7. **Ferramentas de backup e restauração** alteradas em produção (`producao/mapos-v5`) e **ainda não revisadas após as últimas correções**; ver o estado em 9.

## 8. Investigação prioritária das branches de 2FA e migrations (somente leitura; nada foi integrado nem implementado)

Comparação de cada branch com a `v5-trifase` (`a0428316`), arquivo a arquivo, e busca do comportamento equivalente no código atual.

| Branch | O que faz | Está na `v5-trifase`? | Conclusão |
|---|---|---|---|
| `dsh/mapos-034-ach055` (2FA) | Amarra o desafio do segundo fator à credencial: guarda um retrato (id, versão de sessão, hash da senha, hash do segredo TOTP) e invalida o desafio se algum mudar antes da confirmação; revalida o usuário antes de iniciar a sessão. Inclui teste. | **Não.** Em `Login.php` a sessão do desafio guarda só `email`, `expira` e `tentativas`. | **Lacuna real de segurança ainda aberta** (endurecimento do 2FA). Preservada, **não integrada**; depende de decisão do proprietário. |
| `dsh/mapos-ach052-version-marker` (migrations) | Em `MY_Migration`, `_get_version()` recusa tabela de migrações sem exatamente uma versão válida e `_update_version()` só aceita a gravação confirmada; com testes de regressão. | **Não.** `MY_Migration` na `v5-trifase` só tem o guarda em `version()`. | **Lacuna real** (endurecimento da gravação da versão do schema). Preservada, **não integrada**. |
| `dsh/mapos-035-ach052a` (migration `login_attempts`) | Verifica o índice único `login_attempts_chave` (existente, ausente ou incompatível) antes de aceitar a migration. | **Sim, em versão posterior.** A migration atual da `v5-trifase` contém a mesma lógica (`estadoIndiceChave`), integrada em `377624ea` (`dsh/mapos-045-ach052a`), com dois ajustes a mais (prefixo de tabela). | **Superada com evidência** (arquivo final comparado). Mantida por decisão do proprietário; sem exclusão. |

Efeito de **não** integrar: nenhuma mudança funcional; as duas lacunas reais permanecem como estão em produção. A gravidade não foi estimada além do que o código mostra.

## 9. Backups e restauração

- **Marcador do pacote diário de 26/12:** confirmado por **decriptação controlada** que `config/release-git.txt` guarda `bc1f3d33` (o pacote é de 00:00:11, anterior à correção das 00:09:44). O pacote **não foi alterado** (SHA-256 `efc704f8bd47f396f5659b4baf69c1a3377f0bd6f13e7cd4994a2045a7706019`). O mesmo vale para o pacote da janela de 25/12 (`e66c3fa0ef42a7acef37616e220b27f8053f3c800ee3bcda87597685d4324320`). A nota vinculada aos SHA-256 completos está em `producao/mapos-v5/OPERACAO/2026-12-26-discrepancia-release-git-nos-backups.md`.
- **Novo pacote validado, de nome exclusivo:** `backup/v5/mapos-v5-2026-12-26-pos-a4ffca6d.tar.gpg`, 579.870.436 bytes, SHA-256 `6bee9242720eb62556bc4ef489bd5046b1e5b7ee4d10620c102bd699c6fd323e`; marcadores `a4ffca6d`; `MANIFESTO-CODIGO.txt` com a impressão digital de 4.137 arquivos de `app/`; 12 arquivos conferem no `SHA256SUMS`; cópia idêntica no segundo disco. Nenhum pacote anterior foi tocado (SHA-256 dos sensíveis e listagem completa antes × depois).
- **Restauração:** `restaurar-v5.sh` só testava a **existência** de `codigo.txt` e, sem modo, **restaurava por padrão**. Agora o modo é obrigatório e explícito (`--so-verificar` ou `--restaurar`), o aceite exige o valor `1` e o pacote é verificado e a migration do pacote (`20261018130000`, a única que o script suporta) é exigida **antes** de qualquer efeito destrutivo; liga **código × marcadores × manifesto** (`conferir-identidade-codigo.py`): `release-git.txt` do pacote = `release_git` do manifesto; árvore de `app.tar` = impressão digital do manifesto; `codigo.txt` = `release-git.txt` do código em uso (ambos SHA completos); migration do banco ≤ migration do código; código em uso = código do backup (ou aceite explícito). **Pacotes históricos** (sem manifesto) são aceitos com aviso explícito, nunca bloqueados por isso. O script ganhou o modo `--so-verificar`, que não restaura nada.
- **Testes, só em ambiente isolado:** 14 testes automatizados da ferramenta em diretórios temporários (com mutação que prova que detectam as falhas); `--so-verificar` contra o pacote novo e 4 pacotes históricos extraídos em pastas temporárias; e `testar-restauracao-backup.sh` com o pacote novo em contêiner MySQL descartável **sem rede** (restaurou 27 OS, 68 anexos e 21 eventos financeiros, mais o banco 4.55.2 de controle). Nenhuma restauração em produção.
