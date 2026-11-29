# MIG-001 — Integridade de instalação, upgrade e storage

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC parcial; nenhum comando de migration/rollback executado. Fonte física [DOC-DB-01](banco/README.md), 63 tabelas/574 campos, migration 20261128020000; fonte de instalação [banco.sql](../../banco.sql), versão inicial registrada 20240503170400. Não presumir equivalência de fresh install e banco atualizado.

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
4. A presente investigação examinou recortes selecionados de migrations, não os 70 conteúdos integralmente; limite de chamadas do conector impediu busca exaustiva nesta rodada. Os 71 campos semânticos pendentes e 60 campos legados continuam pendentes. LEG-T01/02 permanecem abertos.
