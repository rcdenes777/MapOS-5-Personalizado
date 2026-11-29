# MOD-ORC — Decisão de orçamento e autoria

**Baseline:** `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`. **Escopo verificado:** decisão autenticada, decisão via link individual, trecho compartilhado de registro/replay/vigência e trava. Publicação, desconto e regularização completa exigem auditoria adicional; não extrapolar este contrato para o módulo inteiro.

## Atores e invariantes

O cliente autenticado usa sua sessão e o nome cadastrado; o portador de link individual usa o token da OS e informa nome; o operador interno registra a comunicação real. O portal agregado não tem endpoint de decisão. Os três canais usam Trifase_orcamento_model::registrarResposta, mas a ordem de checagens **não é idêntica**.

| ID | Requisito observado | Critério de aceite | Código |
| --- | --- | --- | --- |
| ORC-DEC-001 | Cliente autenticado com posse | conectado, cliente_id; OS do próprio cliente, conferida novamente sob trava | Mine::clienteLogado, osDoCliente; model::registrarResposta |
| ORC-DEC-002 | Ação POST e schema disponível | GET → 405; módulo/colunas de ator ausentes → mensagem e redirect sem registrar | Mine::responderOrcamento, orcamentoRespostaDisponivel |
| ORC-DEC-003 | Validar entrada | versao string de dígitos no controller; operacao 16–64 caracteres alfanumérico/_/-; decisao aprovar/recusar; confirmar exatamente string 1; nome UTF-8, sem controle, 3–160 caracteres após trim | Mine::responderOrcamento; model::validarOperacao, registrarResposta |
| ORC-DEC-004 | Versão vigente | OS não cancelada, versão ativa, hash de retrato atual igual ao conteúdo publicado; versão solicitada igual à atual | model::versaoVigente, registrarResposta |
| ORC-DEC-005 | Entrega protege decisão do cliente | Entrega ativa → somente consulta; regularização interna possui condições próprias | model::registrarResposta, entregaAtiva |
| ORC-DEC-006 | Replay autenticado só depois de autorização | Dono/entrega/versão revalidados antes de reenvio; mesma operação + mesmo hash não cria novo evento | model::registrarResposta, reenvio |
| ORC-DEC-007 | Conflito de chave | Operação reutilizada para OS diferente ou hash diferente → DomainException | model::reenvio |
| ORC-DEC-008 | Decisão única | Se já existe decisão para versão, chave nova é recusada; decisão gravada em transação sob trava | model::decisao, registrarResposta, transacao |
| ORC-DEC-009 | Autoria | cliente_autenticado + cliente_id obtido de sessão; equipe/link_publico com ator_cliente_id null quando colunas disponíveis; não sobrescrever eventos legados | model::evento; migration de ator |
| ORC-DEC-010 | Atualização condicional do andamento | Se status em Aberto, Orçamento, Negociação, Orçamento recusado, Aprovado e permitido pelo canal/entrega, decisão altera para Aprovado ou Orçamento recusado | model::registrarAndamento, registrarResposta |
| ORC-DEC-011 | Resposta individual | POST, token resolvido antes do model; entrada inválida 422, runtime 500; sucesso redirect ao mesmo link | Orcamento_publico::responder |
| ORC-DEC-012 | Atomicidade | Exceção ou falha de transação reverte operações; mysqli usa trava da linha OS | Trifase_os_lock, model::transacao |

## Contrato HTTP — cliente autenticado

`POST mine/responderOrcamento/{id}`.

| Campo | Tipo / restrição | Origem confiável |
| --- | --- | --- |
| id | ID da OS via rota, dígitos e existência | Servidor verifica vínculo |
| versao | string de dígitos; convertido em int | POST; comparar com versão vigente |
| operacao | string 16–64, caracteres [a-zA-Z0-9_-] | POST; identificar replay |
| decisao | aprovar ou recusar | POST |
| confirmar | exatamente string '1' | POST |
| nome/cliente | não usar valor arbitrário do formulário | sessão e cadastro |

Sucesso e erros de domínio retornam flash e redirect a mine/visualizarOs/{id}#orcamento. RuntimeException apresenta mensagem genérica e o mesmo redirect. Ausência de sessão redireciona para mine; OS inexistente/de outro cliente redireciona para mine/os com mensagem neutra. Não afirmar que todas recusas retornam 403.

## Contrato HTTP — link individual

`POST orcamento_publico/responder/{token}`. Campos versao, operacao, decisao, nome, confirmar. Token resolve OS no servidor, não é um ID livre do POST. Método diferente de POST retorna 405; token sem resolução 404; DomainException apresenta página com 422; RuntimeException 500; sucesso redireciona à OS do mesmo token e âncora orçamento. A validação do model usa nome informado, com as restrições ORC-DEC-003.

## Algoritmo da decisão autenticada

```mermaid
flowchart TD
 A[Validar entrada e hash de identidade] --> B[Iniciar transacao e travar OS]
 B --> C{Cliente correto e sem entrega ativa?}
 C -- nao --> X[Recusar e reverter]
 C -- sim --> D{Versao ativa vigente e igual?}
 D -- nao --> X
 D -- sim --> E{Operacao existente?}
 E -- sim --> F{Mesmo OS e hash?}
 F -- sim --> R[Retorno idempotente]
 F -- nao --> X
 E -- nao --> G{Versao ja decidida?}
 G -- sim --> X
 G -- nao --> H[Inserir evento com autoria]
 H --> I[Atualizar andamento se elegivel]
 I --> J[Commit]
 R --> J
```

