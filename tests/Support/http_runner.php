<?php

/**
 * Router mínimo do `php -S` para provas HTTP isoladas da API.
 *
 * - Só atende loopback (`127.0.0.1`/`::1`); qualquer outra origem recebe 403.
 * - Só responde `PUT /api/v1/os/{id}`; o resto é 404.
 * - Usa o bootstrap de testes, SQLite em arquivo próprio e handler/model reais.
 * - Seams explícitos: autenticação (permission + logged_user), configuração
 *   (getConfig) e resposta (ApiEnvelope → status + JSON). Não é rota de produção.
 * - O cenário (fixture) vem do arquivo apontado por MAPOS_HTTP_SCENARIO.
 *
 * Uso: MAPOS_HTTP_SCENARIO=/caminho/cenario.json php -S 127.0.0.1:<porta> tests/Support/http_runner.php
 */

// O `php -S` herda a configuração do processo de teste: nada de aviso no corpo
// da resposta HTTP.
error_reporting(E_ALL & ~E_DEPRECATED);
$depurar = getenv('MAPOS_HTTP_DEBUG') !== false;
ini_set('display_errors', $depurar ? '1' : '0');
ini_set('log_errors', '0');

// Flags especializadas desligadas por padrão neste ensaio; só o cenário liga.
unset($_ENV['TRIFASE_ESTOQUE_ENABLED'], $_ENV['TRIFASE_FINANCEIRO_ENABLED']);

$remoto = $_SERVER['REMOTE_ADDR'] ?? '';
if (! in_array($remoto, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    echo 'loopback only';

    return true;
}

$raiz = dirname(__DIR__, 2);
require $raiz . '/tests/bootstrap.php';
require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'helpers/os_helper.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_estoque_helper.php';
require_once APPPATH . 'controllers/api/v1/OsController.php';
require_once __DIR__ . '/ApiEnvelope.php';

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rota = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($metodo !== 'PUT' || ! preg_match('#^/api/v1/os/(\d+)$#', $rota, $achado)) {
    http_response_code(404);
    echo json_encode(['erro' => 'rota sintética não suportada']);

    return true;
}

$cenarioArquivo = getenv('MAPOS_HTTP_SCENARIO');
$cenario = $cenarioArquivo !== false && is_file($cenarioArquivo)
    ? json_decode((string) file_get_contents($cenarioArquivo), true, flags: JSON_THROW_ON_ERROR)
    : null;
if (! is_array($cenario) || ! isset($cenario['db'])) {
    http_response_code(500);
    echo json_encode(['erro' => 'cenário ausente']);

    return true;
}

$db = DB([
    'dsn' => '', 'hostname' => '', 'username' => '', 'password' => '',
    'database' => $cenario['db'], 'dbdriver' => 'sqlite3', 'dbprefix' => '',
    'pconnect' => false, 'db_debug' => false, 'cache_on' => false, 'cachedir' => '',
    'char_set' => '', 'dbcollat' => '', 'swap_pre' => '', 'encrypt' => false,
    'compress' => false, 'stricton' => false, 'failover' => [], 'port' => '',
]);

// Corpo como a API entrega: $_POST espelha o JSON e `put()` lê dele.
$_POST = (array) json_decode((string) file_get_contents('php://input'), true);

$modelo = (new ReflectionClass(Os_model::class))->newInstanceWithoutConstructor();
$modelo->db = $db;

$controller = new class($modelo, $cenario) extends OsController {
    public $os_model;

    public $permission;

    public $db;

    public $load;

    public array $configs;

    public $mapos_model;

    public $usuarios_model;

    public function __construct($modelo, array $cenario)
    {
        // Seams de leitura usados só depois da escrita (notificação/retorno).
        $this->mapos_model = new class() {
            public function getEmitente()
            {
                return (object) ['email' => 'emitente@example.test'];
            }
        };
        $this->usuarios_model = new class() {
            public function getById($id)
            {
                return (object) ['email' => 'tecnico@example.test'];
            }
        };
        $this->os_model = $modelo;
        $this->db = $modelo->db;
        $this->configs = $cenario['config'] ?? [];
        $this->permission = new class($cenario['autorizado'] ?? true) {
            public function __construct(private bool $autorizado)
            {
            }

            public function checkPermission($permission, $acao): bool
            {
                return $this->autorizado;
            }
        };
        $this->load = new class() {
            public function __call($nome, $args)
            {
                return null;
            }
        };
    }

    public function __destruct()
    {
    }

    public function logged_user($reGenToken = false)
    {
        return (object) ['level' => 1, 'usuario' => (object) ['idUsuarios' => 1, 'nome' => 'Teste']];
    }

    public function getConfig($config)
    {
        return $this->configs[$config] ?? null;
    }

    public function put($key = null, $xss_clean = null)
    {
        return $key === null ? $_POST : ($_POST[$key] ?? null);
    }

    public function log_app($task, $nome_usuario = '')
    {
    }

    public function response($data = null, $http_code = null, $continue = false)
    {
        throw new ApiEnvelope((int) $http_code, (array) $data);
    }
};

try {
    $controller->index_put((int) $achado[1]);
    http_response_code(500);
    echo json_encode(['erro' => 'sem resposta']);
} catch (ApiEnvelope $resposta) {
    http_response_code($resposta->codigoHttp);
    header('Content-Type: application/json');
    echo json_encode($resposta->dados, JSON_THROW_ON_ERROR);
}

return true;
