# REV-P0 — Revisão adversarial dos 36 achados prioritários

Baseline de código d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b; checkpoint documental c021136f4ea89833e208db2924aee6496739c74f. Revisão adversarial pelo autor da documentação; não é revisão independente nem execução. Fonte primária prevalece sobre [ACHADOS](ACHADOS_REVISAO.md), [COR-5](FILA_CORRECOES_MAPOS5.md) e [QA-PLAN](TESTES_MELHORIAS.md). Objetivo: tentar refutar o mecanismo, identificar condições impeditivas, contraexemplos, distinção entre política e defeito, e melhorar oráculos. Não promover V-SRC a V-LAB nem rebaixar risco apenas por ausência de incidência. P0 é ordem de investigação.

## 1. Manifesto e controle de cobertura

| Lote | IDs P0 conforme COR-5 | Estado |
|---|---|---|
| REC-01 | ACH-039/051/052/040 (4) | 4/4 revisados nesta rodada, risco mantido |
| REC-02 | ACH-003/004/005/012/013/014/017/030/037/038/044/045 (12) | 6/12 revisados (003/004/005/012/013/014); restantes pendentes |
| REC-03 | ACH-001/002/006/007/008/009/053/010/027/031/032/033/034/046/050 (15) | PENDENTE |
| REC-04 | ACH-015/016 (2) | PENDENTE |
| REC-05 | ACH-023/024/042 (3) | PENDENTE |

Total 10/36; 26 pendentes. Nenhum achado fechado, nenhuma prioridade alterada. O resultado “mantido” confirma cadeia estática sob premissas, não ocorrência. Reabrir caso se prova contrária surgir. Não confundir IDs neste manifesto com casos adicionais implementados.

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

Quatro mecanismos resistiram à tentativa de refutação nos limites acima. Nenhum resultado de laboratório obtido; 53 achados (36 P0/17 P1), 65 famílias e 29 observações QA permanecem. O guia histórico de downgrade está marcado como não seguro para replay focal a partir da versão latest; revisão da orientação operacional deverá ser decidida junto à reprodução de REC-01. Nenhuma correção de produção, instrução de downgrade executada ou despacho ao Hermes. Fechamento do recorte REC-01; continuação abaixo.

## 4. REC-02 — identidade e segurança, recorte A (6/12)

Checkpoint de entrada 8c2f8a09bf37a50754828772925f8cd242b93ee0; mesmo baseline de código. Reabertas fontes primárias e amostras de asserts; não executados testes. Seis P0 mantidos com condições e contraprovas; nenhuma reclassificação.

### ADV-003 — rotação e revogação de refresh

