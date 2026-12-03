<?php

/**
 * ACH-030A: validade administrativa do operador na API.
 *
 * O `logged_user()` real roda num processo próprio (tests/Support/operador_expiracao.php)
 * com token emitido pela Authorization_Token, SQLite sintético e seams mínimos
 * de framework — assim nenhum stub global vaza para os outros testes.
 */
final class ApiOperadorExpiracaoTest extends MaposTestCase
{
    private function executar(string $modo): array
    {
        $raiz = dirname(__DIR__, 2);
        $processo = proc_open(
            [PHP_BINARY, $raiz . '/tests/Support/operador_expiracao.php', $raiz, $modo],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tubos
        );
        $this->assertIsResource($processo);
        fclose($tubos[0]);
        $saida = (string) stream_get_contents($tubos[1]);
        $erro = (string) stream_get_contents($tubos[2]);
        fclose($tubos[1]);
        fclose($tubos[2]);

        $this->assertSame(0, proc_close($processo), 'Subprocesso falhou: ' . trim($erro));

        return json_decode(trim($saida), true, flags: JSON_THROW_ON_ERROR);
    }

    public function testContaVigenteAutentica(): void
    {
        $resultado = $this->executar('vigente');

        $this->assertTrue($resultado['aceito']);
        $this->assertSame(1, $resultado['usuario']);
        $this->assertSame(2, $resultado['level']);
        $this->assertFalse($resultado['alterou']);
        $this->assertFalse($resultado['revogou']);
    }

    public function testContaComDataVencidaRecusa403SemAlterarNemRevogar(): void
    {
        $resultado = $this->executar('vencida');

        $this->assertFalse($resultado['aceito']);
        $this->assertSame(403, $resultado['code']);
        $this->assertSame('Faça o login novamente!', $resultado['message']);
        $this->assertFalse($resultado['alterou'], 'A recusa não altera o usuário');
        $this->assertFalse($resultado['revogou'], 'A recusa não revoga a família');
    }

    public function testContaDesativadaContinuaNegada(): void
    {
        $resultado = $this->executar('desativada');

        $this->assertFalse($resultado['aceito']);
        $this->assertSame(403, $resultado['code']);
        $this->assertSame('Faça o login novamente!', $resultado['message']);
    }
}
