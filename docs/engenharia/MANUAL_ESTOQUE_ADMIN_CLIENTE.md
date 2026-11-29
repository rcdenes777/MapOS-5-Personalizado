# UI-03 — Manual operacional: estoque, cadastros, administração e acesso do cliente

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC/INV, leitura das views e controllers, não manual homologado por execução. Complementa [UI-01](MANUAL_OPERACIONAL_UI.md) e [UI-02](MANUAL_OPERACOES_ESPECIALIZADAS.md). Capacidades ilustrativas derivadas do código, não grupos efetivamente concedidos. Não modificar dados, segredos, usuários, arquivos ou configurações de produção para documentar.

## 1. Estoque, custos e identidade de equipamentos

| ID | Entrada e ação | Campos, guardas e resultado |
|---|---|---|
| UI-041 | Produto → Estoque e movimentações | [estoque L6–24](../../application/views/trifase/estoque.php#L6-L24), [controller L19–45](../../application/controllers/Trifase_estoque.php#L19-L45): vProduto/eProduto; entrada compra exige vCustoInterno/eCustoInterno. Tipo entrada/saída/contagem, quantidade (saldo contado na contagem), custo unitário na compra, data 1900–hoje, motivo/referência, confirmação, esperado e operação. Atualiza saldo e histórico; custo de referência futuro, não repricing de OS. |
| UI-042 | Histórico de estoque | [estoque L27–58](../../application/views/trifase/estoque.php#L27-L58): filtros De/Até/tipo, navegação recentes/antigas em blocos de 50, custo condicionado. Histórico pode permanecer consultável mesmo com flag desativada; não inferir autorização para movimentar. |
| UI-043 | Serviço → Custo interno | [servico-custo](../../application/views/trifase/servico-custo.php), [controller L96–138](../../application/controllers/Trifase_estoque.php#L96-L138): vServico/vCustoInterno, edição também eServico/eCustoInterno; custo unitário, composição/motivo, confirmação, versão e histórico. Novos usos recebem referência nova; antigos preservados. |
| UI-044 | OS → Custos internos | [os-custos](../../application/views/trifase/os-custos.php), [controller L143–198](../../application/controllers/Trifase_estoque.php#L143-L198): vOs/vCustoInterno, edição também eOs/eCustoInterno; composição, custo desconhecido, peças consumidas/perdidas, linha, tipo, versão anterior, custo unitário real daquele uso, motivo e confirmação. Não é alteração de preço comercial. |
| UI-045 | Marcas e modelos | [catalogo](../../application/views/trifase/catalogo.php): buscar marca/modelo; abrir cadastro existente. [Trifase_cadastros L26–59](../../application/controllers/Trifase_cadastros.php#L26-L59) consulta vOs, flag/tabela. Não confundir catálogo de equipamentos com produtos comerciais. |
| UI-046 | Identificação atual de modelo/unidade | [cadastro L13–31](../../application/views/trifase/cadastro.php#L13-L31), [controller L62–94](../../application/controllers/Trifase_cadastros.php#L62-L94): eOs para editar, tipo de modelo, marca/modelo, selo/série/IMEI conforme entidade; versão, motivo, confirmação. Correções futuras preservam retratos anteriores; não transferem propriedade. |
| UI-047 | Correção vinculada à OS | [equipamento-correcao](../../application/views/trifase/equipamento-correcao.php): operação/versão, campos identificadores e entrada, motivo; salvar correção. Distinguir correção daquele atendimento de edição de catálogo; [contrato](EQUIPAMENTOS_CADASTROS.md) e guardas de estado. |
| UI-048 | Histórico da unidade | [equipamento-historico](../../application/views/trifase/equipamento-historico.php): identidade, atendimentos, links de origem/substituta/retorno, Nova OS desta unidade quando elegível e não substituída, links cadastro atual. |
| UI-049 | Ficha cliente → Classificação privada | [cadastro L9–19](../../application/views/trifase/cadastro.php#L9-L19): categoria e orientação até4000, motivo e versão; consulta vCliente e guarda específica para editar ([controller L62–94](../../application/controllers/Trifase_cadastros.php#L62-L94)). Não muda preços/permissões; promessa de privacidade exige verificação multicanal. |

Exemplo sintético: estoque inicial 10, saída manual 2, contagem física 7; registrar diferença motivada e conferir razão/saldo. Corrigir custo de uso histórico com referência sem mudar preço ou outro item. Não confundir custo desconhecido com zero. [Estoque e custos](ESTOQUE_CUSTOS.md), ACH-001/006/035.

## 2. Administração e manutenção

| ID | Tela | Operação e limites |
|---|---|---|
| UI-050 | [Configurações](../../application/views/mapos/configurar.php) | Nove seções previstas no mapa de ícones: geral, OS, vendas, financeiro, e-mail, pagamentos, API, link público, sistema; cada aba salva seu formulário e campos declarados, switches/listas/textos/status. Segredos têm campo password sem valor, placeholder de existente e vazio mantém. Não imprimir segredo. ACH-018. |
| UI-051 | Banco e versão | [configurar L85–105](../../application/views/mapos/configurar.php#L85-L105): modal atualizar banco POST, baixar backup se permitido, consultar versão oficial. Atualização oficial não é deploy autorizado do fork. [Operação e recuperação](TESTES_OPERACAO_RECUPERACAO.md), ACH-039/040. |
| UI-052 | [Emitente](../../application/views/mapos/emitente.php#L43-L104) | Empresa, razão social, CNPJ/CPF, inscrição estadual, telefone/e-mail, endereço, logo PNG/JPG/JPEG/BMP no seletor; cadastrar/salvar. E-mail é remetente; logo e texto afetam documentos. Validar tamanho/tipo pelo servidor; não usar identidade real no lab. |
| UI-053 | [Usuários](../../application/views/usuarios/formulario.php#L46-L133) | Nome, CPF/RG, contatos, e-mail/login, senha (edição vazia conforme regra), grupo, situação, acesso até e endereço. Restrições de administrador e delegabilidade no backend; não testar desativação real. ACH-005/030/037/038. |
| UI-054 | Redefinir 2FA de usuário | [usuarios L140–153](../../application/views/usuarios/formulario.php#L140-L153): estado ativo, botão/modal e POST com ID/CSRF se autorizado. Distinguir reset administrativo de desativação pelo próprio usuário. |
| UI-055 | [Grupos de permissão](../../application/views/permissoes/formulario.php#L41-L130) | Nome, ativo (protegido não desativa na UI), exigir 2FA, capacidades por módulo, relatórios e sistema, marcar/desmarcar todos. Não confiar em checkboxes desabilitados como segurança; impedir delegação indevida e preservar último admin conforme política. |
| UI-056 | [Minha conta do operador](../../application/views/mapos/minhaConta.php) | Foto (multipart), consultar dados, 2FA, alterar senha atual/nova/repetição. Ações e upload devem preservar recursos de outra conta, validar sessão e revogar conforme contrato. |
| UI-057 | [2FA pessoal](../../application/views/mapos/doisFatores.php) | Ativar com senha e código do app, consultar estado, guardar códigos de recuperação apresentados, gerar novos com senha, desativar quando permitido. Não capturar QR, códigos ou credenciais reais em documentação. |
| UI-058 | [Auditoria](../../application/views/auditoria/logs.php) | Usuário/ação/IP, intervalo, data/hora, filtrar, limpar mais de 30 dias com modal POST. Operação destrutiva exige autorização, fixture e preservação da retenção aprovada; não executar para demonstrar menu. |
| UI-059 | [Fila de e-mails](../../application/views/emails/emails.php) | Destinatário, assunto, coluna rotulada Criado em (date muda com transições), situação, filtro pending/sending/sent/failed, modal de exclusão. A promessa de não envio após remover não é garantida para item já carregado pelo worker; retorno do delete ignorado. Enfileirado não é entrega confirmada; fake SMTP/cron em lab, ACH-013/015. |
| UI-060 | [Arquivos administrativos](../../application/views/arquivos/formulario.php) | Nome, data, descrição, upload na criação, baixar/editar metadados. Separar documentos de anexos de OS e mídia pública; [armazenamento](ARQUIVOS_ARMAZENAMENTO.md), ACH-016. |
| UI-061 | [Termos de garantia](../../application/views/garantias/formulario.php) | Referência e texto, cadastrar/editar. Não confundir termo com prazo efetivo, decisão de retorno ou execução da garantia; orçamento publicado congela termo. |

[Administração](ADMINISTRACAO_OPERACOES.md), [identidades](CLIENTES_USUARIOS_PERMISSOES.md), [autenticação](AUTENTICACAO_SESSOES.md) e [rotas](CATALOGO_ROTAS.md) são contratos técnicos; os nomes de ações acima não concedem autorização por si.

## 3. Cliente autenticado — Mine

| ID | Tela | Operação e limites |
|---|---|---|
| UI-062 | [Início](../../application/views/conecte/painel.php) | OS em andamento, compras, cobranças, resumo financeiro quando disponível, últimas OS/compras. |
| UI-063 | [Minhas OS](../../application/views/conecte/os.php) | Lista, filtros, resumo financeiro, acesso à abertura; [adicionarOs](../../application/views/conecte/adicionarOs.php) equipamento/serviço, defeito, observações; cliente é o da sessão. Atribuição automática merece teste ACH-028; não permitir escolher técnico por parâmetro forjado. |
| UI-064 | [Detalhe OS](../../application/views/conecte/visualizar_os.php) | Dados, status, garantia, produtos/serviços, valores, observações/laudo atuais, orçamento publicado distinto, anexos autorizados e PIX quando disponível. [Mine L426–466](../../application/controllers/Mine.php#L426-L466) confere posse por osDoCliente, retorna dados vivos da OS; ACH-044: campo rotulado interno aparece na view. |
| UI-065 | Decisão autenticada | [visualizar_os L99–139](../../application/views/conecte/visualizar_os.php#L99-L139): versão publicada, retrato, decisão anterior; aprovar/recusar com confirmação e versão/operação. Autoria da sessão, não nome livre de operador; [contrato](ORCAMENTO_DECISAO.md). |
| UI-066 | Imprimir OS e compras | [Mine L529–546](../../application/controllers/Mine.php#L529-L546) exige cliente e OS própria; [imprimirOs](../../application/views/conecte/imprimirOs.php) inclui textos atuais, valores, PIX. [visualizar_compra](../../application/views/conecte/visualizar_compra.php) dados, observações, itens e impressão. Não presumir paridade entre detalhes, impressão e API; ACH-027/044. |
| UI-067 | [Cobranças](../../application/views/conecte/cobrancas.php) | Referência, vencimento, situação, total em centavos convertido para reais, link de pagamento/PDF quando disponível. Não gerar ou acessar gateway real para ensaio. |
| UI-068 | [Minha conta](../../application/views/conecte/conta.php) e [editar dados](../../application/views/conecte/editar_dados.php) | Dados pessoais, editar, senha atual quando exigida para alteração; cobranças e sair. Rever sessão anterior após alteração de credenciais, ACH-017. |

A posse da OS é verificada por [Mine L901–911](../../application/controllers/Mine.php#L901-L911), mas posse e autorização de cada campo são controles distintos.

## 4. Links públicos — duas capacidades distintas

| ID | Tela | Operação e limites |
|---|---|---|
| UI-069 | [Gerenciar link individual](../../application/views/trifase/gerenciar.php) | Link ativo, abrir/copiar manualmente/WhatsApp; gerar novo invalida anterior, renovar validade é outra ação, revogar; selecionar anexos por ID e salvar. Exige capacidade de operador e flag; não compartilhar link real. [Contrato](LINK_INDIVIDUAL.md). |
| UI-070 | [Acompanhar OS por link](../../application/views/trifase/publico.php) | Andamento, equipamento, arquivos compartilhados, projeções permitidas de orçamento/financeiro; acesso somente do escopo autorizado, não equivalência ao Mine. |
| UI-071 | [Gerenciar link agregado](../../application/views/trifase/cliente-gerenciar.php) | Link exclusivo cliente, copiar/abrir/WhatsApp; botão Renovar chama a mesma ação gerar, substitui token e invalida anterior; revogar. Distinto da renovação individual que mantém token. Quatro capacidades cumulativas vCliente/eCliente/vOs/vLancamento, conforme [portal](PORTAL_CLIENTE.md). |
| UI-072 | [Entrada por fragmento](../../application/views/trifase/cliente-publico-bootstrap.php) / [expirado](../../application/views/trifase/cliente-publico-expirado.php) | Troca por sessão cookie e URL limpa conforme contrato; erro/expiração sem conteúdo do cliente. Não reutilizar scripts de mídia obsoletos (QA-015). |
| UI-073 | [Portal agregado](../../application/views/trifase/cliente-publico.php) | Resumo, OS daquele cliente, andamento, pagamento/saldo quando disponível; detalhe com orçamento publicado (textos selecionados, subtotal, desconto, total, nomes de itens), mídia compartilhada. Não há formulário de decisão nesta view; não confundir com Mine/link individual. |

## 5. Cenários de homologação

| ID | Oráculo de interface e persistência |
|---|---|
| UI-T12 | Entrada/saída/contagem, custo de referência e correção de custo histórico, conflito de saldo/versão, permissão de custo isolada, histórico filtrado; saldo/razão e preço independente. |
| UI-T13 | Correção catálogo/unidade/OS e classificação cliente: preservar outros atendimentos e propriedade, motivo, replay, versão obsoleta, projeções externas sem dados privados. |
| UI-T14 | Configurar uma aba, segredo vazio, alterações concorrentes, perfil mínimo e ações bloqueadas; teste administrativo sem dados reais; não tratar backup baixado como restore. |
| UI-T15 | Operador e grupos sintéticos, 2FA pessoal/administrativo, sessão antiga, último administrador protegido, permissões de delegação; preservar credenciais de outra conta e não expor códigos. |
| UI-T16 | Fila, auditoria, documentos/termos, CRUD autorizado e negativo, artefato seguro, falhas fake, confirmação cancelada sem escrita, retenção aprovada. |
| UI-T17 | Duas contas cliente, próprio/alheio, decisão versão, impressão, anexos e textos privados (ACH-044), login/alteração de senha, filtros e mobile; comparar projeções com os dois links públicos. |
| UI-T18 | Gerar/renovar/revogar links por perfil, sessão e cookies, expiração, arquivos próprios/privados/alheios, erro/retry e navegação; nenhuma URL/token real em screenshots. |

Esses sete cenários refinam famílias existentes. A numeração UI-001–073 representa entradas/ações documentadas, não 73 telas nem cobertura integral das 197 views. Residual: mensagens exatas de todos os endpoints, captura desktop/mobile, testes de navegador, comparação visual e validação funcional. [Testes](TESTES_MELHORIAS.md). Não declarar operação homologada pela leitura de um formulário.

### SEM-REV S04 — correções de linguagem operacional
UI-059: separar remoção local, tentativa e entrega externa; date não é criação imutável, modal tem promessa excessiva (SEM-27). UI-071: renovação agregada é rotação por gerar, não método equivalente ao individual; comprovado em cliente-gerenciar.php. UI-055/057: política de 2FA e revogação por canal (ACH-030/055), não inferir garantia só pelo switch. UI-069–073 e Mine: escopos distintos e publicação compartilhada por OS, não compartilhar credenciais reais.
