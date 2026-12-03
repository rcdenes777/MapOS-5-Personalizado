<?php

require_once APPPATH . 'models/Produtos_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'controllers/api/v1/ProdutosController.php';

final class ApiProdutosCustosTest extends MaposTestCase
{
    private function produtos(): void
    {
        $this->db->query('CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY, descricao TEXT, unidade TEXT, precoCompra REAL, precoVenda REAL,
            codDeBarra TEXT, estoque INTEGER, estoqueMinimo INTEGER, entrada INTEGER, saida INTEGER)');
        $this->db->query("INSERT INTO produtos (idProdutos, descricao, unidade, precoCompra, precoVenda, estoque) VALUES (1, 'Tela', 'UNID', 57.43, 100, 10)");
    }

    private function controlador(Produtos_model $model): ProdutosController
    {
        return new class($model) extends ProdutosController {
            public array $entrada = [];
            public object $permission;

            public function __construct(public Produtos_model $produtos_model)
            {
                $this->permission = new class() {
                    public bool $leitura = false;
                    public bool $edicao = false;
                    public bool $negarEdicao = false;

                    public function checkPermission($grupo, $acao): bool
                    {
                        return match ($acao) {
                            'vCustoInterno' => $this->leitura,
                            'eCustoInterno' => $this->edicao,
                            'eProduto' => ! $this->negarEdicao,
                            default => true,
                        };
                    }
                };
            }

            public function __destruct()
            {
            }

            public function logged_user()
            {
                return (object) ['level' => 2];
            }

            public function response($data = null, $http_code = null, $continue = false)
            {
                throw new RuntimeException(json_encode(['code' => $http_code, 'data' => $data], JSON_THROW_ON_ERROR));
            }

            public function put($key = null, $xss_clean = null)
            {
                return $key === null ? $this->entrada : ($this->entrada[$key] ?? null);
            }
        };
    }

    private function chamar($controller, string $metodo, $id): array
    {
        try {
            $controller->$metodo($id);
        } catch (RuntimeException $e) {
            return json_decode($e->getMessage(), true, flags: JSON_THROW_ON_ERROR);
        }

        $this->fail('O controller deveria responder.');
    }

    private function payload(): array
    {
        return ['descricao' => 'Tela nova', 'unidade' => 'UNID', 'precoVenda' => '110.00', 'estoque' => '10'];
    }

    public function testExclusaoDaApiProtegeItensDeOrcamentoNegociado(): void
    {
        foreach ([['api/v1/ProdutosController.php', "trifaseCatalogoExcluirProtegido(\$this->db, 'produto', (int) \$id, \$excluir)"], ['api/v1/ServicosController.php', "trifaseCatalogoExcluirProtegido(\$this->db, 'servico', (int) \$id, \$excluir)"]] as [$arquivo, $chamada]) {
            $codigo = (string) file_get_contents(APPPATH . 'controllers/' . $arquivo);
            $this->assertStringContainsString($chamada, $codigo, $arquivo . ' executa a exclusão sob a proteção.');
        }
    }

    public function testConsultaEEdicaoDaApiExigemPermissoesIndependentesDeCusto(): void
    {
        $this->produtos();

        $model = new Produtos_model();
        $model->db = $this->db;
        $controller = $this->controlador($model);

        $resposta = $this->chamar($controller, 'index_get', 1);
        $this->assertSame(200, $resposta['code']);
        $this->assertEquals(100, $resposta['data']['result']['precoVenda']);
        $this->assertArrayNotHasKey('precoCompra', $resposta['data']['result']);

        $controller->entrada = ['descricao' => 'Tela nova', 'unidade' => 'UNID', 'precoVenda' => '110.00', 'estoque' => '10'];
        $resposta = $this->chamar($controller, 'index_put', 1);
        $this->assertSame(200, $resposta['code']);
        $this->assertEquals(110, $resposta['data']['result']['precoVenda']);
        $this->assertArrayNotHasKey('precoCompra', $resposta['data']['result']);
        $this->assertEquals(57.43, $model->getById(1)->precoCompra);

        $controller->entrada['precoCompra'] = '62.00';
        foreach ([[false, false], [false, true], [true, false]] as [$leitura, $edicao]) {
            $controller->permission->leitura = $leitura;
            $controller->permission->edicao = $edicao;
            $this->assertSame(403, $this->chamar($controller, 'index_put', 1)['code']);
            $this->assertEquals(57.43, $model->getById(1)->precoCompra);
        }

        $controller->permission->leitura = true;
        $controller->permission->edicao = true;
        $resposta = $this->chamar($controller, 'index_put', 1);
        $this->assertSame(200, $resposta['code']);
        $this->assertEquals(62, $resposta['data']['result']['precoCompra']);
        $this->assertEquals(62, $model->getById(1)->precoCompra);
    }

    public function testPutDeProdutoInexistenteResponde404SemAlterarCatalogo(): void
    {
        $this->produtos();

        $model = new Produtos_model();
        $model->db = $this->db;
        $controller = $this->controlador($model);
        $controller->entrada = $this->payload();
        $antes = $this->db->get('produtos')->result_array();

        $resposta = $this->chamar($controller, 'index_put', 999);

        $this->assertSame(404, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Produto não encontrado', $resposta['data']['message']);
        $this->assertSame($antes, $this->db->get('produtos')->result_array());
        $this->assertSame(1, (int) $this->db->count_all('produtos'));
    }

    public function testLeituraNulaAposEdicaoResponde404Controlado(): void
    {
        $this->produtos();

        $model = new class() extends Produtos_model {
            public int $leituras = 0;

            public function getById($id)
            {
                $this->leituras++;

                return $this->leituras === 1 ? (object) ['idProdutos' => 1, 'descricao' => 'Tela'] : null;
            }

            public function edit($table, $data, $fieldID, $ID)
            {
                return true;
            }
        };
        $model->db = $this->db;
        $controller = $this->controlador($model);
        $controller->entrada = $this->payload();

        $resposta = $this->chamar($controller, 'index_put', 1);

        $this->assertSame(404, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Produto não encontrado', $resposta['data']['message']);
    }

    public function testPutMantemGuardasDeEstoquePermissaoEValidacao(): void
    {
        $this->produtos();

        $model = new Produtos_model();
        $model->db = $this->db;
        $controller = $this->controlador($model);
        $controller->entrada = $this->payload();
        $antes = $this->db->get('produtos')->result_array();

        $controller->permission->negarEdicao = true;
        $this->assertSame(401, $this->chamar($controller, 'index_put', 1)['code']);
        $controller->permission->negarEdicao = false;

        $this->assertSame(400, $this->chamar($controller, 'index_put', '')['code']);

        $faltando = $this->payload();
        unset($faltando['unidade']);
        $controller->entrada = $faltando;
        $this->assertSame(400, $this->chamar($controller, 'index_put', 1)['code']);

        $controller->entrada = $this->payload();
        $_ENV['TRIFASE_ESTOQUE_ENABLED'] = 'true';
        try {
            $this->assertSame(403, $this->chamar($controller, 'index_put', 1)['code']);
        } finally {
            unset($_ENV['TRIFASE_ESTOQUE_ENABLED']);
        }

        $this->assertSame($antes, $this->db->get('produtos')->result_array());
    }
}
