<?php

require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'models/Api_model.php';
require_once APPPATH . 'models/Servicos_model.php';
require_once APPPATH . 'models/Produtos_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'controllers/api/v1/OsController.php';
require_once APPPATH . 'database/migrations/20261102060000_trifase_estoque_custos.php';
require_once APPPATH . 'database/migrations/20261113010000_trifase_estoque_linha_os.php';
require_once BASEPATH . 'database/DB_forge.php';
require_once BASEPATH . 'database/drivers/sqlite3/sqlite3_forge.php';

/**
 * Hardening da API de OS (#2879): item e anotação precisam pertencer à OS da
 * URL, OS faturada ou cancelada não muda, o desconto é calculado no servidor e
 * os valores são validados. Executa os métodos reais do controller sobre um
 * SQLite; response() vira exceção (na API ele encerra a requisição).
 */
final class ApiOsSegurancaTest extends MaposTestCase
{
    private object $controller;

    private mixed $chaveAnterior;

    protected function setUp(): void
    {
        parent::setUp();

        // config.php lê a chave ao ser carregado (get_config() de um log).
        $this->chaveAnterior = $_ENV['APP_ENCRYPTION_KEY'] ?? null;
        $_ENV['APP_ENCRYPTION_KEY'] ??= 'chave-de-teste';

        foreach ([
            'CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, senha TEXT, celular TEXT, telefone TEXT, contato TEXT)',
            'CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, telefone TEXT, email TEXT)',
            'CREATE TABLE garantias (idGarantias INTEGER PRIMARY KEY AUTOINCREMENT, refGarantia TEXT, textoGarantia TEXT)',
            'CREATE TABLE os (idOs INTEGER PRIMARY KEY AUTOINCREMENT, clientes_id INTEGER, usuarios_id INTEGER, garantias_id INTEGER, status TEXT, faturado INTEGER DEFAULT 0, desconto REAL DEFAULT 0, valor_desconto REAL DEFAULT 0, tipo_desconto TEXT)',
            'CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY AUTOINCREMENT, descricao TEXT, precoVenda REAL, estoque REAL, precoCompra REAL DEFAULT 45)',
            'CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, preco REAL)',
            'CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, produtos_id INTEGER, quantidade REAL, preco REAL, subTotal REAL, desconto REAL DEFAULT 0, tipo_desconto TEXT)',
            'CREATE TABLE servicos_os (idServicos_os INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, servicos_id INTEGER, quantidade REAL, preco REAL, subTotal REAL, desconto REAL DEFAULT 0, tipo_desconto TEXT)',
            'CREATE TABLE anexos (idAnexos INTEGER PRIMARY KEY, os_id INTEGER)',
            'CREATE TABLE anotacoes_os (idAnotacoes INTEGER PRIMARY KEY AUTOINCREMENT, anotacao TEXT, data_hora TEXT, os_id INTEGER)',
            "INSERT INTO clientes (nomeCliente, senha) VALUES ('Ana', 'x')",
            "INSERT INTO usuarios (nome) VALUES ('Técnico')",
            "INSERT INTO produtos (descricao, precoVenda, estoque) VALUES ('Tela', 100, 10)",
            "INSERT INTO servicos (nome, preco) VALUES ('Troca', 50)",
            // OS 1 e 2 abertas; OS 3 faturada.
            "INSERT INTO os (clientes_id, usuarios_id, status, faturado) VALUES (1, 1, 'Aberto', 0), (1, 1, 'Aberto', 0), (1, 1, 'Faturado', 1)",
            'INSERT INTO produtos_os (os_id, produtos_id, quantidade, preco, subTotal) VALUES (1, 1, 1, 100, 100), (2, 1, 1, 100, 100), (3, 1, 1, 100, 100)',
            'INSERT INTO servicos_os (os_id, servicos_id, quantidade, preco, subTotal) VALUES (1, 1, 1, 50, 50), (2, 1, 1, 50, 50), (3, 1, 1, 50, 50)',
            "INSERT INTO anotacoes_os (anotacao, data_hora, os_id) VALUES ('da OS 1', '2026-10-14', 1), ('da OS 2', '2026-10-14', 2), ('da OS 3', '2026-10-14', 3)",
        ] as $sql) {
            $this->db->query($sql);
        }

        $model = $this->makeInstance(Os_model::class);
        $this->setPrivateProperty($model, 'db', $this->db);
        $produtos = $this->makeInstance(Produtos_model::class);
        $this->setPrivateProperty($produtos, 'db', $this->db);
        $permission = new class() {
            public bool $pode = true;

            public bool $financeiro = true;

            public bool $custo = true;

            public function checkPermission($permissao, $acao): bool
            {
                return $this->pode && match ($acao) {
                    'vLancamento' => $this->financeiro,
                    'vCustoInterno' => $this->custo,
                    default => true,
                };
            }
        };

        $this->controller = new class($model, $permission, $this->db, $produtos) extends OsController {
            public $os_model;

            public $permission;

            public $db;

            public $produtos_model;

            public $servicos_model;

            public $Api_model;

            public $load;

            public $form_validation;

            public array $entrada = [];

            public bool $falharLimpezaGlobal = false;

            public bool $falharInicioTransacao = false;

            public array $configs = ['control_editos' => '0', 'control_estoque' => '0'];

            public function __construct($model, $permission, $db, $produtos)
            {
                $this->os_model = $model;
                $this->permission = $permission;
                $this->db = $db;
                // Produtos_model real: o caminho de baixa/devolução passa por ele.
                $this->produtos_model = $produtos;
                // Carregamento de bibliotecas e validação de formulário: não fazem parte do que se testa.
                $this->load = new class() {
                    public function __call($nome, $args)
                    {
                        return null;
                    }
                };
                $this->form_validation = new class() {
                    public function run($grupo)
                    {
                        return true;
                    }
                };
            }

            public function __destruct()
            {
                // O destruidor real grava o log da requisição no banco.
            }

            public function response($data = null, $http_code = null, $continue = false)
            {
                // OsController::response() fecha o Trifase_os_lock antes de emitir
                // a resposta; sem isso a transação externa fica aberta e o
                // trans_rollback() aninhado do controller não reverte nada.
                $this->fecharLockFinanceiro($http_code, $data);
                throw new RuntimeException(json_encode(['code' => $http_code, 'data' => $data]));
            }

            private function fecharLockFinanceiro(&$http_code, &$data): void
            {
                $propriedade = new ReflectionProperty(OsController::class, 'financeiroLock');
                $lock = $propriedade->getValue($this);
                if ($lock === null) {
                    return;
                }
                try {
                    $lock->finalizar(($http_code ?? 200) < 400 && (! is_array($data) || ($data['status'] ?? true) !== false));
                } catch (RuntimeException $e) {
                    $http_code = 500;
                    $data = ['status' => false, 'message' => 'Não foi possível confirmar a alteração.'];
                }
                $propriedade->setValue($this, null);
            }

            public function logged_user($reGenToken = false)
            {
                return (object) ['level' => 1, 'usuario' => (object) ['nome' => 'Teste', 'idUsuarios' => 7]];
            }

            public function criarTextoWhats($os, $totalProdutos, $totalServico)
            {
                return '';
            }

            public function getConfig($config)
            {
                return $this->configs[$config] ?? null;
            }

            public function log_app($task, $nome_usuario = '')
            {
            }

            protected function limparDescontoGlobal(int $idOs): bool
            {
                return $this->falharLimpezaGlobal ? false : parent::limparDescontoGlobal($idOs);
            }

            protected function iniciarTransacao(): bool
            {
                return $this->falharInicioTransacao ? false : parent::iniciarTransacao();
            }

            public function get($key = null, $xss_clean = null)
            {
                return $this->entrada[$key] ?? null;
            }

            public function put($key = null, $xss_clean = null)
            {
                return $this->entrada[$key] ?? null;
            }

            public function post($key = null, $xss_clean = null)
            {
                return $this->entrada[$key] ?? null;
            }
        };
        $this->controller->permission = $permission;
    }

