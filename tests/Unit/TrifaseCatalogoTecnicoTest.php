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
            $this->assertSame([null, null, ''], [$m->tipo_id, $m->linha, $m->revisao]);
            $this->assertNotNull($m->chave_identidade);
        }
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

    private function ar(): Trifase_catalogo_atributo_model
    {
        return $this->cat->atributos();
    }

    private function tipo(string $chave): int
    {
        return (int) $this->db->where(['grupo' => 'tipo_equipamento', 'chave' => $chave])->get('trifase_catalogo_vocabulario')->row()->id;
    }

    private function atr(string $tipo, string $chave): int
    {
        return (int) $this->db->where(['tipo_id' => $this->tipo($tipo), 'chave' => $chave])->get('trifase_catalogo_atributos')->row()->id;
    }

    private function opc(int $atributo, string $chave): int
    {
        return (int) $this->db->where(['atributo_id' => $atributo, 'chave' => $chave])->get('trifase_catalogo_opcoes')->row()->id;
    }

    /** @var array{0: int, 1: int, 2: int, 3: int}|null */
    private ?array $tipoClima = null;

    /**
     * Tipo "Placa eletrônica — Condensadora" mais dois atributos de teste que as sementes não trazem (número e texto filtráveis),
     * criados pela própria API administrativa: [tipo, capacidade numérica, aplicação (semente), plataforma de texto].
     *
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function arCondicionado(): array
    {
        if ($this->tipoClima === null) {
            $tipo = $this->tipo('placa_condensadora');
            $capacidade = $this->ar()->criarAtributo($tipo, ['rotulo' => 'Capacidade BTU', 'tipo_dado' => 'numero', 'unidade' => 'BTU/h', 'filtravel' => '1'], 1);
            $plataforma = $this->ar()->criarAtributo($tipo, ['rotulo' => 'Plataforma', 'tipo_dado' => 'texto', 'filtravel' => '1'], 1);
            $this->tipoClima = [$tipo, $capacidade, $this->atr('placa_condensadora', 'aplicacao'), $plataforma];
        }

        return $this->tipoClima;
    }

    private function nova(string $marca, string $codigo, int $tipo, array $atributos, array $extra = []): int
    {
        return $this->cat->criar('placa', $marca, $codigo, 7, ['tipo_id' => (string) $tipo, 'atributos' => array_combine(array_map('strval', array_keys($atributos)), $atributos)] + $extra)['id'];
    }

    private function valor(int $modelo, int $atributo): ?object
    {
        return $this->ar()->valoresDoModelo($modelo)[$atributo] ?? null;
    }

    public function testSementesPequenasEOpcionaisEOsModelosAntigosContinuamSemTipo(): void
    {
        $this->assertCount(6, $this->ar()->categorias());
        $rotulos = array_map(static fn ($t) => $t->rotulo, $this->ar()->tipos());
        sort($rotulos);
        $this->assertSame(['Ar-condicionado completo', 'Fonte ATX', 'Inversor de frequência', 'Inversor solar', 'Notebook', 'Placa eletrônica — Condensadora', 'Placa eletrônica — Evaporadora', 'Placa eletrônica — Outros', 'Placa-mãe de computador'], $rotulos);
        $this->assertCount(8, $this->ar()->definicoes($this->tipo('placa_condensadora')));
        $this->assertSame(0, $this->db->where('obrigatorio', 1)->count_all_results('trifase_catalogo_atributos'), 'Nenhuma obrigatoriedade por padrão.');
        $this->assertSame(0, $this->db->count_all('trifase_catalogo_valores'), 'Nenhum valor é inventado.');
        $this->assertSame(0, $this->db->where('tipo_id IS NOT NULL', null, false)->count_all_results('trifase_equipamento_modelos'), 'Os modelos antigos não são classificados.');
        $tipos = $this->db->count_all('trifase_catalogo_vocabulario') + $this->db->count_all('trifase_catalogo_atributos') + $this->db->count_all('trifase_catalogo_opcoes');
        $this->migrarCatalogoTecnico();
        $this->assertSame($tipos, $this->db->count_all('trifase_catalogo_vocabulario') + $this->db->count_all('trifase_catalogo_atributos') + $this->db->count_all('trifase_catalogo_opcoes'), 'Repetir a migration não duplica as sementes.');
        // Exemplos do proprietário: nada de PCB, P/N, marca ou revisão como atributo (já são códigos e campos universais).
        $chaves = array_column($this->db->get('trifase_catalogo_atributos')->result_array(), 'chave');
        $this->assertSame([], array_intersect($chaves, ['pcb', 'part_number', 'marca', 'revisao', 'fabricante', 'modelo']));
    }

    public function testConfiguracaoAdministrativaCriaCategoriaTipoAtributosEOpcoesSemAlterarCodigo(): void
    {
        $a = $this->ar();
        $a->adicionarCategoria('Servo acionamentos', 1);
        $tipo = $a->adicionarTipo('Servo drive CA', 'servo_acionamentos', 1);
        $potencia = $a->criarAtributo($tipo, ['rotulo' => 'Potência nominal', 'tipo_dado' => 'numero', 'unidade' => 'kW', 'filtravel' => '1'], 1);
        $modo = $a->criarAtributo($tipo, ['rotulo' => 'Modo de controle', 'tipo_dado' => 'lista', 'filtravel' => '1'], 1);
        $posicao = $a->criarOpcao($modo, 'Posição', 1);
        $a->criarOpcao($modo, 'Velocidade', 1);
        $sto = $a->criarAtributo($tipo, ['rotulo' => 'Possui STO', 'tipo_dado' => 'booleano', 'filtravel' => '1'], 1);
        $obs = $a->criarAtributo($tipo, ['rotulo' => 'Observações técnicas', 'tipo_dado' => 'texto'], 1);
        $this->assertSame(['potencia_nominal', 'modo_de_controle', 'possui_sto', 'observacoes_tecnicas'], array_map(static fn ($d) => $d->chave, $a->definicoes($tipo)));
        $this->assertCount(2, $a->definicoes($tipo)[1]->opcoes);
        $id = $this->nova('WEG', 'SCA06-CPU', $tipo, [$potencia => '3,5', $modo => (string) $posicao, $sto => '1', $obs => 'Entrada 24 V']);
        $this->assertSame(['3,5 kW', 'Posição', 'Sim', 'Entrada 24 V'], array_map(fn ($atributo) => $a->formatar($this->valor($id, $atributo)), [$potencia, $modo, $sto, $obs]));
        $this->assertSame('SCA06-CPU', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->modelo, 'O código principal não é afetado pelos atributos.');
        // Recusas
        $recusas = [
            fn () => $a->adicionarCategoria('Servo acionamentos', 1),
            fn () => $a->adicionarTipo('Soft-starter', 'categoria_inexistente', 1),
            fn () => $a->adicionarTipo('Servo drive CA', 'servo_acionamentos', 1),
            fn () => $a->criarAtributo($tipo, ['rotulo' => 'Potência Nominal', 'tipo_dado' => 'numero'], 1),
            fn () => $a->criarAtributo($tipo, ['rotulo' => 'Cor', 'tipo_dado' => 'texto', 'unidade' => 'kW'], 1),
            fn () => $a->criarAtributo($tipo, ['rotulo' => 'Cor', 'tipo_dado' => 'json'], 1),
            fn () => $a->criarAtributo(999999, ['rotulo' => 'Cor', 'tipo_dado' => 'texto'], 1),
            fn () => $a->criarOpcao($potencia, 'Alta', 1),
            fn () => $a->criarOpcao($modo, 'posicao', 1),
        ];
        foreach ($recusas as $n => $acao) {
            try {
                $acao();
                $this->fail("Recusa $n não ocorreu.");
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        // Edição: rótulo, ordem, obrigatoriedade e filtro sempre; tipo de dado e unidade só enquanto ninguém tem valor.
        $a->editarAtributo($potencia, ['rotulo' => 'Potência', 'tipo_dado' => 'numero', 'unidade' => 'kW', 'obrigatorio' => '1', 'filtravel' => '1', 'ordem' => '5'], 1);
        $this->assertSame(['Potência', '1', '5'], array_values(array_map('strval', array_intersect_key((array) $this->db->where('id', $potencia)->get('trifase_catalogo_atributos')->row(), array_flip(['rotulo', 'obrigatorio', 'ordem'])))));
        foreach ([['tipo_dado' => 'texto', 'unidade' => ''], ['tipo_dado' => 'numero', 'unidade' => 'W']] as $mudanca) {
            try {
                $a->editarAtributo($potencia, ['rotulo' => 'Potência'] + $mudanca, 1);
                $this->fail('Tipo de dado ou unidade mudou com valores gravados.');
            } catch (DomainException $e) {
                $this->assertStringContainsString('não podem mudar', $e->getMessage());
            }
        }
        $livre = $a->criarAtributo($tipo, ['rotulo' => 'Livre', 'tipo_dado' => 'texto'], 1);
        $a->editarAtributo($livre, ['rotulo' => 'Livre', 'tipo_dado' => 'numero', 'unidade' => 'V'], 1);
        $this->assertSame('numero', $this->db->where('id', $livre)->get('trifase_catalogo_atributos')->row()->tipo_dado);
        // Histórico de cada definição
        $eventos = $this->db->where('tipo', 'catalogo_definicao')->get('trifase_cadastros_eventos')->result();
        $this->assertGreaterThanOrEqual(10, count($eventos));
        $this->assertStringContainsString('Servo drive CA', implode(' ', array_column($eventos, 'depois')));
    }

    public function testAtributosSaoValidadosNoServidorPorTipoDeDadoOpcaoETipo(): void
    {
        [$ar, $capacidade, $aplicacao, $plataforma] = $this->arCondicionado();
        $wifi = $this->ar()->criarAtributo($ar, ['rotulo' => 'Possui Wi-Fi', 'tipo_dado' => 'booleano'], 1);
        $potenciaFonte = $this->atr('fonte_atx', 'potencia_nominal');
        $opcaoTecnologia = $this->opc($this->atr('placa_condensadora', 'tecnologia'), 'inverter');
        $antes = [$this->db->count_all('trifase_equipamento_modelos'), $this->db->count_all('trifase_catalogo_valores')];
        $invalidos = [
            'texto em campo numérico' => [$capacidade => 'abc'],
            'lixo depois do número' => [$capacidade => '12 000,5x'],
            'mais de 14 inteiros' => [$capacidade => '1234567890123456'],
            'milhar à brasileira' => [$capacidade => '12.000'],
            'opção de outro atributo' => [$aplicacao => (string) $opcaoTecnologia],
            'opção inexistente' => [$aplicacao => '999999'],
            'atributo de outro tipo' => [$potenciaFonte => '750'],
            'atributo inexistente' => ['999999' => 'x'],
            'texto longo demais' => [$plataforma => str_repeat('a', 256)],
            'booleano inválido' => [$wifi => '2'],
            'valor em formato de lista' => [$capacidade => ['1']],
        ];
        foreach ($invalidos as $nome => $atributos) {
            try {
                $this->nova('Marca', 'INV-' . md5($nome), $ar, $atributos);
                $this->fail("Aceito: $nome");
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage(), $nome);
            }
        }
        $this->assertSame($antes, [$this->db->count_all('trifase_equipamento_modelos'), $this->db->count_all('trifase_catalogo_valores')], 'Entrada inválida não grava nem a referência.');
        $id = $this->nova('Marca', 'VAL-OK', $ar, [$capacidade => '12000', $aplicacao => (string) $this->opc($aplicacao, 'split_hi_wall'), $plataforma => ' Plataforma X ', $wifi => '0']);
        $capacidadeGravada = $this->db->where(['modelo_id' => $id, 'atributo_id' => $capacidade])->get('trifase_catalogo_valores')->row();
        $this->assertEquals(12000, $capacidadeGravada->valor_numero, 'Número é armazenado como número, não como texto.');
        $this->assertNull($capacidadeGravada->valor_texto);
        $this->assertSame('Plataforma X', $this->valor($id, $plataforma)->valor_texto);
        $this->assertSame('Não', $this->ar()->formatar($this->valor($id, $wifi)));
        $this->assertEquals(1.5, $this->valor($this->nova('Marca', 'VAL-DEC', $ar, [$capacidade => '1,5']), $capacidade)->valor_numero, 'Vírgula decimal brasileira.');
    }

    public function testUmValorPorAtributoEAtualizacaoNaoDuplica(): void
    {
        [$ar, $capacidade] = $this->arCondicionado();
        $id = $this->nova('Marca', 'UNI-1', $ar, [$capacidade => '9000']);
        $plano = $this->ar()->planejar($ar, [(string) $capacidade => '12000'], false, $this->ar()->valoresDoModelo($id));
        $this->ar()->aplicar($id, $plano, 7);
        $this->assertSame(1, $this->db->where(['modelo_id' => $id, 'atributo_id' => $capacidade])->count_all_results('trifase_catalogo_valores'));
        $this->assertEquals(12000, $this->valor($id, $capacidade)->valor_numero);
        $this->assertSame([], $this->ar()->planejar($ar, [(string) $capacidade => '12000,000'], false, $this->ar()->valoresDoModelo($id)), 'Mesmo valor não gera alteração.');
        $this->db->db_debug = false;
        $this->assertFalse(@$this->db->insert('trifase_catalogo_valores', ['modelo_id' => $id, 'atributo_id' => $capacidade, 'valor_numero' => 1, 'usuario_id' => 7, 'atualizado_em' => '2026-12-24 10:00:00']), 'O banco recusa o segundo valor do mesmo atributo.');
    }

    public function testObrigatoriedadeSoValeNoCadastroCompletoENuncaInvalidaRegistrosAntigos(): void
    {
        [$ar, $capacidade, , $plataforma] = $this->arCondicionado();
        $rapida = $this->nova('Obr', 'Q-1', $ar, []);
        $this->ar()->editarAtributo($capacidade, ['obrigatorio' => '1'], 1);
        // Cadastro rápido (OS) e registros existentes nunca são impedidos.
        $this->assertGreaterThan(0, $this->nova('Obr', 'Q-RAPIDO', $ar, []));
        $this->eq->vincular(1, $this->dados(['marca' => 'Obr', 'modelo' => 'Q-OS', 'tipo_id' => (string) $ar, 'atributos' => []]), 7, $this->chave());
        $versao = $this->cat->versao($rapida);
        $this->cat->alterarTecnico($rapida, ['tipo_id' => (string) $ar, 'atributos' => [(string) $plataforma => 'Só a plataforma']], $versao, 'Operação não relacionada', 7, $this->chave());
        $this->assertNull($this->valor($rapida, $capacidade), 'Registro antigo editado sem preencher o campo que passou a ser obrigatório.');
        // Cadastro técnico completo exige.
        try {
            $this->cat->criar('placa', 'Obr', 'Q-COMPLETO', 7, ['tipo_id' => (string) $ar, 'atributos' => [], 'exigir_obrigatorios' => true]);
            $this->fail('Obrigatório ignorado no cadastro completo.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Capacidade', $e->getMessage());
        }
        $this->assertSame(0, $this->db->where('modelo', 'Q-COMPLETO')->count_all_results('trifase_equipamento_modelos'));
        $completo = $this->cat->criar('placa', 'Obr', 'Q-COMPLETO', 7, ['tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => '12000'], 'exigir_obrigatorios' => true])['id'];
        // Um valor obrigatório já preenchido não pode ser esvaziado.
        try {
            $this->cat->alterarTecnico($completo, ['tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => '']], 0, 'Esvaziar', 7, $this->chave());
            $this->fail('Obrigatório esvaziado.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('obrigatório', $e->getMessage());
        }
        $this->assertEquals(12000, $this->valor($completo, $capacidade)->valor_numero);
    }

    public function testTrocaDeTipoExigeConfirmacaoNuncaApagaEOsValoresDeOutroTipoNaoInterferem(): void
    {
        [$ar, $capacidade, , $plataforma] = $this->arCondicionado();
        $fonte = $this->tipo('fonte_atx');
        $potencia = $this->atr('fonte_atx', 'potencia_nominal');
        $id = $this->nova('Troca', 'TR-1', $ar, [$capacidade => '12000', $plataforma => 'P1']);
        $this->assertSame([$id], $this->ids('', ['tipo' => (string) $ar, 'min' => [$capacidade => '10000']]));
        $versao = $this->cat->versao($id);
        try {
            $this->cat->alterarTecnico($id, ['tipo_id' => (string) $fonte, 'atributos' => [(string) $potencia => '750']], $versao, 'Era uma fonte', 7, 'troca-sem-confirmar-1');
            $this->fail('Troca sem confirmação.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Capacidade', $e->getMessage());
            $this->assertStringContainsString('Plataforma', $e->getMessage());
        }
        $this->assertSame($ar, (int) $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->tipo_id, 'Recusa não altera nada.');
        $evento = $this->cat->alterarTecnico($id, ['tipo_id' => (string) $fonte, 'atributos' => [(string) $potencia => '750'], 'confirmar_troca' => '1'], $versao, 'Era uma fonte', 7, 'troca-confirmada-0001');
        $this->assertSame($evento, $this->cat->alterarTecnico($id, ['tipo_id' => (string) $fonte, 'atributos' => [(string) $potencia => '750'], 'confirmar_troca' => '1'], $versao, 'Era uma fonte', 7, 'troca-confirmada-0001'), 'Repetição idempotente.');
        $this->assertSame(3, count($this->ar()->valoresDoModelo($id)), 'Nada foi apagado: 2 do tipo anterior + 1 do novo.');
        $this->assertEquals(12000, $this->valor($id, $capacidade)->valor_numero);
        $this->assertSame([], $this->ids('', ['tipo' => (string) $ar]), 'Valores do tipo anterior não aparecem nos filtros do tipo antigo...');
        $this->assertSame([$id], $this->ids('', ['tipo' => (string) $fonte, 'min' => [$potencia => '700']]));
        $this->assertSame([$id], $this->ids('', ['tipo' => (string) $fonte, 'min' => [$capacidade => '99999']]), '...nem interferem nos filtros do tipo atual (atributo de outro tipo é ignorado).');
        $this->assertSame(['Potência nominal'], array_column($this->ar()->retrato($id, $fonte), 'rotulo'), 'O retrato da OS só leva os valores do tipo atual.');
        $historico = $this->db->where(['tipo' => 'modelo', 'recurso_id' => $id, 'operacao' => 'troca-confirmada-0001'])->get('trifase_cadastros_eventos')->row();
        $this->assertSame('Placa eletrônica — Condensadora', json_decode($historico->antes, true)['tipo']);
        $this->assertArrayHasKey('Placa eletrônica — Condensadora / Capacidade BTU', json_decode($historico->antes, true)['atributos']);
        $this->assertSame('Fonte ATX', json_decode($historico->depois, true)['tipo']);
        $this->assertSame('750 W', json_decode($historico->depois, true)['atributos']['Fonte ATX / Potência nominal']);
        // Voltar ao tipo anterior também pede confirmação, e os valores reaparecem.
        $versao = $this->cat->versao($id);
        try {
            $this->cat->alterarTecnico($id, ['tipo_id' => (string) $ar, 'atributos' => []], $versao, 'Voltou', 7, 'troca-volta-0000001');
            $this->fail('Troca de volta sem confirmação.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Potência nominal', $e->getMessage());
        }
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $ar, 'atributos' => [], 'confirmar_troca' => '1'], $versao, 'Voltou', 7, 'troca-volta-0000002');
        $this->assertSame([$id], $this->ids('', ['tipo' => (string) $ar, 'min' => [$capacidade => '10000']]), 'Os valores reaparecem.');
        $this->assertEquals(750, $this->valor($id, $potencia)->valor_numero, 'Os valores do tipo de onde saiu seguem guardados.');
    }

    public function testVersaoAntigaEIdentificadorReutilizadoNaoGravamTipoOuAtributos(): void
    {
        [$ar, $capacidade] = $this->arCondicionado();
        $id = $this->nova('Ver', 'V-1', $ar, [$capacidade => '9000']);
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => '12000']], 0, 'Primeira', 7, 'versao-op-0000000001');
        foreach ([[0, 'versao-op-0000000002', '15000'], [$this->cat->versao($id), 'versao-op-0000000001', '15000']] as [$versao, $op, $valor]) {
            try {
                $this->cat->alterarTecnico($id, ['tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => $valor]], $versao, 'Outra', 7, $op);
                $this->fail('Aceitou versão antiga ou identificador reutilizado.');
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $this->assertEquals(12000, $this->valor($id, $capacidade)->valor_numero);
    }

    public function testFiltrosPorAtributoSaoNumericosEPesquisaEncontraTextoTecnico(): void
    {
        [$ar, $capacidade, $aplicacao, $plataforma] = $this->arCondicionado();
        $wifi = $this->ar()->criarAtributo($ar, ['rotulo' => 'Possui Wi-Fi', 'tipo_dado' => 'booleano', 'filtravel' => '1'], 1);
        $firmware = $this->atr('placa_condensadora', 'firmware');
        $evaporadora = (string) $this->opc($aplicacao, 'cassete');
        $r1 = $this->nova('Gen', 'R1', $ar, [$capacidade => '9000', $aplicacao => $evaporadora, $plataforma => 'Platform ABC-1', $wifi => '1', $firmware => 'fw-x']);
        $r2 = $this->nova('Gen', 'R2', $ar, [$capacidade => '12000', $aplicacao => (string) $this->opc($aplicacao, 'split_hi_wall'), $plataforma => 'XYZ', $wifi => '0']);
        $r3 = $this->nova('Gen', 'R3', $ar, [$capacidade => '18000', $aplicacao => $evaporadora, $plataforma => 'abc 1 beta']);
        $this->assertSame([$r2, $r3], $this->ids('', ['tipo' => (string) $ar, 'min' => [$capacidade => '10000']]), 'Comparação numérica: 9000 não é "maior" que 10000.');
        $this->assertSame([$r1, $r2], $this->ids('', ['tipo' => (string) $ar, 'max' => [$capacidade => '12000']]));
        $this->assertSame([$r2], $this->ids('', ['tipo' => (string) $ar, 'min' => [$capacidade => '10000', ], 'max' => [$capacidade => '15000']]));
        $this->assertSame([$r1, $r3], $this->ids('', ['tipo' => (string) $ar, 'attr' => [$aplicacao => $evaporadora]]));
        $this->assertSame([$r1, $r3], $this->ids('', ['tipo' => (string) $ar, 'attr' => [$plataforma => 'abc1']]));
        $this->assertSame([$r1], $this->ids('', ['tipo' => (string) $ar, 'attr' => [$wifi => '1']]));
        $this->assertSame([$r2], $this->ids('', ['tipo' => (string) $ar, 'attr' => [$wifi => '0']]));
        $this->assertSame([$r1, $r3], $this->ids('abc-1'), 'A busca livre também encontra atributos de texto pesquisáveis.');
        $this->assertCount(3, $this->ids('', ['tipo' => (string) $ar, 'attr' => [$firmware => 'fw-x']]), 'Atributo não filtrável é ignorado.');
        $this->assertSame([], $this->ids('fw-x'), 'Texto de atributo não pesquisável não entra na busca livre.');
        $this->assertSame([$r1, $r2, $r3], $this->ids('', ['categoria' => 'climatizacao']));
        $this->assertSame([], $this->ids('', ['categoria' => 'informatica']));
        // Desativar o atributo o retira dos filtros e das novas entradas, sem apagar valores.
        $this->ar()->alternarAtributo($capacidade, false, 1);
        $this->assertCount(3, $this->ids('', ['tipo' => (string) $ar, 'min' => [$capacidade => '10000']]));
        $this->assertEquals(18000, $this->valor($r3, $capacidade)->valor_numero);
        try {
            $this->ar()->planejar($ar, [(string) $capacidade => '5000'], false, $this->ar()->valoresDoModelo($r3));
            $this->fail('Atributo desativado recebeu valor.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('desativado', $e->getMessage());
        }
        $this->assertSame([], $this->ar()->planejar($ar, [(string) $capacidade => '18000'], false, $this->ar()->valoresDoModelo($r3)), 'Reenviar o valor atual de um atributo desativado não é erro nem alteração.');
        $this->assertSame('18000 BTU/h', array_column($this->ar()->retrato($r3, $ar), 'valor', 'chave')['capacidade_btu'], 'Valor preservado continua no retrato.');
        $this->ar()->alternarAtributo($capacidade, true, 1);
        $this->assertSame([$r3], $this->ids('', ['tipo' => (string) $ar, 'min' => [$capacidade => '15000']]));
    }

    public function testAlterarDefinicoesNaoMudaORetratoDasOsAntigasEOsNaoAlteraOCadastroUniversal(): void
    {
        [$ar, $capacidade, $aplicacao] = $this->arCondicionado();
        $evaporadora = $this->opc($aplicacao, 'cassete');
        $this->eq->vincular(1, $this->dados(['selo' => 'S-H', 'revisao' => 'V1', 'tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => '12000', (string) $aplicacao => (string) $evaporadora]]), 7, $this->chave());
        $os = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row_array();
        $retrato = json_decode($os['referencia'], true);
        $this->assertSame(['placa_condensadora', 'climatizacao'], [$retrato['tipo']['chave'], $retrato['categoria']['chave']]);
        $this->assertEquals(['Capacidade BTU' => '12000 BTU/h', 'Aplicação' => 'Cassete'], array_column($retrato['atributos'], 'valor', 'rotulo'));
        $modelo = $retrato['modelo_id'];
        // Definições e valores mudam depois.
        $this->ar()->editarAtributo($capacidade, ['rotulo' => 'Capacidade nominal', 'tipo_dado' => 'numero', 'unidade' => 'BTU/h'], 1);
        $this->ar()->editarOpcao($evaporadora, ['rotulo' => 'Unidade interna'], 1);
        $this->ar()->alternarAtributo($aplicacao, false, 1);
        $this->ar()->renomearVocabulo($ar, 'Placa de ar-condicionado (nova grafia)', 1);
        $this->cat->alterarTecnico($modelo, ['tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => '18000']], $this->cat->versao($modelo), 'Correção do catálogo', 7, $this->chave());
        $this->assertSame($os, $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row_array(), 'A OS antiga continua exatamente igual.');
        $this->assertSame('12000 BTU/h', array_column(json_decode($this->eq->porOs(1)->referencia, true)['atributos'], 'valor', 'rotulo')['Capacidade BTU']);
        // Em outra OS, escolher a referência existente e digitar atributos diferentes não altera o cadastro universal.
        $antes = [$this->db->count_all('trifase_equipamento_modelos'), $this->ar()->resumo($modelo)];
        $this->eq->vincular(2, $this->dados(['selo' => 'S-I', 'modelo_id' => (string) $modelo, 'atributos' => [(string) $capacidade => '99999']]), 8, $this->chave());
        $this->assertSame($antes, [$this->db->count_all('trifase_equipamento_modelos'), $this->ar()->resumo($modelo)]);
        $this->assertSame('18000 BTU/h', array_column(json_decode($this->db->where('os_id', 2)->get('trifase_os_equipamentos')->row()->referencia, true)['atributos'], 'valor', 'chave')['capacidade_btu'], 'A OS nova leva o retrato atual do catálogo.');
    }

    public function testQuickCadastroNaOsNaoExigeTipoNemAtributosEAtributosSemTipoSaoRecusados(): void
    {
        [$ar, $capacidade] = $this->arCondicionado();
        $this->assertGreaterThan(0, $this->eq->vincular(1, $this->dados(['selo' => 'S-Q']), 7, $this->chave()));
        $this->assertNull(json_decode($this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row()->referencia, true)['tipo'], 'Sem tipo, o retrato não inventa classificação.');
        $this->expectException(DomainException::class);
        $this->eq->vincular(2, $this->dados(['marca' => 'Sem', 'modelo' => 'Tipo', 'atributos' => [(string) $capacidade => '12000']]), 7, $this->chave());
    }

    public function testCodigosNoLimiteDoCampoLegadoNaoSaoCortadosNemFundidosPeloNormalizador(): void
    {
        $base = str_repeat('A', 100);
        $cento20 = $base . str_repeat('B', 20) . 'X';   // 121 caracteres
        $outro120 = $base . str_repeat('B', 20) . 'Y';   // difere só depois do 120
        $limite = str_repeat('Z', 160);
        $this->assertSame($limite, trifaseCatalogoBusca($limite), 'O normalizador não corta antes do limite do campo (160).');
        $this->assertNotSame(trifaseCatalogoBusca($cento20), trifaseCatalogoBusca($outro120), 'Sufixos distintos depois do caractere 120 continuam distintos.');
        $a = $this->cat->criar('placa', 'Longo', $cento20, 7)['id'];
        $b = $this->cat->criar('placa', 'Longo', $outro120, 7)['id'];
        $c = $this->cat->criar('placa', 'Longo', $limite, 7)['id'];
        $this->assertCount(3, array_unique([$a, $b, $c]), 'Referências cujo código só difere no sufixo não são equivalentes.');
        foreach ([$a => $cento20, $b => $outro120, $c => $limite] as $id => $codigo) {
            $this->assertSame($codigo, $this->db->where(['modelo_id' => $id, 'tipo' => 'principal'])->get('trifase_catalogo_codigos')->row()->valor, 'O código principal guarda o texto inteiro, igual ao campo legado.');
            $this->assertSame($codigo, $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->modelo);
        }
        $this->assertSame([$a], $this->ids($cento20));
        $this->assertSame([$b], $this->ids($outro120));
        $v = $this->cat->versao($c);
        $this->cat->alterarCodigo($c, 'adicionar', ['tipo' => 'oem', 'valor' => str_repeat('9', 160), 'estado' => '', 'fonte' => ''], $v, 'Código no limite', 7, $this->chave());
        $this->expectException(DomainException::class);
        $this->cat->alterarCodigo($c, 'adicionar', ['tipo' => 'oem', 'valor' => str_repeat('8', 161), 'estado' => '', 'fonte' => ''], $this->cat->versao($c), 'Acima do limite', 7, $this->chave());
    }

    public function testNormalizacaoNaoPerdeSufixoQuandoAMaiusculaAlongaOTexto(): void
    {
        $ss = str_repeat('ß', 80);                       // 80 caracteres que viram 160 ao pôr em maiúsculas
        $this->assertSame(160, mb_strlen(trifaseCatalogoBusca($ss)));
        $x = $this->cat->criar('placa', 'Unicode', $ss . 'X', 7)['id'];   // 81 caracteres de entrada, 161 normalizados
        $y = $this->cat->criar('placa', 'Unicode', $ss . 'Y', 7)['id'];
        $this->assertNotSame($x, $y, 'Sufixos distintos depois da expansão continuam distintos.');
        $this->assertNotSame(trifaseCatalogoIdentidade('placa', 'Unicode', $ss . 'X'), trifaseCatalogoIdentidade('placa', 'Unicode', $ss . 'Y'));
        $this->assertSame([$x], $this->ids($ss . 'X'));
        $this->assertSame([$y], $this->ids($ss . 'Y'));
        $this->assertGreaterThan(160, mb_strlen($this->db->where(['modelo_id' => $x, 'tipo' => 'principal'])->get('trifase_catalogo_codigos')->row()->busca), 'A pesquisa guarda o texto normalizado inteiro.');
    }

    public function testAuditoriaDetectaDivergenciasComONormalizadorRealESemAlterarNada(): void
    {
        $limpo = $this->cat->auditar();
        $this->assertSame([0, 0, 0, 0, 0, 0], [count($limpo['sem_principal']), count($limpo['principal_diferente']), count($limpo['chave_divergente']), count($limpo['identidade_ausente']), count($limpo['identidade_divergente']), count($limpo['equivalentes'])], 'Catálogo sem divergência: auditoria limpa.');
        $a = $this->cat->criar('placa', 'Aud', 'ABC-1', 7, ['revisao' => 'R1'])['id'];
        $this->cat->criar('placa', 'Aud', 'OK-1', 7);
        // Emula o que o código anterior faz ao editar: muda o campo legado e recalcula a chave sem revisão, sem tocar no principal nem na identidade.
        $this->db->where('id', $a)->update('trifase_equipamento_modelos', ['modelo' => 'ABC-2', 'chave' => trifaseCatalogoChave('placa', 'Aud', 'ABC-2')]);
        // Referência criada pelo código anterior: sem identidade e sem código principal; e uma equivalente por grafia da primeira.
        foreach (['ABC 2' => 'R1', 'Antiga 1' => ''] as $modelo => $revisao) {
            $this->db->insert('trifase_equipamento_modelos', ['tipo' => 'placa', 'marca' => 'Aud', 'modelo' => $modelo, 'revisao' => $revisao, 'chave' => trifaseCatalogoChave('placa', 'Aud', $modelo, $revisao), 'usuario_id' => 1, 'atualizado_em' => '2026-12-24 10:00:00']);
        }
        $antes = $this->db->get('trifase_equipamento_modelos')->result_array();
        $r = $this->cat->auditar();
        $this->assertContains($a, $r['principal_diferente'], 'Principal (ABC-1) diferente do campo legado (ABC-2), comparado byte a byte.');
        $this->assertContains($a, $r['chave_divergente'], 'A chave gravada não é a que o código atual calcula (revisão R1).');
        $this->assertContains($a, $r['identidade_divergente']);
        $novas = array_values(array_map(fn ($m) => (int) $m['id'], array_filter($antes, static fn ($m) => $m['modelo'] === 'ABC 2' || $m['modelo'] === 'Antiga 1')));
        $this->assertEqualsCanonicalizing($novas, $r['sem_principal']);
        $this->assertEqualsCanonicalizing($novas, $r['identidade_ausente']);
        $this->assertCount(1, $r['equivalentes'], 'ABC-2 e ABC 2 (mesma revisão) são equivalentes por grafia.');
        $this->assertEqualsCanonicalizing([$a, (int) array_values(array_filter($antes, static fn ($m) => $m['modelo'] === 'ABC 2'))[0]['id']], $r['equivalentes'][0]);
        $this->assertSame($antes, $this->db->get('trifase_equipamento_modelos')->result_array(), 'A auditoria não altera nada.');
    }

    // ---- Refinamento: cadastro de equipamentos e placas ---------------------------------------------------

    /** Tipo + marca, sem código nenhum. */
    private function semCodigo(string $marca, string $tipoChave = 'placa_condensadora', array $extra = []): int
    {
        return $this->cat->criar(null, $marca, '', 7, ['tipo_id' => (string) $this->tipo($tipoChave), 'exigir_tipo' => true] + $extra)['id'];
    }

    public function testCadastroSoComTipoEMarcaSemNenhumCodigoEDoisSemCodigoNaoSaoDuplicados(): void
    {
        $a = $this->semCodigo('Samsung');
        $b = $this->semCodigo('Samsung');
        $this->assertNotSame($a, $b, 'Dois cadastros sem código nunca são considerados duplicados.');
        $linha = $this->db->where('id', $a)->get('trifase_equipamento_modelos')->row();
        $this->assertSame(['', 'placa', $this->tipo('placa_condensadora')], [$linha->modelo, $linha->tipo, (int) $linha->tipo_id], 'O item recebido vem do tipo escolhido.');
        $this->assertNull($linha->chave_identidade);
        $this->assertSame(0, $this->db->where('modelo_id', $a)->count_all_results('trifase_catalogo_codigos'), 'Nenhum código inventado.');
        $this->assertContains($a, $this->ids('Samsung'), 'Localizável pela marca.');
        $this->assertContains($b, $this->ids('Samsung'));
        $this->assertSame('Samsung · sem código · #' . $a, trifaseCatalogoRotulo($linha));
        $this->assertSame([], $this->cat->auditar()['sem_principal'], 'Cadastro sem código não é divergência.');
    }

    public function testMarcaETipoSaoOsUnicosObrigatorios(): void
    {
        foreach ([['marca' => '', 'tipo' => true], ['marca' => 'LG', 'tipo' => false]] as $caso) {
            try {
                $this->cat->criar(null, $caso['marca'], '', 7, ['tipo_id' => $caso['tipo'] ? (string) $this->tipo('notebook') : '', 'exigir_tipo' => true]);
                $this->fail('Aceitou cadastro sem ' . ($caso['tipo'] ? 'marca' : 'tipo'));
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $this->assertSame(2, $this->db->count_all('trifase_equipamento_modelos'), 'Nada foi gravado pelas recusas.');
    }

    public function testComplementarCodigoDepoisTornaOPrimeiroOPrincipalSincronizaOLegadoENaoFunde(): void
    {
        $id = $this->semCodigo('LG');
        $outro = $this->semCodigo('LG');
        $v = $this->cat->versao($id);
        $v = $this->cat->alterarCodigo($id, 'adicionar', ['tipo' => 'pn', 'valor' => 'EBR 7777-01', 'estado' => '', 'fonte' => ''], $v, 'Etiqueta lida', 7, $this->chave());
        $linha = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        $this->assertSame('EBR 7777-01', $linha->modelo, 'O primeiro código passa a ser o principal (campo legado).');
        $this->assertNotNull($linha->chave_identidade);
        $this->assertSame('EBR 7777-01', $this->db->where(['modelo_id' => $id, 'tipo' => 'principal'])->get('trifase_catalogo_codigos')->row()->valor);
        $this->assertSame([$id], $this->ids('ebr7777'), 'Pesquisável sem hífen nem espaço.');
        $this->assertSame([], $this->cat->auditar()['principal_diferente']);
        // O segundo cadastro sem código recebe o mesmo código com outra grafia: recusa, sem fundir.
        try {
            $this->cat->alterarCodigo($outro, 'adicionar', ['tipo' => 'pn', 'valor' => 'ebr-7777-01', 'estado' => '', 'fonte' => ''], $this->cat->versao($outro), 'Mesma etiqueta', 7, $this->chave());
            $this->fail('Aceitou código que cria equivalente.');
        } catch (Trifase_catalogo_duplicidade $e) {
            $this->assertSame([$id], array_map(static fn ($m) => (int) $m->id, $e->parecidos));
        }
        $this->assertSame('', $this->db->where('id', $outro)->get('trifase_equipamento_modelos')->row()->modelo, 'O segundo continua sem código.');
        $this->assertSame(0, $this->db->where('modelo_id', $outro)->count_all_results('trifase_catalogo_codigos'));
    }

    public function testTresCodigosFixosMaisAdicionaisTodosPesquisaveisEMultiplosDoMesmoTipo(): void
    {
        $id = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => (string) $this->tipo('placa_condensadora'), 'exigir_tipo' => true, 'codigos' => [
            ['tipo' => 'pn', 'valor' => 'DB92-05593L'], ['tipo' => 'pcb', 'valor' => ''], ['tipo' => 'modelo_placa', 'valor' => 'AR09 Board 02'],
            ['tipo' => 'pn', 'valor' => 'DB92-05593M'], ['tipo' => 'oem', 'valor' => '000123-AB'], ['tipo' => 'outro', 'valor' => 'ABC-0042'], ['tipo' => 'pn', 'valor' => 'db92 05593l'],
        ]])['id'];
        $tipos = array_count_values(array_map(static fn ($c) => $c->tipo, $this->cat->codigos($id)));
        $this->assertEquals(['principal' => 1, 'pn' => 2, 'modelo_placa' => 1, 'oem' => 1, 'outro' => 1], $tipos, 'Dois P/N; o repetido com outra grafia é ignorado; vazio não grava.');
        $this->assertSame('DB92-05593L', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->modelo, 'Principal: o primeiro entre P/N, PCB e modelo da placa.');
        foreach (['DB92-05593L', 'db9205593m', 'ar09board02', '000123ab', 'ABC0042'] as $termo) {
            $this->assertSame([$id], array_values(array_intersect($this->ids($termo), [$id])), "Pesquisa por $termo.");
        }
        $this->assertNotContains($id, $this->ids('XYZ999'));
        $this->assertSame('ABC-0042', $this->db->where(['modelo_id' => $id, 'tipo' => 'outro'])->get('trifase_catalogo_codigos')->row()->valor, 'Texto original preservado.');
    }

    public function testCodigoPrincipalSemPnUsaOPrimeiroDosFixosNaOrdemPnPcbModeloPlaca(): void
    {
        $id = $this->cat->criar(null, 'Daikin', '', 7, ['tipo_id' => (string) $this->tipo('placa_evaporadora'), 'exigir_tipo' => true, 'codigos' => [['tipo' => 'modelo_placa', 'valor' => 'MP-1'], ['tipo' => 'pcb', 'valor' => 'PCB-9']]])['id'];
        $this->assertSame('PCB-9', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->modelo);
    }

    public function testVarianteSoEExigidaQuandoHaDiferencaEOMotivoFicaSendoAJustificativa(): void
    {
        $a = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => (string) $this->tipo('placa_evaporadora'), 'revisao' => 'R1', 'codigos' => [['tipo' => 'pn', 'valor' => 'EBR 100']]])['id'];
        try {
            $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => (string) $this->tipo('placa_evaporadora'), 'revisao' => 'R1', 'codigos' => [['tipo' => 'pn', 'valor' => 'EBR-100']]]);
            $this->fail('Equivalente aceito.');
        } catch (Trifase_catalogo_duplicidade $e) {
            $this->assertSame([$a], array_map(static fn ($m) => (int) $m->id, $e->parecidos));
        }
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('justificativa');
        $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => (string) $this->tipo('placa_evaporadora'), 'revisao' => 'R1', 'variante' => 'Firmware 2.0', 'codigos' => [['tipo' => 'pn', 'valor' => 'EBR-100']]]);
    }

    public function testVarianteJustificadaCriaOutroCadastroSemFundir(): void
    {
        $a = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => (string) $this->tipo('placa_evaporadora'), 'codigos' => [['tipo' => 'pn', 'valor' => 'EBR 100']]])['id'];
        $b = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => (string) $this->tipo('placa_evaporadora'), 'variante' => 'Firmware 2.0', 'motivo' => 'Mesma placa com firmware diferente',
            'codigos' => [['tipo' => 'pn', 'valor' => 'EBR-100']]])['id'];
        $this->assertNotSame($a, $b);
        $this->assertSame(1, $this->db->where(['tipo' => 'modelo', 'recurso_id' => $b])->count_all_results('trifase_cadastros_eventos'), 'A justificativa fica no histórico.');
    }

    /** @return array{0: int, 1: int} tipo e atributo de capacidades (valores múltiplos) */
    private function capacidades(): array
    {
        $tipo = $this->tipo('placa_condensadora');

        return [$tipo, $this->atr('placa_condensadora', 'capacidades')];
    }

    public function testMultiplasCapacidadesSaoLinhasPorOpcaoComUnicidadeEOrdemEstavel(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $o = fn (string $k) => (string) $this->opc($cap, $k);
        $id = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [$o('36000'), $o('9000'), '', $o('18000'), $o('9000')]]])['id'];
        $linhas = $this->db->where(['modelo_id' => $id, 'atributo_id' => $cap])->get('trifase_catalogo_valores')->result();
        $this->assertCount(3, $linhas, 'Uma linha por capacidade; repetida na entrada não duplica.');
        $valor = $this->valor($id, $cap);
        $this->assertSame('9.000, 18.000, 36.000', $this->ar()->formatar($valor), 'Mostra na ordem das opções, não na ordem de digitação.');
        $this->assertEqualsCanonicalizing([$o('9000'), $o('18000'), $o('36000')], $this->ar()->valoresParaFormulario($id, $tipo)[$cap]);
        // O banco impede a mesma capacidade duas vezes no mesmo cadastro.
        $this->db->db_debug = false;
        $this->assertFalse(@$this->db->insert('trifase_catalogo_valores', ['modelo_id' => $id, 'atributo_id' => $cap, 'opcao_id' => $this->opc($cap, '9000'), 'chave_valor' => (string) $this->opc($cap, '9000'), 'usuario_id' => 1, 'atualizado_em' => '2026-12-01 00:00:00']));
    }

    public function testAlterarConjuntoDeCapacidadesAcrescentaRetiraEPreservaOutrosValoresEHistorico(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $o = fn (string $k) => (string) $this->opc($cap, $k);
        $aplicacao = $this->atr('placa_condensadora', 'aplicacao');
        $id = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [$o('9000'), $o('12000')], (string) $aplicacao => (string) $this->opc($aplicacao, 'split_hi_wall')]])['id'];
        $v = $this->cat->versao($id);
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [$o('12000'), $o('24000')]]], $v, 'Conferido na bancada', 7, $this->chave());
        $this->assertSame('12.000, 24.000', $this->ar()->formatar($this->valor($id, $cap)));
        $this->assertSame('Split Hi-Wall', $this->ar()->formatar($this->valor($id, $aplicacao)), 'Atributo não enviado permanece.');
        $h = $this->db->where(['tipo' => 'modelo', 'recurso_id' => $id])->order_by('id', 'desc')->get('trifase_cadastros_eventos', 1)->row();
        $this->assertSame('9.000, 12.000', json_decode($h->antes, true)['atributos']['Placa eletrônica — Condensadora / Capacidades (BTU/h)']);
        $this->assertSame('12.000, 24.000', json_decode($h->depois, true)['atributos']['Placa eletrônica — Condensadora / Capacidades (BTU/h)']);
        // Enviar o campo vazio limpa o conjunto; omitir o campo não mexe.
        $v = $this->cat->versao($id);
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => ['']]], $v, 'Limpeza', 7, $this->chave());
        $this->assertNull($this->valor($id, $cap));
        $this->assertNotNull($this->valor($id, $aplicacao));
    }

    public function testCapacidadesInvalidasDesativadasOuDeOutroAtributoSaoRecusadas(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $outra = $this->opc($this->atr('placa_condensadora', 'tecnologia'), 'inverter');
        foreach ([['999999'], [(string) $outra], ['abc'], ['1.5']] as $entrada) {
            try {
                $this->ar()->planejar($tipo, [(string) $cap => $entrada], false);
                $this->fail('Aceitou ' . json_encode($entrada));
            } catch (DomainException $e) {
                $this->assertStringContainsString('Capacidades', $e->getMessage());
            }
        }
        $nova = $this->ar()->criarOpcao($cap, '72.000', 1);
        $id = $this->cat->criar(null, 'Midea', '', 7, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [(string) $nova]]])['id'];
        $this->ar()->editarOpcao($nova, ['ativo' => '0'], 1);
        $this->assertSame('72.000', $this->ar()->formatar($this->valor($id, $cap)), 'Opção desativada continua nos cadastros que já a usam.');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('desativada');
        $this->ar()->planejar($tipo, [(string) $cap => [(string) $nova]], false);
    }

    public function testListaDeCapacidadesEExtensivelEFiltroEncontraQualquerCapacidadeDoConjunto(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $nova = $this->ar()->criarOpcao($cap, '72.000', 1);
        $a = $this->cat->criar(null, 'A', '', 7, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [(string) $this->opc($cap, '9000'), (string) $this->opc($cap, '12000')]]])['id'];
        $b = $this->cat->criar(null, 'B', '', 7, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [(string) $nova]]])['id'];
        $this->assertSame([$a], $this->ids('', ['tipo' => (string) $tipo, 'attr' => [$cap => (string) $this->opc($cap, '12000')]]), 'Filtra por qualquer capacidade do conjunto.');
        $this->assertSame([$b], $this->ids('', ['tipo' => (string) $tipo, 'attr' => [$cap => (string) $nova]]), 'Opção criada depois já filtra.');
    }

    public function testValorUnicoNaoPodeVirarMultiploComValoresNemMultiploEmNaoLista(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $this->cat->criar(null, 'A', '', 7, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [(string) $this->opc($cap, '9000')]]]);
        try {
            $this->ar()->editarAtributo($cap, ['multiplo' => '0'], 1);
            $this->fail('Alternou o modo com valores gravados.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('valores gravados', $e->getMessage());
        }
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('lista');
        $this->ar()->criarAtributo($tipo, ['rotulo' => 'Peso', 'tipo_dado' => 'numero', 'multiplo' => '1'], 1);
    }

    public function testRetratoDaOsPreservaAsCapacidadesDaEpocaEMudancasPosterioresNaoAlteramAOs(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $o = fn (string $k) => (string) $this->opc($cap, $k);
        $id = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [$o('9000'), $o('12000')]], 'codigos' => [['tipo' => 'pn', 'valor' => 'RET-1']]])['id'];
        $retrato = $this->cat->retrato($id);
        $this->assertSame('9.000, 12.000', array_column($retrato['atributos'], 'valor', 'chave')['capacidades']);
        $v = $this->cat->versao($id);
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $cap => [$o('60000')]]], $v, 'Correção', 7, $this->chave());
        $this->assertSame('60.000', array_column($this->cat->retrato($id)['atributos'], 'valor', 'chave')['capacidades']);
        $this->assertSame('9.000, 12.000', array_column($retrato['atributos'], 'valor', 'chave')['capacidades'], 'O retrato já tirado não muda.');
    }

    public function testObservacoesSaoOpcionaisGravadasNoCadastroEFicamNoHistorico(): void
    {
        $id = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => (string) $this->tipo('notebook'), 'observacoes' => '  Dobradiça trincada  ', 'exigir_tipo' => true])['id'];
        $this->assertSame('Dobradiça trincada', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->observacoes);
        $v = $this->cat->versao($id);
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $this->tipo('notebook'), 'atributos' => [], 'observacoes' => 'Bateria inchada'], $v, 'Nova observação', 7, $this->chave());
        $h = $this->db->where(['tipo' => 'modelo', 'recurso_id' => $id])->order_by('id', 'desc')->get('trifase_cadastros_eventos', 1)->row();
        $this->assertSame(['Dobradiça trincada', 'Bateria inchada'], [json_decode($h->antes, true)['observacoes'], json_decode($h->depois, true)['observacoes']]);
        $v = $this->cat->versao($id);
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $this->tipo('notebook'), 'atributos' => []], $v, 'Sem tocar nas observações', 7, $this->chave());
        $this->assertSame('Bateria inchada', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->observacoes, 'Observações ausentes do envio não são apagadas.');
    }

    public function testEquipamentosDeOutrasCategoriasSoTemSeusAtributosENadaDeClimatizacao(): void
    {
        foreach (['notebook' => ['plataforma'], 'fonte_atx' => ['potencia_nominal', 'padrao'], 'inversor_solar' => ['potencia_nominal', 'mppt', 'tensao_saida', 'tensao_entrada_min', 'tensao_entrada_max'], 'inversor_frequencia' => ['potencia_nominal', 'corrente_nominal', 'fases', 'tensao_entrada_min', 'tensao_entrada_max'], 'placa_mae' => ['socket', 'chipset']] as $tipo => $esperados) {
            $chaves = array_map(static fn ($d) => $d->chave, $this->ar()->definicoes($this->tipo($tipo)));
            $this->assertEqualsCanonicalizing($esperados, $chaves, $tipo);
            $this->assertSame([], array_intersect($chaves, ['capacidades', 'ciclo', 'aplicacao', 'funcao_placa']), "$tipo não tem campos de climatização.");
        }
        $clima = array_map(static fn ($d) => [$d->chave, $d->grupo], $this->ar()->definicoes($this->tipo('placa_evaporadora')));
        $this->assertContains(['eeprom', 'complementar'], $clima);
        $this->assertContains(['firmware', 'complementar'], $clima);
        $this->assertContains(['capacidades', 'tecnica'], $clima);
    }

    public function testTipoSemCodigoAlteradoNaFichaNaoRecriaChaveEPermiteCompletarOCodigoPeloCadastro(): void
    {
        $id = $this->semCodigo('Elgin');
        $v = $this->cad->atual('modelo', $id)['versao'];
        $this->cad->alterar('modelo', $id, ['tipo' => '', 'marca' => 'Elgin Brasil', 'modelo' => '', 'revisao' => '', 'variante' => '', 'linha' => 'Eco'], $v, 'Marca completa', 7, $this->chave());
        $linha = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        $this->assertSame(['Elgin Brasil', 'Eco', 'placa', ''], [$linha->marca, $linha->linha, $linha->tipo, $linha->modelo], 'O item recebido não é perdido ao salvar a ficha.');
        $this->assertNull($linha->chave_identidade);
        $v = $this->cad->atual('modelo', $id)['versao'];
        $this->cad->alterar('modelo', $id, ['tipo' => '', 'marca' => 'Elgin Brasil', 'modelo' => 'ARC 14', 'revisao' => '', 'variante' => '', 'linha' => 'Eco'], $v, 'Código lido', 7, $this->chave());
        $this->assertSame('ARC 14', $this->db->where(['modelo_id' => $id, 'tipo' => 'principal'])->get('trifase_catalogo_codigos')->row()->valor);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('principal');
        $v = $this->cad->atual('modelo', $id)['versao'];
        $this->cad->alterar('modelo', $id, ['tipo' => '', 'marca' => 'Elgin Brasil', 'modelo' => '', 'revisao' => '', 'variante' => '', 'linha' => 'Eco'], $v, 'Apagando', 7, $this->chave());
    }

    public function testRotuloDoTipoNaoTemPrefixoDeCategoriaSalvoQuandoDoisTiposTemOMesmoNome(): void
    {
        $tipos = trifaseCatalogoTipos($this->db);
        $this->assertSame('Placa eletrônica — Condensadora', $tipos[$this->tipo('placa_condensadora')]);
        $this->assertSame('Fonte ATX', $tipos[$this->tipo('fonte_atx')]);
        $this->ar()->renomearVocabulo($this->tipo('inversor_solar'), 'Fonte ATX', 1);  // o administrador pode renomear para um nome já usado em outra categoria
        $rotulos = array_values(trifaseCatalogoTipos($this->db));
        $this->assertCount(2, array_filter($rotulos, static fn ($r) => str_starts_with($r, 'Fonte ATX (')));
        $this->assertContains('Fonte ATX (Informática)', $rotulos);
        $this->assertNotContains('Fonte ATX', $rotulos);
    }

    public function testRepetirAMigrationNaoInventaIdentidadeParaCadastroSemCodigoEAAuditoriaDetectaSeInventar(): void
    {
        $id = $this->semCodigo('Repete');
        $this->migrarCatalogoTecnico();  // segunda execução da migration com um cadastro sem código já existente
        $this->assertNull($this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->chave_identidade);
        $this->assertSame([], $this->cat->auditar()['identidade_divergente']);
        $this->db->where('id', $id)->update('trifase_equipamento_modelos', ['chave_identidade' => 'x']);
        $this->assertContains($id, $this->cat->auditar()['identidade_divergente'], 'Identidade em cadastro sem código é divergência.');
    }

    public function testTrocarOTipoAtualizaOItemLegadoEAsChavesEUmCadastroNovoIgualEReconhecidoComoOMesmo(): void
    {
        $note = (string) $this->tipo('notebook');
        $cond = (string) $this->tipo('placa_condensadora');
        $id = $this->cat->criar(null, 'Acme', '', 7, ['tipo_id' => $note, 'codigos' => [['tipo' => 'pn', 'valor' => 'PX-90']]])['id'];
        $this->assertSame('outro', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->tipo);
        $antes = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        $this->cat->alterarTecnico($id, ['tipo_id' => $cond, 'atributos' => [], 'confirmar_troca' => '1'], $this->cat->versao($id), 'Era placa condensadora', 7, $this->chave());
        $depois = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        $this->assertSame(['placa', (int) $cond], [$depois->tipo, (int) $depois->tipo_id], 'O item legado acompanha o tipo escolhido.');
        $this->assertNotSame($antes->chave, $depois->chave);
        $this->assertNotSame($antes->chave_identidade, $depois->chave_identidade);
        $this->assertSame([], $this->cat->auditar()['chave_divergente'] + $this->cat->auditar()['identidade_divergente'], 'As chaves gravadas são as que o código atual calcula.');
        $igual = $this->cat->criar(null, 'Acme', '', 7, ['tipo_id' => $cond, 'codigos' => [['tipo' => 'pn', 'valor' => 'PX-90']]]);
        $this->assertSame([$id, false], [$igual['id'], $igual['novo']], 'Cadastro novo de mesma marca, código e tipo é o mesmo cadastro, não um segundo.');
    }

    public function testTrocarOTipoQueCriariaEquivalenteERecusadoSemMudarNada(): void
    {
        $cond = (string) $this->tipo('placa_condensadora');
        $existente = $this->cat->criar(null, 'Acme', '', 7, ['tipo_id' => $cond, 'codigos' => [['tipo' => 'pn', 'valor' => 'PX-91']]])['id'];
        $outro = $this->cat->criar(null, 'Acme', '', 7, ['tipo_id' => (string) $this->tipo('notebook'), 'codigos' => [['tipo' => 'pn', 'valor' => 'PX-91']]])['id'];
        $this->assertNotSame($existente, $outro);
        $antes = $this->db->where('id', $outro)->get('trifase_equipamento_modelos')->row();
        try {
            $this->cat->alterarTecnico($outro, ['tipo_id' => $cond, 'atributos' => [], 'confirmar_troca' => '1'], $this->cat->versao($outro), 'Tentativa', 7, $this->chave());
            $this->fail('Aceitou tipo que cria equivalente.');
        } catch (Trifase_catalogo_duplicidade $e) {
            $this->assertSame([$existente], array_map(static fn ($m) => (int) $m->id, $e->parecidos));
        }
        $this->assertEquals($antes, $this->db->where('id', $outro)->get('trifase_equipamento_modelos')->row(), 'Nada foi alterado pela recusa.');
    }

    public function testClassificarUmModeloAntigoSemTipoAtualizaOItemLegadoSemTocarNasOsAntigas(): void
    {
        $legado = (int) $this->db->where('marca', 'Samsung')->get('trifase_equipamento_modelos')->row()->id;  // modelo anterior ao catálogo, tipo legado 'placa'
        $os = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row();
        $this->cat->alterarTecnico($legado, ['tipo_id' => (string) $this->tipo('notebook'), 'atributos' => []], $this->cat->versao($legado), 'Classificação manual', 7, $this->chave());
        $this->assertSame('outro', $this->db->where('id', $legado)->get('trifase_equipamento_modelos')->row()->tipo);
        $this->assertEquals($os, $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row(), 'A identificação gravada na OS não muda.');
        $this->assertSame([], $this->cat->auditar()['chave_divergente']);
    }

    public function testGravacaoPlanejadaAntesERecusadaSeADefinicaoMudouDepois(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $id = $this->semCodigo('Plano');
        $plano = $this->ar()->planejar($tipo, [(string) $cap => [(string) $this->opc($cap, '9000'), (string) $this->opc($cap, '12000')]], false);
        $livre = $this->ar()->criarAtributo($tipo, ['rotulo' => 'Outro conjunto', 'tipo_dado' => 'lista', 'multiplo' => '1'], 1);
        $op = $this->ar()->criarOpcao($livre, 'X', 1);
        $planoLivre = $this->ar()->planejar($tipo, [(string) $livre => [(string) $op]], false);
        $this->ar()->editarAtributo($livre, ['multiplo' => '0'], 1);  // sem valores ainda: a troca é permitida
        try {
            $this->ar()->aplicar($id, $planoLivre, 7);
            $this->fail('Gravou um conjunto em atributo que virou valor único.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('mudou enquanto', $e->getMessage());
        }
        $this->assertNull($this->valor($id, $livre), 'Nada foi gravado.');
        $this->ar()->aplicar($id, $plano, 7);  // atributo não alterado continua gravável
        $this->assertSame('9.000, 12.000', $this->ar()->formatar($this->valor($id, $cap)));
        $this->ar()->alternarAtributo($cap, false, 1);
        $this->expectException(DomainException::class);
        $this->ar()->aplicar($id, $this->ar()->planejar($tipo, [(string) $cap => [(string) $this->opc($cap, '18000')]], false), 7);
    }

    public function testMudarSoOsRotulosDoAtributoNaoInvalidaUmaGravacaoPlanejada(): void
    {
        $fonte = $this->tipo('fonte_atx');
        $novo = $this->ar()->criarAtributo($fonte, ['rotulo' => 'Tensão máxima', 'tipo_dado' => 'numero', 'unidade' => 'W'], 1);
        $id = $this->semCodigo('Rotulo', 'fonte_atx');
        $plano = $this->ar()->planejar($fonte, [(string) $novo => '15'], false);
        $this->ar()->editarAtributo($novo, ['rotulo' => 'Tensão máxima de saída', 'ordem' => '3'], 1);
        $this->ar()->aplicar($id, $plano, 7);
        $this->assertSame('15 W', $this->ar()->formatar($this->valor($id, $novo)));
    }

    public function testGravacaoPlanejadaRecusaUnidadeTrocadaEmAtributoAindaSemValores(): void
    {
        $fonte = $this->tipo('fonte_atx');
        $novo = $this->ar()->criarAtributo($fonte, ['rotulo' => 'Corrente máxima', 'tipo_dado' => 'numero', 'unidade' => 'A'], 1);
        $id = $this->semCodigo('Unidade3', 'fonte_atx');
        $plano = $this->ar()->planejar($fonte, [(string) $novo => '15'], false);
        $this->ar()->editarAtributo($novo, ['unidade' => 'mA'], 1);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('mudou enquanto');
        $this->ar()->aplicar($id, $plano, 7);
    }

    public function testGravacaoPlanejadaRecusaOpcaoNovaDesativadaMasMantemADesativadaJaUsada(): void
    {
        [$tipo, $cap] = $this->capacidades();
        $id = $this->semCodigo('Opcoes');
        $velha = $this->opc($cap, '9000');
        $this->ar()->aplicar($id, $this->ar()->planejar($tipo, [(string) $cap => [(string) $velha]], false), 7);
        $nova = $this->opc($cap, '12000');
        $plano = $this->ar()->planejar($tipo, [(string) $cap => [(string) $velha, (string) $nova]], false, $this->ar()->valoresDoModelo($id));
        $this->ar()->editarOpcao($velha, ['ativo' => '0'], 1);          // a já usada pode ser desativada: continua no cadastro
        $this->ar()->editarOpcao($nova, ['rotulo' => '12.000 BTU/h'], 1);  // mudar só o rótulo não bloqueia
        $this->ar()->aplicar($id, $plano, 7);
        $this->assertCount(2, $this->valor($id, $cap)->itens);
        $outra = $this->opc($cap, '18000');
        $plano = $this->ar()->planejar($tipo, [(string) $cap => [(string) $velha, (string) $nova, (string) $outra]], false, $this->ar()->valoresDoModelo($id));
        $this->ar()->editarOpcao($outra, ['ativo' => '0'], 1);  // a NOVA é desativada depois do plano
        try {
            $this->ar()->aplicar($id, $plano, 7);
            $this->fail('Incluiu opção que foi desativada.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('desativada enquanto', $e->getMessage());
        }
        $this->assertCount(2, $this->valor($id, $cap)->itens, 'Nada mudou.');
    }

    public function testGravacaoPlanejadaParaLimparRecusaSeOAtributoFoiDesativadoMasLimpaQuandoAtivoEOpcional(): void
    {
        $fonte = $this->tipo('fonte_atx');
        $pot = $this->atr('fonte_atx', 'potencia_nominal');
        $id = $this->semCodigo('Desativa', 'fonte_atx');
        $this->ar()->aplicar($id, $this->ar()->planejar($fonte, [(string) $pot => '650'], false), 7);
        $plano = $this->ar()->planejar($fonte, [(string) $pot => ''], false, $this->ar()->valoresDoModelo($id));
        $this->ar()->alternarAtributo($pot, false, 1);
        try {
            $this->ar()->aplicar($id, $plano, 7);
            $this->fail('Apagou o valor de um atributo desativado.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('mudou enquanto', $e->getMessage());
        }
        $this->assertSame('650 W', $this->ar()->formatar($this->valor($id, $pot)), 'O valor de atributo desativado é preservado.');
        $this->ar()->alternarAtributo($pot, true, 1);
        $this->ar()->aplicar($id, $this->ar()->planejar($fonte, [(string) $pot => ''], false, $this->ar()->valoresDoModelo($id)), 7);
        $this->assertNull($this->valor($id, $pot), 'Controle: ativo e opcional, a limpeza normal funciona.');
    }

    public function testGravacaoPlanejadaParaLimparRecusaSeOAtributoPassouAObrigatorio(): void
    {
        $fonte = $this->tipo('fonte_atx');
        $pot = $this->atr('fonte_atx', 'potencia_nominal');
        $id = $this->semCodigo('Obrig', 'fonte_atx');
        $this->ar()->aplicar($id, $this->ar()->planejar($fonte, [(string) $pot => '650'], false), 7);
        $plano = $this->ar()->planejar($fonte, [(string) $pot => ''], false, $this->ar()->valoresDoModelo($id));   // limpar o valor (opcional neste momento)
        $this->ar()->editarAtributo($pot, ['obrigatorio' => '1'], 1);
        try {
            $this->ar()->aplicar($id, $plano, 7);
            $this->fail('Apagou o valor de um atributo que virou obrigatório.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('mudou enquanto', $e->getMessage());
        }
        $this->assertSame('650 W', $this->ar()->formatar($this->valor($id, $pot)), 'O valor gravado permanece.');
    }

    public function testEditarOutrosCamposDoAtributoNaoAlteraOModoDeValoresMultiplos(): void
    {
        [, $cap] = $this->capacidades();
        $this->cat->criar(null, 'Em uso', '', 7, ['tipo_id' => (string) $this->tipo('placa_condensadora'), 'atributos' => [(string) $cap => [(string) $this->opc($cap, '9000')]]]);
        $this->ar()->editarAtributo($cap, ['rotulo' => 'Capacidades de operação', 'ordem' => '5', 'grupo' => 'tecnica'], 1);  // campo multiplo ausente: não muda
        $this->assertSame(1, (int) $this->db->where('id', $cap)->get('trifase_catalogo_atributos')->row()->multiplo);
    }

    public function testCadastroDiretoExigeEscolhaExplicitaQuandoJaExisteEUmaVarianteDeclaradaCriaOutro(): void
    {
        $tipo = (string) $this->tipo('placa_evaporadora');
        $a = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => $tipo, 'codigos' => [['tipo' => 'pn', 'valor' => 'P-101']]])['id'];
        $this->assertSame($a, $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => $tipo, 'codigos' => [['tipo' => 'pn', 'valor' => 'P-101']]])['id'], 'Fluxos da OS continuam reaproveitando a mesma referência.');
        try {
            $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => $tipo, 'reaproveitar' => false, 'codigos' => [['tipo' => 'pn', 'valor' => 'P-101']]]);
            $this->fail('Cadastro direto reaproveitou em silêncio.');
        } catch (Trifase_catalogo_duplicidade $e) {
            $this->assertSame([$a], array_map(static fn ($m) => (int) $m->id, $e->parecidos));
        }
        $b = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => $tipo, 'reaproveitar' => false, 'variante' => 'Firmware B', 'motivo' => 'Mesmo P/N com firmware diferente', 'codigos' => [['tipo' => 'pn', 'valor' => 'P-101']]])['id'];
        $this->assertNotSame($a, $b, 'A variante declarada com a mesma grafia cria outro cadastro, sem fundir.');
    }

    public function testBuscaPorNumeroDoCadastroEPorHashEncontraCadastroSemCodigo(): void
    {
        $id = $this->semCodigo('SoMarca');
        $this->assertSame([$id], $this->ids('#' . $id), 'Número exato do cadastro.');
        $this->assertSame([$id], $this->ids('# ' . $id));
        $this->assertContains($id, $this->ids((string) $id), 'Número puro também acha o cadastro.');
        $outro = $this->cat->criar(null, 'Numerica', '', 7, ['tipo_id' => (string) $this->tipo('notebook'), 'codigos' => [['tipo' => 'pn', 'valor' => 'AB' . $id . 'ZZ']]])['id'];
        $this->assertContains($outro, $this->ids((string) $id), 'Código que contém o número continua sendo achado pela busca comum.');
        $this->assertSame([], $this->ids('#' . ($id + 9999)), 'Número inexistente não devolve nada.');
        $this->assertNotContains($outro, $this->ids('#' . $id), '"#" é só o número exato, sem misturar com códigos.');
    }

    public function testVincularComCadastroSemCodigoEscolhidoMasMarcaOuRevisaoEditadasCriaOutroCadastro(): void
    {
        $a = $this->semCodigo('Marca A');
        foreach ([['marca' => 'Marca B', 'revisao' => '', 'esperado' => 'Marca B'], ['marca' => 'Marca A', 'revisao' => 'V2', 'esperado' => 'Marca A']] as $i => $caso) {
            $this->eq->vincular($i + 1, $this->dados(['marca' => $caso['marca'], 'modelo' => '', 'modelo_id' => (string) $a, 'revisao' => $caso['revisao'], 'selo' => 'S-SEM-' . $i]), 7, $this->chave());
            $unidade = $this->eq->unidade((int) $this->eq->porOs($i + 1)->equipamento_id);
            $this->assertSame($caso['esperado'], $unidade->marca);
            $this->assertNotSame($a, (int) $unidade->modelo_id, 'O cadastro escolhido não foi reaproveitado nem reescrito: ' . json_encode($caso));
        }
        $original = $this->db->where('id', $a)->get('trifase_equipamento_modelos')->row();
        $this->assertSame(['Marca A', ''], [$original->marca, (string) $original->revisao], 'O cadastro original permaneceu como estava.');
    }

    public function testVincularComCadastroSemCodigoEscolhidoSemEditarReaproveitaOMesmoCadastro(): void
    {
        $a = $this->semCodigo('Marca A');
        $this->eq->vincular(1, $this->dados(['marca' => 'Marca A', 'modelo' => '', 'modelo_id' => (string) $a, 'tipo' => 'placa', 'selo' => 'S-SEM-2']), 7, $this->chave());
        $this->assertSame($a, (int) $this->eq->unidade((int) $this->eq->porOs(1)->equipamento_id)->modelo_id);
    }

    // ---- Refinamento da abertura da OS: categoria, tipo, referência existente, informações técnicas e edição ----------------------

    private function categoriaId(string $chave): int
    {
        return (int) $this->db->where(['grupo' => 'categoria', 'chave' => $chave])->get('trifase_catalogo_vocabulario')->row()->id;
    }

    public function testCategoriasETiposDaBuscaIgnoramAcentoCaixaEHifenEFiltramPelaCategoria(): void
    {
        $categorias = array_map(static fn ($c) => $c->rotulo, $this->ar()->categoriasParaBusca(''));
        $this->assertContains('Climatização (ar-condicionado)', $categorias);
        $this->assertSame(['Climatização (ar-condicionado)'], array_map(static fn ($c) => $c->rotulo, $this->ar()->categoriasParaBusca('climatizacao')));
        $clima = $this->categoriaId('climatizacao');
        $tipos = array_map(static fn ($t) => $t->rotulo, $this->ar()->tiposParaBusca($clima, ''));
        $this->assertSame(['Ar-condicionado completo', 'Placa eletrônica — Condensadora', 'Placa eletrônica — Evaporadora', 'Placa eletrônica — Outros'], $tipos, 'Só os tipos da categoria escolhida.');
        $this->assertSame(['Placa eletrônica — Evaporadora'], array_map(static fn ($t) => $t->rotulo, $this->ar()->tiposParaBusca($clima, 'evaporadora')));
        $this->assertSame([], $this->ar()->tiposParaBusca(999999, ''), 'Categoria inexistente não devolve tipos.');
        $this->ar()->alternarVocabulo($this->tipo('placa_ar_outros'), false, 1);
        $this->assertCount(3, $this->ar()->tiposParaBusca($clima, ''), 'Tipo desativado sai das novas escolhas.');
    }

    public function testBuscaFiltradaPorCategoriaOuTipoPesquisaTodosOsCodigosEIncluiCadastroAntigoSemTipo(): void
    {
        $cond = (string) $this->tipo('placa_condensadora');
        $a = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => $cond, 'linha' => 'WindFree', 'codigos' => [['tipo' => 'pn', 'valor' => 'DB92-05593L'], ['tipo' => 'pcb', 'valor' => 'EBR80236601'], ['tipo' => 'modelo_placa', 'valor' => 'AR09B'], ['tipo' => 'oem', 'valor' => 'OEM-777']]])['id'];
        $b = $this->cat->criar(null, 'Corsair', '', 7, ['tipo_id' => (string) $this->tipo('fonte_atx'), 'codigos' => [['tipo' => 'pn', 'valor' => 'CP-9020']]])['id'];
        $clima = ['categoria' => 'climatizacao', 'incluir_sem_tipo' => true];
        foreach (['samsung', 'windfree', 'db9205593l', 'ebr80236601', 'ar09b', 'oem777', '#' . $a] as $termo) {
            $this->assertContains($a, $this->ids($termo, $clima), "Acha o cadastro por $termo.");
        }
        $this->assertNotContains($b, $this->ids('', $clima), 'A fonte ATX não pertence à categoria Climatização.');
        $this->assertNotContains($b, $this->ids('', ['tipo' => $cond, 'incluir_sem_tipo' => true]));
        $this->assertContains($b, $this->ids('', ['tipo' => (string) $this->tipo('fonte_atx')]));
        $legado = (int) $this->db->where('marca', 'Samsung')->where('tipo_id IS NULL', null, false)->get('trifase_equipamento_modelos')->row()->id;
        $this->assertContains($legado, $this->ids('', $clima), 'Cadastro antigo sem tipo continua alcançável na busca filtrada da OS.');
        $this->assertNotContains($legado, $this->ids('', ['categoria' => 'climatizacao']), 'Na lista do cadastro geral o filtro continua estrito.');
    }

    public function testCategoriaETipoPrecisamSerCoerentes(): void
    {
        $this->eq->conferirCategoriaDoTipo((string) $this->categoriaId('climatizacao'), (string) $this->tipo('placa_condensadora'));
        $this->eq->conferirCategoriaDoTipo('', (string) $this->tipo('placa_condensadora'));
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('não pertence à categoria');
        $this->eq->conferirCategoriaDoTipo((string) $this->categoriaId('informatica'), (string) $this->tipo('placa_condensadora'));
    }

    public function testCadastrosRapidosSaoSoONomeAutorizadosECriamSemDuplicar(): void
    {
        $id = $this->ar()->adicionarCategoria('Brinquedos eletrônicos', 7);
        $tipo = $this->ar()->adicionarTipo('Robô de brinquedo', $this->db->where('id', $id)->get('trifase_catalogo_vocabulario')->row()->chave, 7);
        $this->assertSame([$tipo], array_map(static fn ($t) => (int) $t->id, $this->ar()->tiposParaBusca($id, '')), 'O tipo novo já está ligado à categoria e disponível.');
        $this->assertSame([], $this->ar()->definicoes($tipo), 'Sem atributos: a configuração técnica fica para a tela administrativa.');
        foreach ([fn () => $this->ar()->adicionarCategoria('brinquedos ELETRÔNICOS', 7), fn () => $this->ar()->adicionarTipo('Robô de brinquedo', 'brinquedos_eletronicos', 7)] as $repetir) {
            try {
                $repetir();
                $this->fail('Aceitou duplicado.');
            } catch (DomainException $e) {
                $this->assertStringContainsString('já existe', $e->getMessage());
            }
        }
        $this->assertSame('celular', $this->db->where('id', $this->ar()->adicionarTipo('Telefone rural', 'brinquedos_eletronicos', 7, 'celular'))->get('trifase_catalogo_vocabulario')->row()->recebido);
        $this->expectException(DomainException::class);
        $this->ar()->adicionarTipo('Sem categoria', 'inexistente', 7);
    }

    public function testBlocoDaReferenciaTrazResumoComCategoriaTipoMarcaLinhaECodigos(): void
    {
        $id = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => (string) $this->tipo('placa_condensadora'), 'linha' => 'WindFree', 'revisao' => 'R2',
            'codigos' => [['tipo' => 'pn', 'valor' => 'DB92-05593L'], ['tipo' => 'pcb', 'valor' => 'EBR1']]])['id'];
        $bloco = trifaseCatalogoBlocoDaReferencia($this->db, $id);
        $this->assertSame('Climatização (ar-condicionado) · Placa eletrônica — Condensadora · Samsung · WindFree · P/N DB92-05593L · PCB/Chassi EBR1 · Rev. R2', $bloco['resumo']);
        $semCodigo = $this->semCodigo('Midea');
        $this->assertSame('Climatização (ar-condicionado) · Placa eletrônica — Condensadora · Midea', trifaseCatalogoBlocoDaReferencia($this->db, $semCodigo)['resumo']);
        $legado = (int) $this->db->where('marca', 'Samsung')->where('tipo_id IS NULL', null, false)->get('trifase_equipamento_modelos')->row()->id;
        $this->assertStringStartsWith('Sem classificação · Samsung · Código DB92-05043D', trifaseCatalogoBlocoDaReferencia($this->db, $legado)['resumo']);
        $this->assertNull(trifaseCatalogoBlocoDaReferencia($this->db, 999999));
    }

    private function renderizarView(string $view, array $dados): string
    {
        $ctx = new class($dados, $this->db) {
            public object $load;

            public function __construct(private array $dados, public object $db)
            {
                $this->load = $this;
            }

            public function view(string $nome, array $mais = [], bool $retornar = false)
            {
                $variaveis = array_merge($this->dados, $mais);
                $arquivo = APPPATH . 'views/' . $nome . '.php';
                $html = (function () use ($arquivo, $variaveis) {
                    extract($variaveis);
                    ob_start();

                    try {
                        include $arquivo;
                    } catch (Throwable $erro) {
                        ob_end_clean();

                        throw $erro;
                    }

                    return (string) ob_get_clean();
                })();

                return $retornar ? $html : print $html;
            }
        };

        return $ctx->view($view, [], true);
    }

    public function testPainelDeConsultaMostraSoOQueAcrescentaNaOrdemPedidaESemRedundancia(): void
    {
        $cond = $this->tipo('placa_condensadora');
        $aplic = $this->atr('placa_condensadora', 'aplicacao');
        $cap = $this->atr('placa_condensadora', 'capacidades');
        $func = $this->atr('placa_condensadora', 'funcao_placa');
        $id = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => (string) $cond, 'linha' => 'WindFree', 'revisao' => 'R2', 'observacoes' => 'Obs do modelo',
            'atributos' => [(string) $aplic => (string) $this->opc($aplic, 'split_hi_wall'), (string) $cap => [(string) $this->opc($cap, '9000'), (string) $this->opc($cap, '12000')], (string) $func => (string) $this->opc($func, 'principal_potencia')],
            'codigos' => [['tipo' => 'pn', 'valor' => 'DB92-05593L'], ['tipo' => 'outro', 'valor' => 'ZX-1']]])['id'];
        $bloco = trifaseCatalogoBlocoDaReferencia($this->db, $id);
        $html = $this->renderizarView('trifase/equipamento-tecnico', ['modoTecnico' => 'leitura', 'prefixoTecnico' => 'equipamento_', 'idTecnico' => 'ref', 'tipoTecnico' => $cond, 'refTecnica' => $bloco['ref'], 'codigosTecnico' => $bloco['codigos'], 'valoresTecnico' => []]);
        $ordem = ['Categoria e tipo', 'Marca', 'Aplicação', 'Linha / Família', 'Códigos de identificação', 'Capacidades (BTU/h)', 'Revisão', 'Observações técnicas do cadastro'];
        $posicoes = array_map(static fn ($r) => strpos($html, $r), $ordem);
        $this->assertNotContains(false, $posicoes, 'Todos os itens aparecem.');
        $this->assertSame($posicoes, (function ($p) {
            sort($p);
            return $p;
        })($posicoes), 'Na ordem: contexto, marca, aplicação, linha, códigos, características, revisão, observações.');
        $this->assertStringContainsString('9.000, 12.000', $html);
        $this->assertStringContainsString('Part Number (P/N)', $html);
        $this->assertStringContainsString('Não sei classificar', $html);
        $this->assertStringNotContainsString('Função da placa', $html, 'A função da placa é redundante para o tipo e não é repetida na OS.');
        $this->assertStringNotContainsString('Principal / Potência', $html, 'O valor gravado continua no cadastro; só não é exibido aqui.');
        $this->assertStringNotContainsString('<input', $html, 'Em modo de consulta não há campos.');
        $this->assertSame('Principal / Potência', $this->ar()->formatar($this->valor($id, $func)), 'Nada foi apagado do cadastro por causa da redundância visual.');
    }

    public function testPainelDeConsultaDeCadastroSemCodigoELegadoNaoInventaDados(): void
    {
        $semCodigo = $this->semCodigo('Midea');
        $b = trifaseCatalogoBlocoDaReferencia($this->db, $semCodigo);
        $html = $this->renderizarView('trifase/equipamento-tecnico', ['modoTecnico' => 'leitura', 'prefixoTecnico' => 'equipamento_', 'idTecnico' => 'ref', 'tipoTecnico' => (int) $b['ref']->tipo_id, 'refTecnica' => $b['ref'], 'codigosTecnico' => [], 'valoresTecnico' => []]);
        $this->assertStringContainsString('Nenhum código cadastrado', $html);
        $legado = (int) $this->db->where('marca', 'Samsung')->where('tipo_id IS NULL', null, false)->get('trifase_equipamento_modelos')->row()->id;
        $bl = trifaseCatalogoBlocoDaReferencia($this->db, $legado);
        $html = $this->renderizarView('trifase/equipamento-tecnico', ['modoTecnico' => 'leitura', 'prefixoTecnico' => 'equipamento_', 'idTecnico' => 'ref', 'tipoTecnico' => null, 'refTecnica' => $bl['ref'], 'codigosTecnico' => $bl['codigos'], 'valoresTecnico' => []]);
        $this->assertStringContainsString('Sem classificação', $html);
        $this->assertStringContainsString('DB92-05043D', $html);
    }

    public function testFormularioNovoUsaOsAtributosDoTipoEEscondeOsRedundantes(): void
    {
        $cond = $this->tipo('placa_condensadora');
        $html = $this->renderizarView('trifase/equipamento-tecnico', ['modoTecnico' => 'novo', 'prefixoTecnico' => 'equipamento_', 'idTecnico' => 'tec', 'tipoTecnico' => $cond, 'refTecnica' => null, 'codigosTecnico' => [], 'valoresTecnico' => []]);
        foreach (['Marca', 'Aplicação', 'Linha / Família', 'Part Number (P/N)', 'Código PCB / Chassi', 'Código do modelo da placa', 'Tecnologia', 'Tensão', 'Capacidades (BTU/h)', 'Ciclo', 'Revisão', 'EEPROM', 'Firmware'] as $rotulo) {
            $this->assertStringContainsString($rotulo, $html, $rotulo);
        }
        $this->assertStringNotContainsString('Função da placa', $html);
        $this->assertStringNotContainsString('Código principal ou modelo', $html);
        $this->assertStringNotContainsString('O que foi recebido', $html);
        $this->assertStringContainsString('name="equipamento_codigo_pn"', $html);
        $this->assertStringContainsString('É uma variante de um cadastro já existente?', $html);
        $this->assertStringNotContainsString('<details class="min-w-0 rounded-card border border-border p-3" open', $html, 'A variante não fica à vista no formulário normal.');
        $fonte = $this->renderizarView('trifase/equipamento-tecnico', ['modoTecnico' => 'novo', 'prefixoTecnico' => 'equipamento_', 'idTecnico' => 'tec', 'tipoTecnico' => $this->tipo('fonte_atx'), 'refTecnica' => null, 'codigosTecnico' => [], 'valoresTecnico' => []]);
        $this->assertStringContainsString('Potência nominal', $fonte);
        $this->assertStringNotContainsString('Capacidades (BTU/h)', $fonte);
        $this->assertStringNotContainsString('Ciclo', $fonte);
    }

    public function testEdicaoPelaOsCorrigeComplementaPreservaOHistoricoEOsSnapshots(): void
    {
        $cond = (string) $this->tipo('placa_condensadora');
        $id = $this->cat->criar(null, 'Samsung', '', 7, ['tipo_id' => $cond, 'codigos' => [['tipo' => 'pcb', 'valor' => 'EBR-ERRADO']]])['id'];
        $this->eq->vincular(1, $this->dados(['modo' => 'novo', 'modelo_id' => (string) $id, 'marca' => '', 'modelo' => '', 'tipo' => '', 'selo' => 'S-EDIT-1']), 7, $this->chave());
        $snapshotAntes = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row();
        $this->assertSame('EBR-ERRADO', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->modelo);
        $dados0 = ['marca' => 'Samsung Electronics', 'linha' => 'WindFree', 'revisao' => 'R3', 'codigo_pcb' => 'EBR80236601', 'codigo_pn' => 'DB92-05593L', 'observacoes' => 'Corrigido pela OS',
            'atributos' => [(string) $this->atr('placa_condensadora', 'aplicacao') => (string) $this->opc($this->atr('placa_condensadora', 'aplicacao'), 'split_hi_wall')]];
        $versao0 = $this->cat->versao($id);
        $r = $this->cad->editarReferenciaPelaOs($id, $dados0, $versao0, 'Etiqueta conferida na bancada', 7, 'operacao-edicao-os-0001');
        $this->assertTrue($r['alterado']);
        $ref = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        $this->assertSame(['Samsung Electronics', 'WindFree', 'R3', 'Corrigido pela OS'], [$ref->marca, $ref->linha, $ref->revisao, $ref->observacoes]);
        $this->assertSame('EBR80236601', $ref->modelo, 'O código que era o principal foi corrigido e o principal acompanhou.');
        $codigos = array_column($this->cat->codigos($id), 'valor', 'tipo');
        $this->assertSame(['principal' => 'EBR80236601', 'pcb' => 'EBR80236601', 'pn' => 'DB92-05593L'], $codigos);
        $this->assertSame([], $this->cat->auditar()['chave_divergente'] + $this->cat->auditar()['principal_diferente'], 'Chaves e principal coerentes depois da edição.');
        $this->assertSame('Split Hi-Wall', $this->ar()->formatar($this->valor($id, $this->atr('placa_condensadora', 'aplicacao'))));
        $eventos = $this->db->where(['tipo' => 'modelo', 'recurso_id' => $id])->get('trifase_cadastros_eventos')->result();
        $this->assertNotEmpty($eventos);
        $this->assertSame(['Etiqueta conferida na bancada'], array_values(array_unique(array_map(static fn ($e) => $e->motivo, array_filter($eventos, static fn ($e) => str_contains($e->motivo, 'Etiqueta'))))), 'O motivo fica no histórico.');
        $this->assertEquals($snapshotAntes, $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row(), 'O snapshot da OS já vinculada não muda.');
        // Reenvio IDÊNTICO (mesmo cadastro, autor, versão, motivo e conteúdo): confirma sem repetir nada.
        $versao = $this->cat->versao($id);
        $again = $this->cad->editarReferenciaPelaOs($id, $dados0, $versao0, 'Etiqueta conferida na bancada', 7, 'operacao-edicao-os-0001');
        $this->assertFalse($again['alterado']);
        $this->assertSame($versao, $this->cat->versao($id));
        // O mesmo identificador só pode ser reenviado IDÊNTICO. Qualquer divergência (conteúdo, motivo, autor, cadastro, versão), com a versão
        // atual ou a antiga, é recusada pelo recibo raiz antes da validação de versão; nada é gravado.
        $outro = $this->cat->criar(null, 'Outra', '', 7, ['tipo_id' => $cond])['id'];
        $atual = $this->cat->versao($id);
        $contagem = fn () => $this->db->count_all('trifase_cadastros_eventos');
        $antesEventos = $contagem();
        $antesRef = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        foreach ([
            'conteúdo (versão antiga)' => [$id, ['marca' => 'Marca trocada'] + $dados0, $versao0, 'Etiqueta conferida na bancada', 7],
            'conteúdo (versão atual)' => [$id, ['marca' => 'Marca trocada'] + $dados0, $atual, 'Etiqueta conferida na bancada', 7],
            'motivo (versão atual)' => [$id, $dados0, $atual, 'Outro motivo qualquer', 7],
            'autor (versão atual)' => [$id, $dados0, $atual, 'Etiqueta conferida na bancada', 8],
            'versão' => [$id, $dados0, $atual, 'Etiqueta conferida na bancada', 7],
            'outro cadastro (versão válida dele)' => [$outro, $dados0, $this->cat->versao($outro), 'Etiqueta conferida na bancada', 7],
        ] as $variacao => [$alvo, $d, $v, $m, $u]) {
            try {
                $this->cad->editarReferenciaPelaOs($alvo, $d, $v, $m, $u, 'operacao-edicao-os-0001');
                $this->fail("Aceitou como reenvio ou como nova edição com $variacao diferente.");
            } catch (DomainException $e) {
                $this->assertStringContainsString('Identificador já utilizado', $e->getMessage(), $variacao);
            }
        }
        $this->assertSame($antesEventos, $contagem(), 'Nada foi gravado pelas tentativas divergentes.');
        $this->assertEquals($antesRef, $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row());
        $this->assertSame('Outra', $this->db->where('id', $outro)->get('trifase_equipamento_modelos')->row()->marca, 'O outro cadastro não foi tocado.');
        // Os reenvios com identificadores novos continuam sujeitos à versão (controle).
        try {
            $this->cad->editarReferenciaPelaOs($id, ['linha' => 'X'], $versao0, 'Controle', 7, 'operacao-edicao-os-0099');
            $this->fail('Aceitou versão antiga.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Outra alteração', $e->getMessage());
        }
        $this->assertSame('Samsung Electronics', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->marca);
    }

    public function testEdicaoPelaOsRecusaEquivalenteVersaoVelhaSemMotivoEDesfazTudo(): void
    {
        $cond = (string) $this->tipo('placa_condensadora');
        $a = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => $cond, 'codigos' => [['tipo' => 'pn', 'valor' => 'EBR 100']]])['id'];
        $b = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => $cond, 'codigos' => [['tipo' => 'pn', 'valor' => 'EBR 200']]])['id'];
        $antes = $this->db->where('id', $b)->get('trifase_equipamento_modelos')->row();
        $codigosAntes = $this->cat->codigos($b);
        try {
            $this->cad->editarReferenciaPelaOs($b, ['linha' => 'Nova linha', 'codigo_pn' => 'EBR-100'], $this->cat->versao($b), 'Tentando igualar', 7, 'operacao-edicao-os-0002');
            $this->fail('Aceitou editar para um equivalente.');
        } catch (Trifase_catalogo_duplicidade $e) {
            $this->assertSame([$a], array_map(static fn ($m) => (int) $m->id, $e->parecidos));
        }
        $this->assertEquals($antes, $this->db->where('id', $b)->get('trifase_equipamento_modelos')->row(), 'A recusa desfez também a linha alterada antes dela.');
        $this->assertEquals($codigosAntes, $this->cat->codigos($b));
        foreach ([['versao' => $this->cat->versao($b) + 5, 'motivo' => 'Versão errada', 'msg' => 'Outra alteração'], ['versao' => $this->cat->versao($b), 'motivo' => '', 'msg' => 'obrigat']] as $c) {
            try {
                $this->cad->editarReferenciaPelaOs($b, ['linha' => 'X'], $c['versao'], $c['motivo'], 7, 'operacao-edicao-os-' . bin2hex(random_bytes(4)));
                $this->fail('Aceitou ' . $c['motivo']);
            } catch (DomainException $e) {
                $this->assertStringContainsStringIgnoringCase($c['msg'], $e->getMessage());
            }
        }
        $this->assertSame('', (string) $this->db->where('id', $b)->get('trifase_equipamento_modelos')->row()->linha);
    }

    public function testEdicaoPelaOsComplementaCadastroSemCodigoECampoVazioNuncaRemove(): void
    {
        $id = $this->semCodigo('Elgin');
        $this->cad->editarReferenciaPelaOs($id, ['codigo_pn' => 'ARC-141'], $this->cat->versao($id), 'Código lido', 7, 'operacao-edicao-os-0003');
        $ref = $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row();
        $this->assertSame('ARC-141', $ref->modelo);
        $this->assertNotNull($ref->chave_identidade);
        $this->cad->editarReferenciaPelaOs($id, ['codigo_pn' => '', 'codigo_pcb' => '', 'linha' => ''], $this->cat->versao($id), 'Limpando por engano', 7, 'operacao-edicao-os-0004');
        $this->assertSame('ARC-141', $this->db->where('id', $id)->get('trifase_equipamento_modelos')->row()->modelo, 'Campo de código vazio não remove o código existente.');
        $this->assertCount(2, $this->cat->codigos($id));
    }

    public function testVinculoPelaOsComEquipamentoNovoGravaOsCodigosAsObservacoesEOsExtras(): void
    {
        $cond = (string) $this->tipo('placa_condensadora');
        $this->eq->vincular(1, $this->dados(['modelo_id' => '', 'tipo' => '', 'marca' => 'Samsung', 'modelo' => '', 'tipo_id' => $cond, 'categoria_id' => (string) $this->categoriaId('climatizacao'),
            'linha' => 'WindFree', 'codigo_pn' => 'DB92-05593L', 'codigo_pcb' => 'EBR1', 'observacoes_tecnicas' => 'Obs modelo',
            'codigos_extra' => json_encode([['tipo' => 'oem', 'valor' => 'OEM-1'], ['tipo' => 'pn', 'valor' => 'DB92-05593M']]), 'selo' => 'S-NOVO-1', 'serie' => 'SER-1']), 7, $this->chave());
        $u = $this->eq->unidade((int) $this->eq->porOs(1)->equipamento_id);
        $ref = $this->db->where('id', $u->modelo_id)->get('trifase_equipamento_modelos')->row();
        $this->assertSame(['placa', 'DB92-05593L', 'WindFree', 'Obs modelo'], [$ref->tipo, $ref->modelo, $ref->linha, $ref->observacoes]);
        $tipos = array_count_values(array_map(static fn ($c) => $c->tipo, $this->cat->codigos((int) $ref->id)));
        $this->assertEquals(['principal' => 1, 'pn' => 2, 'pcb' => 1, 'oem' => 1], $tipos);
        $this->assertSame(['S-NOVO-1', 'SER-1'], [$u->selo, $u->serie], 'Selo e série ficam na unidade, não no cadastro geral.');
        $this->assertSame('', (string) ($ref->selo ?? ''));
        $retrato = json_decode($this->eq->porOs(1)->referencia, true);
        $this->assertSame('Placa eletrônica — Condensadora', $retrato['tipo']['rotulo']);
    }

    public function testVinculoComTipoDeOutraCategoriaERecusadoSemGravarNada(): void
    {
        $antes = [$this->db->count_all('trifase_equipamento_modelos'), $this->db->count_all('trifase_equipamentos'), $this->db->count_all('trifase_os_equipamentos')];
        try {
            $this->eq->vincular(1, $this->dados(['modelo_id' => '', 'tipo' => '', 'marca' => 'Samsung', 'modelo' => '', 'tipo_id' => (string) $this->tipo('placa_condensadora'), 'categoria_id' => (string) $this->categoriaId('informatica'), 'selo' => 'S-X']), 7, $this->chave());
            $this->fail('Aceitou tipo fora da categoria.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('não pertence à categoria', $e->getMessage());
        }
        $this->assertSame($antes, [$this->db->count_all('trifase_equipamento_modelos'), $this->db->count_all('trifase_equipamentos'), $this->db->count_all('trifase_os_equipamentos')]);
    }

    public function testVinculoComCadastroEscolhidoNaoExigeMarcaCodigoOuTipoEUmaUnicaVezPorOs(): void
    {
        $id = $this->cat->criar(null, 'LG', '', 7, ['tipo_id' => (string) $this->tipo('placa_evaporadora'), 'codigos' => [['tipo' => 'pcb', 'valor' => 'EBR9']]])['id'];
        $this->eq->vincular(2, ['modo' => 'novo', 'modelo_id' => (string) $id, 'tipo' => '', 'marca' => '', 'modelo' => '', 'selo' => 'S-ESC-1', 'serie' => '', 'imei' => '', 'itens_recebidos' => 'Placa', 'estado_entrada' => ''], 7, $this->chave());
        $u = $this->eq->unidade((int) $this->eq->porOs(2)->equipamento_id);
        $this->assertSame($id, (int) $u->modelo_id, 'O cadastro escolhido foi reaproveitado sem digitar de novo.');
        $this->assertSame(1, $this->db->where('marca', 'LG')->count_all_results('trifase_equipamento_modelos'), 'Nenhum cadastro duplicado.');
    }

    public function testExtrasDoPostSaoJsonSoComLinhasPreenchidasEClassificacaoPadrao(): void
    {
        $this->assertSame('', trifaseCatalogoExtrasDoPost(['pn'], ['']));
        $this->assertSame('', trifaseCatalogoExtrasDoPost(null, null));
        $this->assertSame([['tipo' => 'oem', 'valor' => 'A-1'], ['tipo' => 'outro', 'valor' => 'B-2']], json_decode(trifaseCatalogoExtrasDoPost(['oem', ''], ['A-1', 'B-2']), true));
        $this->assertSame([['tipo' => 'pn', 'valor' => 'C-3']], json_decode(trifaseCatalogoExtrasDoPost(['pn', 'oem'], ['C-3', '  ']), true));
    }

    public function testPermissoesDasNovasRotasEOsCadastrosRapidosExigemAdministracao(): void
    {
        include APPPATH . 'config/permissions_map.php';
        $c = $config['permissions_map']['Trifase_cadastros'];
        $this->assertSame('vOs', $c['categorias']);
        $this->assertSame('vOs', $c['tiposDaCategoria']);
        $this->assertSame('vOs', $c['informacoes']);
        $this->assertSame(['todas' => ['vOs', 'cSistema']], $c['categoriaRapida']);
        $this->assertSame(['todas' => ['vOs', 'cSistema']], $c['tipoRapido']);
        $this->assertSame(['todas' => ['vOs', 'eOs']], $c['editarPelaOs']);
        $this->assertSame(['todas' => ['vOs', 'eOs']], $c['informacoesParaEdicao'], 'Abrir o formulário de edição exige poder editar.');
    }

    public function testAuditoriaNaoApontaCadastrosSemCodigoNemOsAntigosSemTipo(): void
    {
        $this->semCodigo('Qualquer');
        $r = $this->cat->auditar();
        $this->assertSame([[], [], [], [], [], []], [$r['sem_principal'], $r['principal_multiplo'], $r['principal_diferente'], $r['chave_divergente'], $r['identidade_ausente'], $r['identidade_divergente']]);
        $this->assertSame([], $r['equivalentes']);
    }

    public function testAuditoriaExigeUmUnicoPrincipalERegravarRepara(): void
    {
        $id = $this->cat->criar('placa', 'Aud2', 'REP-1', 7)['id'];
        $outro = $this->cat->criar('placa', 'Aud2', 'REP-2', 7)['id'];
        // Principal com valor correto e busca desatualizada (ex.: normalizador antigo).
        $this->db->where(['modelo_id' => $id, 'tipo' => 'principal'])->update('trifase_catalogo_codigos', ['busca' => 'VELHA']);
        // Dois principais (só por SQL manual; o esquema permite por causa da coluna busca): o último igual ao campo legado não pode esconder o primeiro.
        $this->db->insert('trifase_catalogo_codigos', ['modelo_id' => $outro, 'tipo' => 'principal', 'valor' => 'REP-2-B', 'busca' => 'REP2B', 'usuario_id' => 1, 'criado_em' => '2026-12-24 10:00:00']);
        $r = $this->cat->auditar();
        $this->assertContains($id, $r['principal_diferente'], 'Busca desatualizada é detectada.');
        $this->assertContains($outro, $r['principal_multiplo'], 'Mais de um principal é relatado.');
        $this->assertSame(2, $this->db->where(['modelo_id' => $outro, 'tipo' => 'principal'])->count_all_results('trifase_catalogo_codigos'), 'Nada é removido pela auditoria.');
        // O "salvar de novo" do roteiro (mesmos dados, com motivo) repara o principal da primeira.
        $dados = ['tipo' => 'placa', 'marca' => 'Aud2', 'modelo' => 'REP-1', 'revisao' => '', 'variante' => '', 'linha' => ''];
        $this->cad->alterar('modelo', $id, $dados, $this->cad->atual('modelo', $id)['versao'], 'Reconciliação após retorno', 7, $this->chave());
        $r = $this->cat->auditar();
        $this->assertNotContains($id, $r['principal_diferente'], 'Detectar, regravar e auditar de novo: limpo.');
        $this->assertSame('REP1', $this->db->where(['modelo_id' => $id, 'tipo' => 'principal'])->get('trifase_catalogo_codigos')->row()->busca);
        $this->assertContains($outro, $r['principal_multiplo'], 'O principal duplicado continua exigindo decisão manual.');
    }

    public function testReenvioDeOsGravadaPeloCodigoAnteriorContinuaReconhecidoENaoAceitaPayloadAlterado(): void
    {
        $dados = $this->dados(['selo' => 'S-LEG', 'serie' => 'SER-LEG']);
        $chave = $this->chave();
        $unidade = $this->eq->vincular(1, $dados, 7, $chave);
        // Os bytes que o código anterior à Tarefa 002 gravava: só os campos da época, na mesma ordem.
        $legado = ['modo' => 'novo', 'itens_recebidos' => 'Placa', 'estado_entrada' => '', 'equipamento_id' => '', 'modelo_id' => '', 'tipo' => 'placa', 'marca' => 'Midea', 'modelo' => 'MX-35 BP3', 'selo' => 'S-LEG', 'serie' => 'SER-LEG', 'imei' => ''];
        $hashLegado = hash('sha256', json_encode([1, $legado, 7], JSON_THROW_ON_ERROR));
        $this->assertSame($hashLegado, $this->eq->hashIdentificacao(1, $legado + array_fill_keys(Trifase_equipamento_model::CAMPOS_REFERENCIA, ''), [], 7), 'Sem dado técnico novo, os bytes são os do código anterior.');
        $this->assertNotSame($hashLegado, $this->eq->hashIdentificacao(1, array_replace($legado, ['revisao' => 'V2']) + array_fill_keys(Trifase_equipamento_model::CAMPOS_REFERENCIA, ''), [], 7));
        $this->db->where('os_id', 1)->update('trifase_os_equipamentos', ['payload_hash' => $hashLegado]);
        $this->assertSame($unidade, $this->eq->vincular(1, $dados, 7, $chave), 'Reenvio idempotente de uma OS gravada antes continua reconhecido.');
        $this->expectException(DomainException::class);
        $this->eq->vincular(1, array_replace($dados, ['serie' => 'OUTRA-SERIE']), 7, $chave);
    }

    public function testDecimaisDeMilesimosVoltamDoFormularioEPodemSerSalvosDeNovoSemReaceitarMilharAmbiguo(): void
    {
        $a = $this->ar();
        $tipo = $this->tipo('inversor_solar');
        $potencia = $this->atr('inversor_solar', 'potencia_nominal');
        $id = $this->nova('Sol', 'DEC-1', $tipo, [$potencia => '0,125']);
        $this->assertEquals(0.125, $this->valor($id, $potencia)->valor_numero);
        $this->assertSame('0,125 kW', $a->formatar($this->valor($id, $potencia)));
        $formulario = $a->valoresParaFormulario($id, $tipo);
        $this->assertSame('0,125', $formulario[$potencia], 'O formulário devolve a vírgula brasileira.');
        $mppt = $this->atr('inversor_solar', 'mppt');
        // Salvar outra alteração reenviando o valor do formulário não pode recusar o que o próprio sistema mostrou.
        $this->cat->alterarTecnico($id, ['tipo_id' => (string) $tipo, 'atributos' => [(string) $potencia => $formulario[$potencia], (string) $mppt => '2']], $this->cat->versao($id), 'Outro campo', 7, $this->chave());
        $this->assertEquals(0.125, $this->valor($id, $potencia)->valor_numero);
        foreach (['0.125' => 0.125, '1,5' => 1.5, '12000' => 12000, '-3,25' => -3.25, '999.5' => 999.5] as $entrada => $esperado) {
            $plano = $a->planejar($tipo, [(string) $mppt => (string) $entrada], false, []);
            $this->assertEquals($esperado, $plano[0]['campos']['valor_numero'], "Aceita $entrada");
        }
        foreach (['12.000', '1.234,5', '123.456', '1.234', 'abc', '1,2,3', ''] as $entrada) {
            try {
                $plano = $a->planejar($tipo, [(string) $mppt => $entrada], false, []);
                $this->assertSame([], $plano, "Entrada vazia não gera valor: $entrada");
                $this->assertSame('', $entrada);
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function testEditarAtributoEmUsoPreservaAUnidadeQuandoOCampoNaoEEnviado(): void
    {
        [$ar, $capacidade] = $this->arCondicionado();
        $this->nova('Un', 'UN-1', $ar, [$capacidade => '12000']);
        foreach ([['rotulo' => 'Capacidade nominal', 'obrigatorio' => null, 'filtravel' => '1', 'ordem' => '15'], ['rotulo' => 'Capacidade nominal', 'tipo_dado' => 'numero']] as $dados) {
            $this->ar()->editarAtributo($capacidade, $dados, 1);
            $linha = $this->db->where('id', $capacidade)->get('trifase_catalogo_atributos')->row();
            $this->assertSame(['numero', 'BTU/h', 'Capacidade nominal'], [$linha->tipo_dado, $linha->unidade, $linha->rotulo], 'Omitir a unidade não é apagá-la.');
        }
        $this->assertSame('15', (string) $this->db->where('id', $capacidade)->get('trifase_catalogo_atributos')->row()->ordem);
        $this->expectException(DomainException::class);
        $this->ar()->editarAtributo($capacidade, ['rotulo' => 'Capacidade nominal', 'unidade' => ''], 1);
    }

    public function testReferenciaComChaveAlteradaPorForaNaoERetornadaParaOutraRevisao(): void
    {
        $variante = $this->cat->criar('placa', 'Rev', 'V-2', 7, ['revisao' => 'R1'])['id'];
        // Emula a edição feita pelo código anterior: recalcula a chave sem revisão/variante, mas as colunas persistem.
        $this->db->where('id', $variante)->update('trifase_equipamento_modelos', ['chave' => trifaseCatalogoChave('placa', 'Rev', 'V-2')]);
        try {
            $this->cat->criar('placa', 'Rev', 'V-2', 7);
            $this->fail('A base sem revisão foi reatribuída à referência da revisão R1.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('outra revisão ou variante', $e->getMessage());
        }
        // Pedir a revisão R1 não reaproveita pela chave adulterada: aponta a referência existente como equivalente, sem criar outra.
        try {
            $this->cat->criar('placa', 'Rev', 'V-2', 7, ['revisao' => 'r1']);
            $this->fail('Criou outra referência equivalente.');
        } catch (Trifase_catalogo_duplicidade $e) {
            $this->assertSame([$variante], array_map(static fn ($p) => (int) $p->id, $e->parecidos));
        }
        $this->assertSame(1, $this->db->where('modelo', 'V-2')->count_all_results('trifase_equipamento_modelos'));
    }

    public function testFalhaNoHistoricoDaConfiguracaoDesfazAOperacaoQuandoOChamadorUsaTransacao(): void
    {
        $this->db->query("CREATE TRIGGER falha_def BEFORE INSERT ON trifase_cadastros_eventos WHEN NEW.tipo = 'catalogo_definicao' BEGIN SELECT RAISE(ABORT, 'falha simulada'); END");
        $categorias = count($this->ar()->categorias(false));
        set_error_handler(static fn () => true, E_WARNING);
        $this->db->trans_begin();
        try {
            $this->ar()->adicionarCategoria('Nunca fica', 1);
            $this->fail('A falha do histórico não foi propagada.');
        } catch (DomainException | RuntimeException $e) {
            $this->db->trans_rollback();
        } finally {
            restore_error_handler();
        }
        $this->assertCount($categorias, $this->ar()->categorias(false), 'Sem histórico não há configuração: a categoria não persiste.');
    }

    public function testBuscaLiteralComApostrofoEMetacaracteresDoLike(): void
    {
        $id = $this->cat->criar('placa', "D'Exemplo", 'AP-1', 7)['id'];
        $this->assertSame([$id], $this->ids("D'Exemplo"), 'Apóstrofo é literal, sem escape duplicado (D\'Exemplo).');
        $this->assertSame([$id], $this->ids('Exemplo'), 'Palavra parcial (Exemplo).');
        $this->assertSame([$id], $this->ids('', ['marca' => "D'Exemplo"]), 'Filtro de marca com apóstrofo.');
        // Pares em que um coringa daria resultado diferente de um literal.
        $pct = $this->cat->criar('placa', 'Zed', 'ZQ%ZZ', 7)['id'];
        $this->cat->criar('placa', 'Zed', 'ZQ1ZZ', 7);
        $und = $this->cat->criar('placa', 'Zed', 'ZU_ZZ', 7)['id'];
        $this->cat->criar('placa', 'Zed', 'ZUXZZ', 7);
        $this->assertSame([$pct], $this->ids('ZQ%ZZ'), '"%" é literal.');
        $this->assertSame([$und], $this->ids('ZU_ZZ'), '"_" é literal.');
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
