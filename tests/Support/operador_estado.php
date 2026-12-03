<?php

/**
 * Executa `logged_user()` real num processo próprio, com token emitido pela
 * Authorization_Token, banco SQLite sintético e seams mínimos de framework.
 *
 * Uso: php operador_estado.php <raiz-do-projeto> <modo>
 *   modo: ok | grupo-inativo | exige-2fa | exige-2fa-ativado
 *
 * Imprime JSON: {aceito, code, message, alterou, revogou}.
 */

[, $raiz, $modo] = $argv;

// A saída precisa ser só o JSON do resultado.
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', getenv('MAPOS_ERROS') ? '1' : '0');

require $raiz . '/tests/bootstrap.php';
require_once APPPATH . 'libraries/Refresh_token.php';
require_once APPPATH . 'libraries/Authorization_Token.php';
require_once APPPATH . 'models/Usuarios_model.php';
require_once APPPATH . 'models/Mapos_model.php';
require_once APPPATH . 'controllers/api/v1/OsController.php';
require_once __DIR__ . '/ApiEnvelope.php';

$chave = 'chave-de-teste-com-mais-de-32-caracteres!!';
$vazio = tempnam(sys_get_temp_dir(), 'mapos-operador-');
@unlink($vazio); // tempnam cria o arquivo; o SQLite quer o caminho livre
$arquivo = $vazio . '.sqlite';
$db = DB([
    'dsn' => '', 'hostname' => '', 'username' => '', 'password' => '',
    'database' => $arquivo, 'dbdriver' => 'sqlite3', 'dbprefix' => '',
    'pconnect' => false, 'db_debug' => false, 'cache_on' => false, 'cachedir' => '',
    'char_set' => '', 'dbcollat' => '', 'swap_pre' => '', 'encrypt' => false,
    'compress' => false, 'stricton' => false, 'failover' => [], 'port' => '',
]);

if (! function_exists('get_instance')) {
    // O logged_user real busca a instância do framework para o config de JWT.
    function &get_instance()
    {
        static $instancia = null;
        if ($instancia === null) {
            $instancia = new class() {
                public $load;

                public function __construct()
                {
                    $this->load = new class() {
                        public function config($nome)
                        {
                            return null;
                        }
                    };
                }
            };
        }

        return $instancia;
    }
}

$db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, rg TEXT, cpf TEXT,
    cep TEXT, rua TEXT, numero TEXT, bairro TEXT, cidade TEXT, estado TEXT, email TEXT, senha TEXT, situacao INTEGER DEFAULT 1,
    permissoes_id INTEGER, dataExpiracao TEXT NULL, token_versao INTEGER DEFAULT 0, totp_ativado_em TEXT NULL, telefone TEXT, celular TEXT,
    dataCadastro TEXT, url_image_user TEXT)');
$db->query('CREATE TABLE api_refresh_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario_id INTEGER NOT NULL,
    familia CHAR(32) NOT NULL, token_hash CHAR(64) NOT NULL, criado_em DATETIME NOT NULL, expira_em DATETIME NOT NULL,
    usado_em DATETIME NULL, revogado_em DATETIME NULL, ip VARCHAR(45) NULL, user_agent VARCHAR(255) NULL)');

