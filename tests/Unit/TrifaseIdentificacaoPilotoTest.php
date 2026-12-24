<?php

require_once APPPATH . 'controllers/Os.php';
require_once APPPATH . 'models/Trifase_equipamento_model.php';
require_once APPPATH . 'models/Trifase_entrega_model.php';
require_once APPPATH . 'helpers/trifase_publico_helper.php';
require_once APPPATH . 'database/migrations/20261102010000_trifase_equipamentos.php';
require_once APPPATH . 'database/migrations/20261103010000_trifase_equipamento_correcoes.php';
require_once BASEPATH . 'database/DB_forge.php';
require_once BASEPATH . 'database/drivers/sqlite3/sqlite3_forge.php';

/**
 * Dados do piloto com estado explícito da identificação: a tela não cai e as
 * ações de identificar/corrigir só aparecem quando o histórico é legível.
 */
final class TrifaseIdentificacaoPilotoTest extends MaposTestCase
{
    private object $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, status TEXT, dataInicial TEXT, descricaoProduto TEXT, garantia INTEGER, faturado INTEGER)');
        $this->db->insert('os', ['idOs' => 1, 'clientes_id' => 1, 'status' => 'Em Andamento', 'dataInicial' => '2026-11-01', 'descricaoProduto' => 'Descrição original', 'garantia' => 90, 'faturado' => 0]);
        $this->db->query('CREATE TABLE trifase_entregas_eventos (id INTEGER PRIMARY KEY, os_id INTEGER, tipo TEXT, referencia_id INTEGER, entregue_em TEXT, registrado_em TEXT, usuario_id INTEGER, recebedor TEXT, terceiro TEXT, motivo TEXT)');
        $this->db->query('CREATE TABLE trifase_entregas_estado (os_id INTEGER PRIMARY KEY, evento_id INTEGER)');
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

        $this->controller = new class() extends Os {
            public object $db;
            public object $equipamentos_os;
            public object $piloto_entregas;
            public object $load;
            public bool $permitir = true;
            public $data = [];

            public function __construct()
            {
            }

            public function permite(string $permissao): bool
            {
                return $this->permitir;
            }
        };
        $this->controller->db = $this->db;
        $this->controller->equipamentos_os = $this->modelo();
        $controller = $this->controller;
        $db = $this->db;
        $this->controller->load = new class($db, $controller) {
            public function __construct(private object $db, private object $controller)
            {
            }

            public function helper(string $nome): void
            {
            }

            public function model(string $nome, ?string $alias = null): void
            {
                $classes = ['Trifase_equipamento_model' => Trifase_equipamento_model::class,
                    'Trifase_entrega_model' => Trifase_entrega_model::class];
                if ($alias !== null && isset($classes[$nome])) {
                    $modelo = new $classes[$nome]();
                    $modelo->db = $this->db;
                    $this->controller->$alias = $modelo;
                }
            }
        };
    }

    private function modelo(): Trifase_equipamento_model
    {
        $modelo = new Trifase_equipamento_model();
        $modelo->db = $this->db;

        return $modelo;
    }

    private function flags(array $ligadas = []): void
    {
        foreach (['TRIFASE_EQUIPAMENTOS_ENABLED', 'TRIFASE_ENTREGAS_ENABLED', 'TRIFASE_FINANCEIRO_ENABLED',
            'TRIFASE_PUBLICO_ENABLED', 'TRIFASE_ORCAMENTOS_ENABLED', 'TRIFASE_RETORNOS_ENABLED'] as $flag) {
            $_ENV[$flag] = in_array($flag, $ligadas, true) ? 'true' : 'false';
        }
    }

    private function piloto(): array
    {
        return $this->invokeMethod($this->controller, 'dadosDoPiloto', [$this->db->where('idOs', 1)->get('os')->row()]);
    }

    private function vincular(): int
    {
        return $this->controller->equipamentos_os->vincular(1, ['modo' => 'novo', 'tipo' => 'placa', 'marca' => 'LG',
            'modelo' => 'INV-12', 'selo' => 'T-001', 'serie' => '', 'imei' => '',
            'itens_recebidos' => 'Placa', 'estado_entrada' => 'Conferido'], 7, 'CHAVE_piloto_saudavel');
    }

    private function ilegivel(): void
    {
        $this->db->insert('trifase_equipamento_correcoes', ['os_id' => 1, 'usuario_id' => 1, 'antes' => '{}',
            'depois' => '{malformed', 'motivo' => 'Histórico antigo', 'criado_em' => '2026-11-05 10:00:00',
            'operacao' => 'CHAVE_evento_ilegivel', 'payload_hash' => hash('sha256', 'historico')]);
    }

    public function testPilotoComHistoricoIlegivelNaoDerrubaTelaEBloqueiaAcoes(): void
    {
        $this->vincular();
        $this->ilegivel();
        $env = $_ENV;
        $this->flags(['TRIFASE_EQUIPAMENTOS_ENABLED']);
        try {
            $dados = $this->piloto();
        } finally {
            $_ENV = $env;
        }

        $this->assertTrue($dados['pilotoIdentificacaoIndisponivel']);
        $this->assertNull($dados['pilotoEquipamento']);
        $this->assertFalse($dados['pilotoPodeIdentificar']);
        $this->assertFalse($dados['pilotoPodeCorrigirEquipamento']);
        $this->assertCount(1, $dados['pilotoCorrecoesEquipamento']);
    }

    public function testPilotoSemVinculoOfereceIdentificacaoSemCorrecao(): void
    {
        $env = $_ENV;
        $this->flags(['TRIFASE_EQUIPAMENTOS_ENABLED']);
        try {
            $dados = $this->piloto();
        } finally {
            $_ENV = $env;
        }

        $this->assertFalse($dados['pilotoIdentificacaoIndisponivel']);
        $this->assertNull($dados['pilotoEquipamento']);
        $this->assertTrue($dados['pilotoPodeIdentificar']);
        $this->assertFalse($dados['pilotoPodeCorrigirEquipamento']);
        $this->assertSame([], $dados['pilotoCorrecoesEquipamento']);
    }

    public function testPilotoSaudavelMantemRetratoECorrecao(): void
    {
        $unidade = $this->vincular();
        $env = $_ENV;
        $this->flags(['TRIFASE_EQUIPAMENTOS_ENABLED']);
        try {
            $dados = $this->piloto();
        } finally {
            $_ENV = $env;
        }

        $this->assertFalse($dados['pilotoIdentificacaoIndisponivel']);
        $this->assertNotNull($dados['pilotoEquipamento']);
        $this->assertSame($unidade, (int) $dados['pilotoEquipamento']->equipamento_id);
        $this->assertFalse($dados['pilotoPodeIdentificar']);
        $this->assertTrue($dados['pilotoPodeCorrigirEquipamento']);
    }

    public function testPilotoComModuloDesligadoNaoLeNemBloqueia(): void
    {
        $this->vincular();
        $this->ilegivel();
        $env = $_ENV;
        $this->flags();
        try {
            $dados = $this->piloto();
        } finally {
            $_ENV = $env;
        }

        $this->assertFalse($dados['pilotoIdentificacaoIndisponivel']);
        $this->assertNull($dados['pilotoEquipamento']);
        $this->assertFalse($dados['pilotoPodeIdentificar']);
        $this->assertFalse($dados['pilotoPodeCorrigirEquipamento']);
    }

    public function testPilotoComEntregaLigadaEEquipamentoDesligadoPreservaSugestaoSaudavel(): void
    {
        $this->vincular();
        $env = $_ENV;
        $this->flags(['TRIFASE_ENTREGAS_ENABLED']);
        try {
            $dados = $this->piloto();
        } finally {
            $_ENV = $env;
        }

        $this->assertFalse($dados['pilotoIdentificacaoIndisponivel']);
        $this->assertNull($dados['pilotoEquipamento']);
        $this->assertStringContainsString('Marca: LG', $dados['pilotoEntregaItens']);
        $this->assertStringContainsString('Selo: T-001', $dados['pilotoEntregaItens']);
    }

    public function testPilotoComEntregaLigadaEHistoricoIlegivelUsaSomenteADescricaoOriginal(): void
    {
        $this->vincular();
        $this->ilegivel();
        $env = $_ENV;
        $this->flags(['TRIFASE_ENTREGAS_ENABLED']);
        try {
            $dados = $this->piloto();
        } finally {
            $_ENV = $env;
        }

        $this->assertSame('Descrição original', $dados['pilotoEntregaItens']);
    }

    public function testSugestaoDeEntregaSemVinculoUsaSomenteADescricaoOriginal(): void
    {
        $this->assertSame('Descrição original', trifaseEntregaItensSugeridos(null, 'Descrição original'));
        $vinculo = (object) ['marca' => 'LG', 'modelo' => 'INV-12', 'selo' => 'T-001', 'serie' => '', 'imei' => '', 'itens_recebidos' => 'Placa'];
        $sugestao = trifaseEntregaItensSugeridos($vinculo, 'Descrição original');
        $this->assertStringContainsString('Marca: LG', $sugestao);
        $this->assertStringContainsString('Selo: T-001', $sugestao);
    }
}
