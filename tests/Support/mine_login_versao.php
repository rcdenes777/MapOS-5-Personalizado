<?php

/** Ensaia Mine::login com a versão alterada após a leitura da credencial. */
[, $raiz] = $argv;
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');
require $raiz . '/tests/bootstrap.php';
require_once APPPATH . 'controllers/Mine.php';

function base_url()
{
    return 'http://localhost/';
}
function senhaConfere($senha, $hash)
{
    return $senha === 'sintetica' && $hash === 'hash-sintetico';
}

$db = new class() {
    public int $leituras = 0;
    public function field_exists($campo, $tabela)
    {
        return true;
    }
    public function select($campos)
    {
        return $this;
    }
    public function where($campo, $valor)
    {
        return $this;
    }
    public function limit($valor)
    {
        return $this;
    }
    public function get($tabela)
    {
        return $this;
    }
    public function row()
    {
        ++$this->leituras;
        return $this->leituras === 1
            ? (object) ['idClientes' => 1, 'nomeCliente' => 'Sintetico', 'email' => 'sintetico@example.test', 'senha' => 'hash-sintetico', 'token_versao' => 3]
            : (object) ['token_versao' => 4];
    }
};
$mine = new class() extends Mine {
    public $db;
    public $load;
    public $form_validation;
    public $input;
    public $limite_login;
    public $session;
    public $Audit_model;
    public function __construct()
    {
    }
    public function __destruct()
    {
    }
};
$mine->db = $db;
$mine->load = new class() {
    public function library($nome)
    {
    } public function model($nome)
    {
    }
};
$mine->form_validation = new class() {
    public function set_rules(...$args)
    {
    } public function run()
    {
        return true;
    }
};
$mine->input = new class() {
    public function post($campo)
    {
        return $campo === 'email' ? 'sintetico@example.test' : 'sintetica';
    } public function ip_address()
    {
        return '127.0.0.1';
    }
};
$mine->limite_login = new class() {
    public function bloqueado(...$args)
    {
        return false;
    } public function registrarSucesso(...$args)
    {
    }
};
$mine->session = new class() {
    public array $dados = [];
    public function sess_regenerate($destruir)
    {
    } public function set_userdata($dados)
    {
        $this->dados = $dados;
    }
};
$mine->Audit_model = new class() {
    public function add($dados)
    {
    }
};
ob_start();
$mine->login();
$resposta = json_decode((string) ob_get_clean(), true, flags: JSON_THROW_ON_ERROR);
echo json_encode(['ok' => $resposta['result'], 'versao' => $mine->session->dados['cliente_token_versao'], 'leituras' => $db->leituras], JSON_THROW_ON_ERROR), PHP_EOL;
