# REV-P0 — Revisão adversarial dos 36 achados prioritários

Baseline de código d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b; checkpoint documental c021136f4ea89833e208db2924aee6496739c74f. Revisão adversarial pelo autor da documentação; não é revisão independente nem execução. Fonte primária prevalece sobre [ACHADOS](ACHADOS_REVISAO.md), [COR-5](FILA_CORRECOES_MAPOS5.md) e [QA-PLAN](TESTES_MELHORIAS.md). Objetivo: tentar refutar o mecanismo, identificar condições impeditivas, contraexemplos, distinção entre política e defeito, e melhorar oráculos. Não promover V-SRC a V-LAB nem rebaixar risco apenas por ausência de incidência. P0 é ordem de investigação.

## 1. Manifesto e controle de cobertura

| Lote | IDs P0 conforme COR-5 | Estado |
|---|---|---|
| REC-01 | ACH-039/051/052/040 (4) | 4/4 revisados nesta rodada, risco mantido |
| REC-02 | ACH-003/004/005/012/013/014/017/030/037/038/044/045 (12) | PENDENTE |
| REC-03 | ACH-001/002/006/007/008/009/053/010/027/031/032/033/034/046/050 (15) | PENDENTE |
| REC-04 | ACH-015/016 (2) | PENDENTE |
| REC-05 | ACH-023/024/042 (3) | PENDENTE |

Total 4/36; 32 pendentes. Nenhum achado fechado, nenhuma prioridade alterada. O resultado “mantido” confirma cadeia estática sob premissas, não ocorrência. Reabrir caso se prova contrária surgir. Não confundir IDs neste manifesto com casos adicionais implementados.

## 2. Lote REC-01 — recuperação e instalação

### ADV-039 — backup que exclui estrutura temporária

**Tentativa de refutação:** excluir dados de sessão e tokens é correto; talvez a utilidade preserve DDL, ou o instalador/migration recrie tabelas automaticamente, ou restaurar sobre esquema completo elimine o risco.

