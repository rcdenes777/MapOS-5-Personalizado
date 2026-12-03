<?php

[, $raiz, $cenario] = $argv;
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
require $raiz . '/tests/bootstrap.php';
require_once APPPATH . 'controllers/Arquivos.php';

if (! function_exists('redirect')) {
    function redirect($url)
    {
        throw new RuntimeException('redirect');
    }
}
if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://local/' . ltrim((string) $uri, '/');
    }
}
if (! function_exists('base_url')) {
    function base_url($uri = '')
    {
        return 'http://local/' . ltrim((string) $uri, '/');
    }
}
if (! function_exists('log_info')) {
    function log_info($texto)
    {
    }
}
if (! function_exists('removerArvore021r2')) {
    function removerArvore021r2(string $dir): void
    {
        if (is_link($dir) || is_file($dir)) {
            unlink($dir);

            return;
        }
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            removerArvore021r2($dir . DIRECTORY_SEPARATOR . $item);
        }
        rmdir($dir);
    }
}

$id = 7;
$root = sys_get_temp_dir() . '/mapos-021r2-' . bin2hex(random_bytes(8));
mkdir($root, 0700, true);
$_ENV['STORAGE_PATH'] = $root;

$pasta = bin2hex(random_bytes(16));
$relativo = 'arquivos/' . date('d-m-Y') . '/' . $pasta . '/novo.txt';
$arquivo = $root . '/' . $relativo;
$vizinho = $root . '/vizinho.txt';
$externo = $root . '-externo.txt';
$externoArquivos = $root . '-externo-arquivos';
$estado = new stdClass();
$estado->existe = true;

file_put_contents($vizinho, 'vizinho preservado');
file_put_contents($externo, 'externo preservado');

$caminhoBanco = $relativo;
switch ($cenario) {
    case 'ausente':
    case 'quarentena-existente':
        break;
    case 'ausente-vazio':
        $caminhoBanco = '';
        break;
    case 'ausente-nulo':
        $caminhoBanco = null;
        break;
    case 'externo':
        $caminhoBanco = $externo;
        break;
    case 'externo-inexistente':
        $caminhoBanco = $root . '-externo-inexistente.txt';
        break;
    case 'ancestral-symlink':
        mkdir($externoArquivos . '/arquivos/' . date('d-m-Y') . '/' . $pasta, 0700, true);
        file_put_contents($externoArquivos . '/arquivos/' . date('d-m-Y') . '/' . $pasta . '/novo.txt', 'conteudo sintetico');
        symlink($externoArquivos . '/arquivos', $root . '/arquivos');
        break;
    case 'symlink':
        mkdir(dirname($arquivo), 0700, true);
        symlink($vizinho, $arquivo);
        break;
    case 'quarentena-symlink':
        mkdir(dirname($arquivo), 0700, true);
        file_put_contents($arquivo, 'conteudo sintetico');
        mkdir($externoArquivos, 0700, true);
        symlink($externoArquivos, $root . '/.quarentena');
        break;
    case 'rename-falha':
        mkdir(dirname($arquivo), 0700, true);
        file_put_contents($arquivo, 'conteudo sintetico');
        file_put_contents($root . '/.quarentena', 'bloqueio');
        break;
    default:
        mkdir(dirname($arquivo), 0700, true);
        file_put_contents($arquivo, 'conteudo sintetico');
        break;
}

if (in_array($cenario, ['quarentena-existente', 'externo-inexistente', 'quarentena-com-arquivo'], true)) {
    mkdir($root . '/.quarentena', 0700, true);
    file_put_contents($root . '/.quarentena/' . $id . '-abcdef-novo.txt', 'conteudo sintetico');
}

