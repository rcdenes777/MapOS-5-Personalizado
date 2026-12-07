# MIG-001 — Integridade de instalação, upgrade e storage

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC parcial; nenhum comando de migration/rollback executado. Fonte física [DOC-DB-01](banco/README.md), 63 tabelas/574 campos, migration 20261128020000; fonte de instalação [banco.sql](../../banco.sql), versão inicial registrada 20240503170400. Não presumir equivalência de fresh install e banco atualizado.

**Evidência executada (2026-11-30):** os pacotes de backup v5 e 4.55.2 foram restaurados em MySQL descartável, com checksums e storage conferidos — ver [EVID-REST](EVIDENCIA_RESTAURACAO_20261130.md). Isso prova recuperação de SQL, arquivos e configuração; a migração de caminho também foi executada (V-PROD, seção 8 da mesma página). **Não** prova upgrade de versão nem os cenários MIG-S/MIG-D, que continuam pendentes.

## 1. Proveniência e disposição

| Estrutura | Fonte observada | Decisão/limite |
|---|---|---|
| equipamentos, equipamentos_os, marcas | [migration base](../../application/database/migrations/20121031100537_create_base.php), [inventário legado](ENTIDADES_LEGADAS.md) | Preservar estrutura e investigar consumidores; não converter nomes em regras. |
| categorias, contas | migration base e FKs de lancamentos | Classificação e saldo ativos não comprovados; não importar saldo como fonte contábil sem reconciliação. |
| os_financeiro, os_recebimentos, os_revisoes_orcamento, os_tokens_publicos | snapshot físico; origem não localizada na base/banco.sql e recortes lidos | Não declarar inativas nem ausentes de instalação sem examinar todo checkout e executar ensaio. |
| trifase_financeiro_obrigacoes/eventos/projecoes | [20261031120000](../../application/database/migrations/20261031120000_trifase_financeiro_lab.php), [20261031140000](../../application/database/migrations/20261031140000_trifase_integridade.php) | Criação aditiva, não converte legado; integridade por FK em mysqli; não somar duas famílias. |
| trifase_equipamentos/modelos/os_equipamentos | [20261102010000](../../application/database/migrations/20261102010000_trifase_equipamentos.php) | Unidade, catálogo e retrato; não demonstra conversão de equipamentos antigos. |
| trifase_orcamento_versoes/eventos/estado | [20261102020000](../../application/database/migrations/20261102020000_trifase_orcamentos.php) | Criação de família versionada; não converte revisões legadas. |
| trifase_estoque_eventos.os_id/os_item_id | [20261113010000](../../application/database/migrations/20261113010000_trifase_estoque_linha_os.php) | Colunas nullable e índice composto; sem preenchimento histórico nessa migration. Ausência de vínculo não equivale a ausência de baixa. |

## 2. Contrato de execução e reversão

- [MY_Migration](../../application/libraries/MY_Migration.php) recusa versão corrente não pertencente ao conjunto disponível (exceto zero); [Tools::migrate](../../application/controllers/Tools.php) relata exceção/false. A guarda não compara estrutura com snapshot.
- Helpers criar das migrations financeiras, equipamentos e orçamentos retornam se tabela já existe. Guardas de índice/FK consultam nomes; nome presente não prova definição equivalente. Última migration [ator](../../application/database/migrations/20261128020000_trifase_orcamento_ator.php) retorna se tabela de eventos não existe. Não assumir que esse estado ocorre em sequência normal; testar drift explícito antes de aceite.
- Migrations de integridade, financeiro, equipamentos e orçamentos recusam down destrutivo; [negociação](../../application/database/migrations/20261128010000_trifase_orcamento_negociacao.php) e ator preservam colunas quando há histórico. Downgrade de versão não deve ser tratado como restauração de estado anterior: inspecionar versão, colunas, restrições e conteúdo efetivos. Não remover auditoria para obter paridade artificial.
- [Persistência de token](../../application/database/migrations/20261031010000_persist_trifase_publico_token.php) amplia validade de 30 para 120 somente para registros ainda válidos, hash não nulo e token cifrado nulo; marcador é atualizado junto da validade. Não usar como justificativa para renovar tokens reais. Down remove colunas e não reduz prazo; verificar compatibilidade antes de qualquer reversão.

## 3. ACH-051 — storage como parte do estado migrado

[Migration](../../application/database/migrations/20261014030000_move_uploads_to_storage.php) possui caminhos positivos de retomada e proteção contra sobrescrita. Porém moverAnexo ignora resultado da miniatura, UPDATE de path/url não é verificado, down continua em falha, e destino isolado é aceito sem manifesto prévio de bytes. Uma transação SQL não desfaz rename/copy/unlink. A política de órfãos antigos (log e manter registro) é explícita e não deve ser confundida com novo arquivo perdido na operação.

