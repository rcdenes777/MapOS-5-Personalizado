<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Arquivos extends MY_Controller
{
    /** Filtros da listagem, na query string: busca no texto e período (AAAA-MM-DD). */
    public const FILTROS = ['pesquisa' => 'texto', 'de' => 'texto', 'ate' => 'texto'];

    public function __construct()
    {
        parent::__construct();

        $this->load->model('arquivos_model');
        $this->data['menuArquivos'] = 'Arquivos';
    }

    public function index()
    {
        $this->gerenciar();
    }

    /**
     * Listagem de arquivos (#2845), no padrão das listagens (#2852). As datas
     * do período que não forem AAAA-MM-DD válidas são descartadas.
     */
    public function gerenciar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vArquivo')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar arquivos.');
            redirect(base_url());
        }

        $filtros = listagemFiltros(self::FILTROS, $this->input->get());
        foreach (['de', 'ate'] as $periodo) {
            $data = isset($filtros[$periodo]) ? dataIsoParaYmd($filtros[$periodo]) : null;
            if ($data === null) {
                unset($filtros[$periodo]);
            } else {
                $filtros[$periodo] = $data;
            }
        }

        $offset = (int) $this->uri->segment(3);
        $total = $this->arquivos_model->contar($filtros);

        $this->data['filtros'] = $filtros;
        $this->data['total'] = $total;
        $this->data['results'] = $this->arquivos_model->listar($filtros, (int) $this->data['configuration']['per_page'], $offset);
        $this->data['paginacao'] = $this->paginacao(site_url('arquivos/gerenciar'), $total, $offset, null, $filtros);
        $this->data['pode'] = [
            'adicionar' => $this->permite('aArquivo'),
            'editar' => $this->permite('eArquivo'),
            'excluir' => $this->permite('dArquivo'),
        ];

        if ($this->data['pode']['adicionar']) {
            $this->data['topbar_acao'] = ['label' => 'Novo arquivo', 'icon' => 'plus', 'href' => site_url('arquivos/adicionar')];
        }

        $this->data['view'] = 'arquivos/arquivos';

        return $this->layout();
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aArquivo')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar arquivos.');
            redirect(base_url());
        }

        return $this->formulario(null);
    }

    public function editar()
    {
        $arquivo = is_numeric($this->uri->segment(3)) ? $this->arquivos_model->getById((int) $this->uri->segment(3)) : null;
        if (! $arquivo) {
            $this->session->set_flashdata('error', 'Arquivo não encontrado ou parâmetro inválido.');
            redirect('arquivos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eArquivo')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar arquivos.');
            redirect(base_url());
        }

        return $this->formulario($arquivo);
    }

    /**
     * Formulário de arquivo, para enviar e editar (#2845), no padrão dos
     * formulários (#2851). Ao enviar, o arquivo só é gravado depois de a
     * validação passar; na edição só mudam nome, descrição e data. O id
     * editado é o da URL.
     */
    private function formulario(?object $arquivo)
    {
        $erros = [];

        if ($this->input->method() === 'post') {
            $erros = $this->validarFormulario('arquivos');

            $data = trim((string) $this->input->post('data'));
            $data = $data === '' ? date('Y-m-d') : dataIsoParaYmd($data);
            if ($data === null) {
                $erros['data'] = 'Informe uma data válida.';
            }

            if ($erros === []) {
                $salvou = false;
                $dados = [
                    'documento' => trim((string) $this->input->post('nome')),
                    'descricao' => trim((string) $this->input->post('descricao')),
                    'cadastro' => $data,
                ];

                if ($arquivo === null) {
                    $envio = $this->do_upload();

                    if (is_string($envio)) {
                        $erros['userfile'] = $envio;
                    } else {
                        $dados += [
                            'file' => $envio['file_name'],
                            'path' => $envio['_storage_relativo'],
                            'url' => '',
                            'tamanho' => $envio['file_size'],
                            'tipo' => $envio['file_ext'],
                        ];
                        // Desabilita somente durante o INSERT: db_debug faria o CI
                        // encerrar a requisição antes de permitir reconciliação.
                        $debugAnterior = $this->db->db_debug;
                        $codigoErro = 0;
                        try {
                            $this->db->db_debug = false;
                            $salvou = $this->arquivos_model->add('documentos', $dados) === true;
                            if (! $salvou) {
                                $codigoErro = (int) ($this->db->error()['code'] ?? 0);
                            }
                        } catch (Throwable $e) {
                            // Exceção ou perda da conexão podem esconder commit.
                            $salvou = false;
                        } finally {
                            $this->db->db_debug = $debugAnterior;
                        }

                        if (! $salvou) {
                            // Apenas erros de restrição do servidor demonstram
                            // que o INSERT individual não foi aplicado. Outros
                            // resultados são ambíguos e preservam o arquivo.
                            $falhaConfirmada = $this->db->dbdriver === 'mysqli'
                                && in_array($codigoErro, [1048, 1062, 1406, 1452], true);
                            if (! $falhaConfirmada || ! $this->compensarEnvio($envio)) {
                                log_message('error', 'Arquivo de envio requer reconciliação. ' . $this->referenciaReconciliacao((string) $dados['path']));
                                $erros['_geral'] = $falhaConfirmada
                                    ? 'Não foi possível salvar e não foi possível remover o arquivo enviado. Contate o administrador.'
                                    : 'Não foi possível confirmar o salvamento. O arquivo foi preservado para verificação; contate o administrador.';
                            }
                        }
                    }
                } else {
                    $salvou = $this->arquivos_model->edit('documentos', $dados, 'idDocumentos', (int) $arquivo->idDocumentos) == true;
                }

                if ($erros === []) {
                    if ($salvou) {
                        log_info($arquivo === null ? 'Adicionou um arquivo' : 'Alterou um arquivo, ID: ' . (int) $arquivo->idDocumentos);
                        $this->session->set_flashdata('success', $arquivo === null ? 'Arquivo enviado com sucesso!' : 'Alterações salvas.');

                        return redirect('arquivos');
                    }

                    $erros['_geral'] = 'Não foi possível salvar. Tente de novo.';
                }
            }
        }

        $post = $this->input->method() === 'post' ? $this->input->post() : null;
        $this->data['arquivo'] = $arquivo;
        $this->data['valores'] = [
            'nome' => is_array($post) ? (string) ($post['nome'] ?? '') : (string) ($arquivo->documento ?? ''),
            'descricao' => is_array($post) ? (string) ($post['descricao'] ?? '') : (string) ($arquivo->descricao ?? ''),
            'data' => is_array($post) ? (string) ($post['data'] ?? '') : (string) ($arquivo->cadastro ?? date('Y-m-d')),
        ];
        $this->data['erros'] = $erros;
        $this->data['view'] = 'arquivos/formulario';

        return $this->layout();
    }

    /** Compensa apenas o arquivo identificado dentro da pasta criada para este envio. */
    private function compensarEnvio(array $envio): bool
    {
        $arquivo = (string) ($envio['full_path'] ?? '');
        $pasta = (string) ($envio['_pasta_exclusiva'] ?? '');
        $relativo = (string) ($envio['_storage_relativo'] ?? '');
        $raiz = realpath(armazenamentoRaiz());
        $pastaReal = realpath($pasta);
        $stat = @lstat($arquivo);
        if ($raiz === false || $pastaReal === false || is_link($pasta) || is_link($arquivo)
            || ! str_starts_with($pastaReal, $raiz . DIRECTORY_SEPARATOR . 'arquivos' . DIRECTORY_SEPARATOR)
            || ! preg_match('/^[a-f0-9]{32}$/', basename($pastaReal))
            || $arquivo !== $pastaReal . DIRECTORY_SEPARATOR . basename($arquivo)
            || armazenamentoRelativo($arquivo) !== $relativo
            || ! is_file($arquivo) || ! is_array($stat)
            || $stat['dev'] !== ($envio['_identidade_dev'] ?? null)
            || $stat['ino'] !== ($envio['_identidade_ino'] ?? null)
            || $stat['nlink'] !== 1) {
            return false;
        }

        // Um caminho eventualmente já referenciado por outro documento nunca é
        // removido. O sucesso da consulta precisa ser verificado explicitamente:
        // `get()` devolve false quando o SELECT falha com db_debug desligado, em
        // vez de um resultado vazio que seria lido como "sem referências".
        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $consulta = $this->db->select('idDocumentos')
                ->group_start()->where('path', $relativo)
                ->or_where('path', $arquivo)->or_where('file', basename($arquivo))
                ->group_end()->limit(1)->get('documentos');
        } catch (Throwable $e) {
            return false;
        } finally {
            $this->db->db_debug = $debugAnterior;
        }
        if ($consulta === false || ! is_object($consulta) || $consulta->num_rows() !== 0) {
            return false;
        }
        if (! @unlink($arquivo)) {
            return false;
        }

        // Só remove a pasta exclusiva se estiver vazia; nenhum vizinho é tocado.
        @rmdir($pastaReal);

        return true;
    }

    public function download($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vArquivo')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar arquivos.');
            redirect(base_url());
        }

        $file = $id !== null && is_numeric($id) ? $this->arquivos_model->getById($id) : null;
        $arquivo = $file ? armazenamentoLocalizar((string) $file->path, [FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'arquivos']) : null;
        if ($arquivo === null) {
            $this->session->set_flashdata('error', 'Erro! O arquivo não pode ser localizado.');
            redirect(base_url() . 'index.php/arquivos/');
        }

        // Imagens e PDF abrem na página; o resto baixa (armazenamentoEnviar()).
        $nome = trim((string) $file->documento) !== '' ? (string) $file->documento : 'arquivo';
        $extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));
        armazenamentoEnviar($arquivo, str_ends_with(strtolower($nome), '.' . $extensao) ? $nome : $nome . '.' . $extensao, $this->input->get('baixar') !== null);
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dArquivo')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir arquivos.');
            redirect(base_url());
        }

        $id = $this->input->post('id');
        $file = $id !== null && is_numeric($id) ? $this->arquivos_model->getById($id) : null;
        if (! $file) {
            $this->session->set_flashdata('error', 'Erro! O arquivo não pode ser localizado.');
            redirect(site_url('arquivos'));
        }

        $id = (int) $id;
        $retorno = site_url('arquivos') . listagemQuery(listagemFiltros(self::FILTROS, $this->input->get()));
        $caminhoBanco = (string) ($file->path ?? '');
        // NULL não é equivalente a '': o DELETE precisa usar IS NULL.
        $caminhoExclusao = $file->path === null ? null : (string) $file->path;
        $classificacao = $this->classificarArquivoExclusao($caminhoBanco);

        if ($classificacao['estado'] === 'invalido') {
            $this->session->set_flashdata('error', 'O caminho do arquivo é inválido ou está fora da área permitida. O registro e o arquivo foram preservados.');
            redirect($retorno);
        }

        $arquivo = $classificacao['caminho'] ?? null;

        // Uma quarentena anterior ou inspeção inconclusiva bloqueia qualquer nova exclusão.
        if ($this->quarentenaComId($id) !== 0) {
            $this->session->set_flashdata('error', 'Quarentena existente ou não verificável. O registro foi preservado; contate o administrador.');
            redirect($retorno);
        }

        if ($arquivo === null) {
            // Um caminho preenchido mas ausente pode indicar metadado adulterado,
            // inclusive diferença de caixa em filesystem sensível a maiúsculas.
            // Sem comprovar o vínculo, não descartar a última referência.
            if ($caminhoExclusao !== null && $caminhoExclusao !== '') {
                $this->session->set_flashdata('error', 'O conteúdo não foi localizado no caminho registrado. O registro foi preservado para verificação.');
                redirect($retorno);
            }
            $resultado = $this->removerRegistro($id, $caminhoExclusao);
            if ($resultado === 'confirmado') {
                log_info('Removeu um arquivo sem conteúdo local. ID: ' . $id);
                $this->session->set_flashdata('success', 'Arquivo excluído com sucesso!');
            } else {
                $this->session->set_flashdata('error', 'Não foi possível confirmar a exclusão do registro. Verifique o estado antes de repetir.');
            }
            redirect($retorno);
        }

        $compartilhado = $this->arquivoCompartilhado($id, $caminhoBanco, $arquivo);
        if ($compartilhado === null) {
            $this->session->set_flashdata('error', 'Não foi possível verificar se o arquivo é compartilhado. O registro e o arquivo foram preservados.');
            redirect($retorno);
        }
        if ($compartilhado) {
            // O conteúdo continua referenciado por outro registro ou por outro
            // link; remove só o metadado e nunca o arquivo.
            $resultado = $this->removerRegistro($id, $caminhoExclusao);
            if ($resultado === 'confirmado') {
                log_message('info', 'Registro de arquivo excluído; arquivo compartilhado preservado. ID: ' . $id);
                $this->session->set_flashdata('success', 'Arquivo excluído com sucesso!');
            } else {
                $this->session->set_flashdata('error', 'Não foi possível confirmar a exclusão do registro. O arquivo foi preservado.');
            }
            redirect($retorno);
        }

        // Vínculo para uma quarentena validada (mesmo dispositivo,
        // sem symlink e sem sobrescrever). O arquivo só é apagado de vez depois
        // de o DELETE ser confirmado por linha afetada ou por leitura.
        $quarentena = $this->moverParaQuarentena($id, $arquivo);
        if ($quarentena === null) {
            $this->session->set_flashdata('error', 'Não foi possível preparar a remoção com segurança. O registro foi preservado; verifique a quarentena antes de repetir.');
            redirect($retorno);
        }

        log_message('error', 'Arquivo em quarentena antes da exclusão. ID: ' . $id . '; ' . $this->referenciaReconciliacao($quarentena));

        $resultado = $this->removerRegistro($id, $caminhoExclusao);
        if ($resultado !== 'confirmado') {
            // DELETE false, exceção ou verdadeiro sem linha afetada e leitura
            // inconclusiva: commit ambíguo. Não restaurar nem apagar de novo;
            // preservar a quarentena e avisar.
            log_message('error', 'Exclusão não confirmada; quarentena preservada. ID: ' . $id . '; ' . $this->referenciaReconciliacao($quarentena));
            $this->session->set_flashdata('error', 'Não foi possível confirmar a exclusão. O conteúdo ficou em quarentena e o registro pode ter sido removido; verifique antes de repetir.');
            redirect($retorno);
        }

        if (! $this->removerQuarentena($quarentena)) {
            log_message('error', 'Metadado excluído, mas o conteúdo não pôde ser removido da quarentena. ID: ' . $id . '; ' . $this->referenciaReconciliacao($quarentena));
            $this->session->set_flashdata('error', 'O registro foi excluído, mas o arquivo não pôde ser removido fisicamente. O conteúdo ficou em quarentena para verificação.');
            redirect($retorno);
        }

        log_info('Removeu um arquivo. ID: ' . $id);
        $this->session->set_flashdata('success', 'Arquivo excluído com sucesso!');

        redirect($retorno);
    }

    /**
     * Classifica o caminho guardado no banco para exclusão, sem seguir links
     * simbólicos e sem sair da raiz de armazenamento ou das raízes legadas.
     * `ausente` só é devolvido quando a ausência é comprovada por stat em
     * diretório pesquisável; erro de stat/permissão é `invalido`.
     *
     * @return array{estado: string, caminho?: string}
     */
    private function classificarArquivoExclusao(string $caminhoBanco): array
    {
        $caminhoBanco = trim(str_replace('\\', '/', $caminhoBanco));
        if ($caminhoBanco === '') {
            return ['estado' => 'ausente'];
        }

        $raizes = [armazenamentoRaiz(), FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'arquivos'];
        $base = null;
        $relativo = '';

        if (armazenamentoCaminhoAbsoluto($caminhoBanco)) {
            foreach ($raizes as $raiz) {
                $raizReal = realpath($raiz);
                if ($raizReal !== false && str_starts_with($caminhoBanco, $raizReal . DIRECTORY_SEPARATOR)) {
                    $base = $raizReal;
                    $relativo = substr($caminhoBanco, strlen($raizReal) + 1);
                    break;
                }
            }
            if ($base === null) {
                return ['estado' => 'invalido'];
            }
        } else {
            if (in_array('..', explode('/', $caminhoBanco), true)) {
                return ['estado' => 'invalido'];
            }
            $base = realpath(armazenamentoRaiz());
            $relativo = $caminhoBanco;
        }

        if ($base === false || ! is_dir($base)) {
            return ['estado' => 'invalido'];
        }
        if (in_array('..', explode('/', $relativo), true)) {
            return ['estado' => 'invalido'];
        }

        $partes = $relativo === '' ? [] : explode('/', $relativo);
        if ($partes === []) {
            return ['estado' => 'invalido'];
        }

        $atual = $base;
        $ultimo = array_pop($partes);
        foreach ($partes as $parte) {
            if ($parte === '' || $parte === '.') {
                return ['estado' => 'invalido'];
            }
            $atual .= DIRECTORY_SEPARATOR . $parte;
            $st = @lstat($atual);
            if ($st === false) {
                return $this->ausenciaComprovada($atual) ? ['estado' => 'ausente'] : ['estado' => 'invalido'];
            }
            if (is_link($atual) || (($st['mode'] & 0170000) !== 0040000)) {
                return ['estado' => 'invalido'];
            }
            $real = realpath($atual);
            if ($real === false || ! str_starts_with($real, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
                return ['estado' => 'invalido'];
            }
            $atual = $real;
        }

        if ($ultimo === '' || $ultimo === '.' || $ultimo === '..') {
            return ['estado' => 'invalido'];
        }

        $candidato = $atual . DIRECTORY_SEPARATOR . $ultimo;
        $st = @lstat($candidato);
        if ($st === false) {
            return $this->ausenciaComprovada($candidato) ? ['estado' => 'ausente'] : ['estado' => 'invalido'];
        }
        if (is_link($candidato) || (($st['mode'] & 0170000) !== 0100000)) {
            return ['estado' => 'invalido'];
        }
        $real = realpath($candidato);
        if ($real === false || ! str_starts_with($real, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            return ['estado' => 'invalido'];
        }

        return ['estado' => 'arquivo', 'caminho' => $real];
    }

    /** Ausência só é comprovada quando o pai existe, é pesquisável e o nome não existe. */
    private function ausenciaComprovada(string $caminho): bool
    {
        $pai = dirname($caminho);
        // Uma listagem bem-sucedida do pai distingue ausência de falha de stat.
        if (! is_dir($pai) || ! is_executable($pai) || is_link($pai)) {
            return false;
        }
        $nomes = @scandir($pai);

        return is_array($nomes) && ! in_array(basename($caminho), $nomes, true);
    }

    /**
     * true = compartilhado (não apagar); false = exclusivo; null = consulta
     * incerta (preservar). Também trata hard link: um nlink maior que 1 indica
     * outro nome para o mesmo conteúdo.
     */
    private function arquivoCompartilhado(int $id, string $caminhoBanco, string $arquivo): ?bool
    {
        $stat = @lstat($arquivo);
        if (is_array($stat) && (int) $stat['nlink'] > 1) {
            return true;
        }

        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $consulta = $this->db->select('idDocumentos')
                ->where('idDocumentos !=', $id)
                ->group_start()->where('path', $caminhoBanco)
                ->or_where('path', $arquivo)->or_where('file', basename($arquivo))
                ->group_end()->limit(1)->get('documentos');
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

    /**
     * Resultado do DELETE: `confirmado` só com linha afetada 1 ou com leitura
     * posterior comprovando que o registro não existe. Qualquer outra coisa é
     * `incerto` (commit ambíguo) e não autoriza nova ação destrutiva.
     *
     * @return 'confirmado'|'incerto'
     */
    private function removerRegistro(int $id, ?string $caminhoBanco): string
    {
        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $this->db->where('idDocumentos', $id);
            if ($caminhoBanco === null) {
                $this->db->where('path', null);
            } elseif ($this->db->dbdriver === 'mysqli') {
                // Comparar bytes, não a collation case/accent-insensitive da coluna.
                $this->db->where('CAST(path AS BINARY) = ' . $this->db->escape($caminhoBanco), null, false);
            } else {
                $this->db->where('path', $caminhoBanco);
            }
            $ok = $this->db->delete('documentos');
            $afetadas = (int) $this->db->affected_rows();
        } catch (Throwable $e) {
            return 'incerto';
        } finally {
            $this->db->db_debug = $debugAnterior;
        }

        if ($ok !== true) {
            return 'incerto';
        }
        if ($afetadas === 1) {
            return 'confirmado';
        }

        // DELETE verdadeiro sem linha afetada não comprova a exclusão; uma
        // leitura comprovada do mesmo id decide.
        return $this->registroExiste($id) === false ? 'confirmado' : 'incerto';
    }

    /** null quando a leitura não é conclusiva. */
    private function registroExiste(int $id): ?bool
    {
        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $linha = $this->arquivos_model->getById($id);
        } catch (Throwable $e) {
            return null;
        } finally {
            $this->db->db_debug = $debugAnterior;
        }

        if ($linha === false) {
            return null;
        }

        return $linha !== null;
    }

    /** Quantos arquivos deste id existem na quarentena, sem restaurar nada. */
    private function quarentenaComId(int $id): ?int
    {
        $original = armazenamentoRaiz() . DIRECTORY_SEPARATOR . '.quarentena';
        if (is_link($original)) {
            return null;
        }
        if (! is_dir($original)) {
            return $this->ausenciaComprovada($original) ? 0 : null;
        }
        $nomes = @scandir($original);
        if (! is_array($nomes)) {
            return null;
        }

        return count(array_filter($nomes, static fn (string $nome): bool => str_starts_with($nome, $id . '-')));
    }

    /**
     * Movimenta para uma quarentena validada: diretório real sob a raiz, sem
     * symlink, no mesmo dispositivo do arquivo, nome novo (sem clobber) e
     * identidade dev/ino conferida após o vínculo. Sem fallback de cópia.
     */
    private function moverParaQuarentena(int $id, string $arquivo): ?string
    {
        $raiz = realpath(armazenamentoRaiz());
        if ($raiz === false || ! is_dir($raiz)) {
            return null;
        }

        $pasta = $raiz . DIRECTORY_SEPARATOR . '.quarentena';
        if (! is_dir($pasta) && ! @mkdir($pasta, 0750) && ! is_dir($pasta)) {
            return null;
        }
        if (is_link($pasta)) {
            return null;
        }

        $pastaReal = realpath($pasta);
        if ($pastaReal === false || ! str_starts_with($pastaReal, $raiz . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $statPasta = @lstat($pastaReal);
        $statArquivo = @lstat($arquivo);
        if (! is_array($statPasta) || ! is_array($statArquivo)
            || ($statPasta['mode'] & 0170000) !== 0040000
            || ($statArquivo['mode'] & 0170000) !== 0100000
            || $statPasta['dev'] !== $statArquivo['dev']) {
            return null;
        }

        // link() falha se o destino existir (no-clobber atômico) e não
        // funciona entre dispositivos, sem fallback de cópia. O unlink do
        // nome original só acontece depois de o vínculo novo existir.
        $destino = $pastaReal . DIRECTORY_SEPARATOR . $id . '-' . bin2hex(random_bytes(8)) . '-' . basename($arquivo);
        if (! @link($arquivo, $destino)) {
            return null;
        }
        clearstatcache(true, $arquivo);
        clearstatcache(true, $destino);
        $movido = @lstat($destino);
        $origemAtual = @lstat($arquivo);
        if (! is_array($movido)
            || ($movido['mode'] & 0170000) !== 0100000
            || $movido['dev'] !== $statArquivo['dev']
            || $movido['ino'] !== $statArquivo['ino']
            || ! is_array($origemAtual)
            || ($origemAtual['mode'] & 0170000) !== 0100000
            || $origemAtual['dev'] !== $statArquivo['dev']
            || $origemAtual['ino'] !== $statArquivo['ino']) {
            log_message('error', 'Identidade divergente após o vínculo para quarentena; conteúdo preservado em ' . $this->referenciaReconciliacao($destino));

            return null;
        }

        if (! @unlink($arquivo)) {
            // Preserve ambos os nomes para reconciliação em caso de incerteza.
            log_message('error', 'Origem não removida após vínculo de quarentena. ' . $this->referenciaReconciliacao($destino));
            return null;
        }

        return $destino;
    }

    /** Remove o arquivo em quarentena após o DELETE confirmado. */
    protected function removerQuarentena(string $quarentena): bool
    {
        return @unlink($quarentena);
    }

    /**
     * Identificação operacional recuperável e sanitizada para reconciliação:
     * caminho relativo (sem raiz do host nem caracteres de controle) e uma
     * impressão curta. Fica só no log do servidor; a tela continua genérica.
     */
    private function referenciaReconciliacao(string $relativo): string
    {
        $relativo = preg_replace('/[\x00-\x1F\x7F]+/', '', str_replace('\\', '/', trim($relativo)));
        if ($relativo === null || $relativo === '') {
            return 'relativo=ND';
        }

        if (armazenamentoCaminhoAbsoluto($relativo)) {
            $relativo = armazenamentoRelativo($relativo) ?? ('nao-resolvido-' . substr(hash('sha256', $relativo), 0, 16));
        }

        return 'relativo=' . $relativo . ' sha256=' . substr(hash('sha256', $relativo), 0, 16);
    }

    protected function do_upload()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aArquivo')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar arquivos.');
            redirect(base_url());
        }

        if (empty($_FILES['userfile']['name'])) {
            return 'Escolha o arquivo.';
        }

        $baseArquivos = armazenamentoRaiz() . DIRECTORY_SEPARATOR . 'arquivos';
        $dia = date('d-m-Y');
        if (is_link($baseArquivos) || is_link($baseArquivos . DIRECTORY_SEPARATOR . $dia)) {
            return 'Não foi possível preparar a pasta de arquivos no servidor.';
        }
        $pasta = armazenamentoPasta('arquivos/' . $dia);
        if ($pasta === null) {
            return 'Não foi possível criar a pasta de arquivos no servidor.';
        }

        // Diretório privado criado exclusivamente para este envio: o nome
        // aleatório e mkdir exclusivo evitam compartilhar o arquivo com outro
        // documento ou substituir um arquivo preexistente.
        $raiz = realpath(armazenamentoRaiz());
        $pastaReal = realpath($pasta);
        if ($raiz === false || $pastaReal === false
            || ! str_starts_with($pastaReal, $raiz . DIRECTORY_SEPARATOR . 'arquivos' . DIRECTORY_SEPARATOR)) {
            return 'Não foi possível preparar a pasta de arquivos no servidor.';
        }
        try {
            $exclusiva = $pastaReal . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            return 'Não foi possível preparar a pasta de arquivos no servidor.';
        }
        if (! @mkdir($exclusiva, 0750)) {
            return 'Não foi possível preparar a pasta de arquivos no servidor.';
        }

        $config = armazenamentoConfigUpload($exclusiva, ['txt', 'jpg', 'jpeg', 'gif', 'png', 'pdf']);
        $config['max_width'] = '3000';
        $config['max_height'] = '2000';

        $this->load->library('upload', $config);

        if (! armazenamentoReceber($this->upload)) {
            @rmdir($exclusiva);

            return 'Não foi possível enviar o arquivo. Use TXT, JPG, GIF, PNG ou PDF, de até ' . tamanhoDeArquivo(armazenamentoLimiteKb()) . ' (imagens de até 3000 × 2000 px).';
        }

        $dados = $this->upload->data();
        if (($erro = armazenamentoValidarEnvio($dados)) !== null) {
            @rmdir($exclusiva);

            return $erro;
        }

        $caminho = (string) ($dados['full_path'] ?? '');
        $stat = @lstat($caminho);
        $relativo = armazenamentoRelativo($caminho);
        if ($relativo === null || ! is_array($stat) || is_link($caminho)
            || dirname($caminho) !== $exclusiva || ! is_file($caminho)) {
            log_message('error', 'Não foi possível verificar a identidade do arquivo recém-enviado.');

            return 'Não foi possível verificar o arquivo enviado; contate o administrador.';
        }
        $dados['_storage_relativo'] = $relativo;
        $dados['_pasta_exclusiva'] = $exclusiva;
        $dados['_identidade_dev'] = $stat['dev'];
        $dados['_identidade_ino'] = $stat['ino'];

        return $dados;
    }
}

/* End of file arquivos.php */
/* Location: ./application/controllers/arquivos.php */
