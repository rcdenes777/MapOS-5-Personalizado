<?php
/**
 * Concurso real entre três canais no MySQL sintético isolado. Cria três OS novas;
 * não remove seus históricos. Requer /lab/fixture-ids.json da fixture base.
 *
 * docker exec mapos-hgt016-lab-php php tests/Support/trifase_orcamento_concorrencia.php
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$_ENV = array_merge(getenv(), $_ENV);
if (($_ENV['DB_DATABASE'] ?? '') !== 'mapos_hgt016_lab' || ($_ENV['DB_HOSTNAME'] ?? '') !== 'mapos-hgt016-lab-db') {
    exit(2);
}
chdir('/var/www/html');
require_once 'application/vendor/autoload.php';
$argvOriginal = $argv;
$argv = ['index.php', 'tools', 'message'];
$_SERVER['argv'] = $argv;
$_SERVER['argc'] = 3;
ob_start();
require 'index.php';
ob_end_clean();
$ci =& get_instance();
$ci->load->model('Trifase_orcamento_model', 'concurso');

if (isset($argvOriginal[1])) {
    $canal = $argvOriginal[1];
    $dir = $argvOriginal[2];
    $f = json_decode(file_get_contents($dir . '/fixture.json'), true, flags: JSON_THROW_ON_ERROR);
    touch($dir . '/ready-' . $canal);
    $deadline = microtime(true) + 20;
    while (! is_file($dir . '/start')) {
        if (microtime(true) > $deadline) {
            echo 'ERROR timeout';
            exit(1);
        }
        usleep(1000);
    }
    try {
        $key = bin2hex(random_bytes(16));
        if ($canal === 'cliente_autenticado') {
            $ci->concurso->responderAutenticado($f['os'], $f['cliente'], 'Cliente sintetico', $f['versao'], 'aprovar', '1', $key);
        } elseif ($canal === 'link_publico') {
            $ci->concurso->responder($f['os'], $f['token'], $f['versao'], 'recusar', 'Link sintetico', '1', $key);
        } elseif ($canal === 'equipe') {
            $ci->concurso->registrarRespostaInterna($f['os'], $f['versao'], 'aprovar', 'Equipe sintetica', '1', $key, $f['usuario'], ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d')]);
        } else {
            throw new RuntimeException('Canal inválido');
        }
        echo 'SUCCESS';
    } catch (DomainException $e) {
        // A única recusa esperada é a decisão já registrada; nunca expor dados de entrada.
        echo $e->getMessage() === 'Esta versão já recebeu uma decisão. Use uma nova versão para registrar outra resposta.' ? 'REJECTED decision_exists' : 'ERROR DomainException';
    } catch (Throwable $e) {
        echo 'ERROR ' . get_class($e);
    }
    exit;
}

$seed = json_decode(file_get_contents('/lab/fixture-ids.json'), true, flags: JSON_THROW_ON_ERROR);
foreach (['cliente', 'usuario', 'servico'] as $campo) {
    if (empty($seed[$campo])) {
        throw new RuntimeException('Fixture sintética base incompleta.');
    }
}
$channels = ['cliente_autenticado', 'link_publico', 'equipe'];
for ($run = 1; $run <= 3; ++$run) {
    $ci->db->insert('os', ['dataInicial' => date('Y-m-d'), 'descricaoProduto' => 'Concurso sintetico', 'defeito' => 'Sintetico', 'status' => 'Orçamento', 'clientes_id' => (int) $seed['cliente'], 'usuarios_id' => (int) $seed['usuario'], 'faturado' => 0, 'valorTotal' => '100.00']);
    $os = (int) $ci->db->insert_id();
    $ci->db->insert('servicos_os', ['servico' => 'Diagnostico Sintetico LAB', 'quantidade' => 1, 'preco' => '100.00', 'os_id' => $os, 'servicos_id' => (int) $seed['servico'], 'subTotal' => '100.00']);
    $ordem = $ci->db->where('idOs', $os)->get('os')->row();
    $versao = $ci->concurso->publicar($os, $ci->concurso->hash($ci->concurso->retrato($ordem)), (int) $seed['usuario'], bin2hex(random_bytes(16)), ['equipamento' => 'Equipamento sintetico', 'defeito' => 'Sintetico', 'diagnostico' => 'Diagnostico', 'pagamento' => 'PIX', 'prazo' => '5 dias', 'garantia' => '90 dias']);
    $token = bin2hex(random_bytes(32));
    $ci->db->insert('trifase_publico_links', ['os_id' => $os, 'token_hash' => hash('sha256', $token), 'expira_em' => time() + 3600, 'validade_dias' => 1, 'usuario_id' => (int) $seed['usuario']]);
    $beforeEvents = $ci->db->where('os_id', $os)->count_all_results('trifase_orcamento_eventos');
    $beforeHistory = $ci->db->where('os_id', $os)->count_all_results('os_historico');
    $beforeStatus = $ci->db->select('status')->where('idOs', $os)->get('os')->row()->status;
    $dir = '/lab/concurso-' . bin2hex(random_bytes(12));
    mkdir($dir, 0700);
    file_put_contents($dir . '/fixture.json', json_encode(['os' => $os, 'versao' => $versao, 'cliente' => (int) $seed['cliente'], 'usuario' => (int) $seed['usuario'], 'token' => $token], JSON_THROW_ON_ERROR));
    chmod($dir . '/fixture.json', 0600);
    $children = [];
    try {
        foreach ($channels as $canal) {
            $process = proc_open([PHP_BINARY, __FILE__, $canal, $dir], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if (! is_resource($process)) {
                throw new RuntimeException('Falha ao iniciar processo.');
            }
            $children[$canal] = [$process, $pipes];
        }
        $deadline = microtime(true) + 20;
        foreach ($channels as $canal) {
            while (! is_file($dir . '/ready-' . $canal)) {
                if (microtime(true) > $deadline) {
                    throw new RuntimeException('Timeout aguardando processos.');
                }
                usleep(1000);
            }
        }
        touch($dir . '/start');
        $results = [];
        foreach ($children as $canal => [$process, $pipes]) {
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exit = proc_close($process);
            if ($exit !== 0 || $err !== '' || ! in_array($out, ['SUCCESS', 'REJECTED decision_exists'], true)) {
                throw new RuntimeException('Processo falhou: ' . $canal . ' (saída omitida).');
            }
            $results[$canal] = $out;
        }
        $children = [];
        $winners = array_keys($results, 'SUCCESS', true);
        $events = $ci->db->where('os_id', $os)->where('decisao_versao', $versao)->get('trifase_orcamento_eventos')->result_array();
        $eventCount = $ci->db->where('os_id', $os)->count_all_results('trifase_orcamento_eventos');
        $history = $ci->db->where('os_id', $os)->get('os_historico')->result_array();
        $status = $ci->db->select('status')->where('idOs', $os)->get('os')->row()->status;
        if (count($winners) !== 1 || count($events) !== 1 || $eventCount !== $beforeEvents + 1 || count($history) !== $beforeHistory + 1) {
            throw new RuntimeException('Quantidade inválida de resultados, eventos ou histórico.');
        }
        $winner = $winners[0];
        $expectedStatus = $winner === 'link_publico' ? 'Orçamento recusado' : 'Aprovado';
        $event = $events[0];
        $last = end($history);
        if ($event['ator_tipo'] !== $winner || $event['tipo'] !== ($winner === 'link_publico' ? 'recusar' : 'aprovar')
            || ($winner === 'cliente_autenticado' ? (int) $event['ator_cliente_id'] !== (int) $seed['cliente'] : $event['ator_cliente_id'] !== null)
            || $status !== $expectedStatus || $last['status_anterior'] !== $beforeStatus || $last['status_novo'] !== $expectedStatus) {
            throw new RuntimeException('Ator ou transição divergente do vencedor.');
        }
        echo json_encode(['run' => $run, 'winner' => $winner, 'losers' => array_values(array_diff($channels, $winners)), 'decision_events' => count($events), 'new_events' => $eventCount - $beforeEvents, 'transitions' => count($history) - $beforeHistory, 'status' => $status], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    } finally {
        foreach ($children as [$process, $pipes]) {
            proc_terminate($process);
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            proc_close($process);
        }
        foreach (glob($dir . '/*') as $file) {
            unlink($file);
        }
        rmdir($dir);
    }
}
