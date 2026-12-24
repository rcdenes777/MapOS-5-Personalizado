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

    /** Lista pesquisável: marca, modelo, revisão e qualquer código, com filtros por classificação. */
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
        $termo = is_string($termo) ? mb_substr(trim($termo), 0, 100) : '';
        $inicio = max(0, (int) $this->input->get('inicio'));
        $filtros = [];
        foreach (array_merge(['marca'], array_keys(Trifase_catalogo_model::GRUPOS)) as $campo) {
            $valor = $this->input->get($campo);
            if (is_string($valor) && $valor !== '' && mb_strlen($valor) <= 100) {
                $filtros[$campo] = $valor;
            }
        }
        $busca = $catalogo->buscar($termo, $filtros, 25, $inicio);
        $this->data['modelosCatalogo'] = $busca['linhas'];
        $this->data['pesquisaCatalogo'] = $termo;
        $this->data['filtrosCatalogo'] = $filtros;
        $this->data['marcasCatalogo'] = $catalogo->marcas();
        $this->data['opcoesCatalogo'] = trifaseCatalogoOpcoes($this->db, true);
        $this->data['totalCatalogo'] = $busca['total'];
        $this->data['podeCriarCatalogo'] = $this->permite('eOs');
        $this->data['podeListasCatalogo'] = $this->permite('cSistema');
        $this->data['paginacaoCatalogo'] = $this->paginacao(site_url('trifase_cadastros/catalogo'), $busca['total'], $inicio, 'inicio', ['pesquisa' => $termo] + $filtros);
        $this->data['view'] = 'trifase/catalogo';

        return $this->layout();
    }

    /** Cadastro individual de referência; o duplicado acidental é bloqueado e a variante exige justificativa. */
    public function novo()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            show_error('Sem permissão para cadastrar referências.', 403);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD', 'POST'], true)) {
            show_error('Método não permitido.', 405);
        }
        $campos = ['tipo', 'marca', 'modelo', 'codigo_tipo', 'revisao', 'variante', 'linha', 'categoria', 'tipo_equipamento', 'tecnologia', 'aplicacao', 'funcao_placa', 'justificativa_variante'];
        $valores = array_fill_keys($campos, '');
        $valores['tipo'] = 'placa';
        $erro = null;
        $parecidos = [];
        if ($this->input->method(true) === 'POST') {
            foreach ($campos as $campo) {
                $v = $this->input->post($campo);
                $valores[$campo] = is_string($v) ? $v : '';
            }
            $catalogo = $this->catalogoModelo();
            $this->db->trans_begin();
            try {
                $extra = array_diff_key($valores, array_flip(['tipo', 'marca', 'modelo', 'justificativa_variante'])) + ['motivo' => $valores['justificativa_variante']];
                $r = $catalogo->criar($valores['tipo'], $valores['marca'], $valores['modelo'], (int) $this->session->userdata('id_admin'), $extra);
                if (! $this->db->trans_status() || ! $this->db->trans_commit()) {
                    throw new RuntimeException('Não foi possível confirmar.');
                }
                $this->session->set_flashdata('success', $r['novo'] ? 'Referência cadastrada.' : 'Esta referência já existia; ela foi aberta, sem criar outra.');

                return redirect('trifase_cadastros/modelo/' . $r['id']);
            } catch (Trifase_catalogo_duplicidade $e) {
                $this->db->trans_rollback();
                $erro = $e->getMessage();
                $parecidos = $e->parecidos;
                $this->output->set_status_header(422);
            } catch (DomainException $e) {
                $this->db->trans_rollback();
                $erro = $e->getMessage();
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

        return redirect('trifase_cadastros/modelo/' . $id);
    }

    /** Listas de categoria, tipo, tecnologia, aplicação e função da placa: novas opções sem alterar o código. */
    public function vocabulario()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')
            || ! $this->permission->checkPermission($this->session->userdata('permissao'), 'cSistema')) {
            show_error('Sem permissão para alterar as listas do catálogo.', 403);
        }
        if (! in_array($this->input->method(true), ['GET', 'HEAD', 'POST'], true)) {
            show_error('Método não permitido.', 405);
        }
        $catalogo = $this->catalogoModelo();
        $erro = null;
        if ($this->input->method(true) === 'POST') {
            try {
                $usuario = (int) $this->session->userdata('id_admin');
                if ($this->input->post('acao') === 'alternar') {
                    $catalogo->alternarVocabulo((int) $this->input->post('id'), $this->input->post('ativo') === '1');
                } else {
                    $categoria = $this->input->post('categoria_chave');
                    $catalogo->adicionarVocabulo((string) $this->input->post('grupo'), (string) $this->input->post('rotulo'), is_string($categoria) ? $categoria : null, $usuario);
                }
                $this->session->set_flashdata('success', 'Lista atualizada. Referências e OS existentes não foram alteradas.');

                return redirect('trifase_cadastros/vocabulario');
            } catch (DomainException $e) {
                $erro = $e->getMessage();
                $this->output->set_status_header(422);
            } catch (RuntimeException $e) {
                $erro = 'Não foi possível confirmar a alteração.';
                $this->output->set_status_header(500);
            }
        }
        $this->data['itensVocabulario'] = $catalogo->vocabularioCompleto();
        $this->data['categoriasVocabulario'] = $catalogo->vocabulario('categoria', null, false);
        $this->data['erroVocabulario'] = $erro;
        $this->data['view'] = 'trifase/catalogo-vocabulario';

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
        if ($this->input->method(true) === 'POST') {
            if (! $podeEditar) {
                show_error('Sem permissão para alterar este cadastro.', 403);
            }
            try {
                if ($this->input->post('confirmar') !== '1') {
                    throw new DomainException('Confirme a alteração e a preservação do histórico.');
                }
                $dados = [];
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
                return redirect($tipo === 'cliente' ? 'clientes/visualizar/' . $id : 'trifase_cadastros/' . $tipo . '/' . $id);
            } catch (DomainException $e) {
                $erro = $e->getMessage();
                $this->output->set_status_header(422);
            } catch (RuntimeException $e) {
                $erro = 'Não foi possível confirmar a gravação. Recarregue antes de tentar novamente.';
                $this->output->set_status_header(500);
            }
        }
        $this->data['tipoCadastro'] = $tipo;
        $this->data['idCadastro'] = $id;
        $this->data['tituloCadastro'] = match ($tipo) {
            'cliente' => 'Relacionamento interno · ' . $registro->nomeCliente, 'modelo' => 'Modelo · ' . $registro->marca . ' ' . $registro->modelo, 'unidade' => 'Identificação atual · Unidade #' . $id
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
            $this->data['opcoesCatalogo'] = trifaseCatalogoOpcoes($this->db);
            $this->data['unidadesModelo'] = $this->db->where('modelo_id', $id)->count_all_results('trifase_equipamentos');
        }
        $this->data['view'] = 'trifase/cadastro';
        return $this->layout();
    }
}
