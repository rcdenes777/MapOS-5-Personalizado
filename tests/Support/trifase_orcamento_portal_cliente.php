<?php
/**
 * Fixture exclusiva do laboratório isolado do portal do cliente (C2).
 * Cria e publica versões sintéticas pelo próprio modelo e devolve só ids e
 * fatos: nunca imprime credenciais, tokens de link ou conteúdo de sessão.
 *
 * Uso (Docker do laboratório):
 *   PORTAL_ORCAMENTO_MODE=create php /var/www/html/tests/Support/trifase_orcamento_portal_cliente.php
 *   PORTAL_ORCAMENTO_MODE=assert php /var/www/html/tests/Support/trifase_orcamento_portal_cliente.php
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
$argv = ['index.php', 'tools', 'message'];
$_SERVER['argv'] = $argv;
$_SERVER['argc'] = 3;
ob_start();
require 'index.php';
ob_end_clean();
$ci =& get_instance();

$seed = json_decode(file_get_contents('/lab/fixture-ids.json'), true, flags: JSON_THROW_ON_ERROR);
$idOs = (int) ($seed['os'] ?? 0);
$idCliente = (int) ($seed['cliente'] ?? 0);
$idUsuario = (int) ($seed['usuario'] ?? 0);
$idServico = (int) ($seed['servico'] ?? 0);
if ($idOs <= 0 || $idCliente <= 0 || $idUsuario <= 0 || $idServico <= 0) {
    throw new RuntimeException('Crie a fixture sintética base do laboratório primeiro.');
}

$ci->load->model('Trifase_orcamento_model', 'orcamento_portal_lab');
$ci->load->model('Trifase_entrega_model', 'entrega_portal_lab');
$privado = '/lab/orcamento-portal-private.json';
$modo = getenv('PORTAL_ORCAMENTO_MODE') ?: 'create';

/** Publica a versão do estado atual da OS pelo caminho real do modelo. */
$publicar = static function (int $os, array $apresentacao) use ($ci, $idUsuario): int {
    $ordem = $ci->db->where('idOs', $os)->get('os')->row();
    if ($ordem === null) {
        throw new RuntimeException('OS sintética ausente.');
    }
    $retrato = $ci->orcamento_portal_lab->retrato($ordem);
    return $ci->orcamento_portal_lab->publicar($os, $ci->orcamento_portal_lab->hash($retrato), $idUsuario, bin2hex(random_bytes(16)), $apresentacao);
};

/** OS sintética nova deste cliente, com um item de serviço. */
$novaOs = static function (string $descricao, string $status) use ($ci, $idCliente, $idUsuario, $idServico): int {
    $ci->db->insert('os', ['dataInicial' => date('Y-m-d'), 'descricaoProduto' => $descricao, 'defeito' => 'Sintético do laboratório',
        'status' => $status, 'clientes_id' => $idCliente, 'usuarios_id' => $idUsuario, 'faturado' => 0, 'valorTotal' => '100.00']);
    $os = (int) $ci->db->insert_id();
    $ci->db->insert('servicos_os', ['servico' => 'Diagnostico Sintetico LAB', 'quantidade' => 1, 'preco' => '100.00',
        'os_id' => $os, 'servicos_id' => $idServico, 'subTotal' => '100.00']);
    return $os;
};

$apresentacao = ['equipamento' => 'Equipamento sintético do portal', 'defeito' => 'Não liga (sintético)',
    'diagnostico' => 'Placa de carga (sintético)', 'pagamento' => 'À vista no PIX', 'prazo' => '5 dias úteis', 'garantia' => '90 dias'];

