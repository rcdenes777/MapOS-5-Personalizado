<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

// require_once: outros controllers de API carregam o mesmo arquivo no processo
// (testes e execuções encadeadas); require simples redefinia as classes Format
// e REST_Controller.
require_once APPPATH . 'libraries/REST_Controller.php';

class ServicosController extends REST_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('servicos_model');
        $this->carregarDependenciasDaApi();
    }

    /**
     * Helpers de que os endpoints desta API dependem. O autoload não carrega
     * `api`; sem isto, um endpoint isolado (preço/estoque) quebraria ao chamar
     * as funções do helper. Igual ao ProdutosController.
     */
    protected function carregarDependenciasDaApi(): void
    {
        $this->load->helper(['validation_helper', 'api']);
    }

    public function index_get($id = '')
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'vServico')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar Serviços',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $search = trim((string) $this->get('search', true));

            $perPage = $this->get('perPage', true) ?: 20;
            $page = $this->get('page', true) ?: 0;
            $start = $page ? ($perPage * $page) : 0;

            $servicos = $this->servicos_model->get('servicos', '*', $search, $perPage, $start);

            $this->response([
                'status' => true,
                'message' => 'Listando Serviços',
                'result' => $servicos,
            ], REST_Controller::HTTP_OK);
        }

        if ($id && is_numeric($id)) {
            $servico = $this->servicos_model->getById($id);

            $this->response([
                'status' => true,
                'message' => 'Detalhes do Serviço',
                'result' => $servico,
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
        if (! $this->permission->checkPermission($this->logged_user()->level, 'aServico')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Adicionar Serviços!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $_POST = (array) json_decode(file_get_contents('php://input'), true);

        $this->load->library('form_validation');

        if ($this->form_validation->run('servicos') == false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        // ACH-035: mesma política de preço da edição.
        $preco = precoMonetarioDaApi($this->post('preco'));
        if ($preco === null) {
            $this->response([
                'status' => false,
                'message' => 'Informe um preço válido (até 99999999.99, com ponto decimal).',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $data = [
            'nome' => $this->post('nome', true),
            'descricao' => $this->post('descricao', true) ? $this->post('descricao', true) : '',
            'preco' => $preco,
        ];

        if ($this->servicos_model->add('servicos', $data)) {
            // ACH-036: o id recém-inserido identifica a linha. A busca textual
            // por descrição podia devolver outra linha ou nenhuma (201 com
            // result:null); o id é lido na mesma conexão, imediatamente.
            $servico = $this->servicos_model->getById((int) $this->db->insert_id());

            if (! $servico) {
                $this->response([
                    'status' => false,
                    'message' => 'Serviço cadastrado, mas não foi possível lê-lo. Avise ao Administrador.',
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

                return;
            }

            $this->response([
                'status' => true,
                'message' => 'Serviço adicionado com sucesso!',
                'result' => $servico,
            ], REST_Controller::HTTP_CREATED);

            return;
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível adicionar o Serviço. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function index_put($id)
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eServico')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar Serviços!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID do Serviço!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $inputData = json_decode(trim(file_get_contents('php://input')));

        $precoInformado = $this->put('preco');
        if (! $this->put('nome', true) || $precoInformado === null || (is_string($precoInformado) && trim($precoInformado) === '')) {
            $this->response([
                'status' => false,
                'message' => 'Preencha todos os campos obrigatórios!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        // ACH-035: mesmo formato e faixa do produto; zero é válido.
        $preco = precoMonetarioDaApi($precoInformado);
        if ($preco === null) {
            $this->response([
                'status' => false,
                'message' => 'Informe um preço válido (até 99999999.99, com ponto decimal).',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $data = [
            'nome' => $this->put('nome', true),
            'descricao' => $this->put('descricao', true) ? $this->put('descricao', true) : '',
            'preco' => $preco,
        ];

        // A edição é um UPDATE: sem a linha, o Query Builder ainda devolve true.
        if (! $this->servicos_model->getById($id)) {
            $this->response([
                'status' => false,
                'message' => 'Serviço não encontrado.',
            ], REST_Controller::HTTP_NOT_FOUND);

            return;
        }

        if ($this->servicos_model->edit('servicos', $data, 'idServicos', $id)) {
            // Um único readback: a resposta nunca promete sucesso sem a linha.
            /** @var object|null $servico */
            $servico = $this->servicos_model->getById($id);

            if (! $servico) {
                $this->response([
                    'status' => false,
                    'message' => 'Serviço não encontrado.',
                ], REST_Controller::HTTP_NOT_FOUND);

                return;
            }

            $this->response([
                'status' => true,
                'message' => 'Serviço editado com sucesso!',
                'result' => $servico,
            ], REST_Controller::HTTP_OK);

            return;
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível editar o Serviço. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function index_delete($id)
    {
        $this->logged_user();
        if ($this->db->table_exists('trifase_servico_custos') && ($this->db->where('servico_id', (int) $id)->count_all_results('trifase_servico_custos') || $this->db->where('servicos_id', (int) $id)->count_all_results('servicos_os'))) {
            $this->response(['status' => false, 'message' => 'Cadastro com histórico de custos ou estoque não pode ser excluído.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'dServico')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Apagar Serviços!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID do Serviço!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        require_once APPPATH . 'helpers/trifase_orcamento_helper.php';
        $excluir = function () use ($id): bool {
            $this->servicos_model->delete('servicos_os', 'servicos_id', $id);

            return (bool) $this->servicos_model->delete('servicos', 'idServicos', $id);
        };
        try {
            if (! trifaseCatalogoExcluirProtegido($this->db, 'servico', (int) $id, $excluir)) {
                $this->response(['status' => false, 'message' => 'Serviço usado em orçamento negociado não pode ser excluído.'], REST_Controller::HTTP_FORBIDDEN);
                return;
            }
        } catch (RuntimeException $e) {
            $this->response(['status' => false, 'message' => 'Não foi possível excluir o Serviço. Avise ao Administrador.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
            return;
        }

        $this->log_app('Removeu um Serviço. ID' . $id);
        $this->response([
            'status' => true,
            'message' => 'Serviço excluído com sucesso!',
        ], REST_Controller::HTTP_OK);
    }
}