    protected function tearDown(): void
    {
        if ($this->chaveAnterior === null) {
            unset($_ENV['APP_ENCRYPTION_KEY']);
        }
        parent::tearDown();
    }

    /** @return array{code: int, data: array} */
    private function chamar(string $metodo, array $argumentos, array $entrada = []): array
    {
        $this->controller->entrada = $entrada;

        try {
            $this->controller->$metodo(...$argumentos);
        } catch (RuntimeException $e) {
            return json_decode($e->getMessage(), true);
        }

        $this->fail("{$metodo} deveria ter respondido.");
    }

    private function contar(string $tabela, array $where = []): int
    {
        return (int) $this->db->where($where)->count_all_results($tabela);
    }

    public function testDescontoApiNaoAlteraOsComVersaoComercial(): void
    {
        $this->db->query('CREATE TABLE trifase_orcamento_versoes (id INTEGER PRIMARY KEY, os_id INTEGER)');
        $this->db->query('INSERT INTO trifase_orcamento_versoes (id, os_id) VALUES (1, 1)');
        unset($this->db->data_cache['table_names']);
        $this->db->query("UPDATE os SET desconto = 10, valor_desconto = 140, tipo_desconto = 'real' WHERE idOs = 1");

        $resposta = $this->chamar('desconto_post', [1], ['tipoDesconto' => 'real', 'desconto' => '20']);

        $this->assertSame(403, $resposta['code']);
        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $this->assertEquals(10, $os->desconto);
        $this->assertEquals(140, $os->valor_desconto);
    }

    public function testItensDaApiBloqueadosComDescontoNegociado(): void
    {
        $this->db->query('CREATE TABLE trifase_orcamento_versoes (id INTEGER PRIMARY KEY, os_id INTEGER)');
        $this->db->query('INSERT INTO trifase_orcamento_versoes (id, os_id) VALUES (1, 1)');
        unset($this->db->data_cache['table_names']);
        $this->db->query("UPDATE os SET desconto = 10, valor_desconto = 140, tipo_desconto = 'real' WHERE idOs = 1");

        $resposta = $this->chamar('produtos_delete', [1, 1]);
        $this->assertSame(403, $resposta['code']);
        $this->assertSame(1, $this->contar('produtos_os', ['idProdutos_os' => 1]));

        $resposta = $this->chamar('servicos_delete', [1, 1]);
        $this->assertSame(403, $resposta['code']);
        $this->assertSame(1, $this->contar('servicos_os', ['idServicos_os' => 1]));
    }

    public function testItensDaApiBloqueadosComDescontoGeralLegadoSemTipo(): void
    {
        $this->db->query('CREATE TABLE trifase_orcamento_versoes (id INTEGER PRIMARY KEY, os_id INTEGER)');
        $this->db->query('INSERT INTO trifase_orcamento_versoes (id, os_id) VALUES (1, 1)');
        unset($this->db->data_cache['table_names']);
        $this->db->query('UPDATE os SET desconto = 0, valor_desconto = 140, tipo_desconto = NULL WHERE idOs = 1');

        $resposta = $this->chamar('produtos_delete', [1, 1]);
        $this->assertSame(403, $resposta['code']);
        $this->assertSame(1, $this->contar('produtos_os', ['idProdutos_os' => 1]));
    }

    public function testItensDaApiPermitidosSemDescontoGeralMesmoComVersao(): void
    {
        $this->db->query('CREATE TABLE trifase_orcamento_versoes (id INTEGER PRIMARY KEY, os_id INTEGER)');
        $this->db->query('INSERT INTO trifase_orcamento_versoes (id, os_id) VALUES (1, 1)');
        unset($this->db->data_cache['table_names']);

        $this->assertSame(200, $this->chamar('produtos_delete', [1, 1])['code']);
        $this->assertSame(200, $this->chamar('servicos_delete', [1, 1])['code']);
    }

