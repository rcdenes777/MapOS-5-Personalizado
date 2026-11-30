# MOD-ADM — Configuração, emitente, backup, fila de e-mail e auditoria

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [Mapos controller](../../application/controllers/Mapos.php), [model](../../application/models/Mapos_model.php), [config helper](../../application/helpers/configuracoes_helper.php), [MY_Email](../../application/libraries/MY_Email.php), [Auditoria](../../application/controllers/Auditoria.php). Não é manual de implantação homologado.

## Configurações

cSistema exige autorização para configurar e atualizar banco. Abas GET e POST com whitelist por aba; sistema não salva formulário normal. [helper L70–229](../../application/helpers/configuracoes_helper.php#L70-L229) converte campos a tipos fechados, normaliza booleanos/opções/status, valida tamanho e intervalos; segredo vazio preserva atual, JWT só regenera sob seleção explícita; nova chave 32 bytes aleatórios em base64. Não reproduzir segredos.

| Aba | Destino | Conteúdo observado |
|---|---|---|
| geral | DB | nome, itens/página, tema padrão e cor |
| os | DB/env | edição de OS faturada/cancelada, status listados, 2 vias, imagens na impressão, notificações |
| vendas | DB | control_estoque e control_edit_vendas |
| financeiro | DB | control_baixa, chave PIX |
| email | env | protocolo, host, porta, criptografia, usuário e senha |
| pagamentos | env | configurações/credenciais Efí, MercadoPago, Asaas |
| link-publico | env | habilitação e validade individual padrão 1..365 dias |
| api | env | habilitação, validade de access token, rotação JWT |

[Mapos L717–752](../../application/controllers/Mapos.php#L717-L752) grava env por read/modify/file_put_contents, depois DB se necessário; não usa troca atômica ou lock explícito nesse método. [saveConfiguracao L523–545](../../application/models/Mapos_model.php#L523-L545) consulta e atualiza/insere cada chave, não verifica todos retornos nem inicia transação própria. [MY_Controller L292–306](../../application/core/MY_Controller.php#L292-L306) sobrepõe defaults com linhas DB e preferência pessoal da sessão. Não confundir alteração de flag com migração de dados.

A configuração de estoque e edição de vendas não tem guarda de conciliação nos caminhos de formulário/salvamento examinados. Reforça ACH-006/007. O rótulo control_baixa diz impedir editar lançamento pago, mas o helper financeiro permite edição mantendo data já registrada; ver [Financeiro nativo](FINANCEIRO_NATIVO.md). Documentar a regra efetiva, não apenas rótulo.

## Emitente

cEmitente; cadastro/edição de registro obtido do model (ID não vem do POST). Razão social, documento CPF/CNPJ validado, IE opcional, endereço, UF, telefone, email válido; logo opcional. [helper L351–393](../../application/helpers/configuracoes_helper.php#L351-L393), [Mapos L486–548](../../application/controllers/Mapos.php#L486-L548). Upload de imagem cria novo arquivo; após salvar, tenta excluir somente logo anterior localizado. Não remove diretório inteiro. O logo é referência pública e distinto de anexos privados; teste de falha de persistência/limpeza pendente.

## Backup e atualização

| ID | Regra |
|---|---|
| ADM-001 | Backup exige cBackup E vCustoInterno; ZIP com SQL por download, sem gravar em pasta pública. |
| ADM-002 | Exclui ci_sessions, login_attempts, api_refresh_tokens, api_rate_limit, resets_de_senha; foreign_key_checks=false nas preferências. |
| ADM-003 | Não inclui filesystem de anexos, env, configuração de proxy ou credenciais fora do banco; não é backup completo de serviço. |
| ADM-004 | Contém demais tabelas, inclusive dados pessoais, hashes, fila de emails e dados cifrados. Tratar como material confidencial. |
| ADM-005 | Atualização de banco exige cSistema e POST, chama migration latest, trata erro e redireciona. Não pressupor rollback integral de DDL MySQL. |
| ADM-006 | MY_Controller bloqueia painel quando banco desatualizado, com exceção da ação de atualizar banco. |
| ADM-007 | Consulta release oficial para informação; aplicação automática de release oficial bloqueada com 403 no Personalizado. |

**Evidência executada (2026-11-30):** o pacote externo criptografado foi descriptografado, teve os checksums conferidos, o storage confirmado e o banco importado em MySQL descartável sem rede — ver [EVID-REST](EVIDENCIA_RESTAURACAO_20261130.md). Isso não altera ADM-003: o backup do painel continua sendo ZIP só de SQL; a recuperação completa depende do pacote externo e das configurações que ele inclui.

Fontes [backup L450–478](../../application/controllers/Mapos.php#L450-L478), [atualização L755–829](../../application/controllers/Mapos.php#L755-L829), [MY_Controller L89–105](../../application/core/MY_Controller.php#L89-L105). Não transportar regra de exclusão de tabelas temporárias como garantia de dump sem tokens: email_queue inclui recuperação de senha, ver ACH-013. O teste [BackupTest L17–26](../../tests/Unit/BackupTest.php#L17-L26) examina texto de código, não restaura ZIP. O driver mysqli da dependência pinada pula tabelas ignore antes de emitir DDL, não só dados; migrations permanece no dump (ACH-039). Não há snapshot transacional explícito no caminho lido (ACH-040). Ver [ensaios de recuperação](TESTES_OPERACAO_RECUPERACAO.md): verificar dump sintético e restauração, arquivo privado, coerência de migrations, backup de storage e plano de recuperação separado.

## Fila de e-mail

[Email controller](../../application/controllers/Email.php) process/retry somente CLI; painel cEmail lista e exclui registros. [Mapos L653–698](../../application/controllers/Mapos.php#L653-L698). MY_Email::send(false) grava destinatários/cópias, corpo, headers JSON, pending e data; send(true) chama transporte real diretamente. start_process usa shell_exec de php/index.php em segundo plano (redireciona stdout para /dev/null; não contém nohup nesse método) e não é chamado automaticamente por send(false) no trecho lido. Não presumir agendamento do host.

```mermaid
flowchart LR
 A[pending] --> B[sending]
 B --> C[sent]
 B --> D[failed]
 D --> A
 B -->|retry apos 5 minutos| A
```

O worker seleciona todos pending, depois atualiza todas linhas pending para sending, em seguida envia as selecionadas e grava sent/failed. Não reserva individualmente com identidade de worker; existe janela de corrida/duplicação e de registros não processados, ver ACH-015. Retry marca failed ou sending antigo de 5 minutos como pending; não envia por si só. Campo date muda nas transições, não é data imutável da criação. Exclusão da fila não cancela email já em envio ou enviado. Nunca disparar transporte real em teste.

## Auditoria

cAuditoria; [Audit_model](../../application/models/Audit_model.php) grava logs, filtra busca usuario/tarefa/ip e intervalo por data, ordena ID descendente. Limpeza POST remove data anterior a hoje−30 dias, registra operação se houve remoção. [controller L59–72](../../application/controllers/Auditoria.php#L59-L72). Logs gerais não são razão financeira imutável; não usar retenção de 30 dias para afirmar política de retenção de todos os históricos. O IP pode ser dado pessoal. Não expor logs de produção.

## Validação

[ConfiguracoesTest](../../tests/Unit/ConfiguracoesTest.php), [BackupTest](../../tests/Unit/BackupTest.php), testes de arquivo e autenticação citados nos contratos. Confirmar falha parcial de configuração, escrita concorrente e proteção de segredos, mudanças de flags, backup/restore completo, filas simultâneas com transporte fake, logs e autorização. Não executar migrations, envio, atualização ou mudança de configuração em produção nesta auditoria.

### SEM-REV S04 — fila e configuração
Exclusão por cEmail não tem guarda de estado e ignora retorno do model; UI promete que mensagem não será enviada, sem cancelar item já carregado pelo worker. date muda em reserva/resultado, não em retry. ACH-015 ampliado, sem alegar envio real. A listagem seleciona metadados, não corpo; isso não elimina segredo temporário persistido (ACH-013). Configuração: env é gravado antes de DB; falha de DB ou retorno false ignorado no model pode deixar estado parcial/sucesso incorreto. ACH-018 mantido; não tratar todo formulário como mistura de destinos.
