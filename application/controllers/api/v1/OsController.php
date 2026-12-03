<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . '/libraries/REST_Controller.php';

require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_entrega_helper.php';
require_once APPPATH . 'helpers/trifase_estoque_helper.php';
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
require_once APPPATH . 'helpers/trifase_orcamento_helper.php';
require_once APPPATH . 'helpers/trifase_atendimento_helper.php';
require_once APPPATH . 'helpers/trifase_retorno_helper.php';

class OsController extends REST_Controller
{
    private ?Trifase_os_lock $financeiroLock = null;
    public function __construct()
    {
        parent::__construct();

        $this->load->model('os_model');
        $this->load->model('Api_model');
        $this->load->helper(['os', 'api']);
    }

    public function response($data = null, $http_code = null, $continue = false)
    {
        if ($this->financeiroLock !== null) {
            try {
                $this->financeiroLock->finalizar(($http_code ?? 200) < 400 && (! is_array($data) || ($data['status'] ?? true) !== false));
            } catch (RuntimeException $e) {
                $http_code = 500;
                $data = ['status' => false, 'message' => 'Não foi possível confirmar a alteração.'];
            }
            $this->financeiroLock = null;
        }
        return parent::response($data, $http_code, $continue);
    }

    private function travarFinanceiro(int $id): void
    {
        if ((! trifaseFinanceiroHabilitado() && ! $this->db->table_exists('trifase_entregas_eventos') && ! $this->db->table_exists('trifase_os_equipamentos') && ! $this->db->table_exists('trifase_orcamento_versoes') && ! $this->db->table_exists('trifase_atendimentos') && ! $this->db->table_exists('trifase_cancelamentos') && ! $this->db->table_exists('trifase_estoque_eventos')) || $this->financeiroLock !== null) {
            return;
        }
        try {
            $this->financeiroLock = new Trifase_os_lock($this->db, $id);
        } catch (DomainException $e) {
            $this->response(['status' => false, 'message' => 'OS não encontrada.'], 404);
        }
    }

    private function verValoresDaOs(): bool
    {
        return $this->permission->checkPermission($this->logged_user()->level, 'vLancamento');
    }

    /**
     * Desconto geral negociado trava itens e valores comerciais até ser
     * retirado pela negociação auditada. Sem desconto geral ativo, a API
     * mantém o comportamento nativo.
     */
    private function bloquearItemNegociado(object $os): void
    {
        if (! $this->db->table_exists('trifase_orcamento_versoes')
            || $this->db->where('os_id', (int) $os->idOs)->count_all_results('trifase_orcamento_versoes') === 0
            || ! $this->descontoGeralAtivo($os)) {
            return;
        }
        $this->response([
            'status' => false,
            'message' => 'Esta OS tem desconto negociado. Retire o desconto pela negociação do orçamento antes de alterar itens ou valores.',
        ], REST_Controller::HTTP_FORBIDDEN);
    }

    /** Desconto geral ativo pelo total efetivo canônico (inclui legado sem tipo). */
    private function descontoGeralAtivo(object $os): bool
    {
        $totais = $this->os_model->totais($os);
        return round((float) $totais['bruto'], 2) > 0 && round((float) $totais['total'], 2) < round((float) $totais['bruto'], 2);
    }

    private function dadosDaOs(object $os, bool $verValores): object
    {
        $os = apiSemSenha($os);
        if (isset($os->produtos) && ! $this->permission->checkPermission($this->logged_user()->level, 'vCustoInterno')) {
            $os->produtos = array_map('apiProdutoSemCusto', $os->produtos);
        }
        if ($verValores) {
            return $os;
        }

        return (object) array_intersect_key(get_object_vars($os), array_flip([
            'idOs', 'dataInicial', 'dataFinal', 'garantia', 'garantias_id', 'refGarantia', 'textoGarantia',
            'descricaoProduto', 'defeito', 'status', 'observacoes', 'laudoTecnico',
            'clientes_id', 'idClientes', 'nomeCliente', 'celular_cliente', 'telefone_cliente', 'contato_cliente',
            'usuarios_id', 'nome', 'telefone_usuario', 'email_usuario', 'faturado',
            'produtos', 'servicos', 'anexos', 'anotacoes',
        ]));
    }

