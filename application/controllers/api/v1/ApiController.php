<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . '/libraries/REST_Controller.php';

class ApiController extends REST_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->library('Authorization_Token');
        $this->load->model('mapos_model');
    }

    public function index_get()
    {
        $user = $this->logged_user();

        $result = [];
        $contagens = [
            'countOs' => ['os', 'vOs'],
            'clientes' => ['clientes', 'vCliente'],
            'produtos' => ['produtos', 'vProduto'],
            'servicos' => ['servicos', 'vServico'],
            'garantias' => ['garantias', 'vGarantia'],
            'vendas' => ['vendas', 'vVenda'],
        ];
        foreach ($contagens as $chave => [$tabela, $permissao]) {
            if ($this->permission->checkPermission($user->level, $permissao)) {
                $result[$chave] = $this->mapos_model->count($tabela);
            }
        }

        $verOs = $this->permission->checkPermission($user->level, 'vOs');
        $verProdutos = $this->permission->checkPermission($user->level, 'vProduto');
        $verFinanceiro = $this->permission->checkPermission($user->level, 'vLancamento');
        if ($verOs) {
            $result['osAbertas'] = $this->mapos_model->getOsAbertas($verFinanceiro);
            $result['osAndamento'] = $this->mapos_model->getOsAndamento($verFinanceiro);
        }
        if ($verProdutos) {
            $result['estoqueBaixo'] = $this->mapos_model->getProdutosMinimo($verFinanceiro, $this->permission->checkPermission($user->level, 'vCustoInterno'));
        } elseif ($verOs) {
            // Preserva o contrato anterior para quem vê OS, mas não produtos.
            $result['estoqueBaixo'] = [];
        }

        $this->response([
            'status' => true,
            'message' => 'Dashboard',
            'result' => $result,
        ], REST_Controller::HTTP_OK);
    }

    public function calendario_get()
    {
        $user = $this->logged_user();
        if (! $this->permission->checkPermission($user->level, 'vOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar OSs',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $status = $this->get('status', true) ?: null;
        $start = $this->get('start', true) ?: date('Y-m-01');
        $end = $this->get('end', true) ?: date('Y-m-t');

        $verFinanceiro = $this->permission->checkPermission($user->level, 'vLancamento');
        $allOs = $this->mapos_model->calendario($start, $end, $status, $verFinanceiro);

        $result = [
            'start' => $start,
            'end' => $end,
            'allOs' => $allOs,
        ];

        $this->response([
            'status' => true,
            'message' => 'OSs do período.',
            'result' => $result,
        ], REST_Controller::HTTP_OK);
    }

    public function emitente_get()
    {
        $this->logged_user();

        $result = [
            'appName' => $this->getConfig('app_name'),
            'emitente' => $this->mapos_model->getEmitente() ?: false,
        ];

        $this->response([
            'status' => true,
            'message' => 'Dados do Map-OS',
            'result' => $result,
        ], REST_Controller::HTTP_OK);
    }

    public function audit_get()
    {
        $this->logged_user();

        if (! $this->permission->checkPermission($this->logged_user()->level, 'cAuditoria')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar Auditoria',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $perPage = $this->get('perPage', true) ?: 20;
        $page = $this->get('page', true) ?: 0;
        $start = $page ? ($perPage * $page) : 0;

        $this->load->model('Audit_model');
        $logs = $this->Audit_model->get('logs', '*', '', $perPage, $start);

        $this->response([
            'status' => true,
            'message' => 'Listando Logs',
            'result' => $logs,
        ], REST_Controller::HTTP_OK);
    }
}
