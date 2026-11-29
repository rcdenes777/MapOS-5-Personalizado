# CAT-ROT — Catálogo de rotas e permissões estáticas

**Baseline:** `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`. Extração direta do código, não de documentação anterior. **Estado:** verificado estaticamente; não representa teste HTTP nem afirma que todas as ações estejam habilitadas. Origem: [permissions_map.php](../../application/config/permissions_map.php), [routes.php](../../application/config/routes.php), [routes_api.php](../../application/config/routes_api.php), [MY_Controller.php](../../application/core/MY_Controller.php).

## Contrato de acesso interno

O roteamento padrão é controller/método/argumentos; controller inicial `mapos`. O construtor de MY_Controller exige sessão logada, revalida usuário e grupo, verifica migrations pendentes e exigência 2FA, carrega configuração e aplica o mapa. Ausência de regra, regra falsa ou malformada não concede acesso. Comparação ignora caixa. O mapa é condição necessária, não suficiente: método, CSRF, flags, posse, permissões adicionais e estado são checados nos respectivos controllers/models.

**TODAS** significa conjunção; **QUALQUER** significa disjunção; usuário logado não significa acesso público. Métodos marcados bloqueados são auxiliares, não endpoints. A negação de permissão AJAX é JSON 403; navegação normal recebe aviso e redireciona. Migrations pendentes retornam 503 (exceto atualizarBanco). Não inferir verbo HTTP pelo nome de método.

## Matriz completa do mapa (26 controllers, 223 entradas)

