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

    /** @return array{0: int, 1: int, 2: int, 3: int} tipo A (ar-condicionado), capacidade, aplicação, plataforma */
    private function arCondicionado(): array
    {
        return [$this->tipo('placa_ar_condicionado'), $this->atr('placa_ar_condicionado', 'capacidade_btu'), $this->atr('placa_ar_condicionado', 'aplicacao'), $this->atr('placa_ar_condicionado', 'plataforma')];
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
        $this->assertSame(['Fonte ATX', 'Inversor de frequência industrial', 'Inversor solar', 'Placa de ar-condicionado', 'Placa de notebook', 'Placa-mãe de computador'], $rotulos);
        $this->assertCount(7, $this->ar()->definicoes($this->tipo('placa_ar_condicionado')));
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
        $opcaoTecnologia = $this->opc($this->atr('placa_ar_condicionado', 'tecnologia'), 'inverter');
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
        $id = $this->nova('Marca', 'VAL-OK', $ar, [$capacidade => '12000', $aplicacao => (string) $this->opc($aplicacao, 'condensadora'), $plataforma => ' Plataforma X ', $wifi => '0']);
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
        $this->assertSame('Placa de ar-condicionado', json_decode($historico->antes, true)['tipo']);
        $this->assertArrayHasKey('Placa de ar-condicionado / Capacidade', json_decode($historico->antes, true)['atributos']);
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
        $firmware = $this->atr('placa_ar_condicionado', 'firmware');
        $evaporadora = (string) $this->opc($aplicacao, 'evaporadora');
        $r1 = $this->nova('Gen', 'R1', $ar, [$capacidade => '9000', $aplicacao => $evaporadora, $plataforma => 'Platform ABC-1', $wifi => '1', $firmware => 'fw-x']);
        $r2 = $this->nova('Gen', 'R2', $ar, [$capacidade => '12000', $aplicacao => (string) $this->opc($aplicacao, 'condensadora'), $plataforma => 'XYZ', $wifi => '0']);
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
        $evaporadora = $this->opc($aplicacao, 'evaporadora');
        $this->eq->vincular(1, $this->dados(['selo' => 'S-H', 'revisao' => 'V1', 'tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => '12000', (string) $aplicacao => (string) $evaporadora]]), 7, $this->chave());
        $os = $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row_array();
        $retrato = json_decode($os['referencia'], true);
        $this->assertSame(['placa_ar_condicionado', 'climatizacao'], [$retrato['tipo']['chave'], $retrato['categoria']['chave']]);
        $this->assertEquals(['Capacidade' => '12000 BTU/h', 'Aplicação' => 'Evaporadora'], array_column($retrato['atributos'], 'valor', 'rotulo'));
        $modelo = $retrato['modelo_id'];
        // Definições e valores mudam depois.
        $this->ar()->editarAtributo($capacidade, ['rotulo' => 'Capacidade nominal', 'tipo_dado' => 'numero', 'unidade' => 'BTU/h'], 1);
        $this->ar()->editarOpcao($evaporadora, ['rotulo' => 'Unidade interna'], 1);
        $this->ar()->alternarAtributo($aplicacao, false, 1);
        $this->ar()->renomearVocabulo($ar, 'Placa de ar-condicionado (nova grafia)', 1);
        $this->cat->alterarTecnico($modelo, ['tipo_id' => (string) $ar, 'atributos' => [(string) $capacidade => '18000']], $this->cat->versao($modelo), 'Correção do catálogo', 7, $this->chave());
        $this->assertSame($os, $this->db->where('os_id', 1)->get('trifase_os_equipamentos')->row_array(), 'A OS antiga continua exatamente igual.');
        $this->assertSame('12000 BTU/h', array_column(json_decode($this->eq->porOs(1)->referencia, true)['atributos'], 'valor', 'rotulo')['Capacidade']);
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
