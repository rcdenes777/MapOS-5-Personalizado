<?php

/**
 * Controllers e helpers são incluídos antes de CI_Model existir: exigir um model no topo
 * (require_once) causa fatal "Class CI_Model not found" em execução real, e o bootstrap do PHPUnit
 * mascara isso. Models devem ser carregados por $this->load->model() dentro do método.
 */
final class CarregamentoDeModelosTest extends MaposTestCase
{
    public function testControllersEHelpersNaoExigemModelsNoTopo(): void
    {
        $achados = [];
        foreach (['controllers', 'helpers'] as $pasta) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . $pasta, FilesystemIterator::SKIP_DOTS)) as $arquivo) {
                if ($arquivo->getExtension() !== 'php') {
                    continue;
                }
                foreach (file($arquivo->getPathname(), FILE_IGNORE_NEW_LINES) as $n => $linha) {
                    if (preg_match("/^(require|include)(_once)?\\b.*['\"].*models\\//", $linha)) {
                        $achados[] = $pasta . '/' . $arquivo->getFilename() . ':' . ($n + 1);
                    }
                }
            }
        }
        $this->assertSame([], $achados, 'Use $this->load->model() dentro do método, não require no topo.');
    }
}
