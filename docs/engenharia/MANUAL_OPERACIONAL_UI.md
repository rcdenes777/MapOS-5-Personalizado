# UI-01 — Manual operacional por perfil: navegação, cadastro e OS

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. **V-SRC/INV, não manual homologado por navegador.** Derivado das views e controllers pinados; sem screenshots novos nem execução. Perfis abaixo são combinações exemplificativas de capacidades, não nomes de grupos cadastrados nem permissões reais. O [mapa](CATALOGO_ROTAS.md) e os contratos de domínio prevalecem sobre rótulos de botões.

## 1. Inventário visual

Árvore Git completa: 197 arquivos PHP em application/views, distribuídos em 22 diretórios. Inclui partials, componentes, emails, erros e impressões, portanto não são 197 telas distintas.

| Grupo | Arquivos | Função |
|---|---:|---|
| arquivos, auditoria, clientes, cobrancas | 2 / 1 / 4 / 3 | Documentos, logs, ficha cliente, cobranças |
| componentes, components | 1 / 22 | Catálogo de desenvolvimento e componentes reutilizáveis |
| conecte, emails, entrada, errors | 22 / 1 / 2 / 12 | Área autenticada cliente, fila, entrada, erros |
| financeiro, garantias, mapos, os | 2 / 5 / 10 / 24 | Lançamentos, termos, painel/admin, OS clássica |
| permissoes, produtos, relatorios, servicos | 2 / 3 / 12 / 2 | Grupos, catálogo, impressão, serviços |
| tema, trifase, usuarios, vendas | 5 / 50 / 2 / 10 | Shell, extensões, identidade, vendas |

