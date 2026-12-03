<?php

/**
 * ACH-030B: grupo desativado e exigência de 2FA sem cadastro nas fronteiras de
 * operador da API. O `logged_user()` real roda em processo próprio.
 */
final class ApiOperadorEstadoTest extends MaposTestCase
{
    private function executar(string $modo): array
    {
        $raiz = dirname(__DIR__, 2);
        $processo = proc_open(
            [PHP_BINARY, $raiz . '/tests/Support/operador_estado.php', $raiz, $modo],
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

    public function testGrupoAtivoSemExigenciaAutentica(): void
    {
        $resultado = $this->executar('ok');

        $this->assertTrue($resultado['aceito']);
        $this->assertSame(1, $resultado['usuario']);
        $this->assertFalse($resultado['alterou']);
        $this->assertFalse($resultado['revogou']);
    }

    public function testGrupoDesativadoRecusa403Generico(): void
    {
        $resultado = $this->executar('grupo-inativo');

        $this->assertFalse($resultado['aceito']);
        $this->assertSame(403, $resultado['code']);
        $this->assertSame('Faça o login novamente!', $resultado['message']);
        $this->assertFalse($resultado['alterou']);
        $this->assertFalse($resultado['revogou']);
    }

    public function testGrupoQueExige2faSemCadastroRecusaComContratoDeSetup(): void
    {
        $resultado = $this->executar('exige-2fa');

        $this->assertFalse($resultado['aceito']);
        $this->assertSame(403, $resultado['code']);
        $this->assertTrue($resultado['setup']);
        $this->assertStringContainsString('dois fatores', $resultado['message']);
        $this->assertFalse($resultado['alterou']);
    }

    public function testGrupoQueExige2faComCadastroAtivoAutentica(): void
    {
        $resultado = $this->executar('exige-2fa-ativado');

        $this->assertTrue($resultado['aceito']);
        $this->assertSame(1, $resultado['usuario']);
    }
}
