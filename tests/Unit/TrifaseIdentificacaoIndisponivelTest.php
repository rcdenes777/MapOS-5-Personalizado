<?php

require_once APPPATH . 'models/Trifase_equipamento_model.php';
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
require_once APPPATH . 'database/migrations/20261102010000_trifase_equipamentos.php';
require_once APPPATH . 'database/migrations/20261103010000_trifase_equipamento_correcoes.php';
require_once BASEPATH . 'database/DB_forge.php';
require_once BASEPATH . 'database/drivers/sqlite3/sqlite3_forge.php';

/**
 * Identificação com histórico de correção não canônico: a leitura de mutação
 * continua estrita, a apresentação tem estado explícito e nada é reescrito.
 */
final class TrifaseIdentificacaoIndisponivelTest extends MaposTestCase
{
    private Trifase_equipamento_model $modelo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, status TEXT, dataInicial TEXT, descricaoProduto TEXT, garantia INTEGER, faturado INTEGER)');
        foreach ([1 => 1, 2 => 1, 3 => 2] as $id => $cliente) {
            $this->db->insert('os', ['idOs' => $id, 'clientes_id' => $cliente, 'status' => 'Em Andamento', 'dataInicial' => '2026-11-01', 'descricaoProduto' => 'Descrição legada', 'garantia' => 90, 'faturado' => 0]);
        }
        $this->db->query('CREATE TABLE trifase_entregas_eventos (os_id INTEGER)');
        $equipamentos = new class() extends Migration_trifase_equipamentos {
            public object $dbforge;
        };
        $equipamentos->db = $this->db;
        $equipamentos->dbforge = new CI_DB_sqlite3_forge($this->db);
        $equipamentos->up();
        $this->migrarCatalogoTecnico();
        $correcoes = new class() extends Migration_trifase_equipamento_correcoes {
            public object $dbforge;
        };
        $correcoes->db = $this->db;
        $correcoes->dbforge = new CI_DB_sqlite3_forge($this->db);
        $correcoes->up();
        $this->modelo = new Trifase_equipamento_model();
        $this->modelo->db = $this->db;
    }

    private function dados(string $selo = 'T-001'): array
    {
        return ['modo' => 'novo', 'tipo' => 'placa', 'marca' => 'LG', 'modelo' => 'INV-12', 'selo' => $selo,
            'serie' => '', 'imei' => '', 'itens_recebidos' => 'Placa e dissipador', 'estado_entrada' => 'Sem lacre anterior'];
    }

    private function correcao(): array
    {
        return ['marca' => 'LG', 'modelo' => 'INV-12', 'selo' => 'T-001', 'serie' => '', 'imei' => '',
            'itens_recebidos' => 'Placa e dissipador', 'estado_entrada' => 'Sem lacre anterior'];
    }

    private function chave(string $nome): string
    {
        return substr(str_pad('CHAVE_' . preg_replace('/[^a-zA-Z0-9]/', '', $nome), 24, '_'), 0, 40);
    }

    /** Linha histórica gravada direto no banco, como a produzida por versões/rotinas antigas. */
    private function evento(string $depois, int $osId = 1, string $antes = '{}', ?int $id = null): int
    {
        $linha = ['os_id' => $osId, 'usuario_id' => 1, 'antes' => $antes, 'depois' => $depois,
            'motivo' => 'Histórico de teste', 'criado_em' => '2026-11-05 10:00:00',
            'operacao' => substr('EVENTO_' . bin2hex(random_bytes(10)), 0, 40),
            'payload_hash' => hash('sha256', $depois . '|' . $osId . '|' . bin2hex(random_bytes(8)))];
        if ($id !== null) {
            $linha['id'] = $id;
        }
        $this->db->insert('trifase_equipamento_correcoes', $linha);

        return (int) $this->db->insert_id();
    }

    public function testIdentificacaoIndisponivelNaoRecuperaRetratoNemEscreve(): void
    {
        $this->modelo->vincular(1, $this->dados(), 7, $this->chave('origem'));
        $retrato = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->result_array();
        $this->evento('{malformed');

        try {
            $this->modelo->porOs(1);
            $this->fail('A leitura de mutação deveria continuar estrita.');
        } catch (\JsonException $e) {
            $this->assertInstanceOf('Trifase_identificacao_indeterminada', $e);
            $this->assertSame('json_invalido', $e->motivo);
        }

        $estado = $this->modelo->identificacaoDaOs(1);
        $this->assertSame('indisponivel', $estado['estado']);
        $this->assertNull($estado['equipamento']);
        $this->assertSame('json_invalido', $estado['motivo']);

        $antes = (int) $this->db->count_all('trifase_equipamento_correcoes');
        try {
            $this->modelo->corrigir(1, $this->correcao(), 1, 'Tentativa de reparo', 7, $this->chave('corrigir-bloqueado'));
            $this->fail('Correção com histórico ilegível foi aceita.');
        } catch (\DomainException $e) {
            $this->assertNotSame('', $e->getMessage());
        }
        $this->assertSame($antes, (int) $this->db->count_all('trifase_equipamento_correcoes'));
        $this->assertSame($retrato, $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->result_array());

        try {
            $this->modelo->vincular(1, $this->dados('T-002'), 7, $this->chave('vincular-bloqueado'));
            $this->fail('Vinculação com histórico ilegível foi aceita.');
        } catch (\DomainException $e) {
            $this->assertNotSame('', $e->getMessage());
        }
        $this->assertSame($retrato, $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->result_array());
        $this->assertSame(1, (int) $this->db->count_all('trifase_os_equipamentos'));
    }

    public function testReplayIdempotenteDeOperacaoLegitimaSobreviveAoHistoricoIlegivel(): void
    {
        $dados = $this->dados();
        $unidade = $this->modelo->vincular(1, $dados, 7, $this->chave('replay-vinculo'));
        $this->evento('{malformed');
        $this->assertSame($unidade, $this->modelo->vincular(1, $dados, 7, $this->chave('replay-vinculo')));
        $this->assertSame(1, (int) $this->db->count_all('trifase_os_equipamentos'));

        $this->modelo->vincular(2, $this->dados('T-002'), 7, $this->chave('origem-correcao'));
        $correcao = array_replace($this->correcao(), ['marca' => 'Marca corrigida', 'selo' => 'T-002']);
        $id = $this->modelo->corrigir(2, $correcao, 0, 'Ajuste legítimo', 7, $this->chave('replay-correcao'));
        $this->evento('{malformed', 2);
        $this->assertSame($id, $this->modelo->corrigir(2, $correcao, 0, 'Ajuste legítimo', 7, $this->chave('replay-correcao')));
        $this->assertSame(1, (int) $this->db->where('operacao', $this->chave('replay-correcao'))->count_all_results('trifase_equipamento_correcoes'));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('documentosInvalidos')]
    public function testDocumentoOuCampoNaoCanonicoFicaIndisponivel(string $depois, string $motivo): void
    {
        $this->modelo->vincular(1, $this->dados('RETRATO'), 7, $this->chave('origem-' . md5($depois)));
        $this->evento($depois);

        $estado = $this->modelo->identificacaoDaOs(1);
        $this->assertSame('indisponivel', $estado['estado'], $depois);
        $this->assertSame($motivo, $estado['motivo'], $depois);
        $this->assertNull($estado['equipamento']);

        $this->expectException(\JsonException::class);
        $this->modelo->porOs(1);
    }

    public static function documentosInvalidos(): array
    {
        return [
            'json inválido' => ['{malformed', 'json_invalido'],
            'documento null' => ['null', 'documento_invalido'],
            'documento número' => ['5', 'documento_invalido'],
            'documento texto' => ['"texto"', 'documento_invalido'],
            'documento array' => ['[1,2]', 'documento_invalido'],
            'campo array' => ['{"selo":["x"]}', 'campo_invalido'],
            'campo número' => ['{"marca":5}', 'campo_invalido'],
            'campo booleano' => ['{"serie":true}', 'campo_invalido'],
            'campo objeto' => ['{"imei":{"a":1}}', 'campo_invalido'],
        ];
    }

    public function testCorrecaoParcialNullVazioZeroEChavesDesconhecidasPermanecemDisponiveis(): void
    {
        $this->modelo->vincular(1, $this->dados('RETRATO'), 7, $this->chave('origem-positivo'));
        $vinculo = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row();
        $casos = [
            'objeto parcial' => ['{"marca":"nova"}', ['marca' => 'nova', 'selo' => 'RETRATO']],
            'objeto vazio' => ['{}', ['marca' => 'LG', 'selo' => 'RETRATO']],
            'null legítimo' => ['{"selo":null}', ['selo' => null]],
            'vazio' => ['{"selo":""}', ['selo' => '']],
            'zero textual' => ['{"selo":"0"}', ['selo' => '0']],
            'zeros à esquerda' => ['{"selo":"0041"}', ['selo' => '0041']],
        ];
        $id = 100;
        foreach ($casos as $nome => [$depois, $esperado]) {
            $this->db->query('DELETE FROM trifase_equipamento_correcoes WHERE os_id = 1');
            $id = $this->evento($depois, 1, '{}', $id + 1);
            $estado = $this->modelo->identificacaoDaOs(1);
            $this->assertSame('ok', $estado['estado'], $nome);
            $this->assertNull($estado['motivo'], $nome);
            $equipamento = $estado['equipamento'];
            $this->assertSame($id, (int) $equipamento->correcao_versao, $nome);
            $this->assertSame((int) $vinculo->equipamento_id, (int) $equipamento->equipamento_id, $nome);
            foreach ($esperado as $campo => $valor) {
                $this->assertSame($valor, $equipamento->$campo, $nome . ':' . $campo);
            }
        }

        $this->db->query('DELETE FROM trifase_equipamento_correcoes WHERE os_id = 1');
        $id = $this->evento('{"selo":"S1","operacao":"forjada","payload_hash":"forjado","os_id":9,"correcao_versao":999}', 1, '{}', 200);
        $estado = $this->modelo->identificacaoDaOs(1);
        $this->assertSame('ok', $estado['estado']);
        $equipamento = $estado['equipamento'];
        $this->assertSame('S1', $equipamento->selo);
        $this->assertSame((int) $vinculo->equipamento_id, (int) $equipamento->equipamento_id);
        $this->assertSame(1, (int) $equipamento->os_id);
        $this->assertSame($vinculo->operacao, $equipamento->operacao);
        $this->assertSame($vinculo->payload_hash, $equipamento->payload_hash);
        $this->assertSame($id, (int) $equipamento->correcao_versao);
    }

    public function testEstadoSemVinculoEDistingueDeIndisponivel(): void
    {
        $this->assertSame(['estado' => 'sem_vinculo', 'equipamento' => null, 'motivo' => null], $this->modelo->identificacaoDaOs(1));
        $this->modelo->vincular(1, $this->dados(), 7, $this->chave('saudavel'));
        $saudavel = $this->modelo->identificacaoDaOs(1);
        $this->assertSame('ok', $saudavel['estado']);
        $this->assertNotNull($saudavel['equipamento']);
        $this->assertSame(0, (int) $saudavel['equipamento']->correcao_versao);
    }
}
