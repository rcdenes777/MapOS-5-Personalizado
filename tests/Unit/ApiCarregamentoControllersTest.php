<?php

/**
 * Robustez de carregamento dos controllers de API: dois controllers no mesmo
 * processo precisam poder requerer as bibliotecas comuns sem redefinir classes
 * (ServicosController usava `require` simples e derrubava o processo com
 * "Cannot redeclare class Format" quando outro controller já tinha carregado o
 * REST_Controller).
 *
 * O caso é fatal, então roda em subprocesso descartável: mesmo código real,
 * sem simular a falha.
 */
final class ApiCarregamentoControllersTest extends MaposTestCase
{
    public function testDoisControllersDeApiCarregamNoMesmoProcesso(): void
    {
        $roteiro = sys_get_temp_dir() . '/mapos-carrega-api-' . bin2hex(random_bytes(6)) . '.php';
        $bootstrap = realpath(__DIR__ . '/../bootstrap.php');
        $codigo = '<?php' . PHP_EOL
            . 'require ' . var_export($bootstrap, true) . ';' . PHP_EOL
            . 'require_once APPPATH . \'controllers/api/v1/OsController.php\';' . PHP_EOL
            . 'require_once APPPATH . \'controllers/api/v1/ServicosController.php\';' . PHP_EOL
            . 'echo (class_exists(\'OsController\') && class_exists(\'ServicosController\') ? \'ok\' : \'faltando\'), PHP_EOL;' . PHP_EOL;
        file_put_contents($roteiro, $codigo);

        $saidaArquivo = sys_get_temp_dir() . '/mapos-saida-' . bin2hex(random_bytes(6)) . '.log';
        $erroArquivo = sys_get_temp_dir() . '/mapos-erro-' . bin2hex(random_bytes(6)) . '.log';
        file_put_contents($saidaArquivo, '');
        file_put_contents($erroArquivo, '');

        try {
            $processo = proc_open(
                [PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=-1', $roteiro],
                [1 => ['file', $saidaArquivo, 'w'], 2 => ['file', $erroArquivo, 'w']],
                $tubos
            );
            $this->assertIsResource($processo, 'Não foi possível iniciar o subprocesso.');
            $codigoSaida = proc_close($processo);
            $saida = (string) file_get_contents($saidaArquivo);
            $erro = (string) file_get_contents($erroArquivo);
        } finally {
            @unlink($roteiro);
            @unlink($saidaArquivo);
            @unlink($erroArquivo);
        }

        $this->assertSame(0, $codigoSaida, 'O processo morreu ao carregar os dois controllers. Saída de erro: ' . trim($erro));
        $this->assertStringContainsString('ok', $saida);
        $this->assertStringNotContainsString('Cannot redeclare', $erro . $saida);
    }
}
