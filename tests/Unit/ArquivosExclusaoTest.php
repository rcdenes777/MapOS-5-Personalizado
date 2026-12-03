<?php

final class ArquivosExclusaoTest extends MaposTestCase
{
    private function executar(string $cenario): array
    {
        $raiz = dirname(__DIR__, 2);
        $processo = proc_open(
            [PHP_BINARY, $raiz . '/tests/Support/arquivos_exclusao.php', $raiz, $cenario],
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

    public function testSucessoRemoveArquivoEMetadado(): void
    {
        $r = $this->executar('sucesso');
        $this->assertFalse($r['existe']);
        $this->assertSame(1, $r['deletes']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
        $this->assertNotEmpty($r['sucesso']);
        $this->assertSame(0, $r['quarentena']);
    }

    public function testFalhaNoDeleteRestauraArquivo(): void
    {
        $r = $this->executar('delete-falha');
        $this->assertTrue($r['existe']);
        $this->assertSame(1, $r['deletes']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame(0, $r['quarentena']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }

    public function testArquivoCompartilhadoPreservaConteudo(): void
    {
        $r = $this->executar('shared');
        $this->assertTrue($r['existe']);
        $this->assertSame(1, $r['deletes']);
        $this->assertNotEmpty($r['sucesso']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }

    public function testCaminhoExternoNaoExclui(): void
    {
        $r = $this->executar('externo');
        $this->assertSame(0, $r['deletes']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame('externo preservado', $r['externo']);
    }

    public function testSymlinkNaoApagaAlvo(): void
    {
        $r = $this->executar('symlink');
        $this->assertSame(0, $r['deletes']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
        $this->assertTrue($r['symlink']);
    }

    public function testArquivoAusenteRemoveSoMetadado(): void
    {
        $r = $this->executar('ausente');
        $this->assertSame(1, $r['deletes']);
        $this->assertNotEmpty($r['sucesso']);
        $this->assertSame(0, $r['quarentena']);
    }

    public function testConsultaDeReferenciaQueFalhaPreservaArquivo(): void
    {
        $r = $this->executar('consulta-falha');
        $this->assertTrue($r['existe']);
        $this->assertSame(0, $r['deletes']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame(0, $r['quarentena']);
    }

    public function testFalhaNaRemocaoFinalMantemQuarentena(): void
    {
        $r = $this->executar('unlink-falha');
        $this->assertFalse($r['existe']);
        $this->assertSame(1, $r['deletes']);
        $this->assertSame(1, $r['quarentena']);
        $this->assertNotEmpty($r['sucesso']);
    }

    public function testRecuperaQuarentenaDeExecucaoInterrompida(): void
    {
        $r = $this->executar('quarentena-recuperacao');
        $this->assertFalse($r['existe']);
        $this->assertSame(1, $r['deletes']);
        $this->assertSame(0, $r['quarentena']);
        $this->assertNotEmpty($r['sucesso']);
    }

    public function testFalhaNoRenameParaQuarentenaPreservaRegistro(): void
    {
        $r = $this->executar('rename-falha');
        $this->assertTrue($r['existe']);
        $this->assertSame(0, $r['deletes']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame(0, $r['quarentena']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }

    public function testExcecaoNoDeleteRestauraArquivo(): void
    {
        $r = $this->executar('delete-excecao');
        $this->assertTrue($r['existe']);
        $this->assertSame(1, $r['deletes']);
        $this->assertNotEmpty($r['erro']);
        $this->assertSame(0, $r['quarentena']);
        $this->assertSame('vizinho preservado', $r['vizinho']);
    }
}
