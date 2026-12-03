<?php

/**
 * Executa `Mine::clienteLogado()` num processo próprio, com sessão e banco
 * sintéticos, e imprime JSON: {aceito, id} ou {redirect}. `redirect()` local
 * vira registrador, sem depender de outro teste do mesmo processo.
 *
 * Uso: php mine_guard.php <raiz> <cenario>
 *   cenarios: valida | versao-divergente | cliente-removido | sessao-sem-versao | sem-coluna
 */

[, $raiz, $cenario] = $argv;

// Saída só com o JSON e sessão "ativa" (no CLI session_id() é vazio).
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
if (session_id() === '') {
    session_id('synthetic-mine-guard');
}

require $raiz . '/tests/bootstrap.php';
require_once APPPATH . 'controllers/Mine.php';

if (! function_exists('redirect')) {
    function redirect(string $uri)
    {
        throw new RuntimeException('redirect:' . $uri);
    }
}

$db = maposTestDatabase();
$db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, email TEXT,
    senha TEXT, token_versao INTEGER DEFAULT 0)');
$db->query("INSERT INTO clientes (idClientes, nomeCliente, email, senha, token_versao) VALUES
    (1, 'Cliente Um', 'um@example.test', 'hash-antigo', 0),
    (2, 'Cliente Dois', 'dois@example.test', 'hash-outro', 0)");

$sessao = ['conectado' => true, 'cliente_id' => 1, 'nome' => 'Cliente Um', 'email' => 'um@example.test',
    'isCliente' => true, 'cliente_token_versao' => 0];

if ($cenario === 'versao-divergente') {
    $db->where('idClientes', 1)->update('clientes', ['token_versao' => 1]);
}
if ($cenario === 'cliente-removido') {
    $db->where('idClientes', 1)->delete('clientes');
}
if ($cenario === 'sessao-sem-versao') {
    unset($sessao['cliente_token_versao']);
}
if ($cenario === 'sem-coluna' || $cenario === 'sem-coluna-removido') {
    $db->query('ALTER TABLE clientes DROP COLUMN token_versao');
    unset($sessao['cliente_token_versao']);
}
if ($cenario === 'sem-coluna-removido') {
    $db->where('idClientes', 1)->delete('clientes');
}
if ($cenario === 'versao-nula') {
    $db->where('idClientes', 1)->update('clientes', ['token_versao' => null]);
}
if ($cenario === 'db-incompleto') {
    $db = new stdClass();
}

$controlador = new class($db, $sessao) extends Mine {
    public $db;

    public $session;

    public function __construct($db, array &$sessao)
    {
        $this->db = $db;
        $this->session = new class($sessao) {
            public function __construct(private array &$dados)
            {
            }

            public function userdata($chave = null)
            {
                return $chave === null ? $this->dados : ($this->dados[$chave] ?? null);
            }

            public function unset_userdata($chaves): void
            {
                foreach ((array) $chaves as $chave) {
                    unset($this->dados[$chave]);
                }
            }

            public function sess_regenerate($destruir = false): void
            {
            }

            public function set_flashdata($chave, $valor): void
            {
            }
        };
    }

    public function __destruct()
    {
    }
};

$resultado = ['aceito' => false, 'id' => null, 'redirect' => null, 'sessao' => null];
try {
    $id = (new ReflectionMethod(Mine::class, 'clienteLogado'))->invoke($controlador);
    $resultado = ['aceito' => true, 'id' => $id, 'redirect' => null, 'sessao' => $controlador->session->userdata()];
} catch (RuntimeException $e) {
    $resultado['redirect'] = $e->getMessage();
    $resultado['sessao'] = $controlador->session->userdata();
} catch (Error $e) {
    $resultado['erro_db'] = true;
}

echo json_encode($resultado, JSON_THROW_ON_ERROR), PHP_EOL;
