<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . '/libraries/REST_Controller.php';

class ClientesController extends REST_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('clientes_model');
        $this->load->helper(['validation_helper', 'api']);
    }

    public function index_get($id = '')
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'vCliente')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar Clientes',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $search = trim((string) $this->get('search', true));

            $perPage = $this->get('perPage', true) ?: 20;
            $page = $this->get('page', true) ?: 0;
            $start = $page ? ($perPage * $page) : 0;

            $clientes = $this->clientes_model->get('clientes', '*', $search, $perPage, $start);

            if ($clientes) {
                $this->response([
                    'status' => true,
                    'message' => 'Lista de Clientes',
                    'result' => apiSemSenha($clientes),
                ], REST_Controller::HTTP_OK);
            }
        }

        if ($id && is_numeric($id)) {
            $cliente = $this->clientes_model->getById($id);

            if ($cliente) {
                $cliente->ordensServicos = $this->clientes_model->getOsByCliente($id);
                $this->response([
                    'status' => true,
                    'message' => 'Detalhes do Cliente',
                    'result' => apiSemSenha($cliente),
                ], REST_Controller::HTTP_OK);
            }

            $this->response([
                'status' => false,
                'message' => 'Nenhum cliente localizado com esse ID.',
                'result' => null,
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Nenhum cliente localizado.',
            'result' => null,
        ], REST_Controller::HTTP_OK);
    }

    public function index_post()
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'aCliente')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Adicionar Clientes!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $_POST = (array) json_decode(file_get_contents('php://input'), true);

        $this->load->library('form_validation');

        if ($this->form_validation->run('clientes') == false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $senhaCliente = $this->post('senha', true) ?: preg_replace('/[^\p{L}\p{N}\s]/', '', $this->post('documento', true));
        $cpf_cnpj = preg_replace('/[^\p{L}\p{N}\s]/', '', $this->post('documento', true));
        $pessoaFisica = strlen($cpf_cnpj) == 11 ? true : false;

        $data = [
            'nomeCliente' => $this->post('nomeCliente', true),
            'contato' => $this->post('contato', true),
            'pessoa_fisica' => $pessoaFisica,
            'documento' => $this->post('documento', true),
            'telefone' => $this->post('telefone', true),
            'celular' => $this->post('celular', true),
            'email' => $this->post('email', true),
            'senha' => password_hash($senhaCliente, PASSWORD_DEFAULT),
            'rua' => $this->post('rua', true),
            'numero' => $this->post('numero', true),
            'complemento' => $this->post('complemento', true),
            'bairro' => $this->post('bairro', true),
            'cidade' => $this->post('cidade', true),
            'estado' => $this->post('estado', true),
            'cep' => $this->post('cep', true),
            'dataCadastro' => date('Y-m-d'),
            'fornecedor' => $this->post('fornecedor', true) == true ? 1 : 0,
        ];

        if ($idCliente = $this->clientes_model->add('clientes', $data)) {
            $this->response([
                'status' => true,
                'message' => 'Cliente adicionado com sucesso!',
                'result' => apiSemSenha($this->clientes_model->getById($idCliente)),
            ], REST_Controller::HTTP_CREATED);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível adicionar o Cliente.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function index_put($id)
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eCliente')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar Clientes!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if ($this->put('documento', true) && ! verific_cpf_cnpj($this->put('documento', true))) {
            $this->response([
                'status' => false,
                'message' => 'CPF/CNPJ inválido. Verifique o número do documento e tente novamente.',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $data = [
            'nomeCliente' => $this->put('nomeCliente', true),
            'contato' => $this->put('contato', true),
            'documento' => $this->put('documento', true),
            'telefone' => $this->put('telefone', true),
            'celular' => $this->put('celular', true),
            'email' => $this->put('email', true),
            'rua' => $this->put('rua', true),
            'numero' => $this->put('numero', true),
            'complemento' => $this->put('complemento', true),
            'bairro' => $this->put('bairro', true),
            'cidade' => $this->put('cidade', true),
            'estado' => $this->put('estado', true),
            'cep' => $this->put('cep', true),
            'fornecedor' => $this->put('fornecedor', true) == true ? 1 : 0,
        ];

        // ACH-029: a classificação acompanha o documento informado, com a
        // mesma regra do cadastro e do formulário web (11 dígitos = CPF).
        // Documento ausente ou vazio continua sem tocar na classificação.
        $documentoInformado = (string) $this->put('documento', true);
        if ($documentoInformado !== '') {
            $somenteAlfanumerico = preg_replace('/[^A-Za-z0-9]/', '', $documentoInformado);

            $data['pessoa_fisica'] = strlen($somenteAlfanumerico) === 11 ? 1 : 0;
        }

        // A edição é um UPDATE: sem a linha, o Query Builder ainda devolve true.
        // A existência é conferida antes de qualquer hash de senha e antes da
        // revogação de tokens que acompanha a troca de senha.
        if (! $this->clientes_model->getById($id)) {
            $this->response([
                'status' => false,
                'message' => 'Cliente não encontrado.',
            ], REST_Controller::HTTP_NOT_FOUND);

            return;
        }

        if ($this->put('senha')) {
            $data['senha'] = password_hash($this->put('senha', true), PASSWORD_DEFAULT);
        }

        if ($this->clientes_model->edit('clientes', $data, 'idClientes', $id) == true) {
            // Um único readback: a resposta nunca promete sucesso sem a linha.
            /** @var object|null $cliente */
            $cliente = $this->clientes_model->getById($id);

            if (! $cliente) {
                $this->response([
                    'status' => false,
                    'message' => 'Cliente não encontrado.',
                ], REST_Controller::HTTP_NOT_FOUND);

                return;
            }

            $this->response([
                'status' => true,
                'message' => 'Cliente editado com sucesso!',
                'result' => apiSemSenha($cliente),
            ], REST_Controller::HTTP_OK);

            return;
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível editar o Cliente.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function index_delete($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_cadastro_helper.php';
        if (trifaseClienteTemHistoricoProtegido($this->db, (int) $id)) {
            $this->response(['status' => false, 'message' => 'Cliente com histórico interno não pode ser excluído.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'dCliente')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Apagar Clientes!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID do cliente!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        if (! $this->clientes_model->getById((int) $id)) {
            $this->response([
                'status' => false,
                'message' => 'Cliente não encontrado.',
            ], REST_Controller::HTTP_NOT_FOUND);
            return;
        }

        if ($this->clientes_model->excluirComDependencias((int) $id)) {
            $this->log_app('Removeu um cliente. ID' . $id);
            $this->response([
                'status' => true,
                'message' => 'Cliente excluído com sucesso!',
            ], REST_Controller::HTTP_OK);
        }

        // Dependência ou restrição é conflito com o estado atual; não é erro interno.
        $this->response([
            'status' => false,
            'message' => 'Não foi possível excluir o Cliente: dependências ou restrições impedem a exclusão.',
        ], REST_Controller::HTTP_CONFLICT);
    }
}
