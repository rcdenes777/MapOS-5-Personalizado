<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'helpers/trifase_cadastro_helper.php';
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';

class Trifase_cadastros extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (! trifaseCadastrosHabilitados() || ! $this->db->table_exists('trifase_cadastros_eventos')) {
            show_404('', false);
        }
        $this->load->model('Trifase_cadastro_model', 'cadastros');
        $this->load->model('Trifase_catalogo_model', 'catalogo_tecnico');
        $this->output->set_header('Cache-Control: private, no-store');
    }

    public function cliente($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vCliente')) {
            show_error('Sem permissão para consultar este cadastro.', 403);
        }
        return $this->formulario('cliente', $id);
    }

    public function modelo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Sem permissão para consultar este cadastro.', 403);
        }
        return $this->formulario('modelo', $id);
    }

    public function unidade($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Sem permissão para consultar este cadastro.', 403);
        }
        return $this->formulario('unidade', $id);
    }

    /** OS de origem (contexto de navegação): só um número de OS existente; nunca uma URL vinda do navegador. */
    private function osDeOrigem(): ?int
    {
        $bruto = $this->input->post('os') ?? $this->input->get('os');
        $id = filter_var($bruto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id !== false && $this->db->where('idOs', $id)->count_all_results('os') > 0 ? (int) $id : null;
    }

    /** Depois de salvar: volta à OS de origem se a pessoa pediu "Salvar e voltar"; senão fica na ficha, mantendo o contexto. */
    private function destinoCadastro(int $modeloId): string
    {
        $os = $this->osDeOrigem();
        if ($os !== null && ($this->input->post('voltar_os') ?? $this->input->get('voltar_os')) === '1') {
            return 'os/visualizar/' . $os;
        }

        return 'trifase_cadastros/modelo/' . $modeloId . ($os !== null ? '?os=' . $os : '');
    }

    /** Lista pesquisável: marca, modelo, revisão e qualquer código, com filtros por categoria, tipo e atributos do tipo. */
    public function catalogo()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Sem permissão para consultar equipamentos.', 403);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD'], true)) {
            show_error('Método não permitido.', 405);
        }
        $catalogo = $this->catalogoModelo();
        $termo = $this->input->get('pesquisa');
        $termo = is_string($termo) ? mb_substr(trim($termo), 0, 200) : '';
        $inicio = max(0, (int) $this->input->get('inicio'));
        $filtros = [];
        foreach (['marca', 'categoria', 'tipo'] as $campo) {
            $valor = $this->input->get($campo);
            if (is_string($valor) && $valor !== '' && mb_strlen($valor) <= 100) {
                $filtros[$campo] = $valor;
            }
        }
        $links = [];
        foreach (['attr', 'min', 'max'] as $grupo) {
            $valores = $this->input->get($grupo);
            foreach (is_array($valores) ? $valores : [] as $id => $valor) {
                if (ctype_digit((string) $id) && is_string($valor) && $valor !== '' && mb_strlen($valor) <= 60) {
                    $filtros[$grupo][(int) $id] = $valor;
                    $links[$grupo . '[' . (int) $id . ']'] = $valor;
                }
            }
        }
        $busca = $catalogo->buscar($termo, $filtros, 25, $inicio);
        $tipoFiltrado = filter_var($filtros['tipo'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $this->data['modelosCatalogo'] = $busca['linhas'];
        $this->data['pesquisaCatalogo'] = $termo;
        $this->data['filtrosCatalogo'] = $filtros;
        $this->data['marcasCatalogo'] = $catalogo->marcas();
        $this->data['categoriasCatalogo'] = $catalogo->atributos()->categorias();
        $this->data['tiposCatalogo'] = array_column($catalogo->atributos()->tipos(), 'rotulo', 'id');
        $this->data['definicoesFiltro'] = $tipoFiltrado === false ? [] : array_values(array_filter($catalogo->atributos()->definicoes($tipoFiltrado), static fn ($d) => (int) $d->filtravel === 1));
        $this->data['totalCatalogo'] = $busca['total'];
        $this->data['podeCriarCatalogo'] = $this->permite('eOs');
        $this->data['podeListasCatalogo'] = $this->permite('cSistema');
        $this->data['paginacaoCatalogo'] = $this->paginacao(site_url('trifase_cadastros/catalogo'), $busca['total'], $inicio, 'inicio', ['pesquisa' => $termo] + ($this->osDeOrigem() !== null ? ['os' => $this->osDeOrigem()] : []) + array_filter(array_intersect_key($filtros, array_flip(['marca', 'categoria', 'tipo']))) + $links);
        $this->data['osOrigem'] = $this->osDeOrigem();
        $this->data['view'] = 'trifase/catalogo';

        return $this->layout();
    }

    /**
     * Novo equipamento ou placa. Só o tipo de equipamento e a marca são obrigatórios (mais o que o administrador marcar como obrigatório
     * para o tipo). Pode ser cadastrado sem nenhum código. O duplicado acidental é barrado e, só então, a tela pede a variante.
     */
    public function novo()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            show_error('Sem permissão para cadastrar equipamentos e placas.', 403);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD', 'POST'], true)) {
            show_error('Método não permitido.', 405);
        }
        $campos = ['tipo_id', 'marca', 'linha', 'codigo_pn', 'codigo_pcb', 'codigo_modelo_placa', 'revisao', 'observacoes', 'variante', 'justificativa_variante'];
        $valores = array_fill_keys($campos, '');
        $valores['extras'] = [];
        $valores['atributos'] = [];
        $erro = null;
        $parecidos = [];
        $mostrarVariante = false;
        if ($this->input->method(true) === 'POST') {
            foreach ($campos as $campo) {
                $v = $this->input->post($campo);
                $valores[$campo] = is_string($v) ? $v : '';
            }
            $valores['atributos'] = is_array($this->input->post('attr')) ? $this->input->post('attr') : [];
            $tiposExtra = $this->input->post('codigo_extra_tipo');
            $valoresExtra = $this->input->post('codigo_extra_valor');
            foreach (is_array($valoresExtra) ? array_values($valoresExtra) : [] as $n => $valorExtra) {
                $tipoExtra = is_array($tiposExtra) ? (array_values($tiposExtra)[$n] ?? '') : '';
                if (is_string($valorExtra) && is_string($tipoExtra)) {
                    $valores['extras'][] = ['tipo' => $tipoExtra, 'valor' => $valorExtra];
                }
            }
            $codigos = [['tipo' => 'pn', 'valor' => $valores['codigo_pn']], ['tipo' => 'pcb', 'valor' => $valores['codigo_pcb']], ['tipo' => 'modelo_placa', 'valor' => $valores['codigo_modelo_placa']]];
            $catalogo = $this->catalogoModelo();
            $this->db->trans_begin();
            try {
                $extra = ['tipo_id' => $valores['tipo_id'], 'linha' => $valores['linha'], 'revisao' => $valores['revisao'], 'observacoes' => $valores['observacoes'], 'variante' => $valores['variante'],
                    'motivo' => $valores['justificativa_variante'], 'atributos' => $valores['atributos'], 'codigos' => array_merge($codigos, $valores['extras']), 'exigir_tipo' => true, 'exigir_obrigatorios' => true, 'reaproveitar' => false];
                $r = $catalogo->criar(null, $valores['marca'], '', (int) $this->session->userdata('id_admin'), $extra);
                if (! $this->db->trans_status() || ! $this->db->trans_commit()) {
                    throw new RuntimeException('Não foi possível confirmar.');
                }
                $this->session->set_flashdata('success', $r['novo'] ? 'Equipamento ou placa cadastrado.' : 'Este equipamento ou placa já existia; ele foi aberto, sem criar outro.');

                return redirect('trifase_cadastros/modelo/' . $r['id']);
            } catch (Trifase_catalogo_duplicidade $e) {
                $this->db->trans_rollback();
                $erro = $e->getMessage();
                $parecidos = $e->parecidos;
                $mostrarVariante = true;
                $this->output->set_status_header(422);
            } catch (DomainException $e) {
                $this->db->trans_rollback();
                $erro = $e->getMessage();
                $mostrarVariante = $valores['variante'] !== '';
                $this->output->set_status_header(422);
            } catch (RuntimeException $e) {
                $this->db->trans_rollback();
                $erro = 'Não foi possível confirmar o cadastro. Recarregue e confira antes de tentar novamente.';
                $this->output->set_status_header(500);
            }
        }
        $this->data['valoresNovo'] = $valores;
        $this->data['erroNovo'] = $erro;
        $this->data['parecidosNovo'] = $parecidos;
        $this->data['mostrarVariante'] = $mostrarVariante;
        $this->data['view'] = 'trifase/catalogo-novo';

        return $this->layout();
    }

    /** Inclusão e remoção de códigos, com motivo, versão e histórico. */
    public function codigo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            show_error('Sem permissão para alterar códigos.', 403);
        }
        if ($this->input->method(true) !== 'POST') {
            show_error('Use o formulário do código.', 405);
        }
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || ! $this->db->where('id', $id)->count_all_results('trifase_equipamento_modelos')) {
            show_404('', false);
        }
        try {
            $acao = $this->input->post('acao');
            $versao = filter_var($this->input->post('versao'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $motivo = $this->input->post('motivo');
            $operacao = $this->input->post('operacao');
            if (! is_string($acao) || $versao === false || ! is_string($motivo) || ! is_string($operacao) || $this->input->post('confirmar') !== '1') {
                throw new DomainException('Confira o motivo, a confirmação e a versão. Recarregue a página.');
            }
            $dados = [];
            foreach ($acao === 'adicionar' ? ['tipo', 'valor', 'estado', 'fonte'] : ['codigo_id'] as $campo) {
                $v = $this->input->post($campo);
                $dados[$campo] = is_string($v) ? $v : '';
            }
            $this->catalogoModelo()->alterarCodigo($id, $acao, $dados, $versao, $motivo, (int) $this->session->userdata('id_admin'), $operacao);
            $this->session->set_flashdata('success', 'Código registrado no histórico. As OS anteriores não foram alteradas.');
        } catch (DomainException $e) {
            $this->session->set_flashdata('error', $e->getMessage());
        } catch (RuntimeException $e) {
            $this->session->set_flashdata('error', 'Não foi possível confirmar a alteração. Recarregue antes de tentar novamente.');
        }

        return redirect($this->destinoCadastro((int) $id));
    }

    /** Tipo e atributos técnicos da referência, com versão, motivo, confirmação de troca e histórico. */
    public function tecnico($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            show_error('Sem permissão para alterar dados técnicos.', 403);
        }
        if ($this->input->method(true) !== 'POST') {
            show_error('Use o formulário da ficha.', 405);
        }
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || ! $this->db->where('id', $id)->count_all_results('trifase_equipamento_modelos')) {
            show_404('', false);
        }
        $post = fn (string $campo): string => is_string($this->input->post($campo)) ? $this->input->post($campo) : '';
        $atributos = is_array($this->input->post('attr')) ? $this->input->post('attr') : [];
        try {
            $versao = filter_var($this->input->post('versao'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($versao === false || $post('confirmar') !== '1') {
                throw new DomainException('Confira o motivo, a confirmação e a versão. Recarregue a página.');
            }
            $this->catalogoModelo()->alterarTecnico(
                $id,
                ['tipo_id' => $post('tipo_id'), 'atributos' => $atributos, 'confirmar_troca' => $post('confirmar_troca')] + ($this->input->post('observacoes') === null ? [] : ['observacoes' => $post('observacoes')]),
                $versao,
                $post('motivo'),
                (int) $this->session->userdata('id_admin'),
                $post('operacao')
            );
            $this->session->set_flashdata('success', 'Dados técnicos registrados no histórico. As OS anteriores não foram alteradas.');
        } catch (DomainException $e) {
            $this->session->set_flashdata('error', $e->getMessage());
            $this->session->set_flashdata('tecnico_rascunho', ['tipo_id' => $post('tipo_id'), 'attr' => $atributos, 'motivo' => $post('motivo')] + ($this->input->post('observacoes') === null ? [] : ['observacoes' => $post('observacoes')]));
        } catch (RuntimeException $e) {
            $this->session->set_flashdata('error', 'Não foi possível confirmar a alteração. Recarregue antes de tentar novamente.');
        }

        return redirect($this->destinoCadastro((int) $id));
    }

    /** @return list<string>|null chaves (a-z, 0-9, _) separadas por vírgula; null quando o parâmetro não veio */
    private function chavesDaQuery(string $nome): ?array
    {
        $bruto = $this->input->get($nome);
        if (! is_string($bruto) || $bruto === '') {
            return null;
        }

        return array_values(array_filter(explode(',', $bruto), static fn ($c) => preg_match('/\A[a-z0-9_]{1,40}\z/', $c) === 1));
    }

    /** Campos dos atributos de um tipo (HTML já escapado), para o formulário trocar de tipo sem recarregar a página. */
    public function campos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Sem permissão para consultar equipamentos.', 403);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD'], true)) {
            show_error('Método não permitido.', 405);
        }
        $atributos = $this->catalogoModelo()->atributos();
        $tipo = filter_var($this->input->get('tipo_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $tipo = $tipo !== false && $atributos->tipo($tipo) ? $tipo : null;
        $prefixo = $this->input->get('prefixo');
        $base = $this->input->get('id_base');
        $modelo = filter_var($this->input->get('modelo_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $html = $this->load->view('trifase/catalogo-atributos', [
            'tipoAtributos' => $tipo,
            'valoresAtributos' => $tipo !== null && $modelo !== false ? $atributos->valoresParaFormulario($modelo, $tipo) : [],
            'prefixoAtributos' => in_array($prefixo, ['attr', 'equipamento_attr'], true) ? $prefixo : 'attr',
            'idAtributos' => is_string($base) && preg_match('/\A[a-z0-9_-]{1,40}\z/', $base) ? $base : 'attr',
            'leituraAtributos' => $this->input->get('leitura') === '1',
            'exigirAtributos' => $this->input->get('exigir') === '1',
            'grupoAtributos' => in_array($this->input->get('grupo'), ['tecnica', 'complementar'], true) ? $this->input->get('grupo') : null,
            'somenteChavesAtributos' => $this->chavesDaQuery('somente'),
            'excetoChavesAtributos' => array_merge($this->chavesDaQuery('exceto') ?? [], $this->input->get('os') === '1' ? trifaseCatalogoChavesRedundantesNaOs($tipo === null ? null : ($atributos->tipo($tipo)->chave ?? null)) : []),
        ], true);

        return $this->output->set_status_header(200)->set_content_type('application/json', 'utf-8')->set_output(json_encode(['html' => $html], JSON_THROW_ON_ERROR));
    }

    // ---- Identificação do equipamento na OS: categorias, tipos, informações e edição do cadastro geral -------------------------------

    private function responderJson(int $status, array $dados)
    {
        return $this->output->set_status_header($status)->set_content_type('application/json', 'utf-8')->set_output(json_encode($dados, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    private function soLeitura(): void
    {
        if (! in_array($this->input->method(true), ['GET', 'HEAD'], true)) {
            show_error('Método não permitido.', 405);
        }
    }

    private function termoDeBusca(): string
    {
        $termo = $this->input->get('term') ?? $this->input->get('termo');

        return is_string($termo) ? mb_substr(trim($termo), 0, 100) : '';
    }

    /** Categorias para o campo pesquisável da OS (formato do autocomplete). */
    public function categorias()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Sem permissão para consultar equipamentos.', 403);
        }
        $this->soLeitura();
        $itens = array_map(
            static fn ($c) => ['id' => (int) $c->id, 'valor' => $c->rotulo, 'detalhe' => '', 'chave' => $c->chave],
            $this->catalogoModelo()->atributos()->categoriasParaBusca($this->termoDeBusca())
        );

        return $this->responderJson(200, $itens);
    }

    /** Tipos de equipamento da categoria escolhida. */
    public function tiposDaCategoria()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Sem permissão para consultar equipamentos.', 403);
        }
        $this->soLeitura();
        $categoria = filter_var($this->input->get('categoria_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $itens = $categoria === false ? [] : array_map(
            static fn ($t) => ['id' => (int) $t->id, 'valor' => $t->rotulo, 'detalhe' => '', 'recebido' => $t->recebido],
            $this->catalogoModelo()->atributos()->tiposParaBusca($categoria, $this->termoDeBusca())
        );

        return $this->responderJson(200, $itens);
    }

    /** Cadastro rápido de categoria durante a abertura da OS: só o nome; atributos ficam para a tela "Tipos e atributos". */
    public function categoriaRapida()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            show_error('Sem permissão para configurar tipos e atributos.', 403);
        }
        return $this->cadastroRapido(function (Trifase_catalogo_atributo_model $atributos, int $usuario): array {
            $texto = $this->input->post('rotulo');
            $id = $atributos->adicionarCategoria(is_string($texto) ? $texto : '', $usuario);
            $linha = $this->db->where('id', $id)->get('trifase_catalogo_vocabulario', 1)->row();

            return ['id' => $id, 'valor' => $linha->rotulo, 'detalhe' => '', 'chave' => $linha->chave];
        });
    }

    /** Cadastro rápido de tipo de equipamento, já ligado à categoria escolhida. */
    public function tipoRapido()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            show_error('Sem permissão para configurar tipos e atributos.', 403);
        }
        return $this->cadastroRapido(function (Trifase_catalogo_atributo_model $atributos, int $usuario): array {
            $texto = $this->input->post('rotulo');
            $categoriaId = filter_var($this->input->post('categoria_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $categoria = $categoriaId === false ? null : $this->db->where(['id' => $categoriaId, 'grupo' => 'categoria', 'ativo' => 1])->get('trifase_catalogo_vocabulario', 1)->row();
            if (! $categoria) {
                throw new DomainException('Escolha a categoria antes de adicionar o tipo.');
            }
            $recebido = $this->input->post('usa_imei') === '1' ? 'celular' : 'outro';
            $id = $atributos->adicionarTipo(is_string($texto) ? $texto : '', (string) $categoria->chave, $usuario, $recebido);
            $linha = $this->db->where('id', $id)->get('trifase_catalogo_vocabulario', 1)->row();

            return ['id' => $id, 'valor' => $linha->rotulo, 'detalhe' => '', 'recebido' => $linha->recebido];
        });
    }

    private function cadastroRapido(callable $criar)
    {
        if ($this->input->method(true) !== 'POST') {
            show_error('Use o formulário.', 405);
        }
        $this->db->trans_begin();
        try {
            $item = $criar($this->catalogoModelo()->atributos(), (int) $this->session->userdata('id_admin'));
            if (! $this->db->trans_status() || ! $this->db->trans_commit()) {
                throw new RuntimeException('Não foi possível confirmar.');
            }

            return $this->responderJson(200, ['result' => true, 'item' => $item]);
        } catch (DomainException $e) {
            $this->db->trans_rollback();

            return $this->responderJson(422, ['result' => false, 'message' => $e->getMessage()]);
        } catch (Throwable) {
            $this->db->trans_rollback();

            return $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível cadastrar agora. Tente novamente.']);
        }
    }

    /** Dados de uma referência existente para o bloco da OS: resumo, painel de consulta e indicadores (somente leitura). */
    public function informacoes($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            show_error('Sem permissão para consultar equipamentos.', 403);
        }

        return $this->responderInformacoes($id, 'leitura');
    }

    /** O mesmo bloco, com os campos do cadastro geral para corrigir ou complementar (janela "Editar cadastro"). */
    public function informacoesParaEdicao($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            show_error('Sem permissão para editar o cadastro do equipamento.', 403);
        }

        return $this->responderInformacoes($id, 'edicao');
    }

    private function responderInformacoes(mixed $id, string $modo)
    {
        $this->soLeitura();
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ref = $id === false ? null : $this->db->where('id', $id)->get('trifase_equipamento_modelos', 1)->row();
        if (! $ref) {
            return $this->responderJson(404, ['result' => false, 'message' => 'Equipamento ou placa não encontrado.']);
        }

        return $this->responderJson(200, $this->dadosDoBloco($ref, $modo, $this->catalogoModelo()));
    }

    /** @return array<string, mixed> */
    private function dadosDoBloco(object $ref, string $modo, Trifase_catalogo_model $catalogo, array $entrada = []): array
    {
        $codigos = $catalogo->codigos((int) $ref->id);
        $tipo = $ref->tipo_id === null ? null : $catalogo->atributos()->tipo((int) $ref->tipo_id);
        $categoria = $tipo === null ? null : ($this->db->where(['grupo' => 'categoria', 'chave' => $tipo->categoria_chave])->get('trifase_catalogo_vocabulario', 1)->row() ?: null);
        $html = $this->load->view('trifase/equipamento-tecnico', ['modoTecnico' => $modo, 'prefixoTecnico' => $modo === 'edicao' ? 'edit_' : 'equipamento_', 'idTecnico' => $modo === 'edicao' ? 'edit-cadastro' : 'tecnico-ref',
            'tipoTecnico' => $tipo === null ? null : (int) $tipo->id, 'refTecnica' => $ref, 'codigosTecnico' => $codigos, 'valoresTecnico' => $entrada], true);

        return ['result' => true, 'id' => (int) $ref->id, 'html' => $html, 'resumo' => trifaseCatalogoResumo($ref, $tipo, $categoria, $codigos), 'versao' => $catalogo->versao((int) $ref->id),
            'tipo_id' => $tipo === null ? '' : (string) $tipo->id, 'categoria_id' => $categoria === null ? '' : (string) $categoria->id, 'tipo_rotulo' => $tipo->rotulo ?? '', 'categoria_rotulo' => $categoria->rotulo ?? '',
            'recebido' => $tipo->recebido ?? (string) $ref->tipo, 'marca' => (string) $ref->marca, 'rotulo' => trifaseCatalogoRotulo($ref)];
    }

    /** Corrige ou complementa o cadastro geral a partir da OS, com histórico, e devolve o bloco atualizado. */
    public function editarPelaOs($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            show_error('Sem permissão para editar o cadastro do equipamento.', 403);
        }
        if ($this->input->method(true) !== 'POST') {
            show_error('Use o formulário.', 405);
        }
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ref = $id === false ? null : $this->db->where('id', $id)->get('trifase_equipamento_modelos', 1)->row();
        if (! $ref) {
            return $this->responderJson(404, ['result' => false, 'message' => 'Equipamento ou placa não encontrado.']);
        }
        $post = fn (string $campo): string => is_string($this->input->post($campo)) ? $this->input->post($campo) : '';
        $entrada = ['marca' => $post('edit_marca'), 'linha' => $post('edit_linha'), 'revisao' => $post('edit_revisao'), 'codigo_pn' => $post('edit_codigo_pn'), 'codigo_pcb' => $post('edit_codigo_pcb'),
            'codigo_modelo_placa' => $post('edit_codigo_modelo_placa'), 'observacoes_tecnicas' => $post('edit_observacoes_tecnicas'), 'atributos' => is_array($this->input->post('edit_attr')) ? $this->input->post('edit_attr') : []];
        if ($this->input->post('edit_principal') !== null) {
            $entrada['principal'] = $post('edit_principal');
        }
        $catalogo = $this->catalogoModelo();
        try {
            $versao = filter_var($this->input->post('versao'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($versao === false || $post('confirmar') !== '1') {
                throw new DomainException('Confirme que a alteração vale para o cadastro geral e informe o motivo.');
            }
            $this->cadastros->editarReferenciaPelaOs((int) $id, [
                'marca' => $entrada['marca'], 'linha' => $entrada['linha'], 'revisao' => $entrada['revisao'], 'codigo_pn' => $entrada['codigo_pn'], 'codigo_pcb' => $entrada['codigo_pcb'],
                'codigo_modelo_placa' => $entrada['codigo_modelo_placa'], 'atributos' => $entrada['atributos'], 'observacoes' => $entrada['observacoes_tecnicas'],
            ] + (isset($entrada['principal']) ? ['principal' => $entrada['principal']] : []), $versao, $post('motivo'), (int) $this->session->userdata('id_admin'), $post('operacao'));
            log_info('Corrigiu o cadastro do equipamento #' . (int) $id . ' pela OS');
            $atual = $this->db->where('id', (int) $id)->get('trifase_equipamento_modelos', 1)->row();

            return $this->responderJson(200, $this->dadosDoBloco($atual, 'leitura', $catalogo) + ['message' => 'Cadastro geral atualizado. O histórico foi registrado e as OS anteriores não mudaram.']);
        } catch (Trifase_catalogo_duplicidade $e) {
            return $this->responderJson(422, ['result' => false, 'message' => $e->getMessage(), 'parecidos' => array_map(static fn ($m) => trifaseCatalogoRotulo($m), $e->parecidos)]);
        } catch (DomainException $e) {
            return $this->responderJson(422, ['result' => false, 'message' => $e->getMessage()]);
        } catch (RuntimeException) {
            return $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível confirmar a alteração. Recarregue e confira antes de tentar novamente.']);
        }
    }

    /** "Tipos e atributos": cadastro de categorias, tipos, atributos e opções sem alterar o código-fonte. */
    public function tipos()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            show_error('Sem permissão para configurar tipos e atributos.', 403);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD', 'POST'], true)) {
            show_error('Método não permitido.', 405);
        }
        $atributos = $this->catalogoModelo()->atributos();
        $tipoEscolhido = filter_var($this->input->get('tipo'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $erro = null;
        if ($this->input->method(true) === 'POST') {
            try {
                $usuario = (int) $this->session->userdata('id_admin');
                $texto = fn (string $campo): string => is_string($this->input->post($campo)) ? $this->input->post($campo) : '';
                $numero = fn (string $campo): int => (int) filter_var($this->input->post($campo), FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
                // A unidade só vai quando o campo foi enviado: atributo em uso não a exibe, e omitir não é o mesmo que apagar.
                $dadosAtributo = fn (): array => ['rotulo' => $texto('rotulo'), 'obrigatorio' => $this->input->post('obrigatorio'), 'filtravel' => $this->input->post('filtravel'), 'ordem' => $texto('ordem'),
                    'grupo' => $texto('grupo') === '' ? 'tecnica' : $texto('grupo')]
                    + ($this->input->post('unidade') === null ? [] : ['unidade' => $texto('unidade')])
                    // A caixa só existe na tela quando o atributo ainda não tem valores; ausente, o campo não foi enviado e nada muda.
                    + ($this->input->post('multiplo_presente') === '1' ? ['multiplo' => $this->input->post('multiplo')] : []);
                // Configuração e histórico na mesma transação: falha no histórico desfaz a configuração.
                if (! $this->db->trans_begin()) {
                    throw new RuntimeException('Cadastro indisponível.');
                }
                switch ($texto('acao')) {
                    case 'categoria':
                        $atributos->adicionarCategoria($texto('rotulo'), $usuario);
                        break;
                    case 'tipo':
                        $tipoEscolhido = $atributos->adicionarTipo($texto('rotulo'), $texto('categoria_chave'), $usuario, $texto('recebido') === '' ? 'outro' : $texto('recebido'));
                        break;
                    case 'vocabulo_renomear':
                        $atributos->renomearVocabulo($numero('id'), $texto('rotulo'), $usuario);
                        break;
                    case 'vocabulo_alternar':
                        $atributos->alternarVocabulo($numero('id'), $texto('ativo') === '1', $usuario);
                        break;
                    case 'atributo':
                        $atributos->criarAtributo($numero('tipo_id'), $dadosAtributo() + ['tipo_dado' => $texto('tipo_dado')], $usuario);
                        break;
                    case 'atributo_editar':
                        $dados = $dadosAtributo();
                        if ($this->input->post('tipo_dado') !== null) {
                            $dados += ['tipo_dado' => $texto('tipo_dado')];
                        }
                        $atributos->editarAtributo($numero('id'), $dados, $usuario);
                        break;
                    case 'atributo_alternar':
                        $atributos->alternarAtributo($numero('id'), $texto('ativo') === '1', $usuario);
                        break;
                    case 'opcao':
                        $atributos->criarOpcao($numero('atributo_id'), $texto('rotulo'), $usuario);
                        break;
                    case 'opcao_editar':
                        $atributos->editarOpcao($numero('id'), ['rotulo' => $texto('rotulo'), 'ordem' => $texto('ordem')], $usuario);
                        break;
                    case 'opcao_alternar':
                        $atributos->editarOpcao($numero('id'), ['ativo' => $texto('ativo') === '1' ? 1 : 0], $usuario);
                        break;
                    default:
                        throw new DomainException('Ação inválida.');
                }
                if (! $this->db->trans_status() || ! $this->db->trans_commit()) {
                    throw new RuntimeException('Não foi possível confirmar a configuração.');
                }
                $this->session->set_flashdata('success', 'Configuração registrada. Referências e OS existentes não foram alteradas.');

                return redirect('trifase_cadastros/tipos' . ($tipoEscolhido ? '?tipo=' . (int) $tipoEscolhido : ''));
            } catch (DomainException $e) {
                $this->db->trans_rollback();
                $erro = $e->getMessage();
                $this->output->set_status_header(422);
            } catch (RuntimeException $e) {
                $this->db->trans_rollback();
                $erro = 'Não foi possível confirmar a alteração.';
                $this->output->set_status_header(500);
            }
        }
        $tipos = $atributos->tipos(false);
        $this->data['categoriasTipos'] = $atributos->categorias(false);
        $this->data['linhasCategorias'] = $this->db->where('grupo', 'categoria')->order_by('rotulo')->get('trifase_catalogo_vocabulario')->result();
        $this->data['tiposConfig'] = $tipos;
        $this->data['tipoEscolhido'] = $tipoEscolhido !== false && $atributos->tipo($tipoEscolhido) ? (int) $tipoEscolhido : null;
        $this->data['definicoesConfig'] = $this->data['tipoEscolhido'] === null ? [] : $atributos->definicoes($this->data['tipoEscolhido'], false);
        $this->data['usoAtributos'] = $this->data['definicoesConfig'] === [] ? [] : array_column($this->db->select('atributo_id, COUNT(*) AS n')->where_in('atributo_id', array_map(static fn ($d) => (int) $d->id, $this->data['definicoesConfig']))
            ->group_by('atributo_id')->get('trifase_catalogo_valores')->result_array(), 'n', 'atributo_id');
        $this->data['erroTipos'] = $erro;
        $this->data['view'] = 'trifase/catalogo-tipos';

        return $this->layout();
    }

    private function catalogoModelo(): Trifase_catalogo_model
    {
        $catalogo = new Trifase_catalogo_model();
        $catalogo->db = $this->db;

        return $catalogo;
    }

    private function formulario(string $tipo, mixed $id)
    {
        if (! in_array($tipo, ['cliente', 'modelo', 'unidade'], true)) {
            show_404('', false);
            return;
        }
        $leitura = $tipo === 'cliente' ? 'vCliente' : 'vOs';
        if (! $this->permite($leitura)) {
            show_error('Sem permissão para consultar este cadastro.', 403);
        }
        $podeEditar = $tipo === 'cliente'
            ? trifasePodeClassificarCliente(fn (string $p): bool => $this->permite($p))
            : $this->permite('eOs');
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        [$tabela, $pk] = match ($tipo) {
            'cliente' => ['clientes', 'idClientes'], 'modelo' => ['trifase_equipamento_modelos', 'id'], 'unidade' => ['trifase_equipamentos', 'id']
        };
        $registro = $id !== false ? $this->db->where($pk, $id)->get($tabela, 1)->row() : null;
        if (! $registro) {
            show_404('', false);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD', 'POST'], true)) {
            show_error('Método não permitido.', 405);
        }
        $atual = $this->cadastros->atual($tipo, $id);
        $campos = match ($tipo) {
            'cliente' => ['categoria', 'orientacoes'], 'modelo' => Trifase_cadastro_model::CAMPOS_MODELO, 'unidade' => ['selo', 'serie', 'imei']
        };
        $valores = $tipo === 'cliente' ? ($atual['dados'] + ['categoria' => 'nao_classificado', 'orientacoes' => '']) : array_intersect_key((array) $registro, array_flip($campos));
        $erro = null;
        $parecidos = [];
        if ($this->input->method(true) === 'POST') {
            if (! $podeEditar) {
                show_error('Sem permissão para alterar este cadastro.', 403);
            }
            $dados = [];
            try {
                if ($this->input->post('confirmar') !== '1') {
                    throw new DomainException('Confirme a alteração e a preservação do histórico.');
                }
                foreach ($campos as $campo) {
                    $dados[$campo] = $this->input->post($campo) ?? '';
                }
                $versao = filter_var($this->input->post('versao'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($versao === false) {
                    throw new DomainException('Versão inválida. Recarregue a página.');
                }
                $motivo = $this->input->post('motivo');
                $operacao = $this->input->post('operacao');
                if (! is_string($motivo) || ! is_string($operacao)) {
                    throw new DomainException('Confira motivo e identificador da operação.');
                }
                $this->cadastros->alterar($tipo, $id, $dados, $versao, $motivo, (int) $this->session->userdata('id_admin'), $operacao);
                $this->session->set_flashdata('success', 'Alteração registrada. O histórico das OS foi preservado.');
                return redirect($tipo === 'cliente' ? 'clientes/visualizar/' . $id : ($tipo === 'modelo' ? $this->destinoCadastro((int) $id) : 'trifase_cadastros/' . $tipo . '/' . $id));
            } catch (Trifase_catalogo_duplicidade $e) {
                $erro = $e->getMessage();
                $parecidos = $e->parecidos;
                $valores = $tipo === 'modelo' ? array_merge($valores, array_diff_key($dados, ['tipo' => 1])) : $valores;
                $this->output->set_status_header(422);
            } catch (DomainException $e) {
                $erro = $e->getMessage();
                $valores = $tipo === 'modelo' ? array_merge($valores, array_diff_key($dados, ['tipo' => 1])) : $valores;
                $this->output->set_status_header(422);
            } catch (RuntimeException $e) {
                $erro = 'Não foi possível confirmar a gravação. Recarregue antes de tentar novamente.';
                $this->output->set_status_header(500);
            }
        }
        $this->data['tipoCadastro'] = $tipo;
        $this->data['idCadastro'] = $id;
        $this->data['osOrigem'] = $this->osDeOrigem();
        $this->data['tituloCadastro'] = match ($tipo) {
            'cliente' => 'Relacionamento interno · ' . $registro->nomeCliente, 'modelo' => 'Equipamento ou placa · ' . trifaseCatalogoRotulo($registro), 'unidade' => 'Identificação atual · Unidade #' . $id
        };
        $this->data['valoresCadastro'] = $valores;
        $this->data['versaoCadastro'] = $atual['versao'];
        $this->data['podeEditarCadastro'] = $podeEditar;
        $this->data['erroCadastro'] = $erro;
        $this->data['historicoCadastro'] = $this->cadastros->historico($tipo, $id);
        if ($tipo === 'modelo') {
            $catalogo = $this->catalogoModelo();
            $this->data['codigosModelo'] = $catalogo->codigos($id);
            $this->data['versaoCodigos'] = $catalogo->versao($id);
            $rascunho = $this->session->flashdata('tecnico_rascunho');
            $rascunho = is_array($rascunho) ? $rascunho : [];
            $atributosModelo = $catalogo->atributos();
            $tipoAtual = $registro->tipo_id === null ? null : (int) $registro->tipo_id;
            $this->data['tipoTecnico'] = isset($rascunho['tipo_id']) ? (string) $rascunho['tipo_id'] : (string) ($tipoAtual ?? '');
            $this->data['valoresTecnico'] = is_array($rascunho['attr'] ?? null) ? $rascunho['attr'] : ($tipoAtual === null ? [] : $atributosModelo->valoresParaFormulario($id, $tipoAtual));
            $this->data['motivoTecnico'] = is_string($rascunho['motivo'] ?? null) ? $rascunho['motivo'] : '';
            $this->data['observacoesFicha'] = is_string($rascunho['observacoes'] ?? null) ? $rascunho['observacoes'] : (string) $registro->observacoes;
            $this->data['fichaModelo'] = $registro;
            $this->data['parecidosFicha'] = $parecidos;
            $this->data['mostrarVarianteFicha'] = $parecidos !== [];
            $this->data['preservadosModelo'] = array_values(array_filter($atributosModelo->valoresDoModelo($id), static fn ($v) => $tipoAtual === null || (int) $v->tipo_id !== $tipoAtual || (int) $v->ativo_atributo !== 1));
            $this->data['atributosModelo'] = $atributosModelo;
            $this->data['tipoAtualModelo'] = $tipoAtual;
            $this->data['unidadesModelo'] = $this->db->where('modelo_id', $id)->count_all_results('trifase_equipamentos');
        }
        $this->data['view'] = $tipo === 'modelo' ? 'trifase/catalogo-ficha' : 'trifase/cadastro';

        return $this->layout();
    }
}
