<?php

/**
 * ACH-017: a sessão web do cliente revalida existência e versão da credencial
 * no guard central. O guard roda em processo próprio (tests/Support/mine_guard.php),
 * com sessão e banco sintéticos e `redirect()` local — sem depender de stub de
 * outro teste do mesmo processo.
 */
final class MineSessaoCredencialTest extends MaposTestCase
{
    private function executar(string $cenario): array
    {
        $raiz = dirname(__DIR__, 2);
        $processo = proc_open(
            [PHP_BINARY, $raiz . '/tests/Support/mine_guard.php', $raiz, $cenario],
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

    public function testSessaoValidaContinuaAcessando(): void
    {
        $resultado = $this->executar('valida');

        $this->assertTrue($resultado['aceito']);
        $this->assertSame(1, $resultado['id']);
    }

    public function testVersaoDivergenteInvalidaSessao(): void
    {
        $resultado = $this->executar('versao-divergente');

        $this->assertFalse($resultado['aceito']);
        $this->assertSame('redirect:mine', $resultado['redirect']);
        $this->assertArrayNotHasKey('conectado', $resultado['sessao']);
        $this->assertArrayNotHasKey('cliente_id', $resultado['sessao']);
    }

    public function testClienteRemovidoInvalidaSessao(): void
    {
        $resultado = $this->executar('cliente-removido');

        $this->assertFalse($resultado['aceito']);
        $this->assertSame('redirect:mine', $resultado['redirect']);
        $this->assertArrayNotHasKey('cliente_id', $resultado['sessao']);
    }

    public function testSessaoAntigaSemVersaoExigeReautenticacao(): void
    {
        $resultado = $this->executar('sessao-sem-versao');

        $this->assertFalse($resultado['aceito'], 'Com a coluna presente, sessão sem versão pede reautenticação');
        $this->assertSame('redirect:mine', $resultado['redirect']);
    }

    public function testDbSemContratoNaoAutorizaCliente(): void
    {
        $resultado = $this->executar('db-incompleto');
        $this->assertFalse($resultado['aceito']);
        $this->assertTrue($resultado['erro_db']);
    }

    public function testClienteRemovidoSemColunaNaoAutoriza(): void
    {
        $resultado = $this->executar('sem-coluna-removido');
        $this->assertFalse($resultado['aceito']);
        $this->assertSame('redirect:mine', $resultado['redirect']);
    }

    public function testVersaoNulaNaoAutoriza(): void
    {
        $resultado = $this->executar('versao-nula');
        $this->assertFalse($resultado['aceito']);
        $this->assertSame('redirect:mine', $resultado['redirect']);
    }

    public function testLoginGuardaVersaoDaLinhaCujaSenhaFoiVerificada(): void
    {
        $raiz = dirname(__DIR__, 2);
        $processo = proc_open(
            [PHP_BINARY, $raiz . '/tests/Support/mine_login_versao.php', $raiz],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $tubos
        );
        $this->assertIsResource($processo);
        fclose($tubos[0]);
        $saida = (string) stream_get_contents($tubos[1]);
        $erro = (string) stream_get_contents($tubos[2]);
        fclose($tubos[1]);
        fclose($tubos[2]);
        $this->assertSame(0, proc_close($processo), $erro);
        $resultado = json_decode(trim($saida), true, flags: JSON_THROW_ON_ERROR);
        $this->assertTrue($resultado['ok']);
        $this->assertSame(3, $resultado['versao']);
        $this->assertSame(1, $resultado['leituras']);
    }

    public function testSemColunaDeVersaoMantemCompatibilidade(): void
    {
        $resultado = $this->executar('sem-coluna');

        $this->assertTrue($resultado['aceito'], 'Sem a coluna, o guard não pode inventar proteção');
        $this->assertSame(1, $resultado['id']);
    }
}