| ID | Fixture e falha isolada | Oráculo proposto |
|---|---|---|
| MIG-S01 | Principal válido, miniatura original presente, destino da miniatura com bytes distintos | Não associar miniatura errada; falha/compensação ou estado parcial explícito e reparável; retry corrige sem destruir arquivo não relacionado. |
| MIG-S02 | Movimento principal concluído; UPDATE false/exceção após mover, por anexo e documento | Registrar condição; validar versão do runner, PK/path/url e hash nos dois locais; preservar bytes; retry não depender de origem já removida sem prova de destino. |
| MIG-S03 | Origem ausente e destino existente, hash esperado igual versus diferente | Distinguir recuperação demonstrada e identidade não comprovada; não sobrescrever nem vincular conteúdo diferente. |
| MIG-S04 | Down com destino do principal conflitante, mkdir falhando ou UPDATE falhando, cada qual isolado | Relato de rollback incompleto, nenhuma conclusão falsa; preservar versão/estado coerente ou bloquear uso de código antigo até reconciliação. |
| MIG-S05 | Origem/destino em volumes distintos; interrupção após copy e antes de unlink ou persistência | Comparar SHA-256 e tamanho antes/depois, repetir com prova, confirmar somente remoção de cópia legítima; controle com rollback completo. |

Suite [MigracaoUploadsTest](../../tests/Unit/MigracaoUploadsTest.php): testes positivos, arquivo órfão, storage não gravável, conflito principal, cópia idêntica, reexecução e down normal. Reusar; complementar em MySQL/runner e diretórios descartáveis. Nenhum teste executado nesta etapa.

## 4. Gate de transferência para MapOS 7

1. Instalação limpa a partir do banco.sql + latest, upgrade de versão representativa e restauração do snapshot estrutural, em ambientes separados; comparar nomes, tipos, índices, unicidade, FKs, charset, defaults, ausência de colunas/tabelas e versão. Classificar diferença esperada, legado sem origem ou drift; não corrigir automaticamente.
2. Inventário sintético por chave de origem com correspondência destino, contagens, hashes de arquivos, totais em centavos e saldos; orçamento/histórico somente com identidade e ordem demonstradas. Não mapear pagamentos antigos automaticamente para eventos especializados.
3. Migração dos dados reais exige autorização específica, backup recuperável, ensaio em cópia sanitizada, plano de corte/reconciliação e critérios de parada. Tokens/credenciais não devem ser transportados como dados comuns. Sem leitura de produção, sem descarte de legado por falta de referência textual.
4. A investigação inicial foi parcial; recorte 2 abaixo completa a busca nominal das 70 migrations. Não equivale a revisão integral de toda a lógica. Os 71 campos semânticos pendentes e 60 campos legados continuam pendentes. LEG-T01 (consumidores no checkout) e LEG-T02 (execução) permanecem abertos.

## 5. Recorte 2 — rastreio de origem concluído no conjunto atual de migrations

Método reproduzível: árvore Git recursiva do baseline (não truncada); 70 arquivos PHP com timestamp em application/database/migrations, lidos em sete lotes de dez sem erros. Busca case-insensitive por palavras inteiras os_financeiro, os_recebimentos, os_revisoes_orcamento, os_tokens_publicos, idx_lancamento_os, equipamentos_os, equipamentos, marcas, categorias, contas. Inventariar create_table/CREATE TABLE e wrappers criar; conferir nomes dinâmicos por declaração (login_attempts e os_historico), separar comentário/mensagem de referência SQL. Comparação por conjunto de nomes, não apenas quantidade. SQL inicial: regex CREATE\\s+TABLE\\s+IF\\s+NOT\\s+EXISTS com nome entre crases, aceita espaços repetidos. Fonte atual: headings de tabelas dos cinco volumes físicos. Nenhum SQL executado.

| Etapa | Resultado |
|---|---|
| banco.sql, versão 20240503170400 | 28 nomes distintos, incluindo migrations e emitente |
| Migrations posteriores à versão inicial | 31 novas tabelas nominalmente identificadas; nenhum DROP de tabela no caminho up localizado no recorte de criação/exclusão |
| União estática esperada | 59 nomes |
| Snapshot físico | 63 nomes |
| Apenas no snapshot | os_financeiro, os_recebimentos, os_revisoes_orcamento, os_tokens_publicos |
| Apenas no conjunto estático | nenhum |

Conjunto das 31 adições: login_attempts, os_historico, api_refresh_tokens, api_rate_limit, usuarios_codigos_recuperacao, trifase_publico_links, trifase_publico_anexos, trifase_financeiro_obrigacoes, trifase_financeiro_eventos, trifase_financeiro_projecoes, trifase_entregas_eventos, trifase_entregas_estado, trifase_equipamento_modelos, trifase_equipamentos, trifase_os_equipamentos, trifase_orcamento_versoes, trifase_orcamento_eventos, trifase_orcamento_estado, trifase_atendimentos, trifase_garantia_retornos, trifase_garantia_eventos, trifase_cadastros_eventos, trifase_estoque_eventos, trifase_os_custos, trifase_servico_custos, trifase_garantia_operacoes, trifase_garantia_trocas, trifase_garantia_reembolsos, trifase_equipamento_correcoes, trifase_cancelamentos, trifase_cliente_publico_links. Ver catálogo [70 migrations](banco/MIGRATIONS.md).

