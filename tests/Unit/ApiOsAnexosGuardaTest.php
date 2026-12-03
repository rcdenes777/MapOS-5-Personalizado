<?php

require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'helpers/os_helper.php';
require_once APPPATH . 'helpers/armazenamento_helper.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_estoque_helper.php';
require_once APPPATH . 'controllers/api/v1/OsController.php';

/**
 * ACH-034: anexo da OS é alteração técnica e precisa da mesma guarda de
 * editabilidade dos itens/anotações — inclusive antes de criar diretório,
 * carregar upload ou apagar arquivo e metadado.
 *
 * Toda escrita em disco acontece em diretório temporário próprio, validado
 * contra a raiz sintética; nada real é lido ou apagado.
 */
final class ApiOsAnexosGuardaTest extends MaposTestCase
{
    private object $controller;

    private string $raiz;

    private mixed $storageAnterior;

    private mixed $chaveAnterior;

    private mixed $financeiroAnterior;

    private mixed $estoqueAnterior;

    private array $postAnterior = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->postAnterior = $_POST;
        $this->storageAnterior = $_ENV['STORAGE_PATH'] ?? null;
        $this->chaveAnterior = $_ENV['APP_ENCRYPTION_KEY'] ?? null;
        $this->financeiroAnterior = $_ENV['TRIFASE_FINANCEIRO_ENABLED'] ?? null;
        $this->estoqueAnterior = $_ENV['TRIFASE_ESTOQUE_ENABLED'] ?? null;
        $_ENV['APP_ENCRYPTION_KEY'] ??= 'chave-de-teste';
        unset($_ENV['TRIFASE_ESTOQUE_ENABLED'], $_ENV['TRIFASE_FINANCEIRO_ENABLED']);