$controller = new class($cenario) extends Arquivos {
    public $db;
    public $arquivos_model;
    public $input;
    public $session;
    public $permission;
    public $data = [];
    public function __construct(private string $cenario)
    {
    }
    protected function removerQuarentena(string $quarentena): bool
    {
        if ($this->cenario === 'unlink-falha') {
            return false;
        }

        return parent::removerQuarentena($quarentena);
    }
};
$controller->arquivos_model = new class($caminhoBanco, $estado) {
    public function __construct(private ?string $caminho, private stdClass $estado)
    {
    }
    public function getById($id)
    {
        if (! $this->estado->existe) {
            return null;
        }

        return (object) ['idDocumentos' => (int) $id, 'path' => $this->caminho, 'file' => $this->caminho === null ? '' : basename($this->caminho), 'documento' => 'Teste'];
    }
};
$controller->input = new class() {
    public function post($nome = null)
    {
        $p = ['id' => '7'];

        return $nome === null ? $p : ($p[$nome] ?? null);
    }
    public function get($nome = null)
    {
        return $nome === null ? [] : null;
    }
};
$controller->session = new class() {
    public array $flash = [];
    public function userdata($chave = null)
    {
        return $chave === 'permissao' ? 1 : null;
    }
    public function set_flashdata($chave, $valor)
    {
        $this->flash[$chave] = $valor;
    }
};
$controller->permission = new class() {
    public function checkPermission($permissao, $alvo)
    {
        return true;
    }
};
$controller->db = new class($cenario, $estado) {
    public bool $db_debug = true;
    public string $dbdriver = 'mysqli';
    public int $deletes = 0;
    private int $afetadas = 0;
    private string $cenario;
    private stdClass $estado;
    public function __construct($cenario, stdClass $estado)
    {
        $this->cenario = $cenario;
        $this->estado = $estado;
    }
    public function select($campos)
    {
        return $this;
    }
    public function where($key, $valor = null, $escapar = null)
    {
        return $this;
    }
    public function or_where($key, $valor = null)
    {
        return $this;
    }
    public function escape($valor)
    {
        return "'" . str_replace("'", "''", (string) $valor) . "'";
    }
    public function group_start()
    {
        return $this;
    }
    public function group_end()
    {
        return $this;
    }
    public function limit($n, $o = 0)
    {
        return $this;
    }
    public function get($table)
    {
        if ($this->cenario === 'consulta-falha') {
            return false;
        }
        $linhas = $this->cenario === 'shared' ? 1 : 0;

        return new class($linhas) {
            public function __construct(private int $linhas)
            {
            }
            public function num_rows()
            {
                return $this->linhas;
            }
        };
    }
    public function delete($table)
    {
        $this->deletes++;
        if ($this->cenario === 'delete-excecao') {
            throw new RuntimeException('falha sintetica no DELETE');
        }
        if ($this->cenario === 'delete-falha') {
            $this->afetadas = 0;

            return false;
        }
        if ($this->cenario === 'delete-0rows') {
            $this->afetadas = 0;

            return true;
        }
        $this->afetadas = 1;
        $this->estado->existe = false;

        return true;
    }
    public function affected_rows()
    {
        return $this->afetadas;
    }
};

try {
    try {
        $controller->excluir();
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'redirect') {
            throw $e;
        }
    }
    $quarentena = array_values(array_filter(
        glob($root . '/.quarentena/*') ?: [],
        static fn (string $q): bool => basename($q) !== 'index.html'
    ));
    $alvoExterno = $externoArquivos . '/arquivos/' . date('d-m-Y') . '/' . $pasta . '/novo.txt';
    echo json_encode([
        'existe' => is_file($arquivo),
        'link' => is_link($arquivo),
        'vizinho' => file_get_contents($vizinho),
        'externo' => file_get_contents($externo),
        'externo_arquivos' => file_exists($alvoExterno),
        'deletes' => $controller->db->deletes,
        'estado_existe' => $estado->existe,
        'erro' => $controller->session->flash['error'] ?? null,
        'sucesso' => $controller->session->flash['success'] ?? null,
        'quarentena' => count($quarentena),
    ], JSON_THROW_ON_ERROR), PHP_EOL;
} finally {
    removerArvore021r2($root);
    removerArvore021r2($externoArquivos);
    if (is_file($externo)) {
        unlink($externo);
    }
}
