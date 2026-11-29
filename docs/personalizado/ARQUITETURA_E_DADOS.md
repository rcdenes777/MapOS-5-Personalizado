# Arquitetura, módulos e dados

Base de leitura: `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`. Este é um mapa de navegação do código, não um dicionário exaustivo de colunas nem uma especificação de API nova.

## 1. Arquitetura

O MapOS 5 Personalizado é um fork do MapOS 5, em PHP 8.5 e CodeIgniter 3.1.13. O banco de referência da implantação HGT016 é MySQL 8.4. A interface usa Tailwind CSS 4, JavaScript modular e bibliotecas locais; Composer gerencia PHP em `application/vendor`, Node 22+ gerencia apenas desenvolvimento/build de assets. Não confundir com o projeto separado em Laravel.

```text
Navegador (painel / cliente autenticado / público)
        |
Nginx / index.php / CodeIgniter
        |
Controllers (sessão, autorização, validação, resposta)
        |
Models e libraries (regras, transações, travas)
        |                    |
MySQL (dados e eventos)   Armazenamento privado (anexos)
        |
Views/helpers + assets compilados (apresentação)
```

O túnel/proxy público é parte da implantação, não do domínio. O listener público deve expor somente as rotas necessárias. A arquitetura não exige um novo serviço para cada módulo.

## 2. Onde procurar

| Área | Entradas principais | Regras / persistência |
| --- | --- | --- |
| OS e painel | `Os.php`, `Mapos.php` | `Os_model.php`, `Trifase_painel_model.php` |
| Cadastro / unidade | `Trifase_cadastros.php`, `Trifase_equipamentos.php` | `Trifase_cadastro_model.php`, `Trifase_equipamento_model.php` |
| Andamento | `Trifase_atendimentos.php` | `Trifase_atendimento_model.php`, `Trifase_os_lock.php` |
| Orçamento | `Trifase_orcamentos.php`, `Orcamento_publico.php`, `Mine.php` | `Trifase_orcamento_model.php` |
| Financeiro | `Trifase_financeiro.php`, `Financeiro.php` | `Trifase_financeiro_model.php`, `Financeiro_model.php` |
| Estoque | `Trifase_estoque.php`, `Produtos.php` | `Trifase_estoque_model.php`, `Produtos_model.php` |
| Entregas / cancelamento | `Trifase_entregas.php`, `Trifase_cancelamentos.php` | `Trifase_entrega_model.php`, `Trifase_cancelamento_model.php` |
| Retornos / garantia | `Trifase_retornos.php`, `Garantias.php` | `Trifase_retorno_model.php`, `Trifase_garantia_model.php` |
| Portal agregado | `Trifase_cliente.php`, `Publico_cliente.php` | `Trifase_cliente_publico_model.php`, `Portal_cliente_sessao.php` |
| Portal individual / anexos | `Publico.php`, `Mine.php` | `Trifase_publico_model.php`, `Trifase_token.php` |
| Administração e autenticação | `Login.php`, `Usuarios.php`, `Permissoes.php` | `Usuarios_model.php`, `Permissoes_model.php`, `Audit_model.php` |

Diretórios: [controllers](../../application/controllers/), [models](../../application/models/), [libraries](../../application/libraries/), [helpers](../../application/helpers/), [views](../../application/views/), [config](../../application/config/). A tabela aponta entradas principais, não todos os caminhos de chamada.

## 3. Dados e migrations

A base nativa contém clientes, usuários, OS, itens, produtos, serviços, lançamentos e anexos. As extensões Trifase adicionam registros e projeções preservando o domínio original. Relação conceitual: cliente possui OS; OS possui itens, anexos, versões de orçamento e eventos; unidade física pertence ao cliente e pode aparecer em atendimentos distintos. A obrigação financeira e a retirada possuem registros próprios.

| Grupo | Referências verificadas |
| --- | --- |
| Orçamento | `trifase_orcamento_versoes`, `trifase_orcamento_eventos`, `trifase_orcamento_estado` |
| Financeiro | `trifase_financeiro_obrigacoes`, `trifase_financeiro_eventos`, `trifase_financeiro_projecoes` |
| Equipamentos | `trifase_equipamento_modelos`, `trifase_equipamentos`, `trifase_os_equipamentos` |
| Entregas | `trifase_entregas_eventos`, `trifase_entregas_estado` |
| Retornos | `trifase_garantia_retornos`, `trifase_garantia_eventos` |
| Atendimento | `trifase_atendimentos` |
| Estoque / custos | `trifase_estoque_eventos`, `trifase_os_custos`, `trifase_servico_custos` |
| Cancelamento | `trifase_cancelamentos` |
| Portal agregado | `trifase_cliente_publico_links` |

