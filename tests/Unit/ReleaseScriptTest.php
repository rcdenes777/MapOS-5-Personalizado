<?php

require_once MAPOS_ROOT . '/scripts/release/release.php';

/** scripts/release/release.php: prepara a versão e confere as igualdades de um lançamento (sem Git, em diretório temporário). */
final class ReleaseScriptTest extends MaposTestCase
{
    private string $raiz;
    private const SHA = 'a4ffca6d6b351528d06144edd87739d31963b4d4';

    protected function setUp(): void
    {
        parent::setUp();
        $this->raiz = sys_get_temp_dir() . '/release-' . bin2hex(random_bytes(4));
        mkdir($this->raiz . '/application/config', 0777, true);
        file_put_contents($this->raiz . '/application/config/config.php', "<?php\n\$config['app_version'] = '5.2.2';\n");
        file_put_contents($this->raiz . '/application/config/versao_personalizada.php', "<?php\n\$config['app_versao_personalizada'] = '5.2.2.1';\n");
        file_put_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md', "# Changelog\n\n## [Não lançado]\n\n## [5.2.2.1] - 2026-12-26\n\n### Adicionado\n- x\n");
        file_put_contents($this->raiz . '/codigo.txt', self::SHA . "\n");
        file_put_contents($this->raiz . '/release-git.txt', self::SHA . "\n");
    }

    protected function tearDown(): void
    {
        shell_exec('rm -rf ' . escapeshellarg($this->raiz));
        parent::tearDown();
    }

    private function conferir(array $troca = []): array
    {
        return releaseConferir($troca + ['raiz' => $this->raiz, 'tag' => 'v5.2.2.1', 'tag_sha' => self::SHA, 'sha' => self::SHA,
            'codigo' => $this->raiz . '/codigo.txt', 'release' => $this->raiz . '/release-git.txt']);
    }

    public function testConferenciaCompletaPassa(): void
    {
        [$ok, $linhas] = $this->conferir();
        $this->assertTrue($ok, implode("\n", $linhas));
        $this->assertCount(13, $linhas);
    }

    public function testTagDiferenteDaVersaoInstaladaFalha(): void
    {
        [$ok, $linhas] = $this->conferir(['tag' => 'v5.2.2.2']);
        $this->assertFalse($ok);
        $this->assertStringContainsString('FALHA versão instalada (5.2.2.1) = tag', implode("\n", $linhas));
    }

    public function testTagSemPrefixoVFalha(): void
    {
        [$ok] = $this->conferir(['tag' => '5.2.2.1']);
        $this->assertFalse($ok);
    }

    public function testShaDaTagDiferenteDoImplantadoFalha(): void
    {
        [$ok, $linhas] = $this->conferir(['tag_sha' => str_repeat('b', 40)]);
        $this->assertFalse($ok);
        $this->assertStringContainsString('commit apontado pela tag', implode("\n", $linhas));
    }

    public function testMarcadorDiferenteDoImplantadoFalha(): void
    {
        file_put_contents($this->raiz . '/release-git.txt', "bc1f3d339c32ece3ccc0cf9fc36bad7d77db38bd\n");
        [$ok, $linhas] = $this->conferir();
        $this->assertFalse($ok);
        $this->assertStringContainsString('release-git.txt', implode("\n", $linhas));
    }

    public function testShaAbreviadoNaoEhAceito(): void
    {
        [$ok] = $this->conferir(['sha' => 'a4ffca6d', 'tag_sha' => 'a4ffca6d']);
        $this->assertFalse($ok);
    }

    public function testChangelogDesatualizadoFalha(): void
    {
        file_put_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md', "# C\n\n## [Não lançado]\n\n## [5.2.2.0] - x\n");
        [$ok, $linhas] = $this->conferir();
        $this->assertFalse($ok);
        $this->assertStringContainsString('título mais recente do changelog', implode("\n", $linhas));
    }

    public function testSHaNaEntradaDoChangelogEhAutorreferenciaEFalha(): void
    {
        file_put_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md', "# C\n\n## [Não lançado]\n\n## [5.2.2.1] - x\n- commit " . self::SHA . "\n");
        [$ok, $linhas] = $this->conferir();
        $this->assertFalse($ok);
        $this->assertStringContainsString('sem autorreferência', implode("\n", $linhas));
    }

    public function testBaseDaVersaoDiferenteDaOficialFalha(): void
    {
        file_put_contents($this->raiz . '/application/config/config.php', "<?php\n\$config['app_version'] = '5.3.4';\n");
        [$ok, $linhas] = $this->conferir();
        $this->assertFalse($ok);
        $this->assertStringContainsString('versão oficial de origem (5.3.4)', implode("\n", $linhas));
    }

