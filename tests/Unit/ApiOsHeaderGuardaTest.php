<?php

require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'helpers/os_helper.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_estoque_helper.php';
require_once APPPATH . 'controllers/api/v1/OsController.php';
require_once __DIR__ . '/../Support/ApiEnvelope.php';

/**
 * ACH-031: edição de cabeçalho de OS faturada/cancelada no legado.
 *
 * Limite declarado: `index_put` relê o corpo de `php://input`, que no SAPI CLI
 * é sempre vazio (`php://stdin` é outro fluxo). Por isso este teste prova a
 * **guarda** — que responde antes de qualquer leitura de corpo ou escrita — e
 * confere o snapshot intacto. O caminho de escrita (preservação de `faturado`)
 * não é executado aqui; fica registrado como lacuna no relatório.
 */
final class ApiOsHeaderGuardaTest extends MaposTestCase
{
    private object $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, celular TEXT, telefone TEXT, contato TEXT)');
        $this->db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, telefone TEXT, email TEXT)');
        $this->db->query('CREATE TABLE garantias (idGarantias INTEGER PRIMARY KEY AUTOINCREMENT, refGarantia TEXT, textoGarantia TEXT)');
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY AUTOINCREMENT, clientes_id INTEGER, usuarios_id INTEGER,
            garantias_id INTEGER, dataInicial TEXT, dataFinal TEXT, garantia INTEGER, descricaoProduto TEXT, defeito TEXT,
            status TEXT, observacoes TEXT, laudoTecnico TEXT, faturado INTEGER DEFAULT 0, lancamento TEXT)');
        $this->db->query("INSERT INTO clientes (idClientes, nomeCliente) VALUES (1, 'Cliente Sintetico')");
        $this->db->query("INSERT INTO usuarios (idUsuarios, nome) VALUES (1, 'Tecnico Sintetico')");
        $this->db->query("INSERT INTO os (idOs, clientes_id, usuarios_id, dataInicial, dataFinal, garantia, descricaoProduto,
            defeito, status, observacoes, laudoTecnico, faturado, lancamento) VALUES
            (1, 1, 1, '2026-11-01', '2026-11-20', 90, 'Placa', 'Defeito', 'Finalizado', 'Obs', 'Laudo', 1, 'LANC-1'),
            (2, 1, 1, '2026-11-01', '2026-11-20', 90, 'Placa', 'Defeito', 'Cancelado', 'Obs', 'Laudo', 1, 'LANC-2'),
            (3, 1, 1, '2026-11-01', '2026-11-20', 90, 'Placa', 'Defeito', 'Aberto', 'Obs', 'Laudo', 0, 'LANC-3')");

        $modelo = $this->makeInstance(Os_model::class);
        $modelo->db = $this->db;

        $this->controller = new class($modelo, $this->db) extends OsController {
            public $os_model;

            public $permission;

            public $db;

            public $load;

            public array $configs = ['control_editos' => '0', 'control_estoque' => '0',
                'os_notification' => 'nenhum', 'email_automatico' => '0'];

            public function __construct($modelo, $db)
            {
                $this->os_model = $modelo;
                $this->db = $db;
                $this->permission = new class() {
                    public bool $pode = true;

                    public function checkPermission($permission, $acao): bool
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

    private function chamar(int $id): array
    {
        return ApiEnvelope::capturar(fn () => $this->controller->index_put($id));
    }

    private function os(int $id): array
    {
        return (array) $this->db->get_where('os', ['idOs' => $id])->row_array();
    }

    public function testOsFaturadaNoLegadoRecusaSemEscrever(): void
    {
        $antes = $this->os(1);

        $resposta = $this->chamar(1);

        $this->assertSame(403, $resposta['code']);
        $this->assertFalse($resposta['data']['status']);
        $this->assertSame('Esta OS está faturada ou cancelada e não pode mais ser alterada.', $resposta['data']['message']);
        $this->assertSame($antes, $this->os(1));
        $this->assertSame(1, (int) $this->os(1)['faturado']);
        $this->assertSame('LANC-1', $this->os(1)['lancamento']);
    }

    public function testOsCanceladaNoLegadoRecusaSemEscrever(): void
    {
        $antes = $this->os(2);

        $resposta = $this->chamar(2);

        $this->assertSame(403, $resposta['code']);
        $this->assertSame($antes, $this->os(2));
    }

    public function testOsAbertaPassaDaGuardaELeOBodyVazio(): void
    {
        // Sem corpo no CLI, a OS aberta segue até a validação de campos e
        // responde 400 — prova de que a guarda não bloqueia OS editável.
        $antes = $this->os(3);
        $resposta = $this->chamar(3);

        $this->assertSame(400, $resposta['code']);
        $this->assertSame($antes, $this->os(3), 'A resposta 400 não pode alterar a OS');
    }

    public function testSemPermissaoEEstoquePreservados(): void
    {
        $this->controller->permission->pode = false;
        $this->assertSame(401, $this->chamar(1)['code']);
        $this->controller->permission->pode = true;

        $_ENV['TRIFASE_ESTOQUE_ENABLED'] = 'true';
        try {
            $this->assertSame(403, $this->chamar(1)['code']);
        } finally {
            unset($_ENV['TRIFASE_ESTOQUE_ENABLED']);
        }

        $this->assertSame(1, (int) $this->os(1)['faturado']);
    }
}
