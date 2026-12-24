<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'libraries/Trifase_financeiro_busca.php';
require_once APPPATH . 'libraries/Trifase_os_fila.php';

class Financeiro extends MY_Controller
{
    /** Filtros da listagem, na query string (listagemFiltros()). */
    public const FILTROS = [
        'area' => ['receber', 'pagar', 'movimentacoes'],
        'pesquisa' => 'texto',
        'tipo' => ['receita', 'despesa'],
        'status' => ['pendente', 'pago', 'vencido'],
        'periodo' => ['todos', 'dia', 'semana', 'mes_anterior', 'mes', 'mes_posterior', 'ano', 'personalizado'],
        'de' => 'texto',
        'ate' => 'texto',
    ];

    private ?string $areaListagem = null;

    public function receber()
    {
        $this->areaListagem = 'receber';
        return $this->lancamentos();
    }
    public function pagar()
    {
        $this->areaListagem = 'pagar';
        return $this->lancamentos();
    }
    public function movimentacoes()
    {
        $this->areaListagem = 'movimentacoes';
        return $this->lancamentos();
    }

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(['form', 'financeiro']);
        $this->load->model('financeiro_model');
        $this->data['menuLancamentos'] = 'financeiro';
    }

    public function index()
    {
        $this->lancamentos();
    }

    /**
     * Listagem de lançamentos da v5 (#2844), no padrão das listagens (#2852):
     * filtros na URL (período, vencimento, tipo, situação e busca), cards de
     * resumo do que o filtro encontra, paginação que mantém os filtros e
     * exclusão confirmada em modal-confirm.
     */
    public function lancamentos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar lançamentos.');
            redirect(base_url());
        }

        $hoje = date('Y-m-d');
        $filtros = $this->filtrosDaListagem();
        $this->data['areaFinanceira'] = $filtros['area'] ?? null;
        $offset = (int) $this->uri->segment(3);
        $total = $this->financeiro_model->contar($filtros, $hoje);

        $this->data['podeFinanceiroOs'] = trifaseInterfacePiloto() && trifaseFinanceiroHabilitado() && $this->permite('vOs');
        $this->data['hoje'] = $hoje;
        $this->data['filtros'] = $filtros;
        $this->data['total'] = $total;
        $this->data['results'] = $this->financeiro_model->listar($filtros, (int) $this->data['configuration']['per_page'], $offset, $hoje);
        $this->data['totais'] = $this->financeiro_model->totais($filtros, $hoje);
        $this->data['visao_geral'] = $this->financeiro_model->visaoGeral();

        // Tendência vs. período anterior (mesmo número de dias, logo antes do
        // filtro) e série dos últimos 6 meses para os sparklines dos KPIs.
        $totais = $this->data['totais'];
        $de = $filtros['de'] ?? null;
        $ate = $filtros['ate'] ?? null;
        $tendencias = [];
        if ($de !== null && $ate !== null) {
            $dias = max(1, (int) round((strtotime($ate) - strtotime($de)) / 86400) + 1);
            $antAte = date('Y-m-d', strtotime($de . ' -1 day'));
            $antDe = date('Y-m-d', strtotime($antAte . ' -' . ($dias - 1) . ' days'));
            $anterior = $this->financeiro_model->totais(['de' => $antDe, 'ate' => $antAte] + array_diff_key($filtros, ['de' => true, 'ate' => true]), $hoje);
            $tendencias = [
                'receitas' => tendenciaKpi($totais['receitas'], $anterior['receitas'], true),
                'despesas' => tendenciaKpi($totais['despesas'], $anterior['despesas'], false),
                'saldo' => tendenciaKpi($totais['receitas'] - $totais['despesas'], $anterior['receitas'] - $anterior['despesas'], true),
            ];
        }
        $this->data['tendencias'] = $tendencias;
        $this->data['series'] = $this->financeiro_model->serieMensal(6, $hoje);
        $this->data['paginacao'] = $this->paginacao(site_url('financeiro/lancamentos'), $total, $offset, null, $filtros);
        $this->data['pode'] = [
            'adicionar' => $this->permite('aLancamento'),
            'editar' => $this->permite('eLancamento'),
            'excluir' => $this->permite('dLancamento'),
            'ver_cliente' => $this->permite('vCliente'),
        ];

        if ($this->data['pode']['adicionar']) {
            $this->data['topbar_acao'] = ['label' => match ($filtros['area'] ?? '') {
                'receber' => 'Nova conta a receber', 'pagar' => 'Nova conta a pagar', default => 'Novo lançamento'
            }, 'icon' => 'plus', 'href' => site_url('financeiro/adicionar') . listagemQuery($filtros)];
        }

        $this->data['view'] = 'financeiro/lancamentos';

        return $this->layout();
    }

    /** Consulta de cobranças das OS, separada da área operacional. */
    public function ordens()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Você não tem permissão para consultar o financeiro das OS.', 403);
        }
        if (! trifaseInterfacePiloto() || ! trifaseFinanceiroHabilitado()) {
            show_404('', false);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD'], true)) {
            show_error('Método não permitido.', 405);
        }
        $this->load->helper('os');
        $this->load->model('os_model');
        $this->load->model('Trifase_financeiro_model', 'financeiro_os');
        $filtros = $this->filtrosDasOrdens();
        $offset = (int) $this->uri->segment(3);
        $total = $this->os_model->contar($filtros, null, true);
        $linhas = $this->os_model->listar($filtros, (int) $this->data['configuration']['per_page'], $offset, null, true);
        $resumos = trifaseFinanceiroProjecaoDisponivel($this->db)
            ? $this->financeiro_os->resumos(array_map(static fn ($o) => (int) $o->idOs, $linhas))
            : [];
        $cancelamentosPendentes = [];
        if ($this->db->table_exists('trifase_cancelamentos')) {
            $this->load->model('Trifase_cancelamento_model', 'cancelamentos_os');
            $cancelamentosPendentes = $this->cancelamentos_os->pendentes($resumos);
            $resumos = $this->cancelamentos_os->resumosEncerrados(array_map(static fn ($o) => (int) $o->idOs, $linhas), $resumos);
        }
        $this->data = array_merge($this->data, [
            'contextoFinanceiro' => true, 'listaVerFinanceiro' => true,
            'listaFinanceiroHabilitado' => trifaseFinanceiroProjecaoDisponivel($this->db),
            'listaVerCliente' => $this->permite('vCliente'), 'listaFilas' => Trifase_os_fila::opcoes($this->db),
            'listaFinanceiro' => $resumos,
            'cancelamentosPendentes' => $cancelamentosPendentes,
            'filtros' => $filtros, 'total' => $total, 'results' => $linhas, 'status_ocultos' => false,
            'controle_editos' => false, 'pode' => ['adicionar' => false, 'editar' => false, 'excluir' => false],
            'paginacao' => $this->paginacao(site_url('financeiro/ordens'), $total, $offset, null, $filtros),
            'view' => 'os/os',
        ]);
        return $this->layout();
    }

    private function filtrosDasOrdens(): array
    {
        $entrada = $this->input->get() ?: [];
        $situacao = $entrada['situacao'] ?? $entrada['pendencia'] ?? $entrada['financeiro'] ?? '';
        $mapaAntigo = ['pendente' => 'receber', 'parcial' => 'receber', 'nao_faturada' => 'nao_apurado', 'anterior' => 'nao_apurado', 'cancelamento_pendente' => 'cancelamento'];
        if (is_string($situacao)) {
            $situacao = $mapaAntigo[$situacao] ?? $situacao;
        }
        $historico = ($entrada['historico'] ?? '') === '1' || in_array($situacao, ['nenhuma', 'quitada', 'reembolsada', 'encerrada_garantia', 'cobranca_cancelada'], true);
        $pendencia = $historico ? 'nenhuma' : (in_array($situacao, ['receber', 'devolver', 'cancelamento', 'nao_apurado'], true) ? $situacao : 'todas');
        if (! $historico && $situacao === '' && ($entrada['saldo'] ?? '') === 'pendente') {
            $pendencia = 'receber';
        }
        $filtros = listagemFiltros([
            'pesquisa' => 'texto', 'vencimento_de' => 'texto', 'vencimento_ate' => 'texto',
        ], $entrada);
        $filtros['pendencia'] = $pendencia;
        if ($historico && in_array('cobranca_cancelada', [$situacao, $entrada['financeiro'] ?? ''], true)) {
            $filtros['financeiro'] = 'cobranca_cancelada';
        }
        foreach (['vencimento_de', 'vencimento_ate'] as $data) {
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

    /**
     * Filtros válidos da listagem. O período predefinido escolhido (dia,
     * semana, mês...) vale mais que as datas da URL, que então são calculadas
     * dele; "personalizado" usa as datas de/ate (AAAA-MM-DD, de input
     * type=date), e data inválida ou ausente volta ao mês atual. Sem nada na
     * URL, a listagem mostra o mês atual (a v4 mostrava só o dia).
     *
     * @param  array<string, string>|null  $entrada  Filtros a normalizar; sem eles, a query string
     * @return array<string, string>
     */
    private function filtrosDaListagem(?array $entrada = null): array
    {
        $filtros = listagemFiltros(self::FILTROS, $entrada ?? $this->input->get());
        if ($this->areaListagem !== null) {
            $filtros['area'] = $this->areaListagem;
        }
        $filtros = financeiroFiltrosDaArea($filtros);
        if (($filtros['periodo'] ?? '') === 'todos' || (! isset($filtros['periodo']) && ! isset($filtros['de']) && ! isset($filtros['ate']) && in_array($filtros['area'] ?? '', ['receber', 'pagar'], true))) {
            return ['periodo' => 'todos'] + array_diff_key($filtros, ['periodo' => true, 'de' => true, 'ate' => true]);
        }
        $hoje = new DateTimeImmutable('today');

        $de = dataIsoParaYmd($filtros['de'] ?? null);
        $ate = dataIsoParaYmd($filtros['ate'] ?? null);
        $periodo = $filtros['periodo'] ?? ($de !== null && $ate !== null ? 'personalizado' : 'mes');

        $intervalo = $periodo === 'personalizado' ? null : financeiroPeriodo($periodo, $hoje);
        if ($intervalo === null && $de !== null && $ate !== null) {
            $intervalo = $de <= $ate ? [$de, $ate] : [$ate, $de];
            $periodo = 'personalizado';
        } elseif ($intervalo === null) {
            $intervalo = financeiroPeriodo('mes', $hoje);
            $periodo = 'mes';
        }

        // Período e datas primeiro, nessa ordem, como ficam na URL.
        return ['periodo' => $periodo, 'de' => $intervalo[0], 'ate' => $intervalo[1]]
            + array_diff_key($filtros, ['periodo' => true, 'de' => true, 'ate' => true]);
    }

    /**
     * Filtros de volta da listagem, vindos da URL do formulário. Valem só os
     * da lista de FILTROS (nada de URL digitada), e voltam como query string.
     *
     * @return array<string, string>
     */
    private function filtrosDeRetorno(): array
    {
        $filtros = listagemFiltros(self::FILTROS, $this->input->get());
        foreach (['de', 'ate'] as $data) {
            if (isset($filtros[$data]) && dataIsoParaYmd($filtros[$data]) === null) {
                unset($filtros[$data]);
            }
        }

        return $filtros;
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar lançamentos.');
            redirect(base_url());
        }

        return $this->formulario(null);
    }

    public function editar()
    {
        $lancamento = is_numeric($this->uri->segment(3)) ? $this->financeiro_model->getLancamento((int) $this->uri->segment(3)) : null;
        if (! $lancamento) {
            $this->session->set_flashdata('error', 'Lançamento não encontrado ou parâmetro inválido.');
            redirect('financeiro/lancamentos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar lançamentos.');
            redirect(base_url());
        }

        return $this->formulario($lancamento);
    }

    /**
     * Formulário de lançamento da v5 (#2844), para cadastrar e editar, no
     * padrão dos formulários (#2851): POST comum, validação no servidor com os
     * erros em cada campo e redirecionamento com toast. O id editado vem da
     * URL, nunca do POST.
     *
     * Valor líquido, parcelas e datas são calculados aqui (na v4 o navegador
     * mandava o total com desconto). Ao cadastrar, um lançamento parcelado
     * vira uma linha por parcela (mais a entrada, se houver).
     */
    private function formulario(?object $lancamento)
    {
        if ($lancamento && trifaseFinanceiroGerido($this->db, (int) $lancamento->idLancamentos)) {
            show_error('Use o Financeiro da OS para este lançamento.', 409);
        }
        $editando = $lancamento !== null;
        $erros = [];
        $retorno = $this->filtrosDeRetorno();

        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            $idCliente = is_scalar($post['clientes_id'] ?? null) && ctype_digit((string) $post['clientes_id']) ? (int) $post['clientes_id'] : 0;

            [$dados, $erros] = financeiroLancamentoDoFormulario(
                $post,
                [
                    'hoje' => date('Y-m-d'),
                    'controle_baixa' => ($this->data['configuration']['control_baixa'] ?? '0') == '1',
                    'pagamento_atual' => $editando ? substr((string) $lancamento->data_pagamento, 0, 10) : null,
                ],
                $idCliente > 0 ? $this->financeiro_model->getCliente($idCliente) : null
            );

            $parcelamento = ['parcelas' => 1, 'entrada' => 0, 'data_entrada' => null];
            if (! $editando) {
                [$parcelamento, $errosParcelas] = financeiroParcelamentoDoFormulario($post, $dados, [
                    'hoje' => date('Y-m-d'),
                    'controle_baixa' => ($this->data['configuration']['control_baixa'] ?? '0') == '1',
                ]);
                $erros += $errosParcelas;
            }

            if ($erros === []) {
                $dados['usuarios_id'] = $this->usuarioLogado();

                if ($editando) {
                    $salvou = $this->financeiro_model->atualizar((int) $lancamento->idLancamentos, $dados);
                    $mensagem = 'Lançamento #' . (int) $lancamento->idLancamentos . ' salvo.';
                } elseif ($parcelamento['parcelas'] > 1) {
                    $linhas = financeiroLinhasDoParcelamento($dados, $parcelamento, $dados['usuarios_id']);
                    $salvou = $this->financeiro_model->adicionarVarios($linhas);
                    $mensagem = ucfirst(FINANCEIRO_TIPOS[$dados['tipo']]) . ' parcelada em ' . $parcelamento['parcelas'] . 'x: ' . count($linhas) . ' lançamentos criados.';
                } else {
                    $salvou = $this->financeiro_model->adicionar($dados) !== null;
                    $mensagem = ucfirst(FINANCEIRO_TIPOS[$dados['tipo']]) . ' lançada com vencimento em ' . dataBr($dados['data_vencimento']) . '.';
                }

                if ($salvou) {
                    log_info(($editando ? 'Alterou um lançamento no financeiro. ID ' . (int) $lancamento->idLancamentos : 'Adicionou um lançamento em Financeiro'));
                    $this->session->set_flashdata('success', $mensagem);

                    return redirect($this->urlDaListagemApos($retorno, (string) $dados['data_vencimento'], (string) $dados['tipo']));
                }

                $erros['_geral'] = 'Não foi possível salvar. Tente de novo.';
            }
        }

        $tipoPadrao = ($retorno['tipo'] ?? 'receita');
        $this->data['lancamento'] = $lancamento;
        $this->data['valores'] = financeiroValoresDoFormulario(
            $this->input->method() === 'post' ? $this->input->post() : null,
            $lancamento,
            ['tipo' => $tipoPadrao, 'data_vencimento' => date('Y-m-d'), 'data_entrada' => date('Y-m-d'), 'data_pagamento' => date('Y-m-d')]
        );
        $this->data['erros'] = $erros;
        $this->data['retorno'] = $retorno;
        $this->data['controle_baixa'] = ($this->data['configuration']['control_baixa'] ?? '0') == '1';
        $this->data['view'] = 'financeiro/formulario';

        return $this->layout();
    }

    /**
     * Listagem para onde o formulário volta, com os filtros de onde veio. O
     * filtro de tipo sai quando o lançamento salvo é do outro tipo, e o
     * período passa a ser o mês do vencimento quando ele fica fora do período
     * da listagem (senão a pessoa não veria o que acabou de lançar).
     *
     * @param  array<string, string>  $retorno
     */
    private function urlDaListagemApos(array $retorno, string $vencimento, string $tipo): string
    {
        if (isset($retorno['tipo']) && $retorno['tipo'] !== $tipo) {
            unset($retorno['tipo'], $retorno['area']);
        }

        $periodo = $this->filtrosDaListagem($retorno);
        if (isset($periodo['de'], $periodo['ate']) && ($vencimento < $periodo['de'] || $vencimento > $periodo['ate'])) {
            $mes = financeiroPeriodo('mes', new DateTimeImmutable($vencimento));
            [$retorno['de'], $retorno['ate']] = $mes;
            $retorno['periodo'] = 'personalizado';
        }

        return site_url('financeiro/lancamentos') . listagemQuery($retorno);
    }

    private function usuarioLogado(): ?int
    {
        $id = (int) $this->session->userdata('id_admin');

        return $id > 0 ? $id : null;
    }

    /**
     * Exclui o lançamento (id no POST). Se ele era a fatura de uma venda ou de
     * uma OS, a venda ou a OS volta a não faturada (Financeiro_model::excluir()).
     */
    public function excluirLancamento()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dLancamento')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir lançamentos.');
            redirect(base_url());
        }

        $id = $this->input->post('id');
        // Volta para a listagem com os mesmos filtros (só os permitidos).
        $listagem = site_url('financeiro/lancamentos') . listagemQuery($this->filtrosDeRetorno());

        if (! is_scalar($id) || ! ctype_digit((string) $id) || ! $this->financeiro_model->getLancamento((int) $id)) {
            $this->session->set_flashdata('error', 'Lançamento não encontrado.');
            redirect($listagem);
        }

        if (trifaseFinanceiroGerido($this->db, (int) $id)) {
            show_error('Use o Financeiro da OS para este lançamento.', 409);
        }
        if (! $this->financeiro_model->excluir((int) $id, $this->usuarioLogado())) {
            $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar excluir o lançamento.');
            redirect($listagem);
        }

        log_info('Excluiu um lançamento. ID: ' . (int) $id);
        $this->session->set_flashdata('success', 'Lançamento #' . (int) $id . ' excluído.');
        redirect($listagem);
    }

    /**
     * Sugestões do campo Cliente / Fornecedor: clientes do cadastro (com id,
     * que vincula o lançamento ao cliente) e nomes já usados em lançamentos.
     * Sempre uma lista JSON limitada; termo vazio abre a lista inicial.
     */
    public function autoCompleteClienteFornecedor()
    {
        $termo = $this->input->get('term');
        $itens = [];

        if ($this->hasAnyPermission(['vLancamento', 'aLancamento', 'eLancamento']) && is_string($termo)) {
            $termo = trim($termo);
            $clientes = $this->financeiro_model->sugerirClientes($termo);
            $nomes = array_filter(
                $this->financeiro_model->sugerirNomesUsados($termo),
                static fn ($nome) => ! in_array(mb_strtolower($nome['valor']), array_map(static fn ($c) => mb_strtolower($c['valor']), $clientes), true)
            );
            $itens = array_slice(array_merge($clientes, array_values($nomes)), 0, 10);
        }

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($itens));
    }
}
