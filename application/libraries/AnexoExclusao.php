<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'helpers/armazenamento_helper.php';

/**
 * Exclusão segura de um único anexo: valida caminho, detecta compartilhamento,
 * confirma o DELETE no snapshot e só então remove conteúdos exclusivos.
 * Retorna estado tipado para os controllers (API e web) mapearem sem duplicar.
 */
class AnexoExclusao
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * @return array{estado: string, refs?: list<string>}
     */
    public function excluir(object $anexo, int $osId): array
    {
        $original = $this->classificarArquivoAnexo((string) $anexo->path, (string) $anexo->anexo, false);
        $thumb = ((string) ($anexo->thumb ?? '')) !== ''
            ? $this->classificarArquivoAnexo((string) $anexo->path, (string) $anexo->thumb, true)
            : ['estado' => 'ausente'];

        if ($original['estado'] === 'invalido' || $thumb['estado'] === 'invalido') {
            return ['estado' => 'invalido'];
        }

        $compartilhado = $this->anexoCompartilhado((int) $anexo->idAnexos, $anexo, $original, $thumb);
        if ($compartilhado === null) {
            return ['estado' => 'shared_incerto'];
        }

        if (! $this->removerRegistro($anexo, $osId)) {
            return ['estado' => 'delete_incerto'];
        }

        if ($compartilhado) {
            return ['estado' => 'shared'];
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

        return $falhas === [] ? ['estado' => 'sucesso'] : ['estado' => 'retencao', 'refs' => $falhas];
    }

    /**
     * DELETE condicionado ao snapshot exato (id, OS, path, anexo, thumb) e ao
     * resultado confirmado da query. Não confirma zero por leitura posterior.
     */
    private function removerRegistro(object $snapshot, int $osId): bool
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
     * Plano imutável da exclusão da OS inteira: valida todos os anexos antes de
     * qualquer mutação de DB/FS. Arquivos compartilhados ficam retidos.
     *
     * @return array{valido: bool, motivo?: string, arquivos?: list<array<string, mixed>>}
     */
    public function planejarAnexos(array $anexos): array
    {
        $arquivos = [];
        foreach ($anexos as $anexo) {
            $original = $this->classificarArquivoAnexo((string) $anexo->path, (string) $anexo->anexo, false);
            $thumb = ((string) ($anexo->thumb ?? '')) !== ''
                ? $this->classificarArquivoAnexo((string) $anexo->path, (string) $anexo->thumb, true)
                : ['estado' => 'ausente'];
            if ($original['estado'] === 'invalido' || $thumb['estado'] === 'invalido') {
                return ['valido' => false, 'motivo' => 'invalido'];
            }
            $compartilhado = $this->anexoCompartilhado((int) $anexo->idAnexos, $anexo, $original, $thumb);
            if ($compartilhado === null) {
                return ['valido' => false, 'motivo' => 'shared_incerto'];
            }
            foreach ([$original, $thumb] as $info) {
                if ($info['estado'] === 'arquivo') {
                    $info['compartilhado'] = $compartilhado;
                    $arquivos[] = $info;
                }
            }
        }

        return ['valido' => true, 'arquivos' => $arquivos];
    }

    /**
     * Finalização pós-commit: revalida identidade/nlink e remove só conteúdos
     * exclusivos. Falha de unlink fica retida e reportada; não há rollback FS.
     *
     * @param  array{arquivos?: list<array<string, mixed>>}  $plano
     * @return array{removidos: int, retidos: list<string>, compartilhados: list<string>}
     */
    public function finalizarAnexos(array $plano): array
    {
        $removidos = 0;
        $retidos = [];
        $compartilhados = [];
        foreach ($plano['arquivos'] ?? [] as $info) {
            // Shared já detectado no plano (inclusive dentro da mesma OS) é
            // retido por definição; a reconsulta cobre novas referências.
            if (($info['compartilhado'] ?? false) === true) {
                $compartilhados[] = $this->referenciaAnexo($info);
                continue;
            }
            $remanescente = $this->referenciaRemanescente($info);
            if ($remanescente === null) {
                $retidos[] = $this->referenciaAnexo($info) . ' (incerto)';
                continue;
            }
            if ($remanescente) {
                $compartilhados[] = $this->referenciaAnexo($info);
                continue;
            }
            if ($this->removerArquivoAnexo($info)) {
                $removidos++;
            } else {
                $retidos[] = $this->referenciaAnexo($info);
            }
        }

        return ['removidos' => $removidos, 'retidos' => $retidos, 'compartilhados' => $compartilhados];
    }

    /** Reconsulta conservadora pós-commit: alguma row remanescente usa o nome? */
    private function referenciaRemanescente(array $info): ?bool
    {
        $nome = basename((string) ($info['nome'] ?? ''));
        if ($nome === '' || $nome === '.' || $nome === '..') {
            return null;
        }
        $debugAnterior = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            $this->db->select('idAnexos')->group_start()->where('anexo', $nome)->or_where('thumb', $nome)
                ->or_like('anexo', '/' . $nome, 'before')->or_like('thumb', '/' . $nome, 'before')->group_end()->limit(1);
            $consulta = $this->db->get('anexos');
        } catch (Throwable $e) {
            return null;
        } finally {
            $this->db->db_debug = $debugAnterior;
        }

        return $consulta === false || ! is_object($consulta) ? null : $consulta->num_rows() > 0;
    }
}
