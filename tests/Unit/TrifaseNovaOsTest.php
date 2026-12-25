<?php

require_once APPPATH . 'controllers/Trifase_equipamentos.php';

if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://localhost/' . ltrim($uri, '/');
    }
}
if (! function_exists('base_url')) {
    function base_url($uri = '')
    {
        return 'http://localhost/' . ltrim($uri, '/');
    }
}
if (! function_exists('current_url')) {
    function current_url()
    {
        return 'http://localhost/os/adicionar';
    }
}

final class TrifaseNovaOsTest extends \PHPUnit\Framework\TestCase
{
    public function testCadastroRapidoSoApareceComPermissaoEFormulariosNaoSaoAninhados(): void
    {
        $sem = $this->formulario();
        $this->assertStringNotContainsString('data-nova-os-cliente', $sem);
        $this->assertStringNotContainsString('id="cliente-rapido"', $sem);
        $com = $this->formulario(['pode' => ['ver_os' => false, 'cadastrar_cliente' => true, 'identificar_equipamento' => true]]);
        $dom = $this->dom($com);
        $this->assertCount(1, $dom->query('//button[@data-nova-os-cliente and @type="button"]'));
        $this->assertCount(1, $dom->query('//dialog[@id="cliente-rapido"]'));
        $this->assertCount(0, $dom->query('//form//form'));
        $this->assertCount(2, $dom->query('//form'));
    }

    public function testSemPermissaoDeIdentificarNaoMostraBusca(): void
    {
        $html = $this->formulario(['pode' => ['ver_os' => false, 'cadastrar_cliente' => false, 'identificar_equipamento' => false]]);
        $this->assertStringNotContainsString('data-identificacao', $html);
        $this->assertStringContainsString('Descrição do produto ou serviço', $html);
    }

    public function testConsultaUsaClienteEscolhidoETermoSemCriarOs(): void
    {
        $c = $this->consulta(['vOs', 'aOs'], ['cliente_id' => '7', 'term' => ' SELO ']);
        $c->unidadesCliente();
        $this->assertSame([[7, 'SELO']], $c->equipamentos->consultas);
        $this->assertSame(200, $c->output->status);
        $this->assertSame(5, json_decode($c->output->conteudo, true)[0]['id']);
        $this->assertSame(3, json_decode($c->output->conteudo, true)[0]['modelo_id'], 'O aparelho informa o cadastro geral a que pertence.');
    }

    public function testClienteInvalidoNaoConsultaTodasAsUnidades(): void
    {
        foreach (['', '0', '-1', 'texto', ['7']] as $id) {
            $c = $this->consulta(['vOs', 'aOs'], ['cliente_id' => $id]);
            $c->unidadesCliente();
            $this->assertSame([], $c->equipamentos->consultas);
            $this->assertSame('[]', $c->output->conteudo);
        }
    }

    public function testConsultaExigePermissoesDeLerECriarOs(): void
    {
        foreach ([[], ['vOs'], ['aOs']] as $permissoes) {
            $c = $this->consulta($permissoes, ['cliente_id' => '7']);
            try {
                $c->unidadesCliente();
                $this->fail('Consulta deveria ser recusada.');
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('permissão', $e->getMessage());
                $this->assertSame([], $c->equipamentos->consultas);
            }
        }
    }

    public function testFormularioComIdentificacaoIndisponivelMantemDescricaoECamposIndependentes(): void
    {
        $html = $this->formulario([
            'os' => (object) ['idOs' => 42, 'status' => 'Em Andamento', 'nomeCliente' => 'Cliente'],
            'valores' => array_replace(osValoresDoFormulario(null, null), ['descricaoProduto' => 'Descrição original', 'defeito' => 'Não liga']),
            'identificacaoIndisponivel' => true,
            'equipamentoDoFormulario' => null,
        ]);
        $dom = $this->dom($html);
        $this->assertStringContainsString('Identificação indisponível', $html);
        $this->assertStringContainsString('não pôde ser lida', $html);
        $this->assertSame('Descrição original', $dom->query('//textarea[@name="descricaoProduto"]')->item(0)->textContent);
        $this->assertSame('Não liga', $dom->query('//textarea[@name="defeito"]')->item(0)->textContent);
        $this->assertCount(1, $dom->query('//*[@data-equipamento-descricao and not(@hidden)]'));
        $this->assertCount(0, $dom->query('//textarea[@name="observacoes" and @required]'), 'Laudo e observações técnicas são opcionais.');
        $this->assertCount(0, $dom->query('//script'));
    }

    private function consulta(array $permissoes, array $query): object
    {
        return new class($permissoes, $query) extends Trifase_equipamentos {
            public object $input;
            public object $output;
            public object $equipamentos;
            public object $permission;
            public object $session;

            public function __construct(array $permissoes, array $query)
            {
                $this->permission = new class($permissoes) {
                    public function __construct(private array $permissoes)
                    {
                    }
                    public function checkPermission($ignorado, $permissao)
                    {
                        return in_array($permissao, $this->permissoes, true);
                    }
                };
                $this->session = new class() {
                    public function userdata($campo)
                    {
                        return null;
                    }
                };
                $this->input = new class($query) {
                    public function __construct(private array $query)
                    {
                    }
                    public function get($campo)
                    {
                        return $this->query[$campo] ?? null;
                    }
                    public function method($upper = false)
                    {
                        return $upper ? 'GET' : 'get';
                    }
                };
                $this->output = new class() {
                    public int $status = 0;
                    public string $conteudo = '';
                    public function set_status_header($status)
                    {
                        $this->status = $status;
                        return $this;
                    }
                    public function set_content_type(...$args)
                    {
                        return $this;
                    }
                    public function set_output($conteudo)
                    {
                        $this->conteudo = $conteudo;
                        return $this;
                    }
                };
                $this->equipamentos = new class() {
                    public array $consultas = [];
                    public function unidades($cliente, $termo)
                    {
                        $this->consultas[] = [$cliente, $termo];
                        return [(object) ['id' => 5, 'modelo_id' => 3, 'marca' => 'LG', 'modelo' => 'INV', 'selo' => 'T-5', 'serie' => '', 'imei' => '']];
                    }
                };
            }
        };
    }

    private function formulario(array $opcoes = []): string
    {
        $dados = array_replace([
            'os' => null, 'valores' => osValoresDoFormulario(null, null), 'erros' => [], 'formatados' => [],
            'pode' => ['ver_os' => false, 'cadastrar_cliente' => false, 'identificar_equipamento' => true],
        ], $opcoes);
        $v = new class($dados) {
            public object $security;
            public object $load;
            public function __construct(private array $dados)
            {
                $this->load = $this;
                $this->security = new class() {
                    public function get_csrf_token_name()
                    {
                        return 'MAPOS_CSRF';
                    }
                    public function get_csrf_hash()
                    {
                        return 'teste';
                    }
                };
            }
            public function view($nome, array $mais = [], $retornar = false)
            {
                $variaveis = array_merge($this->dados, $mais);
                $html = (function () use ($nome, $variaveis) {
                    extract($variaveis);
                    ob_start();
                    include APPPATH . 'views/' . $nome . '.php';

                    return (string) ob_get_clean();
                })();
                if ($retornar) {
                    return $html;
                }
                echo $html;
            }
        };
        ob_start();
        try {
            $v->view('os/formulario');
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    private function dom(string $html): DOMXPath
    {
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        return new DOMXPath($dom);
    }
}
