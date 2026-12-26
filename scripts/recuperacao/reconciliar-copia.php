<?php
define('ENVIRONMENT', 'production');
require '/var/www/html/tests/bootstrap.php';
Dotenv\Dotenv::createImmutable('/var/www/html/application')->load();
if ($_ENV['DB_DATABASE'] !== 'mapos_ensaio' || $_ENV['DB_HOSTNAME'] !== 'mapos-ensaio-4552-db') {
    throw new RuntimeException('Destino fora do ensaio isolado.');
}
$db = DB(['hostname' => $_ENV['DB_HOSTNAME'], 'username' => $_ENV['DB_USERNAME'],
    'password' => $_ENV['DB_PASSWORD'], 'database' => $_ENV['DB_DATABASE'], 'dbdriver' => 'mysqli',
    'db_debug' => false, 'pconnect' => false, 'char_set' => 'utf8mb4', 'dbcollat' => 'utf8mb4_general_ci']);
require APPPATH . 'models/Trifase_financeiro_model.php';
$f = new Trifase_financeiro_model();
$f->db = $db;
function exigir(bool $condicao, string $mensagem): void {
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
}
function gravar($db, string $tabela, array $dados): int {
    exigir($db->insert($tabela, $dados), "Falha em $tabela");
    return (int) $db->insert_id();
}
$esperado = [
    2 => ['total' => '80.00', 'recebido' => '80.00', 'saldo' => '0.00', 'principal' => null, 'recebimento' => 1, 'lancamento' => 2],
    3 => ['total' => '120.00', 'recebido' => '50.00', 'saldo' => '70.00', 'principal' => 3, 'recebimento' => 2, 'lancamento' => 4],
];
$db->trans_begin();
try {
    exigir($db->count_all('os_financeiro') === 2 && $db->count_all('os_recebimentos') === 2, 'Base diferente da verificada.');
    exigir($db->count_all('trifase_financeiro_obrigacoes') === 0 && $db->count_all('trifase_financeiro_eventos') === 0 && $db->count_all('trifase_financeiro_projecoes') === 0, 'Já há conversão ou movimentos na v5.');
    foreach ($esperado as $id => $e) {
        $os = $db->where('idOs', $id)->get('os')->row();
        $legacy = $db->where('os_id', $id)->get('os_financeiro')->row();
        $rec = $db->where(['id' => $e['recebimento'], 'os_id' => $id])->get('os_recebimentos')->row();
        $mov = $db->where('idLancamentos', $e['lancamento'])->get('lancamentos')->row();
        exigir($os && $legacy && $rec && $mov, 'Origem incompleta.');
        exigir($os->status === 'Finalizado' && (int) $os->faturado === 1 && $legacy->total === $e['total']
            && ($legacy->pendente_id === null ? null : (int) $legacy->pendente_id) === $e['principal']
            && ($os->lancamento === null ? null : (int) $os->lancamento) === $e['principal']
            && $rec->valor === $e['recebido'] && $rec->estornado_em === null
            && (int) $rec->lancamento_id === $e['lancamento'] && (int) $rec->usuario_id > 0
            && $mov->tipo === 'receita' && (int) $mov->baixado === 1 && (int) $mov->clientes_id === (int) $os->clientes_id
            && $mov->valor === $e['recebido'] && $mov->valor_desconto === $e['recebido'] && (float) $mov->desconto === 0.0
            && $mov->data_pagamento === $rec->data_recebimento, "Vínculos ou valores mudaram na OS $id.");
        $principal = $e['principal'];
        if ($principal !== null) {
            $saldo = $db->where('idLancamentos', $principal)->get('lancamentos')->row();
            exigir($saldo && (int) $saldo->baixado === 0 && $saldo->data_pagamento === null
                && $saldo->tipo === 'receita' && (int) $saldo->clientes_id === (int) $os->clientes_id
                && $saldo->valor === $e['saldo'] && $saldo->valor_desconto === $e['saldo']
                && (float) $saldo->desconto === 0.0 && $saldo->data_vencimento === $legacy->vencimento, 'Saldo pendente divergente.');
        } else {
            // Obrigação v5 exige uma referência de saldo distinta do recebimento.
            // O registro zerado e inativo não compõe caixa nem contas a receber.
            $principal = gravar($db, 'lancamentos', ['descricao' => "Saldo de migração da OS #$id",
                'valor' => '0.00', 'desconto' => '0.00', 'valor_desconto' => '0.00',
                'data_vencimento' => $legacy->vencimento, 'baixado' => 0, 'clientes_id' => $os->clientes_id,
                'cliente_fornecedor' => $mov->cliente_fornecedor, 'tipo' => 'receita', 'usuarios_id' => $rec->usuario_id]);
            exigir($db->where('idOs', $id)->update('os', ['lancamento' => $principal]), 'Falha ao vincular saldo.');
        }
        $total = financeiroCentavos($legacy->total);
        $recebido = financeiroCentavos($rec->valor);
        gravar($db, 'trifase_financeiro_obrigacoes', ['os_id' => $id, 'bruto_c' => $total, 'desconto_c' => 0,
            'vencimento' => $legacy->vencimento, 'principal_id' => $principal, 'usuario_id' => $rec->usuario_id, 'origem' => 'legado']);
        gravar($db, 'trifase_financeiro_eventos', ['os_id' => $id, 'tipo' => 'receber', 'valor_c' => $recebido,
            'desconto_c' => 0, 'data_evento' => $rec->data_recebimento, 'forma' => $rec->forma_pgto,
            'lancamento_id' => $rec->lancamento_id, 'usuario_id' => $rec->usuario_id, 'motivo' => 'Importado do recebimento 4.55.2 #' . $rec->id,
            'operacao' => hash('sha256', 'legado-4552-recebimento:' . $rec->id),
            'payload_hash' => hash('sha256', json_encode([$id, 'receber', $recebido, $rec->data_recebimento, $rec->forma_pgto, (int) $rec->usuario_id], JSON_THROW_ON_ERROR))]);
        gravar($db, 'trifase_financeiro_projecoes', ['lancamento_id' => $principal, 'os_id' => $id, 'ativo' => $total > $recebido ? 1 : 0]);
        gravar($db, 'trifase_financeiro_projecoes', ['lancamento_id' => $rec->lancamento_id, 'os_id' => $id, 'ativo' => 1]);
        $resumo = $f->resumo($id);
        exigir($resumo['total_c'] === $total && $resumo['recebido_c'] === $recebido && $resumo['saldo_c'] === financeiroCentavos($e['saldo']), "Resumo divergente na OS $id.");
    }
    exigir($db->trans_status() && $db->trans_commit(), 'Transação não confirmada.');
    echo "Duas obrigações e dois recebimentos conciliados na cópia.\n";
} catch (Throwable $e) {
    $db->trans_rollback();
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