Os quatro nomes excedentes e idx_lancamento_os não ocorreram nominalmente em banco.sql ou nas 70 migrations. lancamentos.os_id também não aparece na definição de lancamentos no SQL inicial L141–191; não se fez busca integral de DDL dinâmico por coluna. Cinco tabelas nativas constam da migration base, contas.saldo também é alvo da migration 20261009020000. Mensagens em migration de equipamento Trifase não são uso da tabela legada. Origem histórica não resolvida: não deduzir quando/quem criou excedentes, presença de linhas, nem inatividade. A proteção de exclusão de cliente consulta três das quatro tabelas, quando existentes. Exigir LEG-T02 em ambiente descartável e histórico Git autorizado, sem forçar inclusão de legado vazio na instalação nova só para igualar contagem.

## 6. ACH-052 — versão não prova sucesso de DDL

Três migrations de segurança não conferem CREATE UNIQUE INDEX; migration de escala monetária não confere ALTER. Cadeia e limites no [registro ACH-052](ACHADOS_REVISAO.md). Snapshot contém os três índices; não é incidente observado em produção. [Migration decimal](../../application/database/migrations/20261009020000_fix_decimal_scale_of_prices.php) comenta alargamento, porém DECIMAL(10,0) admite dez dígitos inteiros e DECIMAL(10,2) oito; validar limite, modo SQL, warnings e dados antes/depois, não presumir que todo valor antigo cabe. A base corrente já declara escala 10,2 para contas.saldo; não tratar comentário histórico como prova do schema instalado antes da correção.

MIG-D01: falha isolada DDL retornando false no runner de produção simulado, sem acesso a produção, verificar versão e metadado. MIG-D02: índice homônimo incorreto, correto existente e ausente; provar definição, não apenas nome. MIG-D03: precisão monetária, nulos, limites e migração de valores sintéticos; confirmar que nenhuma alteração silenciosa é aceita. Reusar MIG-G01/QA-022; complementar ACH-052, sem aumentar artificialmente número de famílias.

## 7. Contraprova adversarial — replay focal não equivale a downgrade global

[ADV-051-D1](REVISAO_ADVERSARIAL_P0.md) confronta os guias de migração/storage com CI Migration::version e down posteriores. O alvo antigo do guia não é comando focal no baseline latest; pode reverter etapas intermediárias e parar antes de chegar ao storage. Não remover guardas de preservação de histórico nem ajustar version para forçar replay. Ensaio controlado em cópia descartável e procedimento de reconciliação/restauração autorizados são pré-condições. ACH-052 também exige verificar definição/colunas não conferidas e distinguir erro benigno de drift real.

### SEM-REV S06A — diferença de bases
Reconciliado DAT-BASE: 28 CREATE no banco.sql, todos agora extraídos por texto exato, inclusive emitente. Mantida união nominal 28 + 31 = 59, quatro excedentes físicos. Isso não resolve origem de tabelas, consumidores, dados, definições efetivas, triggers ou sucesso do runner. ACH-051/052/054 permanecem estáticos e condicionais; nenhuma migration ou rollback executado.

## Complemento de evidência — ACH-051/052 (07/12/2026)

Fonte: encerramento 075 `886c7fecfb9baa04e7e2206ff0a0797919971f41`, aceite 078 `6b57e3cb32bb0019eff567c59b5602312446b5aa` e [reconciliação](RECONCILIACAO_100.md). DSH-075 (ACH-051) permanece PARTIAL: S01/S03/S04 3 testes/18 asserções; S02 MySQL/FS 8/8 focal, sem GREEN formal. S05 demonstrou fonte principal já removida quando falha unlink da miniatura, retry bloqueado com cópias íntegras, referência compartilhada e distinção entre leitura do writer e commit visto por conexão independente. Controle posterior bloqueia compartilhamento conhecido pelo DB; não prova exclusividade externa. Candidato experimental NÃO aprovado/publicado/integrado. Não aplicar patch histórico, não prometer rollback atômico DB+FS. Uma estratégia de copiar/atualizar sem apagar automaticamente permanece hipótese que exige decisão explícita sobre exposição residual, sucesso/versão e limpeza.

DSH-078 ACH-052-D: aceite focal condicionado da migration de escala decimal, RED20/GREEN20 e revisão adicional RED4/GREEN6 reportados. DDL MySQL implicitamente comitada; janela sem escritores/DDL concorrentes é condição, não garantia imposta pelo código. Falha após ALTER exige inspeção e recuperação, não retry cego. A/B/C previamente qualificados não reabertos. MariaDB, outros motores/versões, volume, perda de conexão e reparo retroativo ND. Git confirma o arquivo aceito em `807a69e4` idêntico no candidato `d80976f8db089db48e2077cec78b3b364a0a4aab` (blob a9873ed4ec9605cab466cce7252b0b875e2bed27). Integração de bytes não é homologação de upgrade. Antes de futura atualização, distinguir fresh install, upgrade de versão, instalações já migradas e restore; conferir schema/índices/escala e arquivos, recuperar somente com autorização, sem downgrade cego. Não fechar ACH-051/052 integralmente nem ampliar 099.