| Controller/método | Regra da barreira inicial |
| --- | --- |
| `Trifase_cliente/gerenciar` | TODAS: vCliente, eCliente, vOs, vLancamento |
| `Trifase_cliente/gerar` | TODAS: vCliente, eCliente, vOs, vLancamento |
| `Trifase_cliente/revogar` | TODAS: vCliente, eCliente, vOs, vLancamento |
| `Trifase_estoque/produto` | vProduto |
| `Trifase_estoque/servico` | TODAS: vServico, vCustoInterno |
| `Trifase_estoque/os` | TODAS: vOs, vCustoInterno |
| `Trifase_cadastros/cliente` | vCliente |
| `Trifase_cadastros/modelo` | vOs |
| `Trifase_cadastros/unidade` | vOs |
| `Trifase_cadastros/catalogo` | vOs |
| `Trifase_retornos/trocar` | TODAS: vOs, eOs, vProduto, trocarGarantia |
| `Trifase_retornos/reembolsar` | TODAS: vOs, eOs, vLancamento, reembolsarGarantia |
| `Trifase_retornos/corrigirReembolso` | TODAS: vOs, eOs, vLancamento, reembolsarGarantia, estornarRecebimento |
| `Trifase_retornos/novo` | TODAS: vOs, aOs, eOs |
| `Trifase_retornos/visualizar` | vOs |
| `Trifase_retornos/avaliar` | TODAS: vOs, eOs |
| `Trifase_retornos/custo` | TODAS: vOs, eOs, vCustoInterno, eCustoInterno |
| `Trifase_retornos/corrigirCusto` | TODAS: vOs, eOs, vCustoInterno, eCustoInterno |
| `Trifase_atendimentos/andamento` | TODAS: vOs, eOs |
| `Trifase_atendimentos/conclusao` | TODAS: vOs, eOs |
| `Trifase_orcamentos/visualizar` | TODAS: vOs, vLancamento |
| `Trifase_orcamentos/prever_desconto` | TODAS: vOs, vLancamento, eOs, publicarOrcamento |
| `Trifase_orcamentos/negociar_desconto` | TODAS: vOs, vLancamento, eOs, publicarOrcamento |
| `Trifase_orcamentos/publicar` | TODAS: vOs, vLancamento, eOs, publicarOrcamento |
| `Trifase_orcamentos/regularizar_resposta` | TODAS: vOs, vLancamento, eOs, publicarOrcamento, regularizarOrcamento |
| `Trifase_orcamentos/registrar_resposta` | TODAS: vOs, vLancamento, eOs, publicarOrcamento |
| `Trifase_orcamentos/retirar` | TODAS: vOs, vLancamento, eOs, publicarOrcamento |
| `Trifase_equipamentos/modelos` | vOs |
| `Trifase_equipamentos/unidades` | vOs |
| `Trifase_equipamentos/unidadesCliente` | TODAS: vOs, aOs |
| `Trifase_equipamentos/visualizar` | vOs |
| `Trifase_equipamentos/vincular` | TODAS: vOs, eOs |
| `Trifase_equipamentos/corrigir` | TODAS: vOs, eOs |
| `Trifase_cancelamentos/retirar_item` | TODAS: vOs, eOs |
| `Trifase_cancelamentos/tecnica` | TODAS: vOs, eOs |
| `Trifase_cancelamentos/visualizar` | vOs |
| `Trifase_cancelamentos/solicitar` | TODAS: vOs, eOs |
| `Trifase_cancelamentos/retirar` | TODAS: vOs, eOs |
| `Trifase_cancelamentos/confirmar` | TODAS: vOs, eOs, vLancamento, eLancamento |
| `Trifase_entregas/registrar` | TODAS: vOs, registrarEntrega |
| `Trifase_entregas/cancelar` | TODAS: vOs, corrigirEntrega |
| `Trifase_entregas/comprovante` | vOs |
| `Trifase_financeiro/visualizar` | TODAS: vOs, vLancamento |
| `Trifase_financeiro/recibo` | TODAS: vOs, vLancamento |
| `Trifase_financeiro/formalizar` | TODAS: vOs, vLancamento, eOs, aLancamento |
| `Trifase_financeiro/receber` | TODAS: vOs, vLancamento, aLancamento |
| `Trifase_financeiro/estornar` | TODAS: vOs, vLancamento, estornarRecebimento |
| `Trifase_financeiro/retificar` | TODAS: vOs, vLancamento, retificarFinanceiroCancelado |
| `Trifase_financeiro/andamento` | TODAS: vOs, eOs |
| `Trifase_financeiro/tecnico` | TODAS: vOs, eOs |
| `Trifase_financeiro/conclusao` | TODAS: vOs, eOs |
| `Trifase_financeiro/conciliar` | TODAS: vOs, vLancamento, eOs, eLancamento |
| `Trifase/gerenciar` | TODAS: vOs, eOs |
| `Trifase/gerar` | TODAS: vOs, eOs |
| `Trifase/revogar` | TODAS: vOs, eOs |
| `Trifase/renovar` | TODAS: vOs, eOs |
| `Trifase/anexos` | TODAS: vOs, eOs |
| `Trifase/visibilidade` | TODAS: vOs, eOs |
| `Trifase/miniatura` | TODAS: vOs, eOs |
| `Trifase/video` | TODAS: vOs, eOs |
| `Arquivos/index` | vArquivo |
| `Arquivos/gerenciar` | vArquivo |
| `Arquivos/adicionar` | aArquivo |
| `Arquivos/editar` | eArquivo |
| `Arquivos/download` | vArquivo |
| `Arquivos/excluir` | dArquivo |
| `Auditoria/index` | cAuditoria |
| `Auditoria/clean` | cAuditoria |
| `Clientes/index` | vCliente |
| `Clientes/gerenciar` | vCliente |
| `Clientes/adicionar` | aCliente |
| `Clientes/cadastroRapido` | aCliente |
| `Clientes/editar` | eCliente |
| `Clientes/visualizar` | vCliente |
| `Clientes/excluir` | dCliente |
| `Componentes/index` | Qualquer usuário logado |
| `Cobrancas/index` | vCobranca |
| `Cobrancas/cobrancas` | vCobranca |
| `Cobrancas/visualizar` | vCobranca |
| `Cobrancas/enviarEmail` | eCobranca |
| `Cobrancas/adicionar` | aCobranca |
| `Cobrancas/atualizar` | eCobranca |
| `Cobrancas/confirmarPagamento` | eCobranca |
| `Cobrancas/cancelar` | eCobranca |
| `Cobrancas/excluir` | dCobranca |
| `Financeiro/receber` | vLancamento |
| `Financeiro/pagar` | vLancamento |
| `Financeiro/movimentacoes` | vLancamento |
| `Financeiro/ordens` | TODAS: vLancamento, vOs |
| `Financeiro/index` | vLancamento |
| `Financeiro/lancamentos` | vLancamento |
| `Financeiro/adicionar` | aLancamento |
| `Financeiro/editar` | eLancamento |
| `Financeiro/excluirLancamento` | dLancamento |
| `Financeiro/autoCompleteClienteFornecedor` | QUALQUER: vLancamento, aLancamento, eLancamento |
| `Garantias/index` | vGarantia |
| `Garantias/gerenciar` | vGarantia |
| `Garantias/visualizar` | vGarantia |
| `Garantias/imprimir` | vGarantia |
| `Garantias/imprimirGarantiaOs` | vGarantia |
| `Garantias/adicionar` | aGarantia |
| `Garantias/editar` | eGarantia |
| `Garantias/excluir` | dGarantia |
| `Mapos/index` | Qualquer usuário logado |
| `Mapos/minhaConta` | Qualquer usuário logado |
| `Mapos/alterarSenha` | Qualquer usuário logado |
| `Mapos/salvarTemaModo` | Qualquer usuário logado |
| `Mapos/salvarTemaCor` | Qualquer usuário logado |
| `Mapos/doisFatores` | Qualquer usuário logado |
| `Mapos/ativarDoisFatores` | Qualquer usuário logado |
| `Mapos/novosCodigosDoisFatores` | Qualquer usuário logado |
| `Mapos/desativarDoisFatores` | Qualquer usuário logado |
| `Mapos/pesquisar` | Qualquer usuário logado |
| `Mapos/buscaRapida` | Qualquer usuário logado |
| `Mapos/calendario` | vOs |
| `Mapos/uploadUserImage` | cUsuario |
| `Mapos/backup` | TODAS: cBackup, vCustoInterno |
| `Mapos/emitente` | cEmitente |
| `Mapos/emails` | cEmail |
| `Mapos/excluirEmail` | cEmail |
| `Mapos/configurar` | cSistema |
| `Mapos/atualizarBanco` | cSistema |
| `Mapos/atualizacao` | cSistema |
| `Mapos/atualizarMapos` | cSistema |
| `Os/index` | vOs |
| `Os/gerenciar` | vOs |
| `Os/visualizar` | vOs |
| `Os/imprimir` | vOs |
| `Os/imprimirTermica` | vOs |
| `Os/enviar_email` | eOs |
| `Os/downloadanexo` | vOs |
| `Os/anexo` | vOs |
| `Os/adicionar` | aOs |
| `Os/editar` | eOs |
| `Os/adicionarProduto` | eOs |
| `Os/excluirProduto` | eOs |
| `Os/descontoProduto` | eOs |
| `Os/descontoServico` | eOs |
| `Os/adicionarServico` | eOs |
| `Os/excluirServico` | eOs |
| `Os/anexar` | eOs |
| `Os/excluirAnexo` | eOs |
| `Os/adicionarDesconto` | eOs |
| `Os/faturar` | eOs |
| `Os/adicionarAnotacao` | eOs |
| `Os/excluirAnotacao` | eOs |
| `Os/excluir` | dOs |
| `Os/autoCompleteProduto` | QUALQUER: aOs, eOs |
| `Os/autoCompleteTermoGarantia` | QUALQUER: aOs, eOs |
| `Os/autoCompleteServico` | QUALQUER: aOs, eOs |
| `Os/autoCompleteProdutoSaida` | QUALQUER: aOs, eOs, aVenda, eVenda |
| `Os/autoCompleteCliente` | QUALQUER: aOs, eOs, rOs, aVenda, eVenda, rVenda |
| `Os/autoCompleteUsuario` | QUALQUER: aOs, eOs, rOs, aVenda, eVenda, rVenda |
| `Os/validarCPF` | Bloqueado pela URL |
| `Os/validarCNPJ` | Bloqueado pela URL |
| `Os/formatarChave` | Bloqueado pela URL |
| `Permissoes/index` | cPermissao |
| `Permissoes/gerenciar` | cPermissao |
| `Permissoes/adicionar` | cPermissao |
| `Permissoes/editar` | cPermissao |
| `Permissoes/desativar` | cPermissao |
| `Produtos/index` | vProduto |
| `Produtos/gerenciar` | vProduto |
| `Produtos/visualizar` | vProduto |
| `Produtos/adicionar` | aProduto |
| `Produtos/editar` | eProduto |
| `Produtos/atualizar_estoque` | eProduto |
| `Produtos/excluir` | dProduto |
| `Relatorios/index` | Qualquer usuário logado |
| `Relatorios/clientes` | rCliente |
| `Relatorios/clientesCustom` | rCliente |
| `Relatorios/clientesRapid` | rCliente |
| `Relatorios/produtos` | rProduto |
| `Relatorios/produtosRapid` | rProduto |
| `Relatorios/produtosRapidMin` | rProduto |
| `Relatorios/produtosCustom` | rProduto |
| `Relatorios/produtosEtiquetas` | rProduto |
| `Relatorios/sku` | TODAS: rVenda, rOs |
| `Relatorios/skuRapid` | TODAS: rVenda, rOs |
| `Relatorios/skuCustom` | TODAS: rVenda, rOs |
| `Relatorios/servicos` | rServico |
| `Relatorios/servicosCustom` | rServico |
| `Relatorios/servicosRapid` | rServico |
| `Relatorios/os` | TODAS: rOs, vLancamento |
| `Relatorios/osRapid` | TODAS: rOs, vLancamento |
| `Relatorios/osCustom` | TODAS: rOs, vLancamento |
| `Relatorios/financeiro` | rFinanceiro |
| `Relatorios/financeiroRapid` | rFinanceiro |
| `Relatorios/financeiroCustom` | rFinanceiro |
| `Relatorios/receitasBrutasMei` | rFinanceiro |
| `Relatorios/receitasBrutasRapid` | rFinanceiro |
| `Relatorios/receitasBrutasCustom` | rFinanceiro |
| `Relatorios/vendas` | rVenda |
| `Relatorios/vendasRapid` | rVenda |
| `Relatorios/vendasCustom` | rVenda |
| `Servicos/index` | vServico |
| `Servicos/gerenciar` | vServico |
| `Servicos/adicionar` | aServico |
| `Servicos/editar` | eServico |
| `Servicos/excluir` | dServico |
| `Usuarios/index` | cUsuario |
| `Usuarios/gerenciar` | cUsuario |
| `Usuarios/adicionar` | cUsuario |
| `Usuarios/editar` | cUsuario |
| `Usuarios/excluir` | cUsuario |
| `Usuarios/redefinirDoisFatores` | cUsuario |
| `Vendas/index` | vVenda |
| `Vendas/gerenciar` | vVenda |
| `Vendas/visualizar` | vVenda |
| `Vendas/imprimir` | vVenda |
| `Vendas/imprimirTermica` | vVenda |
| `Vendas/imprimirVendaOrcamento` | vVenda |
| `Vendas/adicionar` | aVenda |
| `Vendas/editar` | eVenda |
| `Vendas/adicionarProduto` | eVenda |
| `Vendas/excluirProduto` | eVenda |
| `Vendas/descontoProduto` | eVenda |
| `Vendas/adicionarDesconto` | eVenda |
| `Vendas/faturar` | eVenda |
| `Vendas/excluir` | dVenda |
| `Vendas/validarCPF` | Bloqueado pela URL |
| `Vendas/validarCNPJ` | Bloqueado pela URL |
| `Vendas/formatarChave` | Bloqueado pela URL |

