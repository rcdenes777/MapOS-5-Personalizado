<?php

require_once APPPATH . 'models/Produtos_model.php';
require_once APPPATH . 'models/Servicos_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'helpers/status_helper.php';
require_once APPPATH . 'controllers/api/v1/ProdutosController.php';
require_once APPPATH . 'controllers/api/v1/ServicosController.php';
require_once __DIR__ . '/../Support/ApiEnvelope.php';

/**
 * ACH-035: preço e estoque nos PUTs de catálogo.
 *
 * Antes, guardas de truthiness recusavam zero e aceitavam negativos, texto e
 * frações sem validação. Aqui os dois PUTs irmãos são exercitados juntos, com
 * handler e model reais sobre SQLite de teste.
 */
final class ApiCatalogoPutValidacaoTest extends MaposTestCase
{
    private object $produtos;

    private object $servicos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db->query('CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY AUTOINCREMENT, codDeBarra TEXT, descricao TEXT,
            unidade TEXT, precoVenda TEXT, precoCompra TEXT, estoque INTEGER, estoqueMinimo INTEGER, saida INTEGER, entrada INTEGER)');
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, descricao TEXT, preco TEXT)');
        $this->db->query("INSERT INTO produtos (idProdutos, codDeBarra, descricao, unidade, precoVenda, estoque, estoqueMinimo, saida, entrada)
            VALUES (1, '789', 'Produto Um', 'UN', '10.00', 5, 1, 0, 0), (2, '790', 'Produto Dois', 'UN', '20.00', 7, 2, 0, 0)");
        $this->db->query("INSERT INTO servicos (idServicos, nome, descricao, preco) VALUES (1, 'Servico Um', 'Desc', '30.00'), (2, 'Servico Dois', 'Desc', '40.00')");

        $produtos = $this->makeInstance(Produtos_model::class);
        $produtos->db = $this->db;
        $servicos = $this->makeInstance(Servicos_model::class);
        $servicos->db = $this->db;

        $this->produtos = $this->controladorProdutos($produtos);
        $this->servicos = $this->controladorServicos($servicos);
    }

    private function controladorProdutos(Produtos_model $modelo): ProdutosController
    {
        return new class($modelo) extends ProdutosController {
            use HarnessDeCatalogo;

            public function __construct(public Produtos_model $modelo)
            {
                $this->produtos_model = $modelo;
                $this->prepararPermissao();
            }
        };
    }

    private function controladorServicos(Servicos_model $modelo): ServicosController
    {
        return new class($modelo) extends ServicosController {
            use HarnessDeCatalogo;

            public function __construct(public Servicos_model $modelo)
            {
                $this->servicos_model = $modelo;
                $this->prepararPermissao();
            }
        };
    }

    private function chamar(object $controller, int $id, array $entrada): array
    {
        $controller->entrada = $entrada;

        return ApiEnvelope::capturar(fn () => $controller->index_put($id));
    }

    private function produto(int $id = 1): array
    {
        return (array) $this->db->get_where('produtos', ['idProdutos' => $id])->row_array();
    }

    private function servico(int $id = 1): array
    {
        return (array) $this->db->get_where('servicos', ['idServicos' => $id])->row_array();
    }

    private function produtoPayload(array $extra = []): array
    {
        return array_replace([
            'descricao' => 'Produto Um', 'unidade' => 'UN', 'precoVenda' => '10.00',
            'estoque' => 5, 'estoqueMinimo' => 1,
        ], $extra);
    }

    public function testEstoqueZeroEAceitoEGravado(): void
    {
        $antes = $this->produto(2);

        $this->assertSame(200, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoque' => 0]))['code']);
        $this->assertSame(0, (int) $this->produto(1)['estoque']);

        $this->assertSame(200, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoque' => '0']))['code']);
        $this->assertSame(0, (int) $this->produto(1)['estoque']);
        $this->assertSame($antes, $this->produto(2), 'O outro produto não pode ser tocado');
    }

    public function testEstoqueInvalidoRecusa400SemEscrever(): void
    {
        $antes = $this->produto(1);

        foreach ([-1, '-1', '1.5', 'abc', true, [1], 100000000] as $invalido) {
            $resposta = $this->chamar($this->produtos, 1, $this->produtoPayload(['estoque' => $invalido]));
            $this->assertSame(400, $resposta['code'], 'Estoque inválido aceito: ' . json_encode($invalido));
            $this->assertSame($antes, $this->produto(1));
        }
    }

    public function testEstoqueMinimoOpcionalEValidado(): void
    {
        $payload = $this->produtoPayload();
        unset($payload['estoqueMinimo']);
        $this->assertSame(200, $this->chamar($this->produtos, 1, $payload)['code']);
        $this->assertSame(0, (int) $this->produto(1)['estoqueMinimo']);

        $this->assertSame(400, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoqueMinimo' => '-2']))['code']);
        $this->assertSame(400, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoqueMinimo' => '2.5']))['code']);
        $this->assertSame(200, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoqueMinimo' => '0']))['code']);
    }

    public function testPrecoProdutoZeroEFormatosValidos(): void
    {
        foreach (['0' => '0.00', '0.00' => '0.00', '10' => '10.00', '10.5' => '10.50', '1,234.56' => '1234.56', '99999999.99' => '99999999.99'] as $entrada => $esperado) {
            $resposta = $this->chamar($this->produtos, 1, $this->produtoPayload(['precoVenda' => (string) $entrada]));
            $this->assertSame(200, $resposta['code'], 'Preço válido recusado: ' . $entrada);
            $this->assertSame($esperado, $this->produto(1)['precoVenda'], 'Preço gravado diferente para ' . $entrada);
        }
    }

    public function testPrecoProdutoInvalidoRecusa400SemEscrever(): void
    {
        $antes = $this->produto(1);

        foreach (['-1', 'abc', '1234,56', '1,5', '100000000', '10.555', '', true, [10]] as $invalido) {
            $resposta = $this->chamar($this->produtos, 1, $this->produtoPayload(['precoVenda' => $invalido]));
            $this->assertSame(400, $resposta['code'], 'Preço inválido aceito: ' . json_encode($invalido));
            $this->assertSame($antes, $this->produto(1));
        }
    }

    public function testServicoPrecoZeroEValidoEInvalido(): void
    {
        $this->assertSame(200, $this->chamar($this->servicos, 1, ['nome' => 'Servico Um', 'preco' => '0'])['code']);
        $this->assertSame('0.00', $this->servico(1)['preco']);

        $this->assertSame(200, $this->chamar($this->servicos, 1, ['nome' => 'Servico Um', 'preco' => '1,234.56'])['code']);
        $this->assertSame('1234.56', $this->servico(1)['preco']);

        $antes = $this->servico(1);
        foreach (['-5', 'abc', '12,34', '100000000'] as $invalido) {
            $this->assertSame(400, $this->chamar($this->servicos, 1, ['nome' => 'Servico Um', 'preco' => $invalido])['code']);
            $this->assertSame($antes, $this->servico(1));
        }
        $this->assertSame(400, $this->chamar($this->servicos, 1, ['nome' => 'Servico Um'])['code']);
    }

    public function testGuardasDePermissaoEExistenciaPreservadas(): void
    {
        $this->produtos->permission->pode = false;
        $this->assertSame(401, $this->chamar($this->produtos, 1, $this->produtoPayload())['code']);
        $this->produtos->permission->pode = true;

        $antes = $this->produto(1);
        $this->assertSame(404, $this->chamar($this->produtos, 999, $this->produtoPayload())['code']);
        $this->assertSame($antes, $this->produto(1));
        $this->assertSame(404, $this->chamar($this->servicos, 999, ['nome' => 'X', 'preco' => '1'])['code']);

        $this->assertSame(400, $this->chamar($this->produtos, 0, $this->produtoPayload())['code']);
    }
}

/** Comportamento comum dos dois controllers de catálogo no ensaio. */
trait HarnessDeCatalogo
{
    public $produtos_model;

    public $servicos_model;

    public $permission;

    public array $entrada = [];

    public function prepararPermissao(): void
    {
        $this->permission = new class() {
            public bool $pode = true;

            public function checkPermission($permission, $acao): bool
            {
                return $this->pode;
            }
        };
    }

    public function __destruct()
    {
    }

    public function logged_user($reGenToken = false)
    {
        return (object) ['level' => 1, 'usuario' => (object) ['idUsuarios' => 1, 'nome' => 'Teste']];
    }

    public function put($key = null, $xss_clean = null)
    {
        return $key === null ? $this->entrada : ($this->entrada[$key] ?? null);
    }

    public function response($data = null, $http_code = null, $continue = false)
    {
        throw new ApiEnvelope((int) $http_code, (array) $data);
    }
}
