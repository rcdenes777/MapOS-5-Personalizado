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

    public function testDetalhePublicoOferecePreviaVideoEDownloadSeparado(): void
    {
        $view = new class() {
            public object $load;
            public function __construct()
            {
                $this->load = $this;
            }
            public function view(string $nome, array $dados = []): void
            {
                extract($dados);
                include APPPATH . 'views/' . $nome . '.php';
            }
        };
        ob_start();
        try {
            $view->view('trifase/cliente-publico', [
                'cliente' => (object) ['nomeCliente' => 'Cliente'],
                'ordens' => [(object) ['idOs' => 13, 'descricaoProduto' => 'TV', 'status' => 'Aberto']],
                'financeiro' => null, 'financeiroDisponivel' => false, 'total' => 1, 'filtro' => '', 'detalhe' => true,
                'basePublica' => '/', 'urlPortal' => '/portal', 'urlOs' => '/os/', 'noncePublico' => 'nonce',
                'anexos' => [
                    ['nome' => 'Anexo #7', 'miniatura' => '/miniatura/13/7', 'imagem' => '/imagem/13/7', 'url' => '/anexo/13/7', 'video' => null, 'extensao' => 'PNG'],
                    ['nome' => 'Anexo #8', 'miniatura' => null, 'imagem' => null, 'url' => '/anexo/13/8', 'video' => '/video/13/8', 'extensao' => 'MP4'],
                ],
            ]);
            $html = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $this->assertStringContainsString('href="/imagem/13/7" data-trifase-imagem', $html);
        $this->assertStringContainsString('data-trifase-download="/anexo/13/7"', $html);
        $this->assertStringContainsString('src="/miniatura/13/7"', $html);
        $this->assertStringContainsString('href="/video/13/8" data-trifase-video', $html);
        $this->assertStringContainsString('href="/anexo/13/8"', $html);
        $this->assertStringContainsString('id="trifase-galeria"', $html);
        $this->assertStringContainsString('id="trifase-video"', $html);
    }

    public function testColunaEquipamentoPermiteTabelaDensa(): void
    {
        $colunas = conecteColunasOs(true, true, true);
        $this->assertStringContainsString('min-w-32', $colunas[1]['class']);
        $this->assertStringContainsString('[overflow-wrap:anywhere]', $colunas[1]['class']);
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
