<?php

require_once APPPATH . 'models/Usuarios_model.php';
require_once APPPATH . 'models/Permissoes_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'controllers/api/v1/UsuariosController.php';

if (! function_exists('validation_errors')) {
    // O controller chama validation_errors() do helper de formulário; aqui a
    // validação é um seam e a mensagem só precisa existir.
    function validation_errors()
    {
        return 'Erro de validação sintético.';
    }
}

/**
 * ACH-048: o POST /api/v1/usuarios precisa responder envelope explícito também
 * quando o model não grava a linha. Executa o handler real sobre SQLite; sem
 * isso, um `add()` falso terminava o método sem resposta.
 */
final class ApiUsuariosCadastroTest extends MaposTestCase
{
    private object $controller;

    private mixed $chaveAnterior;

    private array $postAnterior = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->postAnterior = $_POST;
        $this->chaveAnterior = $_ENV['APP_ENCRYPTION_KEY'] ?? null;
        $_ENV['APP_ENCRYPTION_KEY'] ??= 'chave-de-teste';

        $this->db->query('CREATE TABLE permissoes (idPermissao INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, situacao INTEGER, permissoes TEXT)');
        $this->db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, rg TEXT, cpf TEXT, cep TEXT,
            rua TEXT, numero TEXT, bairro TEXT, cidade TEXT, estado TEXT, email TEXT, senha TEXT, telefone TEXT, celular TEXT,
            dataCadastro TEXT, dataExpiracao TEXT, situacao INTEGER, permissoes_id INTEGER, url_image_user TEXT)');
        $this->db->query("INSERT INTO permissoes (idPermissao, nome, situacao, permissoes) VALUES (1, 'Administrador', 1, 'a:0:{}'), (2, 'Inativo', 0, 'a:0:{}')");

        $usuarios = new Usuarios_model();
        $usuarios->db = $this->db;
        $permissoes = new Permissoes_model();
        $permissoes->db = $this->db;

        $this->controller = new class($usuarios, $permissoes, $this->db) extends UsuariosController {
            public $usuarios_model;

            public $permissoes_model;

            public $permission;

            public $load;

            public $form_validation;

            public $db;

            public array $entrada = [];

            public bool $validacaoOk = true;

            public int $nivel = PERMISSAO_ADMIN;

            public int $idUsuario = 2;

            public function __construct($usuarios, $permissoes, $db)
            {
                $this->usuarios_model = $usuarios;
                $this->permissoes_model = $permissoes;
                $this->db = $db;
                $this->permission = new class() {
                    public bool $pode = true;

                    public function checkPermission($permissao, $acao): bool
                    {
                        return $this->pode;
                    }
                };
                $this->load = new class() {
                    public function __call($nome, $args)
                    {
                        return null;
                    }
                };
                $this->form_validation = new class($this) {
                    public function __construct(private object $dono)
                    {
                    }

                    public function run($grupo)
                    {
                        return $this->dono->validacaoOk;
                    }
                };
            }

            public function __destruct()
            {
            }

            public function response($data = null, $http_code = null, $continue = false)
            {
                throw new RuntimeException(json_encode(['code' => $http_code, 'data' => $data], JSON_THROW_ON_ERROR));
            }

            public function logged_user($reGenToken = false)
            {
                return (object) ['level' => $this->nivel, 'usuario' => (object) ['idUsuarios' => $this->idUsuario, 'nome' => 'Teste']];
            }

            public function post($key = null, $xss_clean = null)
            {
                return $key === null ? $this->entrada : ($this->entrada[$key] ?? null);
            }
        };
    }

    protected function tearDown(): void
    {
        // O handler reescreve $_POST a partir do corpo da requisição.
        $_POST = $this->postAnterior;
        if ($this->chaveAnterior === null) {
            unset($_ENV['APP_ENCRYPTION_KEY']);
        }
        parent::tearDown();
    }

    private function chamar(array $entrada = []): array
    {
        $this->controller->entrada = $entrada + $this->payload();

        try {
            $this->controller->index_post();
        } catch (RuntimeException $e) {
            return json_decode($e->getMessage(), true, flags: JSON_THROW_ON_ERROR);
        }

        $this->fail('O controller deveria responder com envelope explícito.');
    }

    private function payload(): array
    {
        return [
            'nome' => 'Operador Sintetico', 'email' => 'operador@example.test', 'senha' => 'SenhaForte#123',
            'permissoes_id' => '1', 'situacao' => '1', 'dataExpiracao' => '2030-01-01',
        ];
    }

    public function testSenhaCurtaOuNaoStringNaoGrava(): void
    {
        foreach ([str_repeat('a', 7), ' ' . str_repeat('a', 7) . ' ', str_repeat('é', 7), [], null] as $senha) {
            $resposta = $this->chamar(['senha' => $senha]);
            $this->assertSame(400, $resposta['code']);
            $this->assertFalse($resposta['data']['status']);
            $this->assertSame(0, (int) $this->db->count_all('usuarios'));
        }
    }

    public function testSenhaMultibyteNoMinimoEPreservadaNoHash(): void
    {
        $senha = ' ' . str_repeat('é', 8) . ' ';
        $resposta = $this->chamar(['senha' => $senha]);

        $this->assertSame(200, $resposta['code']);
        $linha = $this->db->get('usuarios')->row();
        $this->assertTrue(password_verify($senha, $linha->senha));
        $this->assertArrayNotHasKey('senha', $resposta['data']['result']);
    }

    public function testFalhaAoGravarResponde500SemCadastro(): void
    {
        $this->controller->usuarios_model = new class($this->db) extends Usuarios_model {
            public function __construct(public $db)
            {
            }

            public function add($table, $data)
            {
                return false;
            }
        };

        $resposta = $this->chamar();

        $this->assertSame(500, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Não foi possível adicionar o Usuário.', $resposta['data']['message']);
        $this->assertSame(0, (int) $this->db->count_all('usuarios'));
    }

    public function testGrupoAtivoNaoDelegavelResponde403SemEscrita(): void
    {
        // Operador não-admin no grupo 5, que só vê clientes; alvo no grupo 3,
        // que exclui clientes: o alvo tem código que o operador não possui.
        $this->db->query("INSERT INTO permissoes (idPermissao, nome, situacao, permissoes) VALUES (5, 'Operador', 1, '{\"vCliente\":true}'), (3, 'Alvo', 1, '{\"dCliente\":true}')");
        $this->controller->nivel = 5;
        $this->controller->idUsuario = 2;

        $resposta = $this->chamar(['permissoes_id' => '3']);

        $this->assertSame(403, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame(0, (int) $this->db->count_all('usuarios'));
    }

    public function testCadastroValidoPersisteSenhaComHashENaoExpoeSegredo(): void
    {
        $resposta = $this->chamar();

        $this->assertSame(200, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $linha = $this->db->where('email', 'operador@example.test')->get('usuarios')->row();
        $this->assertNotNull($linha);
        $this->assertTrue(password_verify('SenhaForte#123', $linha->senha));
        $this->assertNotSame('SenhaForte#123', $linha->senha);
        $this->assertEquals($linha->idUsuarios, $resposta['data']['result']['idUsuarios']);
        $this->assertArrayNotHasKey('senha', $resposta['data']['result']);
        $this->assertStringNotContainsString('SenhaForte#123', json_encode($resposta['data'], JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($linha->senha, json_encode($resposta['data'], JSON_THROW_ON_ERROR));
    }

    public function testSemPermissaoDeCadastroNaoEscreve(): void
    {
        $this->controller->permission->pode = false;

        try {
            $resposta = $this->chamar();
        } finally {
            $this->controller->permission->pode = true;
        }

        $this->assertSame(401, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame(0, (int) $this->db->count_all('usuarios'));
    }

    public function testGrupoInativoOuValidacaoInvalidaNaoEscrevem(): void
    {
        $inativo = $this->chamar(['permissoes_id' => '2']);
        $this->assertSame(400, $inativo['code']);
        $this->assertFalse($inativo['data']['status']);

        $this->controller->validacaoOk = false;

        try {
            $invalido = $this->chamar();
        } finally {
            $this->controller->validacaoOk = true;
        }

        $this->assertSame(400, $invalido['code']);
        $this->assertSame(0, (int) $this->db->count_all('usuarios'));
    }
}
