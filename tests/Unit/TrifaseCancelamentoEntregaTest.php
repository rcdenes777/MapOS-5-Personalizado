<?php

require_once APPPATH . 'helpers/trifase_entrega_helper.php';

if (! function_exists('site_url')) {
    function site_url(string $caminho = ''): string
    {
        return 'http://lab.test/index.php/' . ltrim($caminho, '/');
    }
}
if (! function_exists('base_url')) {
    function base_url(string $caminho = ''): string
    {
        return 'http://lab.test/' . ltrim($caminho, '/');
    }
}

final class TrifaseCancelamentoEntregaTest extends MaposTestCase
{
    public function testAtalhoSoExisteComPilotoEntregaSchemaECapacidade(): void
    {
        $env = $_ENV;
        $db = maposTestDatabase();
        $db->query('CREATE TABLE trifase_entregas_estado (id INTEGER PRIMARY KEY, os_id INTEGER, evento_id INTEGER)');
        $db->query('CREATE TABLE trifase_entregas_eventos (id INTEGER PRIMARY KEY, os_id INTEGER)');
        $permite = static fn (string $p): bool => $p === 'registrarEntrega';
        try {
            $_ENV['TRIFASE_UI_PILOTO_ENABLED'] = 'true';
            $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'true';
            $this->assertTrue(trifaseEntregaCancelamentoDisponivel($db, $permite));

            $_ENV['TRIFASE_UI_PILOTO_ENABLED'] = 'false';
            $this->assertFalse(trifaseEntregaCancelamentoDisponivel($db, $permite));

            $_ENV['TRIFASE_UI_PILOTO_ENABLED'] = 'true';
            $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'false';
            $this->assertFalse(trifaseEntregaCancelamentoDisponivel($db, $permite));

            $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'true';
            $this->assertFalse(trifaseEntregaCancelamentoDisponivel($db, static fn (string $p): bool => false));

            $semEventos = maposTestDatabase();
            $semEventos->query('CREATE TABLE trifase_entregas_estado (id INTEGER PRIMARY KEY, os_id INTEGER, evento_id INTEGER)');
            $this->assertFalse(trifaseEntregaCancelamentoDisponivel($semEventos, $permite));

            $semEstado = maposTestDatabase();
            $semEstado->query('CREATE TABLE trifase_entregas_eventos (id INTEGER PRIMARY KEY, os_id INTEGER)');
            $this->assertFalse(trifaseEntregaCancelamentoDisponivel($semEstado, $permite));
        } finally {
            $_ENV = $env;
        }
    }

    public function testTelaCanceladaSemDestinoMostraMensagemSemLink(): void
    {
        $html = $this->renderizar(['entregaCancelamentoDisponivel' => false]);
        $this->assertStringContainsString('O registro de entrega não está disponível nesta instalação.', $html);
        $this->assertStringNotContainsString('Registrar entrega do equipamento', $html);
        $this->assertStringNotContainsString('secao=entrega#piloto-entrega', $html);
    }

    public function testTelaCanceladaComDestinoMostraAtalho(): void
    {
        $html = $this->renderizar(['entregaCancelamentoDisponivel' => true]);
        $this->assertStringContainsString('Registrar entrega do equipamento', $html);
        $this->assertStringContainsString('secao=entrega#piloto-entrega', $html);
        $this->assertStringNotContainsString('O registro de entrega não está disponível', $html);
    }

    public function testComprovanteExistentePermanece(): void
    {
        $html = $this->renderizar([
            'entregaCancelamentoDisponivel' => false,
            'entregaCancelamento' => (object) ['id' => 9, 'entregue_em' => '2026-12-01', 'recebedor' => 'Cliente A'],
        ]);
        $this->assertStringContainsString('Abrir comprovante', $html);
        $this->assertStringContainsString('trifase_entregas/comprovante/1/9', $html);
        $this->assertStringNotContainsString('O registro de entrega não está disponível', $html);
    }

    private function renderizar(array $extra): string
    {
        $renderer = new class() {
            public object $security;
            public function __construct()
            {
                $this->security = new class() {
                    public function get_csrf_token_name(): string { return 'csrf'; }
                    public function get_csrf_hash(): string { return 'teste'; }
                };
            }
            public function renderizar(array $dados): string
            {
                extract($dados);
                ob_start();
                try {
                    include APPPATH . 'views/trifase/cancelamento.php';
                    return ob_get_contents();
                } finally {
                    ob_end_clean();
                }
            }
        };
        return $renderer->renderizar($extra + [
            'osCancelamento' => (object) ['idOs' => 1, 'status' => 'Cancelado'],
            'pedidoCancelamento' => (object) ['id' => 1, 'tipo' => 'confirmar'],
            'historicoCancelamento' => [], 'pecasCancelamento' => [], 'servicosCancelamento' => [],
            'financeiroCancelamento' => null, 'podeConfirmarCancelamento' => false, 'podePedirCancelamento' => false,
            'bloqueiosCancelamento' => [], 'erroCancelamento' => null, 'hashCancelamento' => 'hash',
            'hashTecnicoCancelamento' => 'tecnico', 'tecnicaCancelamento' => null,
            'clienteCancelamento' => 'Cliente A', 'entregaCancelamento' => null,
            'valoresCancelamento' => ['origem' => 'cliente', 'motivo' => '', 'conferencia' => ''],
        ]);
    }
}
