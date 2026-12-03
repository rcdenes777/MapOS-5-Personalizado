<?php

require_once __DIR__ . '/../Support/ApiEnvelope.php';

/**
 * ACH-031 no transporte HTTP real: `php -S` em loopback executa o handler real,
 * com SQLite em arquivo e seams de autenticação/configuração/resposta. O corpo
 * JSON chega pela requisição — nada de `php://input` vazio de CLI.
 *
 * O runner recusa qualquer origem fora de loopback e só atende PUT /api/v1/os/{id};
 * não é rota de produção. Cada teste sobe e derruba o próprio processo.
 */
final class ApiOsHeaderHttpTest extends MaposTestCase
{
    private string $raiz;

    /** @var resource|null */
    private $servidor = null;

    private ?int $pid = null;

    private array $temporarios = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = dirname(__DIR__, 2);
    }

    protected function tearDown(): void
    {
        if (is_resource($this->servidor)) {
            $estado = proc_get_status($this->servidor);
            if ($estado['running']) {
                proc_terminate($this->servidor);
                usleep(100000);
            }
            proc_close($this->servidor);
        }
        $this->servidor = null;

        foreach ($this->temporarios as $arquivo) {
            if (is_file($arquivo)) {
                @unlink($arquivo);
            }
        }
        parent::tearDown();
    }

    private function temporario(string $sufixo): string
    {
        $arquivo = sys_get_temp_dir() . '/mapos-http-' . bin2hex(random_bytes(6)) . $sufixo;
        $this->temporarios[] = $arquivo;

        return $arquivo;
    }

    /** Cria o banco sintético com a OS, o lançamento associado e o cenário. */
    private function cenario(string $modo, bool $autorizado = true): array
    {
        $arquivo = $this->temporario('.sqlite');
        $db = new SQLite3($arquivo);
        foreach ([
            'CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY, nomeCliente TEXT, celular TEXT, telefone TEXT, contato TEXT)',
            'CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY, nome TEXT, telefone TEXT, email TEXT)',
            'CREATE TABLE garantias (idGarantias INTEGER PRIMARY KEY, refGarantia TEXT, textoGarantia TEXT)',
            'CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, usuarios_id INTEGER, garantias_id INTEGER,
                dataInicial TEXT, dataFinal TEXT, garantia INTEGER, descricaoProduto TEXT, defeito TEXT, status TEXT,
                observacoes TEXT, laudoTecnico TEXT, faturado INTEGER DEFAULT 0)',
            'CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY, os_id INTEGER, descricao TEXT, valor REAL)',
            "INSERT INTO clientes (idClientes, nomeCliente) VALUES (1, 'Cliente Sintetico')",
            "INSERT INTO usuarios (idUsuarios, nome) VALUES (1, 'Tecnico Sintetico')",
        ] as $sql) {
            $this->assertTrue($db->exec($sql), 'Falha ao preparar banco: ' . $db->lastErrorMsg());
        }

        $status = match ($modo) {
            'aberta' => 'Aberto',
            'cancelada' => 'Cancelado',
            default => 'Finalizado',
        };
        $faturado = $modo === 'aberta' ? 0 : 1;
        $db->exec("INSERT INTO os (idOs, clientes_id, usuarios_id, dataInicial, dataFinal, garantia, descricaoProduto,
            defeito, status, observacoes, laudoTecnico, faturado) VALUES
            (1, 1, 1, '2026-11-01', '2026-11-20', 90, 'Placa original', 'Defeito', '{$status}', 'Obs', 'Laudo', {$faturado})");
        $db->exec("INSERT INTO lancamentos (idLancamentos, os_id, descricao, valor) VALUES (7, 1, 'Receita sintetica', 150.00)");
        $db->close();

        $scenario = $this->temporario('.json');
        file_put_contents($scenario, json_encode([
            'db' => $arquivo,
            'autorizado' => $autorizado,
            'config' => [
                'control_editos' => $modo === 'editavel' ? '1' : '0',
                'control_estoque' => '0',
                'os_notification' => 'nenhum',
                'email_automatico' => '0',
            ],
        ], JSON_THROW_ON_ERROR));

        return ['db' => $arquivo, 'cenario' => $scenario];
    }

    private function porta(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $erro);
        $this->assertIsResource($socket, 'Sem porta livre: ' . $erro);
        $nome = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr((string) $nome, strrpos((string) $nome, ':') + 1);
    }

    private function subir(string $cenario): string
    {
        $porta = $this->porta();
        $comando = [PHP_BINARY, '-S', '127.0.0.1:' . $porta, $this->raiz . '/tests/Support/http_runner.php'];
        $this->servidor = proc_open(
            $comando,
            [0 => ['pipe', 'r'], 1 => ['file', $this->temporario('.out.log'), 'w'], 2 => ['file', $this->temporario('.err.log'), 'w']],
            $tubos,
            $this->raiz,
            ['MAPOS_HTTP_SCENARIO' => $cenario, 'MAPOS_HTTP_DEBUG' => getenv('MAPOS_HTTP_DEBUG') ?: '', 'PATH' => getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin']
        );
        $this->assertIsResource($this->servidor, 'Não foi possível subir o servidor de teste.');

        $inicio = microtime(true);
        while (microtime(true) - $inicio < 5.0) {
            $conexao = @stream_socket_client('tcp://127.0.0.1:' . $porta, $errno, $erro, 0.2);
            if (is_resource($conexao)) {
                fclose($conexao);

                return 'http://127.0.0.1:' . $porta;
            }
            usleep(50000);
        }
        $this->fail('O servidor de teste não abriu a porta ' . $porta . ' a tempo.');
    }

    /** @return array{status: int, corpo: array} */
    private function put(string $base, string $json): array
    {
        $contexto = stream_context_create(['http' => [
            'method' => 'PUT',
            'header' => "Content-Type: application/json\r\nContent-Length: " . strlen($json) . "\r\n",
            'content' => $json,
            'timeout' => 5,
            'follow_location' => 0,
            'ignore_errors' => true,
        ]]);
        $corpo = @file_get_contents($base . '/api/v1/os/1', false, $contexto);
        $status = 0;
        foreach ($http_response_header ?? [] as $linha) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $linha, $achado)) {
                $status = (int) $achado[1];
            }
        }
        $this->assertNotFalse($corpo, 'Requisição HTTP falhou.');
        $dados = json_decode((string) $corpo, true);
        $this->assertIsArray($dados, 'Resposta não é JSON (status ' . $status . '): ' . $corpo . ' | log: ' . $this->logServidor());

        return ['status' => $status, 'corpo' => $dados];
    }

    private function corpo(): string
    {
        return json_encode([
            'dataInicial' => '01/11/2026',
            'dataFinal' => '20/11/2026',
            'status' => 'Finalizado',
            'clientes_id' => 1,
            'usuarios_id' => 1,
            'garantia' => 90,
            'descricaoProduto' => 'Placa editada por HTTP',
            'defeito' => 'Defeito',
            'observacoes' => 'Obs',
            'laudoTecnico' => 'Laudo',
        ], JSON_THROW_ON_ERROR);
    }

    private function logServidor(): string
    {
        $log = '';
        foreach ($this->temporarios as $arquivo) {
            if (str_ends_with($arquivo, '.err.log') && is_file($arquivo)) {
                $log .= trim((string) file_get_contents($arquivo));
            }
        }

        return substr($log, -600);
    }

    private function snapshot(string $arquivo): array
    {
        $db = new SQLite3($arquivo);
        $os = $db->querySingle('SELECT status, faturado, descricaoProduto FROM os WHERE idOs = 1', true);
        $lanc = $db->querySingle('SELECT idLancamentos, descricao, valor FROM lancamentos WHERE os_id = 1', true);
        $db->close();

        return ['os' => $os, 'lancamento' => $lanc];
    }

    public function testOsFaturadaNoLegadoRecusaPorHttpSemEfeito(): void
    {
        $cenario = $this->cenario('faturada');
        $antes = $this->snapshot($cenario['db']);

        $resposta = $this->put($this->subir($cenario['cenario']), $this->corpo());

        $this->assertSame(403, $resposta['status']);
        $this->assertFalse($resposta['corpo']['status']);
        $this->assertSame($antes, $this->snapshot($cenario['db']));
    }

    public function testOsEditavelMudaCabecalhoEPreservaFaturamentoLancamento(): void
    {
        $cenario = $this->cenario('editavel');
        $antes = $this->snapshot($cenario['db']);

        $resposta = $this->put($this->subir($cenario['cenario']), $this->corpo());
        $depois = $this->snapshot($cenario['db']);

        $this->assertSame(200, $resposta['status']);
        $this->assertTrue($resposta['corpo']['status']);
        $this->assertSame('Placa editada por HTTP', $depois['os']['descricaoProduto']);
        $this->assertNotSame($antes['os']['descricaoProduto'], $depois['os']['descricaoProduto']);
        $this->assertSame(1, (int) $depois['os']['faturado'], 'Edição de cabeçalho não pode zerar o faturamento');
        $this->assertSame($antes['lancamento'], $depois['lancamento']);
    }

    public function testOsAbertaMudaCabecalhoPorHttp(): void
    {
        $cenario = $this->cenario('aberta');
        $antes = $this->snapshot($cenario['db']);

        $resposta = $this->put($this->subir($cenario['cenario']), $this->corpo());
        $depois = $this->snapshot($cenario['db']);

        $this->assertSame(200, $resposta['status']);
        $this->assertSame('Placa editada por HTTP', $depois['os']['descricaoProduto']);
        $this->assertSame(0, (int) $depois['os']['faturado']);
        $this->assertSame($antes['lancamento'], $depois['lancamento']);
    }

    public function testSemPermissaoRecusaPorHttp(): void
    {
        $cenario = $this->cenario('aberta', false);
        $antes = $this->snapshot($cenario['db']);

        $resposta = $this->put($this->subir($cenario['cenario']), $this->corpo());

        $this->assertSame(401, $resposta['status']);
        $this->assertSame($antes, $this->snapshot($cenario['db']));
    }
}
