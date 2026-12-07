# QA-TRACE-OPS — Instalação, atualização, backup e recuperação

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b; V-SRC, sem execução. Complementa [administração](ADMINISTRACAO_OPERACOES.md), [migrations](banco/MIGRATIONS.md), [segurança](TESTES_SEGURANCA_PORTAL.md) e [plano de testes](TESTES_MELHORIAS.md). Snapshot físico observado: 63 tabelas, 574 campos; 70 migrations disponíveis, última 20261128020000. Snapshot de produção não comprova instalação limpa. Não usar dados/credenciais reais. Nenhuma implantação autorizada.

## 1. Caminhos reais e limites

| Operação | Fonte e contrato | Evidência necessária |
|---|---|---|
| Instalação web | [do_install L5–59](../../install/do_install.php#L5-L59): bloqueio instalado, POST, validação, dependências, storage, SQL disponível, flock; [L61–119](../../install/do_install.php#L61-L119): conexão, rechecagem, multi_query, env/chmod, migrations, aviso, lock definitivo, resposta success=true mesmo com migração falha/indisponível. | Separar criação base de sistema pronto; conferir schema, login, instalação fechada e armazenamento. DDL pode persistir após erro; não prometer rollback automático. |
| Base de instalação | [banco.sql L634–664](../../banco.sql#L634-L664) registra versão 20240503170400 e defaults/administrador, usa INSERT IGNORE; restaura SQL mode/FK/unique ao final. | Executar somente DB descartável vazio; verificar versão final, seeds únicos, hash, grupos ativos; não usar instalador como ferramenta de restore/upgrade. |
| Migrations | [config L14–84](../../application/config/migration.php#L14-L84): timestamp, tabela migrations, auto_latest=false; [Tools L21–35 e L64–83](../../application/controllers/Tools.php#L64-L83) CLI latest/version; [Mapos L755–788](../../application/controllers/Mapos.php#L755-L788) cSistema/POST e latest. | Conferir versão, DDL/constraints, exit code e resultado funcional. Testar falha no meio de DDL e retomada, concorrência de dois updates; não assumir down seguro. |
| Gate de schema | [manutencao_helper L22–47](../../application/helpers/manutencao_helper.php#L22-L47) compara nomes timestamp com version, não estrutura; [MY_Controller L21–32 e L99–110](../../application/core/MY_Controller.php#L99-L110) bloqueia painel com pendência exceto atualizarBanco; não é gate global de todos controllers. | Versão atual com tabela ausente, versão futura, múltiplas linhas de controle, pasta sem migrations; política de readiness por canal. ACH-039. |
| Backup SQL | [Mapos L450–478](../../application/controllers/Mapos.php#L450-L478): cBackup+vCustoInterno, ZIP, cinco tabelas ignore, FK checks off no SQL emitido, download. [Framework pinado](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/database/drivers/mysqli/mysqli_utility.php#L81-L209) pula tabela antes de DDL, leitura por tabela, sem snapshot transacional explícito. | ACH-039/040: restauro vazio e consistência entre tabelas; não confundir ZIP com backup completo; preservar anexos, chaves e política de invalidação. |
| Atualizador | [Mapos L791–829](../../application/controllers/Mapos.php#L791-L829): consulta oficial informativa; aplicação bloqueada 403 no Personalizado. | Provar bloqueio real; testes da biblioteca updater não autorizam nem homologam deploy do fork. |
| Docker/cron | [compose L3–68](../../docker/docker-compose.yml#L3-L68): nomes fixos, loopback, bind mounts, versões por env e tags móveis, depends_on simples; composer ignora requisitos e scripts. [Dockerfile L61–80](../../docker/etc/php/Dockerfile#L61-L80): cron/supervisor; [cron-jobs](../../docker/etc/php/cron-jobs) process a cada 2 min, retry 5 min; [Email L15–30](../../application/controllers/Email.php#L15-L30) CLI only. | Não inferir runtime do host. Runner com nomes/portas/volumes únicos, imagens pinadas, plataforma verificada, transporte fake; provar processo e efeito real, não só container up. |

## 2. Rastreabilidade focal

T1 estrutural, T2 lógica, T3 SQLite/controller simulado, T4 MySQL real, T5 HTTP/browser, T6 aceite operacional. A classificação é da evidência lida, não execução nova.

| Requisito | Assert observado | Limite / complemento |
|---|---|---|
| INST-01 (proposto) | [InstaladorTest L51–68](../../tests/Unit/InstaladorTest.php#L51-L68): env ou lock sinaliza instalado, formulário completo válido | T2: POST real após instalação retorna 403 antes de tocar DB; sem secrets na resposta. |
| INST-02 | [L96–121](../../tests/Unit/InstaladorTest.php#L96-L121): escape env, não resubstitui marcador, SQL contém hash e não senha bruta | T2: ler env com Dotenv real, conectar e autenticar admin, testar caracteres especiais sem expor credenciais. |
| INST-03 | [L124–169](../../tests/Unit/InstaladorTest.php#L124-L169): ordem textual da trava e bloqueio, views protegidas, configuração Apache/Nginx | T1: HTTP real direto e via proxy, instalação concorrente, negação de arquivos internos. |
| INST-04 | [InstalacaoCompletaTest L71–95](../../tests/Unit/InstalacaoCompletaTest.php#L71-L95): flock em subprocesso bloqueia concorrente e libera após saída | T2 real filesystem: não executa do_install; testar duas requisições completas, falha antes/depois de env e DDL, não inferir exclusão mútua de todos os estados. |
| INST-05 | [L100–176](../../tests/Unit/InstalacaoCompletaTest.php#L100-L176): storage fora da raiz, relativo, recusas pasta pública/inacessível/caracteres, valor env | T2: permissões efetivas FPM/CLI, upload/miniatura/download real e symlink/mount. |
| INST-06 | [L181–218](../../tests/Unit/InstalacaoCompletaTest.php#L181-L218): vendor presente/ausente, extensões, erro sem caminho interno | T2: plataforma PHP real com composer install --no-dev, smoke bootstrap, não simular vendor com arquivo vazio como prova final. |
| INST-07 | [L223–249](../../tests/Unit/InstalacaoCompletaTest.php#L223-L249): Tools sem Faker dev inicia | T2/subprocesso: executar migrations no runtime de release e comparar schema. |
| INST-08 / ADM-005 | [L254–280](../../tests/Unit/InstalacaoCompletaTest.php#L254-L280): fake index.php imprime sucesso ou exit 8, PHP ausente não conta como sucesso | T2: wrapper testado, não a migration nem instalador completo. QA-020. |
| ADM-006 | [L296–348](../../tests/Unit/InstalacaoCompletaTest.php#L296-L348): versões pendentes, banco sem controle, versão 4.x extraída de SQL, avisos cookie | T3: comparar schema de instalação/upgrade; versão atual não garante tabelas corretas. |
| ADM-006 | [BancoDesatualizadoTest L164–228](../../tests/Unit/BancoDesatualizadoTest.php#L164-L228): método não executado, 503, HTML cSistema/CSRF e erro escapado, AJAX JSON | T3 simulado: controle positivo e negativa em HTTP; API/portal/CLI têm fronteiras distintas. |
| ADM-005/006 | [L231–277](../../tests/Unit/BancoDesatualizadoTest.php#L231-L277): update passa, tabela ausente bloqueia, sem pendência executa, ordenação textual do gate | T3/T1: versão correta com drift, atualização concorrente, sem autenticação, sem CSRF, sem cSistema, rollback/retomada. |
| MIG-01 (proposto) | [TrifasePrazoMigrationTest L7–43](../../tests/Unit/TrifasePrazoMigrationTest.php#L7-L43): up duas vezes, validade+90 dias uma vez, hash preservado, anexo permanece, expirado continua expirado | T3 SQLite com dbforge fake; ótimo oráculo de preservação, complementar MySQL e falha parcial. |
| ADM-001 | [BackupTest L9–25](../../tests/Unit/BackupTest.php#L9-L25): nome ZIP válido, texto force_download e cBackup, ausência write_file | T2/T1: não testa ZIP, permissão vCustoInterno cumulativa ou restore. |
| ADM-002/004 | [RevisaoDeSegurancaTest L54–61](../../tests/Unit/RevisaoDeSegurancaTest.php#L54-L61): nomes de tabelas ignoradas no código | T1: verificar SQL real e ausência de segredo em todos artefatos, inclusive fila email ACH-013; recriar estruturas excluídas. |
| ADM-007 | [AtualizadorTest L169–232](../../tests/Unit/AtualizadorTest.php#L169-L232): endereço/hash/digest inválidos rejeitados, ZIP descartado; hash válido passa | T2 fake de release: manter testes da biblioteca; não executar update oficial no fork. |
| ADM-007 | [L248–308](../../tests/Unit/AtualizadorTest.php#L248-L308): caminho fora da pasta, symlink, zip inválido, arquivos protegidos | T2/FS: arquivo malicioso sintético, preservar caminho fora do sandbox; não implica segurança de pipeline personalizado. |
| ADM-007 | [L312–350](../../tests/Unit/AtualizadorTest.php#L312-L350): aplica arquivos em árvore temporária, preserva env/install/uploads, backup código, falha restaura arquivos | T2/FS: não restaura schema, storage nem serviço; não equivale a rollback de deploy. |
| ADM-007 | [L406–456](../../tests/Unit/AtualizadorTest.php#L406-L456): rota de atualização bloqueada e checks textuais de interface | T3/T1: HTTP com admin autorizado/negado, nenhum download/escrita; controle consulta informativa. |

## 3. Novas lacunas de qualidade QA-020–024

| ID | Evidência | Melhoria |
|---|---|---|
| QA-020 | InstalacaoCompletaTest L254–280 simula index.php; [instaladorMigrar L243–267](../../install/instalador.php#L243-L267) usa exit code, sem aferir versão/schema. | Preservar unit; adicionar instalação HTTP real com MySQL, comparar versão + metadados; controle sucesso com aviso de migração não equivale a pronto. |
| QA-021 | BackupTest e RevisaoDeSegurancaTest L54–61 não geram/restauram ZIP real. | Teste de artefato, descompactar em sandbox, parsear DDL e sentinelas, restaurar DB vazio e completar schema de temporários; provar autenticação, arquivos, financeiro. ACH-039/040. |
| QA-022 | BancoDesatualizadoTest trabalha com gate de pendência; helper só compara versão. | Testar versão correta com drift estrutural, versão superior e tabela migrations vazia/duplicada, constraints ausentes; recusar operação no canal aplicável, relatório diagnóstico sem mutação. |
| QA-023 | AtualizadorTest protege biblioteca e arquivos em fixture, não deploy do fork; rota oficial bloqueada. | Testar pacote personalizado pinado, bootstrap/health, schema e storage, rollback como restauração coordenada; nenhuma atualização oficial autorizada. |
| QA-024 | Compose usa nomes fixos e tags móveis; cron/supervisor declarados, sem recibo de execução nesta amostra. | Preflight descartável, validar lockfiles/plataforma e imagens, healthchecks; cron nativo com transporte fake e sentinela de efeito, não usar chamada CLI manual como prova do agendamento. |

Não afirmar inexistência de teste equivalente fora dos arquivos examinados. QA-020–024 são limites e propostas de qualidade; não bugs confirmados por execução.

## 4. Procedimento proposto de ensaio de recuperação (OPS-G01 / MIG-G01)

**Pré-condições obrigatórias:** clone pinado, ambiente isolado com rede/portas/DB/volumes de propriedade do ensaio, dados e segredos sintéticos, egress externo desativado ou fake, nenhuma credencial de produção. Registrar engine/versão, flags, lockfiles, schema e horário. Nunca restaurar sobre a instalação atual. Backup da operação real exige autorização própria.

| Ensaio | Procedimento e oráculo |
|---|---|
| OPS-J01 — instalação limpa | MySQL vazio + aplicação sem .env, composer conforme lock; instalar pela interface; confirmar versão final e comparar tabelas/colunas/PK/UNIQUE/FK/índices (normalizar diferenças justificadas de collation/auto_increment), migrations sem pendência, administrador ativo, login, criar OS, anexo privado. Provar segunda instalação negada sem alterar DB. |
| OPS-J02 — upgrade | Base 4.x representativa e fixture com valores/links/OS; aplicar migrations por CLI ou POST autorizado, preservar IDs, valores e históricos; repetir latest, sem alteração indevida. Falha em DDL real, registrar última etapa, schema parcial e retomada; testar duas chamadas simultâneas. Não executar down destrutivo para provar recuperação. |
| OPS-J03 — backup e restore | Criar jornada sintética com OS, orçamento, peças, pagamento, anexo; pausar mutações ou usar snapshot coerente conforme solução aprovada; exportar SQL, storage e configuração/chaves necessárias separadamente, com manifesto/hashes/retention. Verificar segredo temporário, excluir dados de sessão mas preservar/recriar estrutura. Restaurar em novo ambiente, validar schema completo e referências, login/novo token, mídia por hash, saldos/histórico e isolamento. Não reativar tokens anteriores sem política explícita. |
| OPS-J04 — falha durante exportação/recuperação | Gravação concorrente em tabelas relacionadas, erro de disco, ZIP truncado, arquivo ausente e chave incompatível, cada condição isolada. Comparar invariantes e detectar erro antes de disponibilizar restauração; não dizer que sistema está pronto após apenas importar SQL. RPO/RTO medidos, metas não aprovadas. |
| OPS-J05 — cron e serviço | Runner descartável com cron nativo e fake email, fixture pending/sending antigo, observar transição e efeito por janela de agendamento, impedir duplicidade e preservar auditoria; parar/reiniciar serviço, conferir recuperação e ausência de envio externo; repetir falha de rede fake. ACH-015. |

Evidência de aceite: manifesto com hashes do backup e artefatos sanitizados, diff estrutural, snapshots de registros sintéticos e relações, resultado por etapa, falhas e exclusões, duração medida, restauração e testes de jornada. Separar RPO (quanto dado pode perder) e RTO (tempo de recuperar); metas dependem de decisão do proprietário. Estes cinco ensaios refinam as famílias existentes. Próximo recorte: relatórios/exportações, interface, desempenho e cobertura semântica restante.

## Complemento QA-031 — teste de proteção de servidor parcial

[InstaladorTest L148–161](../../tests/Unit/InstaladorTest.php#L148-L161) confere strings de install nos dois configs Nginx, mas não compara proteções gerais nem realiza HTTP. ACH-045 identifica template usado pelo Compose com regras faltantes. Preservar sentinela estrutural, acrescentar config gerada/carregada e testes HTTP de arquivos inofensivos privados e assets públicos, sem usar segredos reais. [RNF-01](REQUISITOS_NAO_FUNCIONAIS.md).

### Complemento — transferência de storage

ACH-051: [MigracaoUploadsTest](../../tests/Unit/MigracaoUploadsTest.php) é teste comportamental SQLite/filesystem, inclui conflito do principal e retry, mas não cobre falha isolada da miniatura, retorno de UPDATE, rollback parcial, nem runner/versionamento real. Reutilizar casos positivos e complementar MIG-S01–05 em [MIG-001](MIGRACAO_INTEGRIDADE.md). Sem nova execução; não contar como nova lacuna QA independente, pois é cobertura específica do ACH-051.

### Complemento — DDL e confirmação de versão

ACH-052 amplia MIG-G01 e QA-022: falha isolada de DDL com retorno false em runner real, índice homônimo divergente, índice correto existente e ausente, precisão/escala monetária e warnings; oráculos MIG-D01–03 em [MIG-001](MIGRACAO_INTEGRIDADE.md). O snapshot contém os três índices de segurança, portanto não inferir falha produtiva. Não contar nova lacuna QA independente.

### Revisão adversarial REC-01

[REV-P0 ADV-039/040/051/052](REVISAO_ADVERSARIAL_P0.md) reforça OPS-G01/MIG-G01 e regressões: restore em três destinos incluindo temporários pré-existentes; concorrência com barreira e manifesto de DDL, falha de SHOW CREATE; unlink/caminho e downgrade adjacente versus latest; DDL falso/exceção e definição física. BackupTest não comprova ZIP/restauro, MigracaoUploadsTest não exercita runner. Não executar orientação de replay por downgrade do guia antigo a partir da versão latest: pode alterar migrations posteriores antes de bloquear. Sem nova execução ou nova lacuna QA independente.

### Revisão adversarial REC-04

[REV-P0 §7](REVISAO_ADVERSARIAL_P0.md) distingue agendamento/CLI de reserva exclusiva da fila, resultado remoto ambíguo e retry; compara ordens inversas de efeitos no CRUD de documento/anexo. Fake, barreiras, manifesto/hash e compensação antes de qualquer limpeza. Sem execução.

### SEM-REV S05 — oráculos operacionais
QA-020–024/031 e ACH-039/040/051/052/054 mantidos: instalador pode retornar sucesso com falha de migration; backup precisa de ZIP real e restauração em ambiente descartável, sentinelas sintéticas, verificação de integridade e separação storage/env. Não usar downgrade latest como estratégia. ACH-015 inclui worker fake que já carregou a fila, exclusão concorrente, erro de delete, data/status e tentativa de envio; cron configurado não é recibo de execução.

## Evidência reutilizável e recorte de uso próprio — 07/12/2026

O plano histórico de testes acima permanece como inventário; não implica execução obrigatória de todas as famílias antes do recorte ordinário. Referências: [EVID-REST](EVIDENCIA_RESTAURACAO_20261130.md), [ADM](ADMINISTRACAO_OPERACOES.md), [ARQ](ARQUIVOS_ARMAZENAMENTO.md), [ACHADOS](ACHADOS_REVISAO.md). Os resultados abaixo são provenientes dos recibos consolidados, não reexecução pelo autor documental.

| Prova | Estado/limite |
|---|---|
| Pacote externo do serviço em 30/11 | V-LAB reportado: checksums, importação, árvore de arquivos e stack isolada com login/público HTTP 200; não confundir com validação individual de acesso a cada anexo nem com candidato atual. |
| ZIP nativo, DSH-093 | V-LAB focal condicionado: UI, import MySQL vazio no modo de sessão do produto, 11 tabelas/PK/hashes, cinco transitórias vazias. Strict padrão falhou por data zero. Não repetir a falha conhecida sem mudança pertinente. |
| DSH-099 | Preparação offline; prova de recuperação do arquivo físico e sessão nova ainda ND. Sem start ou aceite operacional nesta atualização. |

Recorte de uso próprio autorizado em 07/12: recuperação ordinária, com gravações suspensas, fonte preservada, ZIP SQL e cópia separada de storage, destino compatível vazio e independente. Conferir identidade, schema necessário, relações, dados/valores, arquivos e miniaturas presentes, acesso autorizado pela UI e bytes/hash. Preservar os negativos focais já definidos, inclusive controle de arquivo ausente; não inferir restauração de arquivo pela presença de metadado. Se houver incerteza de isolamento/encerramento ou risco à origem, preservar evidências e bloquear efeitos, sem improvisar cleanup. Não ampliar infraestrutura ou matriz de falhas apenas para concluir essa missão. ACH-040 concorrência de gravação, recuperação em outro host e cenários amplos continuam explicitamente residuais; não são encerrados por restauração em janela sem escritores. Conclusão da 099 não equivale à liberação geral do produto.