        $this->raiz = sys_get_temp_dir() . '/mapos-anexos-' . bin2hex(random_bytes(8));
        $this->assertTrue(mkdir($this->raiz, 0750, true), 'Não foi possível criar a raiz sintética.');
        $_ENV['STORAGE_PATH'] = $this->raiz;

        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, celular TEXT, telefone TEXT, contato TEXT)');
        $this->db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, telefone TEXT, email TEXT)');
        $this->db->query('CREATE TABLE garantias (idGarantias INTEGER PRIMARY KEY AUTOINCREMENT, refGarantia TEXT, textoGarantia TEXT)');
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY AUTOINCREMENT, clientes_id INTEGER, usuarios_id INTEGER,
            garantias_id INTEGER, status TEXT, faturado INTEGER DEFAULT 0, descricaoProduto TEXT)');
        $this->db->query('CREATE TABLE anexos (idAnexos INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, anexo TEXT, thumb TEXT, path TEXT)');
        $this->db->query("INSERT INTO clientes (idClientes, nomeCliente) VALUES (1, 'Cliente Sintetico')");
        $this->db->query("INSERT INTO usuarios (idUsuarios, nome) VALUES (1, 'Tecnico Sintetico')");
        $this->db->query("INSERT INTO os (idOs, clientes_id, usuarios_id, status, faturado, descricaoProduto) VALUES
            (1, 1, 1, 'Aberto', 0, 'Aberta'),
            (2, 1, 1, 'Cancelado', 0, 'Cancelada'),
            (3, 1, 1, 'Faturado', 1, 'Faturada'),
            (4, 1, 1, 'Aberto', 0, 'Outra OS')");

        $model = $this->makeInstance(Os_model::class);
        $model->db = $this->db;

        $this->controller = new class($model, $this->db) extends OsController {
            public $os_model;

            public $permission;

            public $db;

            public $load;

            public array $configs = ['control_editos' => '0', 'control_estoque' => '0'];

            public function __construct($model, $db)
            {
                $this->os_model = $model;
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
            }

            public function __destruct()
            {
            }

            public function logged_user($reGenToken = false)
            {
                return (object) ['level' => 1, 'usuario' => (object) ['idUsuarios' => 1, 'nome' => 'Teste']];
            }

            public function getConfig($config)
            {
                return $this->configs[$config] ?? null;
            }

            public function log_app($task, $nome_usuario = '')
            {
            }

            public function response($data = null, $http_code = null, $continue = false)
            {
                throw new RuntimeException(json_encode(['code' => $http_code, 'data' => $data], JSON_THROW_ON_ERROR));
            }
        };
    }

    protected function tearDown(): void
    {
        $this->limparRaizSintetica();
        $_POST = $this->postAnterior;
        $this->restaurarEnv('STORAGE_PATH', $this->storageAnterior);
        $this->restaurarEnv('APP_ENCRYPTION_KEY', $this->chaveAnterior);
        $this->restaurarEnv('TRIFASE_FINANCEIRO_ENABLED', $this->financeiroAnterior);
        $this->restaurarEnv('TRIFASE_ESTOQUE_ENABLED', $this->estoqueAnterior);
        parent::tearDown();
    }

    private function restaurarEnv(string $chave, mixed $valor): void
    {
        if ($valor === null) {
            unset($_ENV[$chave]);

            return;
        }
        $_ENV[$chave] = $valor;
    }

    /** Só remove o que está dentro da raiz temporária criada por este teste. */
    private function limparRaizSintetica(): void
    {
        $raiz = realpath($this->raiz);
        if ($raiz === false || strpos($raiz, sys_get_temp_dir()) !== 0) {
            return;
        }
        $itens = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($itens as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($raiz);
    }

    private function chamar(string $metodo, array $argumentos): array
    {
        try {
            $this->controller->$metodo(...$argumentos);
        } catch (RuntimeException $e) {
            return json_decode($e->getMessage(), true, flags: JSON_THROW_ON_ERROR);
        }

        $this->fail('O controller deveria responder com envelope explícito.');
    }

    private function anexoDeTeste(int $osId, string $nome = 'laudo.txt'): array
    {
        $relativo = 'anexos/12-2026/OS-' . $osId;
        $pasta = $this->raiz . '/' . $relativo;
        $this->assertTrue(mkdir($pasta, 0750, true) || is_dir($pasta));
        file_put_contents($pasta . '/' . $nome, "conteudo sintetico\n");
        $this->db->insert('anexos', ['os_id' => $osId, 'anexo' => $nome, 'thumb' => '', 'path' => $relativo]);

        return ['id' => (int) $this->db->insert_id(), 'arquivo' => $pasta . '/' . $nome];
    }

    public function testPostEmOsCanceladaLegadoRecusaAntesDeCriarDiretorio(): void
    {
        $_POST = ['userfile' => []];

        $resposta = $this->chamar('anexos_post', [2]);

        $this->assertSame(403, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertFileDoesNotExist($this->raiz . '/anexos/' . date('m-Y') . '/OS-2');
        $this->assertSame(0, (int) $this->db->count_all('anexos'));
    }

    public function testDeleteEmOsCanceladaPreservaArquivoEMetadado(): void
    {
        $anexo = $this->anexoDeTeste(2);

        $resposta = $this->chamar('anexos_delete', [2, $anexo['id']]);

        $this->assertSame(403, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testDeleteEmOsAbertaContinuaExcluindoArquivoEMetadado(): void
    {
        $anexo = $this->anexoDeTeste(1);

        $resposta = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(200, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $this->assertFileDoesNotExist($anexo['arquivo']);
        $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testOsFaturadaTecnicaComFinanceiroAtivoPermiteDelete(): void
    {
        $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = 'true';
        $anexo = $this->anexoDeTeste(3);

        $resposta = $this->chamar('anexos_delete', [3, $anexo['id']]);

        $this->assertSame(200, $resposta['code']);
        $this->assertFileDoesNotExist($anexo['arquivo']);
    }

    public function testOsCanceladaComFinanceiroAtivoContinuaRecusando(): void
    {
        $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = 'true';
        $anexo = $this->anexoDeTeste(2);

        $resposta = $this->chamar('anexos_delete', [2, $anexo['id']]);

        $this->assertSame(403, $resposta['code']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testAnexoDeOutraOsMantemErroLegadoSemApagarArquivo(): void
    {
        $anexo = $this->anexoDeTeste(4);

        $resposta = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(500, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testPermissaoEEstoqueEspecializadoPreservados(): void
    {
        $anexo = $this->anexoDeTeste(1);
        $this->controller->permission->pode = false;
        $this->assertSame(401, $this->chamar('anexos_delete', [1, $anexo['id']])['code']);
        $this->controller->permission->pode = true;

        $_ENV['TRIFASE_ESTOQUE_ENABLED'] = 'true';
        try {
            $this->assertSame(403, $this->chamar('anexos_delete', [1, $anexo['id']])['code']);
        } finally {
            unset($_ENV['TRIFASE_ESTOQUE_ENABLED']);
        }

        $this->assertFileExists($anexo['arquivo']);
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));

        $this->assertSame(404, $this->chamar('anexos_delete', [999, $anexo['id']])['code']);
    }
}
