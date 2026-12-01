<?php

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class ApiOsFaturaBaixadaTest extends MaposTestCase
{
    public function testExclusaoFaturada(): void
    {
        $previousEnv = [];
        foreach (['APP_ENCRYPTION_KEY', 'TRIFASE_ESTOQUE_ENABLED', 'TRIFASE_FINANCEIRO_ENABLED'] as $key) {
            $previousEnv[$key] = [array_key_exists($key, $_ENV), $_ENV[$key] ?? null];
        }
        try {
            require_once APPPATH . 'helpers/os_helper.php';
            require_once APPPATH . 'models/Os_model.php';
            require_once APPPATH . 'controllers/api/v1/OsController.php';
            $_ENV['APP_ENCRYPTION_KEY'] = 'synthetic';
            foreach (['baixado', 'aberto', 'estoque_ativo', 'historico_financeiro', 'id_vinculado', 'descricao', 'cobranca_cancelada'] as $case) {
                $db = maposTestDatabase();
                foreach ([
                    'CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY, nomeCliente TEXT, celular TEXT, telefone TEXT, contato TEXT)',
                    'CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY, nome TEXT, telefone TEXT, email TEXT)',
                    'CREATE TABLE garantias (idGarantias INTEGER PRIMARY KEY, refGarantia TEXT, textoGarantia TEXT)',
                    'CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, usuarios_id INTEGER, garantias_id INTEGER, status TEXT, faturado INTEGER, lancamento INTEGER)',
                    'CREATE TABLE cobrancas (idCobranca INTEGER PRIMARY KEY, os_id INTEGER, status TEXT)',
                    'CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY, descricao TEXT, baixado INTEGER, clientes_id INTEGER)',
                    'CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY)',
                    'CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY, os_id INTEGER, produtos_id INTEGER, quantidade INTEGER)',
                    'CREATE TABLE servicos_os (os_id INTEGER)', 'CREATE TABLE anexos (os_id INTEGER)',
                    "INSERT INTO clientes VALUES (1,'Sintetico','','','')", "INSERT INTO usuarios VALUES (1,'Operador','','')",
                    "INSERT INTO os VALUES (7,1,1,NULL,'Faturado',1,11)",
                ] as $sql) { $db->query($sql); }
                $paid = $case === 'aberto' ? 0 : 1;
                $description = $case === 'id_vinculado' ? 'Outra descrição' : 'Fatura de OS - #7';
                $db->query('INSERT INTO lancamentos VALUES (11,?,?,1)', [$description, $paid]);
                if ($case === 'baixado') { $db->query('INSERT INTO servicos_os VALUES (7)'); }
                if ($case === 'descricao') { $db->query('UPDATE os SET lancamento = NULL'); }
                if ($case === 'cobranca_cancelada') { $db->query("INSERT INTO cobrancas VALUES (8,7,'canceled')"); }
                if ($case === 'historico_financeiro') {
                    $db->query('CREATE TABLE trifase_financeiro_obrigacoes (os_id INTEGER)');
                    $db->query('INSERT INTO trifase_financeiro_obrigacoes VALUES (7)');
                }
                $db->data_cache = [];
                $_ENV['TRIFASE_ESTOQUE_ENABLED'] = $case === 'estoque_ativo' ? 'true' : 'false';
                $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = 'true';
                $model = $this->makeInstance(Os_model::class);
                $this->setPrivateProperty($model, 'db', $db);
                $permission = new class { public function checkPermission($level, $permission) { return $permission === 'dOs'; } };
                $controller = new class($model, $permission, $db) extends OsController {
                    public $os_model; public $permission; public $db; public array $audit = [];
                    public function __construct($model, $permission, $db) { $this->os_model = $model; $this->permission = $permission; $this->db = $db; }
                    public function __destruct() {}
                    public function logged_user($reGenToken = false) { return (object) ['level' => 1]; }
                    public function log_app($task, $nome_usuario = '') { $this->audit[] = $task; }
                    public function response($data = null, $http_code = null, $continue = false) {
                        $property = new ReflectionProperty(OsController::class, 'financeiroLock');
                        $lock = $property->getValue($this);
                        if ($lock !== null) { $lock->finalizar(($http_code ?? 200) < 400 && (!is_array($data) || ($data['status'] ?? true) !== false)); $property->setValue($this, null); }
                        throw new RuntimeException(json_encode(['code' => $http_code, 'data' => $data], JSON_UNESCAPED_UNICODE));
                    }
                };
                try { $controller->index_delete(7); $this->fail('Sem resposta'); }
                catch (RuntimeException $e) { $response = json_decode($e->getMessage(), true); if (!is_array($response)) { throw $e; } }
                $blocked = $case !== 'aberto';
                $this->assertSame($case === 'estoque_ativo' ? 403 : ($blocked ? 409 : 200), $response['code'], $case);
                $this->assertSame(!$blocked, $response['data']['status'], $case);
                $this->assertSame($blocked ? 1 : 0, $db->count_all_results('os'), $case);
                $this->assertSame($blocked ? 1 : 0, $db->count_all_results('lancamentos'), $case);
                $this->assertCount($blocked ? 0 : 1, $controller->audit, $case);
                if ($case === 'baixado') { $this->assertSame(1, $db->count_all_results('servicos_os')); }
                if ($case === 'cobranca_cancelada') { $this->assertSame(1, $db->count_all_results('cobrancas')); }
            }
        } finally {
            foreach ($previousEnv as $key => [$existed, $value]) {
                if ($existed) { $_ENV[$key] = $value; } else { unset($_ENV[$key]); }
            }
        }
    }
}
