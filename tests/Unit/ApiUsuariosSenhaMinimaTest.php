<?php

/**
 * ACH-037 / FIX-004 — criação de operador pela API (POST api/v1/usuarios).
 *
 * O controller e a CI_Form_validation são os REAIS, com o grupo 'usuarios' lido
 * do config real. As costuras declaradas são:
 *  - php://input: wrapper controlado que devolve o JSON da fixture;
 *  - _post_args: mesma fixture (é o que o construtor do REST_Controller faz);
 *  - logged_user()/response(): override no filho para sessão sintética e
 *    captura do HTTP em vez de emitir a resposta;
 *  - loader->library('form_validation'): instancia a classe real com o config
 *    real; CI->db é SQLite em memória;
 *  - model de permissões controlado (grupo ativo); usuarios_model é o real,
 *    apenas com contador de chamadas de add() para provar que nada é gravado.
 *
 * Nenhuma regra de validação é substituída; a senha só aparece como
 * comprimento, nunca em claro, e o hash só como booleano do password_verify.
 */
function prepararIsolamentoUsuariosSenha(): void
{
require_once BASEPATH . 'libraries/Form_validation.php';
require_once APPPATH . 'helpers/validation_helper.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'models/Usuarios_model.php';
require_once APPPATH . 'controllers/api/v1/UsuariosController.php';

// ------------------------------------------------------------------ php://input
final class UsuariosSenhaInputWrapper
{
    public static string $body = '';

    public $context;

    private int $pos = 0;

    public function stream_open($path, $mode, $options, &$opened_path): bool
    {
        return $path === 'php://input';
    }

    public function stream_read($count): string
    {
        $chunk = substr(self::$body, $this->pos, $count);
        $this->pos += strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->pos >= strlen(self::$body);
    }

    public function stream_stat(): array
    {
        return [];
    }

    public function stream_seek($offset, $whence = SEEK_SET): bool
    {
        $this->pos = $offset;

        return true;
    }

    public function stream_tell(): int
    {
        return $this->pos;
    }

    public function url_stat($path, $flags): array
    {
        return [];
    }
}

// ------------------------------------------------------------------ colaboradores
final class UsuariosSenhaLang
{
    public function load($file, $lang = '')
    {
        return true;
    }

    public function line($line, $log_errors = true)
    {
        return 'mensagem de validação';
    }
}

final class UsuariosSenhaInput
{
    public function method()
    {
        return 'post';
    }
}

final class UsuariosSenhaConfig
{
    public array $config = [];

    public function item($key)
    {
        return $this->config[$key] ?? null;
    }
}

final class UsuariosSenhaUri
{
    public function segment($n)
    {
        return 'adicionar';
    }

    public function ruri_string()
    {
        return 'api/v1/usuarios';
    }
}

final class UsuariosSenhaRouter
{
    public $class = 'UsuariosController';

    public $method = 'index_post';
}

final class UsuariosSenhaLoader
{
    public $controller;

    public function __construct($controller)
    {
        $this->controller = $controller;
    }

    public function helper($h)
    {
        return true;
    }

    public function model($m)
    {
        return true;
    }

    public function config($c)
    {
        return true;
    }

    public function library($name, $params = null, $alias = null)
    {
        if ($name === 'form_validation') {
            $loader = static function () {
                require APPPATH . 'config/form_validation.php';

                return $config;
            };
            $rules = $loader();
            $this->controller->form_validation = new CI_Form_validation($rules);

            return $this->controller->form_validation;
        }

        return true;
    }
}

final class UsuariosSenhaCI
{
    public $load;

    public $lang;

    public $config;

    public $uri;

    public $router;

    public $db;

    public $input;

    public function __construct()
    {
        $this->input = new UsuariosSenhaInput();
        $this->lang = new UsuariosSenhaLang();
        $this->config = new UsuariosSenhaConfig();
        $this->uri = new UsuariosSenhaUri();
        $this->router = new UsuariosSenhaRouter();
        $this->load = new UsuariosSenhaLoader($this);
    }
}

$GLOBALS['usuarios_senha_ci'] = null;

function &get_instance()
{
    return $GLOBALS['usuarios_senha_ci'];
}

function validation_errors()
{
    $ci = $GLOBALS['usuarios_senha_ci'];

    return $ci->load->controller->form_validation->error_string();
}

final class UsuariosSenhaSecurity
{
    public function xss_clean($v)
    {
        return $v;
    }
}

final class UsuariosSenhaPermission
{
    public function __construct(private bool $permitido = true)
    {
    }

    public function checkPermission($level, $atividade)
    {
        return $this->permitido;
    }
}

final class UsuariosSenhaPermissoesModel
{
    public function getById($id)
    {
        return (object) ['idPermissao' => (int) $id, 'situacao' => 1, 'nome' => 'Sintético', 'permissoes' => '{}'];
    }
}

final class UsuariosSenhaHalt extends Exception
{
}

final class UsuariosSenhaModel extends Usuarios_model
{
    public int $addChamadas = 0;

    public function add($table, $data)
    {
        $this->addChamadas++;

        return parent::add($table, $data);
    }
}

final class UsuariosSenhaController extends UsuariosController
{
    public array $captured = [];

    public function logged_user()
    {
        return (object) ['usuario' => (object) ['idUsuarios' => 1, 'nome' => 'Operador logado'], 'level' => 1];
    }

    public function response($data = null, $http_code = null, $continue = false)
    {
        $this->captured[] = ['http' => $http_code, 'body' => $data];
        // REST_Controller::response() encerra a requisição; emulamos com exceção.
        throw new UsuariosSenhaHalt('response');
    }
}

/**
 * POST real de UsuariosController::index_post sobre SQLite em memória.
 *
 * @return array<string, mixed> só comprimento/booleano — nunca senha nem hash
 */
function usuariosSenhaRodarPost(int $comprimentoSenha, bool $omitirSenha = false, bool $autorizado = true): array
{
    $senha = $omitirSenha ? '' : str_repeat('a', $comprimentoSenha);
    $rotulo = 'Fixture Operador ' . $comprimentoSenha . ($omitirSenha ? ' sem-senha' : '') . ($autorizado ? '' : ' sem-permissao');
    $fixture = [
        'nome' => $rotulo,
        'rg' => '1234567',
        'cpf' => '111.444.777-35',
        'cep' => '01001-000',
        'rua' => 'Rua Sintética',
        'numero' => '10',
        'bairro' => 'Centro',
        'cidade' => 'São Paulo',
        'estado' => 'SP',
        'email' => 'fixture' . $comprimentoSenha . ($omitirSenha ? 'vazia' : '') . '@example.test',
        'senha' => $senha,
        'telefone' => '1133334444',
        'celular' => '11999998888',
        'dataExpiracao' => '',
        'situacao' => '1',
        'permissoes_id' => '1',
    ];

    $db = maposTestDatabase();
    $db->query('CREATE TABLE usuarios (
        idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT,
        nome TEXT, rg TEXT, cpf TEXT, cep TEXT, rua TEXT, numero TEXT,
        bairro TEXT, cidade TEXT, estado TEXT, email TEXT UNIQUE, senha TEXT,
        telefone TEXT, celular TEXT, dataExpiracao TEXT, situacao INTEGER,
        permissoes_id INTEGER, dataCadastro TEXT, url_image_user TEXT)');
    $db->query('CREATE TABLE permissoes (idPermissao INTEGER PRIMARY KEY, nome TEXT, situacao INTEGER, permissoes TEXT)');
    $db->query("INSERT INTO permissoes (idPermissao, nome, situacao, permissoes) VALUES (1, 'Sintético', 1, '{}')");

    $ci = new UsuariosSenhaCI();
    $ci->db = $db;
    $GLOBALS['usuarios_senha_ci'] = $ci;

    $c = (new ReflectionClass(UsuariosSenhaController::class))->newInstanceWithoutConstructor();
    $ci->load->controller = $c;
    $c->load = $ci->load;
    $c->permission = new UsuariosSenhaPermission($autorizado);
    $c->permissoes_model = new UsuariosSenhaPermissoesModel();
    $modelo = new UsuariosSenhaModel();
    $modelo->db = $db;
    $c->usuarios_model = $modelo;
    $c->db = $db;
    $c->config = new UsuariosSenhaConfig();
    $c->security = new UsuariosSenhaSecurity();
    $set = static function (object $o, string $prop, $value): void {
        (new ReflectionProperty(REST_Controller::class, $prop))->setValue($o, $value);
    };
    $set($c, '_post_args', $fixture);
    $set($c, '_enable_xss', false);

    $_POST = $fixture;
    UsuariosSenhaInputWrapper::$body = json_encode($fixture);

    stream_wrapper_unregister('php');
    stream_wrapper_register('php', UsuariosSenhaInputWrapper::class);

    $thrown = null;
    try {
        $c->index_post();
    } catch (UsuariosSenhaHalt $e) {
        // encerramento normal da resposta
    } catch (Throwable $e) {
        $thrown = get_class($e) . ': ' . $e->getMessage();
    } finally {
        stream_wrapper_restore('php');
    }

    $count = (int) $db->query('SELECT COUNT(*) AS n FROM usuarios WHERE nome = ?', [$rotulo])->row()->n;
    $row = $db->query('SELECT senha FROM usuarios WHERE nome = ?', [$rotulo])->row();
    $verify = ($row && $senha !== '') ? password_verify($senha, $row->senha) : null;

    return [
        'comprimento' => $omitirSenha ? 0 : $comprimentoSenha,
        'http' => $c->captured[0]['http'] ?? null,
        'status' => $c->captured[0]['body']['status'] ?? null,
        'mensagem' => $c->captured[0]['body']['message'] ?? null,
        'add_chamado' => $modelo->addChamadas > 0,
        'persistiu' => $count === 1,
        'password_verify' => $verify,
        'excecao' => $thrown,
    ];
}
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class ApiUsuariosSenhaMinimaTest extends MaposTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        prepararIsolamentoUsuariosSenha();
    }
    public function testSenhaSeteCaracteresERejeitadaSemGravar(): void
    {
        $r = usuariosSenhaRodarPost(7);

        $this->assertNull($r['excecao']);
        $this->assertSame(400, $r['http']);
        $this->assertFalse($r['status']);
        $this->assertFalse($r['add_chamado'], 'add() não pode ser chamado para senha curta');
        $this->assertFalse($r['persistiu'], 'nada pode ser persistido para senha curta');
        $this->assertStringContainsString((string) USUARIO_SENHA_MINIMA, (string) $r['mensagem']);
    }

    public function testSenhaVaziaERejeitada(): void
    {
        $r = usuariosSenhaRodarPost(0, true);

        $this->assertNull($r['excecao']);
        $this->assertSame(400, $r['http']);
        $this->assertFalse($r['status']);
        $this->assertFalse($r['add_chamado']);
        $this->assertFalse($r['persistiu']);
    }

    public function testSenhaNoMinimoCriaEPersisteComHashCoerente(): void
    {
        $r = usuariosSenhaRodarPost(USUARIO_SENHA_MINIMA);

        $this->assertNull($r['excecao']);
        $this->assertSame(200, $r['http']);
        $this->assertTrue($r['status']);
        $this->assertTrue($r['add_chamado']);
        $this->assertTrue($r['persistiu']);
        $this->assertTrue($r['password_verify'], 'o hash gravado deve corresponder à senha validada');
    }

    public function testSemPermissaoNaoGrava(): void
    {
        $r = usuariosSenhaRodarPost(8, false, false);

        $this->assertNull($r['excecao']);
        $this->assertSame(401, $r['http']);
        $this->assertFalse($r['status']);
        $this->assertFalse($r['add_chamado']);
        $this->assertFalse($r['persistiu']);
    }
}