    public function testPrepararExigeOProximoNumeroEGravaVersaoEChangelog(): void
    {
        $this->assertSame('5.2.2.2', releasePreparar($this->raiz, 2));
        $this->assertSame('5.2.2.2', releaseLerVersao($this->raiz));
        $this->assertSame('5.2.2.2', releaseTituloChangelog($this->raiz));
        $this->assertStringContainsString('## [5.2.2.1] - 2026-12-26', (string) file_get_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md'));
    }

    public function testPrepararRecusaPularOuRepetirNumero(): void
    {
        foreach ([1, 3, 0] as $n) {
            try {
                releasePreparar($this->raiz, $n);
                $this->fail("N={$n} deveria ser recusado");
            } catch (RuntimeException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $this->assertSame('5.2.2.1', releaseLerVersao($this->raiz), 'Nada foi gravado nas recusas.');
    }

    public function testPrepararComBaseNovaReiniciaEmUm(): void
    {
        file_put_contents($this->raiz . '/application/config/config.php', "<?php\n\$config['app_version'] = '5.3.4';\n");
        $this->expectException(RuntimeException::class);
        releasePreparar($this->raiz, 2);
    }

    public function testPrepararComBaseNovaAceitaNumeroUm(): void
    {
        file_put_contents($this->raiz . '/application/config/config.php', "<?php\n\$config['app_version'] = '5.3.4';\n");
        $this->assertSame('5.3.4.1', releasePreparar($this->raiz, 1));
    }

    public function testManifestoTemOsCamposObrigatoriosESemChangelogSha(): void
    {
        $m = releaseManifesto($this->dadosManifesto());
        foreach (['5.2.2.1', self::SHA, '20261225020000', '79 s', 'pos-a4ffca6d', 'smoke 307/200/200', 'Recuperação', '--so-verificar', 'alterou o schema'] as $trecho) {
            $this->assertStringContainsString($trecho, $m);
        }
        $this->assertStringContainsString('esta implantação não alterou o schema', releaseManifesto(['houve_migration' => '0'] + $this->dadosManifesto()));
    }

    private function dadosManifesto(array $troca = []): array
    {
        return $troca + ['raiz' => $this->raiz, 'tag' => 'v5.2.2.1', 'sha' => self::SHA, 'migration' => '20261225020000', 'data' => '26/12/2026',
            'indisponibilidade' => '79 s', 'backup_antes' => 'mapos-v5-2026-12-25.tar.gpg', 'backup_depois' => 'mapos-v5-2026-12-26-pos-a4ffca6d.tar.gpg',
            'houve_migration' => '1', 'verificacoes' => ['smoke 307/200/200']];
    }

    public function testManifestoRecusaCamposVaziosOuInvalidos(): void
    {
        foreach ([['sha' => 'abc'], ['tag' => 'v9.9.9.9'], ['migration' => '2026'], ['indisponibilidade' => ' '], ['backup_antes' => ''], ['data' => ''], ['verificacoes' => []]] as $troca) {
            try {
                releaseManifesto($troca + $this->dadosManifesto());
                $this->fail('deveria recusar ' . json_encode($troca));
            } catch (RuntimeException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function testSegundoLancamentoMantemOPrimeiroEOsTestesDeChangelogContinuamValidos(): void
    {
        $this->assertSame('5.2.2.2', releasePreparar($this->raiz, 2));
        $c = (string) file_get_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md');
        preg_match_all('/^## \[(\d+\.\d+\.\d+)\.(\d+)\]/m', $c, $m, PREG_SET_ORDER);
        $this->assertSame(['5.2.2.2', '5.2.2.1'], array_map(fn ($x) => $x[1] . '.' . $x[2], $m), 'As duas entradas legítimas convivem, a mais nova primeiro.');
        $this->assertSame('5.2.2.2', releaseTituloChangelog($this->raiz), 'O título mais recente é o do segundo lançamento.');
    }

    public function testPrepararRecusaVersaoPersonalizadaOuBaseMalformada(): void
    {
        file_put_contents($this->raiz . '/application/config/versao_personalizada.php', "<?php\n\$config['app_versao_personalizada'] = 'abc';\n");
        try {
            releasePreparar($this->raiz, 1);
            $this->fail('versão personalizada inválida deve ser recusada, não tratada como reinício');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('não está no formato', $e->getMessage());
        }
        file_put_contents($this->raiz . '/application/config/versao_personalizada.php', "<?php\n\$config['app_versao_personalizada'] = '5.2.2.1';\n");
        file_put_contents($this->raiz . '/application/config/config.php', "<?php\n\$config['app_version'] = 'beta';\n");
        $this->expectException(RuntimeException::class);
        releasePreparar($this->raiz, 2);
    }

    public function testPrepararNaoDeixaEstadoParcialSeOChangelogEstiverInvalido(): void
    {
        file_put_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md', "# C\n\n(sem a seção Não lançado)\n");
        try {
            releasePreparar($this->raiz, 2);
            $this->fail('deveria recusar');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Não lançado', $e->getMessage());
        }
        $this->assertSame('5.2.2.1', releaseLerVersao($this->raiz), 'Nada foi gravado.');
    }

    public function testManifestoRecusaHouveMigrationInvalidoEVerificacaoEmBranco(): void
    {
        foreach ([['houve_migration' => 'talvez'], ['houve_migration' => ''], ['houve_migration' => '2'], ['verificacoes' => ['ok', '  ']]] as $troca) {
            try {
                releaseManifesto($troca + $this->dadosManifesto());
                $this->fail('deveria recusar ' . json_encode($troca));
            } catch (RuntimeException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function testFalhaRealNaGravacaoDoChangelogRestauraAVersaoEConfere(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('Como root a permissão de arquivo não bloqueia a escrita.');
        }
        $changelog = $this->raiz . '/CHANGELOG-PERSONALIZADO.md';
        $antes = (string) file_get_contents($changelog);
        chmod($changelog, 0444); // a 1ª gravação (versão) funciona; a 2ª (changelog) falha de verdade
        try {
            releasePreparar($this->raiz, 2);
            $this->fail('a gravação do changelog deveria falhar');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('restaurados ao estado anterior e conferidos', $e->getMessage());
        } finally {
            chmod($changelog, 0644);
        }
        $this->assertSame('5.2.2.1', releaseLerVersao($this->raiz), 'A versão voltou ao valor anterior.');
        $this->assertSame($antes, (string) file_get_contents($changelog));
    }

    public function testFecharSubstituiEmPreparacaoPelaDataEConferirReprovaSemData(): void
    {
        file_put_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md', "# C\n\n## [Não lançado]\n\n## [5.2.2.1] - em preparação\n\n- x\n");
        [$ok, $linhas] = $this->conferir();
        $this->assertFalse($ok, 'em preparação não pode ser conferido como lançado');
        $this->assertStringContainsString('tem a data do lançamento', implode("\n", $linhas));
        $this->assertSame('5.2.2.1 - 2026-12-26', releaseFechar($this->raiz, '2026-12-26'));
        [$ok, $linhas] = $this->conferir();
        $this->assertTrue($ok, implode("\n", $linhas));
        $this->expectException(RuntimeException::class); // fechar de novo: a entrada não está mais em preparação
        releaseFechar($this->raiz, '2026-12-27');
    }

    public function testFecharComFalhaRealDeGravacaoRestauraEConfere(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('Como root a permissão de arquivo não bloqueia a escrita.');
        }
        $c = $this->raiz . '/CHANGELOG-PERSONALIZADO.md';
        file_put_contents($c, "# C\n\n## [Não lançado]\n\n## [5.2.2.1] - em preparação\n");
        $antes = (string) file_get_contents($c);
        chmod($c, 0444);
        try {
            releaseFechar($this->raiz, '2026-12-26');
            $this->fail('a gravação deveria falhar');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('restaurado e conferido', $e->getMessage());
        } finally {
            chmod($c, 0644);
        }
        $this->assertSame($antes, (string) file_get_contents($c));
    }

    public function testFecharRecusaDataInvalida(): void
    {
        file_put_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md', "# C\n\n## [Não lançado]\n\n## [5.2.2.1] - em preparação\n");
        foreach (['2026-13-01', '2026-02-30', '26/12/2026', '', 'amanhã', '2026-12-26 10:00'] as $d) {
            try {
                releaseFechar($this->raiz, $d);
                $this->fail("data '{$d}' deveria ser recusada");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('Data inválida', $e->getMessage());
            }
        }
        $this->assertStringContainsString('em preparação', (string) file_get_contents($this->raiz . '/CHANGELOG-PERSONALIZADO.md'), 'nada foi gravado');
    }

    public function testCliRecusaNLixo(): void
    {
        $php = PHP_BINARY;
        $s = escapeshellarg(MAPOS_ROOT . '/scripts/release/release.php');
        $r = escapeshellarg($this->raiz);
        foreach (['2abc', '-1', '0', '', '2.5'] as $n) {
            exec("{$php} {$s} preparar " . escapeshellarg($n) . " --raiz {$r} 2>&1", $saida, $codigo);
            $this->assertSame(2, $codigo, "N '{$n}' deveria ser recusado: " . implode(' ', $saida));
            $saida = [];
        }
        $this->assertSame('5.2.2.1', releaseLerVersao($this->raiz));
    }

    public function testCliPrepararEConferirFuncionamComoProcesso(): void
    {
        $php = PHP_BINARY;
        $s = escapeshellarg(MAPOS_ROOT . '/scripts/release/release.php');
        $r = escapeshellarg($this->raiz);
        exec("{$php} {$s} conferir --raiz {$r} --tag v5.2.2.1 --tag-sha " . self::SHA . ' --sha ' . self::SHA . " --codigo {$r}/codigo.txt --release {$r}/release-git.txt 2>&1", $saida, $codigo);
        $this->assertSame(0, $codigo, implode("\n", $saida));
        exec("{$php} {$s} conferir --raiz {$r} --tag v9.9.9.9 --tag-sha " . self::SHA . ' --sha ' . self::SHA . " --codigo {$r}/codigo.txt --release {$r}/release-git.txt 2>&1", $saida2, $codigo2);
        $this->assertSame(1, $codigo2);
        exec("{$php} {$s} preparar 5 --raiz {$r} 2>&1", $saida3, $codigo3);
        $this->assertSame(1, $codigo3, 'N que pula o consecutivo é recusado.');
    }
}
