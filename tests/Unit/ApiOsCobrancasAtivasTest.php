<?php

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class ApiOsCobrancasAtivasTest extends MaposTestCase
{
    public function testExclusaoPreservaOsComCobrancaNaoCancelada(): void
    {
        $env = $_ENV;
        try {
            $_ENV['TRIFASE_ESTOQUE_ENABLED'] = '0';
            $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = '0';
            $_ENV['APP_ENCRYPTION_KEY'] = 'synthetic-test-only';
            require_once APPPATH . 'models/Os_model.php';
            require_once APPPATH . 'helpers/api_helper.php';
            require_once APPPATH . 'controllers/api/v1/OsController.php';

            foreach ([
                'CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY, celular TEXT, telefone TEXT, contato TEXT)',
                'CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY, nome TEXT, telefone TEXT, email TEXT)',
                'CREATE TABLE garantias (idGarantias INTEGER PRIMARY KEY, refGarantia TEXT, textoGarantia TEXT)',
                'CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, usuarios_id INTEGER, garantias_id INTEGER, status TEXT, faturado INTEGER)',
                'CREATE TABLE cobrancas (idCobranca INTEGER PRIMARY KEY, os_id INTEGER, status TEXT)',
                'CREATE INDEX fk_cobrancas_os1 ON cobrancas(os_id)',
                'CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY)',
                'CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY, os_id INTEGER, produtos_id INTEGER)',
                'CREATE TABLE servicos_os (os_id INTEGER)',
                'CREATE TABLE anexos (os_id INTEGER)',
                "INSERT INTO clientes VALUES (1, 'fake', 'fake', 'fake')",
                "INSERT INTO usuarios VALUES (1, 'fake', 'fake', 'fake')",
            ] as $sql) {
                $this->db->query($sql);
            }
            $model = $this->makeInstance(Os_model::class);
            $this->setPrivateProperty($model, 'db', $this->db);
            $controller = new class extends OsController {
                public $os_model;
                public $permission;
                public $db;
                public array $audit = [];
                public array $reply = [];
                public function __construct() {}
                public function __destruct() {}
                public function logged_user($reGenToken = false) { return (object) ['level' => 1]; }
                public function log_app($task, $nome_usuario = '') { $this->audit[] = $task; }
                public function response($data = null, $http_code = null, $continue = false)
                {
                    $this->reply = ['http' => $http_code, 'data' => $data];
                    throw new class extends RuntimeException {};
                }
            };
            $controller->db = $this->db;
            $controller->os_model = $model;
            $controller->permission = new class {
                public function checkPermission($p, $name) {
                    if ($name !== 'dOs') { throw new LogicException('unexpected permission'); }
                    return true;
                }
            };
            $cases = [
                'cancelada primeiro' => [[[10, 'canceled'], [20, 'waiting']], false],
                'ativa primeiro' => [[[10, 'waiting'], [20, 'canceled']], false],
                'insercao reversa' => [[[20, 'canceled'], [10, 'waiting']], false],
                'waiting' => [[[10, 'waiting']], false],
                'null' => [[[10, null]], false],
                'desconhecido' => [[[10, 'unknown']], false],
                'sem cobranca' => [[], true],
                'cancelada' => [[[10, 'canceled']], true],
                'duas canceladas' => [[[10, 'canceled'], [20, 'canceled']], true],
            ];
            foreach ($cases as $name => [$rows, $allowed]) {
                $this->db->query('DELETE FROM cobrancas');
                $this->db->query('DELETE FROM os');
                $this->db->query("INSERT INTO os VALUES (1,1,1,NULL,'Aberto',0)");
                foreach ($rows as [$id, $status]) {
                    $this->db->query('INSERT INTO cobrancas VALUES (?,1,?)', [$id, $status]);
                }
                $before = $this->db->query('SELECT idCobranca,os_id,status FROM cobrancas ORDER BY idCobranca')->result_array();
                $osBefore = $this->db->query('SELECT * FROM os')->result_array();
                $controller->audit = [];
                $controller->reply = [];
                try {
                    $controller->index_delete(1);
                    self::fail("$name: resposta ausente");
                } catch (RuntimeException $e) {
                    if ($controller->reply === []) { throw $e; }
                }
                $after = $this->db->query('SELECT idCobranca,os_id,status FROM cobrancas ORDER BY idCobranca')->result_array();
                $osAfter = $this->db->query('SELECT * FROM os')->result_array();
                self::assertSame($allowed ? 200 : 400, $controller->reply['http'], $name);
                self::assertSame($allowed, $controller->reply['data']['status'], $name);
                self::assertSame($allowed ? [] : $before, $after, $name);
                self::assertSame($allowed ? [] : $osBefore, $osAfter, $name);
                if (! $allowed) { self::assertSame([], $controller->audit, $name); }
            }
        } finally {
            $_ENV = $env;
        }
    }
}