## API v1 — 35 aliases declarados

`routes_api.php` é incluído somente quando `API_ENABLED` é verdadeiro. Os mapeamentos abaixo são aliases de URI, **não** autorização de métodos HTTP nem especificação de payload. A API e os controllers de login/cliente/público não devem ser considerados cobertos pelo mapa MY_Controller. Para cada contrato HTTP completo, conferir implementação e testes; ver fila de verificação.

| Padrão da URI | Destino |
| --- | --- |
| `api/v1` | `api/v1/ApiController/index` |
| `api/v1/audit` | `api/v1/ApiController/audit` |
| `api/v1/emitente` | `api/v1/ApiController/emitente` |
| `api/v1/calendario` | `api/v1/ApiController/calendario` |
| `api/v1/login` | `api/v1/UsuariosController/login` |
| `api/v1/refresh` | `api/v1/UsuariosController/refresh` |
| `api/v1/logout` | `api/v1/UsuariosController/logout` |
| `api/v1/conta` | `api/v1/UsuariosController/conta` |
| `api/v1/clientes` | `api/v1/ClientesController/index` |
| `api/v1/clientes/(:num)` | `api/v1/ClientesController/index/$1` |
| `api/v1/produtos` | `api/v1/ProdutosController/index` |
| `api/v1/produtos/(:num)` | `api/v1/ProdutosController/index/$1` |
| `api/v1/servicos` | `api/v1/ServicosController/index` |
| `api/v1/servicos/(:num)` | `api/v1/ServicosController/index/$1` |
| `api/v1/usuarios` | `api/v1/UsuariosController/index` |
| `api/v1/usuarios/(:num)` | `api/v1/UsuariosController/index/$1` |
| `api/v1/os` | `api/v1/OsController/index` |
| `api/v1/os/(:num)` | `api/v1/OsController/index/$1` |
| `api/v1/os/(:num)/produtos` | `api/v1/OsController/produtos/$1` |
| `api/v1/os/(:num)/produtos/(:num)` | `api/v1/OsController/produtos/$1/$2` |
| `api/v1/os/(:num)/servicos` | `api/v1/OsController/servicos/$1` |
| `api/v1/os/(:num)/servicos/(:num)` | `api/v1/OsController/servicos/$1/$2` |
| `api/v1/os/(:num)/anotacoes` | `api/v1/OsController/anotacoes/$1` |
| `api/v1/os/(:num)/anotacoes/(:num)` | `api/v1/OsController/anotacoes/$1/$2` |
| `api/v1/os/(:num)/anexos` | `api/v1/OsController/anexos/$1` |
| `api/v1/os/(:num)/anexos/(:num)` | `api/v1/OsController/anexos/$1/$2` |
| `api/v1/os/(:num)/desconto` | `api/v1/OsController/desconto/$1` |
| `api/v1/client` | `api/v1/client/ClientOsController/index` |
| `api/v1/client/auth` | `api/v1/client/ClientLoginController/login` |
| `api/v1/client/os` | `api/v1/client/ClientOsController/os` |
| `api/v1/client/os/(:num)` | `api/v1/client/ClientOsController/os/$1` |
| `api/v1/client/os/(:num)/anexos/(:num)` | `api/v1/client/ClientOsController/anexo/$1/$2` |
| `api/v1/client/compras` | `api/v1/client/ClientComprasController/index` |
| `api/v1/client/compras/(:num)` | `api/v1/client/ClientComprasController/index/$1` |
| `api/v1/client/cobrancas` | `api/v1/client/ClientCobrancasController/index` |

## Verificação e manutenção

O teste [PermissionsMapTest.php](../../tests/Unit/PermissionsMapTest.php) existe no baseline; os casos individuais e a execução devem ser associados ao catálogo de requisitos. Mudanças de mapa precisam de atualização deste inventário. A regra por rota não substitui validação de operação. Nenhuma chamada foi executada em produção para gerar esta matriz.

### SEM-REV S03 — denominadores e fallback
Recontagem no documento: 223 linhas do mapa interno e 35 aliases API; routes_api.php pinado contém 35 atribuições route. Mapa necessário, não suficiente; o dispatcher REST L754–866 usa método+verbo e, se ausente, fallback index_VERBO com nome original como argumento. Portanto combinações não listadas podem alcançar handler de índice; validar matriz de verbos/argumentos em lab e efeitos negativos antes de afirmar 405, 404 ou ausência de mutação. Separar mapa interno, login/cliente/público, API condicional, CSRF e autorização de objeto. ACH-030: validade administrativa em API não segue automaticamente revalidação do MY_Controller.
