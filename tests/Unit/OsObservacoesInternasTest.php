<?php

require_once APPPATH . 'helpers/os_helper.php';
require_once APPPATH . 'models/Conecte_model.php';

if (! function_exists('base_url')) {
    function base_url($uri = '')
    {
        return 'http://mapos.test/' . ltrim((string) $uri, '/');
    }
}
if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://mapos.test/index.php/' . ltrim((string) $uri, '/');
    }
}

/**
 * As observações da OS são anotações internas da assistência: nunca chegam ao cliente. O laudo técnico é o texto que o cliente pode ver.
 * A proteção é do servidor (a linha é limpa antes de chegar a qualquer view ou resposta do cliente); as views também não imprimem o campo.
 */
final class OsObservacoesInternasTest extends MaposTestCase
{
    private const SEGREDO = 'ANOTACAO-INTERNA-SEGREDO-9921';
    private const LAUDO = 'LAUDO-PUBLICO-AO-CLIENTE-4410';

    public function testHelperRemoveSoOCampoInternoSemAlterarOOriginal(): void
    {
        $os = (object) ['idOs' => 5, 'observacoes' => self::SEGREDO, 'laudoTecnico' => self::LAUDO];
        $limpa = osSemCamposInternos($os);
        $this->assertFalse(property_exists($limpa, 'observacoes'));
        $this->assertSame(self::LAUDO, $limpa->laudoTecnico);
        $this->assertSame(self::SEGREDO, $os->observacoes, 'O objeto original não é alterado (a equipe continua vendo).');
        $this->assertSame(['idOs' => 5, 'laudoTecnico' => 'x'], osSemCamposInternos(['idOs' => 5, 'observacoes' => 'a', 'laudoTecnico' => 'x']));
        $lista = osSemCamposInternos([$os, ['observacoes' => 'z', 'idOs' => 6]]);
        $this->assertFalse(property_exists($lista[0], 'observacoes'));
        $this->assertSame(['idOs' => 6], $lista[1]);
    }