[layout_helper L72–116](../../application/helpers/layout_helper.php#L72-L116) define menu; [L156–190](../../application/helpers/layout_helper.php#L156-L190) filtra rotas e filhos. [menu L29–89](../../application/views/tema/menu.php#L29-L89) renderiza navegação, pesquisa móvel e grupos; [L91–108](../../application/views/tema/menu.php#L91-L108) perfil e sair. Menu não é mecanismo de autorização suficiente: rota e comando revalidam principal, capacidade, recurso e estado. [Segurança](ARQUITETURA_SEGURANCA.md).

## 2. Perfis e destinos

| Perfil ilustrativo | Menu/caminho e operações |
|---|---|
| Recepção (vCliente/aCliente, vOs/aOs) | Cliente / Fornecedor → cadastro; Ordens de Serviço → Nova OS; seleção de cliente/técnico e equipamento conforme flags; sem presumir autorização financeira ou edição posterior. |
| Técnico (vOs/eOs) | Início → fila/OS → diagnóstico, peças/serviços conforme guarda de valores/estado, anotações, anexos, andamento/conclusão. A autorização técnica pode continuar após faturamento; não equivale a alterar preços. |
| Comercial (vOs/vLancamento/eOs/publicarOrcamento) | OS → orçamento → condições, publicação, negociação e resposta; regularização exige capacidade adicional. Compartilhamento de link individual exige vOs/eOs; agregado exige vCliente/eCliente/vOs/vLancamento. |
| Financeiro (vLancamento, capacidades de lançamento) | Financeiro das OS, Contas a receber/pagar, Movimentações, Cobranças online; formalizar exige também vOs/eOs/aLancamento; receber/estornar/retificar capacidades próprias. Custos internos separados. |
| Estoque (vProduto, capacidades de produto/custo) | Produtos → ficha, estoque e custos conforme módulo; vCustoInterno e eCustoInterno não equivalem a permissão comercial. |
| Entrega/garantia | Entrega exige vOs e registrarEntrega/corrigirEntrega conforme ato; retorno exige vOs/aOs/eOs; troca/reembolso exigem capacidades próprias e estoque/financeiro. |
| Administração | Configurações → Sistema, Usuários, Emitente, Permissões, Auditoria, E-mails, Backup conforme mapa; Backup exige cBackup e vCustoInterno. Sem assumir todo administrador tem todos os poderes. |
| Cliente autenticado | [conecte_helper L16–34](../../application/helpers/conecte_helper.php#L16-L34) cinco destinos: Início, Minhas OS, Compras, Cobranças, Conta. Tabbar móvel tem quatro (Cobranças não é item móvel). [Template](../../application/views/conecte/template.php). |
| Cliente por link | Link individual ou agregado; sem sessão de operador; acesso a conteúdo autorizado, não a notas internas; [portal](PORTAL_CLIENTE.md), [link](LINK_INDIVIDUAL.md), [decisão](ORCAMENTO_DECISAO.md). |

Permissões especializadas conferidas em [permissions_map L30–117](../../application/config/permissions_map.php#L30-L117). A tabela é guia de navegação, não matriz exaustiva de concessão. Ver [painel](PAINEL_OPERACIONAL.md) para filas e flags.

## 3. Recepção e cadastros

| ID | Tela/fluxo | Campos e ações observados |
|---|---|---|
| UI-001 | [Cliente / Fornecedor → Novo cliente](../../application/views/clientes/formulario.php#L35-L162) | Tipo cliente/fornecedor, CPF/CNPJ e buscar CNPJ, nome/razão social obrigatório, contato, telefone/celular/e-mail, senha, CEP/rua/número/complemento/bairro/cidade/UF. Cadastrar cliente ou salvar alterações. Não consultar serviço externo em lab; usar fake. Política de senha inicial ACH-004. |
| UI-002 | [Ficha cliente](../../application/views/clientes/visualizar.php#L60-L165) | Dados, OS, Vendas com contagens; link público do cliente condicionado a capacidades/flag; Área do cliente abre login com e-mail, não autenticação automática. Ações de ver/editar dependem de permissões; conteúdo das abas não segue a mesma guarda (ACH-042). |
| UI-003 | [Nova OS](../../application/views/os/formulario.php#L93-L238) | Selecionar cliente e técnico na lista (IDs ocultos); cadastro rápido se permitido, preservando dados da OS. Equipamento por módulo ou descrição; status, data inicial, previsão de entrega, garantia em dias (ajuda indica default90, faixa0–9999), termo opcional, defeito/observações/laudo. Criar OS; no móvel Mais opções agrupa campos; validar defaults no controller. |
| UI-004 | [Produto](../../application/views/produtos/formulario.php#L45-L138) | Descrição, unidade, preço venda e estoque obrigatórios; código de barras, entrada/saída; preço compra/lucro conforme capacidade, estoque mínimo. Com razão especializada, não assumir edição livre de saldo. |
| UI-005 | [Serviço](../../application/views/servicos/formulario.php#L28-L69) | Nome/preço obrigatórios, descrição, cadastro/salvar; link de custo/histórico condicionado. |
| UI-006 | [Nova venda](../../application/views/vendas/formulario.php#L85-L166) | Cliente/vendedor na lista, status, data venda obrigatórios, garantia e observações; criar venda e ir à ficha de produtos/faturamento. |
| UI-007 | [Novo lançamento](../../application/views/financeiro/formulario.php#L56-L219) | Tipo, descrição/referência, cliente/fornecedor, valor e vencimento obrigatórios; desconto, observações; recebido/pago habilita data/forma; parcelamento/entrada conforme criação. Ver [financeiro nativo](FINANCEIRO_NATIVO.md), não editar projeção especializada por esse caminho. |

Campos marcados obrigatórios refletem UI, não garantem validação backend. Exemplo fictício: cliente de laboratório A, equipamento Fonte de bancada, defeito Não liga, técnico sintético, previsão futura, serviço diagnóstico. Nenhum dado real ou ID produtivo. [Contratos de cadastro](CLIENTES_USUARIOS_PERMISSOES.md), [OS](ORDENS_SERVICO.md), [itens](ITENS_CATALOGO.md), [vendas](VENDAS.md).

## 4. Ficha da OS — duas apresentações

[Os::visualizar L571–615](../../application/controllers/Os.php#L571-L615) exige vOs, ID numérico existente; aba allow-list, clássico por padrão, piloto se flag e aba resumo e apresentacao diferente de classica. [L786–795](../../application/controllers/Os.php#L786-L795) calcula editar, editar_tecnico, ver_financeiro, faturar, excluir, cobrar, ver_cobranca/ver_cliente. [L804–835](../../application/controllers/Os.php#L804-L835) re-renderiza partials após mutação, inclui peças/serviços/arquivo/orçamento piloto quando aplicável.

| Elemento | Clássico | Piloto |
|---|---|---|
| Navegação | [6 abas](../../application/views/os/partes/abas.php#L13-L26): Resumo, Produtos, Serviços, Anexos, Anotações, Histórico; ?aba= | [L7–34](../../application/views/trifase/os.php#L7-L34): Anexos, Histórico, Atendimento, compartilhamento e entrega condicionais; ?secao= e âncora; peças/serviços fora das abas |
| Cabeçalho/ações | [L62–111](../../application/views/os/visualizar.php#L62-L111): editar técnico, financeiro, faturar, imprimir/cupom/garantia, WhatsApp, e-mail, cobrar/excluir condicionais | [L47–105](../../application/views/trifase/os.php#L47-L105): Imprimir OS, atalhos, andamento, previsão, técnico, entrega/cancelamento/decisão quando disponíveis |
| Equipamento | Resumo, editar formulário | [L108–146](../../application/views/trifase/os.php#L108-L146): identidade, relato/laudo, retorno e histórico; edição conforme capacidade |
| Itens | [L146–155](../../application/views/os/visualizar.php#L146-L155) aba e formulário se editável | [L150–162](../../application/views/trifase/os.php#L150-L162) Adicionar peça/serviço em details, mesmos partials de formulário |
| Anexos | Aba e upload; abrir/baixar/excluir conforme guarda | [L165–178](../../application/views/trifase/os.php#L165-L178) upload técnico, anexos de origem, publicação integrada; [partial](../../application/views/os/partes/anexos.php) detecta arquivo ausente, evita link quebrado, separa leitura/exclusão/publicação |
| Notas/histórico | Abas separadas | [os-anotacoes-historico](../../application/views/trifase/os-anotacoes-historico.php): nota interna obrigatória até200, autor/data e histórico juntos |
| Compartilhamento | [gerenciar](../../application/views/trifase/gerenciar.php#L7-L65) gera/renova/revoga link e seleciona anexos autorizados | [L181–228](../../application/views/trifase/os.php#L181-L228) orçamento/link, copiar, WhatsApp, revogar; link antigo irrecuperável exige revogar/gerar outro |
| Atendimento | Resumo/atalhos especializados | [L230–258](../../application/views/trifase/os.php#L230-L258) entrega, cancelamento, garantia, contato, custos condicionais |

Não confundir disponibilidade de aba com permissão de alteração. [Trifase.php L10–24](../../application/controllers/Trifase.php#L10-L24) exige vOs/eOs, inclusive para administrar publicação. [Cancelamento](CANCELAMENTO_OS.md), [financeiro](FINANCEIRO_OS.md), [atendimento](ATENDIMENTO_ENTREGA.md). Não enviar mensagens, gerar cobrança real ou excluir registros para produzir manual.

## 5. Checklist para homologação de manual

| ID | Evidência esperada no laboratório |
|---|---|
| UI-T01 | Entrar por perfil mínimo, conferir menu e URL direta; cada negativa sem mutação. |
| UI-T02 | Cliente novo, cadastro rápido, Nova OS com equipamento identificado e livre, campos, validações, confirmação e persistência. Desktop 1280 e mobile 390/320, manter formulário após cadastro rápido. |
| UI-T03 | Mesma OS clássica/piloto, seção padrão, links diretos, ações positivas/negadas por estado, anexos privados e notas internas, preço/custo separados, ficha cliente restrita (ACH-042). |
| UI-T04 | Orçamento/financeiro/entrega/cancelamento/garantia por perfis com estado real, incluindo retorno à lista/fila e mensagens; sem serviço externo real. |
| UI-T05 | Cliente autenticado, link individual e agregado, duas identidades sintéticas, mídia autorizada, revogação e expiração; sem dados reais nos prints. |

Cada screenshot deve registrar SHA, flag, perfil (capacidades), viewport, URL sanitizada, fixture, ação, resultado e assert de DOM/persistência. Capturas não substituem oráculos de estado, segurança ou aritmética. Manual em elaboração: [UI-02: formulários e operações especializadas](MANUAL_OPERACOES_ESPECIALIZADAS.md) complementa este recorte; [UI-03](MANUAL_ESTOQUE_ADMIN_CLIENTE.md) cobre estoque/catálogo, administração e cliente; faltam mensagens completas e imagens em execução. [Testes de interface](TESTES_RELATORIOS_INTERFACE.md).

### SEM-REV S04 — leitura de interface
Inventário de views inclui partials/documentos, não 197 telas; IDs UI representam ações. Permissão de menu/aba não autoriza comando, perfil ilustrativo não é ACL real. Ficha cliente e texto interno exigem testes de projeção (ACH-042/044), incluindo clássico/piloto e acesso direto; não afirmar que todos links exibem ou ocultam as mesmas informações. Capturas e mensagens completas pendentes.
