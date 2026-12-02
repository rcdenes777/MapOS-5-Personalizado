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
$db->trans_begin();
try {
    expectG220((int) $db->where_in('idOs', array_keys($cases))->count_all_results('os') === 0, 'test OS IDs unused');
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
        sort($mine); sort($expectedIds);
        expectG220($mine === $expectedIds, 'escaped search ' . $term);
        expectG220($os->contar(['pesquisa' => $term], null, true) === count($matched), 'count matches list ' . $term);
    }
    $rowIds = idsG220($rows);
    expectG220(count($rowIds) === count(array_unique($rowIds)), 'one list row per OS');
    expectG220(count($rows) === $os->contar([], null, true), 'unfiltered count matches list');
    // Diagnostic only: malformed historical LONGTEXT has no approved fallback.
    // Report the failures rather than converting unknown data into an empty seal.
    $db->insert('trifase_equipamento_correcoes', ['os_id' => 962205, 'usuario_id' => 1, 'antes' => '{}', 'depois' => '{malformed', 'motivo' => 'diagnostico sintetico', 'criado_em' => '2026-11-03 10:00:00', 'operacao' => 'g220-malformed', 'payload_hash' => hash('sha256', 'g220-malformed')]);
    $detailFails = false;
    try {
        $equipment->porOs(962205);
    } catch (JsonException $e) {
        $detailFails = true;
    }
    expectG220($detailFails, 'malformed correction fails canonical detail');
    $listFails = false;
    $db->db_debug = false;
    try {
        $os->listar([], 1000, 0, null, true);
    } catch (Throwable $e) {
        $error = $db->error();
        $listFails = (int) ($error['code'] ?? 0) === 3141 || (int) $e->getCode() === 3141;
        echo 'MySQL diagnostic error code: ' . ($error['code'] ?? $e->getCode()) . PHP_EOL;
    } finally {
        $db->db_debug = true;
    }
    expectG220($listFails, 'malformed correction disrupts list; no fallback assumed');
    echo "G220_MYSQL_GREEN\n";
} finally {
    $db->trans_rollback();
}