**Fonte reaberta:** [Mapos L450–478](../../application/controllers/Mapos.php#L450-L478), [CI mysqli_utility L81–153](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/database/drivers/mysqli/mysqli_utility.php#L81-L153), [DB_utility L334–365](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/database/DB_utility.php#L334-L365), [MY_Migration](../../application/libraries/MY_Migration.php), [config migration L60](../../application/config/migration.php#L60), [CI Migration L197–225](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Migration.php#L197-L225), [manutencao_helper](../../application/helpers/manutencao_helper.php), [BackupTest](../../tests/Unit/BackupTest.php).

**Resultado:** manter P0. O ignore causa continue antes de SHOW CREATE TABLE e antes de DROP/INSERT; default add_drop e add_insert true para tabelas incluídas. A versão válida e igual ao destino retorna TRUE sem executar migrations; auto_latest=false. Restore vazio não recria as cinco estruturas pelo ZIP. Restore em schema completo vazio pode ser suficiente quanto a esse mecanismo. Porém restore por cima de schema com sessões/refresh/reset sintéticos antigos pode preservá-los porque as cinco tabelas também não são truncadas ou apagadas pelo dump; não afirmar que credencial continua utilizável sem verificar revalidação. A política de não exportar segredos não prova sua invalidação no destino. BackupTest testa nome e texto do controller, não ZIP/restauro.

**Oráculo reforçado:** três destinos independentes (vazio; schema correto com temporários vazios; schema correto com sentinelas sintéticas antigas). Conferir lista DDL/DROP/INSERT, version, estrutura, índices e ausência ou invalidação efetiva das credenciais conforme política aprovada, readiness e login/API autorizados. Não usar backup de produção; não reintroduzir token real nem propor downgrade/manual version como solução.

### ADV-040 — consistência do snapshot

**Tentativa de refutação:** InnoDB e isolamento podem garantir visão coerente por transação; backup feito em janela sem escrita ou ferramenta externa consistente pode não sofrer o problema.

**Fonte reaberta:** [Mapos L450–478](../../application/controllers/Mapos.php#L450-L478), [CI mysqli_utility L81–209](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/database/drivers/mysqli/mysqli_utility.php#L81-L209), [DB_utility](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/database/DB_utility.php#L324-L385), BackupTest acima.

**Resultado:** manter P0 como ausência de garantia demonstrada. SELECT de tabelas separadas não estabelece snapshot comum em autocommit; uma transação externa adequada ou quiescência pode mitigar. FK checks=0 é texto para a restauração, não lock na origem. Não afirmar que qualquer ZIP é inconsistente. Risco adicional do mesmo contrato de completude: SHOW CREATE TABLE false faz continue sem registrar a omissão no artefato; controller registra log de backup sem comparar manifesto. Não confundir falha de SELECT (que pode interromper o método) com esse continue. Teste de falha isolada no SHOW CREATE com retorno false, além de corrida; não criar novo ACH por enquanto.

**Oráculo reforçado:** barreira observável entre leitura de duas tabelas relacionadas, ordem real do dump, transação concorrente que muda ambas de modo atômico, conferir restauração contra estados completos antes/depois (nenhuma mistura); registrar autocommit, isolamento, engine e prova de sobreposição. Controle quiescente e teste de erro de leitura DDL, exigir ausência de falso sucesso/artefato incompleto aceito. Verificar manifesto de tabelas esperadas excluindo somente a política de temporários; reconciliar storage separadamente.

### ADV-051 — arquivos migrados parcialmente e downgrade

**Tentativa de refutação:** migration já agrega falhas, protege contra sobrescrita e possui testes de retomada, portanto talvez nenhuma falha seja silenciosa.

**Fonte reaberta:** [move_uploads_to_storage L28–170](../../application/database/migrations/20261014030000_move_uploads_to_storage.php#L28-L170), [L175–278](../../application/database/migrations/20261014030000_move_uploads_to_storage.php#L175-L278), [MigracaoUploadsTest L148–294](../../tests/Unit/MigracaoUploadsTest.php#L148-L294), [guia de migração L84/291/301–302](../../docs/migracao-4x-para-5.md#L84), [guia de storage L38](../../docs/armazenamento-de-arquivos.md#L38), [CI Migration](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Migration.php#L197-L309), [financeiro down L40–43](../../application/database/migrations/20261031120000_trifase_financeiro_lab.php#L40-L43), [orçamento down L51–53](../../application/database/migrations/20261102020000_trifase_orcamentos.php#L51-L53), [equipamentos down L56–58](../../application/database/migrations/20261102010000_trifase_equipamentos.php#L56-L58), [ator down L42–62](../../application/database/migrations/20261128020000_trifase_orcamento_ator.php#L42-L62), [negociação down L16–29](../../application/database/migrations/20261128010000_trifase_orcamento_negociacao.php#L16-L29).

**Resultado:** manter P0. Falha principal é tratada e testada; falha isolada de miniatura não é agregada; UPDATE não verificado e down continua. Arquivo originalmente ausente é política explícita, não defeito por si. A limpeza @unlink é ignorada após cópia ou hash igual: validar ausência de origem residual, especialmente antiga área pública; não inferir exposição sem configuração efetiva. Testes da suite chamam up/down diretamente, não runner de downgrade.

**Divergência operacional adicional (ADV-051-D1):** guias antigos orientam “refazer só” migration de storage com alvo 20261014020000. No baseline atual (versão 20261128020000), runner monta todos os down entre versão corrente e alvo em ordem reversa, não apenas storage. Há down posteriores que podem retirar colunas se não há histórico e outros que lançam exceção incondicional. Logo a operação pode parar após alterações parciais, sem alcançar storage. Não afirmar ordem de parada exata sem todas as condições do schema; não executar o comando. A proteção contra apagar história é correta e não deve ser removida. O guia é confrontado como orientação, não autoridade da implementação. Registrar como refinamento de ACH-051/052 e gate de recuperação, não novo ID de produto.

**Oráculo reforçado:** isoladamente testar conflito de miniatura, falha de persistência, unlink que falha, bytes distintos sem origem e down parcial; distinguir original órfão conhecido de arquivo perdido durante operação. Ensaio de recuperação em versões imediatamente adjacentes versus versão latest em DB descartável, guardar versão e schema antes/depois de cada down e bytes; se a recuperação exigir replay focal, desenhar procedimento autorizado de reconciliação/restore, não atravessar migrations destrutivas nem alterar marcador manualmente.

### ADV-052 — falso sucesso de DDL

**Tentativa de refutação:** migrations verificam presença de tabelas/colunas, snapshot tem índices corretos, exceções podem interromper runner, índice correto já existente pode produzir erro inofensivo.

**Fonte reaberta:** [login_attempts](../../application/database/migrations/20261009000000_create_login_attempts.php), [API tokens](../../application/database/migrations/20261014000000_create_api_tokens.php), [2FA](../../application/database/migrations/20261014010000_create_two_factor.php), [escala decimal](../../application/database/migrations/20261009020000_fix_decimal_scale_of_prices.php), [CI DB_driver L650–696](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/database/DB_driver.php#L650-L696), [CI Migration L306–309](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Migration.php#L306-L309), [Tools::migrate](../../application/controllers/Tools.php), [snapshot INFRAESTRUTURA](banco/INFRAESTRUTURA.md).

**Resultado:** manter P0 condicional. Presença de tabela não prova índice, definição ou todas as colunas (2FA checa totp_secreto/exigir_2fa, não totp_ativado_em/totp_ultimo_passo). Três UNIQUE constam no snapshot, contraprova de ausência atual. Erro que lança exceção interrompe antes do avanço; erro false ignorado pode avançar. Índice existente correto é controle benigno, homônimo com definição errada não é equivalente. DECIMAL(10,2) reduz faixa inteira em relação a DECIMAL(10,0); não reconstruir centavos perdidos historicamente nem inferir modo SQL real.

**Oráculo reforçado:** runner real com erro controlado, distinguir exceção, false, definição correta já presente e homônimo divergente, ausência de coluna 2FA não conferida; confirmar versão lida de volta e schema (ordem, unicidade, tipos, defaults e escala), não aceitar mensagem “Migrations run successfully” isolada. Limites monetários e warnings na versão PHP/MySQL efetiva. Se o runner parar, confirmar efeito parcial do DDL anterior; não simular rollback SQL como restauração total.

## 3. Disposição

Quatro mecanismos resistiram à tentativa de refutação nos limites acima. Nenhum resultado de laboratório obtido; 53 achados (36 P0/17 P1), 65 famílias e 29 observações QA permanecem. O guia histórico de downgrade está marcado como não seguro para replay focal a partir da versão latest; revisão da orientação operacional deverá ser decidida junto à reprodução de REC-01. Nenhuma correção de produção, instrução de downgrade executada ou despacho ao Hermes. Próximo lote: REC-02 (identidade e segurança).
