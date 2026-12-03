<?php

require_once APPPATH . 'models/Clientes_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'helpers/validation_helper.php';
require_once APPPATH . 'controllers/api/v1/ClientesController.php';

/**
 * ACH-047 no cliente: `PUT /api/v1/clientes/{id}` não pode responder 200 sem a
 * linha. O model aceita `affected_rows >= 0` (necessário para no-op), então a
 * existência é conferida antes — inclusive antes do hash de senha e da
 * revogação de tokens — e confirmada num único readback.
 */
final class ApiClientePutTest extends MaposTestCase
{
    private function preparar(): void
    {
        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, contato TEXT,
            documento TEXT, pessoa_fisica INTEGER DEFAULT 1, telefone TEXT, celular TEXT, email TEXT, rua TEXT, numero TEXT,
            complemento TEXT, bairro TEXT, cidade TEXT, estado TEXT, cep TEXT, fornecedor INTEGER, senha TEXT)');
        $this->db->query("INSERT INTO clientes (idClientes, nomeCliente, contato, documento, pessoa_fisica, telefone,
            celular, email, rua, numero, complemento, bairro, cidade, estado, cep, fornecedor, senha) VALUES
            (1, 'Cliente Um', 'Contato Um', '52998224725', 1, '1133334444', '11999990000', 'um@example.test', 'Rua A',
             '10', '', 'Centro', 'Sao Paulo', 'SP', '01001000', 0, 'hash-antigo'),
            (2, 'Cliente Dois', 'Contato Dois', '11222333000181', 0, '1155556666', '11888880000', 'dois@example.test',
             'Rua B', '20', '', 'Centro', 'Sao Paulo', 'SP', '01001001', 0, 'hash-outro')");
    }

    private function linhas(): array
    {
        return $this->db->order_by('idClientes')->get('clientes')->result_array();
    }

    /** Payload com os valores já gravados: update idêntico é no-op de verdade. */
    private function payload(): array
    {
        $cliente = $this->db->get_where('clientes', ['idClientes' => 1])->row();

        return [
            'nomeCliente' => $cliente->nomeCliente, 'contato' => $cliente->contato, 'documento' => $cliente->documento,
            'telefone' => $cliente->telefone, 'celular' => $cliente->celular, 'email' => $cliente->email,
            'rua' => $cliente->rua, 'numero' => $cliente->numero, 'complemento' => $cliente->complemento,
            'bairro' => $cliente->bairro, 'cidade' => $cliente->cidade, 'estado' => $cliente->estado,
            'cep' => $cliente->cep, 'fornecedor' => (int) $cliente->fornecedor === 1,
        ];
    }

    private function controlador(Clientes_model $modelo, array $entrada, bool $autorizado = true): ClientesController
    {
        return new class($modelo, $entrada, $autorizado) extends ClientesController {
            public $permission;

            public function __construct(public Clientes_model $clientes_model, public array $entrada, private bool $autorizado)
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

    private function chamar(Clientes_model $modelo, int|string $id, array $entrada, bool $autorizado = true): array
    {
        $controller = $this->controlador($modelo, $entrada, $autorizado);

        try {
            $controller->index_put($id);
        } catch (RuntimeException $e) {
            return json_decode($e->getMessage(), true, flags: JSON_THROW_ON_ERROR);
        }

        $this->fail('O controller deveria responder com envelope explícito.');
    }

    private function modelo(): Clientes_model
    {
        $modelo = new Clientes_model();
        $modelo->db = $this->db;

        return $modelo;
    }

    public function testEdicaoExistenteAlteraSoOAlvoENaoExpoeSenha(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $resposta = $this->chamar($this->modelo(), 1, array_replace($this->payload(), ['email' => 'novo@example.test']));

        $this->assertSame(200, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $this->assertEquals(1, $resposta['data']['result']['idClientes']);
        $this->assertSame('novo@example.test', $resposta['data']['result']['email']);
        $this->assertArrayNotHasKey('senha', $resposta['data']['result']);
        $depois = $this->linhas();
        $this->assertSame($antes[1], $depois[1]);
        $this->assertNotSame($antes[0], $depois[0]);
    }

    public function testNoOpExistenteMantem200SemRevogarToken(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $resposta = $this->chamar($this->modelo(), 1, $this->payload());

        $this->assertSame(200, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $this->assertSame('Cliente Um', $resposta['data']['result']['nomeCliente']);
        $this->assertArrayNotHasKey('senha', $resposta['data']['result']);
        $this->assertSame($antes, $this->linhas());
    }

    public function testClienteInexistenteResponde404SemMutacao(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $resposta = $this->chamar($this->modelo(), 999, $this->payload());

        $this->assertSame(404, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Cliente não encontrado.', $resposta['data']['message']);
        $this->assertSame($antes, $this->linhas());
    }

    public function testClienteInexistenteComSenhaNaoEditaNemRevoga(): void
    {
        $this->preparar();
        $antes = $this->linhas();
        $modelo = new class($this->db) extends Clientes_model {
            public int $edits = 0;

            public function __construct(public $db)
            {
            }

            public function edit($table, $data, $fieldID, $ID)
            {
                // Conta a chamada; não executa o UPDATE para não depender da
                // biblioteca de token neste ensaio. O que se prova aqui é se o
                // controller chega a editar (e revogar) um alvo inexistente.
                $this->edits++;

                return true;
            }
        };

        $resposta = $this->chamar($modelo, 999, $this->payload() + ['senha' => 'NovaSenha#123']);

        $this->assertSame(404, $resposta['code']);
        $this->assertSame(0, $modelo->edits, 'A edição (e a revogação de tokens) não pode ser chamada.');
        $this->assertSame($antes, $this->linhas());
    }

    public function testLeituraNulaAposEdicaoResponde404SemSucessoFalso(): void
    {
        $this->preparar();
        $modelo = new class($this->db) extends Clientes_model {
            private int $leituras = 0;

            public function __construct(public $db)
            {
            }

            public function getById($id)
            {
                $this->leituras++;

                return $this->leituras === 1 ? (object) ['idClientes' => 1, 'nomeCliente' => 'Cliente Um'] : null;
            }

            public function edit($table, $data, $fieldID, $ID)
            {
                return true;
            }
        };

        $resposta = $this->chamar($modelo, 1, $this->payload());

        $this->assertSame(404, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Cliente não encontrado.', $resposta['data']['message']);
    }

    public function testFalhaDeGravacaoResponde500(): void
    {
        $this->preparar();
        $modelo = new class($this->db) extends Clientes_model {
            public function __construct(public $db)
            {
            }

            public function edit($table, $data, $fieldID, $ID)
            {
                return false;
            }
        };

        $resposta = $this->chamar($modelo, 1, $this->payload());

        $this->assertSame(500, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
    }

    private function pessoaFisica(int $id): int
    {
        return (int) $this->db->select('pessoa_fisica')->get_where('clientes', ['idClientes' => $id])->row()->pessoa_fisica;
    }

    public function testCpfParaCnpjReclassificaEDocumentoPontuadoEhAceito(): void
    {
        $this->preparar();
        $outroAntes = $this->db->get_where('clientes', ['idClientes' => 2])->row_array();

        // CPF pontuado: 11 dígitos → pessoa física, formato persistido como veio.
        $resposta = $this->chamar($this->modelo(), 1, array_replace($this->payload(), ['documento' => '529.982.247-25']));

        $this->assertSame(200, $resposta['code']);
        $this->assertSame(1, $this->pessoaFisica(1));
        $this->assertSame('529.982.247-25', $resposta['data']['result']['documento'] ?? $this->db->select('documento')->get_where('clientes', ['idClientes' => 1])->row()->documento);
        $this->assertSame($outroAntes, $this->db->get_where('clientes', ['idClientes' => 2])->row_array());

        // CNPJ pontuado: 14 dígitos → pessoa jurídica.
        $resposta = $this->chamar($this->modelo(), 1, array_replace($this->payload(), ['documento' => '11.222.333/0001-81']));

        $this->assertSame(200, $resposta['code']);
        $this->assertSame(0, $this->pessoaFisica(1));
        $this->assertSame($outroAntes, $this->db->get_where('clientes', ['idClientes' => 2])->row_array());
    }

    public function testCnpjParaCpfReclassifica(): void
    {
        $this->preparar();
        $this->assertSame(0, $this->pessoaFisica(2));

        $resposta = $this->chamar($this->modelo(), 2, [
            'nomeCliente' => 'Cliente Dois', 'documento' => '111.444.777-35', 'celular' => '11888880000',
        ]);

        $this->assertSame(200, $resposta['code']);
        $this->assertSame(1, $this->pessoaFisica(2));
        $this->assertSame(1, $this->pessoaFisica(1), 'O outro cliente não pode ser reclassificado');
    }

    public function testSemDocumentoPreservaClassificacao(): void
    {
        $this->preparar();
        $payload = $this->payload();
        unset($payload['documento']);

        $resposta = $this->chamar($this->modelo(), 2, $payload);

        $this->assertSame(200, $resposta['code']);
        $this->assertSame(0, $this->pessoaFisica(2), 'Documento ausente não pode reclassificar');
    }

    public function testPermissaoEDocumentoInvalidoNaoEscrevem(): void
    {
        $this->preparar();
        $antes = $this->linhas();

        $this->assertSame(401, $this->chamar($this->modelo(), 1, $this->payload(), false)['code']);
        $invalido = $this->chamar($this->modelo(), 1, array_replace($this->payload(), ['documento' => '00000000000']));
        $this->assertSame(400, $invalido['code']);
        $this->assertSame($antes, $this->linhas());
    }
}
