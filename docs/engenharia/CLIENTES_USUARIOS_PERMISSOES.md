# MOD-CLI / MOD-USR / MOD-PER — Cadastros, identidades e autorização administrativa

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: leitura dos caminhos indicados, não homologação HTTP. [Estrutura física](banco/README.md). Distinguir cliente cadastrado, cliente autenticado, operador e grupo de permissões.

## Clientes e fornecedores

Fontes: [Clientes controller](../../application/controllers/Clientes.php#L138-L214), [helper](../../application/helpers/clientes_helper.php#L26-L49), [model](../../application/models/Clientes_model.php), [proteção de histórico](../../application/helpers/trifase_cadastro_helper.php#L25-L53).

| ID | Comportamento e critério de aceite |
|---|---|
| CLI-001 | Formulário usa whitelist de nome, contato, documento, telefones, email e endereço; trim; UF válida em maiúsculas ou vazia; fornecedor booleano. |
| CLI-002 | Pessoa física deriva do comprimento 11 após remover caracteres não alfanuméricos do documento. Isso não é por si só validação de CPF/CNPJ. Validação anterior é feita pelo grupo clientes. |
| CLI-003 | Email não vazio de outro cliente é recusado pelo controller, excetuando o ID em edição. Não alegar unicidade concorrente sem constraint e teste. |
| CLI-004 | Novo registro recebe dataCadastro de hoje. Senha informada vira password_hash; edição sem senha preserva. No cadastro sem senha, helper usa documento normalizado quando presente ou valor aleatório quando ausente. Não reproduzir senhas ou dados de clientes. |
| CLI-005 | Cadastro rápido POST exige aCliente, ignora senha enviada, reutiliza validação/salvamento e retorna 201 com result/message/cliente(id string,valor nome,detalhe documento+telefone). Erros 403,405,422. |
| CLI-006 | Edição da senha via model incrementa token_versao para invalidar access tokens da API; demais formas de sessão precisam de auditoria própria. |
| CLI-007 | Classificação interna é registrada em eventos separados; permite vCliente e (eCliente ou vLancamento+eLancamento). Não é campo da linha clientes. |
| CLI-008 | Exclusão com dependências trava cliente e recusa histórico protegido mesmo se feature flag desligada. Bloqueios incluem classificação, unidades físicas, lançamentos, cobranças, equipamentos antigos e históricos especializados por OS; consultar lista exata do helper. |
| CLI-009 | Quando exclusão permitida, OS travadas por ID crescente; revalidar posse, histórico; remover publicações, anexos, itens e vínculos de equipamento antes da OS. Remover itens de vendas, vendas e slot agregado do cliente. Uma transação externa, rollback em falha; efeito no armazenamento de arquivos e concorrência devem ser testados. |

A presença de vínculo protegido é suficiente para recusa; não tratar ausência de bloqueios do helper como autorização irrestrita, pois FK e operações subsequentes ainda podem recusar. A senha inicial baseada em documento é comportamento legado observado, **não recomendação** para MapOS 7; ver [achados](ACHADOS_REVISAO.md).

## Operadores

Fontes: [Usuarios controller](../../application/controllers/Usuarios.php), [helper](../../application/helpers/usuarios_helper.php), [model](../../application/models/Usuarios_model.php).

| ID | Regra |
|---|---|
| USR-001 | Novo usuário exige senha com mínimo 8 caracteres; edição vazia mantém hash. CPF normalizado para máscara quando 11 dígitos, email lowercase, UF válida ou vazia; situação 0/1 e grupo positivo; expiração opcional com data válida. |
| USR-002 | CPF de outro usuário recusado pelo controller. ID da edição vem da URL, não de campo POST. Grupo deve existir e estar ativo, exceto grupo atual inativo mantido na edição. |
| USR-003 | ID 1 é administrador principal: somente ele próprio pode editar seus dados. ID 1 e operador logado não podem ser desativados/excluídos. Operador não troca próprio grupo. |
| USR-004 | Para editar/excluir/resetar 2FA de outro usuário, exigir delegabilidade do grupo-alvo. Para alterar grupo, exigir delegabilidade do novo grupo. Não confundir ter cUsuario com conceder qualquer privilégio. |
| USR-005 | Excluir POST, ID existente e sem referências a OS/vendas/lançamentos/garantias, além das proteções acima; model remove códigos de recuperação antes da exclusão. Não afirmar que todos os vínculos novos estão enumerados por referencias(). |
| USR-006 | Alteração de senha ou desativação revoga refresh tokens e incrementa versão de access token. Troca de senha incrementa sessao_versao para painel; ao trocar própria senha, controller atualiza versão da sessão atual. |
| USR-007 | Redefinir 2FA exige POST, autorização sobre alvo; model limpa segredo/ativação/último passo e exclui códigos em transação. Se grupo exige 2FA, próximo acesso deve seguir fluxo de ativação. |

O helper de remoção protege ID 1 especificamente. Não extrapolar para regra universal de último administrador, nem afirmar que expiração do administrador é proibida sem fonte e teste específico.

## Grupos e permissões

Fontes: [Permissoes controller](../../application/controllers/Permissoes.php), [helper de códigos](../../application/helpers/usuarios_helper.php#L22-L175), [Permission](../../application/libraries/Permission.php), [MY_Controller](../../application/core/MY_Controller.php#L314-L337), [mapa central](CATALOGO_ROTAS.md).

- Matriz CRUD (v/a/e/d) por Cliente, Produto, Servico, Os, Venda, Garantia, Arquivo, Lancamento, Cobranca; relatórios e sistema com códigos explícitos. Seleção de a/e/d implica v no formulário do servidor.
- Grava mapa JSON 0/1 de códigos conhecidos; leitura tolera formato legado serializado. Grupo inativo não concede ações. A biblioteca consulta banco e mantém cache na instância.
- Novo grupo nasce ativo, nome não vazio até 80 caracteres; data de criação registrada. Ao editar, checkbox de situação decide; exigir_2fa persistido se coluna disponível.
- Grupo Administrador (ID 1) e grupo do logado não podem ser desativados nem perder cUsuario/cPermissao no formulário. Editar grupo exige delegabilidade do grupo anterior e conjunto novo. A função delegacaoPermitida admite administrador ou subconjunto das permissões do operador.
- A ação desativar separada protege os dois IDs, mas não chama a mesma verificação de delegabilidade de editar. Registrado como divergência de autorização a testar, não como exploração comprovada. Ver ACH-005.

## Sessões e 2FA — persistência

[Mapos_model::estadoDaSessao](../../application/models/Mapos_model.php#L88-L113) lê situação, expiração, grupo, ativação 2FA e versão da sessão. [API](API_V1.md) usa token_versao separada. [Mapos_model::ativarTotp/desativarTotp](../../application/models/Mapos_model.php#L459-L485) grava segredo cifrado, instante de ativação e passo; substitui hashes de recuperação. registrarPassoTotp só atualiza se NULL ou passo novo maior; usarCodigoDeRecuperacao exige usado_em IS NULL e uma linha afetada. Não registrar códigos/segredos em logs, capturas ou documentação.

## Rastreabilidade e pendências

Testes localizados: [ClientesFormularioTest](../../tests/Unit/ClientesFormularioTest.php), [ClientesCadastroRapidoTest](../../tests/Unit/ClientesCadastroRapidoTest.php), [ClientesExclusaoAtomicaTest](../../tests/Unit/ClientesExclusaoAtomicaTest.php), [ClientesExclusaoApiTest](../../tests/Unit/ClientesExclusaoApiTest.php), [UsuariosPermissoesTest](../../tests/Unit/UsuariosPermissoesTest.php), [PermissionTest](../../tests/Unit/PermissionTest.php), [PermissionsMapTest](../../tests/Unit/PermissionsMapTest.php). O teste de cliente documenta a política de senha existente, não prova que seja segura. Testar corrida de exclusão/alteração e autorização entre grupos, expiração/admin, recuperação 2FA e revogação das sessões em todos os canais. Nenhum teste executado nesta etapa.

### Complemento: ficha do cliente e autorização de projeção

[Manual UI-002](MANUAL_OPERACIONAL_UI.md) e ACH-042: visualizar exige vCliente; abas de OS e vendas consultam e exibem dados/contagens enquanto vOs/vVenda limitam ações. Confirmar política de resumo histórico e valores com teste HTTP de capacidades isoladas antes de corrigir. Nenhuma alteração funcional.

### Complemento SEM-REV S02B — versões e desafios

USR-006 protege sessões já emitidas; não garante invalidação de prova parcial de senha. ACH-055: desafio web pendente guarda email, não identidade/versão; uma troca de senha entre etapas pode gerar sessão na versão nova. Separar verificação do principal, da credencial e do fator; preservar revalidação de grupo/expiração e proteção de ID 1 específica. CLI-006 incrementa token_versao API; não confundir com Mine ou capacidades públicas. Não transportar senhas iniciais por documento (ACH-004) como requisito futuro.
