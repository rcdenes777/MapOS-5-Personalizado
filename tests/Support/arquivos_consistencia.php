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
if (! function_exists('log_info')) {
    function log_info($texto)
    {
    }
}

$root = sys_get_temp_dir() . '/mapos-021-' . bin2hex(random_bytes(8));
mkdir($root, 0700, true);
$_ENV['STORAGE_PATH'] = $root;
$dir = $root . '/arquivos/' . date('d-m-Y') . '/' . bin2hex(random_bytes(16));
mkdir($dir, 0700, true);
$arquivo = $dir . '/novo.txt';
$vizinho = $root . '/vizinho.txt';
$externo = $root . '-externo.txt';
file_put_contents($arquivo, 'conteudo sintetico');
file_put_contents($vizinho, 'vizinho preservado');
file_put_contents($externo, 'externo preservado');
if ($cenario === 'symlink') {
    unlink($arquivo);
    symlink($vizinho, $arquivo);
}
$st = lstat($arquivo);
if ($cenario === 'substituido') {
    $substituto = $dir . '/substituto.txt';
    file_put_contents($substituto, 'outro arquivo');
    rename($substituto, $arquivo);
}

$controller = new class() extends Arquivos {
    public $db;
    public $arquivos_model;
    public $input;
    public $session;
    public $data = [];
    public $envio;
    public function __construct()
    {
    }
    protected function validarFormulario(string $regras): array
    {
        return [];
    }
    protected function do_upload()
    {
        return $this->envio;
    }
    public function layout()
    {
        return null;
    }
};
$controller->envio = ['file_name' => 'novo.txt', 'file_size' => 1, 'file_ext' => '.txt', 'full_path' => $arquivo,
    '_pasta_exclusiva' => $dir, '_identidade_dev' => $st['dev'], '_identidade_ino' => $st['ino'],
    '_storage_relativo' => armazenamentoRelativo($arquivo)];
if ($cenario === 'externo') {
    $stExterno = lstat($externo);
    $controller->envio['full_path'] = $externo;
    $controller->envio['_pasta_exclusiva'] = dirname($externo);
    $controller->envio['_identidade_dev'] = $stExterno['dev'];
    $controller->envio['_identidade_ino'] = $stExterno['ino'];
    $controller->envio['_storage_relativo'] = 'externo.txt';
}
$controller->input = new class() {
    public function method()
    {
        return 'post';
    }
    public function post($nome = null)
    {
        $p=['nome'=>'Teste','descricao'=>'','data'=>''];
        return $nome === null ? $p : ($p[$nome] ?? null);
    }
};
$controller->session = new class() {
    public function set_flashdata($chave, $valor)
    {
    }
};
$controller->db = new class($cenario) {
    public bool $db_debug = true;
    public string $dbdriver = 'mysqli';
    private string $cenario;
    public function __construct($cenario)
    {
        $this->cenario = $cenario;
    }
    public function error()
    {
        return ['code' => $this->cenario === 'incerto' ? 2013 : 1062];
    }
    public function select($campos)
    {
        return $this;
    }
    public function group_start()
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
    public function group_end()
    {
        return $this;
    }
    public function limit($n, $o = 0)
    {
        return $this;
    }
    public function count_all_results($table)
    {
        if ($this->cenario === 'consulta-falha') {
            // CI 3.1.13: query() devolve FALSE e count_all_results() chama
            // num_rows() nesse retorno; o catch anterior preservava o arquivo.
            throw new Error('Call to a member function num_rows() on bool');
        }

        return $this->cenario === 'referenciado' ? 1 : 0;
    }
    public function get($table)
    {
        if ($this->cenario === 'consulta-falha') {
            return false;
        }
        $linhas = $this->cenario === 'referenciado' ? 1 : 0;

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
};
$controller->arquivos_model = new class($cenario) {
    public ?array $salvo = null;
    public function __construct(private string $cenario)
    {
    }
    public function add($table, $data)
    {
        if ($this->cenario !== 'sucesso') {
            return false;
        }
        $this->salvo = $data;

        return true;
    }
};

if ($cenario === 'compensacao-falha') {
    chmod($dir, 0500);
}
try {
    $metodo = new ReflectionMethod(Arquivos::class, 'formulario');
    try {
        $metodo->invoke($controller, null);
    } catch (RuntimeException $e) {
        if ($e->getMessage() !== 'redirect') {
            throw $e;
        }
    }
    echo json_encode(['existe' => file_exists($arquivo), 'vizinho' => file_get_contents($vizinho),
        'externo' => file_get_contents($externo),
        'erro' => $controller->data['erros']['_geral'] ?? null, 'db_debug' => $controller->db->db_debug,
        'metadata_consistente' => isset($controller->arquivos_model->salvo) && armazenamentoLocalizar($controller->arquivos_model->salvo['path']) === realpath($arquivo)], JSON_THROW_ON_ERROR), PHP_EOL;
} finally {
    if (is_dir($dir)) {
        chmod($dir, 0700);
        if (is_file($arquivo)) {
            unlink($arquivo);
        }
        rmdir($dir);
    }
    if (is_file($vizinho)) {
        unlink($vizinho);
    }
    if (is_file($externo)) {
        unlink($externo);
    }
    rmdir(dirname($dir));
    rmdir(dirname(dirname($dir)));
    rmdir($root);
}
