<?php

if (is_file(APPPATH . 'libraries/Portal_cliente_sessao.php')) {
    require_once APPPATH . 'libraries/Portal_cliente_sessao.php';
}

final class PortalClienteSessaoTest extends \PHPUnit\Framework\TestCase
{
    public function testDuracaoLimitadaAUmaHoraEChavesDistintasNaoAceitamCookie(): void
    {
        $primeiro = new Portal_cliente_sessao(str_repeat('chave-de-teste-', 4));
        $outro = new Portal_cliente_sessao(str_repeat('outra-chave-teste-', 4));
        $cookie = $primeiro->emitir(3, str_repeat('a', 64), 10000, 1000);
        $this->assertSame(4600, $primeiro->verificar($cookie, 4599)['exp']);
        $this->assertNull($primeiro->verificar($cookie, 4600));
        $this->assertNull($outro->verificar($cookie, 1001));
        $this->assertNotSame($cookie, $primeiro->emitir(3, str_repeat('a', 64), 10000, 1000));
    }

    public function testAssinaturaRejeitaAlteracaoEExpiracao(): void
    {
        $this->assertTrue(class_exists('Portal_cliente_sessao'));
        $assinador = new Portal_cliente_sessao(str_repeat('chave-de-teste-', 4));
        $hash = hash('sha256', 'token-ficticio');
        $cookie = $assinador->emitir(7, $hash, 1200, 1000);
        $this->assertSame(['cliente_id' => 7, 'token_hash' => $hash, 'exp' => 1200], $assinador->verificar($cookie, 1001));
        $this->assertNull($assinador->verificar($cookie . 'a', 1001));
        $this->assertNull($assinador->verificar($cookie, 1200));
    }
}
