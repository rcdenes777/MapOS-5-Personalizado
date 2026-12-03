<?php

require_once APPPATH . 'models/Servicos_model.php';
require_once APPPATH . 'controllers/api/v1/ServicosController.php';

/**
 * ACH-047 no serviço: `PUT /api/v1/servicos/{id}` não pode responder 200 sem a
 * linha. O Query Builder devolve true em UPDATE sem alvo e o model aceita
 * `affected_rows >= 0` (necessário para no-op), então a existência precisa ser
 * conferida pelo model antes e confirmada no readback depois.
 */
final class ApiServicoPutTest extends MaposTestCase
{
    private function preparar(): void
    {
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY, nome TEXT, descricao TEXT, preco TEXT)');
        $this->db->query("INSERT INTO servicos VALUES (1, 'Original', 'Descrição', '10.00'), (2, 'Outro', 'Preservado', '20.00')");
    }

    private function linhas(): array
    {
        return $this->db->order_by('idServicos')->get('servicos')->result_array();
    }

    private function controlador(Servicos_model $modelo, array $entrada, bool $autorizado = true): ServicosController
    {
        return new class($modelo, $entrada, $autorizado) extends ServicosController {
            public $permission;

            public function __construct(public Servicos_model $servicos_model, public array $entrada, private bool $autorizado)
            {
                $this->permission = new class($autorizado) {
                    public function __construct(private bool $autorizado)
                    {
                    }

                    public function checkPermission($permission, $acao): bool
                    {
                        return $this->autorizado;
                    }
                };
            }

            public function __destruct()
            {
            }

            public function logged_user($reGenToken = false)
            {
                return (object) ['level' => 2, 'usuario' => (object) ['idUsuarios' => 2, 'nome' => 'Teste']];
            }

            public function put($key = null, $xss_clean = null)
            {
                return $key === null ? $this->entrada : ($this->entrada[$key] ?? null);
            }

            public function response($data = null, $http_code = null, $continue = false)
            {
                throw new RuntimeException(json_encode(['code' => $http_code, 'data' => $data], JSON_THROW_ON_ERROR));
            }
        };
    }

    private function chamar(Servicos_model $modelo, int|string $id, array $entrada, bool $autorizado = true): array
    {
        $controller = $this->controlador($modelo, $entrada, $autorizado);

        try {
            $controller->index_put($id);
        } catch (RuntimeException $e) {
            return json_decode($e->getMessage(), true, flags: JSON_THROW_ON_ERROR);
        }

        $this->fail('O controller deveria responder com envelope explícito.');
    }

    private function modelo(): Servicos_model
    {
        $modelo = new Servicos_model();
        $modelo->db = $this->db;

        return $modelo;
    }

    public function testEdicaoExistenteAlteraSoOAlvo(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $resposta = $this->chamar($this->modelo(), 1, ['nome' => 'Novo', 'descricao' => 'Nova', 'preco' => '15.00']);

        $this->assertSame(200, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $this->assertSame('Serviço editado com sucesso!', $resposta['data']['message']);
        $this->assertEquals(1, $resposta['data']['result']['idServicos']);
        $this->assertSame('Novo', $resposta['data']['result']['nome']);
        $depois = $this->linhas();
        $this->assertSame($antes[1], $depois[1]);
        $this->assertNotSame($antes[0], $depois[0]);
    }

    public function testNoOpExistenteMantem200ERegistros(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $resposta = $this->chamar($this->modelo(), 1, ['nome' => 'Original', 'descricao' => 'Descrição', 'preco' => '10.00']);

        $this->assertSame(200, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $this->assertEquals('Original', $resposta['data']['result']['nome']);
        $this->assertSame($antes, $this->linhas());
    }

    public function testServicoInexistenteResponde404SemMutacao(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $resposta = $this->chamar($this->modelo(), 999, ['nome' => 'Novo', 'descricao' => 'Nova', 'preco' => '15.00']);

        $this->assertSame(404, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Serviço não encontrado.', $resposta['data']['message']);
        $this->assertSame($antes, $this->linhas());
    }

    public function testLeituraNulaAposEdicaoResponde404SemSucessoFalso(): void
    {
        $this->preparar();
        $modelo = new class($this->db) extends Servicos_model {
            private int $leituras = 0;

            public function __construct(public $db)
            {
            }

            public function getById($id)
            {
                $this->leituras++;

                return $this->leituras === 1 ? (object) ['idServicos' => 1, 'nome' => 'Original'] : null;
            }

            public function edit($table, $data, $fieldID, $ID)
            {
                return true;
            }
        };

        $resposta = $this->chamar($modelo, 1, ['nome' => 'Novo', 'descricao' => 'Nova', 'preco' => '15.00']);

        $this->assertSame(404, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Serviço não encontrado.', $resposta['data']['message']);
    }

    public function testFalhaDeGravacaoResponde500(): void
    {
        $this->preparar();
        $modelo = new class($this->db) extends Servicos_model {
            public function __construct(public $db)
            {
            }

            public function edit($table, $data, $fieldID, $ID)
            {
                return false;
            }
        };

        $resposta = $this->chamar($modelo, 1, ['nome' => 'Novo', 'descricao' => 'Nova', 'preco' => '15.00']);

        $this->assertSame(500, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
    }

    public function testGuardasDePermissaoEValidacaoPreservadas(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $this->assertSame(401, $this->chamar($this->modelo(), 1, ['nome' => 'Novo', 'preco' => '1'], false)['code']);
        $this->assertSame(400, $this->chamar($this->modelo(), '', ['nome' => 'Novo', 'preco' => '1'])['code']);
        $this->assertSame(400, $this->chamar($this->modelo(), 1, ['nome' => 'Novo'])['code']);
        $this->assertSame($antes, $this->linhas());
    }
}
