<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . '/libraries/REST_Controller.php';

class ProdutosController extends REST_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('produtos_model');
        $this->load->helper(['validation_helper', 'api']);
    }

    public function index_get($id = '')
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'vProduto')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar Produtos',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $search = trim((string) $this->get('search', true));

            $perPage = $this->get('perPage', true) ?: 20;
            $page = $this->get('page', true) ?: 0;
            $start = $page ? ($perPage * $page) : 0;

            $produtos = $this->produtos_model->get('produtos', '*', $search, $perPage, $start);
            if (! $this->verCusto()) {
                $produtos = array_map('apiProdutoSemCusto', $produtos);
            }

            $this->response([
                'status' => true,
                'message' => 'Listando Produtos',
                'result' => $produtos,
            ], REST_Controller::HTTP_OK);
        }

        if ($id && is_numeric($id)) {
            $produto = $this->produtoParaResposta($id);

            $this->response([
                'status' => true,
                'message' => 'Detalhes do Produto',
                'result' => $produto,
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Nenhum Produto localizado.',
            'result' => null,
        ], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'aProduto')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Adicionar Produtos!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $entrada = $this->post();
        $precoCompra = $this->custoDaRequisicao($entrada);

        $this->load->library('form_validation');
        $this->form_validation->set_data($entrada);

        if ($this->form_validation->run('produtos') == false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        // ACH-035: mesma política de preço/estoque da edição.
        $precoVenda = precoMonetarioDaApi($this->post('precoVenda'));
        if ($precoVenda === null) {
            $this->response([
                'status' => false,
                'message' => 'Informe um preço de venda válido (até 99999999.99, com ponto decimal).',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $estoque = estoqueInteiroDaApi($this->post('estoque'));
        if ($estoque === null) {
            $this->response([
                'status' => false,
                'message' => 'Informe um estoque inteiro, de 0 a 99999999.',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $estoqueMinimo = 0;
        $estoqueMinimoInformado = $this->post('estoqueMinimo');
        if ($estoqueMinimoInformado !== null && $estoqueMinimoInformado !== '') {
            $estoqueMinimo = estoqueInteiroDaApi($estoqueMinimoInformado);
            if ($estoqueMinimo === null) {
                $this->response([
                    'status' => false,
                    'message' => 'Informe um estoque mínimo inteiro, de 0 a 99999999.',
                ], REST_Controller::HTTP_BAD_REQUEST);
            }
        }

        $data = [
            // Achado adicional (cadastro de catálogo, sem ID na revisão): codDeBarra é
            // NOT NULL no MySQL e opcional no formulário;
            // ausente/null vira string vazia (o valor informado, inclusive "0",
            // é preservado).
            'codDeBarra' => $this->post('codDeBarra', true) ?? '',
            'descricao' => $this->post('descricao', true),
            'unidade' => $this->post('unidade', true),
            'precoCompra' => $precoCompra,
            'precoVenda' => $precoVenda,
            'estoque' => $estoque,
            'estoqueMinimo' => $estoqueMinimo,
            'saida' => $this->post('saida', true) ? $this->post('saida', true) : 0,
            'entrada' => $this->post('entrada', true) ? $this->post('entrada', true) : 0,
        ];

        if ($this->produtos_model->add('produtos', $data)) {
            $this->response([
                'status' => true,
                'message' => 'Produto adicionado com sucesso!',
                'result' => $this->produtoParaResposta($this->db->insert_id()),
            ], REST_Controller::HTTP_CREATED);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível adicionar o Produto. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function index_put($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }

        if (! $this->permission->checkPermission($this->logged_user()->level, 'eProduto')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar Produtos!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID do produto!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $precoCompra = $this->custoDaRequisicao($this->put());
        if (! $this->put('descricao', true) || ! $this->put('unidade', true)) {
            $this->response([
                'status' => false,
                'message' => 'Preencha todos os campos obrigatórios!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        // ACH-035: zero é valor válido (antes a checagem de truthiness o
        // recusava), e o formato precisa respeitar a política da API.
        $precoInformado = $this->put('precoVenda');
        if ($precoInformado === null || (is_string($precoInformado) && trim($precoInformado) === '')) {
            $this->response([
                'status' => false,
                'message' => 'Preencha todos os campos obrigatórios!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $precoVenda = precoMonetarioDaApi($precoInformado);
        if ($precoVenda === null) {
            $this->response([
                'status' => false,
                'message' => 'Informe um preço de venda válido (até 99999999.99, com ponto decimal).',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $estoqueInformado = $this->put('estoque');
        $estoque = estoqueInteiroDaApi($estoqueInformado);
        if ($estoque === null) {
            $this->response([
                'status' => false,
                'message' => 'Informe um estoque inteiro, de 0 a 99999999.',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $estoqueMinimoInformado = $this->put('estoqueMinimo');
        $estoqueMinimo = 0;
        if ($estoqueMinimoInformado !== null && $estoqueMinimoInformado !== '') {
            $estoqueMinimo = estoqueInteiroDaApi($estoqueMinimoInformado);
            if ($estoqueMinimo === null) {
                $this->response([
                    'status' => false,
                    'message' => 'Informe um estoque mínimo inteiro, de 0 a 99999999.',
                ], REST_Controller::HTTP_BAD_REQUEST);
            }
        }

        $data = [
            'codDeBarra' => $this->put('codDeBarra', true) ?: 0,
            'descricao' => $this->put('descricao', true),
            'unidade' => $this->put('unidade', true),
            'precoVenda' => $precoVenda,
            'estoque' => $estoque,
            'estoqueMinimo' => $estoqueMinimo,
            'saida' => $this->put('saida', true) ?: 0,
            'entrada' => $this->put('entrada', true) ?: 0
        ];

        if ($precoCompra !== null) {
            $data['precoCompra'] = $precoCompra;
        }

        // A edição é um UPDATE: sem a linha, o Query Builder ainda devolve true.
        if ($this->produtos_model->getById($id) === null) {
            $this->response([
                'status' => false,
                'message' => 'Produto não encontrado',
            ], REST_Controller::HTTP_NOT_FOUND);

            return;
        }

        if ($this->produtos_model->edit('produtos', $data, 'idProdutos', $id)) {
            $produto = $this->produtoParaResposta($id);
            if ($produto === null) {
                $this->response([
                    'status' => false,
                    'message' => 'Produto não encontrado',
                ], REST_Controller::HTTP_NOT_FOUND);

                return;
            }

            $this->response([
                'status' => true,
                'message' => 'Produto editado com sucesso!',
                'result' => $produto,
            ], REST_Controller::HTTP_OK);

            return;
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível editar o Produto. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    private function verCusto(): bool
    {
        return $this->permission->checkPermission($this->logged_user()->level, 'vCustoInterno');
    }

    private function produtoParaResposta($id): ?object
    {
        $produto = $this->produtos_model->getById($id);

        return $this->verCusto() ? $produto : apiProdutoSemCusto($produto);
    }

    private function custoDaRequisicao(array $entrada): ?string
    {
        if (! array_key_exists('precoCompra', $entrada)) {
            return null;
        }
        if (! $this->verCusto() || ! $this->permission->checkPermission($this->logged_user()->level, 'eCustoInterno')) {
            $this->response(['status' => false, 'message' => 'Você não tem permissão para alterar o custo interno.'], REST_Controller::HTTP_FORBIDDEN);
            return null;
        }

        $informado = $entrada['precoCompra'];
        if ($informado === null || $informado === '') {
            return null;
        }
        // A API usa ponto decimal e aceita vírgula como separador de milhar.
        $valor = is_scalar($informado) ? valorDecimal(str_replace(',', '', (string) $informado)) : null;
        if ($valor === null) {
            $this->response(['status' => false, 'message' => 'Informe um preço de compra válido.'], REST_Controller::HTTP_BAD_REQUEST);
        }

        return $valor;
    }

    public function index_delete($id)
    {
        $this->logged_user();
        if ($this->db->table_exists('trifase_estoque_eventos') && ($this->db->where('produto_id', (int) $id)->count_all_results('trifase_estoque_eventos') || $this->db->where('produtos_id', (int) $id)->count_all_results('produtos_os'))) {
            $this->response(['status' => false, 'message' => 'Cadastro com histórico de custos ou estoque não pode ser excluído.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'dProduto')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Apagar Produtos!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID do Produto!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        require_once APPPATH . 'helpers/trifase_orcamento_helper.php';
        $excluir = function () use ($id): bool {
            if (! $this->db->table_exists('trifase_estoque_eventos')) {
                $this->produtos_model->delete('produtos_os', 'produtos_id', $id);
                $this->produtos_model->delete('itens_de_vendas', 'produtos_id', $id);
            }

            return (bool) $this->produtos_model->delete('produtos', 'idProdutos', $id);
        };
        try {
            if (! trifaseCatalogoExcluirProtegido($this->db, 'produto', (int) $id, $excluir)) {
                $this->response(['status' => false, 'message' => 'Produto usado em orçamento negociado não pode ser excluído.'], REST_Controller::HTTP_FORBIDDEN);
                return;
            }
        } catch (RuntimeException $e) {
            $this->response(['status' => false, 'message' => 'Não foi possível excluir o Produto. Avise ao Administrador.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
            return;
        }

        $this->log_app('Removeu um Produto. ID' . $id);
        $this->response([
            'status' => true,
            'message' => 'Produto excluído com sucesso!',
        ], REST_Controller::HTTP_OK);
    }
}