Fonte do esquema: [application/database/migrations](../../application/database/migrations/) e [banco.sql](../../banco.sql) para a base inicial. Não editar `banco.sql` para atualizar instalações existentes. Criar migration timestamp, aplicar pelo mecanismo normal e verificar a versão registrada em `migrations`. `migration_auto_latest=false`; não presumir atualização automática.

A migration `20261128020000_trifase_orcamento_ator` acrescenta `ator_tipo VARCHAR(20) NULL`, `ator_cliente_id INT NULL` e, em mysqli, FK `tf_orc_ator_cliente` para `clientes.idClientes` com RESTRICT de atualização/exclusão. Não preencher retroativamente autoria desconhecida. A release foi verificada com o esquema nessa versão; não executar down destrutivo para rollback.

Não há aqui dump de produção, credenciais, exemplos com dados reais ou garantia de que todos os índices estejam descritos. Para consultar colunas/índices e FKs reais, comparar migrations e metadados do banco isolado do mesmo motor.

## 4. Fronteiras do portal

| Canal | Entrada / autorização |
| --- | --- |
| Painel interno | Sessão de equipe, permissões de ação e de objeto |
| Cliente autenticado | `Mine`, sessão do cliente e posse da OS |
| OS individual pública | `Publico` / `Orcamento_publico`, capacidade vinculada à OS |
| Agregado público | `Publico_cliente`, fragmento trocado por cookie de sessão separado |

Fluxo agregado atual: `GET /publico_cliente/` entrega bootstrap → JavaScript externo remove fragmento → `POST /publico_cliente/sessao` com proteção CSRF/origem → cookie assinado e redirecionamento limpo → GET/HEAD de `painel`, `os/<id>` e mídia por IDs. A raiz aceita um novo fragmento mesmo com cookie prévio, para evitar sessão do cliente errado. Token antigo no path resulta em 410. A sessão é limitada a uma hora ou à validade remanescente do link, o que for menor, e revalida token atual em cada solicitação. Não é uma sessão de cliente autenticado.

O helper [trifase_portal_cliente_helper.php](../../application/helpers/trifase_portal_cliente_helper.php) compartilha apresentação/filtros; a sessão [Portal_cliente_sessao.php](../../application/libraries/Portal_cliente_sessao.php) trata o transporte. O bootstrap vive em [portal-cliente-bootstrap.js](../../assets/js/modules/trifase/portal-cliente-bootstrap.js). Consulte [contrato detalhado](../trifase/ACEITE_HGT016_TRANSPORTE.md).

## 5. Interface, API e integrações

Use [DESIGN.md](../../DESIGN.md) e [AGENTS.md](../../AGENTS.md) como guias de implementação. Tokens em `assets/src/tokens.css`, fontes de CSS em `assets/src`, gerados em `assets/dist`, módulos em `assets/js/modules`. Não duplicar estilos/JS nem pôr regras financeiras no navegador. Escapar conteúdo não confiável, preservar acessibilidade, desktop, mobile e impressão.

A API existente está em [controllers/api/v1](../../application/controllers/api/v1/); autenticação documentada em [api-autenticacao.md](../api-autenticacao.md). `API_ENABLED` controla disponibilidade; não assumir API ativa, nem paridade automática com operações especializadas do painel. Preservar verificações de integridade e testar os caminhos realmente habilitados. Integrações de cobrança dependem da configuração; a presença de uma biblioteca no Composer não comprova uso em produção.

## 6. Desenvolvimento e decisões

Começar pelo contrato funcional e pela regra compartilhada, definir negativo/positivo e efeito concorrente antes de alterar. Não criar novos serviços, tabelas ou dependências apenas para reproduzir comportamento existente. Decisões de arquitetura importantes devem registrar contexto, alternativas, decisão, consequência e validação. Histórico de implementação permanece em [docs/trifase](../trifase/); situação atual em [RELEASES.md](RELEASES.md). Para testes e release, ver [HOMOLOGACAO.md](HOMOLOGACAO.md) e [OPERACAO.md](OPERACAO.md).
