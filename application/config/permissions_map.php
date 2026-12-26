<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Mapa de permissões das rotas do painel
| -------------------------------------------------------------------------
|
| Todo controller que estende MY_Controller passa por este mapa antes de o
| método rodar. Método público que não está aqui é negado, então criar uma
| rota nova exige declarar quem pode acessá-la.
|
| Chaves: nome do controller => nome do método, como aparecem no código. A
| comparação ignora maiúsculas e minúsculas, do mesmo jeito que o roteador do
| CodeIgniter.
|
| Valores aceitos:
|
|   'vCliente'                       exige essa permissão
|   ['aOs', 'eOs']                   exige qualquer uma das permissões
|   ['todas' => ['rVenda', 'rOs']]   exige todas as permissões
|   '*'                              qualquer usuário logado
|   false                            não é rota: método público usado só
|                                    internamente, negado quando chamado
|                                    pela URL
|
| As checagens dentro de cada método continuam no lugar. Este mapa é a
| primeira barreira, não a única. tests/Unit/PermissionsMapTest.php confere
| que todo método público está mapeado e que a regra daqui bate com a
| checagem que o método já faz.
*/

$config['permissions_map'] = [
    'Trifase_cliente' => [
        'gerenciar' => ['todas' => ['vCliente', 'eCliente', 'vOs', 'vLancamento']],
        'gerar' => ['todas' => ['vCliente', 'eCliente', 'vOs', 'vLancamento']],
        'revogar' => ['todas' => ['vCliente', 'eCliente', 'vOs', 'vLancamento']],
    ],
    'Trifase_estoque' => [
        'produto' => 'vProduto',
        'servico' => ['todas' => ['vServico', 'vCustoInterno']],
        'os' => ['todas' => ['vOs', 'vCustoInterno']],
    ],
    'Trifase_cadastros' => [
        'cliente' => 'vCliente',
        'modelo' => 'vOs',
        'unidade' => 'vOs',
        'catalogo' => 'vOs',
        'novo' => ['todas' => ['vOs', 'eOs']],
        'codigo' => ['todas' => ['vOs', 'eOs']],
        'tipos' => ['todas' => ['vOs', 'cSistema']],
        'tecnico' => ['todas' => ['vOs', 'eOs']],
        'campos' => 'vOs',
        'categorias' => 'vOs',
        'tiposDaCategoria' => 'vOs',
        'categoriaRapida' => ['todas' => ['vOs', 'cSistema']],
        'tipoRapido' => ['todas' => ['vOs', 'cSistema']],
        'informacoes' => 'vOs',
        'informacoesParaEdicao' => ['todas' => ['vOs', 'eOs']],
        'editarPelaOs' => ['todas' => ['vOs', 'eOs']],
    ],
    'Trifase_retornos' => [
        'trocar' => ['todas' => ['vOs', 'eOs', 'vProduto', 'trocarGarantia']],
        'reembolsar' => ['todas' => ['vOs', 'eOs', 'vLancamento', 'reembolsarGarantia']],
        'corrigirReembolso' => ['todas' => ['vOs', 'eOs', 'vLancamento', 'reembolsarGarantia', 'estornarRecebimento']],
        'novo' => ['todas' => ['vOs', 'aOs', 'eOs']],
        'visualizar' => 'vOs',
        'avaliar' => ['todas' => ['vOs', 'eOs']],
        'custo' => ['todas' => ['vOs', 'eOs', 'vCustoInterno', 'eCustoInterno']],
        'corrigirCusto' => ['todas' => ['vOs', 'eOs', 'vCustoInterno', 'eCustoInterno']],
    ],
    'Trifase_atendimentos' => [
        'andamento' => ['todas' => ['vOs', 'eOs']],
        'conclusao' => ['todas' => ['vOs', 'eOs']],
    ],
    'Trifase_orcamentos' => [
        'visualizar' => ['todas' => ['vOs', 'vLancamento']],
        'prever_desconto' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'publicarOrcamento']],
        'negociar_desconto' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'publicarOrcamento']],
        'publicar' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'publicarOrcamento']],
        'regularizar_resposta' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'publicarOrcamento', 'regularizarOrcamento']],
        'registrar_resposta' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'publicarOrcamento']],
        'retirar' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'publicarOrcamento']],
    ],
    // Extensão Trifase: exige leitura e edição, inclusive em OS já faturada.
    'Trifase_equipamentos' => [
        'modelos' => 'vOs',
        'unidades' => 'vOs',
        'unidadesCliente' => ['todas' => ['vOs', 'aOs']],
        'visualizar' => 'vOs',
        'vincular' => ['todas' => ['vOs', 'eOs']],
        'corrigir' => ['todas' => ['vOs', 'eOs']],
        'atualizarReferencia' => ['todas' => ['vOs', 'eOs']],
    ],
    'Trifase_cancelamentos' => [
        'retirar_item' => ['todas' => ['vOs', 'eOs']],
        'tecnica' => ['todas' => ['vOs', 'eOs']],
        'visualizar' => 'vOs',
        'solicitar' => ['todas' => ['vOs', 'eOs']],
        'retirar' => ['todas' => ['vOs', 'eOs']],
        'confirmar' => ['todas' => ['vOs', 'eOs', 'vLancamento', 'eLancamento']],
    ],
    'Trifase_entregas' => [
        'registrar' => ['todas' => ['vOs', 'registrarEntrega']],
        'cancelar' => ['todas' => ['vOs', 'corrigirEntrega']],
        'comprovante' => 'vOs',
    ],
    'Trifase_financeiro' => [
        'visualizar' => ['todas' => ['vOs', 'vLancamento']],
        'recibo' => ['todas' => ['vOs', 'vLancamento']],
        'formalizar' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'aLancamento']],
        'receber' => ['todas' => ['vOs', 'vLancamento', 'aLancamento']],
        'estornar' => ['todas' => ['vOs', 'vLancamento', 'estornarRecebimento']],
        'conceder_desconto' => ['todas' => ['vOs', 'vLancamento', 'concederDesconto']],
        'corrigir_forma' => ['todas' => ['vOs', 'vLancamento', 'corrigirFormaPagamento']],
        'devolver' => ['todas' => ['vOs', 'vLancamento', 'aLancamento', 'estornarRecebimento']],
        'cancelar_cobranca' => ['todas' => ['vOs', 'vLancamento', 'cancelarCobranca']],
        'reverter' => ['todas' => ['vOs', 'vLancamento', 'reverterFinanceiro']],
        'retificar' => ['todas' => ['vOs', 'vLancamento', 'retificarFinanceiroCancelado']],
        'andamento' => ['todas' => ['vOs', 'eOs']],
        'tecnico' => ['todas' => ['vOs', 'eOs']],
        'conclusao' => ['todas' => ['vOs', 'eOs']],
        'conciliar' => ['todas' => ['vOs', 'vLancamento', 'eOs', 'eLancamento']],
    ],
    'Trifase' => [
        'gerenciar' => ['todas' => ['vOs', 'eOs']],
        'gerar' => ['todas' => ['vOs', 'eOs']],
        'revogar' => ['todas' => ['vOs', 'eOs']],
        'renovar' => ['todas' => ['vOs', 'eOs']],
        'anexos' => ['todas' => ['vOs', 'eOs']],
        'visibilidade' => ['todas' => ['vOs', 'eOs']],
        'miniatura' => ['todas' => ['vOs', 'eOs']],
        'video' => ['todas' => ['vOs', 'eOs']],
    ],
    'Arquivos' => [
        'index' => 'vArquivo',
        'gerenciar' => 'vArquivo',
        'adicionar' => 'aArquivo',
        'editar' => 'eArquivo',
        'download' => 'vArquivo',
        'excluir' => 'dArquivo',
    ],

    // O construtor exige cAuditoria para todos os métodos.
    'Auditoria' => [
        'index' => 'cAuditoria',
        'clean' => 'cAuditoria',
    ],

    'Clientes' => [
        'index' => 'vCliente',
        'gerenciar' => 'vCliente',
        'adicionar' => 'aCliente',
        'cadastroRapido' => 'aCliente',
        'editar' => 'eCliente',
        'visualizar' => 'vCliente',
        'excluir' => 'dCliente',
    ],

    // Catálogo da biblioteca de componentes. O construtor responde 404 fora
    // de development, antes da checagem de login.
    'Componentes' => [
        'index' => '*',
    ],

    'Cobrancas' => [
        'index' => 'vCobranca',
        'cobrancas' => 'vCobranca',
        'visualizar' => 'vCobranca',
        'enviarEmail' => 'eCobranca',
        'adicionar' => 'aCobranca',
        'atualizar' => 'eCobranca',
        'confirmarPagamento' => 'eCobranca',
        'cancelar' => 'eCobranca',
        'excluir' => 'dCobranca',
    ],

    'Financeiro' => [
        'receber' => 'vLancamento',
        'pagar' => 'vLancamento',
        'movimentacoes' => 'vLancamento',
        'ordens' => ['todas' => ['vLancamento', 'vOs']],
        'index' => 'vLancamento',
        'lancamentos' => 'vLancamento',
        'adicionar' => 'aLancamento',
        'editar' => 'eLancamento',
        'excluirLancamento' => 'dLancamento',
        'autoCompleteClienteFornecedor' => ['vLancamento', 'aLancamento', 'eLancamento'],
    ],

    'Garantias' => [
        'index' => 'vGarantia',
        'gerenciar' => 'vGarantia',
        'visualizar' => 'vGarantia',
        'imprimir' => 'vGarantia',
        'imprimirGarantiaOs' => 'vGarantia',
        'adicionar' => 'aGarantia',
        'editar' => 'eGarantia',
        'excluir' => 'dGarantia',
    ],

    'Mapos' => [
        // Painel, conta do próprio usuário e busca. A busca filtra cada grupo
        // de resultado pela permissão de visualização correspondente.
        'index' => '*',
        'minhaConta' => '*',
        'alterarSenha' => '*',
        'salvarTemaModo' => '*',
        'salvarTemaCor' => '*',
        'doisFatores' => '*',
        'ativarDoisFatores' => '*',
        'novosCodigosDoisFatores' => '*',
        'desativarDoisFatores' => '*',
        'pesquisar' => '*',
        'buscaRapida' => '*',
        'calendario' => 'vOs',
        'uploadUserImage' => 'cUsuario',
        'backup' => ['todas' => ['cBackup', 'vCustoInterno']],
        // Cadastrar, editar e trocar o logo do emitente são POST em emitente.
        'emitente' => 'cEmitente',
        'emails' => 'cEmail',
        'excluirEmail' => 'cEmail',
        'configurar' => 'cSistema',
        'atualizarBanco' => 'cSistema',
        'atualizacao' => 'cSistema',
        'atualizarMapos' => 'cSistema',
    ],

    'Os' => [
        'index' => 'vOs',
        'gerenciar' => 'vOs',
        'visualizar' => 'vOs',
        'imprimir' => 'vOs',
        'imprimirTermica' => 'vOs',
        'enviar_email' => 'eOs',
        'downloadanexo' => 'vOs',
        'anexo' => 'vOs',
        'adicionar' => 'aOs',
        'editar' => 'eOs',
        // Itens, anexos, anotações, desconto e faturamento da tela da OS (JSON).
        'adicionarProduto' => 'eOs',
        'excluirProduto' => 'eOs',
        'alterarProduto' => 'eOs',
        'alterarServico' => 'eOs',
        'descontoProduto' => 'eOs',
        'descontoServico' => 'eOs',
        'adicionarServico' => 'eOs',
        'excluirServico' => 'eOs',
        'anexar' => 'eOs',
        'salvarAnalise' => 'eOs',
        'salvarRecepcao' => 'eOs',
        'excluirAnexo' => 'eOs',
        'adicionarDesconto' => 'eOs',
        'faturar' => 'eOs',
        'adicionarAnotacao' => 'eOs',
        'excluirAnotacao' => 'eOs',
        'excluir' => 'dOs',
        'autoCompleteProduto' => ['aOs', 'eOs'],
        'autoCompleteTermoGarantia' => ['aOs', 'eOs'],
        'autoCompleteServico' => ['aOs', 'eOs'],
        'autoCompleteProdutoSaida' => ['aOs', 'eOs', 'aVenda', 'eVenda'],
        'autoCompleteCliente' => ['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda'],
        'autoCompleteUsuario' => ['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda'],
        // Auxiliares da geração do QR Code do PIX, chamados por visualizar()
        // e imprimir(). Não são rotas.
        'validarCPF' => false,
        'validarCNPJ' => false,
        'formatarChave' => false,
    ],

    // O construtor exige cPermissao para todos os métodos.
    'Permissoes' => [
        'index' => 'cPermissao',
        'gerenciar' => 'cPermissao',
        'adicionar' => 'cPermissao',
        'editar' => 'cPermissao',
        'desativar' => 'cPermissao',
    ],

    'Produtos' => [
        'index' => 'vProduto',
        'gerenciar' => 'vProduto',
        'visualizar' => 'vProduto',
        'adicionar' => 'aProduto',
        'editar' => 'eProduto',
        'atualizar_estoque' => 'eProduto',
        'excluir' => 'dProduto',
    ],

    'Relatorios' => [
        // index() só redireciona para o painel.
        'index' => '*',
        'clientes' => 'rCliente',
        'clientesCustom' => 'rCliente',
        'clientesRapid' => 'rCliente',
        'produtos' => 'rProduto',
        'produtosRapid' => 'rProduto',
        'produtosRapidMin' => 'rProduto',
        'produtosCustom' => 'rProduto',
        // Hoje não verifica permissão nenhuma. Mantido como está para não
        // mudar comportamento neste PR; ver a descrição do #2866.
        'produtosEtiquetas' => 'rProduto',
        'sku' => ['todas' => ['rVenda', 'rOs']],
        'skuRapid' => ['todas' => ['rVenda', 'rOs']],
        'skuCustom' => ['todas' => ['rVenda', 'rOs']],
        'servicos' => 'rServico',
        'servicosCustom' => 'rServico',
        'servicosRapid' => 'rServico',
        'os' => ['todas' => ['rOs', 'vLancamento']],
        'osRapid' => ['todas' => ['rOs', 'vLancamento']],
        'osCustom' => ['todas' => ['rOs', 'vLancamento']],
        'financeiro' => 'rFinanceiro',
        'financeiroRapid' => 'rFinanceiro',
        'financeiroCustom' => 'rFinanceiro',
        'receitasBrutasMei' => 'rFinanceiro',
        'receitasBrutasRapid' => 'rFinanceiro',
        'receitasBrutasCustom' => 'rFinanceiro',
        'vendas' => 'rVenda',
        'vendasRapid' => 'rVenda',
        'vendasCustom' => 'rVenda',
    ],

    'Servicos' => [
        'index' => 'vServico',
        'gerenciar' => 'vServico',
        'adicionar' => 'aServico',
        'editar' => 'eServico',
        'excluir' => 'dServico',
    ],

    // O construtor exige cUsuario para todos os métodos.
    'Usuarios' => [
        'index' => 'cUsuario',
        'gerenciar' => 'cUsuario',
        'adicionar' => 'cUsuario',
        'editar' => 'cUsuario',
        'excluir' => 'cUsuario',
        'redefinirDoisFatores' => 'cUsuario',
    ],

    'Vendas' => [
        'index' => 'vVenda',
        'gerenciar' => 'vVenda',
        'visualizar' => 'vVenda',
        'imprimir' => 'vVenda',
        'imprimirTermica' => 'vVenda',
        'imprimirVendaOrcamento' => 'vVenda',
        'adicionar' => 'aVenda',
        'editar' => 'eVenda',
        // Produtos, desconto e faturamento da tela da venda (JSON). Os
        // autocompletes de produto, cliente e vendedor são os de
        // os/autoComplete*, que aceitam aVenda e eVenda.
        'adicionarProduto' => 'eVenda',
        'excluirProduto' => 'eVenda',
        'descontoProduto' => 'eVenda',
        'adicionarDesconto' => 'eVenda',
        'faturar' => 'eVenda',
        'excluir' => 'dVenda',
        // Auxiliares da geração do QR Code do PIX. Não são rotas.
        'validarCPF' => false,
        'validarCNPJ' => false,
        'formatarChave' => false,
    ],
];
