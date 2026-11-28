<?php

/**
 * Lista de OS do cliente: as mesmas colunas servem a área autenticada e o link
 * agregado público. No agregado a lista é somente leitura (sem ações da sessão)
 * e o OS abre no endereço público, sem expor rotas do painel.
 */
final class PortalClienteListaTest extends MaposTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! function_exists('site_url')) {
            function site_url($uri = '')
            {
                return 'http://mapos.test/index.php/' . ltrim((string) $uri, '/');
            }
        }
        require_once APPPATH . 'helpers/conecte_helper.php';
    }

    public function testAgregadoPublicoNaoExpoeAcoesDaSessao(): void
    {
        $colunas = conecteColunasOs(false, true, true, 'http://mapos.test/index.php/publico_cliente/os/token/');
        $rotulos = array_column($colunas, 'label');

        $this->assertSame(['OS', 'Equipamento', 'Entrada', 'Entregue', 'Pagamento', 'Saldo a pagar', 'Status'], $rotulos);
    }

    public function testAgregadoPublicoApontaParaARotaPublica(): void
    {
        $colunas = conecteColunasOs(false, false, false, 'http://mapos.test/index.php/publico_cliente/os/token/');
        $html = (string) ($colunas[0]['render'])((object) ['idOs' => 13]);
        $this->assertStringContainsString('href="http://mapos.test/index.php/publico_cliente/os/token/13"', $html);
        $this->assertStringNotContainsString('mine/', $html);
    }

    public function testAreaAutenticadaMantemAcoesEImpressao(): void
    {
        $colunas = conecteColunasOs(true, false, false);
        $rotulos = array_column($colunas, 'label');

        $this->assertContains('Ações', $rotulos);
        $linkOs = (string) ($colunas[0]['render'])((object) ['idOs' => 7]);
        $this->assertStringContainsString('href="http://mapos.test/index.php/mine/visualizarOs/7"', $linkOs);
        $acoes = componenteConteudo(($colunas[array_key_last($colunas)]['render'])((object) ['idOs' => 7]));
        $this->assertStringContainsString('http://mapos.test/index.php/mine/visualizarOs/7', $acoes);
        $this->assertStringContainsString('http://mapos.test/index.php/mine/imprimirOs/7', $acoes);
    }
}
