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
$senha = bin2hex(random_bytes(24));
$hash = password_hash($senha, PASSWORD_DEFAULT);
foreach (['mapos_ensaio' => 'http://localhost:8000'] as $schema => $host) {
    $tabela = "$schema.usuarios";
    $usuario = $db->where('idUsuarios', 1)->get($tabela)->row();
    if (!$usuario || !$db->where('idUsuarios', 1)->update($tabela, ['senha' => $hash])) {
        throw new RuntimeException('Conta do ensaio indisponível.');
    }
    $c = curl_init();
    curl_setopt_array($c, [CURLOPT_CONNECT_TO=>['localhost:8000:nginx:8000'], CURLOPT_RETURNTRANSFER=>true, CURLOPT_COOKIEFILE=>'', CURLOPT_TIMEOUT=>12, CURLOPT_FOLLOWLOCATION=>false]);
    $request = function (string $uri, ?array $post = null) use ($c, $host): array {
        curl_setopt($c, CURLOPT_URL, $host . '/index.php/' . $uri);
        if ($post === null) {
            curl_setopt($c, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($c, CURLOPT_POST, true);
            curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        $body=curl_exec($c);
        return [curl_getinfo($c, CURLINFO_RESPONSE_CODE), (string) $body];
    };
    try {
        [$status, $pagina] = $request('login');
        if ($status !== 200) { throw new RuntimeException('Tela de login indisponível.'); }
        preg_match('/name="csrf-token-name" content="([^"]+)"/', $pagina, $csrfNome);
        if ($csrfNome) {
            preg_match('/name="csrf-cookie-name" content="([^"]+)"/', $pagina, $cookie);
            $csrf = null;
            foreach (curl_getinfo($c, CURLINFO_COOKIELIST) as $linha) {
                $parts=explode("\t", $linha);
                if (($parts[5] ?? '') === $cookie[1]) { $csrf=[$csrfNome[1]=>$parts[6]]; }
            }
        } else {
            preg_match('/type="hidden" name="([^"]+)" value="([^"]+)"/', $pagina, $hidden);
            $csrf = isset($hidden[2]) ? [$hidden[1]=>$hidden[2]] : null;
        }
        if (!$csrf) { throw new RuntimeException('CSRF do login não identificado.'); }
        [$status, $body] = $request('login/verificarLogin?ajax=true', $csrf + ['email'=>$usuario->email,'senha'=>$senha]);
        if ($status !== 200 || !(json_decode($body, true)['result'] ?? false)) {
            throw new RuntimeException("Login do ensaio recusado em $schema. HTTP $status.");
        }
        [$status, $body] = $request('os/visualizar/3');
        $ordemAberta = str_contains($body, 'Ordem de serviço #003');
        if ($status !== 200 || !$ordemAberta) {
            throw new RuntimeException("OS da cópia não abriu em $schema. HTTP $status.");
        }
        echo "$schema: login administrativo e consulta da OS legada responderam HTTP 200.\n";
        if ($schema === 'mapos_ensaio') {
            [$status, $body] = $request('trifase_financeiro/visualizar/3');
            if ($status !== 200 || !str_contains($body, '70,00') || !str_contains($body, '50,00')) {
                throw new RuntimeException("Financeiro da OS não confirmou saldo e recebimento. HTTP $status.");
            }
            echo "$schema: financeiro exibiu R$ 50,00 recebidos e R$ 70,00 em aberto.\n";
        }
        $anexos = $db->select('idAnexos')->get('anexos')->result();
        foreach ($anexos as $anexo) {
            [$status, $bytes] = $request('os/anexo/' . $anexo->idAnexos . '/thumb');
            if ($status !== 200 || !getimagesizefromstring($bytes)) {
                throw new RuntimeException('Miniatura de anexo não abriu na sessão do painel.');
            }
        }
        echo count($anexos) . " miniaturas abertas por HTTP autenticado.\n";
        if (getenv('TESTAR_PUBLICACAO') === 'sim') {
            [$status, $body] = $request('trifase/gerenciar/3');
            preg_match('/name="MAPOS_CSRF_TOKEN" value="([a-f0-9]+)"/', $body, $campos);
            if ($status !== 200 || !$campos) {
                throw new RuntimeException('Formulário de geração indisponível.');
            }
            [$status] = $request('trifase/gerar/3', ['MAPOS_CSRF_TOKEN' => $campos[1]]);
            [$status, $body] = $request('trifase/gerenciar/3');
            preg_match('~publico/os/([a-f0-9]{64})~', $body, $url);
            if ($status !== 200 || !$url) {
                throw new RuntimeException('Link não ficou disponível no painel.');
            }
            foreach ([
                'publico/os/' . $url[1] => 200,
                'publico/anexo/' . $url[1] . '/' . $anexos[0]->idAnexos => 404,
                'financeiro/lancamentos' => 404,
                'login' => 404,
            ] as $rota => $esperado) {
                $publico = curl_init('http://nginx:8010/index.php/' . $rota);
                curl_setopt($publico, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($publico, CURLOPT_TIMEOUT, 5);
                curl_exec($publico);
                if (curl_getinfo($publico, CURLINFO_RESPONSE_CODE) !== $esperado) {
                    throw new RuntimeException('Comportamento inesperado na porta pública.');
                }
            }
            echo "Geração e consulta de link verificadas. Anexo privado, financeiro e login bloqueados na porta pública.\n";
        }
    } finally {
        $request('login/sair');
        $db->where('idUsuarios', 1)->update($tabela, ['senha' => $usuario->senha]);
    }
}
