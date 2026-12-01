<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class ApiServicoPutTest extends MaposTestCase
{
    private function exercitar(int $id, array $entrada): array
    {
        require_once APPPATH . 'models/Servicos_model.php';
        require_once APPPATH . 'controllers/api/v1/ServicosController.php';
        $model = new Servicos_model();
        $model->db = $this->db;
        $controller = new class($model, $entrada) extends ServicosController {
            public object $permission;
            public function __construct(public Servicos_model $servicos_model, public array $entrada)
            {
                $this->permission = new class {
                    public function checkPermission($level, $permission): bool { return true; }
                };
            }
            public function __destruct() {}
            public function logged_user() { return (object) ['level' => 2]; }
            public function put($key = null, $xss_clean = null) { return $this->entrada[$key] ?? null; }
            public function response($data = null, $http_code = null, $continue = false)
            {
                throw new ApiServicoPutResponse($http_code, $data);
            }
        };
        try {
            $controller->index_put($id);
        } catch (ApiServicoPutResponse $response) {
            return [$response->codeHttp, $response->data];
        }
        $this->fail('O controller não respondeu.');
    }

    private function preparar(): void
    {
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY, nome TEXT, descricao TEXT, preco TEXT)');
        $this->db->query("INSERT INTO servicos VALUES (1, 'Original', 'Descrição', '10.00'), (2, 'Outro', 'Preservado', '20.00')");
    }

    private function linhas(): array
    {
        return $this->db->order_by('idServicos')->get('servicos')->result_array();
    }

    public function testEdicaoExistente(): void
    {
        $this->preparar();
        $antes = $this->linhas();
        [$code, $data] = $this->exercitar(1, ['nome' => 'Novo', 'descricao' => 'Nova', 'preco' => '15.00']);
        $depois = $this->linhas();
        self::assertSame(200, $code);
        self::assertSame(true, $data['status']);
        self::assertSame('Serviço editado com sucesso!', $data['message']);
        self::assertEquals((object) ['idServicos' => 1, 'nome' => 'Novo', 'descricao' => 'Nova', 'preco' => '15.00'], $data['result']);
        self::assertSame($antes[1], $depois[1]);
        self::assertNotSame($antes[0], $depois[0]);
    }

    public function testNoOpExistente(): void
    {
        $this->preparar();
        $antes = $this->linhas();
        [$code, $data] = $this->exercitar(1, ['nome' => 'Original', 'descricao' => 'Descrição', 'preco' => '10.00']);
        self::assertSame(200, $code);
        self::assertTrue($data['status']);
        self::assertEquals((object) $antes[0], $data['result']);
        self::assertSame($antes, $this->linhas());
    }

    public function testInexistenteNaoAlteraRegistros(): void
    {
        $this->preparar();
        $antes = $this->linhas();
        [$code, $data] = $this->exercitar(999, ['nome' => 'Novo', 'descricao' => 'Nova', 'preco' => '15.00']);
        self::assertSame(404, $code);
        self::assertFalse($data['status']);
        self::assertSame('Serviço não encontrado.', $data['message']);
        self::assertSame($antes, $this->linhas());
    }
}

final class ApiServicoPutResponse extends RuntimeException
{
    public function __construct(public int $codeHttp, public array $data) { parent::__construct(); }
}
