<?php

/**
 * O ServicosController precisa carregar o helper da API sozinho: o autoload não
 * o inclui e o teste de 015 o pré-carregava, escondendo a falha.
 */
final class ApiServicosLoaderTest extends MaposTestCase
{
    public function testCarregaHelperDaApiEmProcessoIsolado(): void
    {
        $raiz = dirname(__DIR__, 2);
        $processo = proc_open(
            [PHP_BINARY, $raiz . '/tests/Support/servicos_loader.php', $raiz],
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
        $dados = json_decode(trim($saida), true, flags: JSON_THROW_ON_ERROR);

        $this->assertFalse($dados['antes'], 'O helper já vinha carregado: a prova não isola a carga');
        $this->assertContains('api_helper', $dados['carregados']);
        $this->assertContains('validation_helper', $dados['carregados']);
        $this->assertTrue($dados['preco'], 'precoMonetarioDaApi não existe após a carga');
        $this->assertTrue($dados['estoque'], 'estoqueInteiroDaApi não existe após a carga');
    }
}