if ($modo === 'create') {
    if (is_file($privado)) {
        // Reaproveita o conjunto enquanto a OS principal não recebeu decisão;
        // depois disso cada execução abre só uma OS nova, sem apagar histórico.
        $existente = json_decode(file_get_contents($privado), true, flags: JSON_THROW_ON_ERROR);
        $existente['cliente'] = $idCliente;
        $decidida = $ci->db->where('os_id', (int) $existente['os'])->where_in('tipo', ['aprovar', 'recusar'])
            ->count_all_results('trifase_orcamento_eventos') > 0;
        if (! $decidida) {
            echo json_encode($existente, JSON_THROW_ON_ERROR);
            exit;
        }
        $osNova = $novaOs('OS sintética do orçamento publicado', 'Orçamento');
        $existente['os'] = $osNova;
        $existente['versao'] = $publicar($osNova, $apresentacao);
        file_put_contents($privado, json_encode($existente, JSON_THROW_ON_ERROR));
        chmod($privado, 0600);
        echo json_encode($existente, JSON_THROW_ON_ERROR);
        exit;
    }
    $osBase = $ci->db->select('idOs, clientes_id')->where('idOs', $idOs)->get('os')->row();
    if ($osBase === null || (int) $osBase->clientes_id !== $idCliente) {
        throw new RuntimeException('A OS da fixture base não pertence ao cliente da fixture base.');
    }
    if ($ci->db->where('os_id', $idOs)->count_all_results('trifase_orcamento_versoes') > 0) {
        throw new RuntimeException('A OS da fixture base já tem versão publicada; use outra OS para o cenário.');
    }

    $versaoPrincipal = $publicar($idOs, $apresentacao);

    // Versão antiga que deixa de ser a vigente depois de uma nova publicação.
    $osObsoleta = $novaOs('OS sintética de versão obsoleta', 'Orçamento');
    $versaoObsoleta = $publicar($osObsoleta, $apresentacao);
    $versaoVigente = $publicar($osObsoleta, $apresentacao + ['prazo' => '10 dias úteis']);

    // OS já entregue: o cliente só consulta.
    $osEntregue = $novaOs('OS sintética já entregue', 'Orçamento');
    $versaoEntregue = $publicar($osEntregue, $apresentacao);
    $ci->entrega_portal_lab->registrar(
        $osEntregue,
        ['recebedor' => 'Pessoa sintética', 'itens' => 'Equipamento sintético',
        'observacoes' => '', 'terceiro' => '0', 'confirmou_condicoes' => '1', 'entregue_em' => date('Y-m-d')],
        $idUsuario,
        bin2hex(random_bytes(16))
    );

    // OS de outro cliente, para a recusa de dono (não precisa de publicação).
    $osOutroCliente = (int) ($ci->db->select('idOs')->where('clientes_id !=', $idCliente)->order_by('idOs')->get('os', 1)->row()->idOs ?? 0);

    $dados = ['os' => $idOs, 'versao' => $versaoPrincipal, 'obsoleta_os' => $osObsoleta,
        'obsoleta_versao' => $versaoObsoleta, 'obsoleta_vigente' => $versaoVigente,
        'entregue_os' => $osEntregue, 'entregue_versao' => $versaoEntregue, 'outro_cliente_os' => $osOutroCliente,
        'cliente' => $idCliente];
    file_put_contents($privado, json_encode($dados, JSON_THROW_ON_ERROR));
    chmod($privado, 0600);
    echo json_encode($dados, JSON_THROW_ON_ERROR);
    exit;
}

if ($modo === 'deactivate') {
    $f = json_decode(file_get_contents($privado), true, flags: JSON_THROW_ON_ERROR);
    $os = (int) $f['os'];
    if ($ci->db->where('idOs', $os)->where('clientes_id', $idCliente)->count_all_results('os') !== 1
        || ! $ci->db->where('os_id', $os)->where('versao_id', (int) $f['versao'])->update('trifase_orcamento_estado', ['ativo' => 0])
        || $ci->db->affected_rows() !== 1) {
        throw new RuntimeException('Não foi possível desativar a publicação sintética.');
    }
    echo json_encode(['desativado' => true], JSON_THROW_ON_ERROR);
    exit;
}

if ($modo === 'assert') {
    $f = json_decode(file_get_contents($privado), true, flags: JSON_THROW_ON_ERROR);
    $eventos = static fn (int $os): array => array_map(static fn (array $e): array => [
        'tipo' => $e['tipo'], 'decisao_versao' => $e['decisao_versao'] === null ? null : (int) $e['decisao_versao'],
        'usuario_id' => $e['usuario_id'] === null ? null : (int) $e['usuario_id'],
        'ator_tipo' => $e['ator_tipo'], 'ator_cliente_id' => $e['ator_cliente_id'] === null ? null : (int) $e['ator_cliente_id'],
        'nome' => $e['nome'],
    ], $ci->db->select('tipo, decisao_versao, usuario_id, ator_tipo, ator_cliente_id, nome')->where('os_id', $os)
        ->order_by('id')->get('trifase_orcamento_eventos')->result_array());
    $resumo = static function (int $os) use ($ci, $eventos): array {
        $estado = $ci->db->where('os_id', $os)->get('trifase_orcamento_estado')->row_array();
        return ['os' => $os, 'status' => (string) $ci->db->select('status')->where('idOs', $os)->get('os')->row()->status,
            'versao_ativa' => $estado === null ? null : (int) $estado['versao_id'], 'ativo' => $estado === null ? null : (int) $estado['ativo'],
            'versoes' => (int) $ci->db->where('os_id', $os)->count_all_results('trifase_orcamento_versoes'),
            'decisoes' => (int) $ci->db->where('os_id', $os)->where_in('tipo', ['aprovar', 'recusar'])->count_all_results('trifase_orcamento_eventos'),
            'entrega_ativa' => (int) $ci->db->where('os_id', $os)->count_all_results('trifase_entregas_estado'),
            'eventos' => $eventos($os)];
    };
    $clienteDaOs = (int) $ci->db->select('clientes_id')->where('idOs', (int) $f['os'])->get('os')->row()->clientes_id;
    $nomeCliente = (string) $ci->db->select('nomeCliente')->where('idClientes', $clienteDaOs)->get('clientes')->row()->nomeCliente;
    echo json_encode(['cliente_nome' => $nomeCliente,
        'principal' => $resumo((int) $f['os']), 'obsoleta' => $resumo((int) $f['obsoleta_os']),
        'entregue' => $resumo((int) $f['entregue_os']), 'outro_cliente' => $resumo((int) $f['outro_cliente_os'])], JSON_THROW_ON_ERROR);
    exit;
}

throw new RuntimeException('Modo de fixture desconhecido.');