    public function index_get($id = '')
    {
        $this->logged_user();
        if (! $this->permission->checkPermission($this->logged_user()->level, 'vOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar Ordens de Serviços',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $verValores = $this->verValoresDaOs();
        $where_array = [];

        $pesquisa = trim((string) $this->get('search', true));
        $status = $this->get('status', true);
        $de = $this->get('from', true);
        $ate = $this->get('to', true);

        if ($pesquisa) {
            $where_array['pesquisa'] = $pesquisa;
        }
        if ($status) {
            $where_array['status'] = $status;
        }
        if ($de) {
            $de = explode('/', $de);
            $de = $de[2] . '-' . $de[1] . '-' . $de[0];

            $where_array['de'] = $de;
        }
        if ($ate) {
            $ate = explode('/', $ate);
            $ate = $ate[2] . '-' . $ate[1] . '-' . $ate[0];

            $where_array['ate'] = $ate;
        }

        if (! $id) {
            $perPage = $this->get('perPage', true) ?: 20;
            $page = $this->get('page', true) ? ($this->get('page', true) * $perPage) : 0;

            $campos = 'os.*';
            if ($verValores) {
                $valorProduto = 'produtos_os.preco * produtos_os.quantidade';
                $valorServico = 'servicos_os.preco * servicos_os.quantidade';
                if ($this->os_model->descontoPorItemDisponivel()) {
                    $valorProduto = "CASE WHEN produtos_os.desconto > 0 THEN produtos_os.subTotal ELSE {$valorProduto} END";
                    $valorServico = "CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE {$valorServico} END";
                }
                $campos .= ", COALESCE((SELECT SUM({$valorProduto}) FROM produtos_os WHERE produtos_os.os_id = os.idOs), 0) totalProdutos,
                    COALESCE((SELECT SUM({$valorServico}) FROM servicos_os WHERE servicos_os.os_id = os.idOs), 0) totalServicos";
            }

            $oss = $this->os_model->getOs(
                'os',
                $campos,
                $where_array,
                $perPage,
                $page
            );

            $this->response([
                'status' => true,
                'message' => 'Listando OSs',
                'result' => array_map(fn ($os) => $this->dadosDaOs($os, $verValores), $oss),
            ], REST_Controller::HTTP_OK);
        }

        $os = $this->os_model->getById($id);
        if (! $os) {
            $this->response([
                'status' => false,
                'message' => 'OS não encontrada.',
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        $os->produtos = $this->os_model->getProdutos($id);
        $os->servicos = $this->os_model->getServicos($id);
        $os->anexos = osAnexosParaApi($this->os_model->getAnexos($id), site_url('api/v1/os/' . (int) $id . '/anexos'));
        $os->anotacoes = $this->os_model->getAnotacoes($id);
        if ($verValores) {
            $os->calcTotal = $this->calcTotal($id);
            $os->totalProdutos = array_sum(array_map(fn ($p) => ((float) ($p->desconto ?? 0) > 0 ? $p->subTotal : $p->preco * $p->quantidade), $os->produtos));
            $os->totalServicos = array_sum(array_map(fn ($s) => ((float) ($s->desconto ?? 0) > 0 ? $s->subTotal : $s->preco * $s->quantidade), $os->servicos));
            $totais = $this->os_model->valorTotalOS($id);
            $os->textoWhatsApp = $this->criarTextoWhats($os, $totais['totalProdutos'] ?? 0, $totais['totalServico'] ?? 0);
        } else {
            $os->produtos = array_map(static fn ($p) => (object) array_intersect_key(get_object_vars($p), array_flip(['idProdutos_os', 'os_id', 'produtos_id', 'idProdutos', 'descricao', 'quantidade'])), $os->produtos);
            $os->servicos = array_map(static fn ($s) => (object) array_intersect_key(get_object_vars($s), array_flip(['idServicos_os', 'os_id', 'servicos_id', 'nome', 'quantidade'])), $os->servicos);
        }

        $this->response([
            'status' => true,
            'message' => 'Detalhes da OS',
            'result' => $this->dadosDaOs($os, $verValores),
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
        if (trifaseAtendimentoHabilitado() && $this->post('status') === 'Finalizado') {
            $this->response(['status' => false, 'message' => 'Crie o atendimento e registre a conclusão pelas ações técnicas dedicadas.'], 409);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'aOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Adicionar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $_POST = (array) json_decode(file_get_contents('php://input'), true);

        if ($this->post('status', true) === 'Orçamento recusado') {
            $this->response(['status' => false, 'message' => 'Registre a resposta do cliente na versão do orçamento.'], 409);
            return;
        }
        if ($this->db->table_exists('trifase_cancelamentos') && $this->post('status', true) === 'Cancelado') {
            $this->response(['status' => false, 'message' => 'Registre o pedido e a conferência no fluxo de cancelamento do painel.'], 409);
            return;
        }
        $this->load->library('form_validation');

        if ($this->form_validation->run('os') == false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $dataInicial = $this->post('dataInicial', true);
        $dataFinal = $this->post('dataFinal', true);
        $termoGarantiaId = $this->post('termoGarantia', true);

        try {
            $dataInicial = explode('/', $dataInicial);
            $dataInicial = $dataInicial[2] . '-' . $dataInicial[1] . '-' . $dataInicial[0];

            if ($dataFinal) {
                $dataFinal = explode('/', $dataFinal);
                $dataFinal = $dataFinal[2] . '-' . $dataFinal[1] . '-' . $dataFinal[0];
            } else {
                $dataFinal = date('Y/m/d');
            }

            $termoGarantiaId = (! $termoGarantiaId == null || ! $termoGarantiaId == '') ? $this->post('garantias_id', true) : null;
        } catch (Exception $e) {
            $dataInicial = date('Y/m/d');
            $dataFinal = date('Y/m/d');
        }

        if (trifaseFinanceiroHabilitado() && $this->post('status', true) === 'Faturado') {
            $this->response(['status' => false, 'message' => 'Faturamento não é um andamento do serviço.'], 422);
        }

        $data = [
            'dataInicial' => $dataInicial,
            'clientes_id' => $this->post('clientes_id', true),
            'usuarios_id' => $this->post('usuarios_id', true),
            'dataFinal' => $dataFinal,
            'garantia' => $this->post('garantia', true),
            'garantias_id' => $termoGarantiaId,
            'descricaoProduto' => $this->post('descricaoProduto', true),
            'defeito' => $this->post('defeito', true),
            'status' => $this->post('status', true),
            'observacoes' => $this->post('observacoes', true),
            'laudoTecnico' => $this->post('laudoTecnico', true),
            'faturado' => 0,
        ];

        if (is_numeric($id = $this->os_model->add('os', $data, true))) {
            $this->load->model('mapos_model');
            $this->load->model('usuarios_model');

            $idOs = $id;
            $os = $this->os_model->getById($idOs);
            $emitente = $this->mapos_model->getEmitente();
            $tecnico = $this->usuarios_model->getById($os->usuarios_id);

            // Verificar configuração de notificação
            if ($this->getConfig('os_notification') != 'nenhum' && $this->getConfig('email_automatico') == 1) {
                $remetentes = [];
                switch ($this->getConfig('os_notification')) {
                    case 'todos':
                        array_push($remetentes, $os->email);
                        array_push($remetentes, $tecnico->email);
                        array_push($remetentes, $emitente->email);
                        break;
                    case 'cliente':
                        array_push($remetentes, $os->email);
                        break;
                    case 'tecnico':
                        array_push($remetentes, $tecnico->email);
                        break;
                    case 'emitente':
                        array_push($remetentes, $emitente->email);
                        break;
                    default:
                        array_push($remetentes, $os->email);
                        break;
                }
                $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço - Criada');
            }

            $this->log_app('Adicionou uma OS. ID: ' . $id);

            $this->response([
                'status' => true,
                'message' => 'OS adicionada com sucesso!',
                'result' => $this->dadosDaOs($os, $this->verValoresDaOs()),
            ], REST_Controller::HTTP_CREATED);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível adicionar a OS. Avise ao Administrador.',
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
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Adicionar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $this->travarFinanceiro((int) $id);
        if (trifaseRetornoDaOs($this->db, (int) $id) !== null || trifaseAtendimentoDaOs($this->db, (int) $id) !== null || (trifaseAtendimentoHabilitado() && $this->put('status') === 'Finalizado')) {
            $this->response(['status' => false, 'message' => 'Use as ações técnicas dedicadas para concluir ou editar esta OS.'], 409);
            return;
        }
        if (trifaseFinanceiroOsGerida($this->db, (int) $id)) {
            $this->response(['status' => false, 'message' => 'Use as ações dedicadas do módulo Trifase para esta OS.'], 409);
            return;
        }
        $os = $this->os_model->getById($id);

        if (! $os) {
            $this->response([
                'status' => false,
                'message' => 'Essa OS não existe',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $status = $this->put('status', true);
        if (is_string($status)) {
            try {
                trifaseValidarMudancaDeAndamento($this->db, $os, $status);
            } catch (DomainException $e) {
                $this->response(['status' => false, 'message' => $e->getMessage()], 409);
                return;
            }
        }
        if ($this->db->table_exists('trifase_cancelamentos') && $os->status !== $this->put('status', true)
            && (strcasecmp((string) $os->status, 'Cancelado') === 0 || strcasecmp((string) $this->put('status', true), 'Cancelado') === 0)) {
            $this->response(['status' => false, 'message' => 'Use o fluxo de cancelamento conferido. Preserve a OS cancelada e abra outro atendimento.'], 409);
            return;
        }
        if (trifaseFinanceiroHabilitado() && (int) $os->faturado === 1) {
            $this->response(['status' => false, 'message' => 'Concilie o faturamento antigo antes de alterar esta OS.'], 409);
        }

        // Editabilidade legada (control_editos) antes de qualquer efeito: OS
        // faturada/cancelada no legado não muda por edição de cabeçalho
        // (ACH-031). O caminho financeiro e o de OS gerida já responderam 409.
        if (! $this->isEditable((int) $id)) {
            $this->response(['status' => false, 'message' => 'Esta OS está faturada ou cancelada e não pode mais ser alterada.'], REST_Controller::HTTP_FORBIDDEN);

            return;
        }

        $_POST = (array) json_decode(file_get_contents('php://input'), true);

        if (! isset($_POST['dataInicial']) ||
           ! isset($_POST['dataFinal']) ||
           ! isset($_POST['status']) ||
           ! isset($_POST['clientes_id']) ||
           ! isset($_POST['usuarios_id'])
        ) {
            $this->response([
                'status' => false,
                'message' => 'Preencha os campos obrigatórios',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $dataInicial = $this->put('dataInicial', true);
        $dataFinal = $this->put('dataFinal', true);
        $termoGarantiaId = $this->put('termoGarantia', true);

        try {
            $dataInicial = explode('/', $dataInicial);
            $dataInicial = $dataInicial[2] . '-' . $dataInicial[1] . '-' . $dataInicial[0];

            if ($dataFinal) {
                $dataFinal = explode('/', $dataFinal);
                $dataFinal = $dataFinal[2] . '-' . $dataFinal[1] . '-' . $dataFinal[0];
            } else {
                $dataFinal = date('Y/m/d');
            }

            $termoGarantiaId = (! $termoGarantiaId == null || ! $termoGarantiaId == '') ? $this->put('garantias_id') : null;
        } catch (Exception $e) {
            $dataInicial = date('Y/m/d');
            $dataFinal = date('Y/m/d');
        }

        $data = [
            'dataInicial' => $dataInicial,
            'clientes_id' => $this->put('clientes_id', true),
            'usuarios_id' => $this->put('usuarios_id', true),
            'dataFinal' => $dataFinal,
            'garantia' => $this->put('garantia', true),
            'garantias_id' => $termoGarantiaId,
            'descricaoProduto' => $this->put('descricaoProduto', true),
            'defeito' => $this->put('defeito', true),
            'status' => $this->put('status', true),
            'observacoes' => $this->put('observacoes', true),
            'laudoTecnico' => $this->put('laudoTecnico', true),
            // Edição de cabeçalho não reabre nem refatura a OS: preserva o
            // valor gravado (o caminho financeiro tem operações próprias).
            'faturado' => (int) $os->faturado,
        ];

        if (! trifaseEquipamentoClienteValido($this->db, (int) $id, (int) $data['clientes_id'])) {
            $this->response(['status' => false, 'message' => 'A unidade identificada não pode ser transferida por edição da OS.'], 409);
            return;
        }
        if (strtolower($this->put('status')) == 'cancelado' && strtolower($os->status) != 'cancelado') {
            $this->devolucaoEstoque($id);
        }
        if (strtolower($os->status) == 'cancelado' && strtolower($this->put('status')) != 'cancelado') {
            $this->debitarEstoque($id);
        }

        if ($this->os_model->edit('os', $data, 'idOs', $id)) {
            $this->load->model('mapos_model');
            $this->load->model('usuarios_model');

            $idOs = $id;
            $os = $this->os_model->getById($idOs);
            $emitente = $this->mapos_model->getEmitente();
            $tecnico = $this->usuarios_model->getById($os->usuarios_id);

            // Verificar configuração de notificação
            if ($this->getConfig('os_notification') != 'nenhum' && $this->getConfig('email_automatico') == 1) {
                $remetentes = [];
                switch ($this->getConfig('os_notification')) {
                    case 'todos':
                        array_push($remetentes, $os->email);
                        array_push($remetentes, $tecnico->email);
                        array_push($remetentes, $emitente->email);
                        break;
                    case 'cliente':
                        array_push($remetentes, $os->email);
                        break;
                    case 'tecnico':
                        array_push($remetentes, $tecnico->email);
                        break;
                    case 'emitente':
                        array_push($remetentes, $emitente->email);
                        break;
                    default:
                        array_push($remetentes, $os->email);
                        break;
                }
                $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço - Criada');
            }

            $this->log_app('Alterou uma OS. ID: ' . $id);

            $this->response([
                'status' => true,
                'message' => 'OS editada com sucesso!',
                'result' => $this->dadosDaOs($os, $this->verValoresDaOs()),
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível editar a OS.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function index_delete($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'dOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Apagar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        if (! $id) {
            $this->response([
                'status' => false,
                'message' => 'Informe o ID da OS!',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $this->travarFinanceiro((int) $id);
        if ($this->db->table_exists('trifase_cancelamentos') && $this->db->where('os_id', (int) $id)->count_all_results('trifase_cancelamentos')) {
            $this->response(['status' => false, 'message' => 'OS com histórico de cancelamento não pode ser excluída.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if ($this->db->table_exists('trifase_os_custos') && $this->db->where('os_id', (int) $id)->count_all_results('trifase_os_custos')) {
            $this->response(['status' => false, 'message' => 'OS com custos históricos não pode ser excluída.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (trifaseAtendimentoDaOs($this->db, (int) $id) !== null) {
            $this->response(['status' => false, 'message' => 'OS com conclusão técnica registrada: exclusão bloqueada.'], 409);
            return;
        }
        if (trifaseOrcamentoTemHistorico($this->db, (int) $id)) {
            $this->response(['status' => false, 'message' => 'OS com histórico de orçamento: exclusão bloqueada.'], 409);
            return;
        }
        if (trifaseEquipamentoDaOs($this->db, (int) $id) !== null) {
            $this->response(['status' => false, 'message' => 'OS com histórico de unidade identificada: exclusão bloqueada.'], 409);
            return;
        }
        if (trifaseEntregaTemHistorico($this->db, (int) $id)) {
            $this->response(['status' => false, 'message' => 'OS com histórico de entrega: exclusão bloqueada.'], 409);
            return;
        }
        if (trifaseFinanceiroOsGerida($this->db, (int) $id)) {
            $this->response(['status' => false, 'message' => 'OS com histórico financeiro: exclusão bloqueada.'], 409);
            return;
        }
        $os = $this->os_model->getByIdCobrancas($id);
        if ($os == null) {
            $os = $this->os_model->getById($id);
            if ($os == null) {
                $this->response([
                    'status' => false,
                    'message' => 'Erro ao tentar excluir OS!',
                ], REST_Controller::HTTP_BAD_REQUEST);
            }
        }

        if (isset($os->idCobranca) != null) {
            if ($os->status == 'canceled') {
                $this->os_model->delete('cobrancas', 'os_id', $id);
            } else {
                $this->response([
                    'status' => false,
                    'message' => 'Existe uma cobrança associada a esta OS, deve cancelar e/ou excluir a cobrança primeiro!',
                ], REST_Controller::HTTP_BAD_REQUEST);
            }
        }

        $osStockRefund = $this->os_model->getById($id);
        //Verifica para poder fazer a devolução do produto para o estoque caso OS seja excluida.
        if (strtolower($osStockRefund->status) != 'cancelado') {
            $this->devolucaoEstoque($id);
        }

        $this->os_model->delete('servicos_os', 'os_id', $id);
        $this->os_model->delete('produtos_os', 'os_id', $id);
        $this->os_model->delete('anexos', 'os_id', $id);

        if ((int) $os->faturado === 1) {
            $this->os_model->delete('lancamentos', 'descricao', "Fatura de OS - #{$id}");
        }

        if ($this->os_model->delete('os', 'idOs', $id)) {
            $this->log_app('Removeu uma OS ID' . $id);
            $this->response([
                'status' => true,
                'message' => 'OS excluída com sucesso!',
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível excluir a OS Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function desconto_post($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }
        if (! $this->verValoresDaOs()) {
            $this->response(['status' => false, 'message' => 'Use o painel para incluir itens pelo preço do cadastro. Preços e descontos exigem permissão financeira.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }

        $os = $this->osParaEditar($id, 'Desconto não pode ser adicionado. OS Faturada/Cancelada');
        if ($this->db->table_exists('trifase_orcamento_versoes')
            && $this->db->where('os_id', (int) $os->idOs)->count_all_results('trifase_orcamento_versoes') > 0) {
            $this->response(['status' => false, 'message' => 'Use a negociação do orçamento para alterar descontos nesta OS.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }

        $tipo = $this->post('tipoDesconto', true) ?: 'real';
        $desconto = $this->post('desconto', true);
        if ($desconto === null || $desconto === '') {
            $this->response([
                'status' => false,
                'message' => 'Campo Desconto obrigatório',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        // O valor com desconto é sempre calculado aqui, sobre o total dos
        // itens; o valor_desconto que o app enviava não é mais usado.
        $totais = $this->os_model->totais($os);
        [$data, $erros] = osCalcularDesconto($totais['bruto'], $tipo, $desconto);

        if ($erros !== []) {
            $this->response([
                'status' => false,
                'message' => reset($erros),
                'errors' => $erros,
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        if ($this->os_model->edit('os', $data, 'idOs', (int) $os->idOs)) {
            $this->log_app('Adicionou um desconto na OS. ID: ' . $id);
            $this->response([
                'status' => true,
                'message' => 'Desconto adicionado com sucesso!',
            ], REST_Controller::HTTP_CREATED);
        }

        $this->response([
            'status' => false,
            'message' => 'Ocorreu um erro ao tentar adicionar desconto à OS.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function produtos_post($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }
        if (! $this->verValoresDaOs()) {
            $this->response(['status' => false, 'message' => 'Use o painel para incluir itens pelo preço do cadastro. Preços e descontos exigem permissão financeira.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }

        $_POST = (array) json_decode(trim(file_get_contents('php://input')));
        $_POST['idOsProduto'] = $id;

        $this->load->library('form_validation');

        if ($this->form_validation->run('adicionar_produto_os') === false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.', 'Erro ao tentar inserir produto na OS. OS Não encontrada!');
        $this->bloquearItemNegociado($os);
        $this->validarValoresDoItem($this->post('preco', true), $this->post('quantidade', true));
        if (floor((float) $this->post('quantidade', true)) !== (float) $this->post('quantidade', true)) {
            $this->response(['status' => false, 'message' => 'A quantidade de produto deve ser inteira.'], 422);
            return;
        }

        if (! $this->os_model->getProdutoCadastro((int) $this->post('idProduto', true))) {
            $this->response([
                'status' => false,
                'message' => 'Produto não encontrado.',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $data = [
            'produtos_id' => $this->post('idProduto', true),
            'preco' => $this->post('preco', true),
            'quantidade' => $this->post('quantidade', true),
            'subTotal' => $this->post('preco', true) * $this->post('quantidade', true),
            'os_id' => $id,
        ];

        $baixarEstoque = $this->validarBaixaEstoque();
        if ($this->os_model->add('produtos_os', $data)) {
            $lastProdutoOs = $this->os_model->getProdutoDaOs((int) $id, (int) $this->db->insert_id());

            $this->load->model('produtos_model');

            if ($baixarEstoque) {
                $this->produtoEstoque((int) $id, (int) $lastProdutoOs->idProdutos_os, (int) $this->post('idProduto', true), (int) $this->post('quantidade', true), '-');
            }

            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $id);
            $this->db->update('os');

            $this->log_app('Adicionou produto a uma OS. ID (OS): ' . $id);

            $result = $lastProdutoOs;
            unset($result->descricao);
            $result->produto = $this->produtos_model->getById($this->post('idProduto', true));
            if (! $this->permission->checkPermission($this->logged_user()->level, 'vCustoInterno')) {
                $result->produto = apiProdutoSemCusto($result->produto);
            }

            $this->response([
                'status' => true,
                'message' => 'Produto adicinado com sucesso!',
                'result' => $result,
            ], REST_Controller::HTTP_CREATED);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível adicionar o Produto. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function produtos_put($id, $idProdutos_os)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }
        if (! $this->verValoresDaOs()) {
            $this->response(['status' => false, 'message' => 'Use o painel para incluir itens pelo preço do cadastro. Preços e descontos exigem permissão financeira.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }

        if (! $id || ! $idProdutos_os) {
            $this->response([
                'status' => false,
                'message' => 'Informe a OS e o Produto',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.');
        $this->bloquearItemNegociado($os);
        $ddAntigo = $this->os_model->getProdutoDaOs((int) $id, (int) $idProdutos_os);
        if (! $ddAntigo) {
            $this->response([
                'status' => false,
                'message' => 'Não foi encontrado esse Produto na OS.',
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        $this->validarValoresDoItem($this->put('preco', true), $this->put('quantidade', true));
        if (floor((float) $this->put('quantidade', true)) !== (float) $this->put('quantidade', true)) {
            $this->response(['status' => false, 'message' => 'A quantidade de produto deve ser inteira.'], 422);
            return;
        }

        $subTotal = $this->put('preco', true) * $this->put('quantidade', true);

        $data = [
            'quantidade' => $this->put('quantidade', true),
            'preco' => $this->put('preco', true),
            'subTotal' => $subTotal,
        ];

        // Preço ou quantidade novos invalidam o desconto individual do item
        // (#2880), que a API não mexe: o item volta a valer preço x quantidade.
        if ($this->os_model->descontoPorItemDisponivel()) {
            $data += ['desconto' => 0, 'tipo_desconto' => null];
        }

        $diferenca = (int) $data['quantidade'] - (int) $ddAntigo->quantidade;
        $baixarEstoque = $diferenca > 0 && $this->validarBaixaEstoque();
        $descontoGlobalDesatualizado = $this->edicaoMudaTotalComercial($ddAntigo, (float) $subTotal);

        // Uma única unidade de trabalho: devolução de estoque, item e trio de
        // desconto da OS. A transação abre antes da primeira escrita alcançável
        // e qualquer falha reverte tudo antes de responder.
        $transacaoAberta = $descontoGlobalDesatualizado || $diferenca < 0 || $baixarEstoque;
        if ($transacaoAberta && ! $this->iniciarTransacao()) {
            $this->response([
                'status' => false,
                'message' => 'Não foi possível editar o Produto da OS. Avise ao Administrador.',
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

            return;
        }

        if ($diferenca < 0) {
            try {
                $this->movimentarEstoqueDoItem((int) $id, (int) $idProdutos_os, (int) $ddAntigo->produtos_id, -$diferenca, '+');
            } catch (DomainException $e) {
                $this->db->trans_rollback();
                $this->response(['status' => false, 'message' => $e->getMessage()], 422);
                return;
            } catch (RuntimeException $e) {
                $this->db->trans_rollback();
                $this->response(['status' => false, 'message' => 'Não foi possível conciliar o estoque.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                return;
            }
        }

        try {
            $editou = $this->os_model->edit('produtos_os', $data, 'idProdutos_os', $idProdutos_os);
        } catch (Throwable $e) {
            if ($transacaoAberta) {
                $this->db->trans_rollback();
            }

            throw $e;
        }

        if ($editou) {
            if ($baixarEstoque) {
                try {
                    $this->movimentarEstoqueDoItem((int) $id, (int) $idProdutos_os, (int) $ddAntigo->produtos_id, $diferenca, '-');
                } catch (DomainException $e) {
                    $this->db->trans_rollback();
                    $this->response(['status' => false, 'message' => $e->getMessage()], 422);
                    return;
                } catch (RuntimeException $e) {
                    $this->db->trans_rollback();
                    $this->response(['status' => false, 'message' => 'Não foi possível conciliar o estoque.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                    return;
                }
            }

            if ($descontoGlobalDesatualizado && ! $this->limparDescontoGlobal((int) $id)) {
                $this->db->trans_rollback();

                $this->response([
                    'status' => false,
                    'message' => 'Não foi possível editar o Produto da OS. Avise ao Administrador.',
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

                return;
            }

            if ($transacaoAberta && (! $this->db->trans_status() || ! $this->db->trans_commit())) {
                $this->db->trans_rollback();

                $this->response([
                    'status' => false,
                    'message' => 'Não foi possível editar o Produto da OS. Avise ao Administrador.',
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

                return;
            }

            $this->log_app("Atualizou a quantidade do produto id <b>{$ddAntigo->produtos_id}</b> na OS id <b>{$id}</b> de <b>{$ddAntigo->quantidade}</b> para <b>{$this->put('quantidade', true)}</b>");

            $data['idProdutos_os'] = $idProdutos_os;

            $this->response([
                'status' => true,
                'message' => 'Produto da OS editado com sucesso!',
                'result' => $data,
            ], REST_Controller::HTTP_OK);
        }

        if ($transacaoAberta) {
            $this->db->trans_rollback();
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível editar o Produto da OS. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function produtos_delete($id, $idProdutos_os)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.', 'Não foi possível excluir o Produto da OS.');
        $this->bloquearItemNegociado($os);

        $ddAntigo = $this->os_model->getProdutoDaOs((int) $id, (int) $idProdutos_os);

        if (! $ddAntigo) {
            $this->response([
                'status' => false,
                'message' => 'Não foi encontrado esse Produto na OS.',
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        $this->produtoEstoque((int) $id, (int) $idProdutos_os, (int) $ddAntigo->produtos_id, (int) $ddAntigo->quantidade, '+');
        if ($this->os_model->delete('produtos_os', 'idProdutos_os', $idProdutos_os)) {

            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $id);
            $this->db->update('os');

            $this->log_app('Removeu produto de uma OS. ID (OS): ' . $id);

            $this->response([
                'status' => true,
                'message' => 'Produto da OS excluído com sucesso!',
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível excluir o Produto da OS. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function servicos_post($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }
        if (! $this->verValoresDaOs()) {
            $this->response(['status' => false, 'message' => 'Use o painel para incluir itens pelo preço do cadastro. Preços e descontos exigem permissão financeira.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }

        $_POST = (array) json_decode(trim(file_get_contents('php://input')));
        $_POST['idOsServico'] = $id;

        $this->load->library('form_validation');

        if ($this->form_validation->run('adicionar_servico_os') === false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.', 'Erro ao tentar inserir serviço na OS. OS Não encontrada!');
        $this->bloquearItemNegociado($os);
        $this->validarValoresDoItem($this->post('preco', true), $this->post('quantidade', true));

        if (! $this->os_model->getServicoCadastro((int) $this->post('idServico', true))) {
            $this->response([
                'status' => false,
                'message' => 'Serviço não encontrado.',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $data = [
            'servicos_id' => $this->post('idServico', true),
            'quantidade' => $this->post('quantidade', true),
            'preco' => $this->post('preco', true),
            'subTotal' => $this->post('preco', true) * $this->post('quantidade', true),
            'os_id' => $id,
        ];

        if ($this->os_model->add('servicos_os', $data)) {
            // Identidade da inclusão: o id gerado nesta conexão, lido pela OS.
            // O maior id global pode ser de outra OS (ACH-033).
            $idServicoOs = (int) $this->db->insert_id();
            $lastServicoOs = $this->os_model->getServicoDaOs((int) $id, $idServicoOs);

            if ($lastServicoOs === null) {
                $this->response([
                    'status' => false,
                    'message' => 'Não foi possível adicionar o Serviço. Avise ao Administrador.',
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

                return;
            }

            $this->load->model('servicos_model');

            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $id);
            $this->db->update('os');

            $this->log_app('Adicionou serviço a uma OS. ID (OS): ' . $id);

            $result = $lastServicoOs;
            unset($result->servico);
            $result->servico = $this->servicos_model->getById($this->post('idServico', true));

            $this->response([
                'status' => true,
                'message' => 'Serviço adicinado com sucesso!',
                'result' => $result,
            ], REST_Controller::HTTP_CREATED);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível adicionar o Serviço. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function servicos_put($id, $idServicos_os)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }
        if (! $this->verValoresDaOs()) {
            $this->response(['status' => false, 'message' => 'Use o painel para incluir itens pelo preço do cadastro. Preços e descontos exigem permissão financeira.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }

        if (! $id || ! $idServicos_os) {
            $this->response([
                'status' => false,
                'message' => 'Informe a OS e o Serviço',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.');
        $this->bloquearItemNegociado($os);
        $ddAntigo = $this->os_model->getServicoDaOs((int) $id, (int) $idServicos_os);
        if (! $ddAntigo) {
            $this->response([
                'status' => false,
                'message' => 'Não foi encontrado esse Serviço na OS.',
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        $this->validarValoresDoItem($this->put('preco', true), $this->put('quantidade', true));

        $subTotal = $this->put('preco', true) * $this->put('quantidade', true);

        $data = [
            'quantidade' => $this->put('quantidade', true),
            'preco' => $this->put('preco', true),
            'subTotal' => $subTotal,
        ];

        // Preço ou quantidade novos invalidam o desconto individual do item
        // (#2880), que a API não mexe: o item volta a valer preço x quantidade.
        if ($this->os_model->descontoPorItemDisponivel()) {
            $data += ['desconto' => 0, 'tipo_desconto' => null];
        }

        $descontoGlobalDesatualizado = $this->edicaoMudaTotalComercial($ddAntigo, (float) $subTotal);
        $transacaoAberta = $descontoGlobalDesatualizado;
        if ($transacaoAberta && ! $this->iniciarTransacao()) {
            $this->response([
                'status' => false,
                'message' => 'Não foi possível editar o Serviço da OS. Avise ao Administrador.',
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

            return;
        }

        try {
            $editou = $this->os_model->edit('servicos_os', $data, 'idServicos_os', $idServicos_os);
        } catch (Throwable $e) {
            if ($transacaoAberta) {
                $this->db->trans_rollback();
            }

            throw $e;
        }

        if ($editou) {
            if ($descontoGlobalDesatualizado && ! $this->limparDescontoGlobal((int) $id)) {
                $this->db->trans_rollback();

                $this->response([
                    'status' => false,
                    'message' => 'Não foi possível editar o Serviço da OS. Avise ao Administrador.',
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

                return;
            }

            if ($descontoGlobalDesatualizado && (! $this->db->trans_status() || ! $this->db->trans_commit())) {
                $this->db->trans_rollback();

                $this->response([
                    'status' => false,
                    'message' => 'Não foi possível editar o Serviço da OS. Avise ao Administrador.',
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

                return;
            }

            $this->log_app("Atualizou a quantidade do Serviço id <b>{$ddAntigo->servicos_id}</b> na OS id <b>{$id}</b> para <b>{$this->put('quantidade', true)}</b>");

            $data['idServicos_os'] = $idServicos_os;

            $this->response([
                'status' => true,
                'message' => 'Serviço da OS editado com sucesso!',
                'result' => $data,
            ], REST_Controller::HTTP_OK);
        }

        if ($transacaoAberta) {
            $this->db->trans_rollback();
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível editar o Serviço da OS. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function servicos_delete($id, $idServicos_os)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.', 'Não foi possível excluir o Serviço da OS.');
        $this->bloquearItemNegociado($os);

        if (! $this->os_model->getServicoDaOs((int) $id, (int) $idServicos_os)) {
            $this->response([
                'status' => false,
                'message' => 'Não foi encontrado esse Serviço na OS.',
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        if ($this->os_model->delete('servicos_os', 'idServicos_os', $idServicos_os)) {
            $this->log_app('Removeu Serviço de uma OS. ID (OS): ' . $id);
            $this->db->set('desconto', 0.00);
            $this->db->set('valor_desconto', 0.00);
            $this->db->set('tipo_desconto', null);
            $this->db->where('idOs', $id);
            $this->db->update('os');

            $this->response([
                'status' => true,
                'message' => 'Serviço da OS excluído com sucesso!',
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível excluir o Serviço da OS. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function anotacoes_post($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $_POST = (array) json_decode(trim(file_get_contents('php://input')));
        $_POST['os_id'] = $id;

        $this->load->library('form_validation');

        if ($this->form_validation->run('anotacoes_os') == false) {
            $this->response([
                'status' => false,
                'message' => validation_errors(),
            ], REST_Controller::HTTP_BAD_REQUEST);
        }

        $this->osParaEditar($id, 'OS cancelada não pode ser alterada.', 'OS não encontrada.', true);

        $data = [
            'anotacao' => "[{$this->logged_user()->usuario->nome}] " . $this->post('anotacao', true),
            'data_hora' => date('Y-m-d H:i:s'),
            'os_id' => $id,
        ];

        if ($this->os_model->add('anotacoes_os', $data)) {
            // Mesmo critério do serviço: id desta inclusão, escopado à OS.
            $idAnotacao = (int) $this->db->insert_id();
            $lastAnotacao = $this->os_model->getAnotacaoDaOs((int) $id, $idAnotacao);

            if ($lastAnotacao === null) {
                $this->response([
                    'status' => false,
                    'message' => 'Não foi possível adicionar Anotação. Avise ao Administrador.',
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);

                return;
            }

            $this->log_app('Adicionou anotação a uma OS. ID (OS): ' . $id);

            $result = [
                'idAnotacoes' => $lastAnotacao->idAnotacoes,
                'anotacao' => $this->post('anotacao', true),
            ];

            $this->response([
                'status' => true,
                'message' => 'Anotação adicinada com sucesso!',
                'result' => $result,
            ], REST_Controller::HTTP_CREATED);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível adicionar Anotação. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    public function anotacoes_delete($id, $idAnotacao)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $this->osParaEditar($id, 'OS cancelada não pode ser alterada.', 'OS não encontrada.', true);

        if (! $this->os_model->getAnotacaoDaOs((int) $id, (int) $idAnotacao)) {
            $this->response([
                'status' => false,
                'message' => 'Anotação não encontrada nesta OS.',
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        if ($this->os_model->delete('anotacoes_os', 'idAnotacoes', $idAnotacao)) {
            $this->log_app('Removeu anotação de uma OS. ID (OS): ' . $id);

            $this->response([
                'status' => true,
                'message' => 'Anotação excluída com sucesso!',
            ], REST_Controller::HTTP_OK);
        }

        $this->response([
            'status' => false,
            'message' => 'Não foi possível excluir a Anotação. Avise ao Administrador.',
        ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
    }

    /** Arquivo (ou miniatura com ?miniatura=1) de um anexo da OS, servido de STORAGE_PATH. */
    public function anexos_get($id, $idAnexo = null)
    {
        if (! $this->permission->checkPermission($this->logged_user()->level, 'vOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Visualizar Ordens de Serviços',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        $anexo = is_numeric($idAnexo) ? $this->os_model->getAnexoDaOs((int) $id, (int) $idAnexo) : null;
        $arquivo = $anexo ? armazenamentoArquivoDoAnexo($anexo, $this->get('miniatura') !== null) : null;

        if ($arquivo === null) {
            $this->response([
                'status' => false,
                'message' => 'Anexo não encontrado.',
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        armazenamentoEnviar($arquivo, 'anexo-' . (int) $anexo->idAnexos . '.' . strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)));
    }

    public function anexos_post($id)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        // Anexo é alteração técnica da OS: mesma guarda de editabilidade usada
        // pelos itens e pela anotação, antes de criar pasta ou carregar upload
        // (ACH-034). Não usa a sessão do painel, e sim a permissão JWT já
        // conferida acima.
        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.', 'Ordem de serviço não encontrada.', true);

        $id = (int) $os->idOs;

        $this->load->library('upload');
        $this->load->library('image_lib');

        // Pasta relativa a STORAGE_PATH, fora de assets/ (#2872).
        $relativo = 'anexos/' . date('m-Y') . '/OS-' . $id;
        $directory = armazenamentoPasta($relativo . '/thumbs') !== null ? armazenamentoPasta($relativo) : null;

        if ($directory === null) {
            $this->response([
                'status' => false,
                'message' => 'Não foi anexar o arquivo.',
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
        }

        $this->upload->initialize(armazenamentoConfigUpload($directory, armazenamentoExtensoesAnexo()));

        $error = [];
        $ultimo = null;

        foreach ($_FILES as $field_name => $file) {
            if (! armazenamentoReceber($this->upload, $field_name)) {
                $error['upload'][] = $this->upload->display_errors();

                continue;
            }

            $upload_data = $this->upload->data();

            if (($erroConteudo = armazenamentoValidarEnvio($upload_data)) !== null) {
                $error['upload'][] = $erroConteudo;

                continue;
            }

            $nome = $upload_data['file_name'];
            $thumb = '';

            if ($upload_data['is_image'] == 1) {
                $this->image_lib->clear();
                $this->image_lib->initialize([
                    'source_image' => $upload_data['full_path'],
                    'new_image' => $upload_data['file_path'] . 'thumbs' . DIRECTORY_SEPARATOR . 'thumb_' . $nome,
                    'width' => 200,
                    'height' => 125,
                ]);

                if (! $this->image_lib->resize()) {
                    $error['resize'][] = $this->image_lib->display_errors();

                    continue;
                }

                $thumb = 'thumb_' . $nome;
            }

            if (! $this->os_model->anexar($id, $nome, '', $thumb, $relativo)) {
                $error['db'][] = 'Erro ao inserir no banco de dados.';

                continue;
            }

            $ultimo = ['idAnexos' => $this->db->insert_id(), 'anexo' => $nome, 'thumb' => $thumb];
        }

        if (count($error) > 0 || $ultimo === null) {
            $this->response([
                'status' => false,
                'message' => 'Ocorreu um erro ao processar o arquivo.',
                'result' => $error,
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
        }

        $retorno = [
            'idAnexos' => $ultimo['idAnexos'],
            'url' => site_url('api/v1/os/' . $id . '/anexos/' . $ultimo['idAnexos']),
            'anexo' => $ultimo['anexo'],
            'thumb' => $ultimo['thumb'],
        ];

        $this->log_app('Adicionou anexo(s) a uma OS. ID (OS): ' . $id);
        $this->response([
            'status' => true,
            'message' => 'Arquivo anexado com sucesso!',
            'result' => $retorno,
        ], REST_Controller::HTTP_CREATED);
    }

    public function anexos_delete($id, $idAnexo)
    {
        $this->logged_user();
        require_once APPPATH . 'helpers/trifase_estoque_helper.php';
        if (trifaseEstoqueHabilitado()) {
            $this->response(['status' => false, 'message' => 'Use as operações auditáveis do painel para preservar estoque e custos.'], REST_Controller::HTTP_FORBIDDEN);
            return;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            $this->response([
                'status' => false,
                'message' => 'Você não está autorizado a Editar OS!',
            ], REST_Controller::HTTP_UNAUTHORIZED);
        }

        // Mesma guarda técnica: recusa antes de apagar arquivo, miniatura ou
        // metadado. A ausência/vínculo do anexo mantém o erro legado abaixo.
        $os = $this->osParaEditar($id, 'OS Faturada/Cancelada não pode ser alterada.', 'Ordem de serviço não encontrada.', true);

        $anexo = is_numeric($idAnexo) ? $this->os_model->getAnexoDaOs((int) $os->idOs, (int) $idAnexo) : null;
        if (! $anexo) {
            $this->response(['status' => false, 'message' => 'Erro ao tentar excluir anexo.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
            return;
        }

        $original = $this->classificarArquivoAnexo((string) $anexo->path, (string) $anexo->anexo, false);
        $thumb = ((string) ($anexo->thumb ?? '')) !== ''
            ? $this->classificarArquivoAnexo((string) $anexo->path, (string) $anexo->thumb, true)
            : ['estado' => 'ausente'];

        if ($original['estado'] === 'invalido' || $thumb['estado'] === 'invalido') {
            $this->response(['status' => false, 'message' => 'O anexo aponta para um caminho inválido ou fora da área permitida. Nada foi removido.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
            return;
        }

        $compartilhado = $this->anexoCompartilhado((int) $anexo->idAnexos, $anexo, $original, $thumb);
        if ($compartilhado === null) {
            $this->response(['status' => false, 'message' => 'Não foi possível verificar se o anexo é compartilhado. Nada foi removido.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
            return;
        }

        if (! $this->removerRegistroAnexo($anexo, (int) $os->idOs)) {
            $this->response(['status' => false, 'message' => 'Não foi possível confirmar a exclusão do anexo. O metadado pode ter sido excluído; os arquivos não foram removidos e precisam de verificação.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
            return;
        }

        if ($compartilhado) {
            $this->log_app('Metadado de anexo excluído; conteúdo compartilhado preservado. ID (OS): ' . $id);
            $this->response(['status' => true, 'message' => 'Anexo excluído com sucesso!'], REST_Controller::HTTP_OK);
            return;
        }

        $falhas = [];
        foreach ([$original, $thumb] as $info) {
            if ($info['estado'] !== 'arquivo') {
                continue;
            }
            if (! $this->removerArquivoAnexo($info)) {
                $falhas[] = $this->referenciaAnexo($info);
            }
        }

        if ($falhas !== []) {
            $referencias = 'anexo=' . (int) $anexo->idAnexos . ' os=' . (int) $os->idOs . ' retidos=' . implode('; ', $falhas);
            log_message('error', 'Anexo excluído do banco, conteúdo retido: ' . $referencias);
            $this->log_app('Removeu metadado de anexo; conteúdo retido para verificação. ID (OS): ' . $id);
            $this->response(['status' => false, 'message' => 'O metadado foi excluído, mas o conteúdo não pôde ser removido. O arquivo ficou retido para verificação.'], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
            return;
        }

        $this->log_app('Removeu anexo de uma OS. ID (OS): ' . $id);
        $this->response(['status' => true, 'message' => 'Anexo excluído com sucesso!'], REST_Controller::HTTP_OK);
    }

    /**
     * DELETE condicionado ao snapshot exato (id, OS, path, anexo, thumb) e ao
     * resultado confirmado da query. Não confirma zero por leitura posterior.
     */
    private function removerRegistroAnexo(object $snapshot, int $osId): bool
    {
        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $this->db->where('idAnexos', (int) $snapshot->idAnexos)->where('os_id', $osId);
            foreach (['path', 'anexo', 'thumb'] as $coluna) {
                $valor = $snapshot->$coluna ?? null;
                if ($valor === null) {
                    $this->db->where($coluna, null);
                } elseif ($this->db->dbdriver === 'mysqli') {
                    $this->db->where('CAST(' . $coluna . ' AS BINARY) = ' . $this->db->escape((string) $valor), null, false);
                } else {
                    $this->db->where($coluna, $valor);
                }
            }
            $removeu = $this->db->delete('anexos');
            $afetadas = (int) $this->db->affected_rows();
        } catch (Throwable $e) {
            return false;
        } finally {
            $this->db->db_debug = $debugAnterior;
        }

        return $removeu === true && $afetadas === 1;
    }

    /**
     * Resolve o arquivo do anexo sem seguir symlink e restrito a
     * STORAGE_PATH/anexos ou à raiz legada assets/anexos. Distingue ausente
     * comprovado de inválido/incerto.
     *
     * @return array{estado: string, caminho?: string, dev?: int, ino?: int, relativo?: string, rotulo?: string}
     */
    private function classificarArquivoAnexo(string $pasta, string $nome, bool $miniatura): array
    {
        $pasta = rtrim(str_replace('\\', '/', $pasta), '/');
        if ($nome === '' || $pasta === '' || basename($nome) !== $nome || str_contains($nome, "\0")
            || in_array('..', explode('/', $pasta), true) || str_contains($pasta, "\0")) {
            return ['estado' => 'invalido'];
        }

        $sufixo = $pasta . '/' . ($miniatura ? 'thumbs/' : '') . $nome;

        if (armazenamentoCaminhoAbsoluto($pasta)) {
            foreach ([[armazenamentoRaiz(), 'storage'], [FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'anexos', 'legado']] as [$raiz, $rotulo]) {
                $raizReal = realpath($raiz);
                if ($raizReal === false || ! str_starts_with($pasta, $raizReal . DIRECTORY_SEPARATOR)) {
                    continue;
                }
                $relativo = substr($pasta, strlen($raizReal) + 1) . '/' . ($miniatura ? 'thumbs/' : '') . $nome;
                if (! $this->relativoAnexoPermitido($relativo, $rotulo)) {
                    return ['estado' => 'invalido'];
                }
                $resultado = $this->validarArquivoAnexo($raizReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativo), $raizReal);
                if ($resultado['estado'] === 'arquivo') {
                    $resultado['relativo'] = $relativo;
                    $resultado['rotulo'] = $rotulo;
                    $resultado['pasta'] = $pasta;
                    $resultado['nome'] = $nome;
                    $resultado['miniatura'] = $miniatura;

                    return $resultado;
                }

                return $resultado;
            }

            return ['estado' => 'invalido'];
        }

        if (str_starts_with($pasta, 'assets/anexos/')) {
            $raizLegado = realpath(FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'anexos');
            if ($raizLegado === false) {
                return ['estado' => 'invalido'];
            }
            $relativo = substr($pasta, strlen('assets/anexos/')) . '/' . ($miniatura ? 'thumbs/' : '') . $nome;
            $resultado = $this->validarArquivoAnexo($raizLegado . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativo), $raizLegado);
            if ($resultado['estado'] === 'arquivo') {
                $resultado['relativo'] = $relativo;
                $resultado['rotulo'] = 'legado';
                $resultado['pasta'] = $pasta;
                $resultado['nome'] = $nome;
                $resultado['miniatura'] = $miniatura;
            }

            return $resultado;
        }

        if (! $this->relativoAnexoPermitido($sufixo, 'storage')) {
            return ['estado' => 'invalido'];
        }

        $raiz = realpath(armazenamentoRaiz());
        if ($raiz === false || ! is_dir($raiz)) {
            return ['estado' => 'invalido'];
        }

        $resultado = $this->validarArquivoAnexo($raiz . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sufixo), $raiz);
        if ($resultado['estado'] === 'arquivo') {
            $resultado['relativo'] = $sufixo;
            $resultado['rotulo'] = 'storage';
            $resultado['pasta'] = $pasta;
            $resultado['nome'] = $nome;
            $resultado['miniatura'] = $miniatura;
        }

        return $resultado;
    }

    /** Só a subárvore anexos é aceita; o legado exige assets/anexos. */
    private function relativoAnexoPermitido(string $relativo, string $rotulo): bool
    {
        if ($rotulo === 'legado') {
            return $relativo !== '' && ! str_starts_with($relativo, '/');
        }

        return $relativo === 'anexos' || str_starts_with($relativo, 'anexos/');
    }

    /**
     * Valida cada componente do caminho dentro da raiz. Ausente só quando o pai
     * é um diretório real, pesquisável e a listagem prova a ausência exata.
     *
     * @return array{estado: string, caminho?: string, dev?: int, ino?: int}
     */
    private function validarArquivoAnexo(string $candidato, string $raizReal): array
    {
        $raiz = rtrim($raizReal, DIRECTORY_SEPARATOR);
        $partes = explode(DIRECTORY_SEPARATOR, substr($candidato, strlen($raiz) + 1));
        $atual = $raiz;
        $ultimo = array_pop($partes);
        foreach ($partes as $parte) {
            if ($parte === '') {
                return ['estado' => 'invalido'];
            }
            $atual .= DIRECTORY_SEPARATOR . $parte;
            clearstatcache(true, $atual);
            $st = @lstat($atual);
            if ($st === false) {
                return $this->ausenciaComprovadaAnexo(dirname($atual), basename($atual)) ? ['estado' => 'ausente'] : ['estado' => 'invalido'];
            }
            if (is_link($atual) || (($st['mode'] & 0170000) !== 0040000)) {
                return ['estado' => 'invalido'];
            }
            $real = realpath($atual);
            if ($real === false || ! str_starts_with($real, $raiz . DIRECTORY_SEPARATOR)) {
                return ['estado' => 'invalido'];
            }
            $atual = $real;
        }

        if ($ultimo === '') {
            return ['estado' => 'invalido'];
        }

        $arquivo = $atual . DIRECTORY_SEPARATOR . $ultimo;
        clearstatcache(true, $arquivo);
        $st = @lstat($arquivo);
        if ($st === false) {
            return $this->ausenciaComprovadaAnexo($atual, $ultimo) ? ['estado' => 'ausente'] : ['estado' => 'invalido'];
        }
        if (is_link($arquivo) || (($st['mode'] & 0170000) !== 0100000)) {
            return ['estado' => 'invalido'];
        }
        $real = realpath($arquivo);
        if ($real === false || ! str_starts_with($real, $raiz . DIRECTORY_SEPARATOR)) {
            return ['estado' => 'invalido'];
        }

        return ['estado' => 'arquivo', 'caminho' => $real, 'dev' => $st['dev'], 'ino' => $st['ino']];
    }

    /** Ausência comprovada só com pai real, pesquisável e listagem bem-sucedida. */
    private function ausenciaComprovadaAnexo(string $pai, string $nome): bool
    {
        clearstatcache(true, $pai);
        if (! is_dir($pai) || ! is_executable($pai) || is_link($pai)) {
            return false;
        }
        $nomes = @scandir($pai);
        if (! is_array($nomes)) {
            return false;
        }
        foreach ($nomes as $item) {
            if ($item === $nome || strcasecmp($item, $nome) === 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * true = compartilhado; false = exclusivo; null = consulta incerta.
     * Procura os dois nomes em anexo/thumb de qualquer outra linha,
     * independentemente do path (alias conservador, sem perda).
     */
    private function anexoCompartilhado(int $idAnexo, object $anexo, array $original, array $thumb): ?bool
    {
        foreach ([$original, $thumb] as $info) {
            if ($info['estado'] !== 'arquivo') {
                continue;
            }
            clearstatcache(true, (string) $info['caminho']);
            $st = @lstat((string) $info['caminho']);
            if (! is_array($st)) {
                return null;
            }
            if ((int) $st['nlink'] > 1) {
                return true;
            }
        }

        $nomes = [];
        foreach ([$anexo->anexo ?? '', $anexo->thumb ?? ''] as $valor) {
            $nome = basename((string) $valor);
            if ($nome !== '' && $nome !== '.' && $nome !== '..') {
                $nomes[$nome] = true;
            }
        }
        if ($nomes === []) {
            return false;
        }

        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $this->db->select('idAnexos')->where('idAnexos !=', $idAnexo)->group_start();
            $indice = 0;
            foreach (array_keys($nomes) as $nome) {
                if ($indice === 0) {
                    $this->db->where('anexo', $nome)->or_where('thumb', $nome);
                } else {
                    $this->db->or_where('anexo', $nome)->or_where('thumb', $nome);
                }
                // O helper antigo aplica basename em outra row (ex.: sub/alias.txt).
                $this->db->or_like('anexo', '/' . $nome, 'before')->or_like('thumb', '/' . $nome, 'before');
                $indice++;
            }
            $this->db->group_end()->limit(1);
            $consulta = $this->db->get('anexos');
        } catch (Throwable $e) {
            return null;
        } finally {
            $this->db->db_debug = $debugAnterior;
        }

        if ($consulta === false || ! is_object($consulta)) {
            return null;
        }

        return $consulta->num_rows() > 0;
    }

    /** Remove o arquivo somente com identidade dev/ino e caminho revalidados. */
    private function removerArquivoAnexo(array $info): bool
    {
        $revalidado = $this->classificarArquivoAnexo(
            (string) ($info['pasta'] ?? ''),
            (string) ($info['nome'] ?? ''),
            (bool) ($info['miniatura'] ?? false)
        );
        if ($revalidado['estado'] !== 'arquivo'
            || $revalidado['caminho'] !== ($info['caminho'] ?? null)
            || $revalidado['dev'] !== ($info['dev'] ?? null)
            || $revalidado['ino'] !== ($info['ino'] ?? null)) {
            return false;
        }

        $arquivo = (string) $revalidado['caminho'];
        clearstatcache(true, $arquivo);
        $st = @lstat($arquivo);
        if (! is_array($st)
            || (($st['mode'] & 0170000) !== 0100000)
            || (int) $st['nlink'] > 1
            || $st['dev'] !== $info['dev']
            || $st['ino'] !== $info['ino']) {
            return false;
        }

        return @unlink($arquivo);
    }

    /** Referência sanitizada: rótulo de raiz + relativo validado. */
    private function referenciaAnexo(array $info): string
    {
        $relativo = (string) ($info['relativo'] ?? '');
        $rotulo = (string) ($info['rotulo'] ?? '');
        if ($relativo === '' || $rotulo === '') {
            return 'referencia=indisponivel';
        }

        return $rotulo . ':' . $relativo . ' sha256=' . substr(hash('sha256', $relativo), 0, 16);
    }

    /**
     * OS da URL para alterar: 404 se não existe e 403 se está faturada ou
     * cancelada (control_editos desligado), como no painel.
     */
    private function osParaEditar($id, string $mensagemFechada, string $mensagemInexistente = 'OS não encontrada.', bool $tecnica = false): object
    {
        if (! $tecnica && ctype_digit((string) $id)) {
            $this->travarFinanceiro((int) $id);
        }
        $os = ctype_digit((string) $id) ? $this->os_model->getById((int) $id) : null;
        if (! $os) {
            $this->response([
                'status' => false,
                'message' => $mensagemInexistente,
            ], REST_Controller::HTTP_NOT_FOUND);
        }

        // A API usa a permissão JWT já conferida pelo endpoint, não a sessão do painel.
        $tecnicoSeparado = $tecnica && (trifaseFinanceiroHabilitado() || trifaseFinanceiroOsGerida($this->db, (int) $id));
        $editavel = $tecnicoSeparado ? $os->status !== 'Cancelado' : $this->isEditable((int) $id);
        if (! $editavel) {
            $this->response([
                'status' => false,
                'message' => $mensagemFechada,
            ], REST_Controller::HTTP_FORBIDDEN);
        }

        return $os;
    }

    /** Preço e quantidade de um item: números dentro de limites razoáveis (400 se não). */
    private function validarValoresDoItem($preco, $quantidade): void
    {
        $valido = is_numeric($preco) && is_numeric($quantidade)
            && (float) $preco >= 0 && (float) $preco <= 99999999.99
            && (float) $quantidade > 0 && (float) $quantidade <= 999999;

        if (! $valido) {
            $this->response([
                'status' => false,
                'message' => 'Informe um preço (0 ou mais) e uma quantidade (maior que 0) válidos.',
            ], REST_Controller::HTTP_BAD_REQUEST);
        }
    }

    private function calcTotal($id)
    {
        $ordem = $this->os_model->getById($id);
        $produtos = $this->os_model->getProdutos($ordem->idOs);
        $servicos = $this->os_model->getServicos($ordem->idOs);

        $totalProdutos = 0;
        $totalServicos = 0;

        foreach ($produtos as $p) {
            $totalProdutos = $totalProdutos + $p->subTotal;
        }

        foreach ($servicos as $s) {
            $totalServicos = $totalServicos + osValorDoItem($s);
        }

        if ($totalProdutos != 0 || $totalServicos != 0) {
            return number_format(($ordem->valor_desconto != 0 ? $ordem->valor_desconto : ($totalProdutos + $totalServicos)), 2, '.');
        }

        return 0;
    }

    private function validarBaixaEstoque(): bool
    {
        $controleAtivo = (bool) $this->getConfig('control_estoque');
        if ($controleAtivo && ! trifaseRazaoEstoquePorLinhaDisponivel($this->db)) {
            $this->response(['status' => false, 'message' => 'Atualize o banco antes de registrar baixas de estoque da OS.'], 422);
        }

        return $controleAtivo;
    }

    private function produtoEstoque(int $os, int $item, int $produto, int $quantidade, string $operacao): void
    {
        if ($operacao === '+' && ! trifaseRazaoEstoquePorLinhaDisponivel($this->db)) {
            return;
        }
        $this->load->model('produtos_model');
        try {
            $this->produtos_model->updateEstoque($produto, $quantidade, $operacao, [
                'tipo' => $operacao === '+' ? 'os_devolucao' : 'os_saida',
                'origem' => 'OS #' . $os,
                'motivo' => 'Movimentação pela API da OS',
                'usuario' => (int) $this->logged_user()->usuario->idUsuarios,
                'linha_os' => ['os_id' => $os, 'os_item_id' => $item],
            ]);
        } catch (DomainException $e) {
            $this->response(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            $this->response(['status' => false, 'message' => 'Não foi possível conciliar o estoque.'], 500);
        }
    }

    private function enviarOsPorEmail($idOs, $remetentes, $assunto)
    {
        $dados = [];

        $this->load->model('mapos_model');
        $dados['result'] = $this->os_model->getById($idOs);
        if (! isset($dados['result']->email)) {
            return false;
        }

        $dados['produtos'] = $this->os_model->getProdutos($idOs);
        $dados['servicos'] = $this->os_model->getServicos($idOs);
        $dados['emitente'] = $this->mapos_model->getEmitente();
        $emitente = $dados['emitente'];
        if (! isset($emitente->email)) {
            return false;
        }

        $this->load->model('usuarios_model');
        $tecnico = $this->usuarios_model->getById($dados['result']->usuarios_id);
        $emailTecnico = mb_strtolower(trim((string) ($tecnico->email ?? '')));
        $tecnicoVeValores = isset($tecnico->permissoes_id)
            && $this->permission->checkPermission($tecnico->permissoes_id, 'vLancamento');
        $html = $this->load->view('os/emails/os', $dados, true);
        $htmlTecnico = $emailTecnico !== '' && ! $tecnicoVeValores
            ? $this->load->view('os/emails/os', ['verValoresEmailOs' => false] + $dados, true)
            : $html;

        $this->load->model('email_model');

        $remetentes = array_unique($remetentes);
        foreach ($remetentes as $remetente) {
            if ($remetente) {
                $headers = ['From' => $emitente->email, 'Subject' => $assunto, 'Return-Path' => ''];
                $email = [
                    'to' => $remetente,
                    'message' => mb_strtolower(trim($remetente)) === $emailTecnico ? $htmlTecnico : $html,
                    'status' => 'pending',
                    'date' => date('Y-m-d H:i:s'),
                    'headers' => json_encode($headers),
                ];
                $this->email_model->add('email_queue', $email);
            } else {
                $this->log_app('Email não adicionado a Lista de envio de e-mails. Verifique se o remetente esta cadastrado. OS ID: ' . $idOs);
            }
        }

        return true;
    }

    private function devolucaoEstoque($id): void
    {
        foreach ($this->os_model->getProdutos($id) as $p) {
            $this->produtoEstoque((int) $id, (int) $p->idProdutos_os, (int) $p->produtos_id, (int) $p->quantidade, '+');
        }
    }

    private function debitarEstoque($id): void
    {
        $produtos = $this->os_model->getProdutos($id);
        if (! $produtos || ! $this->validarBaixaEstoque()) {
            return;
        }
        foreach ($produtos as $p) {
            $this->produtoEstoque((int) $id, (int) $p->idProdutos_os, (int) $p->produtos_id, (int) $p->quantidade, '-');
        }
    }

    public function criarTextoWhats($os, $totalProdutos, $totalServico)
    {
        $this->load->model('mapos_model');
        $emitente = $this->mapos_model->getEmitente();

        $troca = [
            $os->nomeCliente,
            $os->idOs,
            $os->status,
            'R$ ' . ($os->desconto != 0 && $os->valor_desconto != 0 ? number_format($os->valor_desconto, 2, ',', '.') : number_format($totalProdutos + $totalServico, 2, ',', '.')),
            strip_tags($os->descricaoProduto),
            ($emitente ? $emitente->nome : ''),
            ($emitente ? $emitente->telefone : ''),
            strip_tags($os->observacoes),
            strip_tags($os->defeito),
            strip_tags($os->laudoTecnico),
            date(
                'd/m/Y',
                strtotime($os->dataFinal)
            ),
            date(
                'd/m/Y',
                strtotime($os->dataInicial)
            ),
            $os->garantia . ' dias',
        ];

        $textoBase = $this->getConfig('notifica_whats');

        $procura = ['{CLIENTE_NOME}', '{NUMERO_OS}', '{STATUS_OS}', '{VALOR_OS}', '{DESCRI_PRODUTOS}', '{EMITENTE}', '{TELEFONE_EMITENTE}', '{OBS_OS}', '{DEFEITO_OS}', '{LAUDO_OS}', '{DATA_FINAL}', '{DATA_INICIAL}', '{DATA_GARANTIA}'];
        $textoFinal = str_replace($procura, $troca, $textoBase);
        $textoFinal = strip_tags($textoFinal);

        return $textoFinal;
    }

    public function isEditable($id = null)
    {
        if (trifaseFinanceiroOsGerida($this->db, (int) $id)) {
            return false;
        }
        if (! $this->permission->checkPermission($this->logged_user()->level, 'eOs')) {
            return false;
        }

        if ($os = $this->os_model->getById($id)) {
            $osT = (int) ($os->status === 'Faturado' || $os->status === 'Cancelado' || $os->faturado == 1);
            if ($osT) {
                return $this->getConfig('control_editos') == '1';
            }
        }

        return true;
    }

    /**
     * A edição muda o total comercial efetivo quando preço/quantidade mudam o
     * subtotal ou quando o desconto individual do item é zerado por ela.
     */
    private function edicaoMudaTotalComercial(object $itemAntigo, float $subTotalNovo): bool
    {
        $descontoIndividual = (float) ($itemAntigo->desconto ?? 0) > 0 || ($itemAntigo->tipo_desconto ?? null) !== null;

        return $descontoIndividual || round($subTotalNovo, 2) !== round((float) ($itemAntigo->subTotal ?? 0), 2);
    }

    /**
     * Variante focal para o PUT: movimenta o estoque propagando o erro ao
     * chamador, que reverte a transação antes de responder. Preserva os mesmos
     * tipos de exceção do fluxo legado (DomainException 422, RuntimeException 500).
     */
    private function movimentarEstoqueDoItem(int $os, int $item, int $produto, int $quantidade, string $operacao): void
    {
        if ($operacao === '+' && ! trifaseRazaoEstoquePorLinhaDisponivel($this->db)) {
            return;
        }

        $this->load->model('produtos_model');
        $this->produtos_model->updateEstoque($produto, $quantidade, $operacao, [
            'tipo' => $operacao === '+' ? 'os_devolucao' : 'os_saida',
            'origem' => 'OS #' . $os,
            'motivo' => 'Movimentação pela API da OS',
            'usuario' => (int) $this->logged_user()->usuario->idUsuarios,
            'linha_os' => ['os_id' => $os, 'os_item_id' => $item],
        ]);
    }

    /** Ponto único de abertura de transação dos PUTs de item (seam testável). */
    protected function iniciarTransacao(): bool
    {
        return (bool) $this->db->trans_begin();
    }

    /** Sem desconto global válido, a OS volta a valer a soma dos itens. */
    protected function limparDescontoGlobal(int $idOs): bool
    {
        return (bool) $this->db->set('desconto', 0)
            ->set('valor_desconto', 0)
            ->set('tipo_desconto', null)
            ->where('idOs', $idOs)
            ->update('os');
    }
}
