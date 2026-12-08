# MIG-001 — Integridade de instalação, upgrade e storage

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC parcial; nenhum comando de migration/rollback executado. Fonte física [DOC-DB-01](banco/README.md), 63 tabelas/574 campos, migration 20261128020000; fonte de instalação [banco.sql](../../banco.sql), versão inicial registrada 20240503170400. Não presumir equivalência de fresh install e banco atualizado.

**Evidência executada (2026-11-30):** os pacotes de backup v5 e 4.55.2 foram restaurados em MySQL descartável, com checksums e storage conferidos — ver [EVID-REST](EVIDENCIA_RESTAURACAO_20261130.md). Isso prova recuperação de SQL, arquivos e configuração; a migração de caminho também foi executada (V-PROD, seção 8 da mesma página). **Não** prova upgrade de versão nem os cenários MIG-S/MIG-D, que continuam pendentes.

## Evidência de recuperação sintética — DSH-099 (2026-12-08)

O [ACK A165](https://github.com/rcdenes777/DSH-supervisor-bridge-lab/commit/a52a85b2f78afb74a192cf18629dfec07561c644) aceitou o recorte focal do [recibo 738840c](https://github.com/rcdenes777/DSH-supervisor-bridge-lab/commit/738840cb9b8236c647a77859f9ffa4b2817a4cfa): no candidato `d80976f8`, MySQL 8.4.11 e migração `20261204010000`, a captura cooperativa sem escritores reuniu dados de 54 tabelas persistentes, DDL de cinco transitórias sem linhas e oito arquivos de mídia/proteção. O destino independente recebeu o backup sem seed ou migração, e a execução verificou schema, relações, dados, sessão nova, OS, PNG e miniatura. As 59 tabelas observadas nesse ensaio não substituem o baseline físico histórico acima. A revisão independente permaneceu **PARTIAL/C**; não reproduziu a jornada no destino.

```mermaid
flowchart LR
    O[Origem sintética funcional] --> Q[Captura sem escritores]
    Q --> D[Dump CLI e manifesto]
    Q --> M[Árvore de mídia e hashes]
    D --> R[Destino vazio independente]
    M --> R
    R --> V[Comparação de schema e dados]
    V --> U[Sessão nova e download verificado]
```

O método efetivo foi dump CLI + cópia da mídia, não ZIP nativo. O ensaio não qualifica backup com escritores ativos, restauração de sessões antigas, recuperação completa de configurações/chaves, upgrade de versão nem produção. As derivações SQL descritas no recibo são específicas do ensaio, não regras gerais.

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

No baseline histórico, três migrations de segurança não conferiam `CREATE UNIQUE INDEX` e a migração de escala monetária não conferia `ALTER`. No candidato composto `d80976f8`, os quatro arquivos coincidem com os blobs dos aceites focais A/B/C e decimal, conforme [triagem A168](https://github.com/rcdenes777/DSH-supervisor-bridge-lab/commit/76d73dbf5052dc92d2745f5994c473d8dd1d21e2). Isso não encerra ACH-052 nem certifica schema instalado. Cadeia e limites no [registro ACH-052](ACHADOS_REVISAO.md). Snapshot contém os três índices; não é incidente observado em produção. [Migration decimal](../../application/database/migrations/20261009020000_fix_decimal_scale_of_prices.php) comenta alargamento, porém DECIMAL(10,0) admite dez dígitos inteiros e DECIMAL(10,2) oito; validar limite, modo SQL, warnings e dados antes/depois, não presumir que todo valor antigo cabe. A base corrente já declara escala 10,2 para contas.saldo; não tratar comentário histórico como prova do schema instalado antes da correção.

MIG-D01: falha isolada DDL retornando false no runner de produção simulado, sem acesso a produção, verificar versão e metadado. MIG-D02: índice homônimo incorreto, correto existente e ausente; provar definição, não apenas nome. MIG-D03: precisão monetária, nulos, limites e migração de valores sintéticos; confirmar que nenhuma alteração silenciosa é aceita. Reusar MIG-G01/QA-022; complementar ACH-052, sem aumentar artificialmente número de famílias.

**Controles de 08/12/2026, sem migração de produto.** O runner CodeIgniter pinado chamou a gravação simulada da versão quando a migração fictícia retornou `false`, mas não quando lançou exceção (log SHA-256 `9513d6307fab31653a3435eb4d035072cb2b017ddc7a25d0b15a2f4f5115579a`). Em controle separado, no MySQL sintético, uma conexão independente observou a primeira DDL persistida, a segunda recusada com erro de coluna duplicada e o marcador sintético ainda na versão predecessora (log `3475dfaefd5b8c6befe5ee95b77d7681fa29ed80d3badec0182ba2b429505fbe`). Os controles juntos justificam inspecionar schema e versão após falha; não simulam recuperação automática, não fecham MIG-D01 no produto e não autorizam replay.

**ACH-051, S05-03 — fronteira de manutenção.** O [ACK A168](https://github.com/rcdenes777/DSH-supervisor-bridge-lab/commit/9f19d2480d295b82a7b739cfc579b6e31c8205b1) mantém a recusa sem exclusividade comprovada. Dois controles sintéticos separados passaram: em DB isolado, uma conexão independente viu a alteração somente após o commit (log SHA-256 `6be2adfac13ada5b71b68d25b3dae1cbb03b14cabd204d61bb29706345805a76`); em container sem rede, principal e miniatura foram copiados sem sobrescrita, com origem somente leitura e hashes iguais (log `0dce3614b51705b77455ec18fd855a7bf3ac17834993a00db5d7210e5c6892ce`). Isso não demonstra os dois controles juntos no produto, ausência de escritores no host ou remoção atômica do par. Não promover o WIP 075, alterar a versão ou aceitar cópia pública residual com base nesses controles.

## 7. Contraprova adversarial — replay focal não equivale a downgrade global

[ADV-051-D1](REVISAO_ADVERSARIAL_P0.md) confronta os guias de migração/storage com CI Migration::version e down posteriores. O alvo antigo do guia não é comando focal no baseline latest; pode reverter etapas intermediárias e parar antes de chegar ao storage. Não remover guardas de preservação de histórico nem ajustar version para forçar replay. Ensaio controlado em cópia descartável e procedimento de reconciliação/restauração autorizados são pré-condições. ACH-052 também exige verificar definição/colunas não conferidas e distinguir erro benigno de drift real.

### SEM-REV S06A — diferença de bases
Reconciliado DAT-BASE: 28 CREATE no banco.sql, todos agora extraídos por texto exato, inclusive emitente. Mantida união nominal 28 + 31 = 59, quatro excedentes físicos. Isso não resolve origem de tabelas, consumidores, dados, definições efetivas, triggers ou sucesso do runner. ACH-051/052/054 permanecem estáticos e condicionais; nenhuma migration ou rollback executado.
