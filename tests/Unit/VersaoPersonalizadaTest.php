<?php

require_once MAPOS_ROOT . '/scripts/release/release.php';

/**
 * Versão do MapOS 5 Personalizado (convenção própria `<base oficial>.<N>`): arquivo próprio, coerente com a
 * versão oficial de origem, registrada no changelog e exibida sem apagar a identificação da origem.
 */
final class VersaoPersonalizadaTest extends MaposTestCase
{
    public function testFormatoEBaseCoerenteComAVersaoOficialDeOrigem(): void
    {
        $versao = releaseLerVersao(MAPOS_ROOT);
        $base = releaseLerBase(MAPOS_ROOT);
        $dec = releaseDecompor($versao);

        $this->assertNotNull($dec, "A versão personalizada ({$versao}) deve ter o formato <base>.<N>.");
        $this->assertGreaterThanOrEqual(1, $dec[1]);
        $this->assertSame($base, $dec[0], "A base oficial mudou para {$base}: refaça a versão de propósito (php scripts/release/release.php preparar 1) "
            . 'em vez de herdar o N de outra base. Uma integração do upstream nunca deve passar despercebida.');
    }

    public function testVersaoOficialContinuaSendoDe5x(): void
    {
        $this->assertMatchesRegularExpression('/^5\.\d+\.\d+$/', releaseLerBase(MAPOS_ROOT));
    }

    public function testChangelogPersonalizadoTemAEntradaDaVersaoAtualSemSha(): void
    {
        $versao = releaseLerVersao(MAPOS_ROOT);
        $this->assertSame($versao, releaseTituloChangelog(MAPOS_ROOT), 'A entrada mais recente do changelog deve ser a versão instalada.');
        $secao = releaseSecaoChangelog(MAPOS_ROOT, $versao);
        $this->assertNotNull($secao);
        $this->assertSame(0, preg_match('/\b[0-9a-f]{40}\b/', $secao), 'O changelog não pode conter o SHA do próprio lançamento.');
    }

    public function testChangelogTemLinhaDoTempoPreVersionamentoSemNumeracaoRetroativa(): void
    {
        $c = (string) file_get_contents(MAPOS_ROOT . '/CHANGELOG-PERSONALIZADO.md');
        foreach (['tarefa-001-implantada', 'tarefa-002-implantada', 'tarefa-002-os-visualizacao-implantada', 'tarefa-001-1-implantada'] as $tag) {
            $this->assertStringContainsString($tag, $c);
        }
        $this->assertStringContainsString('sem numeração retroativa', $c);
        // Entradas numeradas: o primeiro lançamento é 5.2.2.1 e as seguintes são consecutivas (sem lacuna, sem repetição, sem
        // número anterior ao 5.2.2.1: nenhuma versão retroativa). Vale para 1, 2 ou mais entradas.
        preg_match_all('/^## \[(\d+\.\d+\.\d+)\.(\d+)\]/m', $c, $m, PREG_SET_ORDER);
        $this->assertNotEmpty($m, 'O changelog precisa ter ao menos a entrada do lançamento atual.');
        $porBase = [];
        foreach (array_reverse($m) as [$todo, $base, $n]) {
            $porBase[$base][] = (int) $n;
        }
        foreach ($porBase as $base => $ns) {
            $this->assertSame(range(1, count($ns)), $ns, "As entradas da base {$base} devem ser 1..N consecutivas (sem lacuna nem retroativo).");
        }
        $this->assertSame(releaseLerVersao(MAPOS_ROOT), $m[0][1] . '.' . $m[0][2], 'A entrada mais recente é a versão atual.');
    }

