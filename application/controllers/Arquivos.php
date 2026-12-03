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
        if ($consulta === false || ! is_object($consulta) || $consulta->num_rows() > 0) {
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
        $classificacao = $this->classificarArquivoExclusao((string) ($file->path ?? ''));

        // Uma tentativa anterior interrompida entre o rename e o DELETE deixa o
        // arquivo em quarentena. Restaurá-lo antes de repetir evita perder o
        // rastro do conteúdo quando o metadado for removido.
        if ($classificacao['estado'] === 'ausente') {
            $recuperado = $this->recuperarQuarentena($id, (string) ($file->path ?? ''));
            if ($recuperado === false) {
                $this->session->set_flashdata('error', 'Há mais de um arquivo em quarentena para este registro. Contate o administrador.');
                redirect($retorno);
            }
            if ($recuperado !== null) {
                $classificacao = ['estado' => 'arquivo', 'caminho' => $recuperado];
            }
        }

        if ($classificacao['estado'] === 'invalido') {
            $this->session->set_flashdata('error', 'O arquivo está fora da área permitida ou não é um arquivo regular. O registro foi preservado.');
            redirect($retorno);
        }

        $arquivo = $classificacao['caminho'] ?? null;

        if ($arquivo !== null) {
            $compartilhado = $this->arquivoCompartilhado($id, (string) ($file->path ?? ''), $arquivo);
            if ($compartilhado === null) {
                $this->session->set_flashdata('error', 'Não foi possível verificar se o arquivo é compartilhado. O registro foi preservado.');
                redirect($retorno);
            }
            if ($compartilhado) {
                // O conteúdo continua referenciado por outro registro ou por
                // outro link; remove só o metadado e nunca o arquivo.
                if (! $this->removerRegistro($id)) {
                    $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar excluir o arquivo.');
                } else {
                    log_message('info', 'Registro de arquivo excluído; arquivo compartilhado preservado. ID: ' . $id);
                    $this->session->set_flashdata('success', 'Arquivo excluído com sucesso!');
                }
                redirect($retorno);
            }
        }

        if ($arquivo === null) {
            // Sem caminho ou arquivo ausente: não há conteúdo local a perder.
            if (! $this->removerRegistro($id)) {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar excluir o arquivo.');
            } else {
                log_info('Removeu um arquivo sem conteúdo local. ID: ' . $id);
                $this->session->set_flashdata('success', 'Arquivo excluído com sucesso!');
            }
            redirect($retorno);
        }

        // Rename reversível na mesma árvore: o arquivo só é apagado de vez
        // depois de o DELETE confirmar. Falha no rename ou no DELETE devolve o
        // arquivo ao lugar, sem trocar órfão por perda.
        $quarentena = $this->moverParaQuarentena($id, $arquivo);
        if ($quarentena === null) {
            $this->session->set_flashdata('error', 'Não foi possível preparar a remoção do arquivo. O registro e o arquivo foram preservados.');
            redirect($retorno);
        }

        log_message('error', 'Arquivo movido para quarentena antes da exclusão. ID: ' . $id . '; quarentena: ' . $quarentena);

        if (! $this->removerRegistro($id)) {
            if (! @rename($quarentena, $arquivo)) {
                log_message('error', 'Restauração da quarentena falhou após erro no DELETE. ID: ' . $id . '; quarentena: ' . $quarentena);
                $this->session->set_flashdata('error', 'Ocorreu um erro ao excluir; o arquivo ficou em quarentena e precisa de verificação do administrador.');
            } else {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao tentar excluir o arquivo. Nada foi removido.');
            }
            redirect($retorno);
        }

        if (! $this->removerQuarentena($quarentena)) {
            log_message('error', 'Quarentena preservada após exclusão do registro. ID: ' . $id . '; quarentena: ' . $quarentena);
        }

        log_info('Removeu um arquivo. ID: ' . $id);
        $this->session->set_flashdata('success', 'Arquivo excluído com sucesso!');

        redirect($retorno);
    }

    /**
     * Classifica o caminho guardado no banco para exclusão. `ausente` cobre
     * registro sem caminho ou cujo arquivo não existe no local esperado;
     * `invalido` cobre link simbólico, não-arquivo e caminho fora das raízes
     * permitidas. Só um arquivo regular dentro da raiz (ou das raízes legadas)
     * pode ser removido.
     *
     * @return array{estado: string, caminho?: string}
     */
    private function classificarArquivoExclusao(string $caminhoBanco): array
    {
        if (trim($caminhoBanco) === '') {
            return ['estado' => 'ausente'];
        }

        $candidato = armazenamentoCaminhoAbsoluto($caminhoBanco)
            ? $caminhoBanco
            : armazenamentoRaiz() . DIRECTORY_SEPARATOR . $caminhoBanco;

        if (is_link($candidato) || (file_exists($candidato) && ! is_file($candidato))) {
            return ['estado' => 'invalido'];
        }

        if (! file_exists($candidato)) {
            return ['estado' => 'ausente'];
        }

        $real = armazenamentoLocalizar($caminhoBanco, [FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'arquivos']);
        if ($real === null) {
            return ['estado' => 'invalido'];
        }

        return ['estado' => 'arquivo', 'caminho' => $real];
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

    /** DELETE com db_debug desligado; false cobre exceção e falha do driver. */
    private function removerRegistro(int $id): bool
    {
        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;

            return $this->db->where('idDocumentos', $id)->delete('documentos') === true;
        } catch (Throwable $e) {
            return false;
        } finally {
            $this->db->db_debug = $debugAnterior;
        }
    }

    /**
     * Move o arquivo para uma quarentena exclusiva na raiz de armazenamento.
     * O nome embute o id para permitir a recuperação posterior; a operação é
     * reversível por rename (mesmo filesystem).
     */
    private function moverParaQuarentena(int $id, string $arquivo): ?string
    {
        $pasta = armazenamentoPasta('.quarentena');
        if ($pasta === null) {
            return null;
        }

        $destino = $pasta . DIRECTORY_SEPARATOR . $id . '-' . bin2hex(random_bytes(8)) . '-' . basename($arquivo);
        if (! @rename($arquivo, $destino)) {
            return null;
        }

        return $destino;
    }

    /** Remove o arquivo em quarentena após o DELETE; falha preserva o arquivo. */
    protected function removerQuarentena(string $quarentena): bool
    {
        return @unlink($quarentena);
    }

    /**
     * Recupera a quarentena de uma execução interrompida (crash entre o rename
     * e o DELETE). null = nada a recuperar; false = mais de um candidato ou
     * falha ao restaurar; string = caminho restaurado.
     *
     * @return string|false|null
     */
    private function recuperarQuarentena(int $id, string $caminhoBanco)
    {
        if (trim($caminhoBanco) === '') {
            return null;
        }

        $pasta = armazenamentoRaiz() . DIRECTORY_SEPARATOR . '.quarentena';
        if (! is_dir($pasta)) {
            return null;
        }

        $candidatos = glob($pasta . DIRECTORY_SEPARATOR . $id . '-*') ?: [];
        if ($candidatos === []) {
            return null;
        }
        if (count($candidatos) > 1) {
            return false;
        }

        $candidato = $candidatos[0];
        if (! is_file($candidato) || is_link($candidato)) {
            return false;
        }

        $destino = armazenamentoCaminhoAbsoluto($caminhoBanco)
            ? $caminhoBanco
            : armazenamentoRaiz() . DIRECTORY_SEPARATOR . $caminhoBanco;
        $pastaDestino = dirname($destino);
        if (! is_dir($pastaDestino) && ! @mkdir($pastaDestino, 0750, true) && ! is_dir($pastaDestino)) {
            return false;
        }
        if (! @rename($candidato, $destino)) {
            return false;
        }

        log_message('info', 'Arquivo recuperado da quarentena. ID: ' . $id);

        return $destino;
    }

    /**
     * Identificação operacional recuperável e sanitizada para reconciliação:
     * o caminho relativo (nomes já aleatórios, sem raiz do host) e uma
     * impressão curta para deduplicação. Fica só no log do servidor; a tela
     * continua com a mensagem genérica.
     */
    private function referenciaReconciliacao(string $relativo): string
    {
        $relativo = str_replace('\\', '/', trim($relativo));
        if ($relativo === '') {
            return 'relativo=ND';
        }

        return 'relativo=' . $relativo . ' sha256=' . substr(hash('sha256', $relativo), 0, 16);
    }


    /**
     * Auxiliar interno (como método público seria acessível via
     * /arquivos/do_upload). Devolve os dados do arquivo gravado, ou o texto do
     * erro, que a tela mostra no campo do arquivo.
     *
     * @return array|string
     */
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
