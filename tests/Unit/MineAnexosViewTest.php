<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://mapos.test/index.php/' . ltrim((string) $uri, '/');
    }
}
if (! function_exists('base_url')) {
    function base_url($uri = '')
    {
        return 'http://mapos.test/' . ltrim((string) $uri, '/');
    }
}

final class MineAnexosViewTest extends \PHPUnit\Framework\TestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLookupRecusaClienteErradoENaoPublicado(): void
    {
        require_once APPPATH . 'controllers/Mine.php';
        self::assertTrue(method_exists(Mine::class, 'videoanexo'), 'A rota de vídeo deve existir.');
        session_id('mine-test');
        $mine = new class() extends Mine {
            public $session;
            public $db;
            public $load;
            public $os_model;
            public $anexos_cliente;
            public function __construct()
            {
            }
        };
        $mine->session = new class() {
            public bool $logged = true;
            public function userdata($key)
            {
                return $key === 'conectado' ? $this->logged : 1;
            }
        };
        $mine->db = new class() {
            private string $table = '';
            public function field_exists($field, $table)
            {
                return true;
            }
            public function select($fields)
            {
                return $this;
            }
            public function limit($limit)
            {
                return $this;
            }
            public function where($key, $value)
            {
                return $this;
            }
            public function get($table, $limit = null)
            {
                $this->table = $table;
                return $this;
            }
            public function row()
            {
                return $this->table === 'clientes'
                    ? (object) ['idClientes' => 1, 'token_versao' => 1]
                    : (object) ['idAnexos' => 8, 'os_id' => 10];
            }
        };
        $mine->load = new class() {
            public function model(...$args)
            {
            } public function helper(...$args)
            {
            }
        };
        $mine->os_model = new class() {
            public int $customer = 2;
            public function getById($id)
            {
                return (object) ['idClientes' => $this->customer];
            }
        };
        $mine->anexos_cliente = new class() {
            public bool $published = false;
            public function anexoPublicado($os, $id)
            {
                return $this->published ? (object) ['idAnexos' => $id, 'os_id' => $os] : null;
            }
        };
        foreach (['wrong-customer', 'unpublished'] as $case) {
            $mine->os_model->customer = $case === 'wrong-customer' ? 2 : 1;
            $mine->anexos_cliente->published = $case === 'wrong-customer';
            $lookup = new ReflectionMethod(Mine::class, 'anexoDoCliente');
            self::assertNull($lookup->invoke($mine, 8), $case);
        }
        $mine->anexos_cliente->published = true;
        self::assertEquals((object) ['idAnexos' => 8, 'os_id' => 10], $lookup->invoke($mine, 8));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testVideoAbrePlayerComDownloadSeparado(): void
    {
        $raiz = sys_get_temp_dir() . '/mine-video-' . bin2hex(random_bytes(6));
        mkdir($raiz . '/anexos/teste', 0700, true);
        copy(MAPOS_ROOT . '/tests/fixtures/trifase/video.mp4', $raiz . '/anexos/teste/video.mp4');
        $_ENV['STORAGE_PATH'] = $raiz;
        try {
            $view = new class() {
                public object $load;
                public function __construct()
                {
                    $this->load = $this;
                }
                public function view(string $nome, array $dados = []): void
                {
                    extract($dados);
                    include APPPATH . 'views/' . $nome . '.php';
                }
            };
            ob_start();
            $view->view('conecte/partes/anexos', ['anexos' => [(object) ['idAnexos' => 8, 'anexo' => 'video.mp4', 'path' => 'anexos/teste', 'thumb' => '']]]);
            $html = (string) ob_get_clean();
            self::assertStringContainsString('data-trifase-video', $html);
            self::assertStringContainsString('mine/videoanexo/8"', $html);
            self::assertStringContainsString('data-trifase-download="http://mapos.test/index.php/mine/downloadanexo/8"', $html);
        } finally {
            unlink($raiz . '/anexos/teste/video.mp4');
            rmdir($raiz . '/anexos/teste');
            rmdir($raiz . '/anexos');
            rmdir($raiz);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testImagemSemMiniaturaAbrePreviaComDownloadSeparado(): void
    {
        $raiz = sys_get_temp_dir() . '/mine-view-' . bin2hex(random_bytes(6));
        mkdir($raiz . '/anexos/teste', 0700, true);
        file_put_contents($raiz . '/anexos/teste/foto.png', 'fixture');
        $_ENV['STORAGE_PATH'] = $raiz;
        try {
            $view = new class() {
                public object $load;
                public function __construct()
                {
                    $this->load = $this;
                }
                public function view(string $nome, array $dados = []): void
                {
                    extract($dados);
                    include APPPATH . 'views/' . $nome . '.php';
                }
            };
            ob_start();
            $view->view('conecte/partes/anexos', ['anexos' => [(object) ['idAnexos' => 7, 'anexo' => 'foto.png', 'path' => 'anexos/teste', 'thumb' => '']]]);
            $html = (string) ob_get_clean();
            self::assertStringContainsString('data-trifase-imagem', $html);
            self::assertStringContainsString('src="http://mapos.test/index.php/mine/anexo/7"', $html);
            self::assertStringContainsString('data-trifase-download="http://mapos.test/index.php/mine/downloadanexo/7"', $html);
        } finally {
            unlink($raiz . '/anexos/teste/foto.png');
            rmdir($raiz . '/anexos/teste');
            rmdir($raiz . '/anexos');
            rmdir($raiz);
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testImagemAbrePreviaComDownloadSeparado(): void
    {
        $raiz = sys_get_temp_dir() . '/mine-view-' . bin2hex(random_bytes(6));
        mkdir($raiz . '/anexos/teste/thumbs', 0700, true);
        file_put_contents($raiz . '/anexos/teste/foto.png', 'fixture');
        file_put_contents($raiz . '/anexos/teste/thumbs/foto.png', 'fixture');
        $_ENV['STORAGE_PATH'] = $raiz;
        try {
            $view = new class() {
                public object $load;
                public function __construct()
                {
                    $this->load = $this;
                }
                public function view(string $nome, array $dados = []): void
                {
                    extract($dados);
                    include APPPATH . 'views/' . $nome . '.php';
                }
            };
            ob_start();
            $view->view('conecte/partes/anexos', ['anexos' => [(object) ['idAnexos' => 7, 'anexo' => 'foto.png', 'path' => 'anexos/teste', 'thumb' => 'foto.png']]]);
            $html = (string) ob_get_clean();
            self::assertStringContainsString('data-trifase-imagem', $html);
            self::assertStringContainsString('mine/anexo/7"', $html);
            self::assertStringContainsString('data-trifase-download="http://mapos.test/index.php/mine/downloadanexo/7"', $html);
        } finally {
            unlink($raiz . '/anexos/teste/thumbs/foto.png');
            unlink($raiz . '/anexos/teste/foto.png');
            rmdir($raiz . '/anexos/teste/thumbs');
            rmdir($raiz . '/anexos/teste');
            rmdir($raiz . '/anexos');
            rmdir($raiz);
        }
    }
}
