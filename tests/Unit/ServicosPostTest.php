<?php

use PHPUnit\Framework\TestCase;

require_once BASEPATH . 'libraries/Form_validation.php';
require_once BASEPATH . 'helpers/form_helper.php';
require_once APPPATH . 'models/Servicos_model.php';

if (! function_exists('get_instance')) {
    function &get_instance() { return $GLOBALS['__maposCiFalso']; }
}

class ServicosPostResponse extends Exception
{
    public function __construct(public $body, public $http) { parent::__construct(); }
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
class ServicosPostTest extends TestCase
{
    private $db;
    private $controller;
    private $oldPost;
    private $hadCi;
    private $oldCi;

    protected function setUp(): void
    {
        require_once APPPATH . 'controllers/api/v1/ServicosController.php';
        $this->oldPost = $_POST;
        $this->hadCi = array_key_exists('__maposCiFalso', $GLOBALS);
        $this->oldCi = $GLOBALS['__maposCiFalso'] ?? null;
        $ci = new stdClass();
        $ci->uri = new class { function segment($x) { return null; } };
        $ci->input = new class { function method() { return 'post'; } };
        $ci->lang = new class { function load($x) {} function line($x) { return false; } };
        $ci->load = new class { function helper($x) {} function is_loaded($x) { return 'form_validation'; } };
        $GLOBALS['__maposCiFalso'] = $ci;
        require APPPATH . 'config/form_validation.php';
        $rules = ['servicos' => $config['servicos']];
        $this->db = maposTestDatabase();
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, descricao TEXT, preco REAL)');
        $model = new Servicos_model();
        $model->db = $this->db;
        $this->controller = new class($model, $rules, $this->db) extends ServicosController {
            public $servicos_model, $permission, $load, $form_validation, $entrada, $rules, $db;
            public function __construct($model, $rules, $db) {
                $this->servicos_model = $model; $this->rules = $rules; $this->db = $db;
                $this->permission = new class { function checkPermission($level, $action) { return true; } };
                $this->load = new class($this) {
                    function __construct(public $controller) {}
                    function library($name) {
                        $_POST = $this->controller->entrada;
                        $this->controller->form_validation = new CI_Form_validation($this->controller->rules);
                        $GLOBALS['__maposCiFalso']->form_validation = $this->controller->form_validation;
                    }
                };
            }
            public function __destruct() {}
            public function logged_user() { return (object) ['level' => 1]; }
            public function post($key = null, $xss_clean = null) { return $this->entrada[$key] ?? null; }
            public function response($data = null, $http_code = null, $continue = false) { throw new ServicosPostResponse($data, $http_code); }
        };
    }

    protected function tearDown(): void
    {
        $this->db->close();
        $_POST = $this->oldPost;
        if ($this->hadCi) { $GLOBALS['__maposCiFalso'] = $this->oldCi; }
        else { unset($GLOBALS['__maposCiFalso']); }
    }

    private function post(array $input): ServicosPostResponse
    {
        $this->controller->entrada = $input;
        try { $this->controller->index_post(); }
        catch (ServicosPostResponse $response) { return $response; }
        self::fail('Controller não respondeu');
    }

    public static function casos(): array
    {
        return [
            'simples' => [[], ['nome'=>'Servico A','descricao'=>'Troca simples','preco'=>'10.00']],
            'vazia' => [[], ['nome'=>'Servico B','descricao'=>'','preco'=>'10.00']],
            'nome repetido' => [[['nome'=>'Repetido','descricao'=>'descricao anterior','preco'=>5]], ['nome'=>'Repetido','descricao'=>'descricao nova','preco'=>'10.00']],
            'controle expressao' => [[['nome'=>"descricao = 'Alvo'",'descricao'=>'controle','preco'=>5]], ['nome'=>'Novo','descricao'=>'Alvo','preco'=>'10.00']],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('casos')]
    public function testPostRetornaRegistroInserido(array $seed, array $input): void
    {
        foreach ($seed as $row) { $this->db->insert('servicos', $row); }
        $before = $this->db->get('servicos')->result_array();
        $response = $this->post($input);
        $rows = $this->db->get('servicos')->result_array();
        $new = array_values(array_filter($rows, fn($row) => ! in_array($row['idServicos'], array_column($before, 'idServicos'))));
        self::assertCount(count($before) + 1, $rows);
        self::assertCount(1, $new);
        self::assertSame($input['nome'], $new[0]['nome']);
        self::assertSame($input['descricao'], $new[0]['descricao']);
        self::assertEquals(10, $new[0]['preco']);
        self::assertSame(201, $response->http);
        self::assertTrue($response->body['status']);
        self::assertSame('Serviço adicionado com sucesso!', $response->body['message']);
        self::assertIsObject($response->body['result']);
        self::assertEquals($new[0]['idServicos'], $response->body['result']->idServicos);
    }

    public function testValidacaoRejeitaSemInserir(): void
    {
        $response = $this->post(['nome'=>'', 'descricao'=>'Descricao', 'preco'=>'10.00']);
        self::assertSame(400, $response->http);
        self::assertFalse($response->body['status']);
        self::assertNotEmpty($response->body['message']);
        self::assertSame(0, $this->db->count_all('servicos'));
    }
}
