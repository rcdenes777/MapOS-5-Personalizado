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

$id = 7;
$root = sys_get_temp_dir() . '/mapos-021r-' . bin2hex(random_bytes(8));
mkdir($root, 0700, true);
$_ENV['STORAGE_PATH'] = $root;

$pasta = bin2hex(random_bytes(16));
$relativo = 'arquivos/' . date('d-m-Y') . '/' . $pasta . '/novo.txt';
$arquivo = $root . '/' . $relativo;
$vizinho = $root . '/vizinho.txt';
$externo = $root . '-externo.txt';
file_put_contents($vizinho, 'vizinho preservado');
file_put_contents($externo, 'externo preservado');

if ($cenario !== 'ausente' && $cenario !== 'quarentena-recuperacao') {
    mkdir(dirname($arquivo), 0700, true);
    file_put_contents($arquivo, 'conteudo sintetico');
}

if ($cenario === 'symlink') {
    unlink($arquivo);
    symlink($vizinho, $arquivo);
}

if ($cenario === 'quarentena-recuperacao') {
    mkdir($root . '/.quarentena', 0700, true);
    file_put_contents($root . '/.quarentena/' . $id . '-abcdef-novo.txt', 'conteudo sintetico');
}

// Pasta de quarentena bloqueada por um arquivo homônimo: o rename não pode
// acontecer e o registro/arquivo precisam ser preservados.
if ($cenario === 'rename-falha') {
    file_put_contents($root . '/.quarentena', 'bloqueio');
}

$caminhoBanco = $relativo;
if ($cenario === 'externo') {
    $caminhoBanco = $externo;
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
$controller->arquivos_model = new class($caminhoBanco) {
    public function __construct(private string $caminho)
    {
    }
    public function getById($id)
    {
        return (object) ['idDocumentos' => (int) $id, 'path' => $this->caminho, 'file' => basename($this->caminho), 'documento' => 'Teste'];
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
$controller->db = new class($cenario) {
    public bool $db_debug = true;
    public string $dbdriver = 'mysqli';
    public int $deletes = 0;
    private string $cenario;
    public function __construct($cenario)
    {
        $this->cenario = $cenario;
    }
    public function select($campos)
    {
        return $this;
    }
    public function where($key, $valor = null)
    {
        return $this;
    }
    public function or_where($key, $valor = null)
    {
        return $this;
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

        return $this->cenario !== 'delete-falha';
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
    echo json_encode([
        'existe' => is_file($arquivo),
        'symlink' => is_link($arquivo),
        'vizinho' => file_get_contents($vizinho),
        'externo' => file_get_contents($externo),
        'deletes' => $controller->db->deletes,
        'erro' => $controller->session->flash['error'] ?? null,
        'sucesso' => $controller->session->flash['success'] ?? null,
        'quarentena' => count($quarentena),
    ], JSON_THROW_ON_ERROR), PHP_EOL;
} finally {
    if (is_dir($root . '/.quarentena')) {
        foreach (glob($root . '/.quarentena/*') ?: [] as $q) {
            unlink($q);
        }
        rmdir($root . '/.quarentena');
    }
    if (is_file($root . '/.quarentena')) {
        unlink($root . '/.quarentena');
    }
    if (is_file($arquivo)) {
        unlink($arquivo);
    }
    if (is_link($arquivo)) {
        unlink($arquivo);
    }
    if (is_file($vizinho)) {
        unlink($vizinho);
    }
    if (is_file($externo)) {
        unlink($externo);
    }
    $dir = dirname($arquivo);
    if (is_dir($dir)) {
        rmdir($dir);
    }
    $dia = dirname($dir);
    if (is_dir($dia)) {
        rmdir($dia);
    }
    if (is_dir($root . '/arquivos')) {
        rmdir($root . '/arquivos');
    }
    rmdir($root);
}
