<?php

final class ArquivosConsistenciaTest extends MaposTestCase
{
    private function executar(string $cenario): array
    {
        $raiz = dirname(__DIR__, 2);
        $processo = proc_open(
            [PHP_BINARY, $raiz . '/tests/Support/arquivos_consistencia.php', $raiz, $cenario],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tubos
        );
        $this->assertIsResource($processo);
        fclose($tubos[0]);
        $saida = stream_get_contents($tubos[1]);
        $erro = stream_get_contents($tubos[2]);
        fclose($tubos[1]);
        fclose($tubos[2]);
        $this->assertSame(0, proc_close($processo), (string) $erro);

        return json_decode(trim((string) $saida), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testFalhaComprovadaDoInsertRemoveSomenteNovoArquivo(): void
    {
        $r = $this->executar('falha');
        $this->assertFalse($r['existe']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
        $this->assertTrue($r['db_debug']);
    }

    public function testResultadoAmbiguoPreservaArquivo(): void
    {
        $r = $this->executar('incerto');
        $this->assertTrue($r['existe']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }

    public function testArquivoReferenciadoNaoEApagado(): void
    {
        $r = $this->executar('referenciado');
        $this->assertTrue($r['existe']);
        $this->assertNotEmpty($r['erro']);
    }

    public function testFalhaNaConsultaDeReferenciasPreservaArquivo(): void
    {
        $r = $this->executar('consulta-falha');
        $this->assertTrue($r['existe']);
        $this->assertNotEmpty($r['erro']);
        $this->assertTrue($r['db_debug']);
    }

    public function testFalhaDeCompensacaoEInformada(): void
    {
        $r = $this->executar('compensacao-falha');
        $this->assertTrue($r['existe']);
        $this->assertStringContainsString('não foi possível remover', $r['erro']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }

    public function testLinkSimbolicoNaoEApagado(): void
    {
        $r = $this->executar('symlink');
        $this->assertTrue($r['existe']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }

    public function testCaminhoExternoNaoEApagado(): void
    {
        $r = $this->executar('externo');
        $this->assertSame('externo preservado', $r['externo']);
        $this->assertNotEmpty($r['erro']);
    }

    public function testArquivoSubstituidoNaoEApagado(): void
    {
        $r = $this->executar('substituido');
        $this->assertTrue($r['existe']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }

    public function testSucessoPreservaArquivo(): void
    {
        $r = $this->executar('sucesso');
        $this->assertTrue($r['existe']);
        $this->assertTrue($r['metadata_consistente']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }
}
