<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'libraries/Trifase_financeiro_busca.php';
require_once APPPATH . 'libraries/Trifase_os_fila.php';
require_once APPPATH . 'helpers/trifase_entrega_helper.php';
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
require_once APPPATH . 'helpers/trifase_orcamento_helper.php';
require_once APPPATH . 'helpers/trifase_atendimento_helper.php';
require_once APPPATH . 'helpers/trifase_retorno_helper.php';
require_once APPPATH . 'helpers/trifase_interface_helper.php';

require_once APPPATH . 'helpers/trifase_estoque_helper.php';

class Os extends MY_Controller
{
    private ?Trifase_os_lock $financeiroLock = null;
    private ?object $equipamentoNovaOs = null;
    private array $entradaEquipamentoNovaOs = [];
    private ?string $erroEquipamentoNovaOs = null;
    /** Filtros da listagem, na query string (listagemFiltros()). */
    public const FILTROS = [
        'pesquisa' => 'texto',
        'status' => ['Orçamento', 'Negociação', 'Orçamento recusado', 'Aberto', 'Aprovado', 'Em Andamento', 'Aguardando Peças', 'Finalizado', 'Faturado', 'Cancelado'],
        'de' => 'texto',
        'ate' => 'texto',
        'financeiro' => ['nao_faturada', 'pendente', 'parcial', 'quitada', 'anterior', 'reembolsada', 'encerrada_garantia', 'cobranca_cancelada'],
        'saldo' => ['pendente'],
        'entrega' => ['todas', 'pendente', 'entregue'],
        'fila' => ['andamento', 'orcamentos', 'retirada', 'retornos', 'recusados', 'cancelamentos'],
    ];

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(['form', 'os']);
        $this->load->model('os_model');
        $this->data['menuOs'] = 'OS';
    }

    public function index()
    {
        $this->gerenciar();
    }

    /**
     * Listagem de OS migrada para os componentes da v5 (#2842), no padrão das
     * listagens (#2852): filtros na URL, paginação que os mantém e exclusão
     * confirmada em modal-confirm.
     */
    public function gerenciar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $filtros = $this->filtrosDaListagem();
        if (Trifase_financeiro_busca::ativo($filtros)) {
            redirect(site_url('financeiro/ordens') . listagemQuery($filtros));
            return;
        }
        $offset = (int) $this->uri->segment(3);
        $statusVisiveis = osStatusVisiveis($this->data['configuration']['os_status_list'] ?? null);
        $total = $this->os_model->contar($filtros, $statusVisiveis, true);

        $this->data['listaEntregaHabilitada'] = trifaseEntregaConsultaDisponivel($this->db);
        $this->data['listaFilas'] = Trifase_os_fila::opcoes($this->db);
        $this->data['filtros'] = $filtros;
        $this->data['total'] = $total;
        $this->data['status_ocultos'] = ! isset($filtros['pesquisa']) && ! isset($filtros['status']) && ! isset($filtros['fila']) && ! isset($filtros['entrega']) && $statusVisiveis !== null
            && array_diff(array_keys(OS_STATUS_VARIANTES), $statusVisiveis) !== [];
        $this->data['results'] = $this->os_model->listar($filtros, (int) $this->data['configuration']['per_page'], $offset, $statusVisiveis, true);
        $this->data['paginacao'] = $this->paginacao(site_url('os/gerenciar'), $total, $offset, null, $filtros);
        $this->data['pode'] = [
            'adicionar' => $this->permite('aOs'),
            'editar' => $this->permite('eOs'),
            'excluir' => $this->permite('dOs'),
        ];
        $this->data['controle_editos'] = ($this->data['configuration']['control_editos'] ?? '0') == '1';

        if ($this->data['pode']['adicionar']) {
            $this->data['topbar_acao'] = ['label' => 'Nova OS', 'icon' => 'plus', 'href' => site_url('os/adicionar')];
        }

        $this->load->helper('trifase_interface');
        // A listagem operacional não consulta nem exibe informações de cobrança.
        $this->data['listaVerFinanceiro'] = false;
        $this->data['listaVerTotal'] = $this->verValoresDaOs();
        $this->data['listaFinanceiro'] = [];
        $this->data['listaFinanceiroHabilitado'] = trifaseFinanceiroHabilitado();

        $this->data['view'] = 'os/os';

        return $this->layout();
    }

    /**
     * Filtros válidos da listagem: pesquisa (texto), status (um dos status de
     * OS) e as datas de/ate em AAAA-MM-DD (input type=date); data inválida é
     * descartada.
     *
     * @return array<string, string>
     */
    private function filtrosDaListagem(): array
    {
        $filtros = listagemFiltros(self::FILTROS, $this->input->get());

        if (isset($filtros['entrega']) && ! trifaseEntregaConsultaDisponivel($this->db)) {
            unset($filtros['entrega']);
        }

        if (isset($filtros['fila']) && ! isset(Trifase_os_fila::opcoes($this->db)[$filtros['fila']])) {
            unset($filtros['fila']);
        }

        if (! trifaseInterfacePiloto() || ! trifaseFinanceiroHabilitado()) {
            unset($filtros['financeiro'], $filtros['saldo']);
        } elseif (Trifase_financeiro_busca::ativo($filtros) && ! $this->permite('vLancamento')) {
            show_error('Você não tem permissão para filtrar dados financeiros.', 403);
        }

        foreach (['de', 'ate'] as $data) {
            if (isset($filtros[$data])) {
                $valida = dataIsoParaYmd($filtros[$data]);
                if ($valida === null) {
                    unset($filtros[$data]);
                } else {
                    $filtros[$data] = $valida;
                }
            }
        }

        return $filtros;
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar O.S.');
            redirect(base_url());
        }

        return $this->formulario(null);
    }

    public function editar()
    {
        $os = is_numeric($this->uri->segment(3)) ? $this->os_model->getById((int) $this->uri->segment(3)) : null;
        if (! $os) {
            $this->session->set_flashdata('error', 'OS não encontrada ou parâmetro inválido.');
            redirect('os/gerenciar');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar O.S.');
            redirect(base_url());
        }

        // Pelo id da URL: na v4 a checagem usava o POST, e o GET de uma OS
        // faturada ou cancelada abria a tela de edição.
        if (! $this->os_model->isEditable((int) $os->idOs)) {
            $this->session->set_flashdata('error', 'Esta OS está faturada ou cancelada e não pode mais ser alterada. Se precisar, abra uma nova OS.');
            redirect(site_url('os'));
        }

        return $this->formulario($os);
    }

    /**
     * Formulário de OS, para cadastrar e editar os dados (#2842), no padrão
     * dos formulários da v5 (#2851): POST comum, validação no servidor com os
     * erros em cada campo e redirecionamento com toast.
     *
     * Produtos, serviços, anexos, anotações, desconto e faturamento ficam na
     * tela da OS (os/visualizar).
     */
    private function formulario(?object $os)
    {
        $erros = [];
        $dados = [];

        if ($os === null) {
            $this->prepararEquipamentoNovaOs();
        }

        if ($this->input->method() === 'post') {
            $erros = $this->validarFormulario('os');
            // As regras do grupo "os" checam os ids ocultos; o erro aparece no
            // campo visível do autocomplete.
            foreach (['clientes_id' => 'cliente', 'usuarios_id' => 'tecnico'] as $oculto => $visivel) {
                if (isset($erros[$oculto])) {
                    $erros[$visivel] = $erros[$oculto];
                    unset($erros[$oculto]);
                }
            }

            if ($erros === []) {
                [$dados, $erros] = osDadosDoFormulario($this->input->post());
            }

            // Edição simultânea: campo que esta pessoa não tocou não é regravado (preserva o que outra pessoa salvou depois, inclusive a situação
            // pelo "Atualizar andamento"); campo que ela mudou e que outra pessoa já tinha mudado é recusado no próprio campo, e não sobrescrito.
            if ($erros === [] && $os !== null) {
                $atuais = osBasesDoRegistro($os);
                foreach (OS_CAMPOS_PROTEGIDOS as $campoProtegido) {
                    $baseEnviada = $this->input->post('base_' . $campoProtegido);
                    if (! is_string($baseEnviada)) {
                        continue;
                    }
                    if (hash_equals($baseEnviada, osBaseDoTexto((string) $this->input->post($campoProtegido)))) {
                        $this->camposNaoTocados[] = $campoProtegido;
                        if (in_array($campoProtegido, self::TEXTOS_DA_OS, true)) {
                            unset($dados[$campoProtegido]);
                        } else {
                            $dados[$campoProtegido] = osValorAtualDoCampo($os, $campoProtegido);
                        }

                        continue;
                    }
                    $this->basesTexto[$campoProtegido] = $baseEnviada;
                    if (! hash_equals($baseEnviada, $atuais[$campoProtegido])) {
                        $erros[OS_CAMPO_VISIVEL[$campoProtegido] ?? $campoProtegido] = 'Este campo foi alterado por outra pessoa depois que você abriu a edição. Copie o que escreveu, recarregue a OS e refaça a alteração.';
                    }
                }
            }

            if ($erros === []) {
                if (! $this->os_model->existe('clientes', 'idClientes', $dados['clientes_id'])) {
                    $erros['cliente'] = 'Escolha um cliente da lista.';
                }
                if (! $this->os_model->existe('usuarios', 'idUsuarios', $dados['usuarios_id'], true)) {
                    $erros['tecnico'] = 'Escolha um técnico ativo da lista.';
                }
                if ($dados['garantias_id'] !== null && ! $this->os_model->existe('garantias', 'idGarantias', $dados['garantias_id'])) {
                    $erros['termoGarantia'] = 'Escolha um termo da lista ou deixe o campo em branco.';
                }
            }

            if ($erros === [] && $this->equipamentoNovaOs !== null && (int) $dados['clientes_id'] !== (int) $this->equipamentoNovaOs->cliente_id) {
                $erros['cliente'] = 'Este equipamento pertence a outro cliente. Escolha o cliente cadastrado na unidade.';
            }
            if ($erros === [] && $os !== null && ! trifaseEquipamentoClienteValido($this->db, (int) $os->idOs, (int) $dados['clientes_id'])) {
                $erros['cliente'] = 'Esta OS já identifica um equipamento do cliente atual. Para corrigir o cliente, cancele esta OS com a justificativa e abra uma nova OS com o cliente correto.';
            }

            if ($erros === []) {
                $idOs = $os === null ? $this->criarOs($dados) : $this->salvarOs($os, $dados);

                if ($idOs !== null) {
                    $this->notificarOs($idOs, $os === null ? 'Ordem de Serviço - Criada' : 'Ordem de Serviço - Editada');

                    if ($os === null) {
                        log_info('Adicionou uma OS. ID: ' . $idOs);
                        $this->session->set_flashdata('success', 'OS #' . $idOs . ' criada. Agora adicione os produtos e serviços.');

                        $irParaItens = $this->permite('eOs') && ! trifaseInterfacePiloto();
                        return redirect('os/visualizar/' . $idOs . ($irParaItens ? '?aba=produtos' : ''));
                    }

                    log_info('Alterou uma OS. ID: ' . $idOs);
                    $this->session->set_flashdata('success', 'Alterações da OS #' . $idOs . ' salvas.');

                    return redirect('os/editar/' . $idOs);
                }

                $erros['_geral'] = $this->erroEquipamentoNovaOs ?? 'Não foi possível salvar. Tente de novo.';
            }
        }

        $this->data['os'] = $os;
        $this->data['basesTexto'] = [];
        if ($os !== null) {
            $atuaisParaView = osBasesDoRegistro($os);
            foreach (OS_CAMPOS_PROTEGIDOS as $campoProtegido) {
                $postada = $this->input->post('base_' . $campoProtegido);
                $this->data['basesTexto'][$campoProtegido] = is_string($postada) ? $postada : $atuaisParaView[$campoProtegido];
            }
        }
        $this->data['valores'] = osValoresDoFormulario(
            $this->input->method() === 'post' ? $this->input->post() : null,
            $os,
            [
                'tecnico' => (string) $this->session->userdata('nome_admin'),
                'usuarios_id' => (string) $this->session->userdata('id_admin'),
                'status' => 'Aberto',
                'garantia' => '90',
                'dataInicial' => date('Y-m-d'),
            ]
        );
        if ($this->equipamentoNovaOs !== null && $this->input->method() !== 'post') {
            $cliente = $this->db->select('nomeCliente')->where('idClientes', (int) $this->equipamentoNovaOs->cliente_id)->get('clientes', 1)->row();
            $this->data['valores']['clientes_id'] = (string) $this->equipamentoNovaOs->cliente_id;
            $this->data['valores']['cliente'] = (string) ($cliente->nomeCliente ?? '');
            // Não transportar selo/IMEI para a descrição que a página pública já exibe.
            $this->data['valores']['descricaoProduto'] = trifaseEquipamentoNome((string) $this->equipamentoNovaOs->marca, (string) $this->equipamentoNovaOs->modelo);
        }
        $this->data['equipamentoDoFormulario'] = null;
        $this->data['identificacaoIndisponivel'] = false;
        if ($os !== null && trifaseEquipamentosHabilitados()) {
            $this->load->model('Trifase_equipamento_model', 'equipamentos_os');
            $identificacao = $this->equipamentos_os->identificacaoDaOs((int) $os->idOs);
            $this->data['equipamentoDoFormulario'] = $identificacao['equipamento'];
            $this->data['identificacaoIndisponivel'] = $identificacao['estado'] === 'indisponivel';
        }
        $this->data['equipamentoNovaOs'] = $this->equipamentoNovaOs;
        $this->data['entradaEquipamentoNovaOs'] = $this->entradaEquipamentoNovaOs;
        $this->data['modoEquipamentoNovaOs'] = $this->input->method() === 'post' && is_string($this->input->post('equipamento_modo'))
            ? $this->input->post('equipamento_modo')
            : ($this->input->get('equipamento_id') !== null && $this->input->get('equipamento_id') !== '' ? 'existente' : 'novo');
        $modeloEscolhido = filter_var($this->entradaEquipamentoNovaOs['modelo_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($modeloEscolhido === false && $this->equipamentoNovaOs !== null) {
            $modeloEscolhido = (int) $this->equipamentoNovaOs->modelo_id;
        }
        $this->data['blocoReferenciaNovaOs'] = $modeloEscolhido !== false && trifaseEquipamentosHabilitados() ? trifaseCatalogoBlocoDaReferencia($this->db, $modeloEscolhido) : null;
        $this->data['erros'] = $erros;
        // Campos com formatação do editor antigo (Trumbowyg), que sai ao salvar.
        $this->data['formatados'] = $os === null ? [] : array_values(array_filter(OS_CAMPOS_TEXTO, static fn ($campo) => osTemFormatacao($os->{$campo} ?? null)));
        $this->data['pode'] = [
            'cadastrar_cliente' => $this->permite('aCliente'),
            'identificar_equipamento' => trifaseEquipamentosHabilitados() && $this->permite('vOs'),
            'configurar_tipos' => trifaseCatalogoTecnicoDisponivel($this->db) && $this->permite('vOs') && $this->permite('cSistema'),
            'editar_cadastro' => trifaseCatalogoTecnicoDisponivel($this->db) && $this->permite('vOs') && $this->permite('eOs'),
            'ver_os' => $os !== null,
        ];
        $this->data['cancelamentoFluxoDisponivel'] = $this->db->table_exists('trifase_cancelamentos');
        $this->data['view'] = 'os/formulario';

        return $this->layout();
    }

    private function prepararEquipamentoNovaOs(): void
    {
        $post = $this->input->method() === 'post';
        $modo = $post ? ($this->input->post('equipamento_modo') ?? 'existente') : 'existente';
        if (! is_string($modo) || ! in_array($modo, ['', 'existente', 'novo'], true)) {
            show_error('Escolha como identificar o equipamento.', 422);
        }
        $id = $post ? $this->input->post('equipamento_id') : $this->input->get('equipamento_id');
        if ($modo !== 'existente' && $id !== null && $id !== '') {
            show_error('Escolha somente uma forma de identificar a unidade.', 422);
        }
        if ($modo !== 'novo' && ($id === null || $id === '')) {
            return;
        }
        if (! trifaseEquipamentosHabilitados()) {
            show_404('', false);
        }
        if (! $this->permite('vOs')) {
            show_error('Você não tem permissão para consultar a unidade deste atendimento.', 403);
        }
        $this->load->model('Trifase_equipamento_model', 'equipamentos_os');
        if ($modo === 'novo') {
            $this->entradaEquipamentoNovaOs = ['modo' => 'novo'];
            foreach (['tipo', 'marca', 'modelo', 'modelo_id', 'selo', 'serie', 'imei'] as $campo) {
                $this->entradaEquipamentoNovaOs[$campo] = $this->input->post('equipamento_' . $campo) ?? '';
            }
            foreach (Trifase_equipamento_model::CAMPOS_REFERENCIA as $campo) {
                $this->entradaEquipamentoNovaOs[$campo] = $campo === 'codigos_extra' ? '' : ($this->input->post('equipamento_' . $campo) ?? '');
            }
            // Outros códigos digitados em linhas ("+ Adicionar outro código"): classificação e código, só as linhas preenchidas.
            $this->entradaEquipamentoNovaOs['codigos_extra'] = trifaseCatalogoExtrasDoPost($this->input->post('equipamento_codigo_extra_tipo'), $this->input->post('equipamento_codigo_extra_valor'));
            $this->entradaEquipamentoNovaOs['atributos'] = is_array($this->input->post('equipamento_attr')) ? $this->input->post('equipamento_attr') : [];
            $modeloId = filter_var($this->entradaEquipamentoNovaOs['modelo_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $modelo = $modeloId !== false ? $this->db->where('id', $modeloId)->get('trifase_equipamento_modelos', 1)->row() : null;
            if ($modelo) {
                // Cadastro escolhido na lista: o bloco de consulta não reenvia estes campos; completar com o cadastro evita contá-los como edição.
                foreach (['tipo', 'marca', 'modelo', 'revisao', 'variante'] as $campo) {
                    if (trim((string) $this->entradaEquipamentoNovaOs[$campo]) === '') {
                        $this->entradaEquipamentoNovaOs[$campo] = $modelo->$campo;
                    }
                }
            }
            $this->entradaEquipamentoNovaOs += [
                'itens_recebidos' => $this->input->post('equipamento_itens') ?? '',
                'estado_entrada' => $this->input->post('equipamento_estado') ?? '',
                'operacao' => $this->input->post('equipamento_operacao') ?? '',
            ];
            return;
        }
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $this->equipamentoNovaOs = $id !== false ? $this->equipamentos_os->unidade($id) : null;
        if ($this->equipamentoNovaOs === null) {
            show_404('', false);
        }
        $this->entradaEquipamentoNovaOs = [
            'modo' => 'existente', 'equipamento_id' => (string) $id,
            'itens_recebidos' => $this->input->post('equipamento_itens') ?? '',
            'estado_entrada' => $this->input->post('equipamento_estado') ?? '',
            'operacao' => $this->input->method() === 'post' ? ($this->input->post('equipamento_operacao') ?? '') : bin2hex(random_bytes(16)),
        ];
    }

    /** Quando há unidade, criar a OS e vinculá-la é uma única transação. */
    private function criarOs(array $dados): ?int
    {
        if ($dados['status'] === 'Orçamento recusado') {
            $this->erroEquipamentoNovaOs = 'Registre a resposta do cliente na versão do orçamento.';
            return null;
        }
        if ($dados['status'] === 'Cancelado' && $this->db->table_exists('trifase_cancelamentos')) {
            $this->erroEquipamentoNovaOs = 'Crie o atendimento antes de registrar o pedido de cancelamento com motivo e conferência.';
            return null;
        }
        $comEquipamento = $this->entradaEquipamentoNovaOs !== [];
        $comConclusao = trifaseAtendimentoHabilitado() && $dados['status'] === 'Finalizado';
        $transacional = $comEquipamento || $comConclusao;
        if ($transacional && ! $this->db->trans_begin()) {
            return null;
        }
        try {
            if ($comEquipamento) {
                $operacao = $this->entradaEquipamentoNovaOs['operacao'] ?? null;
                if (! is_string($operacao) || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $operacao)) {
                    throw new DomainException('Identificador inválido. Recarregue o formulário.');
                }
                if ($this->db->where('operacao', $operacao)->count_all_results('trifase_os_equipamentos') > 0) {
                    throw new DomainException('Este formulário já foi utilizado. Confira a lista de OS antes de cadastrar novamente.');
                }
            }
            $id = $this->os_model->add('os', $dados + ['faturado' => 0], true);
            if (! is_numeric($id)) {
                if ($transacional) {
                    $this->db->trans_rollback();
                }
                return null;
            }
            $this->os_model->registrarStatus((int) $id, null, (string) $dados['status'], $this->usuarioLogado());
            if ($comEquipamento) {
                $entrada = $this->entradaEquipamentoNovaOs;
                $operacao = $entrada['operacao'];
                unset($entrada['operacao']);
                if (! is_string($operacao)) {
                    throw new DomainException('Identificador inválido. Recarregue o formulário.');
                }
                $this->equipamentos_os->vincular((int) $id, $entrada, (int) $this->usuarioLogado(), $operacao);
                $identificacao = $this->equipamentos_os->porOs((int) $id);
                if ($identificacao === null || ! $this->db->where('idOs', (int) $id)->update('os', [
                    'descricaoProduto' => trifaseEquipamentoNome((string) $identificacao->marca, (string) $identificacao->modelo),
                ])) {
                    throw new RuntimeException('Não foi possível confirmar a descrição do equipamento.');
                }

            }
            if ($comConclusao) {
                require_once APPPATH . 'models/Trifase_atendimento_model.php';
                $tecnico = new Trifase_atendimento_model();
                $tecnico->db = $this->db;
                $tecnico->registrarConclusao((int) $id, date('Y-m-d'), (int) $this->usuarioLogado());
            }
            if ($transacional) {
                if (! $this->db->trans_status() || ! $this->db->trans_commit()) {
                    throw new RuntimeException('Não foi possível confirmar a nova OS e seu equipamento.');
                }
            }
            return (int) $id;
        } catch (Throwable $e) {
            if (! $transacional) {
                throw $e;
            }
            $this->db->trans_rollback();
            $this->erroEquipamentoNovaOs = $e instanceof DomainException ? $e->getMessage() : 'Não foi possível confirmar a OS e o equipamento. Confira a lista antes de tentar novamente.';
            return null;
        }
    }

    private function usuarioLogado(): ?int
    {
        $id = (int) $this->session->userdata('id_admin');

        return $id > 0 ? $id : null;
    }

    /**
     * Grava os dados da OS. Cancelar devolve os produtos ao estoque, e sair de
     * Cancelado volta a debitá-los, como na v4.
     */
    /** Textos que o formulário geral só regrava quando a PESSOA os mudou (base = o que a tela dela mostrou). */
    private const TEXTOS_DA_OS = ['descricaoProduto', 'defeito', 'laudoTecnico', 'observacoes'];

    /** @var array<string, string> bases dos campos realmente alterados nesta gravação (conferidas de novo sob a trava da OS) */
    private array $basesTexto = [];

    /** @var list<string> campos que a pessoa não tocou: sob a trava, recebem o valor do momento em vez do que a tela dela mostrava */
    private array $camposNaoTocados = [];

    private function salvarOs(object $os, array $dados): ?int
    {
        if ($dados['status'] === 'Orçamento recusado' && $os->status !== 'Orçamento recusado') {
            $this->erroEquipamentoNovaOs = 'Registre a resposta do cliente na versão do orçamento.';
            return null;
        }
        if ($this->db->table_exists('trifase_cancelamentos') && $dados['status'] !== $os->status
            && ($dados['status'] === 'Cancelado' || $os->status === 'Cancelado')) {
            $this->erroEquipamentoNovaOs = 'Use Cancelamento da OS para registrar pedido e conferir estoque e financeiro. Atendimento cancelado deve permanecer no histórico; abra outra OS.';
            return null;
        }
        if (! trifaseFinanceiroHabilitado() && ! trifaseEstoqueHabilitado() && ! $this->db->table_exists('trifase_orcamento_versoes') && ! $this->db->table_exists('trifase_atendimentos') && ! $this->db->table_exists('trifase_cancelamentos') && ! $this->db->table_exists('trifase_estoque_eventos') && trifaseEquipamentoDaOs($this->db, (int) $os->idOs) === null) {
            return $this->salvarOsSemTrava($os, $dados);
        }
        $lock = new Trifase_os_lock($this->db, (int) $os->idOs);
        try {
            $atuaisSobTrava = osBasesDoRegistro($lock->os);
            foreach ($this->basesTexto as $campoProtegido => $baseEnviada) {
                if (! hash_equals($baseEnviada, $atuaisSobTrava[$campoProtegido])) {
                    $lock->finalizar(false);
                    $this->erroEquipamentoNovaOs = 'O campo "' . $campoProtegido . '" foi alterado por outra pessoa enquanto você salvava. Recarregue a OS e refaça a alteração.';

                    return null;
                }
            }
            foreach ($this->camposNaoTocados as $campoProtegido) {
                if (! in_array($campoProtegido, self::TEXTOS_DA_OS, true)) {
                    $dados[$campoProtegido] = osValorAtualDoCampo($lock->os, $campoProtegido);
                }
            }
            // O par entrada/previsão foi validado com os valores que a tela mostrava; depois de trazer para dentro os campos que a pessoa não tocou, o
            // registro combinado precisa continuar coerente (uma pessoa mudou só a entrada e outra só a previsão).
            if ($this->camposNaoTocados !== [] && ($dados['dataInicial'] ?? '') !== '' && ($dados['dataFinal'] ?? '') !== '' && $dados['dataFinal'] < $dados['dataInicial']) {
                $lock->finalizar(false);
                $this->erroEquipamentoNovaOs = 'A previsão ficaria anterior à entrada, porque outra pessoa alterou uma das duas datas depois que você abriu a edição. Recarregue a OS e confira as datas.';

                return null;
            }
            if ($this->db->table_exists('trifase_cancelamentos') && $dados['status'] !== $lock->os->status
                && ($dados['status'] === 'Cancelado' || $lock->os->status === 'Cancelado')) {
                $this->erroEquipamentoNovaOs = 'Use o fluxo de cancelamento com conferência. Preserve a OS cancelada e abra outro atendimento.';
                $lock->finalizar(false);
                return null;
            }
            if (! trifaseEquipamentoClienteValido($this->db, (int) $os->idOs, (int) $dados['clientes_id'])) {
                $lock->finalizar(false);
                $this->erroEquipamentoNovaOs = 'Esta OS já identifica um equipamento do cliente atual. Para corrigir o cliente, cancele esta OS com a justificativa e abra uma nova OS com o cliente correto.';
                return null;
            }
            if (trifaseFinanceiroHabilitado() && ((int) $lock->os->faturado === 1 || trifaseFinanceiroOsGerida($this->db, (int) $os->idOs))) {
                $lock->finalizar(false);
                return null;
            }
            require_once APPPATH . 'helpers/trifase_garantia_helper.php';
            if ($dados['status'] === 'Cancelado' && trifaseGarantiaResolucaoExecutada($this->db, (int) $os->idOs)) {
                $lock->finalizar(false);
                $this->erroEquipamentoNovaOs = 'Solução de garantia executada: preserve a OS e concilie a operação antes de cancelar.';
                return null;
            }
            if ($dados['status'] !== $lock->os->status && trifaseRetornoTemDerivados($this->db, (int) $os->idOs)) {
                $lock->finalizar(false);
                $this->erroEquipamentoNovaOs = 'Esta OS já originou retorno. Preserve o atendimento encerrado e use a nova OS.';
                return null;
            }
            if (trifaseRetornoDaOs($this->db, (int) $os->idOs) !== null && (int) $dados['garantia'] !== 0) {
                $lock->finalizar(false);
                $this->erroEquipamentoNovaOs = 'Retorno utiliza o prazo da origem. A edição desta OS não concede outro prazo de garantia.';
                return null;
            }
            if (trifaseAtendimentoDaOs($this->db, (int) $os->idOs) !== null && (int) $dados['garantia'] !== (int) $lock->os->garantia) {
                $lock->finalizar(false);
                $this->erroEquipamentoNovaOs = 'O prazo registrado na conclusão não pode ser substituído pela edição da OS.';
                return null;
            }
            try {
                if ((trifaseAtendimentoHabilitado() || trifaseAtendimentoDaOs($this->db, (int) $os->idOs) !== null) && $dados['status'] !== $lock->os->status && ! in_array($dados['status'], ['Cancelado', 'Faturado'], true)) {
                    require_once APPPATH . 'models/Trifase_atendimento_model.php';
                    $tecnico = new Trifase_atendimento_model();
                    $tecnico->db = $this->db;
                    $retrato = clone $lock->os;
                    $retrato->garantia = $dados['garantia'];
                    $retrato->dataInicial = $dados['dataInicial'];
                    $tecnico->prepararTransicao($retrato, $dados['status'], (int) $this->usuarioLogado());
                } else {
                    trifaseValidarMudancaDeAndamento($this->db, $lock->os, $dados['status']);
                }
            } catch (DomainException $e) {
                $lock->finalizar(false);
                $this->erroEquipamentoNovaOs = $e->getMessage();
                return null;
            }
            $resultado = $this->salvarOsSemTrava($lock->os, $dados);
            if ($resultado !== null && $dados['status'] === 'Orçamento recusado') {
                $this->reavaliarRecusa($resultado);
            }
            $lock->finalizar($resultado !== null);
            return $resultado;
        } catch (Throwable $e) {
            $lock->finalizar(false);
            throw $e;
        }
    }

    private function salvarOsSemTrava(object $os, array $dados): ?int
    {
        $idOs = (int) $os->idOs;
        $antes = strtolower((string) $os->status);
        $depois = strtolower((string) $dados['status']);

        if ($depois === 'cancelado' && $antes !== 'cancelado') {
            $this->devolucaoEstoque($idOs);
        }
        if ($antes === 'cancelado' && $depois !== 'cancelado') {
            try {
                $this->debitarEstoque($idOs);
            } catch (DomainException $e) {
                $this->erroEquipamentoNovaOs = $e->getMessage();
                return null;
            }
        }

        if (! $this->os_model->edit('os', $dados, 'idOs', $idOs)) {
            return null;
        }

        $this->os_model->registrarStatus($idOs, (string) $os->status, (string) $dados['status'], $this->usuarioLogado());

        return $idOs;
    }

    /**
     * E-mail automático da OS, conforme as configurações os_notification e
     * email_automatico.
     */
    private function notificarOs(int $idOs, string $assunto): void
    {
        $configuracao = $this->data['configuration'];
        if (($configuracao['os_notification'] ?? 'nenhum') === 'nenhum' || ($configuracao['email_automatico'] ?? 0) != 1) {
            return;
        }

        $this->load->model('mapos_model');
        $this->load->model('usuarios_model');

        $os = $this->os_model->getById($idOs);
        $emitente = $this->mapos_model->getEmitente();
        $tecnico = $this->usuarios_model->getById($os->usuarios_id);

        $remetentes = match ($configuracao['os_notification']) {
            'todos' => [$os->email, $tecnico->email ?? null, $emitente->email ?? null],
            'tecnico' => [$tecnico->email ?? null],
            'emitente' => [$emitente->email ?? null],
            default => [$os->email],
        };

        $this->enviarOsPorEmail($idOs, array_values(array_filter($remetentes)), $assunto);
    }

    /**
     * Tela da OS (#2842): resumo, produtos, serviços, anexos, anotações e
     * histórico em abas (?aba=). Itens, anexos, anotações e desconto mudam
     * sem recarregar a página: os endpoints devolvem os trechos da tela
     * (views/os/partes/*) renderizados de novo.
     */
    public function visualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['result'] = $this->os_model->getById((int) $this->uri->segment(3));

        // OS inexistente: mesmo tratamento do editar(), em vez de renderizar a
        // view com $result nulo (#2901).
        if (! $this->data['result']) {
            $this->session->set_flashdata('error', 'OS não encontrada ou parâmetro inválido.');
            redirect('os/gerenciar');
        }

        $aba = listagemFiltros(['aba' => OS_ABAS], $this->input->get())['aba'] ?? 'resumo';
        $this->data = array_merge($this->data, $this->dadosDaTela($this->data['result'], $aba));

        if ($this->data['pode']['editar']) {
            $this->data['topbar_acao'] = ['label' => 'Editar OS', 'icon' => 'pencil', 'href' => site_url('os/editar/' . (int) $this->data['result']->idOs)];
        }

        $this->data['gateways'] = [];
        if ($this->data['pode']['cobrar']) {
            $this->load->config('payment_gateways');
            $this->data['gateways'] = osOpcoesDeCobranca($this->config->item('payment_gateways'));
        }

        $this->data['view'] = 'os/visualizar';

        $this->load->helper('trifase_interface');
        if (trifaseInterfacePiloto() && $aba === 'resumo' && $this->input->get('apresentacao') !== 'classica') {
            $this->data = array_merge($this->data, $this->dadosDoPiloto($this->data['result']));
            $this->data['pilotoSecao'] = listagemFiltros(['secao' => ['anexos', 'compartilhamento', 'link', 'entrega', 'historico', 'atendimento']], $this->input->get())['secao'] ?? 'anexos';
            $this->data['view'] = 'trifase/os';
        }

        return $this->layout();
    }

    /** Valores comerciais seguem a permissão financeira em qualquer apresentação. */
    private function verValoresDaOs(): bool
    {
        return $this->permite('vLancamento');
    }

    /** Dados de consulta exclusivos da apresentação opt-in. */
    private function dadosDoPiloto(object $os): array
    {
        $this->load->helper('trifase_publico');
        $dados = ['trifase_ui_piloto' => true, 'pilotoLink' => null, 'pilotoPublicados' => [], 'pilotoUrlPublica' => null];
        // Uma única leitura da identificação serve à sugestão de entrega e ao
        // bloco do equipamento; o estado explícito evita recuperar o retrato.
        $identificacaoEquipamento = null;
        if (trifaseEquipamentosHabilitados() || trifaseEntregaHabilitada()) {
            $this->load->model('Trifase_equipamento_model', 'equipamentos_os');
            $identificacaoEquipamento = $this->equipamentos_os->identificacaoDaOs((int) $os->idOs);
        }
        $dados['pilotoTecnico'] = null;
        $dados['pilotoGerida'] = trifaseFinanceiroHabilitado() && trifaseFinanceiroOsGerida($this->db, (int) $os->idOs);
        if (trifaseFinanceiroHabilitado() && $this->permite('eOs') && ($dados['pilotoGerida'] || (int) $os->faturado === 1)) {
            $this->load->model('Trifase_financeiro_model', 'piloto_financeiro');
            $dados['pilotoTecnico'] = $dados['pilotoGerida'] ? $this->piloto_financeiro->metadados((int) $os->idOs) : (object) ['origem' => 'legado_nao_conciliado'];
        }
        if (trifasePublicoHabilitado() && $this->permite('eOs')) {
            $this->load->model('Trifase_publico_model', 'piloto_publico');
            $dados['pilotoLink'] = $this->piloto_publico->estado((int) $os->idOs);
            $token = $this->piloto_publico->tokenAtivo((int) $os->idOs);
            $dados['pilotoUrlPublica'] = $token !== null ? trifasePublicoUrl($token, base_url(), (string) config_item('index_page')) : null;
            $dados['pilotoPublicados'] = array_map(static fn ($anexo) => (int) $anexo->idAnexos, $this->piloto_publico->anexos((int) $os->idOs, true));
        }
        $dados['pilotoCancelamentoDisponivel'] = $this->db->table_exists('trifase_cancelamentos');
        $dados['pilotoCancelamento'] = $dados['pilotoCancelamentoDisponivel']
            ? $this->db->select('id, tipo, criado_em')->where('os_id', (int) $os->idOs)->where_in('tipo', ['solicitar', 'retirar', 'confirmar'])->order_by('id', 'desc')->get('trifase_cancelamentos', 1)->row() : null;
        $dados['pilotoEntrega'] = null;
        $dados['pilotoEntregasHistorico'] = [];
        $dados['pilotoEntregaItens'] = '';
        if (trifaseEntregaHabilitada()) {
            $this->load->model('Trifase_entrega_model', 'piloto_entregas');
            $dados['pilotoEntrega'] = $this->piloto_entregas->ativa((int) $os->idOs);
            $dados['pilotoEntregasHistorico'] = $this->piloto_entregas->historico((int) $os->idOs);
            $dados['pilotoEntregaItens'] = trifaseEntregaItensSugeridos(
                ($identificacaoEquipamento['estado'] ?? 'sem_vinculo') === 'ok' ? $identificacaoEquipamento['equipamento'] : null,
                (string) ($os->descricaoProduto ?? '')
            );
        }
        $dados['pilotoPodeRegistrarResposta'] = $this->permite('vLancamento') && $this->permite('eOs') && $this->permite('publicarOrcamento');
        $dados['pilotoPodeRegularizarOrcamento'] = $dados['pilotoPodeRegistrarResposta'] && $this->permite('regularizarOrcamento');
        $dados['pilotoOrcamentoEntregue'] = false;
        $dados['pilotoRetratoHistorico'] = null;
        $dados['pilotoHistoricoDoCliente'] = false;
        $dados['pilotoOrcamento'] = null;
        $dados['pilotoOrcamentoDecisao'] = null;
        $dados['pilotoOrcamentoValido'] = false;
        $dados['pilotoRespostaCliente'] = null;
        if (trifaseOrcamentoHabilitado()) {
            $this->load->model('Trifase_orcamento_model', 'orcamentos_os');
            $dados['pilotoOrcamentoEntregue'] = $this->orcamentos_os->entregue((int) $os->idOs);
            $atualOrcamento = $this->orcamentos_os->atual((int) $os->idOs);
            if ($atualOrcamento !== null) {
                $decisaoOrcamento = $this->orcamentos_os->decisao((int) $atualOrcamento->id);
                $orcamentoValido = $this->orcamentos_os->versaoVigente($os, $atualOrcamento) !== null;
                $historico = json_decode((string) ($atualOrcamento->conteudo ?? ''), true);
                if (is_array($historico) && isset($historico['itens'], $historico['cliente'], $historico['pecas_c'], $historico['servicos_c'], $historico['desconto_c'], $historico['total_c'])) {
                    $dados['pilotoRetratoHistorico'] = $historico;
                    $dados['pilotoHistoricoDoCliente'] = (int) $historico['cliente'] === (int) $os->clientes_id;
                }
                if ($decisaoOrcamento !== null) {
                    // O técnico recebe somente a resposta, sem nome, itens ou valores do orçamento.
                    $dados['pilotoRespostaCliente'] = ['tipo' => $decisaoOrcamento->tipo, 'criado_em' => $decisaoOrcamento->criado_em, 'atual' => $orcamentoValido];
                }
                if ($this->permite('vLancamento')) {
                    try {
                        $dados['pilotoRetratoOrcamento'] = $this->orcamentos_os->retrato($os);
                        $dados['pilotoHashOrcamento'] = $this->orcamentos_os->hash($dados['pilotoRetratoOrcamento']);
                    } catch (DomainException $e) {
                        // Sem prévia válida, não oferecer o registro; manter a consulta da OS.
                    }
                    $dados['pilotoOrcamento'] = $atualOrcamento;
                    $dados['pilotoOrcamentoDecisao'] = $decisaoOrcamento;
                    $dados['pilotoOrcamentoValido'] = $orcamentoValido;
                }
            }
        }
        $dados['pilotoRetorno'] = null;
        $dados['pilotoRetornoAvaliacao'] = null;
        if (trifaseRetornoHabilitado() && $this->db->table_exists('trifase_garantia_retornos')) {
            $this->load->model('Trifase_retorno_model', 'retornos_os');
            $dados['pilotoRetorno'] = $this->retornos_os->vinculo((int) $os->idOs);
            if ($dados['pilotoRetorno'] !== null) {
                $dados['pilotoRetornoAvaliacao'] = $this->retornos_os->avaliacao((int) $os->idOs);
            }
        }
        $dados['pilotoEquipamento'] = null;
        $dados['pilotoIdentificacaoIndisponivel'] = false;
        $dados['pilotoPodeIdentificar'] = false;
        $dados['pilotoCorrecoesEquipamento'] = [];
        $dados['pilotoPodeCorrigirEquipamento'] = false;
        $dados['pilotoPodeConfigurarTipos'] = false;
        $dados['pilotoPodeEditarCadastro'] = false;
        if (trifaseEquipamentosHabilitados()) {
            $estadoEquipamento = $identificacaoEquipamento['estado'] ?? 'sem_vinculo';
            $dados['pilotoEquipamento'] = $identificacaoEquipamento['equipamento'] ?? null;
            $dados['pilotoIdentificacaoIndisponivel'] = $estadoEquipamento === 'indisponivel';
            $dados['pilotoCorrecoesEquipamento'] = $this->equipamentos_os->correcoes((int) $os->idOs);
            $dados['pilotoPodeCorrigirEquipamento'] = $this->permite('eOs') && $estadoEquipamento === 'ok'
                && $this->db->table_exists('trifase_equipamento_correcoes');
            $dados['pilotoPodeIdentificar'] = $this->permite('eOs') && $estadoEquipamento === 'sem_vinculo'
                && ! trifaseEntregaTemHistorico($this->db, (int) $os->idOs);
            $dados['pilotoModeloId'] = null;
            $dados['pilotoDiferencaReferencia'] = null;
            $dados['pilotoReferenciaAtualizavel'] = false;
            if ($estadoEquipamento === 'ok') {
                $unidadeDaOs = $this->equipamentos_os->unidade((int) $dados['pilotoEquipamento']->equipamento_id);
                $dados['pilotoModeloId'] = $unidadeDaOs === null ? null : (int) $unidadeDaOs->modelo_id;
                if ($this->permite('eOs') && trifaseCatalogoTecnicoDisponivel($this->db)) {
                    $dados['pilotoDiferencaReferencia'] = $this->equipamentos_os->diferencaDaReferencia((int) $os->idOs);
                    $dados['pilotoReferenciaAtualizavel'] = $this->equipamentos_os->referenciaAtualizavel($os);
                }
            }
            $dados['pilotoPodeConfigurarTipos'] = trifaseCatalogoTecnicoDisponivel($this->db) && $this->permite('cSistema');
            $dados['pilotoPodeEditarCadastro'] = trifaseCatalogoTecnicoDisponivel($this->db) && $this->permite('eOs');
        }
        return $dados;
    }

    /**
     * Tudo o que a tela da OS e os trechos (views/os/partes/*) usam. Os
     * endpoints de itens chamam de novo depois de gravar, para devolver os
     * trechos já com os dados novos.
     */
    private function dadosDaTela(object $os, string $aba): array
    {
        $idOs = (int) $os->idOs;
        $this->load->model('mapos_model');
        $emitente = $this->mapos_model->getEmitente();
        $configuracao = $this->data['configuration'];

        $totais = $this->os_model->totais($os);
        $editavel = $this->os_model->isEditable($idOs);
        $verValores = $this->verValoresDaOs();
        $cobrancas = $verValores ? $this->os_model->getCobrancas($idOs) : [];
        $produtos = $this->os_model->getProdutos($idOs);
        $servicos = $this->os_model->getServicos($idOs);
        $anexos = $this->os_model->getAnexos($idOs);
        $anotacoes = $this->os_model->getAnotacoes($idOs);
        $historico = $this->os_model->getHistorico($idOs);

        $anexosOrigem = [];
        if ($this->db->table_exists('trifase_garantia_retornos')) {
            require_once APPPATH . 'models/Trifase_retorno_model.php';
            $retornos = new Trifase_retorno_model();
            $retornos->db = $this->db;
            $anexosOrigem = $retornos->anexosOrigem($idOs);
        }
        $pixPayload = $verValores ? $this->os_model->getPixPayload($idOs, $configuracao['pix_key'] ?? null, $emitente) : null;
        $telefone = osTelefoneWhatsApp($os->celular_cliente ?: $os->telefone_cliente);

        $troca = [
            '{CLIENTE_NOME}' => (string) $os->nomeCliente,
            '{NUMERO_OS}' => (string) $idOs,
            '{STATUS_OS}' => (string) $os->status,
            '{VALOR_OS}' => $verValores ? dinheiro($totais['total']) : '',
            '{DESCRI_PRODUTOS}' => (string) $os->descricaoProduto,
            '{EMITENTE}' => (string) ($emitente->nome ?? ''),
            '{TELEFONE_EMITENTE}' => (string) ($emitente->telefone ?? ''),
            '{OBS_OS}' => '',  // observações são internas: o marcador de modelos antigos continua aceito, mas vazio
            '{DEFEITO_OS}' => (string) $os->defeito,
            '{LAUDO_OS}' => (string) $os->laudoTecnico,
            '{DATA_FINAL}' => dataBr($os->dataFinal),
            '{DATA_INICIAL}' => dataBr($os->dataInicial),
            '{DATA_GARANTIA}' => (string) $os->garantia . ' dias',
        ];

        return [
            'anexosOrigem' => $anexosOrigem,
            'os' => $os,
            'aba' => $aba,
            'totais' => $totais,
            'produtos' => $produtos,
            'servicos' => $servicos,
            'anexos' => $anexos,
            'anotacoes' => $anotacoes,
            'historico' => $historico,
            'historico_disponivel' => $this->os_model->historicoDisponivel(),
            'cobranca' => $cobrancas[0] ?? null,
            'emitente' => $emitente,
            'controle_estoque' => (bool) ($configuracao['control_estoque'] ?? false),
            'pix' => $pixPayload === null ? null : [
                'payload' => $pixPayload,
                'qr' => $this->os_model->getQrCode($idOs, $configuracao['pix_key'], $emitente),
                'chave' => $this->formatarChave($configuracao['pix_key']),
            ],
            'whatsapp' => $telefone === null ? null : [
                'telefone' => $telefone,
                'texto' => osTextoWhatsApp($configuracao['notifica_whats'] ?? '', $troca),
            ],
            'garantia_ate' => osGarantiaDoRegistro($os),
            'pode' => [
                'editar' => $editavel,
                'ver_financeiro' => $verValores,
                'editar_tecnico' => $this->os_model->isEditableTecnico($idOs),
                'faturar' => $verValores && ! trifaseFinanceiroHabilitado() && $editavel && (int) $os->faturado === 0 && $os->status !== 'Cancelado',
                'excluir' => $editavel && $this->permite('dOs'),
                'cobrar' => $verValores && ! trifaseFinanceiroOsGerida($this->db, $idOs) && $this->permite('aCobranca') && ! $cobrancas && $totais['total'] > 0,
                'ver_cobranca' => $verValores && $this->permite('vCobranca'),
                'ver_cliente' => $this->permite('vCliente'),
            ],
        ];
    }

    /**
     * Trechos da tela da OS renderizados de novo, para os endpoints de itens
     * devolverem ao JavaScript (que troca o conteúdo de [data-os-parte]).
     *
     * @param  list<string>  $partes  Arquivos de views/os/partes/
     * @return array<string, string>
     */
    protected function partesDaTela(int $idOs, array $partes): array
    {
        $os = $this->os_model->getById($idOs);
        $aba = listagemFiltros(['aba' => OS_ABAS], $this->input->post())['aba'] ?? 'resumo';
        $dados = $this->dadosDaTela($os, $aba);

        $html = [];
        foreach ($partes as $parte) {
            $html[$parte] = $this->load->view('os/partes/' . $parte, $dados, true);
        }

        $this->load->helper('trifase_interface');
        if (trifaseInterfacePiloto() && $aba === 'resumo'
            && array_intersect($partes, ['produtos', 'servicos', 'desconto']) !== []) {
            $dados = array_merge($dados, $this->dadosDoPiloto($os));
            $html['pilotopecas'] = $this->load->view('trifase/itens', ['tipoLista' => 'produto'] + $dados, true);
            $html['pilotoservicos'] = $this->load->view('trifase/itens', ['tipoLista' => 'servico'] + $dados, true);
            if ($this->permite('vLancamento') && trifaseOrcamentoHabilitado()) {
                $html['pilotoorcamento'] = $this->load->view('trifase/orcamento-resumo', $dados + ['respostaAberta' => true], true);
                $html['pilotoorcamentobloco'] = $this->load->view('trifase/os-orcamento-bloco', $dados, true);
            }
        }

        if (trifaseInterfacePiloto() && $aba === 'resumo' && in_array('anexos', $partes, true)) {
            // Fotografias da recepção (bloco 2): só as imagens, com a mesma lista de anexos.
            $html['pilotofotos'] = $this->load->view('trifase/os-fotos', $dados, true);
            $dados = array_merge($dados, $this->dadosDoPiloto($os));
            $dados['publicacaoIntegrada'] = true;
            $dados['anexosPublicosIds'] = $dados['pilotoPublicados'];
            $dados['anexosSomenteConsulta'] = ! ($dados['pode']['editar_tecnico'] ?? false);
            $html['pilotoanexos'] = $this->load->view('os/partes/anexos', $dados, true);
        }

        return $html;
    }

    private function reavaliarRecusa(int $id): bool
    {
        if (! trifaseOrcamentoHabilitado() || ! $this->db->table_exists('trifase_orcamento_versoes')) {
            return false;
        }
        $os = $this->os_model->getById($id);
        if ($os->status !== 'Orçamento recusado') {
            return false;
        }
        $this->load->model('Trifase_orcamento_model', 'orcamentos_os');
        return $this->orcamentos_os->reavaliarRecusa($os, (int) $this->usuarioLogado());
    }

    /** Resposta JSON dos endpoints da tela da OS. */
    private function responderJson(int $status, array $corpo): void
    {
        if ($this->financeiroLock !== null) {
            try {
                $this->financeiroLock->finalizar($status < 400);
            } catch (RuntimeException $e) {
                $status = 500;
                $corpo = ['result' => false, 'message' => 'Não foi possível confirmar todas as alterações.'];
            }
            $this->financeiroLock = null;
        }
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($corpo));
    }

    /**
     * OS do POST (idOs) que pode ser alterada, ou null com a resposta de erro
     * (404 ou 403) já montada. Vale para todos os endpoints de itens: na v4
     * só o desconto e o faturamento conferiam se a OS era editável.
     */
    private function osParaAlterar(bool $tecnica = false): ?object
    {
        $id = (int) $this->input->post('idOs');
        if (! $tecnica && (trifaseFinanceiroHabilitado() || trifaseEstoqueHabilitado() || $this->db->table_exists('trifase_orcamento_versoes') || $this->db->table_exists('trifase_estoque_eventos'))) {
            try {
                $this->financeiroLock = new Trifase_os_lock($this->db, $id);
                if (trifaseFinanceiroHabilitado() && ((int) $this->financeiroLock->os->faturado === 1 || $this->financeiroLock->os->status === 'Cancelado')) {
                    $this->responderJson(403, ['result' => false, 'message' => 'Valores de OS faturada ou cancelada não podem ser alterados.']);
                    return null;
                }
            } catch (DomainException $e) {
                $this->responderJson(404, ['result' => false, 'message' => 'OS não encontrada.']);
                return null;
            }
        }
        $os = $id > 0 ? $this->os_model->getById($id) : null;

        if (! $os) {
            $this->responderJson(404, ['result' => false, 'message' => 'OS não encontrada. Recarregue a página.']);

            return null;
        }

        if (! ($tecnica ? $this->os_model->isEditableTecnico($id) : $this->os_model->isEditable($id))) {
            $this->responderJson(403, ['result' => false, 'message' => 'Esta OS está faturada ou cancelada e não pode mais ser alterada.']);

            return null;
        }

        return $os;
    }

    public function validarCPF($cpf)
    {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1+$/', $cpf)) {
            return false;
        }
        $soma1 = 0;
        for ($i = 0; $i < 9; $i++) {
            $soma1 += $cpf[$i] * (10 - $i);
        }
        $resto1 = $soma1 % 11;
        $dv1 = ($resto1 < 2) ? 0 : 11 - $resto1;
        if ($dv1 != $cpf[9]) {
            return false;
        }
        $soma2 = 0;
        for ($i = 0; $i < 10; $i++) {
            $soma2 += $cpf[$i] * (11 - $i);
        }
        $resto2 = $soma2 % 11;
        $dv2 = ($resto2 < 2) ? 0 : 11 - $resto2;

        return $dv2 == $cpf[10];
    }

    public function validarCNPJ($cnpj)
    {
        $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1+$/', $cnpj)) {
            return false;
        }
        $soma1 = 0;
        for ($i = 0, $pos = 5; $i < 12; $i++, $pos--) {
            $pos = ($pos < 2) ? 9 : $pos;
            $soma1 += $cnpj[$i] * $pos;
        }
        $dv1 = ($soma1 % 11 < 2) ? 0 : 11 - ($soma1 % 11);
        if ($dv1 != $cnpj[12]) {
            return false;
        }
        $soma2 = 0;
        for ($i = 0, $pos = 6; $i < 13; $i++, $pos--) {
            $pos = ($pos < 2) ? 9 : $pos;
            $soma2 += $cnpj[$i] * $pos;
        }
        $dv2 = ($soma2 % 11 < 2) ? 0 : 11 - ($soma2 % 11);

        return $dv2 == $cnpj[13];
    }

    public function formatarChave($chave)
    {
        if ($this->validarCPF($chave)) {
            return substr($chave, 0, 3) . '.' . substr($chave, 3, 3) . '.' . substr($chave, 6, 3) . '-' . substr($chave, 9);
        } elseif ($this->validarCNPJ($chave)) {
            return substr($chave, 0, 2) . '.' . substr($chave, 2, 3) . '.' . substr($chave, 5, 3) . '/' . substr($chave, 8, 4) . '-' . substr($chave, 12);
        } elseif (strlen($chave) === 11) {
            return '(' . substr($chave, 0, 2) . ') ' . substr($chave, 2, 5) . '-' . substr($chave, 7);
        }

        return $chave;
    }

    public function imprimir()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['anexos'] = $this->os_model->getAnexos($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        if (! $this->verValoresDaOs()) {
            return $this->load->view('os/imprimirTecnica', $this->data);
        }
        if ($this->data['configuration']['pix_key']) {
            $this->data['qrCode'] = $this->os_model->getQrCode(
                $this->uri->segment(3),
                $this->data['configuration']['pix_key'],
                $this->data['emitente']
            );
            $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);
        }
        
        $this->data['imprimirAnexo'] = isset($_ENV['IMPRIMIR_ANEXOS']) ? (filter_var($_ENV['IMPRIMIR_ANEXOS'] ?? false, FILTER_VALIDATE_BOOLEAN)) : false;

        $this->data = array_merge($this->data, $this->dadosDaImpressao((int) $this->uri->segment(3)));
        $this->data['result'] = osSemCamposInternos($this->data['result']);  // impressão entregue ao cliente
        $this->load->view('os/imprimirOs', $this->data);
    }

    public function imprimirTermica()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        if (! $this->verValoresDaOs()) {
            $this->data['termica'] = true;
            return $this->load->view('os/imprimirTecnica', $this->data);
        }
        $this->data['qrCode'] = $this->os_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);

        $this->data = array_merge($this->data, $this->dadosDaImpressao((int) $this->uri->segment(3)));
        $this->data['result'] = osSemCamposInternos($this->data['result']);  // cupom entregue ao cliente
        $this->load->view('os/imprimirOsTermica', $this->data);
    }

    /** Entrega e projeção financeira do cliente, sem custos ou margens. */
    private function dadosDaImpressao(int $id): array
    {
        $dados = ['mostrarEntrega' => false, 'entregaImpressao' => null, 'financeiroImpressao' => null];
        if ($id > 0 && trifaseEntregaHabilitada() && $this->db->table_exists('trifase_entregas_eventos') && $this->db->table_exists('trifase_entregas_estado')) {
            $this->load->model('Trifase_entrega_model', 'entrega_impressao');
            $dados['mostrarEntrega'] = true;
            $dados['entregaImpressao'] = $this->entrega_impressao->ativa($id);
        }
        if ($id > 0 && trifaseFinanceiroClienteDisponivel($this->db)) {
            $this->load->model('Trifase_financeiro_model', 'financeiro_impressao');
            $dados['financeiroImpressao'] = $this->financeiro_impressao->resumoCliente($id);
        }
        return $dados;
    }

    public function enviar_email()
    {
        // Envia e-mail e grava log: só por POST (com CSRF), nunca por um link.
        if ($this->input->method() !== 'post') {
            redirect(site_url('os'));
        }

        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para enviar O.S. por e-mail.');
            redirect(base_url());
        }

        $this->load->model('mapos_model');
        $this->load->model('usuarios_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        if (! isset($this->data['result']->email)) {
            $this->session->set_flashdata('error', 'O cliente não tem e-mail cadastrado.');
            redirect(site_url('os'));
        }

        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();

        if (! isset($this->data['emitente']->email)) {
            $this->session->set_flashdata('error', 'Efetue o cadastro dos dados de emitente');
            redirect(site_url('os'));
        }

        $idOs = $this->uri->segment(3);

        $emitente = $this->data['emitente'];
        $tecnico = $this->usuarios_model->getById($this->data['result']->usuarios_id);

        // Verificar configuração de notificação
        $ValidarEmail = false;
        if ($this->data['configuration']['os_notification'] != 'nenhum') {
            $remetentes = [];
            switch ($this->data['configuration']['os_notification']) {
                case 'todos':
                    array_push($remetentes, $this->data['result']->email);
                    array_push($remetentes, $tecnico->email);
                    array_push($remetentes, $emitente->email);
                    $ValidarEmail = true;
                    break;
                case 'cliente':
                    array_push($remetentes, $this->data['result']->email);
                    $ValidarEmail = true;
                    break;
                case 'tecnico':
                    array_push($remetentes, $tecnico->email);
                    break;
                case 'emitente':
                    array_push($remetentes, $emitente->email);
                    break;
                default:
                    array_push($remetentes, $this->data['result']->email);
                    $ValidarEmail = true;
                    break;
            }

            if ($ValidarEmail) {
                if (empty($this->data['result']->email) || ! filter_var($this->data['result']->email, FILTER_VALIDATE_EMAIL)) {
                    $this->session->set_flashdata('error', 'Por favor preencha o email do cliente');
                    redirect(site_url('os/visualizar/') . $this->uri->segment(3));
                }
            }

            $enviouEmail = $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço');

            if ($enviouEmail) {
                $this->session->set_flashdata('success', 'O email está sendo processado e será enviado em breve.');
                log_info('Enviou e-mail para o cliente: ' . $this->data['result']->nomeCliente . '. E-mail: ' . $this->data['result']->email);
                redirect(site_url('os'));
            } else {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao enviar e-mail.');
                redirect(site_url('os'));
            }
        }

        $this->session->set_flashdata('success', 'O sistema está com uma configuração ativada para não notificar. Entre em contato com o administrador.');
        redirect(site_url('os'));
    }

    private function devolucaoEstoque($id)
    {
        if ($produtos = $this->os_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            foreach ($produtos as $p) {
                $this->produtos_model->updateEstoque($p->produtos_id, $p->quantidade, '+', ['tipo' => 'os_devolucao', 'origem' => 'OS #' . (int) $id, 'motivo' => 'Cancelamento ou exclusão da OS', 'linha_os' => ['os_id' => (int) $id, 'os_item_id' => (int) $p->idProdutos_os]]);
            }
        }
    }

    private function debitarEstoque($id)
    {
        if ($produtos = $this->os_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            if ($this->data['configuration']['control_estoque']) {
                foreach ($produtos as $p) {
                    $this->produtos_model->updateEstoque($p->produtos_id, $p->quantidade, '-', ['tipo' => 'os_saida', 'origem' => 'OS #' . (int) $id, 'motivo' => 'Reativação da OS', 'linha_os' => ['os_id' => (int) $id, 'os_item_id' => (int) $p->idProdutos_os]]);
                    log_info('ESTOQUE: Produto id ' . $p->produtos_id . ' baixa do estoque. Quantidade: ' . $p->quantidade . '. Motivo: Mudou status que já estava Cancelado para outro');
                }
            }
        }
    }

    public function excluir()
    {
        $lock = null;
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir O.S.');
            return redirect(base_url());
        }

        $id = (int) $this->input->post('id');
        if ($this->db->trans_active()) {
            $this->session->set_flashdata('error', 'Não é possível excluir a OS dentro de outra transação. Nada foi excluído.');
            return redirect(site_url('os/gerenciar'));
        }
        try {
            $lock = (trifaseFinanceiroHabilitado() || $this->db->table_exists('trifase_entregas_eventos') || $this->db->table_exists('trifase_os_equipamentos') || $this->db->table_exists('trifase_orcamento_versoes') || $this->db->table_exists('trifase_atendimentos') || $this->db->table_exists('trifase_estoque_eventos')) && $id > 0 ? new Trifase_os_lock($this->db, $id) : null;
        } catch (Throwable $e) {
            $this->session->set_flashdata('error', 'Não foi possível confirmar a exclusão da OS. Nada foi excluído.');
            return redirect(site_url('os/gerenciar'));
        }
        if ($this->db->table_exists('trifase_os_custos') && $this->db->where('os_id', $id)->count_all_results('trifase_os_custos')) {
            $this->session->set_flashdata('error', 'OS com histórico de custos não pode ser excluída.');
            $lock?->finalizar(false);
            return redirect('os/visualizar/' . $id);
        }
        if ($this->db->table_exists('trifase_cancelamentos') && $this->db->where('os_id', $id)->count_all_results('trifase_cancelamentos')) {
            $this->session->set_flashdata('error', 'OS com histórico de cancelamento não pode ser excluída.');
            $lock?->finalizar(false);
            return redirect('os/visualizar/' . $id);
        }
        if (trifaseAtendimentoDaOs($this->db, $id) !== null) {
            $this->session->set_flashdata('error', 'OS com conclusão técnica registrada não pode ser excluída.');
            $lock?->finalizar(false);
            return redirect('os/visualizar/' . $id);
        }
        if (trifaseOrcamentoTemHistorico($this->db, $id)) {
            $this->session->set_flashdata('error', 'OS com histórico de orçamento não pode ser excluída.');
            $lock?->finalizar(false);
            return redirect('os/visualizar/' . $id);
        }
        if (trifaseEquipamentoDaOs($this->db, $id) !== null) {
            $this->session->set_flashdata('error', 'OS com histórico de unidade identificada não pode ser excluída.');
            $lock?->finalizar(false);
            return redirect('os/visualizar/' . $id);
        }
        if (trifaseEntregaTemHistorico($this->db, $id)) {
            $this->session->set_flashdata('error', 'OS com histórico de entrega não pode ser excluída.');
            $lock?->finalizar(false);
            return redirect('os/visualizar/' . $id);
        }
        if (trifaseFinanceiroOsGerida($this->db, $id)) {
            $this->session->set_flashdata('error', 'OS com histórico financeiro Trifase não pode ser excluída.');
            if ($lock !== null) {
                $lock->finalizar(false);
            }
            return redirect('os/visualizar/' . $id);
        }
        // Volta para a listagem com os mesmos filtros (só os permitidos).
        $listagem = site_url('os/gerenciar') . listagemQuery($this->filtrosDaListagem());

        $os = $this->os_model->getByIdCobrancas($id);
        if ($os == null) {
            $os = $this->os_model->getById($id);
            if ($os == null) {
                $this->session->set_flashdata('error', 'Erro ao tentar excluir OS.');
                if ($lock !== null) {
                    $lock->finalizar(false);
                }
                return redirect($listagem);
            }
        }

        if (isset($os->idCobranca) && $os->status != 'canceled') {
            $this->session->set_flashdata('error', 'Existe uma cobrança associada a esta OS, deve cancelar e/ou excluir a cobrança primeiro!');
            if ($lock !== null) {
                $lock->finalizar(false);
            }
            return redirect($listagem);
        }

        $osStockRefund = $this->os_model->getById($id);
        if ((int) $osStockRefund->faturado === 1
            && $this->os_model->faturaBaixada($id, isset($osStockRefund->lancamento) ? (int) $osStockRefund->lancamento : null)) {
            $this->session->set_flashdata('error', 'A fatura desta OS já tem pagamento baixado: estorne o recebimento antes de excluir a OS.');
            if ($lock !== null) {
                $lock->finalizar(false);
            }
            return redirect($listagem);
        }

        // Legado sem lock condicional: transação própria verificada; o lock já abriu a sua.
        $transLegado = $lock === null;
        if ($transLegado && $this->db->trans_begin() !== true) {
            $this->session->set_flashdata('error', 'Não foi possível iniciar a exclusão da OS. Nada foi excluído.');
            return redirect($listagem);
        }
        $debugAnterior = $this->db->db_debug;
        $this->db->db_debug = false;
        $erroDb = false;
        $erroMotivo = null;
        $planoAnexos = null;
        $servicoAnexos = null;
        try {
            // Plano dentro da transação, antes de qualquer mutação.
            $consultaAnexos = $this->db->where('os_id', $id)->get('anexos');
            if ($consultaAnexos === false || ! is_object($consultaAnexos)) {
                $erroMotivo = 'incerto';
                throw new RuntimeException('Anexos não consultados.');
            }
            require_once APPPATH . 'libraries/AnexoExclusao.php';
            $servicoAnexos = new AnexoExclusao($this->db);
            $planoAnexos = $servicoAnexos->planejarAnexos($consultaAnexos->result());
            if (! $planoAnexos['valido']) {
                $erroMotivo = 'invalido';
                throw new RuntimeException('Plano de anexos inválido.');
            }

            if (isset($os->idCobranca) && $os->status == 'canceled') {
                if ($this->db->where('os_id', $id)->delete('cobrancas') === false) {
                    throw new RuntimeException('Cobrança não removida.');
                }
            }
            if (strtolower($osStockRefund->status) != 'cancelado') {
                $this->devolucaoEstoque($id);
            }
            foreach (['servicos_os', 'produtos_os', 'anexos', 'anotacoes_os'] as $tabela) {
                if ($this->db->where('os_id', $id)->delete($tabela) === false) {
                    throw new RuntimeException('Falha ao excluir ' . $tabela . '.');
                }
            }
            if ($this->os_model->historicoDisponivel() && $this->db->where('os_id', $id)->delete('os_historico') === false) {
                throw new RuntimeException('Falha ao excluir os_historico.');
            }
            $removeuOs = $this->db->where('idOs', $id)->delete('os');
            $afetadasOs = (int) $this->db->affected_rows();
            if ((int) $osStockRefund->faturado === 1) {
                $this->os_model->excluirFatura($id, isset($osStockRefund->lancamento) ? (int) $osStockRefund->lancamento : null);
            }
            if ($removeuOs !== true || $afetadasOs !== 1 || $this->db->trans_status() === false) {
                throw new RuntimeException('Exclusão não confirmada.');
            }
            if ($lock !== null) {
                $lock->finalizar(true);
            } elseif ($this->db->trans_commit() !== true) {
                throw new RuntimeException('Commit não confirmado.');
            }
        } catch (Throwable $e) {
            if ($lock !== null) {
                try {
                    $lock->finalizar(false);
                } catch (Throwable $ignorado) {
                }
            } elseif ($transLegado) {
                $this->db->trans_rollback();
            }
            $erroDb = true;
        } finally {
            $this->db->db_debug = $debugAnterior;
        }
        if ($erroDb) {
            $mensagem = $erroMotivo === 'invalido'
                ? 'A OS tem anexo com caminho inválido ou referência incerta: nada foi excluído.'
                : 'Não foi possível confirmar a exclusão da OS. Os arquivos foram preservados; verifique os registros antes de tentar novamente.';
            $this->session->set_flashdata('error', $mensagem);
            return redirect($listagem);
        }

        // Só depois do commit confirmado remove conteúdos exclusivos; shared é
        // reconsultado no pós-commit e retido se ainda referenciado/incerto.
        $finalAnexos = $servicoAnexos->finalizarAnexos($planoAnexos);
        log_info('Removeu uma OS. ID: ' . $id);
        if ($finalAnexos['compartilhados'] !== []) {
            log_message('info', 'OS ' . $id . ' excluída; conteúdo compartilhado retido: ' . implode('; ', $finalAnexos['compartilhados']));
        }
        if ($finalAnexos['retidos'] !== []) {
            log_message('error', 'OS ' . $id . ' excluída; conteúdo de anexo retido: ' . implode('; ', $finalAnexos['retidos']));
            $this->session->set_flashdata('error', 'OS excluída, mas ' . count($finalAnexos['retidos']) . ' conteúdo(s) de anexo ficaram retidos para verificação.');
        } else {
            $this->session->set_flashdata('success', 'OS excluída com sucesso!');
        }
        return redirect($listagem);
    }

    public function autoCompleteProduto()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs']), 'autoCompleteProduto');
    }

    public function autoCompleteProdutoSaida()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs', 'aVenda', 'eVenda']), 'autoCompleteProdutoSaida');
    }

    public function autoCompleteCliente()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda']), 'autoCompleteCliente');
    }

    public function autoCompleteUsuario()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda']), 'autoCompleteUsuario');
    }

    public function autoCompleteTermoGarantia()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs']), 'autoCompleteTermoGarantia');
    }

    public function autoCompleteServico()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs']), 'autoCompleteServico');
    }

    /**
     * Resposta dos autocompletes: sempre um array JSON, vazio sem permissão,
     * sem termo ou sem resultado (na v4 a resposta vinha vazia, sem corpo).
     * Todos os seletores aceitam termo vazio para a lista inicial,
     * sempre limitada pelo model e pelas permissões do endpoint.
     *
     * A permissão é conferida em cada método público (o PermissionsMapTest
     * confere a regra do mapa com a checagem de cada um).
     */
    private function responderAutocomplete(bool $permitido, string $metodo): void
    {
        $termo = $this->input->get('term');
        $itensCatalogo = in_array($metodo, ['autoCompleteProduto', 'autoCompleteServico'], true)
            || ($metodo === 'autoCompleteProdutoSaida' && ! $this->hasAnyPermission(['aVenda', 'eVenda']));
        $itens = $permitido && is_string($termo)
            ? $this->os_model->{$metodo}(mb_strtolower(trim($termo)))
            : [];

        if ($itensCatalogo && ! $this->verValoresDaOs()) {
            $itens = array_map(static fn ($item) => [
                'id' => $item['id'], 'valor' => $item['valor'], 'label' => $item['valor'],
                'detalhe' => isset($item['estoque']) ? 'Estoque: ' . $item['estoque'] : '',
            ] + (isset($item['estoque']) ? ['estoque' => $item['estoque']] : []), $itens);
        }

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($itens));
    }

    /*
     * Endpoints da tela da OS (#2842). Todos recebem o idOs no POST, conferem
     * se a OS existe e pode ser alterada (osParaAlterar()) e respondem JSON:
     *
     *     {result, message, erros?: {campo: mensagem}, html?: {parte: html}, totais?}
     *
     * 200 com os trechos da tela renderizados de novo; 403 sem permissão ou
     * com a OS faturada/cancelada; 404 OS ou item inexistente; 422 com os
     * erros por campo; 500 quando o banco não gravou.
     */

    public function adicionarProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->adicionarItem('produto');
    }

    public function excluirProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->excluirItem('produto');
    }

    public function alterarProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->alterarItem('produto');
    }

    public function alterarServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->alterarItem('servico');
    }

    public function adicionarServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->adicionarItem('servico');
    }

    public function excluirServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->excluirItem('servico');
    }

    /**
     * Produto ou serviço novo na OS. O id do cadastro vem do autocomplete e é
     * conferido no banco; com o controle de estoque ligado, o produto sai do
     * estoque. Mudar os itens tira o desconto (o total mudou), como na v4.
     */
    private function adicionarItem(string $tipo): void
    {
        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }
        if ($this->itemComercialBloqueado($os)) {
            return;
        }

        $produto = $tipo === 'produto';
        $idCadastro = (int) $this->input->post($produto ? 'idProduto' : 'idServico');
        $cadastro = $idCadastro > 0
            ? ($produto ? $this->os_model->getProdutoCadastro($idCadastro) : $this->os_model->getServicoCadastro($idCadastro))
            : null;
        $controleEstoque = (bool) ($this->data['configuration']['control_estoque'] ?? false);

        $post = $this->input->post();
        if (! $this->verValoresDaOs()) {
            if (array_intersect(['preco', 'descontoItem', 'tipoDescontoItem'], array_keys($post)) !== []) {
                $this->responderJson(403, ['result' => false, 'message' => 'Sem permissão para alterar preços ou descontos. O preço é definido pelo cadastro.']);
                return;
            }
            $post['preco'] = number_format((float) ($produto ? ($cadastro->precoVenda ?? 0) : ($cadastro->preco ?? 0)), 2, '.', '');
        }
        [$dados, $erros] = osItemDoFormulario($post, $tipo, $cadastro, $controleEstoque);
        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $idOs = (int) $os->idOs;
        if (isset($dados['desconto']) && ! $this->os_model->descontoPorItemDisponivel()) {
            $this->responderDescontoPorItemIndisponivel();

            return;
        }

        if ($produto && $controleEstoque && ! trifaseRazaoEstoquePorLinhaDisponivel($this->db)) {
            $this->responderJson(422, ['result' => false, 'message' => 'Atualize o banco antes de registrar baixas de estoque da OS.']);

            return;
        }

        if (! $this->os_model->add($produto ? 'produtos_os' : 'servicos_os', $dados + ['os_id' => $idOs])) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível adicionar. Tente de novo.']);

            return;
        }

        try {
            $itemNovo = (int) $this->db->insert_id();
            if (trifaseEstoqueHabilitado()) {
                $this->load->model('Trifase_estoque_model', 'custos_estoque');
                $this->custos_estoque->capturarItem($idOs, $tipo, $itemNovo, (int) $this->session->userdata('id_admin'));
            }
            if ($produto && $controleEstoque) {
                $this->load->model('produtos_model');
                $this->produtos_model->updateEstoque($dados['produtos_id'], $dados['quantidade'], '-', ['tipo' => 'os_saida', 'origem' => 'OS #' . $idOs, 'motivo' => 'Inclusão de peça na OS', 'linha_os' => ['os_id' => $idOs, 'os_item_id' => $itemNovo]]);
            }
        } catch (DomainException $e) {
            $this->responderJson(422, ['result' => false, 'message' => $e->getMessage()]);
            return;
        } catch (RuntimeException $e) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível registrar item, custo e estoque. Nenhuma alteração foi confirmada.']);
            return;
        }

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info(($produto ? 'Adicionou produto' : 'Adicionou serviço') . ' a uma OS. ID (OS): ' . $idOs);

        $nome = $produto ? $cadastro->descricao : $cadastro->nome;
        $this->responderTrechos($idOs, $tipo, $nome . ' adicionado à OS.' . ($tinhaDesconto ? ' O desconto foi removido porque o total mudou.' : ''));
    }

    public function descontoProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->descontoDoItem('produto');
    }

    public function descontoServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->descontoDoItem('servico');
    }

    /**
     * Desconto individual de um produto ou serviço já na OS (#2880), em R$ ou
     * %. O item vem do banco e tem de ser da OS; o valor com desconto é
     * calculado aqui sobre o preço x quantidade gravados (0 tira o desconto).
     * Como o total muda, o desconto geral da OS é removido, como ao
     * adicionar ou excluir itens.
     */
    private function descontoDoItem(string $tipo): void
    {
        if (! $this->verValoresDaOs()) {
            $this->responderJson(403, ['result' => false, 'message' => 'Sem permissão para alterar valores financeiros.']);
            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $produto = $tipo === 'produto';
        $idOs = (int) $os->idOs;
        if ($this->itemComercialBloqueado($os)) {
            return;
        }
        $idItem = (int) $this->input->post('idItem');
        $item = $idItem > 0
            ? ($produto ? $this->os_model->getProdutoDaOs($idOs, $idItem) : $this->os_model->getServicoDaOs($idOs, $idItem))
            : null;

        if (! $item) {
            $this->responderJson(404, ['result' => false, 'message' => 'Item não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        if (! $this->os_model->descontoPorItemDisponivel()) {
            $this->responderDescontoPorItemIndisponivel();

            return;
        }

        // Serviço sem preço na OS usa o do cadastro (Os_model::valorTotalOS()).
        if (! $produto && (float) $item->preco <= 0) {
            $cadastro = $this->os_model->getServicoCadastro((int) $item->servicos_id);
            $item->precoVenda = $cadastro->preco ?? 0;
        }

        [$desconto, $erros] = osDescontoDoItem(osValorBrutoDoItem($item), $this->input->post('tipoDescontoItem'), $this->input->post('descontoItem'));
        if ($erros === [] && trim((string) $this->input->post('descontoItem')) === '') {
            $erros['descontoItem'] = 'Informe o desconto, ou 0 para tirar.';
        }

        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $tabela = $produto ? 'produtos_os' : 'servicos_os';
        $chave = $produto ? 'idProdutos_os' : 'idServicos_os';
        if (! $this->os_model->edit($tabela, $desconto, $chave, $idItem)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível aplicar o desconto. Tente de novo.']);

            return;
        }

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info('Alterou o desconto de ' . ($produto ? 'um produto' : 'um serviço') . ' de uma OS. ID (OS): ' . $idOs);

        $this->responderTrechos($idOs, $tipo, ($desconto['desconto'] > 0 ? 'Desconto do item aplicado.' : 'Desconto do item removido.') . ($tinhaDesconto ? ' O desconto geral da OS foi removido porque o total mudou.' : ''));
    }

    /**
     * Tira um produto ou serviço da OS. O item, a quantidade e o produto vêm
     * do banco (na v4 a quantidade a devolver ao estoque vinha do navegador).
     */
    /**
     * Altera quantidade e valor de uma peça ou serviço já lançado na OS. Mesmas barreiras de adicionar e remover (OS editável, trava da OS,
     * desconto negociado do orçamento, permissão de valores). O estoque de peça muda SÓ pela diferença de quantidade, numa única
     * movimentação ligada à linha; o desconto do item acompanha o novo valor (e a alteração é recusada se ele deixar de caber); o desconto
     * geral cai porque o total mudou, como em adicionar e remover; a alteração fica anotada no histórico da OS.
     */
    private function alterarItem(string $tipo): void
    {
        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }
        if ($this->itemComercialBloqueado($os)) {
            return;
        }

        $produto = $tipo === 'produto';
        $idOs = (int) $os->idOs;
        // O estoque das peças de uma OS cancelada já foi devolvido: alterar a quantidade depois disso moveria o estoque de novo.
        if ($os->status === 'Cancelado') {
            $this->responderJson(403, ['result' => false, 'message' => 'OS cancelada não aceita alteração de itens.']);

            return;
        }
        $idItem = (int) $this->input->post('idItem');
        $item = $idItem > 0
            ? ($produto ? $this->os_model->getProdutoDaOs($idOs, $idItem) : $this->os_model->getServicoDaOs($idOs, $idItem))
            : null;
        if (! $item) {
            $this->responderJson(404, ['result' => false, 'message' => 'Item não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        $baseEnviada = $this->input->post('base_item');
        if (is_string($baseEnviada) && ! hash_equals($baseEnviada, osBaseDoItem($item))) {
            $this->responderJson(422, ['result' => false, 'message' => 'Este item foi alterado por outra pessoa depois que você abriu a edição. Recarregue a OS e refaça a alteração.', 'erros' => ['quantidade' => 'Este item foi alterado por outra pessoa. Recarregue a OS.']]);

            return;
        }

        $verValores = $this->verValoresDaOs();
        if (! $verValores && $this->input->post('preco') !== null) {
            $this->responderJson(403, ['result' => false, 'message' => 'Sem permissão para alterar preços. O valor é controlado pelo financeiro.']);

            return;
        }

        $cadastro = $produto ? $this->os_model->getProdutoCadastro((int) $item->produtos_id) : $this->os_model->getServicoCadastro((int) $item->servicos_id);
        $erros = [];
        $quantidade = osNumero($this->input->post('quantidade'));
        if ($quantidade === null || $quantidade <= 0) {
            $erros['quantidade'] = 'Informe uma quantidade maior que zero.';
        } elseif ($produto && floor($quantidade) != $quantidade) {
            $erros['quantidade'] = 'A quantidade de produto é um número inteiro.';
        }
        // Serviço sem preço na OS usa o do cadastro (Os_model::valorTotalOS()): esse é o valor efetivo enquanto a pessoa não informar outro.
        $precoAtual = (float) $item->preco > 0 ? (float) $item->preco : (float) ($produto ? ($cadastro->precoVenda ?? 0) : ($cadastro->preco ?? 0));
        $preco = $precoAtual;
        if ($verValores) {
            $informado = valorDecimal($this->input->post('preco'));
            if ($informado === null) {
                $erros['preco'] = 'Informe um preço válido, como 49,90.';
            } else {
                $preco = round((float) $informado, 2);
            }
        }
        // Valor que vale para a linha: o informado quando a pessoa o mudou; senão o efetivo atual (em linha antiga de valor zero, o do cadastro, como o
        // resto do sistema lê). Todas as conferências abaixo e a gravação usam ESTE valor e o mesmo bruto.
        $mudouPreco = $verValores && ! isset($erros['preco']) && round((float) $item->preco, 2) !== round($preco, 2);
        $precoEfetivo = $mudouPreco ? $preco : $precoAtual;
        $bruto = $erros === [] ? round($precoEfetivo * $quantidade, 2) : 0.0;
        // Tetos das colunas (DECIMAL(10,2) e quantidade) conferidos ANTES de qualquer movimentação: valor acima deles seria truncado em silêncio
        // pelo banco e o estoque já teria mudado.
        if ($erros === []) {
            if ($quantidade > 1000000) {
                $erros['quantidade'] = 'A quantidade passa do limite permitido (1.000.000).';
            } elseif ($precoEfetivo > 99999999.99) {
                $erros['preco'] = 'O valor passa do limite permitido (R$ 99.999.999,99).';
            } elseif ($bruto > 99999999.99) {
                $erros['quantidade'] = 'O valor da linha (quantidade × valor) passa do limite permitido (R$ 99.999.999,99).';
            }
        }
        // Valor zero é lido pelo sistema como "usar o preço do cadastro" (linhas antigas): gravá-lo agora mostraria um valor e guardaria outro.
        // Brinde é o desconto de 100% do item. Linha que já está com zero e não é tocada no valor segue como estava.
        if ($erros === [] && $mudouPreco && round($preco, 2) <= 0.0) {
            $erros['preco'] = 'Informe um valor maior que zero. Para dar o item sem cobrança, use o desconto de 100% do item.';
        }
        $controleEstoque = (bool) ($this->data['configuration']['control_estoque'] ?? false);
        $diferenca = $erros === [] && $produto ? (int) $quantidade - (int) $item->quantidade : 0;
        if ($erros === [] && $produto && $controleEstoque && $diferenca > 0 && $cadastro !== null && $diferenca > (float) $cadastro->estoque) {
            $erros['quantidade'] = 'Estoque insuficiente: há ' . (int) $cadastro->estoque . ' em estoque e a alteração precisa de mais ' . $diferenca . '.';
        }
        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $quantidade = $produto ? (int) $quantidade : (float) $quantidade;
        $preco = $precoEfetivo;
        if (round((float) $item->quantidade, 3) === round((float) $quantidade, 3) && ! $mudouPreco) {
            $this->responderJson(200, ['result' => true, 'message' => 'Nenhuma alteração para salvar.']);

            return;
        }

        $subTotal = $bruto; // o bruto já validado contra os tetos, sem recalcular
        $campos = ['quantidade' => $quantidade] + ($mudouPreco ? ['preco' => $preco] : []);
        if ((float) $item->desconto > 0) {
            if (! $this->os_model->descontoPorItemDisponivel()) {
                $this->responderDescontoPorItemIndisponivel();

                return;
            }
            [$desconto, $errosDesconto] = osDescontoDoItem($bruto, $item->tipo_desconto, (string) $item->desconto);
            if ($errosDesconto !== []) {
                $this->responderJson(422, ['result' => false, 'message' => 'O desconto deste item não cabe no novo valor (' . dinheiro($bruto) . '). Ajuste o desconto do item antes de alterar.', 'erros' => ['quantidade' => 'O desconto do item não cabe no novo valor.']]);

                return;
            }
            $subTotal = $desconto['subTotal'];
        }
        $campos['subTotal'] = $subTotal;

        if ($produto && $controleEstoque && ! trifaseRazaoEstoquePorLinhaDisponivel($this->db)) {
            $this->responderJson(422, ['result' => false, 'message' => 'Atualize o banco antes de registrar baixas de estoque da OS.']);

            return;
        }

        $tabela = $produto ? 'produtos_os' : 'servicos_os';
        $chave = $produto ? 'idProdutos_os' : 'idServicos_os';
        $contexto = ['origem' => 'OS #' . $idOs, 'motivo' => 'Alteração da quantidade da peça na OS (' . (int) $item->quantidade . ' para ' . (int) $quantidade . ')', 'linha_os' => ['os_id' => $idOs, 'os_item_id' => $idItem]];
        try {
            if ($produto && $controleEstoque && $diferenca !== 0) {
                $this->load->model('produtos_model');
                if ($diferenca < 0) {
                    // Devolução ANTES de gravar a linha: a validação do estoque compara com a quantidade ainda registrada na linha.
                    $this->produtos_model->updateEstoque($item->produtos_id, -$diferenca, '+', ['tipo' => 'os_devolucao'] + $contexto);
                }
            }
            if (! $this->os_model->edit($tabela, $campos, $chave, $idItem)) {
                throw new RuntimeException('Não foi possível alterar o item.');
            }
            if ($produto && $controleEstoque && $diferenca > 0) {
                // Baixa DEPOIS de gravar a linha: a diferença tem de caber na nova quantidade da linha.
                $this->produtos_model->updateEstoque($item->produtos_id, $diferenca, '-', ['tipo' => 'os_saida'] + $contexto);
            }
        } catch (DomainException $e) {
            $this->responderJson(422, ['result' => false, 'message' => $e->getMessage(), 'erros' => ['quantidade' => $e->getMessage()]]);

            return;
        } catch (RuntimeException $e) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível alterar o item e conciliar o estoque. Nenhuma alteração foi confirmada.']);

            return;
        }

        $nome = $produto ? (string) ($cadastro->descricao ?? 'Peça') : (string) ($cadastro->nome ?? 'Serviço');
        $nota = '[Operador #' . (int) $this->session->userdata('id_admin') . '] ' . ($produto ? 'Peça ' : 'Serviço ') . $nome . ': quantidade '
            . rtrim(rtrim(number_format((float) $item->quantidade, 3, ',', ''), '0'), ',') . ' → ' . rtrim(rtrim(number_format((float) $quantidade, 3, ',', ''), '0'), ',')
            . ($verValores ? '; valor ' . dinheiro($precoAtual) . ' → ' . dinheiro($preco) : '') . '.';
        $this->db->insert('anotacoes_os', ['os_id' => $idOs, 'anotacao' => mb_strlen($nota) > 250 ? mb_substr($nota, 0, 247) . '…' : $nota, 'data_hora' => date('Y-m-d H:i:s')]);

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info(($produto ? 'Alterou produto' : 'Alterou serviço') . ' de uma OS. ID (OS): ' . $idOs);

        $this->responderTrechos($idOs, $tipo, ($produto ? 'Peça alterada.' : 'Serviço alterado.') . ($tinhaDesconto ? ' O desconto geral foi removido porque o total mudou.' : ''));
    }

    private function excluirItem(string $tipo): void
    {
        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }
        if ($this->itemComercialBloqueado($os)) {
            return;
        }

        $produto = $tipo === 'produto';
        $idOs = (int) $os->idOs;
        $idItem = (int) $this->input->post('idItem');
        $item = $idItem > 0
            ? ($produto ? $this->os_model->getProdutoDaOs($idOs, $idItem) : $this->os_model->getServicoDaOs($idOs, $idItem))
            : null;

        if (! $item) {
            $this->responderJson(404, ['result' => false, 'message' => 'Item não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        if ($produto) {
            $this->load->model('produtos_model');
            try {
                $this->produtos_model->updateEstoque($item->produtos_id, $item->quantidade, '+', ['tipo' => 'os_devolucao', 'origem' => 'OS #' . $idOs, 'motivo' => 'Remoção de peça da OS', 'linha_os' => ['os_id' => $idOs, 'os_item_id' => $idItem]]);
            } catch (DomainException $e) {
                $this->responderJson(422, ['result' => false, 'message' => $e->getMessage()]);
                return;
            } catch (RuntimeException $e) {
                $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível conciliar o estoque.']);
                return;
            }
        }

        if (! $this->os_model->delete($produto ? 'produtos_os' : 'servicos_os', $produto ? 'idProdutos_os' : 'idServicos_os', $idItem)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível excluir. Tente de novo.']);

            return;
        }

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info(($produto ? 'Removeu produto' : 'Removeu serviço') . ' de uma OS. ID (OS): ' . $idOs);

        $this->responderTrechos($idOs, $tipo, ($produto ? 'Produto removido da OS.' : 'Serviço removido da OS.') . ($tinhaDesconto ? ' O desconto foi removido porque o total mudou.' : ''));
    }

    /** 422 de uma instalação que ainda não rodou a migration do desconto por item (#2880). */
    private function responderDescontoPorItemIndisponivel(): void
    {
        $mensagem = 'O desconto por item precisa da atualização do banco de dados (Configurações > Atualizar banco).';
        $this->responderJson(422, ['result' => false, 'message' => $mensagem, 'erros' => ['_geral' => $mensagem]]);
    }

    /**
     * Resposta de sucesso com os trechos da tela que a mudança afeta.
     */
    private function responderTrechos(int $idOs, string $tipo, string $mensagem, int $status = 200, array $extras = []): void
    {
        $partes = match ($tipo) {
            'produto' => ['abas', 'produtos', 'totais', 'desconto', 'pix'],
            'servico' => ['abas', 'servicos', 'totais', 'desconto', 'pix'],
            'anexo' => ['abas', 'anexos'],
            'anotacao' => ['abas', 'anotacoes'],
            'desconto' => ['totais', 'desconto', 'pix'],
            default => throw new InvalidArgumentException("Tipo de trecho desconhecido: {$tipo}"),
        };

        if ($status < 400 && $this->financeiroLock !== null && in_array($tipo, ['produto', 'servico', 'desconto'], true)) {
            try {
                if ($this->reavaliarRecusa($idOs)) {
                    $aba = listagemFiltros(['aba' => OS_ABAS], $this->input->post())['aba'] ?? 'resumo';
                    $this->responderJson($status, ['result' => true, 'redirecionar' => site_url('os/visualizar/' . $idOs) . '?aba=' . $aba]);
                    return;
                }
            } catch (RuntimeException $e) {
                $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível atualizar o andamento do orçamento.']);
                return;
            }
        }

        $this->responderJson($status, [
            'result' => $status < 400,
            'message' => $mensagem,
            'html' => $this->partesDaTela($idOs, $partes),
            'totais' => $this->verValoresDaOs() ? $this->os_model->totais($this->os_model->getById($idOs)) : null,
        ] + $extras);
    }

    /**
     * Análise técnica da visualização da OS: grava UM dos dois textos, "laudo" (público) ou "observacoes" (interno), sem tocar em
     * valores, itens ou vínculos. O texto sai pelo mesmo tratamento do formulário técnico (osTextoParaGravar) e, com o
     * financeiro ligado, pelo mesmo caminho transacional e com histórico (Trifase_financeiro_model::salvarTecnico).
     */
    public function salvarAnalise()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }
        $os = $this->osParaAlterar(true);
        if (! $os) {
            return;
        }
        $coluna = ['laudo' => 'laudoTecnico', 'observacoes' => 'observacoes'][(string) $this->input->post('campo')] ?? null;
        $texto = $this->input->post('texto');
        if ($coluna === null || ! is_string($texto)) {
            $this->responderJson(422, ['result' => false, 'message' => 'Informe o campo e o texto.']);

            return;
        }
        if (strlen($texto) > 60000) {
            $this->responderJson(422, ['result' => false, 'message' => 'Texto muito extenso.', 'erros' => ['texto' => 'Texto muito extenso.']]);

            return;
        }
        $idOs = (int) $os->idOs;
        $base = $this->input->post('base');
        $conflito = 'Este texto foi alterado por outra pessoa depois que você abriu a edição. Recarregue a OS e refaça a alteração.';
        // Conferência e gravação sob a MESMA trava da OS: duas gravações simultâneas não passam ambas pela conferência.
        try {
            $lock = new Trifase_os_lock($this->db, $idOs);
        } catch (DomainException $e) {
            $this->responderJson(404, ['result' => false, 'message' => 'OS não encontrada. Recarregue a página.']);

            return;
        }
        try {
            if (is_string($base) && ! hash_equals($base, osBaseDoTexto(osTextoParaEdicao((string) $lock->os->$coluna)))) {
                $lock->finalizar(false);
                $this->responderJson(422, ['result' => false, 'message' => $conflito, 'erros' => ['_geral' => $conflito]]);

                return;
            }
            if (trifaseFinanceiroHabilitado()) {
                $this->load->model('Trifase_financeiro_model', 'financeiro_analise');
                $this->financeiro_analise->salvarTecnico($idOs, [$coluna => $texto], (int) $this->usuarioLogado());
            } elseif (! $this->os_model->edit('os', [$coluna => osTextoParaGravar($texto)], 'idOs', $idOs)) {
                throw new RuntimeException('Não foi possível salvar.');
            }
            $lock->finalizar(true);
        } catch (DomainException $e) {
            $lock->finalizar(false);
            $this->responderJson(422, ['result' => false, 'message' => $e->getMessage(), 'erros' => ['texto' => $e->getMessage()]]);

            return;
        } catch (RuntimeException) {
            $lock->finalizar(false);
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível salvar agora. Tente novamente.']);

            return;
        } catch (Throwable $e) {
            $lock->finalizar(false);
            throw $e;
        }
        log_info('Atualizou a análise técnica de uma OS. ID (OS): ' . $idOs);
        $dados = $this->dadosDaTela($this->os_model->getById($idOs), 'resumo');
        $this->responderJson(200, [
            'result' => true,
            'message' => $coluna === 'laudoTecnico' ? 'Laudo técnico salvo.' : 'Observação técnica salva.',
            // Só o campo salvo é renderizado de novo: o rascunho aberto no outro campo não se perde.
            'html' => ['pilotoanalise' . ($coluna === 'laudoTecnico' ? 'laudo' : 'observacoes') => $this->load->view('trifase/analise-campo', $dados + ['chaveAnalise' => $coluna === 'laudoTecnico' ? 'laudo' : 'observacoes'], true)],
        ]);
    }

    /**
     * Edição local da recepção (bloco 2 da visualização): selo, série, IMEI, acessórios e estado na entrada (a identificação desta
     * OS, pelo mesmo caminho versionado e com histórico da correção da identificação) e o defeito relatado (texto da OS, com a
     * mesma gravação da análise técnica). Só altera esta OS; o cadastro do equipamento e as demais OS não mudam.
     */
    public function salvarRecepcao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }
        $os = $this->osParaAlterar(true);
        if (! $os) {
            return;
        }
        $idOs = (int) $os->idOs;
        $usuario = (int) $this->usuarioLogado();
        $defeito = $this->input->post('defeito');
        if ($defeito !== null && (! is_string($defeito) || strlen($defeito) > 60000)) {
            $this->responderJson(422, ['result' => false, 'message' => 'Texto do defeito inválido ou muito extenso.', 'erros' => ['defeito' => 'Texto do defeito inválido ou muito extenso.']]);

            return;
        }
        $this->load->helper('trifase_equipamento');
        $alterou = [];
        // Tudo sob UMA trava da OS e uma só transação: a conferência do que mudou e as duas gravações (identificação e defeito) valem juntas ou não valem.
        try {
            $lock = new Trifase_os_lock($this->db, $idOs);
        } catch (DomainException $e) {
            $this->responderJson(404, ['result' => false, 'message' => 'OS não encontrada. Recarregue a página.']);

            return;
        }
        try {
            // Edição simultânea: o que vale é o que ESTA pessoa mudou em relação ao que a tela dela mostrou (bases enviadas pelo formulário),
            // nunca a diferença para o valor de agora. Campo que ela não tocou não é regravado; campo que ela tocou e outra pessoa já mudou é recusado.
            $baseDefeito = $this->input->post('base_defeito');
            $mudouDefeito = false;
            if (is_string($defeito)) {
                $baseD = is_string($baseDefeito) ? $baseDefeito : osBaseDoTexto(osTextoParaEdicao((string) $lock->os->defeito));
                $mudouDefeito = ! hash_equals($baseD, osBaseDoTexto($defeito));
                if ($mudouDefeito && ! hash_equals($baseD, osBaseDoTexto(osTextoParaEdicao((string) $lock->os->defeito)))) {
                    throw new DomainException('O defeito relatado foi alterado por outra pessoa depois que você abriu esta edição. Recarregue a OS e refaça a alteração.');
                }
            }
            if (trifaseEquipamentosHabilitados()) {
                $this->load->model('Trifase_equipamento_model', 'equipamentos_os');
                $identificacao = $this->equipamentos_os->identificacaoDaOs($idOs);
                if ($identificacao['estado'] === 'ok') {
                    $atual = $identificacao['equipamento'];
                    $novo = ['marca' => (string) $atual->marca, 'modelo' => (string) $atual->modelo];
                    foreach (['selo', 'serie', 'imei', 'itens_recebidos', 'estado_entrada'] as $campo) {
                        $enviado = $this->input->post($campo);
                        $novo[$campo] = is_string($enviado) ? $enviado : (string) $atual->$campo;
                    }
                    $baseIdent = $this->input->post('base_ident');
                    $baseI = is_string($baseIdent) ? $baseIdent : osBaseDaIdentificacao($atual);
                    if (! hash_equals($baseI, osBaseDaIdentificacao($novo))) {
                        $motivo = $this->input->post('motivo');
                        $motivo = is_string($motivo) && trim($motivo) !== '' ? $motivo : 'Edição da recepção pela OS';
                        $versao = filter_var($this->input->post('versao'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                        $chave = $this->input->post('operacao');
                        if ($versao === false || ! is_string($chave)) {
                            throw new DomainException('Recarregue a OS e tente de novo.');
                        }
                        $this->equipamentos_os->corrigir($idOs, $novo, $versao, $motivo, $usuario, $chave);
                        $alterou[] = 'identificação';
                    }
                }
            }
            if ($mudouDefeito) {
                if (trifaseFinanceiroHabilitado()) {
                    $this->load->model('Trifase_financeiro_model', 'financeiro_analise');
                    $this->financeiro_analise->salvarTecnico($idOs, ['defeito' => $defeito], $usuario);
                } elseif (! $this->os_model->edit('os', ['defeito' => osTextoParaGravar($defeito)], 'idOs', $idOs)) {
                    throw new RuntimeException('Não foi possível salvar.');
                }
                $alterou[] = 'defeito';
            }
            $lock->finalizar(true);
        } catch (DomainException $e) {
            $lock->finalizar(false);
            $this->responderJson(422, ['result' => false, 'message' => $e->getMessage(), 'erros' => ['_geral' => $e->getMessage()]]);

            return;
        } catch (RuntimeException) {
            $lock->finalizar(false);
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível salvar agora. Recarregue a OS e confira antes de tentar de novo.']);

            return;
        } catch (Throwable $e) {
            $lock->finalizar(false);
            throw $e;
        }
        if ($alterou !== []) {
            log_info('Editou a recepção de uma OS (' . implode(', ', $alterou) . '). ID (OS): ' . $idOs);
        }
        $os = $this->os_model->getById($idOs);
        $dados = array_merge($this->dadosDaTela($os, 'resumo'), $this->dadosDoPiloto($os), ['os' => $os]);
        $this->responderJson(200, [
            'result' => true,
            'message' => $alterou === [] ? 'Nenhuma alteração para salvar.' : 'Recepção salva.',
            'html' => [
                'pilotorecepcao' => $this->load->view('trifase/os-recepcao-dados', $dados, true),
                'pilotoidentificacaojanela' => $this->load->view('trifase/os-janela-identificacao', $dados, true),
            ],
        ]);
    }

    public function anexar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar(true);
        if (! $os) {
            return;
        }

        // O id compõe o caminho do diretório: vem da OS conferida no banco, e
        // não do POST.
        $idOs = (int) $os->idOs;

        $arquivos = $_FILES['userfile'] ?? null;
        if (! is_array($arquivos) || ! is_array($arquivos['name'] ?? null) || array_filter($arquivos['name'], static fn ($nome) => (string) $nome !== '') === []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Escolha ao menos um arquivo.', 'erros' => ['userfile[]' => 'Escolha ao menos um arquivo.']]);

            return;
        }

        $this->load->library('upload');
        $this->load->library('image_lib');

        // Pasta relativa a STORAGE_PATH, fora de assets/: o arquivo só sai por os/anexo.
        $relativo = 'anexos/' . date('m-Y') . '/OS-' . $idOs;
        $directory = armazenamentoPasta($relativo . '/thumbs') !== null ? armazenamentoPasta($relativo) : null;

        if ($directory === null) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível criar a pasta dos anexos no servidor.']);

            return;
        }

        $this->upload->initialize(armazenamentoConfigUpload($directory, armazenamentoExtensoesAnexo()));

        foreach ($arquivos as $key => $val) {
            $i = 1;
            foreach ($val as $v) {
                $_FILES['file_' . $i][$key] = $v;
                $i++;
            }
        }
        unset($_FILES['userfile']);

        $falhas = [];
        $enviados = 0;

        foreach ($_FILES as $campo => $arquivo) {
            if (! str_starts_with((string) $campo, 'file_')) {
                continue;
            }

            if (! armazenamentoReceber($this->upload, $campo)) {
                $falhas[] = ($arquivo['name'] ?? 'Arquivo') . ': ' . trim(strip_tags($this->upload->display_errors('', '')));

                continue;
            }

            $upload = $this->upload->data();

            // O conteúdo precisa bater com a extensão (o nome já é aleatório: encrypt_name).
            if (($erroConteudo = armazenamentoValidarEnvio($upload)) !== null) {
                $falhas[] = ($arquivo['name'] ?? 'Arquivo') . ': ' . $erroConteudo;

                continue;
            }

            $nome = $upload['file_name'];
            $caminho = $upload['full_path'];

            $thumb = '';
            if ($upload['is_image'] == 1) {
                $this->image_lib->clear();
                $this->image_lib->initialize([
                    'source_image' => $caminho,
                    'new_image' => $upload['file_path'] . 'thumbs' . DIRECTORY_SEPARATOR . 'thumb_' . $nome,
                    'width' => 200,
                    'height' => 125,
                ]);

                if ($this->image_lib->resize()) {
                    $thumb = 'thumb_' . $nome;
                }
            }

            if ($this->os_model->anexar($idOs, $nome, '', $thumb, $relativo)) {
                $enviados++;
            } else {
                @unlink($caminho);
                $falhas[] = ($arquivo['name'] ?? 'Arquivo') . ': não foi possível gravar no banco.';
            }
        }

        if ($enviados > 0) {
            log_info('Adicionou anexo(s) a uma OS. ID (OS): ' . $idOs);
        }

        if ($falhas !== []) {
            // Os que deram certo já aparecem na lista; a mensagem diz quais falharam.
            $this->responderTrechos($idOs, 'anexo', 'Não foi possível anexar: ' . implode(' ', $falhas), 422, [
                'erros' => ['userfile[]' => implode(' ', $falhas)],
            ]);

            return;
        }

        $this->responderTrechos($idOs, 'anexo', $enviados === 1 ? 'Arquivo anexado.' : $enviados . ' arquivos anexados.');
    }

    /**
     * Exclui um anexo da OS (id no POST, ou no fim da URL como na v4). O anexo
     * precisa pertencer à OS, e só arquivos dentro de assets/anexos saem do
     * disco (osArquivosDosAnexos()).
     */
    public function excluirAnexo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar(true);
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $idAnexo = (int) ($this->input->post('idItem') ?: $id);
        $anexo = $idAnexo > 0 ? $this->os_model->getAnexoDaOs($idOs, $idAnexo) : null;

        if (! $anexo) {
            $this->responderJson(404, ['result' => false, 'message' => 'Anexo não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        require_once APPPATH . 'libraries/AnexoExclusao.php';
        $resultado = (new AnexoExclusao($this->db))->excluir($anexo, $idOs);

        if ($resultado['estado'] === 'invalido') {
            $this->responderJson(500, ['result' => false, 'message' => 'O anexo aponta para um caminho inválido ou fora da área permitida. Nada foi removido.']);

            return;
        }
        if ($resultado['estado'] === 'shared_incerto') {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível verificar se o anexo é compartilhado. Nada foi removido.']);

            return;
        }
        if ($resultado['estado'] === 'delete_incerto') {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível confirmar a exclusão do anexo. O metadado pode ter sido excluído; os arquivos não foram removidos e precisam de verificação.']);

            return;
        }
        if ($resultado['estado'] === 'retencao') {
            log_message('error', 'Anexo excluído do banco, conteúdo retido: anexo=' . (int) $anexo->idAnexos . ' os=' . $idOs . ' retidos=' . implode('; ', $resultado['refs']));
            $this->responderJson(500, ['result' => false, 'message' => 'O metadado foi excluído, mas o conteúdo não pôde ser removido. O arquivo ficou retido para verificação.']);

            return;
        }

        log_info('Removeu anexo de uma OS. ID (OS): ' . $idOs);
        $this->responderTrechos($idOs, 'anexo', 'Anexo excluído.');
    }

    /**
     * Exibe o anexo (imagens e PDF na página, o resto como download) ou a
     * miniatura (/os/anexo/<id>/thumb). Exige vOs; o arquivo vem de
     * STORAGE_PATH, nunca de uma URL pública.
     */
    public function anexo($id = null, $parte = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->enviarAnexo($id, $parte === 'thumb', false);
    }

    public function downloadanexo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->enviarAnexo($id, false, true);
    }

    private function enviarAnexo($id, bool $miniatura, bool $baixar): void
    {
        $anexo = $id != null && is_numeric($id) ? $this->db->where('idAnexos', (int) $id)->get('anexos', 1)->row() : null;
        $arquivo = $anexo ? armazenamentoArquivoDoAnexo($anexo, $miniatura) : null;

        if ($arquivo === null) {
            if ($miniatura) {
                show_404();
            }
            $this->session->set_flashdata('error', 'Anexo não encontrado.');
            redirect(site_url('os'));
        }

        armazenamentoEnviar($arquivo, 'anexo-' . (int) $anexo->idAnexos . '.' . strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)), $baixar);
    }

    /** Alterar desconto geral de OS com histórico comercial exige negociação auditada. */
    private function descontoExigeNegociacao(int $idOs): bool
    {
        if ($this->db->table_exists('trifase_orcamento_versoes')
            && $this->db->where('os_id', $idOs)->count_all_results('trifase_orcamento_versoes') > 0) {
            $this->responderJson(403, ['result' => false, 'message' => 'Use a negociação do orçamento para alterar o desconto geral desta OS.']);
            return true;
        }
        return false;
    }

    /**
     * Com desconto geral negociado, itens e valores comerciais ficam travados
     * até o desconto ser retirado pelo fluxo auditado de negociação. Sem
     * desconto geral, o desconto por item e a edição de itens continuam
     * disponíveis como antes.
     */
    private function itemComercialBloqueado(object $os): bool
    {
        if (! $this->db->table_exists('trifase_orcamento_versoes')
            || $this->db->where('os_id', (int) $os->idOs)->count_all_results('trifase_orcamento_versoes') === 0
            || ! $this->descontoGeralAtivo($os)) {
            return false;
        }
        $this->responderJson(403, ['result' => false, 'message' => 'Esta OS tem desconto negociado. Retire o desconto pela negociação do orçamento antes de alterar itens ou valores.']);
        return true;
    }

    /** Desconto geral ativo pelo total efetivo canônico (inclui legado sem tipo). */
    private function descontoGeralAtivo(object $os): bool
    {
        $totais = $this->os_model->totais($os);
        return round((float) $totais['bruto'], 2) > 0 && round((float) $totais['total'], 2) < round((float) $totais['bruto'], 2);
    }

    /**
     * Desconto da OS em R$ ou %, calculado no servidor sobre o total dos
     * itens (osCalcularDesconto()). 0 remove o desconto.
     */
    public function adicionarDesconto()
    {
        if (! $this->verValoresDaOs()) {
            $this->responderJson(403, ['result' => false, 'message' => 'Sem permissão para alterar valores financeiros.']);
            return;
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        if ($this->descontoExigeNegociacao($idOs)) {
            return;
        }
        $totais = $this->os_model->totais($os);
        [$dados, $erros] = osCalcularDesconto($totais['bruto'], $this->input->post('tipoDesconto'), $this->input->post('desconto'));

        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => reset($erros), 'erros' => $erros]);

            return;
        }

        if (! $this->os_model->edit('os', $dados, 'idOs', $idOs)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível gravar o desconto. Tente de novo.']);

            return;
        }

        log_info(($dados['valor_desconto'] > 0 ? 'Adicionou um desconto' : 'Removeu o desconto') . ' na OS. ID: ' . $idOs);
        $this->responderTrechos($idOs, 'desconto', $dados['valor_desconto'] > 0 ? 'Desconto aplicado. Total da OS: ' . dinheiro($dados['valor_desconto']) . '.' : 'Desconto removido.');
    }

    /**
     * Fatura a OS: grava a receita em lancamentos (com o vínculo em
     * os.lancamento, que a v4 nunca preenchia), marca a OS como faturada e
     * registra a mudança de status. Valor e desconto vêm dos totais
     * calculados no servidor.
     */
    public function faturar()
    {
        if (! $this->verValoresDaOs()) {
            $this->responderJson(403, ['result' => false, 'message' => 'Sem permissão para alterar valores financeiros.']);
            return;
        }

        if (trifaseFinanceiroHabilitado()) {
            $this->responderJson(422, ['result' => false, 'message' => 'Use Financeiro da OS para registrar a cobrança sem mudar o andamento.']);
            return;
        }
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        if ((int) $os->faturado === 1 || $os->status === 'Cancelado') {
            $this->responderJson(422, ['result' => false, 'message' => 'Esta OS já foi faturada ou está cancelada.', 'erros' => ['_geral' => 'Esta OS já foi faturada ou está cancelada.']]);

            return;
        }

        $totais = $this->os_model->totais($os);
        [$lancamento, $erros] = osFaturaDoFormulario($this->input->post(), $os, $totais, $this->usuarioLogado());

        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => $erros['_geral'] ?? 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $this->db->trans_start();

        $idLancamento = $this->os_model->add('lancamentos', $lancamento, true);
        if (! is_numeric($idLancamento)) {
            $this->db->trans_rollback();

            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível criar o lançamento. Tente de novo.']);

            return;
        }

        $this->os_model->edit('os', [
            'faturado' => 1,
            'valorTotal' => $totais['bruto'],
            'desconto' => $totais['desconto'],
            'valor_desconto' => $totais['total'],
            'status' => 'Faturado',
            'lancamento' => (int) $idLancamento,
        ], 'idOs', $idOs);
        $this->os_model->registrarStatus($idOs, (string) $os->status, 'Faturado', $this->usuarioLogado());

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível faturar a OS. Tente de novo.']);

            return;
        }

        log_info('Faturou uma OS. ID: ' . $idOs);
        $this->session->set_flashdata('success', 'OS #' . $idOs . ' faturada. Lançamento de ' . dinheiro($totais['total']) . ' criado no financeiro.');

        $this->responderJson(200, [
            'result' => true,
            'message' => 'OS faturada.',
            'redirecionar' => site_url('os/visualizar/' . $idOs),
        ]);
    }

    private function enviarOsPorEmail($idOs, $remetentes, $assunto)
    {
        $dados = [];

        $this->load->model('mapos_model');
        $os = $this->os_model->getById($idOs);
        $dados['result'] = $os === null ? $os : osSemCamposInternos($os);  // o e-mail vai ao cliente: sem anotações internas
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
                log_info('Email não adicionado a Lista de envio de e-mails. Verifique se o remetente esta cadastrado. OS ID: ' . $idOs);
            }
        }

        return true;
    }

    /**
     * Anotação interna da OS. O autor vai no próprio texto, entre colchetes,
     * como na v4 (a tabela anotacoes_os não tem coluna de usuário).
     */
    public function adicionarAnotacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar(true);
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $texto = trim((string) (is_scalar($this->input->post('anotacao')) ? $this->input->post('anotacao') : ''));
        $prefixo = '[' . $this->session->userdata('nome_admin') . '] ';
        // anotacoes_os.anotacao é VARCHAR(255), com o nome do autor.
        $limite = 255 - mb_strlen($prefixo);

        if ($texto === '') {
            $this->responderJson(422, ['result' => false, 'message' => 'Escreva a anotação.', 'erros' => ['anotacao' => 'Escreva a anotação.']]);

            return;
        }
        if (mb_strlen($texto) > $limite) {
            $this->responderJson(422, ['result' => false, 'message' => 'A anotação tem até ' . $limite . ' caracteres.', 'erros' => ['anotacao' => 'A anotação tem até ' . $limite . ' caracteres.']]);

            return;
        }

        if (! $this->os_model->add('anotacoes_os', ['anotacao' => $prefixo . $texto, 'data_hora' => date('Y-m-d H:i:s'), 'os_id' => $idOs])) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível gravar a anotação. Tente de novo.']);

            return;
        }

        log_info('Adicionou anotação a uma OS. ID (OS): ' . $idOs);
        $this->responderTrechos($idOs, 'anotacao', 'Anotação adicionada.');
    }

    public function excluirAnotacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar(true);
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $idAnotacao = (int) $this->input->post('idItem');
        if ($idAnotacao <= 0 || ! $this->os_model->getAnotacaoDaOs($idOs, $idAnotacao)) {
            $this->responderJson(404, ['result' => false, 'message' => 'Anotação não encontrada nesta OS. Recarregue a página.']);

            return;
        }

        if (! $this->os_model->delete('anotacoes_os', 'idAnotacoes', $idAnotacao)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível excluir a anotação. Tente de novo.']);

            return;
        }

        log_info('Removeu anotação de uma OS. ID (OS): ' . $idOs);
        $this->responderTrechos($idOs, 'anotacao', 'Anotação excluída.');
    }
}