    public function testAtualizadorOficialNaoGravaOArquivoDaVersaoPersonalizada(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'libraries/Github_updater.php');
        $this->assertStringContainsString("app_version", $fonte, 'O atualizador oficial só conhece a versão oficial (app_version, em config.php).');
        $this->assertStringNotContainsString('versao_personalizada', $fonte);
        $this->assertFileExists(APPPATH . 'config/versao_personalizada.php');
        $this->assertSame(1, preg_match("/\\\$autoload\\['config'\\]\\s*=\\s*\\['versao_personalizada'\\]/", (string) file_get_contents(APPPATH . 'config/autoload.php')));
    }

    private function renderizar(string $view, object $contexto, array $dados = []): string
    {
        $render = function (array $__dados, string $__view): string {
            extract($__dados);
            ob_start();
            include APPPATH . 'views/' . $__view . '.php';

            return (string) ob_get_clean();
        };

        return $render->call($contexto, $dados, $view);
    }

    private function contexto(array $config): object
    {
        return new class($config) {
            public object $config;
            public object $load;

            public function __construct(array $itens)
            {
                $this->config = new class($itens) {
                    public function __construct(private array $itens)
                    {
                    }

                    public function item($nome)
                    {
                        return $this->itens[$nome] ?? null;
                    }
                };
                $this->load = new class() {
                    public function view($nome, $dados = [])
                    {
                    }
                };
            }
        };
    }

    public function testRodapeMostraAVersaoPersonalizadaEIdentificaABaseOficial(): void
    {
        require_once APPPATH . 'helpers/escape_helper.php';
        $html = $this->renderizar('tema/rodape', $this->contexto(['app_version' => '5.2.2', 'app_versao_personalizada' => '5.2.2.1']), ['configuration' => [], 'layout' => ['flash' => []]]);
        $this->assertStringContainsString('Versão: 5.2.2.1 (Personalizado; base oficial 5.2.2)', $html);
    }

    public function testRodapeSemVersaoPersonalizadaMostraAOficial(): void
    {
        require_once APPPATH . 'helpers/escape_helper.php';
        $html = $this->renderizar('tema/rodape', $this->contexto(['app_version' => '5.2.2']), ['configuration' => [], 'layout' => ['flash' => []]]);
        $this->assertStringContainsString('Versão: 5.2.2', $html);
        $this->assertStringNotContainsString('Personalizado', $html);
    }

    public function testRodapeEscapaAVersao(): void
    {
        require_once APPPATH . 'helpers/escape_helper.php';
        $html = $this->renderizar('tema/rodape', $this->contexto(['app_version' => '5.2.2', 'app_versao_personalizada' => '5<1']), ['configuration' => [], 'layout' => ['flash' => []]]);
        $this->assertStringContainsString('5&lt;1', $html);
        $this->assertStringNotContainsString('5<1', $html);
    }

    public function testTelaDeAtualizacaoSeparaPersonalizadoBaseOficialEReleaseConsultada(): void
    {
        require_once APPPATH . 'helpers/escape_helper.php';
        $release = ['versao' => '5.3.4', 'prerelease' => false, 'publicada_em' => '2026-11-01T00:00:00Z', 'notas' => '', 'tag' => 'v5.3.4'];
        $html = $this->renderizar('mapos/atualizacao', $this->contexto([]), ['versao_atual' => '5.2.2', 'versao_personalizada' => '5.2.2.1', 'release' => $release, 'erro' => null]);
        $this->assertStringContainsString('Versão instalada do MapOS 5 Personalizado: 5.2.2.1', $html);
        $this->assertStringContainsString('Base oficial de origem: Map-OS 5.2.2', $html);
        $this->assertStringContainsString('Versão oficial consultada (upstream) 5.3.4', $html);
        $this->assertStringContainsString('bloqueada no MapOS 5 Personalizado', $html);
        $this->assertStringNotContainsString('atualização disponível', mb_strtolower($html));
    }

    public function testTelaDeAtualizacaoSemVersaoPersonalizadaMantemORotuloAntigo(): void
    {
        require_once APPPATH . 'helpers/escape_helper.php';
        $html = $this->renderizar('mapos/atualizacao', $this->contexto([]), ['versao_atual' => '5.2.2', 'versao_personalizada' => '', 'release' => null, 'erro' => null]);
        $this->assertStringContainsString('Versão instalada: 5.2.2', $html);
        $this->assertStringNotContainsString('Personalizado: ', $html);
    }

    public function testControladorEMenuUsamAVersaoPersonalizadaComFallback(): void
    {
        $mc = (string) file_get_contents(APPPATH . 'core/MY_Controller.php');
        $this->assertStringContainsString("\$this->config->item('app_versao_personalizada') ?: \$this->config->item('app_version')", $mc);
    }
}
