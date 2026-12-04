<?php

require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'helpers/os_helper.php';
require_once APPPATH . 'helpers/armazenamento_helper.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_estoque_helper.php';
require_once APPPATH . 'controllers/api/v1/OsController.php';
require_once APPPATH . 'libraries/AnexoExclusao.php';
require_once __DIR__ . '/../Support/ApiEnvelope.php';

/**
 * ACH-034: anexo da OS é alteração técnica e precisa da mesma guarda de
 * editabilidade dos itens/anotações — inclusive antes de criar diretório,
 * carregar upload ou apagar arquivo, miniatura e metadado.
 *
 * O upload é um seam explícito (objeto espião compatível com
 * `armazenamentoReceber`): ele grava arquivo real só dentro da raiz temporária
 * deste teste e conta as chamadas, sem CI_Upload e sem HTTP.
 */
final class ApiOsAnexosGuardaTest extends MaposTestCase
{
    private object $controller;

    private string $raiz;

    private GlobaisSinteticas $globais;

    protected function setUp(): void
    {
        parent::setUp();

        $this->globais = new GlobaisSinteticas();
        $_ENV['APP_ENCRYPTION_KEY'] = 'chave-de-teste';
        unset($_ENV['TRIFASE_ESTOQUE_ENABLED'], $_ENV['TRIFASE_FINANCEIRO_ENABLED']);

        $this->raiz = sys_get_temp_dir() . '/mapos-anexos-' . bin2hex(random_bytes(8));
        $this->assertTrue(mkdir($this->raiz, 0750, true), 'Não foi possível criar a raiz sintética.');
        $_ENV['STORAGE_PATH'] = $this->raiz;

        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, celular TEXT, telefone TEXT, contato TEXT)');
        $this->db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, telefone TEXT, email TEXT)');
        $this->db->query('CREATE TABLE garantias (idGarantias INTEGER PRIMARY KEY AUTOINCREMENT, refGarantia TEXT, textoGarantia TEXT)');
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY AUTOINCREMENT, clientes_id INTEGER, usuarios_id INTEGER,
            garantias_id INTEGER, status TEXT, faturado INTEGER DEFAULT 0, descricaoProduto TEXT)');
        $this->db->query('CREATE TABLE anexos (idAnexos INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, anexo TEXT, url TEXT, thumb TEXT, path TEXT)');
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

            public $upload;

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
                throw new ApiEnvelope((int) $http_code, (array) $data);
            }
        };
    }

    protected function tearDown(): void
    {
        $this->limparRaizSintetica();
        $this->globais->restaurar();
        parent::tearDown();
    }

    /**
     * Só remove o que está dentro da raiz temporária deste teste, por prefixo
     * exato com separador, sem seguir symlink.
     */
    private function limparRaizSintetica(): void
    {
        $raiz = realpath($this->raiz);
        $base = realpath(sys_get_temp_dir());
        if ($raiz === false || $base === false || ! str_starts_with($raiz, $base . DIRECTORY_SEPARATOR)) {
            return;
        }

        $itens = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($itens as $item) {
            $caminho = $item->getPathname();
            if (! str_starts_with($caminho, $raiz . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if ($item->isLink() || $item->isFile()) {
                unlink($caminho);
            } elseif ($item->isDir()) {
                rmdir($caminho);
            }
        }
        rmdir($raiz);
    }

    private function criarTabelasExclusaoIntegral(): void
    {
        $this->db->query('CREATE TABLE cobrancas (idCobranca INTEGER PRIMARY KEY, os_id INTEGER, status TEXT)');
        $this->db->query('CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY, estoque INTEGER)');
        $this->db->query('CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY, os_id INTEGER, produtos_id INTEGER, quantidade INTEGER)');
        $this->db->query('CREATE TABLE servicos_os (idServicos_os INTEGER PRIMARY KEY, os_id INTEGER)');
        $this->db->query('CREATE TABLE anotacoes_os (idAnotacoes INTEGER PRIMARY KEY, os_id INTEGER)');
    }

    public function testExclusaoIntegralRecusaTransacaoDoChamador(): void
    {
        $this->criarTabelasExclusaoIntegral();
        $pasta = $this->raiz . '/anexos/OS-1';
        self::assertTrue(mkdir($pasta, 0750, true));
        $arquivo = $pasta . '/laudo.txt';
        self::assertSame(5, file_put_contents($arquivo, 'laudo'));
        $hash = hash_file('sha256', $arquivo);
        $this->db->insert('anexos', ['idAnexos' => 1, 'os_id' => 1, 'anexo' => 'laudo.txt', 'path' => 'anexos/OS-1']);
        self::assertTrue($this->db->trans_begin());
        try {
            $this->db->where('idOs', 4)->update('os', ['descricaoProduto' => 'Alteração do chamador']);
            $resposta = $this->chamar('index_delete', [1]);
            self::assertSame(409, $resposta['code']);
            self::assertFalse($resposta['data']['status']);
            self::assertTrue($this->db->trans_active());
            self::assertSame('Alteração do chamador', $this->db->get_where('os', ['idOs' => 4])->row()->descricaoProduto);
            self::assertSame(1, $this->db->where('idOs', 1)->count_all_results('os'));
            self::assertSame(1, $this->db->where('idAnexos', 1)->count_all_results('anexos'));
            self::assertSame($hash, hash_file('sha256', $arquivo));
        } finally {
            $this->db->trans_rollback();
        }
        self::assertFalse($this->db->trans_active());
        self::assertSame('Outra OS', $this->db->get_where('os', ['idOs' => 4])->row()->descricaoProduto);
    }

    public function testExclusaoIntegralBeginFalsoPreservaDadosEArquivo(): void
    {
        $this->criarTabelasExclusaoIntegral();
        $pasta = $this->raiz . '/anexos/OS-1';
        self::assertTrue(mkdir($pasta, 0750, true));
        $arquivo = $pasta . '/laudo.txt';
        self::assertSame(5, file_put_contents($arquivo, 'laudo'));
        $hash = hash_file('sha256', $arquivo);
        $this->db->insert('anexos', ['idAnexos' => 1, 'os_id' => 1, 'anexo' => 'laudo.txt', 'path' => 'anexos/OS-1']);
        $this->db->trans_off();
        try {
            $resposta = $this->chamar('index_delete', [1]);
        } finally {
            $this->db->trans_enabled = true;
        }
        self::assertSame(500, $resposta['code']);
        self::assertFalse($resposta['data']['status']);
        self::assertSame(1, $this->db->where('idOs', 1)->count_all_results('os'));
        self::assertSame(1, $this->db->where('idAnexos', 1)->count_all_results('anexos'));
        self::assertSame($hash, hash_file('sha256', $arquivo));
    }

    public function testExclusaoIntegralCommitFalsoPreservaDadosEArquivo(): void
    {
        $this->criarTabelasExclusaoIntegral();
        $pasta = $this->raiz . '/anexos/OS-1';
        self::assertTrue(mkdir($pasta, 0750, true));
        $arquivo = $pasta . '/laudo.txt';
        self::assertSame(5, file_put_contents($arquivo, 'laudo'));
        $hash = hash_file('sha256', $arquivo);
        $this->db->insert('anexos', ['idAnexos' => 1, 'os_id' => 1, 'anexo' => 'laudo.txt', 'path' => 'anexos/OS-1']);
        $debug = $this->db->db_debug;
        $this->db->query('PRAGMA foreign_keys=ON');
        $this->db->query('CREATE TABLE lab_commit_guard (id INTEGER PRIMARY KEY, os_id INTEGER NOT NULL REFERENCES os(idOs) DEFERRABLE INITIALLY DEFERRED)');
        $this->db->insert('lab_commit_guard', ['id' => 1, 'os_id' => 1]);
        $this->db->db_debug = false;
        set_error_handler(static fn (int $errno, string $errstr): bool => true, E_WARNING);
        try {
            $resposta = $this->chamar('index_delete', [1]);
        } finally {
            restore_error_handler();
            $this->db->db_debug = $debug;
        }
        self::assertSame(500, $resposta['code']);
        self::assertFalse($resposta['data']['status']);
        self::assertSame(1, $this->db->where('idOs', 1)->count_all_results('os'));
        self::assertSame(1, $this->db->where('idAnexos', 1)->count_all_results('anexos'));
        self::assertSame($hash, hash_file('sha256', $arquivo));
    }

    private function chamar(string $metodo, array $argumentos): array
    {
        return ApiEnvelope::capturar(fn () => $this->controller->$metodo(...$argumentos));
    }

    /**
     * Seam de upload: compatível com armazenamentoReceber(), grava um .txt real
     * dentro da pasta configurada e conta initialize/do_upload.
     */
    private function espiaoDeUpload(): object
    {
        $espiao = new class() {
            public array $config = [];

            public int $inicializacoes = 0;

            public int $envios = 0;

            public string $erro = '';

            private array $dados = [];

            public function initialize(array $config): bool
            {
                $this->inicializacoes++;
                $this->config = $config;

                return true;
            }

            public function do_upload(string $campo = 'userfile'): bool
            {
                $this->envios++;
                $pasta = rtrim((string) ($this->config['upload_path'] ?? ''), '/');
                if ($pasta === '' || ! is_dir($pasta)) {
                    $this->erro = 'Pasta de upload indisponível.';

                    return false;
                }

                $nome = 'laudo-' . bin2hex(random_bytes(4)) . '.txt';
                $caminho = $pasta . '/' . $nome;
                file_put_contents($caminho, "conteudo sintetico de laudo\n");
                $this->dados = [
                    'file_name' => $nome,
                    'full_path' => $caminho,
                    'file_path' => $pasta . '/',
                    'file_ext' => '.txt',
                    'is_image' => 0,
                    'orig_name' => 'laudo.txt',
                ];

                return true;
            }

            public function display_errors(string $open = '<p>', string $close = '</p>'): string
            {
                return $this->erro;
            }

            public function data(): array
            {
                return $this->dados;
            }
        };

        $this->controller->upload = $espiao;

        return $espiao;
    }

    private function anexoDeTeste(int $osId, string $nome = 'laudo.txt', bool $comThumb = false): array
    {
        $relativo = 'anexos/12-2026/OS-' . $osId;
        $pasta = $this->raiz . '/' . $relativo;
        if (! is_dir($pasta . '/thumbs')) {
            $this->assertTrue(@mkdir($pasta . '/thumbs', 0750, true) || is_dir($pasta . '/thumbs'));
        }
        file_put_contents($pasta . '/' . $nome, "conteudo sintetico\n");
        $thumb = '';
        if ($comThumb) {
            $thumb = 'thumb_' . $nome;
            file_put_contents($pasta . '/thumbs/' . $thumb, "miniatura sintetica\n");
        }
        $this->db->insert('anexos', ['os_id' => $osId, 'anexo' => $nome, 'thumb' => $thumb, 'path' => $relativo]);

        return [
            'id' => (int) $this->db->insert_id(),
            'arquivo' => $pasta . '/' . $nome,
            'thumb' => $comThumb ? $pasta . '/thumbs/' . $thumb : null,
        ];
    }

    public function testPostEmOsCanceladaNaoCriaPastaNemChamaUpload(): void
    {
        $espiao = $this->espiaoDeUpload();
        $_POST = ['userfile' => []];
        $_FILES = ['userfile' => ['name' => 'laudo.txt', 'type' => 'text/plain', 'tmp_name' => '', 'error' => 0, 'size' => 10]];

        $resposta = $this->chamar('anexos_post', [2]);

        $this->assertSame(403, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame(0, $espiao->inicializacoes, 'initialize não pode ser chamado');
        $this->assertSame(0, $espiao->envios, 'do_upload não pode ser chamado');
        $this->assertDirectoryDoesNotExist($this->raiz . '/anexos/' . date('m-Y') . '/OS-2');
        $this->assertSame(0, (int) $this->db->count_all('anexos'));
    }

    public function testPostEmOsAbertaAnexaArquivoRealDentroDaRaizSintetica(): void
    {
        $espiao = $this->espiaoDeUpload();
        $_POST = ['userfile' => []];
        $_FILES = ['userfile' => ['name' => 'laudo.txt', 'type' => 'text/plain', 'tmp_name' => '', 'error' => 0, 'size' => 10]];

        $resposta = $this->chamar('anexos_post', [1]);

        $this->assertSame(201, $resposta['code']);
        $this->assertTrue($resposta['data']['status']);
        $this->assertSame(1, $espiao->inicializacoes);
        $this->assertSame(1, $espiao->envios);
        $linha = $this->db->where('os_id', 1)->get('anexos')->row();
        $this->assertNotNull($linha);
        $arquivo = $this->raiz . '/' . $linha->path . '/' . $linha->anexo;
        $this->assertFileExists($arquivo);
        $this->assertStringStartsWith(realpath($this->raiz) . DIRECTORY_SEPARATOR, realpath($arquivo));
    }

    public function testDeleteEmOsCanceladaPreservaArquivoMiniaturaEMetadado(): void
    {
        $anexo = $this->anexoDeTeste(2, 'laudo.txt', true);

        $resposta = $this->chamar('anexos_delete', [2, $anexo['id']]);

        $this->assertSame(403, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertFileExists($anexo['thumb']);
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testDeleteEmOsAbertaApagaArquivoMiniaturaEMetadado(): void
    {
        $anexo = $this->anexoDeTeste(1, 'laudo.txt', true);

        $resposta = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(200, $resposta['code']);
        $this->assertFileDoesNotExist($anexo['arquivo']);
        $this->assertFileDoesNotExist($anexo['thumb']);
        $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testPoliticaTecnicaNasVariantesDeConfiguracao(): void
    {
        // Faturada no legado (control_editos=0): recusa.
        $faturada = $this->anexoDeTeste(3);
        $this->assertSame(403, $this->chamar('anexos_delete', [3, $faturada['id']])['code']);
        $this->assertFileExists($faturada['arquivo']);

        // Faturada com financeiro ativo: operação técnica permitida.
        $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = 'true';
        try {
            $this->assertSame(200, $this->chamar('anexos_delete', [3, $faturada['id']])['code']);
            $this->assertFileDoesNotExist($faturada['arquivo']);

            // Cancelada continua recusada mesmo com financeiro ativo.
            $cancelada = $this->anexoDeTeste(2);
            $this->assertSame(403, $this->chamar('anexos_delete', [2, $cancelada['id']])['code']);
            $this->assertFileExists($cancelada['arquivo']);
        } finally {
            unset($_ENV['TRIFASE_FINANCEIRO_ENABLED']);
        }

        // Legado com control_editos=1: faturada passa a ser editável.
        $outra = $this->anexoDeTeste(3);
        $this->controller->configs['control_editos'] = '1';
        try {
            $this->assertSame(200, $this->chamar('anexos_delete', [3, $outra['id']])['code']);
        } finally {
            $this->controller->configs['control_editos'] = '0';
        }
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

    public function testPermissaoEstoqueEOsInexistente(): void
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

        // OS inexistente: a guarda introduz 404 aqui (antes caía no 500 de
        // "Erro ao tentar excluir anexo"). É mudança incidental de contrato, não
        // preservação da semântica anterior.
        $this->assertSame(404, $this->chamar('anexos_delete', [999, $anexo['id']])['code']);
    }

    public function testDeleteFalhaBancoPreservaConteudoAnexo(): void
    {
        $anexo = $this->anexoDeTeste(1, 'falha-db.txt', true);
        $original = hash_file('sha256', $anexo['arquivo']);
        $thumb = hash_file('sha256', $anexo['thumb']);
        $this->db->query("CREATE TRIGGER bloquear_delete_anexo BEFORE DELETE ON anexos BEGIN SELECT RAISE(ABORT, 'bloqueio sintetico'); END");
        $debug = $this->db->db_debug;
        set_error_handler(static fn (int $errno, string $errstr): bool => true, E_WARNING);
        try {
            $this->db->db_debug = false;
            $r = $this->chamar('anexos_delete', [1, $anexo['id']]);
            $this->assertSame(500, $r['code']);
            $this->assertFalse($r['data']['status']);
            $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
            $this->assertFileExists($anexo['arquivo']);
            $this->assertFileExists($anexo['thumb']);
            $this->assertSame($original, hash_file('sha256', $anexo['arquivo']));
            $this->assertSame($thumb, hash_file('sha256', $anexo['thumb']));
        } finally {
            restore_error_handler();
            $this->db->db_debug = $debug;
            $this->db->query('DROP TRIGGER IF EXISTS bloquear_delete_anexo');
        }
    }

    public function testDeleteCompartilhadoPreservaArquivoEConservaOutraLinha(): void
    {
        $anexo = $this->anexoDeTeste(1, 'compartilhado.txt', true);
        $linha = $this->db->where('idAnexos', $anexo['id'])->get('anexos')->row();
        $this->db->insert('anexos', ['os_id' => 4, 'anexo' => $linha->anexo, 'thumb' => $linha->thumb, 'path' => $linha->path]);
        $outra = (int) $this->db->insert_id();

        $r = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(200, $r['code']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertFileExists($anexo['thumb']);
        $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
        $this->assertSame(1, (int) $this->db->where('idAnexos', $outra)->count_all_results('anexos'));
    }

    public function testDeleteArquivoAusenteRemoveMetadado(): void
    {
        $this->db->insert('anexos', ['os_id' => 1, 'anexo' => 'nao-existe.txt', 'thumb' => '', 'path' => 'anexos/12-2026/OS-1']);
        $id = (int) $this->db->insert_id();

        $r = $this->chamar('anexos_delete', [1, $id]);

        $this->assertSame(200, $r['code']);
        $this->assertSame(0, (int) $this->db->where('idAnexos', $id)->count_all_results('anexos'));
    }

    public function testDeleteComPathInvalidoPreservaMetadado(): void
    {
        $fora = sys_get_temp_dir() . '/mapos-fora-' . bin2hex(random_bytes(4)) . '.txt';
        file_put_contents($fora, 'fora');
        $this->db->insert('anexos', ['os_id' => 1, 'anexo' => basename($fora), 'thumb' => '', 'path' => dirname($fora)]);
        $id = (int) $this->db->insert_id();
        try {
            $r = $this->chamar('anexos_delete', [1, $id]);
            $this->assertSame(500, $r['code']);
            $this->assertFileExists($fora);
            $this->assertSame(1, (int) $this->db->where('idAnexos', $id)->count_all_results('anexos'));
        } finally {
            @unlink($fora);
        }
    }

    public function testDeleteComSymlinkPreservaAlvoEMetadado(): void
    {
        $alvo = $this->raiz . '/alvo.txt';
        file_put_contents($alvo, 'alvo');
        $rel = 'anexos/12-2026/OS-1';
        $pasta = $this->raiz . '/' . $rel;
        mkdir($pasta, 0750, true);
        symlink($alvo, $pasta . '/link.txt');
        $this->db->insert('anexos', ['os_id' => 1, 'anexo' => 'link.txt', 'thumb' => '', 'path' => $rel]);
        $id = (int) $this->db->insert_id();

        $r = $this->chamar('anexos_delete', [1, $id]);

        $this->assertSame(500, $r['code']);
        $this->assertFileExists($alvo);
        $this->assertTrue(is_link($pasta . '/link.txt'));
        $this->assertSame(1, (int) $this->db->where('idAnexos', $id)->count_all_results('anexos'));
    }

    public function testDeleteFalhaUnlinkAvisaERetemArquivo(): void
    {
        $anexo = $this->anexoDeTeste(1, 'sem-permissao.txt', true);
        $pasta = dirname($anexo['arquivo']);
        $thumbs = $pasta . '/thumbs';
        chmod($pasta, 0500);
        chmod($thumbs, 0500);
        try {
            $r = $this->chamar('anexos_delete', [1, $anexo['id']]);
            $this->assertSame(500, $r['code']);
            $this->assertFalse($r['data']['status']);
            $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
            $this->assertFileExists($anexo['arquivo']);
            $this->assertFileExists($anexo['thumb']);
        } finally {
            chmod($pasta, 0750);
            chmod($thumbs, 0750);
        }
    }

    public function testRemoverRegistroAnexoCondicionaAoSnapshot(): void
    {
        $anexo = $this->anexoDeTeste(1, 'snapshot.txt', true);
        $snapshot = $this->db->where('idAnexos', $anexo['id'])->get('anexos')->row();
        if (! method_exists(AnexoExclusao::class, 'removerRegistro')) {
            $this->markTestSkipped('Método novo; interface do candidato.');
        }
        $metodo = new ReflectionMethod(AnexoExclusao::class, 'removerRegistro');

        $this->assertTrue($metodo->invoke(new AnexoExclusao($this->db), $snapshot, 1));
        $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testRemoverRegistroAnexoPathAlteradoPreserva(): void
    {
        $anexo = $this->anexoDeTeste(1, 'path-snap.txt', false);
        $snapshot = $this->db->where('idAnexos', $anexo['id'])->get('anexos')->row();
        $this->db->where('idAnexos', $anexo['id'])->update('anexos', ['path' => strtoupper((string) $snapshot->path)]);
        if (! method_exists(AnexoExclusao::class, 'removerRegistro')) {
            $this->markTestSkipped('Método novo; interface do candidato.');
        }
        $metodo = new ReflectionMethod(AnexoExclusao::class, 'removerRegistro');

        $this->assertFalse($metodo->invoke(new AnexoExclusao($this->db), $snapshot, 1));
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testRemoverRegistroAnexoThumbNuloNaoConfundeComVazio(): void
    {
        $this->db->insert('anexos', ['os_id' => 1, 'anexo' => 'sem-thumb.txt', 'thumb' => null, 'path' => 'anexos/12-2026/OS-1']);
        $id = (int) $this->db->insert_id();
        $snapshot = $this->db->where('idAnexos', $id)->get('anexos')->row();
        $this->db->where('idAnexos', $id)->update('anexos', ['thumb' => '']);
        if (! method_exists(AnexoExclusao::class, 'removerRegistro')) {
            $this->markTestSkipped('Método novo; interface do candidato.');
        }
        $metodo = new ReflectionMethod(AnexoExclusao::class, 'removerRegistro');

        $this->assertFalse($metodo->invoke(new AnexoExclusao($this->db), $snapshot, 1));
        $this->assertSame(1, (int) $this->db->where('idAnexos', $id)->count_all_results('anexos'));
    }

    public function testDeleteComAliasAbsolutoPreservaArquivo(): void
    {
        $anexo = $this->anexoDeTeste(1, 'alias.txt', true);
        $this->db->insert('anexos', ['os_id' => 4, 'anexo' => 'alias.txt', 'thumb' => 'thumb_alias.txt', 'path' => dirname($anexo['arquivo'])]);
        $outra = (int) $this->db->insert_id();

        $r = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(200, $r['code']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertFileExists($anexo['thumb']);
        $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
        $this->assertSame(1, (int) $this->db->where('idAnexos', $outra)->count_all_results('anexos'));
    }

    public function testDeleteForaDaSubarvoreAnexosPreserva(): void
    {
        $dir = $this->raiz . '/documentos';
        mkdir($dir, 0750);
        file_put_contents($dir . '/fora.txt', 'fora');
        $this->db->insert('anexos', ['os_id' => 1, 'anexo' => 'fora.txt', 'thumb' => '', 'path' => 'documentos']);
        $id = (int) $this->db->insert_id();

        $r = $this->chamar('anexos_delete', [1, $id]);

        $this->assertSame(500, $r['code']);
        $this->assertFileExists($dir . '/fora.txt');
        $this->assertSame(1, (int) $this->db->where('idAnexos', $id)->count_all_results('anexos'));
    }

    public function testDeleteComPaiSemPermissaoPreserva(): void
    {
        $anexo = $this->anexoDeTeste(1, 'sem-leitura.txt', true);
        $pasta = dirname($anexo['arquivo']);
        $hash = hash_file('sha256', $anexo['arquivo']);
        chmod($pasta, 0000);
        try {
            $r = $this->chamar('anexos_delete', [1, $anexo['id']]);
            $this->assertSame(500, $r['code']);
        } finally {
            chmod($pasta, 0750);
        }

        $this->assertFileExists($anexo['arquivo']);
        $this->assertSame($hash, hash_file('sha256', $anexo['arquivo']));
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testDeleteComAliasBasenameEmOutraRowPreserva(): void
    {
        $anexo = $this->anexoDeTeste(1, 'alias.txt', true);
        $this->db->insert('anexos', [
            'os_id' => 4,
            'anexo' => 'sub/alias.txt',
            'thumb' => 'sub/thumb_alias.txt',
            'path' => dirname($anexo['arquivo']),
        ]);
        $outra = (int) $this->db->insert_id();

        $r = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(200, $r['code']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertFileExists($anexo['thumb']);
        $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
        $this->assertSame(1, (int) $this->db->where('idAnexos', $outra)->count_all_results('anexos'));
    }

    public function testDeleteComArquivoCaseOnlyPreserva(): void
    {
        $anexo = $this->anexoDeTeste(1, 'Laudo.txt', false);
        $this->db->where('idAnexos', $anexo['id'])->update('anexos', ['anexo' => 'laudo.txt']);

        $r = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(500, $r['code']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertSame(1, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testDeleteComHardlinkPreserva(): void
    {
        $anexo = $this->anexoDeTeste(1, 'hardlink.txt', false);
        $this->assertTrue(link($anexo['arquivo'], $anexo['arquivo'] . '.hard'));

        $r = $this->chamar('anexos_delete', [1, $anexo['id']]);

        $this->assertSame(200, $r['code']);
        $this->assertFileExists($anexo['arquivo']);
        $this->assertSame(0, (int) $this->db->where('idAnexos', $anexo['id'])->count_all_results('anexos'));
    }

    public function testFinalizarReconsultaSharedInseridoAposPlano(): void
    {
        $servico = new AnexoExclusao($this->db);

        // Controle: sem nova referência após o plano, o arquivo exclusivo sai.
        $controle = $this->anexoDeTeste(1, 'controle.txt', false);
        $planoControle = $servico->planejarAnexos($this->db->where('idAnexos', $controle['id'])->get('anexos')->result());
        $this->assertTrue($planoControle['valido']);
        $this->assertTrue($this->db->where('idAnexos', $controle['id'])->where('os_id', 1)->delete('anexos'));
        $this->assertSame(1, (int) $this->db->affected_rows());
        $finalControle = $servico->finalizarAnexos($planoControle);
        $this->assertFileDoesNotExist($controle['arquivo']);
        $this->assertSame(1, $finalControle['removidos']);
        $this->assertSame([], $finalControle['compartilhados']);

        // Caso com nova referência (alias basename em outro path): mantém.
        $anexo = $this->anexoDeTeste(1, 'reconsulta.txt', false);
        $plano = $servico->planejarAnexos($this->db->where('idAnexos', $anexo['id'])->get('anexos')->result());
        $this->assertTrue($plano['valido']);
        $this->assertTrue($this->db->where('idAnexos', $anexo['id'])->where('os_id', 1)->delete('anexos'));
        $this->assertSame(1, (int) $this->db->affected_rows());
        $this->db->insert('anexos', ['os_id' => 9, 'anexo' => 'sub/reconsulta.txt', 'thumb' => '', 'path' => 'anexos/12-2026/OS-9']);
        $final = $servico->finalizarAnexos($plano);

        $this->assertFileExists($anexo['arquivo']);
        $this->assertNotEmpty($final['compartilhados']);
        $this->assertSame([], $final['retidos']);
    }
}
