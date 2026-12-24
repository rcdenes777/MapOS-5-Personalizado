<?php

require_once APPPATH . 'models/Trifase_equipamento_model.php';
require_once APPPATH . 'models/Trifase_cadastro_model.php';
require_once APPPATH . 'database/migrations/20261102010000_trifase_equipamentos.php';
require_once APPPATH . 'database/migrations/20261102050000_trifase_cadastros.php';
require_once APPPATH . 'database/migrations/20261103010000_trifase_equipamento_correcoes.php';
require_once BASEPATH . 'database/DB_forge.php';
require_once BASEPATH . 'database/drivers/sqlite3/sqlite3_forge.php';

/** Catálogo técnico (Tarefa 002): códigos, pesquisa, identidade, listas editáveis e retrato por OS. */
final class TrifaseCatalogoTecnicoTest extends MaposTestCase
{
    private Trifase_equipamento_model $eq;
    private Trifase_catalogo_model $cat;
    private Trifase_cadastro_model $cad;
    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, status TEXT, dataInicial TEXT, descricaoProduto TEXT, garantia INTEGER, faturado INTEGER)');
        foreach ([1 => 1, 2 => 2, 3 => 1] as $id => $cliente) {
            $this->db->insert('os', ['idOs' => $id, 'clientes_id' => $cliente, 'status' => 'Em Andamento', 'dataInicial' => '2026-12-01', 'descricaoProduto' => 'Legado', 'garantia' => 90, 'faturado' => 0]);
        }
        $this->db->query('CREATE TABLE trifase_entregas_eventos (os_id INTEGER)');
        foreach ([new class() extends Migration_trifase_equipamentos {
            public object $dbforge;
        }, new class() extends Migration_trifase_cadastros {
            public object $dbforge;
        }, new class() extends Migration_trifase_equipamento_correcoes {
            public object $dbforge;
        }] as $m) {
            $m->db = $this->db;
            $m->dbforge = new CI_DB_sqlite3_forge($this->db);
            $m->up();
        }
        // Registros anteriores à migration do catálogo: dois modelos e uma OS identificada.
        $this->db->insert('trifase_equipamento_modelos', ['tipo' => 'placa', 'marca' => 'TCL', 'modelo' => 'A010453 V1.5', 'chave' => trifaseCatalogoChave('placa', 'TCL', 'A010453 V1.5'), 'usuario_id' => 1, 'atualizado_em' => '2026-11-01 10:00:00']);
        $this->db->insert('trifase_equipamento_modelos', ['tipo' => 'placa', 'marca' => 'Samsung', 'modelo' => 'DB92-05043D', 'chave' => trifaseCatalogoChave('placa', 'Samsung', 'DB92-05043D'), 'usuario_id' => 1, 'atualizado_em' => '2026-11-02 10:00:00']);
        $this->db->insert('trifase_equipamentos', ['modelo_id' => 1, 'cliente_id' => 1, 'selo' => 'ANTIGO-1', 'selo_chave' => 'k1', 'serie' => '', 'imei' => '', 'usuario_id' => 1, 'criado_em' => '2026-11-01 10:00:00']);
        $this->db->insert('trifase_os_equipamentos', ['os_id' => 3, 'equipamento_id' => 1, 'tipo' => 'placa', 'marca' => 'TCL', 'modelo' => 'A010453 V1.5', 'selo' => 'ANTIGO-1', 'serie' => '', 'imei' => '', 'itens_recebidos' => '', 'estado_entrada' => '', 'usuario_id' => 1, 'vinculado_em' => '2026-11-01 10:00:00', 'operacao' => 'op_antiga_00000001', 'payload_hash' => str_repeat('a', 64)]);
        $this->antes = [
            'modelos' => $this->db->query('SELECT id, tipo, marca, modelo, chave, usuario_id, atualizado_em FROM trifase_equipamento_modelos ORDER BY id')->result_array(),
            'unidades' => $this->db->get('trifase_equipamentos')->result_array(),
            'vinculos' => $this->db->get('trifase_os_equipamentos')->result_array(),
        ];
        $this->migrarCatalogoTecnico();
        $this->eq = new Trifase_equipamento_model();
        $this->eq->db = $this->db;
        $this->cat = new Trifase_catalogo_model();
        $this->cat->db = $this->db;
        $this->cad = new Trifase_cadastro_model();
        $this->cad->db = $this->db;
    }

    private array $antes = [];

    private function chave(): string
    {
        return 'operacao-catalogo-' . ++$this->n;
    }

    private function ids(string $termo, array $filtros = []): array
    {
        return array_map(static fn ($l) => (int) $l->id, $this->cat->buscar($termo, $filtros, 25, 0)['linhas']);
    }

    private function dados(array $extra = []): array
    {
        return $extra + ['modo' => 'novo', 'tipo' => 'placa', 'marca' => 'Midea', 'modelo' => 'MX-35 BP3', 'selo' => '', 'serie' => '', 'imei' => '', 'itens_recebidos' => 'Placa', 'estado_entrada' => ''];
    }

    public function testMigracaoPreservaRegistrosAnterioresEPodeRepetir(): void
    {
        $this->migrarCatalogoTecnico();
        $this->assertSame($this->antes['modelos'], $this->db->query('SELECT id, tipo, marca, modelo, chave, usuario_id, atualizado_em FROM trifase_equipamento_modelos ORDER BY id')->result_array());
        $this->assertSame($this->antes['unidades'], $this->db->get('trifase_equipamentos')->result_array());
        $vinculo = $this->db->get('trifase_os_equipamentos')->row_array();
        $this->assertNull($vinculo['referencia']);
        $this->assertSame(array_diff_key($this->antes['vinculos'][0], ['referencia' => 1]), array_diff_key($vinculo, ['referencia' => 1]));
        // Cada modelo antigo ganha exatamente um código principal igual ao texto legado, sem nenhuma classificação.
        $codigos = $this->db->order_by('modelo_id')->get('trifase_catalogo_codigos')->result_array();
        $this->assertSame([['principal', 'A010453 V1.5'], ['principal', 'DB92-05043D']], array_map(static fn ($c) => [$c['tipo'], $c['valor']], $codigos));
        foreach ($this->db->get('trifase_equipamento_modelos')->result() as $m) {
            $this->assertSame([null, null, null, null, null, ''], [$m->categoria, $m->tipo_equipamento, $m->tecnologia, $m->aplicacao, $m->funcao_placa, $m->revisao]);
            $this->assertNotNull($m->chave_identidade);
        }
        $this->assertSame(10, count($this->cat->vocabulario('categoria')));
    }

    public function testPesquisaPorQualquerCodigoComOuSemHifenEspacoECaixa(): void
    {
        $this->assertSame([2], $this->ids('DB92-05043D'));
        $this->assertSame([2], $this->ids('db9205043d'));
        $this->assertSame([2], $this->ids('db92 05043d'));
        $this->assertSame([2], $this->ids('05043'));
        $this->assertSame([1], $this->ids('a010453v15'));
        $this->assertSame([1], $this->ids('tcl a010453'));
        $this->assertSame([], $this->ids('DB92-99999X'));
        $this->assertSame([2, 1], $this->ids(''), 'Ordem por marca.');
        $this->assertSame([2], $this->ids('', ['marca' => 'Samsung']));
        $this->assertSame([], $this->ids('%'), 'Coringas do LIKE não são interpretados.');
        // O texto original nunca é reescrito pela normalização.
        $this->assertSame('DB92-05043D', $this->db->where('id', 2)->get('trifase_equipamento_modelos')->row()->modelo);
    }

    public function testCodigosMultiplosTipadosPreservamZerosEhSufixosSemMudarAIdentidade(): void
    {
        $versao = $this->cat->versao(2);
        $e1 = $this->cat->alterarCodigo(2, 'adicionar', ['tipo' => 'pcb', 'valor' => 'DB41-01461A', 'estado' => 'documentado', 'fonte' => 'manual do fabricante'], $versao, 'Etiqueta conferida', 7, $this->chave());
        $e2 = $this->cat->alterarCodigo(2, 'adicionar', ['tipo' => 'oem', 'valor' => '000123-AB', 'estado' => '', 'fonte' => ''], $e1, 'Código OEM', 7, $this->chave());
        $this->assertGreaterThan($e1, $e2);
        $this->assertSame([2], $this->ids('db41 01461a'));
        $this->assertSame([2], $this->ids('000123ab'));
        $this->assertSame([], $this->ids('123ab-x'));
        $guardados = array_column($this->cat->codigos(2), 'valor');
        $this->assertContains('000123-AB', $guardados);
        $oem = array_values(array_filter($this->cat->codigos(2), static fn ($c) => $c->tipo === 'oem'))[0];
        $this->assertNull($oem->estado, 'Estado desconhecido nunca vira verificado.');
        $this->assertSame('DB92-05043D', $this->db->where('id', 2)->get('trifase_equipamento_modelos')->row()->modelo);
        $this->assertSame(2, $this->db->where('modelo_id', 2)->where_not_in('tipo', ['principal'])->count_all_results('trifase_catalogo_codigos'));
        // Repetição idempotente, duplicado, estado inválido e versão antiga.
        $this->assertSame($e2, $this->cat->alterarCodigo(2, 'adicionar', ['tipo' => 'oem', 'valor' => '000123-AB', 'estado' => '', 'fonte' => ''], $e1, 'Código OEM', 7, 'operacao-catalogo-2'));
        foreach ([
            [['tipo' => 'oem', 'valor' => '000123 ab', 'estado' => '', 'fonte' => ''], 'Este código já'],
            [['tipo' => 'pcb', 'valor' => 'X1', 'estado' => 'verificadissimo', 'fonte' => ''], 'Confira'],
            [['tipo' => 'principal', 'valor' => 'X2', 'estado' => '', 'fonte' => ''], 'Confira'],
            [['tipo' => 'pcb', 'valor' => ' ---', 'estado' => '', 'fonte' => ''], 'Confira'],
        ] as [$dados, $trecho]) {
            try {
                $this->cat->alterarCodigo(2, 'adicionar', $dados, $e2, 'Teste', 7, $this->chave());
                $this->fail('Código inválido aceito.');
            } catch (DomainException $e) {
                $this->assertStringContainsString($trecho, $e->getMessage());
            }
        }
        $this->expectException(DomainException::class);
        $this->cat->alterarCodigo(2, 'adicionar', ['tipo' => 'pcb', 'valor' => 'ZZ-1', 'estado' => '', 'fonte' => ''], $versao, 'Versão antiga', 7, $this->chave());
    }

    public function testCodigoPrincipalNaoSaiPelaRemocaoESubstituicaoMantemOLegadoSincronizado(): void
    {
        $principal = array_values(array_filter($this->cat->codigos(2), static fn ($c) => $c->tipo === 'principal'))[0];
        try {
            $this->cat->alterarCodigo(2, 'remover', ['codigo_id' => (string) $principal->id], 0, 'Tentativa', 7, $this->chave());
            $this->fail('Código principal removido.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('principal', $e->getMessage());
        }
        // Substituição pela edição do modelo: campo legado e código principal na mesma transação.
        $this->cad->alterar('modelo', 2, ['tipo' => 'placa', 'marca' => 'Samsung', 'modelo' => 'DB92-05043E', 'revisao' => '', 'variante' => ''], 0, 'Etiqueta nova', 7, $this->chave());
        $this->assertSame('DB92-05043E', $this->db->where('id', 2)->get('trifase_equipamento_modelos')->row()->modelo);
        $codigos = $this->cat->codigos(2);
        $this->assertSame(['principal' => 'DB92-05043E', 'outro' => 'DB92-05043D'], array_column($codigos, 'valor', 'tipo'));
        $this->assertSame([2], $this->ids('db92-05043d'), 'O código anterior continua pesquisável.');
        $this->assertSame([2], $this->ids('db9205043e'));
        $this->assertSame(1, $this->db->where('modelo_id', 2)->where('tipo', 'principal')->count_all_results('trifase_catalogo_codigos'));
        // Remoção de um código comum.
        $comum = array_values(array_filter($codigos, static fn ($c) => $c->tipo === 'outro'))[0];
        $this->cat->alterarCodigo(2, 'remover', ['codigo_id' => (string) $comum->id], $this->cat->versao(2), 'Código antigo removido', 7, $this->chave());
        $this->assertSame([], $this->ids('db92-05043d'));
    }

    public function testFalhaNoHistoricoDesfazOCodigoNaMesmaTransacao(): void
    {
        $this->db->query("CREATE TRIGGER falha_evento BEFORE INSERT ON trifase_cadastros_eventos BEGIN SELECT RAISE(ABORT, 'falha simulada'); END");
        $antes = $this->db->get('trifase_catalogo_codigos')->result_array();
        set_error_handler(static fn () => true, E_WARNING);
        try {
            $this->cat->alterarCodigo(2, 'adicionar', ['tipo' => 'pcb', 'valor' => 'PCB-FALHA', 'estado' => '', 'fonte' => ''], 0, 'Deve desfazer', 7, $this->chave());
            $this->fail('Falha simulada não propagada.');
        } catch (RuntimeException $e) {
            $this->assertSame($antes, $this->db->get('trifase_catalogo_codigos')->result_array());
        } finally {
            restore_error_handler();
        }
    }

    public function testRevisoesDistintasNaoSeFundemEChaveLegadaContinuaIgual(): void
    {
        $a = $this->cat->criar('placa', 'TCL', 'A010453', 7, ['revisao' => 'V1.5']);
        $b = $this->cat->criar('placa', 'TCL', 'A010453', 7, ['revisao' => 'V1.4']);
        $this->assertTrue($a['novo'] && $b['novo']);
        $this->assertNotSame($a['id'], $b['id']);
        $this->assertSame(['id' => $a['id'], 'novo' => false], $this->cat->criar('placa', 'TCL', 'A010453', 8, ['revisao' => 'V1.5']), 'Mesma chave reaproveita, sem criar outra.');
        $this->assertSame([$b['id'], $a['id'], 1], $this->ids('a010453'));
        // Sem revisão nem variante a chave é a histórica; o modelo antigo é reaproveitado, não duplicado.
        $this->assertSame(['id' => 1, 'novo' => false], $this->cat->criar('placa', 'TCL', 'A010453 V1.5', 7));
        $this->assertSame(hash('sha256', json_encode(['placa', 'tcl', 'a010453 v1.5'], JSON_THROW_ON_ERROR)), $this->db->where('id', 1)->get('trifase_equipamento_modelos')->row()->chave);
    }

    public function testEquivalenteSoPorGrafiaEBloqueadoSalvoVarianteJustificadaENuncaFunde(): void
    {
        $antes = $this->db->count_all('trifase_equipamento_modelos');
        $this->assertSame(['id' => 1, 'novo' => false], $this->cat->criar('placa', 'TCL', 'a010453  v1.5', 7), 'Só caixa e espaços repetidos: é a mesma chave e reaproveita.');
        foreach (['A010453V1.5', 'A010453-V1.5', 'a010453v1.5'] as $grafia) {
            try {
                $this->cat->criar('placa', 'TCL', $grafia, 7);
                $this->fail('Equivalente aceito: ' . $grafia);
            } catch (Trifase_catalogo_duplicidade $e) {
                $this->assertSame([1], array_map(static fn ($p) => (int) $p->id, $e->parecidos));
            }
        }
        $this->assertSame($antes, $this->db->count_all('trifase_equipamento_modelos'));
        // Variante legítima: mesmo PCB e revisão, firmware diferente. Exige a diferença e a justificativa.
        foreach ([['variante' => 'Firmware 2.1'], ['variante' => '', 'motivo' => 'sem diferença']] as $extra) {
            try {
                $this->cat->criar('placa', 'TCL', 'A010453V1.5', 7, $extra);
                $this->fail('Variante sem justificativa ou diferença aceita.');
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $v = $this->cat->criar('placa', 'TCL', 'A010453V1.5', 7, ['variante' => 'Firmware 2.1', 'motivo' => 'Mesmo PCB, EEPROM diferente conferida na bancada']);
        $this->assertTrue($v['novo']);
        $this->assertNotSame(1, $v['id']);
        $this->assertSame($antes + 1, $this->db->count_all('trifase_equipamento_modelos'));
        $evento = $this->db->where(['tipo' => 'modelo', 'recurso_id' => $v['id']])->get('trifase_cadastros_eventos')->row();
        $this->assertSame('Mesmo PCB, EEPROM diferente conferida na bancada', $evento->motivo);
        // A mesma variante, escrita de outro jeito, também é barrada.
        $this->expectException(Trifase_catalogo_duplicidade::class);
        $this->cat->criar('placa', 'TCL', 'A010453 V1.5', 7, ['variante' => 'FIRMWARE-2.1', 'motivo' => 'repetida']);
    }

    public function testReferenciaGravadaEmParaleloEntreAsConsultasEReaproveitadaENaoRecusada(): void
    {
        // Simula o outro processo: a segunda consulta (identidade) já vê a linha que a primeira (chave) não via.
        $primeira = $this->cat->criar('placa', 'Paralelo', 'PX-1', 7, ['revisao' => 'A']);
        $this->assertTrue($primeira['novo']);
        $mesma = $this->db->where('id', $primeira['id'])->get('trifase_equipamento_modelos')->row();
        $this->db->where('id', $primeira['id'])->update('trifase_equipamento_modelos', ['chave' => 'divergente']);
        try {
            $this->cat->criar('placa', 'Paralelo', 'px-1', 7, ['revisao' => 'A']);
            $this->fail('Equivalente com chave diferente deveria ser barrado.');
        } catch (Trifase_catalogo_duplicidade $e) {
            $this->assertSame([$primeira['id']], array_map(static fn ($p) => (int) $p->id, $e->parecidos));
        }
        $this->db->where('id', $primeira['id'])->update('trifase_equipamento_modelos', ['chave' => $mesma->chave]);
        $this->assertSame(['id' => $primeira['id'], 'novo' => false], $this->cat->criar('placa', 'Paralelo', 'PX-1', 7, ['revisao' => 'A']));
    }

    public function testBancoImpedeDuplicidadeAcidentalMesmoSemPassarPelaAplicacao(): void
    {
        $identidade = $this->db->where('id', 1)->get('trifase_equipamento_modelos')->row()->chave_identidade;
        $this->db->db_debug = false;
        $gravou = @$this->db->insert('trifase_equipamento_modelos', ['tipo' => 'placa', 'marca' => 'TCL', 'modelo' => 'a010453-v1.5', 'chave' => 'outra', 'chave_identidade' => $identidade, 'usuario_id' => 1, 'atualizado_em' => '2026-12-01 00:00:00']);
        $this->assertFalse($gravou);
        $this->assertSame(2, $this->db->count_all('trifase_equipamento_modelos'));
    }

    public function testEdicaoNaoPodeCriarEquivalenteNemFundirReferencias(): void
    {
        $outra = $this->cat->criar('placa', 'TCL', 'B777', 7)['id'];
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('equivalente');
        $this->cad->alterar('modelo', $outra, ['tipo' => 'placa', 'marca' => 'TCL', 'modelo' => 'A010453-V1.5', 'revisao' => '', 'variante' => ''], 0, 'Tentativa', 7, $this->chave());
    }

    public function testListasEditaveisAceitamNovasCategoriasSemAlterarCodigo(): void
    {
        $this->cat->adicionarVocabulo('categoria', 'Inversor de frequência trifásico', null, 1);
        $this->cat->adicionarVocabulo('tipo_equipamento', 'Servo drive CA', 'servo_drive', 1);
        $this->cat->adicionarVocabulo('aplicacao', 'Eixo de posicionamento', 'servo_drive', 1);
        $this->assertArrayHasKey('inversor_de_frequencia_trifasico', $this->cat->vocabulario('categoria'));
        $criada = $this->cat->criar('placa', 'WEG', 'SCA06-CPU', 7, ['categoria' => 'servo_drive', 'tipo_equipamento' => 'servo_drive_ca', 'aplicacao' => 'eixo_de_posicionamento']);
        $this->assertSame('Servo drive CA', $this->cat->retrato($criada['id'])['tipo_equipamento']['rotulo']);
        $this->assertSame([$criada['id']], $this->ids('', ['categoria' => 'servo_drive']));
        $this->assertSame([], $this->ids('', ['categoria' => 'clp']));
        // Nada de climatização é exigido: tecnologia, aplicação e função ficam vazias em outra categoria.
        $this->assertNull($this->db->where('id', $criada['id'])->get('trifase_equipamento_modelos')->row()->tecnologia);
        // Duplicada, grupo inválido e escopo incoerente.
        foreach ([['categoria', 'Servo drive', null], ['grupo_invalido', 'X', null], ['categoria', 'Y', 'clp']] as [$grupo, $rotulo, $escopo]) {
            try {
                $this->cat->adicionarVocabulo($grupo, $rotulo, $escopo, 1);
                $this->fail('Item inválido aceito.');
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function testClassificacaoSeparadaExigeOpcaoValidaCompativelEAtiva(): void
    {
        $criar = fn (array $extra) => $this->cat->criar('placa', 'Marca', 'COD-' . ++$this->n, 7, $extra);
        $this->assertTrue($criar([])['novo'], 'Todos os campos técnicos são opcionais.');
        $this->assertTrue($criar(['categoria' => 'climatizacao', 'tipo_equipamento' => 'split_hi_wall', 'tecnologia' => 'inverter', 'aplicacao' => 'evaporadora', 'funcao_placa' => 'controle'])['novo']);
        foreach ([['categoria' => 'inexistente'], ['tecnologia' => 'inverter'], ['categoria' => 'nobreak', 'tecnologia' => 'inverter'], ['categoria' => 'climatizacao', 'aplicacao' => 'controle']] as $extra) {
            try {
                $criar($extra);
                $this->fail('Classificação incoerente aceita: ' . json_encode($extra));
            } catch (DomainException $e) {
                $this->assertStringContainsString('opção válida', $e->getMessage());
            }
        }
        // Desativar só tira a opção das novas escolhas; o valor já gravado continua aceito na edição.
        $id = $criar(['categoria' => 'climatizacao', 'tecnologia' => 'inverter'])['id'];
        $voc = $this->db->where(['grupo' => 'tecnologia', 'chave' => 'inverter'])->get('trifase_catalogo_vocabulario')->row();
        $this->cat->alternarVocabulo((int) $voc->id, false);
        $this->assertArrayNotHasKey('inverter', $this->cat->vocabulario('tecnologia'));
        $registro = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        $this->assertSame('inverter', $this->cat->classificar(['categoria' => 'climatizacao', 'tecnologia' => 'inverter'], $registro)['tecnologia']);
        $this->expectException(DomainException::class);
        $criar(['categoria' => 'climatizacao', 'tecnologia' => 'inverter']);
    }

    public function testDuasUnidadesDeClientesDistintosCompartilhamReferenciaSemCompartilharDadosFisicos(): void
    {
        $extra = ['revisao' => 'V1.5', 'categoria' => 'climatizacao', 'aplicacao' => 'condensadora', 'codigo_tipo' => 'pcb'];
        $u1 = $this->eq->vincular(1, $this->dados(['selo' => 'SELO-A', 'serie' => 'SER-A'] + $extra), 7, $this->chave());
        $modelo = (int) $this->db->where('id', $u1)->get('trifase_equipamentos')->row()->modelo_id;
        $u2 = $this->eq->vincular(2, $this->dados(['selo' => 'SELO-B', 'serie' => 'SER-B', 'modelo_id' => (string) $modelo] + $extra), 8, $this->chave());
        $this->assertNotSame($u1, $u2);
        $a = $this->db->where('id', $u1)->get('trifase_equipamentos')->row();
        $b = $this->db->where('id', $u2)->get('trifase_equipamentos')->row();
        $this->assertSame([$modelo, 1, 'SELO-A', 'SER-A'], [(int) $a->modelo_id, (int) $a->cliente_id, $a->selo, $a->serie]);
        $this->assertSame([$modelo, 2, 'SELO-B', 'SER-B'], [(int) $b->modelo_id, (int) $b->cliente_id, $b->selo, $b->serie]);
        $this->assertSame([1], array_map(static fn ($h) => (int) $h->idOs, $this->eq->historico($u1)));
        $this->assertSame([2], array_map(static fn ($h) => (int) $h->idOs, $this->eq->historico($u2)));
        $this->assertSame(1, $this->db->where('modelo_id', $modelo)->where('tipo', 'pcb')->count_all_results('trifase_catalogo_codigos'));
        $this->assertSame(3, $this->db->count_all('trifase_equipamento_modelos'));
    }

    public function testRetratoDaOsPreservaDadosDaEntradaEAlteracaoPosteriorNaoOsMuda(): void
    {
        $this->eq->vincular(1, $this->dados(['selo' => 'SELO-R', 'revisao' => 'V2', 'linha' => 'Elite', 'categoria' => 'climatizacao', 'tecnologia' => 'inverter', 'codigo_tipo' => 'pcb']), 7, $this->chave());
        $vinculo = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row();
        $retrato = json_decode($vinculo->referencia, true);
        $this->assertSame(['V2', 'Elite', 'Inverter', 'climatizacao'], [$retrato['revisao'], $retrato['linha'], $retrato['tecnologia']['rotulo'], $retrato['categoria']['chave']]);
        $this->assertSame(['principal', 'pcb'], array_column($retrato['codigos'], 'tipo'));
        $antes = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row_array();
        // O catálogo muda depois: código, listas e códigos extras. A OS continua igual.
        $modelo = (int) $retrato['modelo_id'];
        $this->cad->alterar('modelo', $modelo, ['tipo' => 'placa', 'marca' => 'Midea', 'modelo' => 'MX-35 BP3-B', 'revisao' => 'V3', 'variante' => '', 'categoria' => 'nobreak', 'linha' => 'Outra'], 0, 'Correção do catálogo', 7, $this->chave());
        $this->cat->alterarCodigo($modelo, 'adicionar', ['tipo' => 'oem', 'valor' => 'NOVO-OEM', 'estado' => '', 'fonte' => ''], $this->cat->versao($modelo), 'Novo código', 7, $this->chave());
        $this->assertSame($antes, $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row_array());
        $this->assertSame('MX-35 BP3', $this->eq->porOs(1)->modelo);
        $this->assertSame('V2', json_decode($this->eq->porOs(1)->referencia, true)['revisao']);
        // A OS anterior à migration nunca ganha retrato retroativo a partir do catálogo atual.
        $this->assertNull($this->db->where('os_id', 3)->get('trifase_os_equipamentos')->row()->referencia);
        $this->assertSame($this->antes['vinculos'][0]['modelo'], $this->eq->porOs(3)->modelo);
    }

    public function testReaproveitarReferenciaEditadaManualmenteNaoReescreveOCadastroOriginal(): void
    {
        $this->eq->vincular(1, $this->dados(['selo' => 'S-1', 'revisao' => 'V1']), 7, $this->chave());
        $modelo = (int) $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row()->equipamento_id;
        $id = (int) $this->db->where('id', $modelo)->get('trifase_equipamentos')->row()->modelo_id;
        // Escolheu no catálogo e depois mudou a revisão: cria outra referência, sem reescrever a escolhida.
        $this->eq->vincular(2, $this->dados(['selo' => 'S-2', 'modelo_id' => (string) $id, 'revisao' => 'V2']), 7, $this->chave());
        $this->assertSame('V1', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->revisao);
        $this->assertSame(4, $this->db->count_all('trifase_equipamento_modelos'));
    }

    public function testBuscaDeModelosParaAsOsEncontraPorCodigoELimitaA25(): void
    {
        for ($i = 0; $i < 30; ++$i) {
            $this->cat->criar('placa', 'Lote', 'LOTE-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT), 7);
        }
        $this->assertCount(25, $this->eq->modelos('lote'));
        $this->assertSame([1], array_map(static fn ($m) => (int) $m->id, $this->eq->modelos('a010453v15')));
        $this->assertSame(30, $this->cat->buscar('lote', [], 10, 0)['total']);
        $this->assertCount(10, $this->cat->buscar('lote', [], 10, 20)['linhas']);
    }
}