    public function testItemDeOutraOsNaoEAlteradoNemExcluido(): void
    {
        // O item 2 de produtos_os pertence à OS 2, e a URL é da OS 1.
        $resposta = $this->chamar('produtos_put', [1, 2], ['preco' => '1', 'quantidade' => '1']);
        $this->assertSame(404, $resposta['code']);
        $this->assertEquals(100, $this->db->get_where('produtos_os', ['idProdutos_os' => 2])->row()->preco);

        $this->assertSame(404, $this->chamar('produtos_delete', [1, 2])['code']);
        $this->assertSame(1, $this->contar('produtos_os', ['idProdutos_os' => 2]));

        $this->assertSame(404, $this->chamar('servicos_put', [1, 2], ['preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertEquals(50, $this->db->get_where('servicos_os', ['idServicos_os' => 2])->row()->preco);

        $this->assertSame(404, $this->chamar('servicos_delete', [1, 2])['code']);
        $this->assertSame(1, $this->contar('servicos_os', ['idServicos_os' => 2]));

        $this->assertSame(404, $this->chamar('anotacoes_delete', [1, 2])['code']);
        $this->assertSame(1, $this->contar('anotacoes_os', ['idAnotacoes' => 2]));
    }

    public function testItemDaPropriaOsEAlteradoEExcluido(): void
    {
        $this->assertSame(200, $this->chamar('produtos_put', [1, 1], ['preco' => '120', 'quantidade' => '2'])['code']);
        $this->assertEquals(240, $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row()->subTotal);

        $this->assertSame(200, $this->chamar('servicos_put', [1, 1], ['preco' => '60', 'quantidade' => '1'])['code']);
        $this->assertSame(200, $this->chamar('anotacoes_delete', [1, 1])['code']);
        $this->assertSame(200, $this->chamar('servicos_delete', [1, 1])['code']);
        $this->assertSame(200, $this->chamar('produtos_delete', [1, 1])['code']);
        $this->assertSame(0, $this->contar('produtos_os', ['os_id' => 1]));
    }

    public function testBaixaSemRazaoPorLinhaERecusadaAntesDeGravarItem(): void
    {
        foreach ([false, true] as $razaoSemVinculo) {
            if ($razaoSemVinculo) {
                $this->db->query('CREATE TABLE trifase_estoque_eventos (id INTEGER PRIMARY KEY)');
                unset($this->db->data_cache['table_names']);
            }
            $this->controller->configs['control_estoque'] = '1';
            $novo = ['idProduto' => '1', 'preco' => '100', 'quantidade' => '2'];
            $this->assertSame(422, $this->chamar('produtos_post', [1], $novo)['code']);
            $this->assertSame(422, $this->chamar('produtos_put', [1, 1], $novo)['code']);
            $this->assertSame(1, $this->contar('produtos_os', ['os_id' => 1]));
            $this->assertEquals(1, $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row()->quantidade);
            $this->assertEquals(10, $this->db->get_where('produtos', ['idProdutos' => 1])->row()->estoque);
            $this->assertSame($razaoSemVinculo, $this->db->table_exists('trifase_estoque_eventos'));
        }

        $this->assertSame(200, $this->chamar('produtos_delete', [1, 1])['code']);
        $this->assertEquals(10, $this->db->get_where('produtos', ['idProdutos' => 1])->row()->estoque);
    }

    public function testOsFaturadaOuCanceladaNaoMudaComControleEditosDesligado(): void
    {
        $this->assertSame(403, $this->chamar('produtos_put', [3, 3], ['preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(403, $this->chamar('produtos_delete', [3, 3])['code']);
        $this->assertSame(403, $this->chamar('servicos_put', [3, 3], ['preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(403, $this->chamar('servicos_delete', [3, 3])['code']);
        $this->assertSame(403, $this->chamar('anotacoes_delete', [3, 3])['code']);
        $this->assertSame(403, $this->chamar('produtos_post', [3], ['idProduto' => '1', 'preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(403, $this->chamar('servicos_post', [3], ['idServico' => '1', 'preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(403, $this->chamar('anotacoes_post', [3], ['anotacao' => 'x'])['code']);
        $this->assertSame(403, $this->chamar('desconto_post', [3], ['tipoDesconto' => 'real', 'desconto' => '10'])['code']);

        $this->assertEquals(100, $this->db->get_where('produtos_os', ['idProdutos_os' => 3])->row()->preco);
        $this->assertSame(1, $this->contar('anotacoes_os', ['idAnotacoes' => 3]));

        // Com a configuração que libera a edição de OS fechada, o fluxo segue.
        $this->controller->configs['control_editos'] = '1';
        $this->assertSame(200, $this->chamar('produtos_put', [3, 3], ['preco' => '90', 'quantidade' => '1'])['code']);
    }

    public function testOsInexistenteDa404(): void
    {
        $this->assertSame(404, $this->chamar('index_get', [99])['code']);
        $this->assertSame(404, $this->chamar('desconto_post', [99], ['tipoDesconto' => 'real', 'desconto' => '10'])['code']);
        $this->assertSame(404, $this->chamar('produtos_post', [99], ['idProduto' => '1', 'preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(404, $this->chamar('servicos_post', [99], ['idServico' => '1', 'preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(404, $this->chamar('servicos_delete', [99, 1])['code']);
        $this->assertSame(404, $this->chamar('anotacoes_delete', [99, 1])['code']);
    }

    public function testDescontoEhCalculadoNoServidorEValidado(): void
    {
        // OS 1: produto 100 + serviço 50 = 150. O valor_desconto do app é ignorado.
        $resposta = $this->chamar('desconto_post', [1], ['tipoDesconto' => 'real', 'desconto' => '30', 'valor_desconto' => '1']);
        $this->assertSame(201, $resposta['code']);
        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $this->assertEquals(120, $os->valor_desconto);
        $this->assertEquals(30, $os->desconto);
        $this->assertSame('real', $os->tipo_desconto);

        $this->assertSame(201, $this->chamar('desconto_post', [1], ['tipoDesconto' => 'porcento', 'desconto' => '10'])['code']);
        $this->assertEquals(135, $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);

        // Maior que o total, negativo, porcentagem acima de 100, texto e tipo inválido.
        foreach ([['real', '150'], ['real', '200'], ['real', '-10'], ['porcento', '101'], ['real', 'abc'], ['outro', '10']] as [$tipo, $valor]) {
            $this->assertSame(400, $this->chamar('desconto_post', [1], ['tipoDesconto' => $tipo, 'desconto' => $valor, 'valor_desconto' => '1'])['code'], "{$tipo} {$valor}");
        }
        $this->assertEquals(135, $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto, 'Desconto inválido não grava nada.');

        // Zero remove o desconto.
        $this->assertSame(201, $this->chamar('desconto_post', [1], ['tipoDesconto' => 'real', 'desconto' => '0'])['code']);
        $this->assertEquals(0, $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);

        $this->assertSame(400, $this->chamar('desconto_post', [1], ['tipoDesconto' => 'real'])['code'], 'Sem o campo desconto.');
    }

    public function testTecnicoConsultaOsSemValoresEMantemItensTecnicos(): void
    {
        $this->controller->permission->financeiro = false;
        $lista = $this->chamar('index_get', []);
        $detalhe = $this->chamar('index_get', [1]);
        $this->assertSame(200, $lista['code']);
        $this->assertSame(200, $detalhe['code']);
        $this->assertSame('Tela', $detalhe['data']['result']['produtos'][0]['descricao']);
        $this->assertSame('Troca', $detalhe['data']['result']['servicos'][0]['nome']);
        foreach ([$lista, $detalhe] as $resposta) {
            $json = json_encode($resposta['data']['result'], JSON_THROW_ON_ERROR);
            foreach (['precoCompra', 'precoVenda', 'preco', 'subTotal', 'totalProdutos', 'totalServicos', 'valor_desconto', 'calcTotal', 'textoWhatsApp'] as $campo) {
                $this->assertStringNotContainsString('"' . $campo . '"', $json);
            }
        }
        $this->controller->permission->financeiro = true;
        $lista = $this->chamar('index_get', []);
        $this->assertEquals(100, $lista['data']['result'][0]['totalProdutos']);
    }

    public function testPermissaoFinanceiraNaoExibeCustoDoProdutoNaOs(): void
    {
        $this->controller->permission->custo = false;
        $resposta = $this->chamar('index_get', [1]);
        $produto = $resposta['data']['result']['produtos'][0];
        $this->assertSame(200, $resposta['code']);
        $this->assertEquals(100, $produto['preco']);
        $this->assertArrayNotHasKey('precoCompra', $produto);

        $this->controller->permission->custo = true;
        $resposta = $this->chamar('index_get', [1]);
        $this->assertEquals(45, $resposta['data']['result']['produtos'][0]['precoCompra']);
    }

    public function testTecnicoNaoAlteraValoresPelaApi(): void
    {
        $this->controller->permission->financeiro = false;
        foreach (['desconto_post', 'produtos_post', 'servicos_post', 'produtos_put', 'servicos_put'] as $metodo) {
            $args = str_ends_with($metodo, '_put') ? [1, 1] : [1];
            $this->assertSame(403, $this->chamar($metodo, $args)['code']);
        }
        $this->assertEquals(100, $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row()->preco);
    }

    public function testValoresDoItemSaoValidados(): void
    {
        foreach ([['-1', '1'], ['10', '0'], ['10', '-2'], ['abc', '1'], ['10', 'x'], ['1e20', '1'], ['10', '9999999'], [null, '1'], ['10', null]] as [$preco, $quantidade]) {
            $this->assertSame(400, $this->chamar('produtos_post', [1], ['idProduto' => '1', 'preco' => $preco, 'quantidade' => $quantidade])['code'], "{$preco} x {$quantidade}");
            $this->assertSame(400, $this->chamar('produtos_put', [1, 1], ['preco' => $preco, 'quantidade' => $quantidade])['code'], "put {$preco} x {$quantidade}");
            $this->assertSame(400, $this->chamar('servicos_post', [1], ['idServico' => '1', 'preco' => $preco, 'quantidade' => $quantidade])['code'], "serv {$preco} x {$quantidade}");
            $this->assertSame(400, $this->chamar('servicos_put', [1, 1], ['preco' => $preco, 'quantidade' => $quantidade])['code'], "serv put {$preco} x {$quantidade}");
        }

        $this->assertSame(1, $this->contar('produtos_os', ['os_id' => 1]));
        $this->assertEquals(100, $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row()->preco);
    }

    public function testPutDeItemInvalidaDescontoGlobalQuandoTotalMuda(): void
    {
        $this->descontoGlobalDaOs(1, 135);

        $this->assertSame(200, $this->chamar('produtos_put', [1, 1], ['preco' => '200', 'quantidade' => '1'])['code']);

        $this->assertSame(0.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);
        $this->assertSame(0.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->desconto);
        $this->assertNull($this->db->get_where('os', ['idOs' => 1])->row()->tipo_desconto);
        $item = $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row();
        $this->assertEquals(200, $item->subTotal);
        $this->assertSame(0.0, (float) $item->desconto);
        $this->assertNull($item->tipo_desconto);
        $this->assertSame(250.0, $this->totalCanonicoDaOs(1));
    }

    public function testPutDeServicoInvalidaDescontoGlobalETrataQuantidadeFracionaria(): void
    {
        $this->descontoGlobalDaOs(1, 135);

        $this->assertSame(200, $this->chamar('servicos_put', [1, 1], ['preco' => '50', 'quantidade' => '1.5'])['code']);

        $this->assertSame(0.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);
        $this->assertEquals(75, $this->db->get_where('servicos_os', ['idServicos_os' => 1])->row()->subTotal);
        $this->assertSame(175.0, $this->totalCanonicoDaOs(1));

        $this->descontoGlobalDaOs(1, 100);
        $this->assertSame(200, $this->chamar('servicos_put', [1, 1], ['preco' => '40', 'quantidade' => '1'])['code']);
        $this->assertSame(0.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);
        $this->assertSame(140.0, $this->totalCanonicoDaOs(1));
    }

    public function testPutNoOpPreservaDescontoGlobal(): void
    {
        $this->descontoGlobalDaOs(1, 135);

        $this->assertSame(200, $this->chamar('produtos_put', [1, 1], ['preco' => '100', 'quantidade' => '1'])['code']);

        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $this->assertSame(135.0, (float) $os->valor_desconto);
        $this->assertEquals(10, $os->desconto);
        $this->assertSame('porcento', $os->tipo_desconto);

        $this->assertSame(200, $this->chamar('servicos_put', [1, 1], ['preco' => '50', 'quantidade' => '1'])['code']);
        $this->assertSame(135.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);
    }

    public function testPutDeOutraOsNaoMexeNoDescontoGlobal(): void
    {
        $this->descontoGlobalDaOs(1, 135);
        $this->descontoGlobalDaOs(2, 135);

        $this->assertSame(404, $this->chamar('produtos_put', [2, 1], ['preco' => '200', 'quantidade' => '1'])['code']);
        $this->controller->permission->pode = false;
        $this->assertSame(401, $this->chamar('produtos_put', [1, 1], ['preco' => '200', 'quantidade' => '1'])['code']);
        $this->controller->permission->pode = true;

        foreach ([1, 2] as $idOs) {
            $this->assertSame(135.0, (float) $this->db->get_where('os', ['idOs' => $idOs])->row()->valor_desconto);
        }
        $this->assertEquals(100, $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row()->subTotal);
        $this->assertSame(135.0, $this->totalCanonicoDaOs(2));
    }

    public function testFalhaAoLimparDescontoReverteItemETrioNoPutDeProduto(): void
    {
        $this->descontoGlobalDaOs(1, 135);
        $this->controller->falharLimpezaGlobal = true;

        try {
            $resposta = $this->chamar('produtos_put', [1, 1], ['preco' => '200', 'quantidade' => '1']);
        } finally {
            $this->controller->falharLimpezaGlobal = false;
        }

        $this->assertSame(500, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertEquals(100, $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row()->subTotal);
        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $this->assertSame(135.0, (float) $os->valor_desconto);
        $this->assertEquals(10, $os->desconto);
        $this->assertSame('porcento', $os->tipo_desconto);
        $this->assertSame(135.0, $this->totalCanonicoDaOs(1));
    }

    public function testFalhaAoLimparDescontoReverteItemETrioNoPutDeServico(): void
    {
        $this->descontoGlobalDaOs(1, 135);
        $this->controller->falharLimpezaGlobal = true;

        try {
            $resposta = $this->chamar('servicos_put', [1, 1], ['preco' => '80', 'quantidade' => '1']);
        } finally {
            $this->controller->falharLimpezaGlobal = false;
        }

        $this->assertSame(500, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertEquals(50, $this->db->get_where('servicos_os', ['idServicos_os' => 1])->row()->subTotal);
        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $this->assertSame(135.0, (float) $os->valor_desconto);
        $this->assertEquals(10, $os->desconto);
        $this->assertSame('porcento', $os->tipo_desconto);
        $this->assertSame(135.0, $this->totalCanonicoDaOs(1));
    }

    public function testPutRemoveDescontoIndividualEInvalidaDescontoGlobal(): void
    {
        $this->descontoGlobalDaOs(1, 135);
        $this->db->where('idProdutos_os', 1)->update('produtos_os', ['desconto' => 5, 'tipo_desconto' => 'real']);

        $this->assertSame(200, $this->chamar('produtos_put', [1, 1], ['preco' => '100', 'quantidade' => '1'])['code']);

        $item = $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row();
        $this->assertSame(0.0, (float) $item->desconto);
        $this->assertNull($item->tipo_desconto);
        $this->assertSame(0.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);
        $this->assertSame(150.0, $this->totalCanonicoDaOs(1));
    }

    public function testPutComEstoqueLegadoSemRazaoPorLinhaNaoMovimentaNemQuebra(): void
    {
        $this->descontoGlobalDaOs(1, 135);
        $this->controller->configs['control_estoque'] = '1';
        $this->db->where('idProdutos_os', 1)->update('produtos_os', ['quantidade' => 2, 'subTotal' => 200]);

        try {
            $this->assertSame(200, $this->chamar('produtos_put', [1, 1], ['preco' => '100', 'quantidade' => '1'])['code']);
        } finally {
            $this->controller->configs['control_estoque'] = '0';
        }

        $item = $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row();
        $this->assertSame(1, (int) $item->quantidade);
        $this->assertEquals(100, $item->subTotal);
        $this->assertSame(0.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);
        $this->assertSame(150.0, $this->totalCanonicoDaOs(1));
    }

    /**
     * Cenário (a): o aumento de quantidade que baixa estoque de verdade com o
     * subtotal igual é uma unidade de trabalho bem-sucedida: item, razão por
     * linha, saldo e desconto global ficam coerentes e nada fica pendente.
     */
    public function testBaixaRealComSubtotalIgualMantemItemRazaoSaldoEDescontoGlobal(): void
    {
        $this->migrarEstoque();
        $this->descontoGlobalDaOs(1, 135);
        $this->controller->configs['control_estoque'] = '1';

        try {
            $resposta = $this->chamar('produtos_put', [1, 1], ['preco' => '50', 'quantidade' => '2']);
        } finally {
            $this->controller->configs['control_estoque'] = '0';
        }

        $this->assertSame(200, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $this->assertSame(0, $this->profundidadeDeTransacao(), 'Nenhuma transação pendente depois da resposta.');

        $item = $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row();
        $this->assertEquals(2, $item->quantidade);
        $this->assertEquals(50, $item->preco);
        $this->assertEquals(100, $item->subTotal);
        $this->assertSame(9, (int) $this->db->get_where('produtos', ['idProdutos' => 1])->row()->estoque);

        $eventos = $this->db->order_by('id')->get('trifase_estoque_eventos')->result();
        $this->assertCount(1, $eventos);
        $this->assertSame('os_saida', $eventos[0]->tipo);
        $this->assertSame(-1, (int) $eventos[0]->quantidade);
        $this->assertSame(10, (int) $eventos[0]->saldo_antes);
        $this->assertSame(9, (int) $eventos[0]->saldo_depois);
        $this->assertSame(1, (int) $eventos[0]->os_id);
        $this->assertSame(1, (int) $eventos[0]->os_item_id);
        $this->assertSame(7, (int) $eventos[0]->usuario_id);

        // O subtotal não mudou, então o desconto negociado continua valendo.
        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $this->assertSame(135.0, (float) $os->valor_desconto);
        $this->assertEquals(10, $os->desconto);
        $this->assertSame('porcento', $os->tipo_desconto);
        $this->assertSame(135.0, $this->totalCanonicoDaOs(1));
    }

    /**
     * Cenário (b): a baixa real recusada por saldo insuficiente responde 422 com
     * a mensagem do razão e não deixa item, estoque nem histórico alterados.
     */
    public function testBaixaRealSaldoInsuficienteResponde422SemAlterarItemEstoqueERazao(): void
    {
        $this->migrarEstoque();
        $this->controller->configs['control_estoque'] = '1';
        $this->db->where('idProdutos', 1)->update('produtos', ['estoque' => 0]);
        $antes = $this->estadoDoItemDeEstoque();

        try {
            $resposta = $this->chamar('produtos_put', [1, 1], ['preco' => '50', 'quantidade' => '2']);
        } finally {
            $this->controller->configs['control_estoque'] = '0';
        }

        $this->assertSame(422, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Saldo insuficiente ou fora do limite permitido.', $resposta['data']['message']);
        $this->assertSame($antes, $this->estadoDoItemDeEstoque(), 'Item, saldo e razão intocados.');
        $this->assertSame(0, $this->profundidadeDeTransacao());
    }

    /**
     * Cenário (c): quando a falha acontece depois do movimento real de estoque
     * (aqui, a limpeza do trio de desconto falha), a resposta é 500 e o rollback
     * é real: item, saldo, eventos e trio voltam ao estado exato anterior.
     */
    public function testFalhaPosteriorAoMovimentoRealReverteItemSaldoEventosETrio(): void
    {
        $this->migrarEstoque();
        $this->descontoGlobalDaOs(1, 135);
        $this->controller->configs['control_estoque'] = '1';
        $antes = $this->estadoDoItemDeEstoque();
        $this->controller->falharLimpezaGlobal = true;

        try {
            $resposta = $this->chamar('produtos_put', [1, 1], ['preco' => '60', 'quantidade' => '2']);
        } finally {
            $this->controller->falharLimpezaGlobal = false;
            $this->controller->configs['control_estoque'] = '0';
        }

        $this->assertSame(500, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame($antes, $this->estadoDoItemDeEstoque(), 'Item, saldo, eventos e trio voltam ao estado exato anterior.');
        $this->assertSame(0, $this->profundidadeDeTransacao());
        $this->assertSame(0, $this->contar('trifase_estoque_eventos'));
    }

    /**
     * Cenário (d): a devolução de uma baixa vinculada devolve o saldo e registra
     * a razão na própria linha da OS, sem transação pendente.
     */
    public function testDevolucaoDevolveSaldoERegistraRazaoDaOsSemTransacaoPendente(): void
    {
        $this->migrarEstoque();
        $this->controller->configs['control_estoque'] = '1';

        try {
            $criado = $this->chamar('produtos_post', [1], ['idProduto' => '1', 'preco' => '50', 'quantidade' => '2']);
            $this->assertSame(201, $criado['code']);
            $item = (int) $criado['data']['result']['idProdutos_os'];
            $this->assertSame(8, (int) $this->db->get_where('produtos', ['idProdutos' => 1])->row()->estoque);

            // Subtotal igual (100 -> 100): a baixa já existe para a linha inteira.
            $resposta = $this->chamar('produtos_put', [1, $item], ['preco' => '100', 'quantidade' => '1']);
        } finally {
            $this->controller->configs['control_estoque'] = '0';
        }

        $this->assertSame(200, $resposta['code']);
        $this->assertSame(0, $this->profundidadeDeTransacao());

        $linha = $this->db->get_where('produtos_os', ['idProdutos_os' => $item])->row();
        $this->assertEquals(1, $linha->quantidade);
        $this->assertEquals(100, $linha->preco);
        $this->assertEquals(100, $linha->subTotal);
        $this->assertSame(9, (int) $this->db->get_where('produtos', ['idProdutos' => 1])->row()->estoque);

        $eventos = $this->db->order_by('id')->get('trifase_estoque_eventos')->result();
        $this->assertCount(2, $eventos);
        $this->assertSame('os_saida', $eventos[0]->tipo);
        $this->assertSame(-2, (int) $eventos[0]->quantidade);
        $this->assertSame('os_devolucao', $eventos[1]->tipo);
        $this->assertSame(1, (int) $eventos[1]->quantidade);
        $this->assertSame(8, (int) $eventos[1]->saldo_antes);
        $this->assertSame(9, (int) $eventos[1]->saldo_depois);
        $this->assertSame(1, (int) $eventos[1]->os_id);
        $this->assertSame($item, (int) $eventos[1]->os_item_id);
    }

    /**
     * Cria as tabelas de estoque/custos e o vínculo com a linha da OS como as
     * migrations reais, e invalida os caches de schema do Query Builder (o
     * migration em si consulta table_exists/field_exists antes de criar).
     */
    private function migrarEstoque(): void
    {
        $custos = new class() extends Migration_trifase_estoque_custos {
            public object $dbforge;
        };
        $custos->db = $this->db;
        $custos->dbforge = new CI_DB_sqlite3_forge($this->db);
        $custos->up();
        $vinculo = new class() extends Migration_trifase_estoque_linha_os {
            public object $dbforge;
        };
        $vinculo->db = $this->db;
        $vinculo->dbforge = new CI_DB_sqlite3_forge($this->db);
        $vinculo->up();
        unset($this->db->data_cache['table_names'], $this->db->data_cache['field_names']);
    }

    /** Profundidade da transação do CI3: 0 prova que nada ficou pendente. */
    private function profundidadeDeTransacao(): int
    {
        return (int) (new ReflectionProperty(CI_DB_driver::class, '_trans_depth'))->getValue($this->db);
    }

    /** Estado exato do item, do saldo, do trio da OS e do histórico de estoque. */
    private function estadoDoItemDeEstoque(int $idItem = 1): array
    {
        $item = $this->db->get_where('produtos_os', ['idProdutos_os' => $idItem])->row();
        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $produto = $this->db->get_where('produtos', ['idProdutos' => (int) $item->produtos_id])->row();

        return [
            'item' => [(int) $item->quantidade, (float) $item->preco, (float) $item->subTotal, (float) $item->desconto, $item->tipo_desconto],
            'os' => [(float) $os->valor_desconto, (float) $os->desconto, $os->tipo_desconto],
            'estoque' => (int) $produto->estoque,
            'eventos' => $this->db->select('produto_id, tipo, quantidade, saldo_antes, saldo_depois, os_id, os_item_id, usuario_id')
                ->order_by('id')->get('trifase_estoque_eventos')->result_array(),
        ];
    }

    public function testInicioDeTransacaoFalhandoResponde500SemEscrita(): void
    {
        $this->descontoGlobalDaOs(1, 135);
        $this->controller->falharInicioTransacao = true;

        try {
            $produto = $this->chamar('produtos_put', [1, 1], ['preco' => '200', 'quantidade' => '1']);
            $servico = $this->chamar('servicos_put', [1, 1], ['preco' => '80', 'quantidade' => '1']);
        } finally {
            $this->controller->falharInicioTransacao = false;
        }

        foreach ([$produto, $servico] as $resposta) {
            $this->assertSame(500, $resposta['code']);
            $this->assertFalse($resposta['data']['status']);
        }
        $this->assertEquals(100, $this->db->get_where('produtos_os', ['idProdutos_os' => 1])->row()->subTotal);
        $this->assertEquals(50, $this->db->get_where('servicos_os', ['idServicos_os' => 1])->row()->subTotal);
        $os = $this->db->get_where('os', ['idOs' => 1])->row();
        $this->assertSame(135.0, (float) $os->valor_desconto);
        $this->assertEquals(10, $os->desconto);
        $this->assertSame('porcento', $os->tipo_desconto);
    }


    public function testServicoPostIdentificaPropriaLinhaComLinhaAlheiaJaPersistida(): void
    {
        $this->harnessServico();
        $this->descontoGlobalDaOs(1, 135);
        $this->triggerInclusaoAlheia('servicos_os', 'NEW.os_id = 1');

        try {
            $resposta = $this->chamar('servicos_post', [1], ['idServico' => '1', 'preco' => '50', 'quantidade' => '2']);
        } finally {
            $this->db->query('DROP TRIGGER IF EXISTS inclusao_alheia');
        }

        $this->assertSame(201, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $propria = $this->db->where('os_id', 1)->order_by('idServicos_os', 'DESC')->get('servicos_os')->row();
        $alheia = $this->db->where('os_id', 2)->order_by('idServicos_os', 'DESC')->get('servicos_os')->row();

        // A linha concorrente existe antes da leitura nos dois caminhos.
        $this->assertNotNull($alheia);
        $this->assertGreaterThan((int) $propria->idServicos_os, (int) $alheia->idServicos_os);
        $this->assertEquals($propria->idServicos_os, $resposta['data']['result']['idServicos_os']);
        $this->assertNotEquals($alheia->idServicos_os, $resposta['data']['result']['idServicos_os']);
        $this->assertEquals(100, $resposta['data']['result']['subTotal']);
        $this->assertSame('Troca', $resposta['data']['result']['servico']['nome']);
        $this->assertSame(0.0, (float) $this->db->get_where('os', ['idOs' => 1])->row()->valor_desconto);
    }

    public function testAnotacaoPostIdentificaPropriaLinhaComLinhaAlheiaJaPersistida(): void
    {
        $this->harnessServico();
        $this->descontoGlobalDaOs(1, 135);
        $this->triggerInclusaoAlheia('anotacoes_os', 'NEW.os_id = 1');

        try {
            $resposta = $this->chamar('anotacoes_post', [1], ['anotacao' => 'Nota da OS 1']);
        } finally {
            $this->db->query('DROP TRIGGER IF EXISTS inclusao_alheia');
        }

        $this->assertSame(201, $resposta['code']);
        $propria = $this->db->where('os_id', 1)->where('anotacao LIKE', '%Nota da OS 1%')->get('anotacoes_os')->row();
        $alheia = $this->db->where('os_id', 2)->where('anotacao', 'inclusao de outra OS')->get('anotacoes_os')->row();

        $this->assertNotNull($propria);
        $this->assertNotNull($alheia);
        $this->assertGreaterThan((int) $propria->idAnotacoes, (int) $alheia->idAnotacoes);
        $this->assertEquals($propria->idAnotacoes, $resposta['data']['result']['idAnotacoes']);
        $this->assertNotEquals($alheia->idAnotacoes, $resposta['data']['result']['idAnotacoes']);
        $this->assertSame('Nota da OS 1', $resposta['data']['result']['anotacao']);
    }

    public function testInclusaoSequencialEmDuasOsPersisteCadaLinhaERespondeAUma(): void
    {
        $this->harnessServico();

        $um = $this->chamar('servicos_post', [1], ['idServico' => '1', 'preco' => '50', 'quantidade' => '1']);
        $dois = $this->chamar('servicos_post', [2], ['idServico' => '1', 'preco' => '60', 'quantidade' => '1']);

        $this->assertSame(201, $um['code']);
        $this->assertSame(201, $dois['code']);
        $this->assertNotEquals($um['data']['result']['idServicos_os'], $dois['data']['result']['idServicos_os']);
        $umOs = $this->db->where('os_id', 1)->order_by('idServicos_os', 'DESC')->get('servicos_os')->row();
        $doisOs = $this->db->where('os_id', 2)->order_by('idServicos_os', 'DESC')->get('servicos_os')->row();
        $this->assertEquals($umOs->idServicos_os, $um['data']['result']['idServicos_os']);
        $this->assertEquals($doisOs->idServicos_os, $dois['data']['result']['idServicos_os']);
        $this->assertEquals(50, $um['data']['result']['subTotal']);
        $this->assertEquals(60, $dois['data']['result']['subTotal']);
    }

    public function testAddFalsoResponde500SemEscritaNosDoisEndpoints(): void
    {
        $this->harnessServico();
        $this->controller->os_model = new class($this->db) extends Os_model {
            public function __construct(public $db)
            {
            }

            public function add($table, $data, $returnId = false)
            {
                return false;
            }
        };

        $servico = $this->chamar('servicos_post', [1], ['idServico' => '1', 'preco' => '77.77', 'quantidade' => '1']);
        $anotacao = $this->chamar('anotacoes_post', [1], ['anotacao' => 'Nota sem escrita']);

        foreach ([$servico, $anotacao] as $resposta) {
            $this->assertSame(500, $resposta['code']);
            $this->assertFalse($resposta['data']['status']);
        }
        $this->assertEquals(0, $this->contar('servicos_os', ['os_id' => 1, 'preco' => 77.77]));
        $this->assertEquals(0, $this->contar('anotacoes_os', ['os_id' => 1, 'anotacao LIKE' => '%Nota sem escrita%']));
    }

    public function testLeituraEscopadaNulaResponde500NosDoisEndpoints(): void
    {
        $this->harnessServico();
        $this->controller->os_model = new class($this->db) extends Os_model {
            public function __construct(public $db)
            {
            }

            public function getServicoDaOs(int $idOs, int $idItem): ?object
            {
                return null;
            }

            public function getAnotacaoDaOs(int $idOs, int $idAnotacao): ?object
            {
                return null;
            }
        };

        $servico = $this->chamar('servicos_post', [1], ['idServico' => '1', 'preco' => '50', 'quantidade' => '1']);
        $anotacao = $this->chamar('anotacoes_post', [1], ['anotacao' => 'Nota']);

        foreach ([$servico, $anotacao] as $resposta) {
            $this->assertSame(500, $resposta['code']);
            $this->assertFalse($resposta['data']['status']);
        }
    }

    public function testAutorizacaoNegadaNaoEscreveNosDoisEndpoints(): void
    {
        $this->harnessServico();
        $this->controller->permission->pode = false;

        try {
            $servico = $this->chamar('servicos_post', [1], ['idServico' => '1', 'preco' => '88.88', 'quantidade' => '1']);
            $anotacao = $this->chamar('anotacoes_post', [1], ['anotacao' => 'Nota negada']);
        } finally {
            $this->controller->permission->pode = true;
        }

        $this->assertSame(401, $servico['code']);
        $this->assertSame(401, $anotacao['code']);
        $this->assertEquals(0, $this->contar('servicos_os', ['os_id' => 1, 'preco' => 88.88]));
        $this->assertEquals(0, $this->contar('anotacoes_os', ['os_id' => 1, 'anotacao LIKE' => '%Nota negada%']));
    }

    /**
     * Linha de outra OS com id maior criada pelo próprio INSERT da requisição,
     * via trigger AFTER INSERT: as duas linhas existem antes da leitura em
     * qualquer caminho e o last_insert_rowid da conexão continua sendo o da
     * linha própria (comportamento do SQLite para INSERT dentro de trigger).
     */
    private function triggerInclusaoAlheia(string $tabela, string $condicao): void
    {
        $sql = $tabela === 'servicos_os'
            ? "CREATE TRIGGER inclusao_alheia AFTER INSERT ON servicos_os WHEN {$condicao} BEGIN INSERT INTO servicos_os (os_id, servicos_id, quantidade, preco, subTotal) VALUES (2, 1, 1, 99, 99); END"
            : "CREATE TRIGGER inclusao_alheia AFTER INSERT ON anotacoes_os WHEN {$condicao} BEGIN INSERT INTO anotacoes_os (anotacao, data_hora, os_id) VALUES ('inclusao de outra OS', datetime('now'), 2); END";
        $this->db->query($sql);
    }

    private function harnessServico(): void
    {
        $servicos = new Servicos_model();
        $servicos->db = $this->db;
        $this->controller->servicos_model = $servicos;
        // Model real de API: o caminho antigo (lastRow global) precisa existir
        // para o teste discriminar de verdade no controller da base.
        $api = new Api_model();
        $api->db = $this->db;
        $this->controller->Api_model = $api;
    }

    /**
     * Simula a concorrência do ACH-033 no ponto exato do defeito: quando o
     * readback global é tentado, outra inclusão (de outra OS, com id maior) já
     * está visível. O id desta conexão não é adulterado.
     */
    private function apiComInclusaoAlheia(string $tabela): Api_model
    {
        $db = $this->db;

        return new class($db, $tabela) extends Api_model {
            public function __construct(public $db, private string $tabela)
            {
            }

            public function lastRow($table, $idColumn)
            {
                if ($this->tabela === 'servicos_os') {
                    $this->db->insert('servicos_os', ['os_id' => 2, 'servicos_id' => 1, 'quantidade' => 1, 'preco' => 99, 'subTotal' => 99]);
                } else {
                    $this->db->insert('anotacoes_os', ['anotacao' => 'inclusao de outra OS', 'data_hora' => date('Y-m-d H:i:s'), 'os_id' => 2]);
                }

                return parent::lastRow($table, $idColumn);
            }
        };
    }


    private function descontoGlobalDaOs(int $idOs, float $liquido): void
    {
        $this->db->where('idOs', $idOs)->update('os', [
            'desconto' => 10, 'valor_desconto' => $liquido, 'tipo_desconto' => 'porcento',
        ]);
    }

    private function totalCanonicoDaOs(int $idOs): float
    {
        require_once APPPATH . 'helpers/os_helper.php';
        $produtos = (float) $this->db->select_sum('subTotal')->where('os_id', $idOs)->get('produtos_os')->row()->subTotal;
        $servicos = (float) $this->db->select_sum('subTotal')->where('os_id', $idOs)->get('servicos_os')->row()->subTotal;
        $os = $this->db->get_where('os', ['idOs' => $idOs])->row();

        return (float) osTotais(
            $produtos,
            $servicos,
            (float) ($os->valor_desconto ?? 0),
            $os->tipo_desconto ?? null,
            (float) ($os->desconto ?? 0)
        )['total'];
    }

    public function testProdutoEServicoPrecisamExistirNoCadastro(): void
    {
        $this->assertSame(400, $this->chamar('produtos_post', [1], ['idProduto' => '99', 'preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(400, $this->chamar('servicos_post', [1], ['idServico' => '99', 'preco' => '1', 'quantidade' => '1'])['code']);
        $this->assertSame(1, $this->contar('produtos_os', ['os_id' => 1]));
    }

    public function testSemPermissaoEOsAbertaNaoMudaNada(): void
    {
        $this->controller->permission->pode = false;

        $this->assertSame(401, $this->chamar('desconto_post', [1], ['tipoDesconto' => 'real', 'desconto' => '10'])['code']);
        $this->assertSame(401, $this->chamar('anotacoes_delete', [1, 1])['code']);
        $this->assertSame(1, $this->contar('anotacoes_os', ['idAnotacoes' => 1]));
    }

    public function testCorsDaApiDoClienteVemDaConfiguracaoDaApi(): void
    {
        foreach (['ClientLoginController', 'ClientOsController'] as $classe) {
            $codigo = (string) file_get_contents(APPPATH . "controllers/api/v1/client/{$classe}.php");
            $this->assertStringNotContainsString('Access-Control-Allow-Origin', $codigo, "{$classe} fixava CORS *; vale API_CORS_ORIGINS (REST_Controller).");
        }
    }
}