**Tentativa de refutação:** atualização condicional e tolerância de rede podem impedir o problema descrito; exceção pode impedir resposta de sucesso.
**Fonte:** [Refresh_token L65–135](../../application/libraries/Refresh_token.php#L65-L135), [L149–188](../../application/libraries/Refresh_token.php#L149-L188), [UsuariosController L369–425](../../application/controllers/api/v1/UsuariosController.php#L369-L425).
**Resultado:** manter P0 de integridade da sessão. Contraprova importante: UPDATE com usado_em IS NULL e affected_rows===1 impede dois consumos normais da mesma linha; não alegar dois sucessores por corrida simples. Reuso dentro da tolerância recusa sem revogar, não devolve novamente o sucessor; depois dela revoga família. Porém emitir() retorna token sem verificar INSERT; se driver retorna false sem exceção, girar() pode retornar ok e controller 200 com refresh sem registro persistido. Se exceção ocorrer após consumo, também pode sobrar token anterior usado, sem sucessor. UPDATE de consumo não inclui revogado_em IS NULL; verificar interleaving com revogação, distinguir criação de linha sucessora de aceitação real do access token: familiaAtiva() recusa se houver qualquer membro revogado, proteção relevante. Não afirmar bypass. Ausência da tabela desabilita emissão, comportamento deliberado documentado.
**Oráculo:** duas conexões e barreira observável, uma renovação normal; falha do INSERT com false e exceção separadas, resposta/versão/hash persistido e família; controle de perda de resposta e janela de replay; revogação concorrente com rotação, confirmar que nenhum sucessor/access token continua autorizado após logout. Distinguir cliente obrigado a relogar de escalada de privilégio. Não introduzir reenvio de token consumido sem política explícita.

### ADV-004 — credencial inicial previsível

**Tentativa de refutação:** senha é hash, pode ser informada explicitamente ou aleatória sem documento; talvez primeiro acesso exija troca, e cadastro rápido ignore senha injetada.
**Fonte:** [clientes_helper L26–46](../../application/helpers/clientes_helper.php#L26-L46), [Clientes L174–196](../../application/controllers/Clientes.php#L174-L196), [Mine L218–283](../../application/controllers/Mine.php#L218-L283), [ClientesFormularioTest L29–69](../../tests/Unit/ClientesFormularioTest.php#L29-L69), [ClientesCadastroRapidoTest L169–205](../../tests/Unit/ClientesCadastroRapidoTest.php#L169-L205).
**Resultado:** manter P0 de decisão de segurança, não afirmar incidente. Hash e normalização não tornam entrada imprevisível. Testes verificam explicitamente password_verify(documento normalizado) e que senha injetada no cadastro rápido é ignorada; comportamento é intencional. No helper, edição sem senha preserva credencial, cadastro sem documento nem senha gera aleatória, senha explícita é hash da fornecida; controles válidos. Login web valida senha e regenera sessão, sem guarda de troca obrigatória no caminho lido. Limite de tentativas mitiga tentativas repetidas, não muda a política de criação. Não afirmar que todas as contas ou API se encontram nessa condição.
**Oráculo:** cadastrar cliente sintético nos fluxos normal/rápido e controlar senha explícita, ausência de documento no helper, edição sem mudança, estado de ativação, login primeiro e subsequente; validar política de migração sem bloquear contas existentes. Os asserts que hoje exigem documento como senha são caracterização legada, não devem ser preservados como requisito seguro se política mudar. Não usar documentos ou credenciais reais.

### ADV-005 — desativação de grupo superior

**Tentativa de refutação:** guardas globais, CSRF, cPermissao, grupo próprio e administrador protegido podem tornar operação inalcançável.
**Fonte:** [Permissoes L9–18, L47–98, L133–155](../../application/controllers/Permissoes.php#L133-L155), [MY_Controller L21–87 e L210–259](../../application/core/MY_Controller.php#L21-L87), [Permission L41–72](../../application/libraries/Permission.php#L41-L72), [Mapos_model L88–112](../../application/models/Mapos_model.php#L88-L112).
**Resultado:** manter P0 como divergência de política. cPermissao e guardas de sessão são reais, grupo próprio/admin não desativa; não alegar acesso sem permissão. editar/formulario verificam podeDelegar; desativar verifica cPermissao e ID protegido, não compara conjunto do alvo. Permission carrega apenas grupo ativo e painel revalida estado do grupo por requisição. Impacto potencial é perda de acesso dos membros de outro grupo, não aquisição de suas capacidades. Pode ser política intencional de administração; decidir se cPermissao inclui desativação transversal.
**Oráculo:** operador sintético com cPermissao, alvo grupo não admin com capacidade extra, comparar tentativa de editar/desativar, DB/auditoria e sessão de membro; controles grupo próprio, admin, grupo equivalente/delegável e operador sem cPermissao. Separar CSRF/verbo inválido da negativa de política para não mascarar a guarda focal. Não desativar grupos reais.

### ADV-012 — recuperação de senha em etapas distintas

**Tentativa de refutação:** hash, expiração, validade, confirmação de senha e lock de sessão podem assegurar consumo único.
**Fonte:** [Mine L63–102](../../application/controllers/Mine.php#L63-L102), [L165–205](../../application/controllers/Mine.php#L165-L205), [L1175–1205](../../application/controllers/Mine.php#L1175-L1205), [ResetSenhas_model L31–40](../../application/models/ResetSenhas_model.php#L31-L40), [Conecte_model L174–190](../../application/models/Conecte_model.php#L174-L190), [TokenRecuperacaoTest L47–98](../../tests/Unit/TokenRecuperacaoTest.php#L47-L98).
**Resultado:** manter P0. Hash e checagens de validade/replay sequencial demonstrados; lock de mesma sessão não serializa necessariamente duas sessões independentes. senhaSalvar grava senha antes de marcar utilizado, ao contrário do oráculo resumido anterior que dizia falha após consumo; corrigir ordem. Edit do reset só filtra ID e aceita affected_rows>=0, sem teste condicional de consumo. Conecte_model incrementa versão API após UPDATE, não prova atomicidade da versão. Emissão invalida anteriores antes de criar outro; teste atual verifica sequência textual, não sobreposição. Titular é resolvido por email atual, não ID imutável: conferir política de alteração/reutilização de email e invalidação, sem presumir que seja possível transferir identidade em produção.
**Oráculo:** duas sessões independentes com token sintético e senhas distintas, barreira na validação, um único sucesso e senha/versão/consumo coerentes; falha depois da troca de senha e antes de marcar usado, falha na versão separada, concorrência na emissão e falha após invalidar anteriores. Controle sequencial expirado/usado, confirmação errada, email alterado segundo política aprovada; não inserir dados reais. Oráculo de rollback deve preservar senha anterior em rejeição, não confundir mensagem com estado.

### ADV-013 — segredo em fila e backup

**Tentativa de refutação:** tabela de reset armazena hash; e-mail enviado pode ser apagado ou token expirado; backup ignora tabela própria.
**Fonte:** [Mine L193–205](../../application/controllers/Mine.php#L193-L205), [L1210–1244](../../application/controllers/Mine.php#L1210-L1244), [template L156–164](../../application/views/conecte/emails/clientenovasenha.php#L156-L164), [MY_Email L132–185](../../application/libraries/MY_Email.php#L132-L185), [Mapos L450–478](../../application/controllers/Mapos.php#L450-L478), [TokenRecuperacaoTest L47–98](../../tests/Unit/TokenRecuperacaoTest.php#L47-L98).
**Resultado:** manter P0 condicional. O teste afirma ausência do token em resets_de_senha, não na fila inteira. HTML contém token original; envio altera status/date, não remove corpo nesse método; falha registra print_debugger(), requer examinar implementação/saída antes de afirmar segredo em logs. Backup exclui tabela própria, mas inclui email_queue pela política observada. Token expirado/usado mitiga uso posterior, não garante política de retenção. Acesso ao backup requer cBackup+vCustoInterno, proteção real; não alegar exposição pública. Não demonstrada política externa de limpeza ou criptografia.
**Oráculo:** fake de transporte e relógio, sentinela gerada em ambiente isolado, comparar presença no corpo antes/depois envio/erro/consumo/expiração, ZIP gerado e políticas de acesso/retenção. Recibo registra somente booleanos/hash de sentinela, nunca segredo. Distinguir entrega necessária do segredo da retenção além da necessidade. Não purgar fila real.

### ADV-014 — contador concorrente

**Tentativa de refutação:** índice UNIQUE, bloqueio por IP e email, relógio/backoff e limite API podem assegurar contagem.
**Fonte:** [Limite_login L102–195](../../application/libraries/Limite_login.php#L102-L195), [L238–308](../../application/libraries/Limite_login.php#L238-L308), [migration de índice](../../application/database/migrations/20261009000000_create_login_attempts.php), [LimiteLoginTest L20–83](../../tests/Unit/LimiteLoginTest.php#L20-L83).
**Resultado:** manter P0 condicional. UNIQUE impede duas linhas da mesma chave no schema íntegro, não evita perda de incremento sobre linha existente: SELECT, cálculo, UPDATE por ID, sem lock ou incremento atômico. Primeira inserção simultânea pode falhar na UNIQUE; retorno de escrita não é conferido. Duas chaves mitigam, mas não provam atomicidade de ambas; limite geral API é defesa distinta. Teste sequencial em SQLite com relógio controlado verifica limiar, backoff, normalização e índice, não simultaneidade. Ausência de tabela desliga mecanismo, risco separado de drift (ACH-039/052). Não inferir contorno efetivo de controles externos.
**Oráculo:** banco MySQL descartável com índice, dois workers limitados e barreira observável, chave já existente e primeira criação separadas; verificar incremento exato, bloqueio/tempo, erro de persistência e auditoria. Controle serial e sucesso que zera somente email; conferir isolamento de escopos e normalização. Sem tentativa contra serviço público ou contas reais.

**Disposição do recorte A:** 10/36 acumulados, 26 pendentes, todos mantidos. ACH-012 teve correção de ordem no plano, ACH-003 refinou distinção de consumo protegido e emissão não confirmada. Nenhum novo achado nem mudança funcional. Próximo recorte REC-02 B: ACH-017/030/037/038/044/045.