Hash de identidade autenticada inclui canal, OS, versão, tipo, nome normalizado e cliente_id. Replay não deve ser avaliado somente pela decisão atual. O reenvio consulta operação globalmente e compara os_id e payload_hash.

**Diferença relevante:** no ramo não autenticado (`atorClienteId === null`), o model consulta reenvio antes da validação subsequente de vigência/entrega; o controller público resolve o token antes de chamar o model. Não atribuir ao canal legado a mesma ordem de validação do autenticado. A identidade do link público usa ['responder', id, versao, tipo, nome]; equipe inclui ação, operador e comunicação, com hash confirmado opcional. Preservar compatibilidade de hashes; a adequação de replay de canais legados sob alterações concorrentes precisa de revisão específica, não correção implícita pela documentação.

## Persistência — definições de criação e delta verificado

Fonte: [migration inicial do orçamento](../../application/database/migrations/20261102020000_trifase_orcamentos.php). Outras migrations alteram estas tabelas: a relação abaixo não é o schema final completo.

| Tabela | Colunas declaradas na criação |
| --- | --- |
| trifase_orcamento_versoes | id INT AUTO_INCREMENT PK; os_id INT; numero INT; conteudo TEXT; conteudo_hash CHAR(64); usuario_id INT; criado_em DATETIME |
| trifase_orcamento_eventos | id INT AUTO_INCREMENT PK; os_id INT; versao_id INT; tipo VARCHAR(16); nome VARCHAR(160); usuario_id INT NULL; criado_em DATETIME; decisao_versao INT NULL UNIQUE declarado; operacao VARCHAR(64) UNIQUE declarado; payload_hash CHAR(64) |
| trifase_orcamento_estado | os_id INT PK; versao_id INT; ativo INT |

FKs mysqli declaradas com ON DELETE RESTRICT e ON UPDATE RESTRICT: versoes.os_id → os.idOs; eventos.os_id → os.idOs; eventos.versao_id → versoes.id; estado.os_id → os.idOs; estado.versao_id → versoes.id. Verificar unicidade física após aplicar todas migrations (dbforge e migrations posteriores); não tratar o atributo PHP unique como prova de índice instalado.

[migration de ator](../../application/database/migrations/20261128020000_trifase_orcamento_ator.php): acrescenta ator_tipo VARCHAR(20) NULL e ator_cliente_id INT NULL se ausentes. FK tf_orc_ator_cliente para clientes.idClientes em mysqli com RESTRICT/RESTRICT. Se a tabela estiver ausente, up retorna; se houver autoria não nula, down retorna sem remover. Não executar down como rollback rotineiro. Não inferir que todos eventos novos carregam autoria: o trecho examinado atribui os campos nas decisões.

### Trava e transação

[Trifase_os_lock](../../application/libraries/Trifase_os_lock.php): inicia transação, SELECT * FROM os WHERE idOs = ? FOR UPDATE em mysqli; sqlite3 não usa FOR UPDATE; drivers diferentes recusados. finalizar(false) reverte; finalizar(true) verifica trans_status e commit, revertendo em erro. Destrutor finaliza false se aberta. Os eventos e atualização de andamento ocorrem dentro dessa unidade de trabalho. Conferir bloqueios e índices do motor real antes de afirmar garantia de concorrência.

## Matriz de aceitação a comprovar

| Caso | Entrada e estado | Oráculo |
| --- | --- | --- |
| ORC-T01 | Cliente próprio, vigente, sem entrega, chave inédita | Um evento, autoria própria, andamento só se elegível |
| ORC-T02 | Repetir exata chave e payload autenticado, estado ainda vigente | Nenhum evento adicional |
| ORC-T03 | Chave existente, tipo alterado | Recusa, nenhuma mutação |
| ORC-T04 | Cliente diferente, mesmo ID ou operação | Recusa, nenhuma mutação |
| ORC-T05 | Versão retirada, hash desatualizado ou Cancelado, inclusive replay autenticado | Recusa |
| ORC-T06 | Entrega ativa, inclusive replay autenticado | Recusa |
| ORC-T07 | Nova chave após decisão | Recusa |
| ORC-T08 | Concorrência entre canais com mesma versão | Uma decisão persistida; testar MySQL e estado após commit |
| ORC-T09 | Falha após inserção/antes de commit | Evento e andamento revertidos |
| ORC-T10 | Campos inválidos / autor forjado no POST | Recusa ou ignorar autor forjado; autoria vem da sessão |

Fontes de testes localizadas no Git: [TrifaseOrcamentoTest](../../tests/Unit/TrifaseOrcamentoTest.php), [TrifaseOrcamentoMysql](../../tests/Integration/TrifaseOrcamentoMysql.php), [portal-orcamento-autenticado.py](../../tests/e2e/portal-orcamento-autenticado.py), [orcamento-canais.cjs](../../tests/e2e/orcamento-canais.cjs), [orcamento-entrega-regularizacao.cjs](../../tests/e2e/orcamento-entrega-regularizacao.cjs). Associação por método/assert e execução ficam pendentes; estes casos são oráculos propostos derivados da implementação, não resultados PASS.

Fontes principais: [Mine.php](../../application/controllers/Mine.php), [Orcamento_publico.php](../../application/controllers/Orcamento_publico.php), [Trifase_orcamento_model.php](../../application/models/Trifase_orcamento_model.php). Próximo passo: documentar publicação, retirada, desconto, snapshot, comunicação, regularização e vínculos de faturamento com a mesma precisão, diretamente no código.
