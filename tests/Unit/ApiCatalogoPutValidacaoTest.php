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
                $this->db = $modelo->db;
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
                $this->db = $modelo->db;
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

    public function testPrecoNumericoZeroEFloatNoPut(): void
    {
        $this->assertSame(200, $this->chamar($this->produtos, 1, $this->produtoPayload(['precoVenda' => 0]))['code']);
        $this->assertSame('0.00', $this->produto(1)['precoVenda']);

        $this->assertSame(200, $this->chamar($this->produtos, 1, $this->produtoPayload(['precoVenda' => 10.5]))['code']);
        $this->assertSame('10.50', $this->produto(1)['precoVenda']);

        $this->assertSame(400, $this->chamar($this->produtos, 1, $this->produtoPayload(['precoVenda' => 10.555]))['code']);
        $this->assertSame(400, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoque' => 99999999.0]))['code']);
        $this->assertSame(200, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoque' => 99999999]))['code']);
        $this->assertSame(99999999, (int) $this->produto(1)['estoque']);
        $this->assertSame(400, $this->chamar($this->produtos, 1, $this->produtoPayload(['estoque' => 100000000]))['code']);
    }

    public function testMoedaEEspacosInternosSaoRejeitados(): void
    {
        $antes = $this->produto(1);

        foreach (['1 2', '1R$2', '1 R$ 2', "10\u{00A0}50"] as $entrada) {
            $this->assertSame(400, $this->chamar($this->produtos, 1, $this->produtoPayload(['precoVenda' => $entrada]))['code'], 'Formato malformado aceito: ' . $entrada);
        }
        $this->assertSame($antes, $this->produto(1), 'Rejeições não podem alterar o produto');

        foreach (['R$ 1,234.56 ' => '1234.56', 'R$1,234.56' => '1234.56', ' 10.50 ' => '10.50'] as $entrada => $esperado) {
            $this->assertSame(200, $this->chamar($this->produtos, 1, $this->produtoPayload(['precoVenda' => $entrada]))['code'], 'Prefixo/periféricos válidos recusados: ' . $entrada);
            $this->assertSame($esperado, $this->produto(1)['precoVenda']);
        }
    }

    public function testPostDeServicoValidaPreco(): void
    {
        $antes = (int) $this->db->count_all('servicos');

        $this->assertSame(400, $this->chamarServicoPost(['nome' => 'Novo', 'preco' => 'abc', 'descricao' => 'Sintetica'])['code']);
        $this->assertSame(400, $this->chamarServicoPost(['nome' => 'Novo', 'preco' => '-1', 'descricao' => 'Sintetica'])['code']);
        $this->assertSame(400, $this->chamarServicoPost(['nome' => 'Novo', 'preco' => true, 'descricao' => 'Sintetica'])['code']);
        $this->assertSame(400, $this->chamarServicoPost(['nome' => 'Novo', 'preco' => [1], 'descricao' => 'Sintetica'])['code']);
        $this->assertSame($antes, (int) $this->db->count_all('servicos'), 'Preço inválido não pode inserir');

        $resposta = $this->chamarServicoPost(['nome' => 'Servico Novo', 'preco' => '0', 'descricao' => 'Descricao sintetica unica']);
        $this->assertSame(201, $resposta['code']);
        $this->assertSame($antes + 1, (int) $this->db->count_all('servicos'));
    }

    public function testPostDeProdutoValidaEstoqueEPreco(): void
    {
        $antes = (int) $this->db->count_all('produtos');

        $this->assertSame(400, $this->chamarProdutoPost($this->produtoPayload(['precoVenda' => 'x']))['code']);
        $this->assertSame(400, $this->chamarProdutoPost($this->produtoPayload(['estoque' => '1.5']))['code']);
        $this->assertSame($antes, (int) $this->db->count_all('produtos'));

        $resposta = $this->chamarProdutoPost($this->produtoPayload(['estoque' => 0, 'precoVenda' => '0']));
        $this->assertSame(201, $resposta['code']);
        $this->assertSame($antes + 1, (int) $this->db->count_all('produtos'));
    }

    private function chamarProdutoPost(array $entrada): array
    {
        $this->produtos->entrada = $entrada;

        return ApiEnvelope::capturar(fn () => $this->produtos->index_post());
    }

    private function chamarServicoPost(array $entrada): array
    {
        $this->servicos->entrada = $entrada;

        return ApiEnvelope::capturar(fn () => $this->servicos->index_post());
    }

    public function testPostDeProdutoSemCodigoDeBarrasGravaVazio(): void
    {
        $antes = (int) $this->db->count_all('produtos');

        $semCodigo = $this->produtoPayload(['estoque' => 0, 'precoVenda' => '0']);
        unset($semCodigo['codDeBarra']);

        $resposta = $this->chamarProdutoPost($semCodigo);

        $this->assertSame(201, $resposta['code']);
        $this->assertSame($antes + 1, (int) $this->db->count_all('produtos'));
        $linha = $this->db->order_by('idProdutos', 'DESC')->get('produtos')->row_array();
        $this->assertSame('', $linha['codDeBarra'], 'Ausente deve virar string vazia, não NULL');

        $comCodigo = $this->produtoPayload(['codDeBarra' => '0']);
        $this->assertSame(201, $this->chamarProdutoPost($comCodigo)['code']);
        $ultima = $this->db->order_by('idProdutos', 'DESC')->get('produtos')->row_array();
        $this->assertSame('0', $ultima['codDeBarra'], 'Código "0" informado não pode virar vazio');
    }

    public function testPostDeServicoDevolveOIdInseridoComDescricoesRepetidas(): void
    {
        $descricao = "DESCRICAO repetida O'Brien";
        $primeiro = $this->chamarServicoPost(['nome' => 'Servico A', 'preco' => '1.00', 'descricao' => $descricao]);
        $segundo = $this->chamarServicoPost(['nome' => 'Servico B', 'preco' => '2.00', 'descricao' => $descricao]);

        $this->assertSame(201, $primeiro['code']);
        $this->assertSame(201, $segundo['code']);
        $this->assertNotSame($primeiro['data']['result']['idServicos'], $segundo['data']['result']['idServicos']);
        $this->assertSame('Servico A', $primeiro['data']['result']['nome']);
        $this->assertSame('Servico B', $segundo['data']['result']['nome']);
        $this->assertSame('2.00', $segundo['data']['result']['preco']);

        // Cada resposta aponta para a própria linha recém-inserida.
        $linhaPrimeiro = $this->db->get_where('servicos', ['idServicos' => $primeiro['data']['result']['idServicos']])->row_array();
        $this->assertSame('Servico A', $linhaPrimeiro['nome']);
        $this->assertSame($descricao, $linhaPrimeiro['descricao']);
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
    public $db;

    public $produtos_model;

    public $servicos_model;

    public $permission;

    public array $entrada = [];

    public function prepararPermissao(): void
    {
        // Seam declarado: a validação de formulário de produto/serviço é
        // substituída por um aceite, porque o alvo aqui é a política de
        // preço/estoque do handler, não as regras do CI.
        $this->form_validation = new class() {
            public function run($grupo = ''): bool
            {
                return true;
            }

            public function set_data(array $dados): void
            {
            }

            public function set_rules($campo, $rotulo = '', $regras = ''): void
            {
            }
        };
        $this->load = new class($this) {
            public function __construct(private object $dono)
            {
            }

            public function library($nome, $config = null): void
            {
            }

            public function helper($lista): void
            {
            }

            public function model($nome): void
            {
            }
        };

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

    public $form_validation;

    public $load;

    public function put($key = null, $xss_clean = null)
    {
        return $key === null ? $this->entrada : ($this->entrada[$key] ?? null);
    }

    public function post($key = null, $xss_clean = null)
    {
        return $key === null ? $this->entrada : ($this->entrada[$key] ?? null);
    }

    public function response($data = null, $http_code = null, $continue = false)
    {
        throw new ApiEnvelope((int) $http_code, (array) $data);
    }
}