$expira = '2030-01-01 00:00:00';
$situacao = 1;
$db->query("INSERT INTO usuarios (idUsuarios, nome, email, situacao, permissoes_id, dataExpiracao, token_versao)
    VALUES (1, 'Operador Sintetico', 'operador@example.test', {$situacao}, 2, '{$expira}', 0)");

$db->query("CREATE TABLE permissoes (idPermissao INTEGER PRIMARY KEY, nome TEXT, permissoes TEXT, situacao INTEGER DEFAULT 1, exigir_2fa INTEGER DEFAULT 0)");
$grupoInativo = $modo === 'grupo-inativo' ? 0 : 1;
$exige2fa = in_array($modo, ['exige-2fa', 'exige-2fa-ativado'], true) ? 1 : 0;
$db->query("INSERT INTO permissoes (idPermissao, nome, permissoes, situacao, exigir_2fa) VALUES (2, 'Operador', '{}', {$grupoInativo}, {$exige2fa})");
if ($modo === 'exige-2fa-ativado') {
    $db->query("UPDATE usuarios SET totp_ativado_em = '2026-12-01 00:00:00' WHERE idUsuarios = 1");
}

$familia = str_repeat('a', 32);
$db->query("INSERT INTO api_refresh_tokens (usuario_id, familia, token_hash, criado_em, expira_em)
    VALUES (1, '{$familia}', '" . str_repeat('b', 64) . "', '2026-12-01 00:00:00', '2030-01-01 00:00:00')");

$autenticacao = (new ReflectionClass(Authorization_Token::class))->newInstanceWithoutConstructor();
foreach (['token_key' => $chave, 'token_algorithm' => 'HS256', 'token_header' => 'Authorization', 'token_expire_time' => 3600] as $campo => $valor) {
    (new ReflectionProperty(Authorization_Token::class, $campo))->setValue($autenticacao, $valor);
}
(new ReflectionProperty(Authorization_Token::class, 'CI'))->setValue($autenticacao, (object) [
    'db' => $db,
    'input' => new class() {
        public function request_headers(): array
        {
            return ['Authorization' => 'Bearer x'];
        }
    },
]);

$token = $autenticacao->generateToken(['uid' => 1, 'type' => 'user', 'tv' => 0, 'sid' => $familia, 'nome' => 'Operador Sintetico']);
$_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;

$usuarios = (new ReflectionClass(Usuarios_model::class))->newInstanceWithoutConstructor();
$usuarios->db = $db;
$mapos = (new ReflectionClass(Mapos_model::class))->newInstanceWithoutConstructor();
$mapos->db = $db;
$renovacao = new Refresh_token(['db' => $db]);

$controlador = new class($db, $autenticacao, $renovacao, $usuarios, $mapos) extends OsController {
    public $db;

    public $CI;

    public $user;

    public $input;

    public $config;

    public $load;

    public $authorization_token;

    public $refresh_token;

    public $Usuarios_model;

    public $Mapos_model;

    public $permission;

    public function __construct($db, $autenticacao, $renovacao, $usuarios, $mapos)
    {
        $this->db = $db;
        $this->input = new class() {
            public function request_headers(): array
            {
                return ['Authorization' => $_SERVER['HTTP_AUTHORIZATION'] ?? ''];
            }
        };
        $this->config = new class() {
            public function item($chave)
            {
                return $chave === 'token_header' ? 'Authorization' : null;
            }
        };
        $this->load = new class() {
            public function library($nome, $config = null)
            {
                return null;
            }

            public function model($nome)
            {
                return null;
            }
        };
        $this->authorization_token = $autenticacao;
        $this->refresh_token = $renovacao;
        $this->Usuarios_model = $usuarios;
        $this->Mapos_model = $mapos;
    }

    public function __destruct()
    {
    }

    public function response($data = null, $http_code = null, $continue = false)
    {
        throw new ApiEnvelope((int) $http_code, (array) $data);
    }
};

$antes = (array) $db->get_where('usuarios', ['idUsuarios' => 1])->row_array();
$familiasAntes = (array) $db->select('id, familia, revogado_em')->get('api_refresh_tokens')->result_array();

$resultado = ['aceito' => false, 'code' => 0, 'message' => ''];
try {
    $usuario = $controlador->logged_user();
    $resultado = ['aceito' => true, 'code' => 200, 'message' => '', 'usuario' => (int) $usuario->usuario->idUsuarios, 'level' => (int) $usuario->level];
} catch (ApiEnvelope $resposta) {
    $resultado = ['aceito' => false, 'code' => $resposta->codigoHttp, 'message' => $resposta->dados['message'] ?? '',
        'setup' => $resposta->dados['two_factor_setup_required'] ?? null];
}

$resultado['alterou'] = $antes !== (array) $db->get_where('usuarios', ['idUsuarios' => 1])->row_array();
// Revogação é UPDATE de revogado_em; contar linhas não provaria nada.
$resultado['revogou'] = $familiasAntes !== (array) $db->select('id, familia, revogado_em')->get('api_refresh_tokens')->result_array();

echo json_encode($resultado, JSON_THROW_ON_ERROR), PHP_EOL;

@unlink($arquivo);