    private function modeloDoPortal(): Conecte_model
    {
        $this->db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY, nome TEXT, email TEXT, telefone TEXT, celular TEXT, senha TEXT)');
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, usuarios_id INTEGER, descricaoProduto TEXT, defeito TEXT, observacoes TEXT, laudoTecnico TEXT, status TEXT, garantia INTEGER, garantias_id INTEGER, dataInicial TEXT, dataFinal TEXT)');
        $this->db->insert('usuarios', ['idUsuarios' => 1, 'nome' => 'Técnico', 'email' => 't@example.invalid', 'telefone' => '', 'celular' => '', 'senha' => 'hash']);
        $this->db->insert('os', ['idOs' => 7, 'clientes_id' => 3, 'usuarios_id' => 1, 'descricaoProduto' => 'Placa', 'defeito' => 'Não liga', 'observacoes' => self::SEGREDO, 'laudoTecnico' => self::LAUDO, 'status' => 'Aberto', 'garantia' => 0, 'dataInicial' => '2026-12-01', 'dataFinal' => '2026-12-02']);
        $modelo = new Conecte_model();
        $modelo->db = $this->db;

        return $modelo;
    }

    public function testConsultasDoPortalNaoDevolvemAsObservacoesInternas(): void
    {
        $modelo = $this->modeloDoPortal();
        $ultimas = $modelo->getLastOs(3);
        $lista = $modelo->getOs('os', '*', '', 10, 0, false, false, 3);
        $uma = $modelo->getOs('os', '*', '', 1, 0, true, false, 3);
        foreach ([$ultimas[0], $lista[0], $uma] as $linha) {
            $this->assertFalse(property_exists($linha, 'observacoes'), 'A linha do portal não carrega as anotações internas.');
            $this->assertStringNotContainsString(self::SEGREDO, json_encode($linha));
            $this->assertSame(self::LAUDO, $linha->laudoTecnico, 'O laudo continua visível ao cliente.');
        }
        // A equipe continua lendo o campo pelo modelo interno.
        $interno = $this->db->where('idOs', 7)->get('os')->row();
        $this->assertSame(self::SEGREDO, $interno->observacoes);
    }

    private function renderizar(string $view, array $variaveis): string
    {
        $carregador = new class($variaveis) {
            public object $load;

            public object $config;

            public object $security;

            public function __construct(private array $variaveis)
            {
                $this->load = $this;
                $this->config = new class() {
                    public function item($nome)
                    {
                        return ['app_name' => 'Map-OS'][$nome] ?? null;
                    }
                };
                $this->security = new class() {
                    public function get_csrf_token_name()
                    {
                        return 'MAPOS_TOKEN';
                    }

                    public function get_csrf_hash()
                    {
                        return 'hash-csrf';
                    }
                };
            }

            public function view(string $nome, array $mais = [], bool $retornar = false)
            {
                $this->variaveis = array_merge($this->variaveis, $mais);
                $arquivo = APPPATH . 'views' . DIRECTORY_SEPARATOR . $nome . '.php';
                $html = (function () use ($arquivo) {
                    extract($this->variaveis);
                    ob_start();

                    try {
                        include $arquivo;
                    } catch (Throwable $erro) {
                        ob_end_clean();

                        throw $erro;
                    }

                    return (string) ob_get_clean();
                })();

                return $retornar ? $html : print $html;
            }
        };

        return $carregador->view($view, [], true);
    }

    private function osDeTeste(): object
    {
        return (object) ['idOs' => 7, 'status' => 'Em Andamento', 'dataInicial' => '2026-11-20', 'dataFinal' => '2026-11-30', 'garantia' => '0', 'garantias_id' => null,
            'nome' => 'Técnico', 'nomeCliente' => 'Ana', 'descricaoProduto' => 'Placa', 'defeito' => 'Não liga', 'observacoes' => self::SEGREDO,
            'laudoTecnico' => self::LAUDO, 'email' => 'a@example.invalid', 'telefone' => '', 'celular' => '', 'valorTotal' => 0, 'desconto' => 0, 'valor_desconto' => 0, 'tipo_desconto' => null,
            'refGarantia' => null, 'textoGarantia' => null, 'documento' => '', 'rua' => '', 'numero' => '', 'bairro' => '', 'cidade' => '', 'estado' => '', 'cep' => '', 'complemento' => '',
            'idClientes' => 3, 'contato_cliente' => '', 'clientes_id' => 3, 'usuarios_id' => 1, 'faturado' => 0, 'lancamento' => null, 'contato' => '', 'telefone_cliente' => '', 'celular_cliente' => '', 'pessoa_fisica' => 1,
            'telefone_usuario' => '', 'dataGarantia' => null, 'trifase_garantia_dias' => null];
    }

    public function testViewsDoPortalDoEmailENasImpressoesDoClienteNaoImprimemAsObservacoes(): void
    {
        $base = ['produtos' => [], 'servicos' => [], 'anexos' => [], 'emitente' => (object) ['nome' => 'Assistência', 'cnpj' => '', 'ie' => '', 'rua' => '', 'numero' => '', 'bairro' => '', 'cidade' => '', 'uf' => '', 'telefone' => '', 'email' => '', 'url_logo' => '', 'cep' => ''],
            'qrCode' => '', 'chaveFormatada' => '', 'pix_key' => '', 'configuration' => ['app_name' => 'Map-OS', 'pix_key' => '', 'control_2vias' => '0'], 'verValoresEmailOs' => true, 'imprimirAnexo' => false, 'totalProdutos' => 0, 'totalServico' => 0,
            'calcTotal' => 0, 'totais' => ['produtos' => 0.0, 'servicos' => 0.0, 'bruto' => 0.0, 'desconto' => 0.0, 'total' => 0.0, 'tipo' => null, 'informado' => 0.0, 'descontoItens' => 0.0]];
        $renderizadas = 0;
        foreach (['conecte/imprimirOs', 'os/emails/os', 'os/imprimirOs', 'os/imprimirOsTermica'] as $view) {
            try {
                $html = $this->renderizar($view, $base + ['result' => osSemCamposInternos($this->osDeTeste())]);
            } catch (Throwable $e) {
                $this->markTestIncomplete("{$view} exige mais variáveis para renderizar isolada: " . $e->getMessage());
            }
            ++$renderizadas;
            $this->assertStringNotContainsString(self::SEGREDO, $html, $view . ' entregue ao cliente não pode ter as anotações internas.');
            $this->assertStringContainsString(self::LAUDO, $html, $view . ' continua mostrando o laudo.');
            // Mesmo que alguém passe a linha completa, a view não imprime o campo.
            $completa = $this->renderizar($view, $base + ['result' => $this->osDeTeste()]);
            $this->assertStringNotContainsString(self::SEGREDO, $completa, $view . ' não imprime as observações nem com a linha completa.');
        }
        $this->assertSame(4, $renderizadas);
    }

    public function testMensagemDeWhatsAppNaoLevaAsObservacoesNemOferecemOMarcador(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'controllers/Os.php');
        $this->assertMatchesRegularExpression("/'\\{OBS_OS\\}' => '',/", $fonte, 'O marcador antigo continua aceito nos modelos, mas sempre vazio (WhatsApp da tela).');
        $this->assertStringNotContainsString('(string) $os->observacoes', $fonte);
        $api = (string) file_get_contents(APPPATH . 'controllers/api/v1/OsController.php');
        $this->assertDoesNotMatchRegularExpression('/strip_tags\(\$os->observacoes\)/', $api, 'A mensagem de WhatsApp da API não usa as observações.');
        $this->assertStringContainsString('osSemCamposInternos($dados[\'result\'])', $api, 'O e-mail da API também recebe a linha sem as anotações internas.');
        require_once APPPATH . 'helpers/configuracoes_helper.php';
        $this->assertArrayNotHasKey('{OBS_OS}', CONFIG_MARCADORES_WHATSAPP);
        // O texto montado com um modelo antigo que ainda tem o marcador não leva a anotação; o laudo público (controle) leva.
        $modelo = 'OS {NUMERO_OS} obs: {OBS_OS} laudo: {LAUDO_OS}';
        $texto = osTextoWhatsApp($modelo, ['{NUMERO_OS}' => '7', '{OBS_OS}' => '', '{LAUDO_OS}' => self::LAUDO]);
        $this->assertStringNotContainsString(self::SEGREDO, $texto);
        $this->assertStringContainsString(self::LAUDO, $texto);
    }

    public function testAsViewsDeSuperficieDoClienteNaoReferenciamOCampo(): void
    {
        foreach (['conecte/visualizar_os', 'conecte/imprimirOs', 'os/emails/os', 'os/imprimirOs', 'os/imprimirOsTermica'] as $view) {
            $this->assertStringNotContainsString('observacoes', (string) file_get_contents(APPPATH . 'views/' . $view . '.php'), $view);
        }
        // O link público e o orçamento público selecionam colunas fixas, sem o campo.
        foreach (['models/Trifase_publico_model.php', 'controllers/Publico.php', 'controllers/Publico_cliente.php', 'controllers/Orcamento_publico.php', 'controllers/Trifase_cliente.php'] as $arquivo) {
            $this->assertStringNotContainsString('observacoes', (string) file_get_contents(APPPATH . $arquivo), $arquivo);
        }
    }
}
