<?php

declare(strict_types=1);

// Isolated synthetic Compose lab only; requires fixtures.sql from its master.
// Run in that lab: docker compose exec -T -e MAPOS_G220_MYSQL_TEST=synthetic-only
//   app php /var/www/html/tests/Integration/TrifaseSeloGarantiaMysql.php
// It writes within a transaction and always rolls back; never use real data.
if (PHP_SAPI !== 'cli' || getenv('MAPOS_G220_MYSQL_TEST') !== 'synthetic-only'
    || getenv('DB_HOSTNAME') !== 'db' || getenv('DB_DATABASE') !== 'mapos_lab_synthetic'
    || getenv('DB_USERNAME') !== 'mapos_lab') {
    fwrite(STDERR, "Refusing: dedicated synthetic lab identity and explicit opt-in required.\n");
    exit(2);
}
define('ENVIRONMENT', 'testing');
require dirname(__DIR__) . '/bootstrap.php';
require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'models/Trifase_equipamento_model.php';

$db = &DB([
    'hostname' => getenv('DB_HOSTNAME'), 'username' => getenv('DB_USERNAME'),
    'password' => getenv('DB_PASSWORD'), 'database' => getenv('DB_DATABASE'),
    'dbdriver' => 'mysqli', 'pconnect' => false, 'db_debug' => true,
    'char_set' => 'utf8mb4', 'dbcollat' => 'utf8mb4_general_ci', 'stricton' => true,
]);
if ($db->query('SELECT DATABASE() AS name')->row()->name !== 'mapos_lab_synthetic') {
    throw new RuntimeException('Unexpected database identity');
}
foreach (['os', 'clientes', 'usuarios', 'trifase_os_equipamentos', 'trifase_equipamento_correcoes'] as $table) {
    if (! $db->table_exists($table)) {
        throw new RuntimeException('Missing required table: ' . $table);
    }
}
$os = (new ReflectionClass(Os_model::class))->newInstanceWithoutConstructor();
$os->db = $db;
$equipment = new Trifase_equipamento_model();
$equipment->db = $db;
$cases = [
    962201 => ['SYN-G220-SNAPSHOT-NULL', ['selo' => null], null],
    962202 => ['SYN-G220-SNAPSHOT-STRING', ['selo' => 'null'], 'null'],
    962203 => ['SYN-G220-FALLBACK', ['marca' => 'nova'], 'SYN-G220-FALLBACK'],
    962204 => ['SYN-G220-EMPTY', ['selo' => ''], ''],
    962205 => ['SYN-G220-ORIGINAL', ['selo' => '0041'], '0041'],
    962206 => ['SYN-G220-LITERAL%_!', ['selo' => 'SYN-G220-LITERAL%_!'], 'SYN-G220-LITERAL%_!'],
];
// Classes D2/B/D do contrato: documento não objeto e valor de campo conhecido
// não textual. A coluna guarda o JSON bruto da correção, como no histórico real.
$novos = [
    963201 => ['null', 1, null, 'documento_invalido'],
    963202 => ['5', 1, null, 'documento_invalido'],
    963203 => ['"texto"', 1, null, 'documento_invalido'],
    963204 => ['[1,2]', 1, null, 'documento_invalido'],
    963205 => ['{"selo":["x"]}', 1, null, 'campo_invalido'],
    963206 => ['{"marca":5}', 1, null, 'campo_invalido'],
    963207 => ['{"imei":{"a":1}}', 1, null, 'campo_invalido'],
    963208 => ['{malformed', 1, null, 'json_invalido'],
    963209 => ['{"marca":"nova"}', 0, 'RETRATO-963209', null],
    963210 => ['{"selo":"0041"}', 0, '0041', null],
    963211 => ['{"selo":null}', 0, null, null],
    963212 => ['{"selo":"0"}', 0, '0', null],
    963213 => ['{"selo":"","desconhecida":1}', 0, '', null],
    963214 => ['{"selo":"S1","operacao":"forjada","payload_hash":"forjado","os_id":9}', 0, 'S1', null],
];
$todosTestIds = array_merge(array_keys($cases), array_keys($novos));
function expectG220(bool $ok, string $message): void
{
    if (! $ok) {
        throw new RuntimeException('FAIL: ' . $message);
    }
    echo 'PASS: ' . $message . PHP_EOL;
}
function idsG220(array $rows): array
{
    return array_map('intval', array_column($rows, 'idOs'));
}
$testTables = ['os' => 'idOs', 'trifase_os_equipamentos' => 'os_id', 'trifase_equipamento_correcoes' => 'os_id'];
$version = (string) $db->select('version')->get('migrations')->row()->version;
expectG220($version === '20261128020000', 'qualified synthetic schema version');
foreach ($testTables as $table => $column) {
    $engine = $db->query('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table])->row()->ENGINE;
    expectG220($engine === 'InnoDB', 'transactional table ' . $table);
    expectG220((int) $db->where_in($column, $todosTestIds)->count_all_results($table) === 0, 'test IDs unused in ' . $table);
}
expectG220($db->trans_begin(), 'transaction started');
try {
    foreach ($cases as $id => [$snapshot, $correction, $expected]) {
        $db->insert('os', ['idOs' => $id, 'dataInicial' => '2026-11-01', 'dataFinal' => '2026-11-15', 'descricaoProduto' => 'Sintetico G220', 'status' => 'Finalizado', 'clientes_id' => 9001, 'usuarios_id' => 1, 'faturado' => 0]);
        $db->insert('trifase_os_equipamentos', ['os_id' => $id, 'equipamento_id' => 9001, 'tipo' => 'outro', 'marca' => 'Ficticia', 'modelo' => 'G220', 'selo' => $snapshot, 'serie' => '', 'imei' => '', 'itens_recebidos' => '', 'estado_entrada' => '', 'usuario_id' => 1, 'vinculado_em' => '2026-11-01 10:00:00', 'operacao' => 'g220-snapshot-' . $id, 'payload_hash' => hash('sha256', 'g220-snapshot-' . $id)]);
        if ($id === 962205) {
            $db->insert('trifase_equipamento_correcoes', ['os_id' => $id, 'usuario_id' => 1, 'antes' => '{}', 'depois' => '{"selo":"G220-ANTIGO"}', 'motivo' => 'teste sintetico', 'criado_em' => '2026-11-01 11:00:00', 'operacao' => 'g220-older', 'payload_hash' => hash('sha256', 'g220-older')]);
        }
        $db->insert('trifase_equipamento_correcoes', ['os_id' => $id, 'usuario_id' => 1, 'antes' => '{}', 'depois' => json_encode($correction, JSON_THROW_ON_ERROR), 'motivo' => 'teste sintetico', 'criado_em' => '2026-11-02 10:00:00', 'operacao' => 'g220-correction-' . $id, 'payload_hash' => hash('sha256', 'g220-correction-' . $id)]);
    }
    $rows = $os->listar([], 1000, 0, null, true);
    $byId = array_column($rows, null, 'idOs');
    foreach ($cases as $id => [$snapshot, $correction, $expected]) {
        $detail = $equipment->porOs($id);
        expectG220($detail !== null && $detail->selo === $expected, 'canonical detail ' . $id);
        expectG220(isset($byId[$id]) && $byId[$id]->selo_garantia === $expected, 'list equals canonical detail ' . $id);
    }
    foreach ([
        'SYN-G220-SNAPSHOT-NULL' => [], 'SYN-G220-FALLBACK' => [962203],
        'SYN-G220-LITERAL%_!' => [962206], '0041' => [962205], 'null' => [962202],
        'G220-ANTIGO' => [], "SYN-G220-' OR 1=1 --" => [],
    ] as $term => $expectedIds) {
        $matched = $os->listar(['pesquisa' => $term], 1000, 0, null, true);
        $mine = array_values(array_intersect(idsG220($matched), array_keys($cases)));
        sort($mine);
        sort($expectedIds);
        expectG220($mine === $expectedIds, 'escaped search ' . $term);
        expectG220($os->contar(['pesquisa' => $term], null, true) === count($matched), 'count matches list ' . $term);
    }
    $rowIds = idsG220($rows);
    expectG220(count($rowIds) === count(array_unique($rowIds)), 'one list row per OS');
    expectG220(count($rows) === $os->contar([], null, true), 'unfiltered count matches list');
    // A última correção inválida não apaga a OS nem ressuscita algum selo anterior.
    $db->insert('trifase_equipamento_correcoes', ['os_id' => 962205, 'usuario_id' => 1, 'antes' => '{}', 'depois' => '{malformed', 'motivo' => 'diagnostico sintetico', 'criado_em' => '2026-11-03 10:00:00', 'operacao' => 'g220-malformed', 'payload_hash' => hash('sha256', 'g220-malformed')]);
    $detailFails = false;
    try {
        $equipment->porOs(962205);
    } catch (JsonException $e) {
        $detailFails = true;
    }
    expectG220($detailFails, 'malformed correction fails canonical detail');
    $db->db_debug = false;
    try {
        $mixed = $os->listar([], 1000, 0, null, true);
    } catch (Throwable $e) {
        $code = (int) ($db->error()['code'] ?? 0) ?: (int) $e->getCode();
        throw new RuntimeException('FAIL: mixed list must survive malformed correction; MySQL error ' . $code);
    } finally {
        $db->db_debug = true;
    }
    $mixedIds = idsG220($mixed);
    expectG220($mixedIds === $rowIds, 'malformed correction preserves healthy and corrupt OS without duplicates');
    expectG220($os->contar([], null, true) === count($mixed), 'mixed unfiltered count matches list');
    $mixedById = array_column($mixed, null, 'idOs');
    expectG220($mixedById[962205]->selo_garantia === null && (int) $mixedById[962205]->selo_garantia_indisponivel === 1, 'corrupt seal is explicitly unavailable');
    expectG220($mixedById[962201]->selo_garantia === null && (int) $mixedById[962201]->selo_garantia_indisponivel === 0, 'valid JSON null is not unavailable');
    expectG220($mixedById[962204]->selo_garantia === '' && (int) $mixedById[962204]->selo_garantia_indisponivel === 0, 'valid empty seal is not unavailable');
    expectG220($mixedById[962206]->selo_garantia === 'SYN-G220-LITERAL%_!' && (int) $mixedById[962206]->selo_garantia_indisponivel === 0, 'healthy seal survives');

    foreach ([
        [['pesquisa' => 'SYN-G220-ORIGINAL'], []], [['pesquisa' => 'G220-ANTIGO'], []],
        [['pesquisa' => '0041'], []], [['pesquisa' => 'Selo indisponível'], []],
        [['pesquisa' => '962205'], [962205]],
        [['pesquisa' => 'Cliente Ficticio Garantia'], array_reverse(array_keys($cases))],
        [['pesquisa' => '962205', 'status' => 'Cancelado'], []],
        [['pesquisa' => '962205', 'de' => '2026-11-02'], []],
        [['pesquisa' => 'SYN-G220-LITERAL%_!'], [962206]],
    ] as [$filters, $expectedIds]) {
        $matched = $os->listar($filters, 1000, 0, null, true);
        expectG220(array_values(array_intersect(idsG220($matched), array_keys($cases))) === $expectedIds, 'mixed search ' . json_encode($filters, JSON_THROW_ON_ERROR));
        expectG220($os->contar($filters, null, true) === count($matched), 'mixed filtered count matches list');
    }
    $disabled = $os->listar(['pesquisa' => '962205'], 1000, 0);
    expectG220(idsG220($disabled) === [962205] && $os->contar(['pesquisa' => '962205']) === 1, 'disabled seal does not disrupt list or count');
    expectG220(! property_exists($disabled[0], 'selo_garantia') && ! property_exists($disabled[0], 'selo_garantia_indisponivel'), 'disabled seal is not projected');

    foreach ($novos as $id => [$depois, , , ]) {
        $db->insert('os', ['idOs' => $id, 'dataInicial' => '2026-11-01', 'dataFinal' => '2026-11-15', 'descricaoProduto' => 'Sintetico G220 novo', 'status' => 'Finalizado', 'clientes_id' => 9001, 'usuarios_id' => 1, 'faturado' => 0]);
        $db->insert('trifase_os_equipamentos', ['os_id' => $id, 'equipamento_id' => 9001, 'tipo' => 'outro', 'marca' => 'Ficticia', 'modelo' => 'G220', 'selo' => 'RETRATO-' . $id, 'serie' => '', 'imei' => '', 'itens_recebidos' => '', 'estado_entrada' => '', 'usuario_id' => 1, 'vinculado_em' => '2026-11-01 10:00:00', 'operacao' => 'g220-snapshot-novo-' . $id, 'payload_hash' => hash('sha256', 'g220-snapshot-novo-' . $id)]);
        $db->insert('trifase_equipamento_correcoes', ['os_id' => $id, 'usuario_id' => 1, 'antes' => '{}', 'depois' => $depois, 'motivo' => 'teste sintetico novo', 'criado_em' => '2026-11-04 10:00:00', 'operacao' => 'g220-novo-' . $id, 'payload_hash' => hash('sha256', 'g220-novo-' . $id)]);
    }
    $listaNova = $os->listar([], 1000, 0, null, true);
    $novosPorId = array_column($listaNova, null, 'idOs');
    expectG220($os->contar([], null, true) === count($listaNova), 'new classes count matches list');
    foreach ($novos as $id => [$depois, $indisponivel, $selo, $motivo]) {
        expectG220($novosPorId[$id]->selo_garantia === $selo, 'new class seal ' . $id . ' ' . $depois);
        expectG220((int) $novosPorId[$id]->selo_garantia_indisponivel === $indisponivel, 'new class indicator ' . $id . ' ' . $depois);
        $estado = $equipment->identificacaoDaOs($id);
        expectG220($estado['estado'] === ($indisponivel === 1 ? 'indisponivel' : 'ok'), 'new class detail state ' . $id . ' ' . $depois);
        if ($indisponivel === 1) {
            expectG220($estado['equipamento'] === null && $estado['motivo'] === $motivo, 'new class detail reason ' . $id . ' ' . $depois);
            $falhou = false;
            try {
                $equipment->porOs($id);
            } catch (JsonException $e) {
                $falhou = true;
            }
            expectG220($falhou, 'new class canonical read stays strict ' . $id);
        } else {
            expectG220($estado['equipamento'] !== null && $estado['equipamento']->selo === $selo, 'new class detail seal ' . $id . ' ' . $depois);
        }
    }
} finally {
    expectG220($db->trans_rollback(), 'transaction rolled back');
    foreach ($testTables as $table => $column) {
        expectG220((int) $db->where_in($column, $todosTestIds)->count_all_results($table) === 0, 'rollback leaves no test records in ' . $table);
    }
    expectG220((string) $db->select('version')->get('migrations')->row()->version === $version, 'schema version unchanged');
}
echo "G220_MYSQL_GREEN\n";
