<?php

require_once APPPATH . 'helpers/trifase_publico_helper.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_entrega_helper.php';
require_once APPPATH . 'helpers/trifase_orcamento_helper.php';
require_once APPPATH . 'helpers/trifase_atendimento_helper.php';
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';

if (! function_exists('site_url')) {
    function site_url(string $uri = ''): string
    {
        return 'http://mapos.test/index.php/' . ltrim($uri, '/');
    }
}

if (! function_exists('base_url')) {
    function base_url(string $uri = ''): string
    {
        return 'http://mapos.test/' . ltrim($uri, '/');
    }
}

final class TrifaseOsViewTest extends \PHPUnit\Framework\TestCase
{
    public function testRespostaNoAndamentoSemExporFinanceiroAoTecnico(): void
    {
        $html = $this->renderizar(false, false, false, ['tipo' => 'aprovar', 'criado_em' => '2026-11-04 14:27:00', 'atual' => true]);
        $this->assertStringContainsString('Aprovado pelo cliente', $html);
        $this->assertStringContainsString('04/11/2026 às 14:27', $html);
        $this->assertStringNotContainsString('R$', $html);
        $this->assertStringNotContainsString('Resposta de uma versão indisponível', $html);
        $recusa = $this->renderizar(false, false, false, ['tipo' => 'recusar', 'criado_em' => '2026-11-04 14:28:00', 'atual' => false]);
        $this->assertStringContainsString('Recusado pelo cliente', $recusa);
        $this->assertStringContainsString('Resposta de uma versão indisponível', $recusa);
    }

    public function testPerfilSemFinanceiroNaoRecebeValoresMesmoComResumoFornecido(): void
    {
        $html = $this->renderizar(false);
        $this->assertStringNotContainsString('R$', $html);
        $this->assertStringNotContainsString('piloto-financeiro', $html);
        $this->assertStringNotContainsString('Registrar recebimento', $html);
        $this->assertStringContainsString('Fusível', $html);
        $this->assertStringContainsString('Defeito relatado', $html);
    }

    public function testResumoMostraSubtotalSemCobrancasOuRecebimentos(): void
    {
        $html = $this->renderizar(true);
        $this->assertStringContainsString('Subtotal das peças', $html);
        $this->assertStringContainsString('R$ 500,00', $html);
        $this->assertStringNotContainsString('R$ 200,00', $html);
        $this->assertStringNotContainsString('R$ 300,00', $html);
        $this->assertStringNotContainsString('Parcialmente pago', $html);
        $this->assertStringNotContainsString('Registrar recebimento', $html);
        $this->assertStringNotContainsString('Registrar cobrança', $html);
        $this->assertStringContainsString('Finalizado', $html);
    }

    public function testSeteBlocosNaOrdemDoPrototipoAprovado(): void
    {
        $html = $this->renderizar(true, false, true);
        $titulos = ['1. Identificação do equipamento', '2. Recepção do equipamento', '3. Situação e prazos', '4. Análise técnica', '5. Peças e serviços', '6. Orçamento e resposta do cliente'];
        $posicoes = array_map(static fn ($t) => strpos($html, '>' . $t . '</h2>'), $titulos);
        $this->assertNotContains(false, $posicoes, 'Todos os blocos existem.');
        $ordenadas = $posicoes;
        sort($ordenadas);
        $this->assertSame($ordenadas, $posicoes, 'Os blocos aparecem na ordem do protótipo.');
        $this->assertStringContainsString('Ordem de serviço #001', $html);
        $this->assertStringContainsString('Entrada: 02/11/2026', $html);
        $this->assertStringNotContainsString('?secao=historico#os-secoes', $html, 'Não há mais abas por seção.');
        $this->assertStringNotContainsString('Equipamento e atendimento', $html);
    }

    public function testLinkPublicoNaoEBlocoDaPaginaEFicaNoPainelDaBarra(): void
    {
        $sem = $this->renderizar(true, false);
        $this->assertStringNotContainsString('7. Link público', $sem);
        $this->assertStringNotContainsString('id="os-link"', $sem);
        $html = $this->renderizar(true, false, false, null, 'anexos', ['pilotoForcarPublico' => true]);
        $this->assertStringNotContainsString('7. Link público', $html, 'Não há mais um bloco 7: o link é gerenciado só pela barra.');
        $this->assertSame(0, preg_match('#<section[^>]*id="os-link"#', $html));
        $this->assertStringContainsString('<dialog id="os-dlg-link"', $html);
        $this->assertStringContainsString('data-modal-abrir="os-dlg-link"', $html);
        $this->assertStringContainsString('Gerar link público', $html);
        $this->assertSame(1, substr_count($html, 'Gerar link público'), 'Um único controle para gerar o link, sem duplicação.');
    }

    public function testRecepcaoTemEditarRecepcaoLocalComTodosOsCampos(): void
    {
        $equip = (object) ['equipamento_id' => 5, 'marca' => 'Samsung', 'modelo' => 'DB92', 'selo' => '0077', 'serie' => '', 'imei' => '', 'tipo' => '', 'itens_recebidos' => 'Display', 'estado_entrada' => '', 'correcao_versao' => 3, 'referencia' => null];
        $html = $this->renderizar(true, false, true, null, 'anexos', ['os' => $this->os(['defeito' => 'Não liga']), 'pilotoEquipamento' => $equip, 'pode' => ['editar' => true, 'editar_tecnico' => true, 'ver_cliente' => false, 'ver_financeiro' => true]]);
        $this->assertStringContainsString('Editar recepção', $html);
        $this->assertSame(1, preg_match('#<form id="editar-recepcao" class="os-ref-local" method="post" action="[^"]*os/salvarRecepcao" novalidate hidden data-os-acao="recepcao">#', $html));
        foreach (['name="selo"', 'name="serie"', 'name="itens_recebidos"', 'name="estado_entrada"', 'name="defeito"', 'name="versao" value="3"'] as $campo) {
            $this->assertStringContainsString($campo, $html, $campo);
        }
        $this->assertStringNotContainsString('name="imei"', $html, 'IMEI não é aplicável a este tipo.');
        $this->assertStringContainsString('name="base_defeito"', $html, 'O formulário leva a impressão do defeito mostrado (edição simultânea).');
        $this->assertStringContainsString('name="base_ident"', $html);
        $leitura = $this->renderizar(true, false, false, null, 'anexos', ['pilotoEquipamento' => $equip]);
        $this->assertStringNotContainsString('Editar recepção', $leitura);
        $this->assertStringNotContainsString('os/salvarRecepcao', $leitura);
    }

    public function testItensTemAlterarLocalComQuantidadeEValorSoParaQuemVeValores(): void
    {
        $peca = (object) ['idProdutos_os' => 9, 'descricao' => 'Fusível 10A', 'quantidade' => 2, 'preco' => '3.50', 'subTotal' => '7.00', 'desconto' => 0, 'tipo_desconto' => null];
        $servico = (object) ['idServicos_os' => 4, 'nome' => 'Diagnóstico', 'quantidade' => '1.5', 'preco' => '50.00', 'subTotal' => '75.00', 'desconto' => 0, 'tipo_desconto' => null];
        $html = $this->renderizar(true, false, true, null, 'anexos', ['produtos' => [$peca], 'servicos' => [$servico], 'totais' => ['produtos' => 7.0, 'servicos' => 75.0],
            'pode' => ['editar' => true, 'editar_tecnico' => true, 'ver_financeiro' => true, 'ver_cliente' => true]]);
        $this->assertStringContainsString('data-ref-abrir="alterar-produto-9"', $html);
        $this->assertStringContainsString('data-ref-abrir="alterar-servico-4"', $html);
        $this->assertSame(1, preg_match('#<form id="alterar-produto-9" class="os-ref-local" method="post" action="[^"]*os/alterarProduto" novalidate hidden data-os-acao="alteraritem">#', $html));
        $this->assertSame(1, preg_match('#<form id="alterar-servico-4" class="os-ref-local" method="post" action="[^"]*os/alterarServico"#', $html));
        $this->assertStringContainsString('name="base_item" value="' . osBaseDoItem($peca) . '"', $html);
        $this->assertStringContainsString('value="3,50"', $html, 'o valor vem preenchido no formato do campo');
        $this->assertSame(1, preg_match('#<form id="alterar-produto-9".*?name="preco".*?</form>#s', $html), 'o formulário de alteração da peça tem o campo de valor');
        $semValores = $this->renderizar(true, false, true, null, 'anexos', ['produtos' => [$peca], 'servicos' => [], 'totais' => ['produtos' => 7.0, 'servicos' => 0.0],
            'pode' => ['editar' => true, 'editar_tecnico' => true, 'ver_financeiro' => false, 'ver_cliente' => true]]);
        $this->assertStringContainsString('name="quantidade"', $semValores);
        $this->assertStringNotContainsString('name="preco"', $semValores, 'quem não vê valores não recebe o campo de valor');
        $leitura = $this->renderizar(true, false, false, null, 'anexos', ['produtos' => [$peca], 'servicos' => [], 'totais' => ['produtos' => 7.0, 'servicos' => 0.0],
            'pode' => ['editar' => false, 'editar_tecnico' => false, 'ver_financeiro' => true, 'ver_cliente' => true]]);
        $this->assertStringNotContainsString('os/alterarProduto', $leitura);
    }

    public function testBarraFixaTemExatamenteSeisAcoesComIconeETexto(): void
    {
        $html = $this->renderizar(true, false, true, null, 'anexos', ['pilotoEntrega' => $this->entrega()]);
        $this->assertStringContainsString('Entregue', $html);
        $this->assertSame(1, preg_match('#<nav class="os-ref-barra" aria-label="Ações da OS">(.*?)</nav>#s', $html, $barra));
        preg_match_all('#<(?:a|button)\b[^>]*>\s*(<svg.*?</svg>)\s*<span>([^<]+)</span>#s', $barra[1], $itens);
        $this->assertSame(['Editar OS', 'Anexos', 'Orçamento', 'Link público', 'Entrega', 'Histórico'], $itens[2], 'Seis ações, nesta ordem, cada uma com ícone e texto.');
        $this->assertCount(6, $itens[1]);
        $this->assertStringContainsString('href="http://mapos.test/index.php/os/editar/1"', $barra[1]);
        $this->assertStringContainsString('data-modal-abrir="os-dlg-anexos"', $barra[1]);
        $this->assertStringContainsString('data-modal-abrir="os-dlg-entrega"', $barra[1]);
        $this->assertStringContainsString('data-modal-abrir="os-dlg-historico"', $barra[1]);
        $this->assertStringContainsString('data-modal-abrir="os-dlg-orcamento"', $barra[1]);
        $this->assertStringNotContainsString('<footer', $html, 'A barra fixa não é um rodapé convencional.');
    }

    public function testBarraMantemSeisAcoesMesmoSemPermissaoOuModulo(): void
    {
        $html = $this->renderizar(false, true, false);
        preg_match('#<nav class="os-ref-barra".*?</nav>#s', $html, $barra);
        preg_match_all('#<span>([^<]+)</span>#', $barra[0], $rotulos);
        $this->assertSame(['Editar OS', 'Anexos', 'Orçamento', 'Link público', 'Entrega', 'Histórico'], $rotulos[1]);
        $this->assertSame(3, substr_count($barra[0], 'disabled aria-disabled="true"'), 'Editar OS, Orçamento e Link público indisponíveis ficam desativados, com o motivo.');
        $this->assertStringContainsString('title="Sem permissão para editar esta OS"', $barra[0]);
        $this->assertStringContainsString('title="Orçamento disponível para perfis com acesso ao financeiro"', $barra[0]);
    }

    public function testLinksAntigosPorSecaoAbremAJanelaCorrespondente(): void
    {
        foreach (['entrega' => 'os-dlg-entrega', 'historico' => 'os-dlg-historico'] as $secao => $janela) {
            $html = $this->renderizar(true, false, false, null, $secao, ['pilotoEntrega' => $this->entrega()]);
            $this->assertStringContainsString('data-abrir="' . $janela . '"', $html, $secao);
            $this->assertStringContainsString('<dialog id="' . $janela . '"', $html);
        }
        $this->assertStringContainsString('data-abrir=""', $this->renderizar(true, false));
    }

    public function testControlesDeAdicionarFicamNoProprioBlocoEFormulariosComecamFechados(): void
    {
        $html = $this->renderizar(true, false, true, null, 'anexos', ['pode' => ['editar' => true, 'editar_tecnico' => true, 'ver_cliente' => false, 'ver_financeiro' => true]]);
        foreach (['Adicionar fotografia', 'Adicionar laudo técnico', 'Adicionar observação técnica', 'Adicionar peça', 'Adicionar serviço'] as $rotulo) {
            $this->assertStringContainsString($rotulo, $html, $rotulo);
        }
        $this->assertSame(2, preg_match_all('#class="os-ref-local" hidden#', $html), 'Peça e serviço abrem no bloco, fechados.');
        $this->assertSame(2, preg_match_all('#<form id="analise-(laudo|observacoes)" class="os-ref-local" method="post" action="[^"]*os/salvarAnalise" novalidate hidden data-os-acao="analise">#', $html));
        $this->assertSame(1, preg_match_all('#data-os-parte="pilotoanalise(laudo|observacoes)"#', $html) > 1 ? 1 : 0, 'Cada campo da análise tem seu próprio trecho.');
        $this->assertGreaterThan(strpos($html, '4. Análise técnica'), strpos($html, 'Adicionar laudo técnico'));
        $this->assertLessThan(strpos($html, '5. Peças e serviços'), strpos($html, 'Adicionar observação técnica'));
        $this->assertGreaterThan(strpos($html, '2. Recepção do equipamento'), strpos($html, 'Adicionar fotografia'));
        $this->assertLessThan(strpos($html, '3. Situação e prazos'), strpos($html, 'Adicionar fotografia'));
    }

    public function testAnaliseSeparaLaudoPublicoDeObservacaoInternaECadaCampoTemSeuControle(): void
    {
        $html = $this->renderizar(true, false, true, null, 'anexos', ['os' => $this->os(['laudoTecnico' => 'Laudo <b>aberto</b>', 'observacoes' => 'Medi 3,3 V']), 'pode' => ['editar' => true, 'editar_tecnico' => true, 'ver_cliente' => false, 'ver_financeiro' => true]]);
        $this->assertMatchesRegularExpression('#<h3>\s*Laudo técnico\s*<span[^>]*><span[^>]*></span>Público</span>\s*</h3>#', preg_replace('/\s+/', ' ', $html));
        $this->assertMatchesRegularExpression('#<h3>\s*Observações técnicas\s*<span[^>]*><span[^>]*></span>Internas</span>\s*</h3>#', preg_replace('/\s+/', ' ', $html));
        $this->assertStringContainsString('Editar laudo técnico', $html);
        $this->assertStringContainsString('Editar observação técnica', $html);
        $this->assertStringContainsString('name="campo" value="laudo"', $html);
        $this->assertStringContainsString('name="campo" value="observacoes"', $html);
        $this->assertStringContainsString('Nunca é enviado ao cliente', $html);
        $vazio = $this->renderizar(true, false, true, null, 'anexos', ['pode' => ['editar' => true, 'editar_tecnico' => true, 'ver_cliente' => false, 'ver_financeiro' => true]]);
        $this->assertStringContainsString('Adicionar laudo técnico', $vazio);
        $this->assertSame(2, substr_count($vazio, 'Nenhum registro.'));
        $leitura = $this->renderizar(true, false, false);
        $this->assertStringNotContainsString('salvarAnalise', $leitura, 'Sem permissão de edição técnica não há formulário.');
        $this->assertStringNotContainsString('Adicionar laudo técnico', $leitura);
    }

    public function testFormulariosCompartilhadosTemIdsUnicosEEnviamAMesmaOs(): void
    {
        $html = $this->renderizar(true, false, true);
        $this->assertStringContainsString('id="piloto-produto-nome"', $html);
        $this->assertStringContainsString('id="piloto-servico-nome"', $html);
        $this->assertStringContainsString('name="idOs" value="1"', $html);
        $this->assertStringContainsString('os/adicionarProduto', $html);
        $this->assertStringContainsString('os/adicionarServico', $html);
        preg_match_all('/\sid="([^"]+)"/', $html, $ids);
        $this->assertSame($ids[1], array_values(array_unique($ids[1])), 'Dois formulários não podem compartilhar IDs de campos.');
    }

    public function testSemFinanceiroNaoExibeFormularioComPrecosMesmoSeEditavel(): void
    {
        $html = $this->renderizar(false, false, true);
        $this->assertStringContainsString('os/adicionarProduto', $html);
        $this->assertStringContainsString('os/adicionarServico', $html);
        $this->assertStringNotContainsString('name="preco"', $html);
        $this->assertStringNotContainsString('name="descontoItem"', $html);
        $this->assertStringNotContainsString('R$', $html);
    }

    public function testPilotoIntegraImagensHistoricasSeparadasDosAnexosNovos(): void
    {
        $extras = ['anexosOrigem' => ['origem_id' => 7, 'anexos' => [(object) ['idAnexos' => 77, 'nome' => 'historico.jpg', 'imagem' => true, 'tem_miniatura' => true, 'data_origem' => '2026-11-01']]]];
        $html = $this->renderizar(false, extras: $extras);
        $this->assertStringContainsString('Imagens da OS de origem — histórico', $html);
        $this->assertStringContainsString('os/anexo/77/thumb', $html);
        $this->assertStringNotContainsString('anexo-publico-77', $html);
    }

    public function testOsProtegidaNaoOfereceMutacaoDeItens(): void
    {
        $html = $this->renderizar(true, true);
        $this->assertStringNotContainsString('os/adicionarProduto', $html);
        $this->assertStringNotContainsString('data-modal-abrir="excluir-produto"', $html);
    }

    public function testIdentificacaoIndisponivelExibeAlertaSemOferecerReidentificacaoNemJsonBruto(): void
    {
        $env = $_ENV;
        $_ENV['TRIFASE_EQUIPAMENTOS_ENABLED'] = 'true';
        try {
            $html = $this->renderizar(false, false, false, null, 'anexos', [
                'pilotoEquipamento' => null,
                'pilotoIdentificacaoIndisponivel' => true,
                'pilotoPodeIdentificar' => true,
                'pilotoPodeCorrigirEquipamento' => true,
                'pilotoCorrecoesEquipamento' => [
                    (object) ['id' => 4, 'os_id' => 1, 'usuario_id' => 5, 'antes' => '{"selo":"","marca":null}', 'depois' => '{"selo":"0"}', 'motivo' => 'ausencia null vazio zero', 'criado_em' => '2026-11-21 10:00:00', 'operacao' => 'd', 'payload_hash' => 'd'],
                    (object) ['id' => 3, 'os_id' => 1, 'usuario_id' => 2, 'antes' => '{"selo":"a"}', 'depois' => '{"selo":"0041"}', 'motivo' => 'correcao legivel', 'criado_em' => '2026-11-20 10:00:00', 'operacao' => 'a', 'payload_hash' => 'a'],
                    (object) ['id' => 2, 'os_id' => 1, 'usuario_id' => 3, 'antes' => '{}', 'depois' => '{"selo":["x"]}', 'motivo' => 'correcao recente', 'criado_em' => '2026-11-19 10:00:00', 'operacao' => 'b', 'payload_hash' => 'b'],
                    (object) ['id' => 1, 'os_id' => 1, 'usuario_id' => 4, 'antes' => '{"selo":"antigo"}', 'depois' => '{malformed', 'motivo' => 'registro antigo', 'criado_em' => '2026-11-10 09:00:00', 'operacao' => 'c', 'payload_hash' => 'c'],
                ],
            ]);
        } finally {
            $_ENV = $env;
        }

        $this->assertStringContainsString('Identificação indisponível', $html);
        $this->assertStringContainsString('não pôde ser lida', $html);
        $this->assertStringNotContainsString('Sem unidade identificada', $html);
        $this->assertStringNotContainsString('trifase_equipamentos/vincular/1', $html);
        $this->assertStringNotContainsString('trifase_equipamentos/corrigir/1', $html);
        $this->assertStringNotContainsString('{malformed', $html);
        $this->assertStringNotContainsString('selo&quot;:[&quot;x&quot;]', $html);
        $this->assertSame(2, substr_count($html, 'Registro de correção não interpretável'));
        $this->assertStringContainsString('Motivo: correcao recente', $html);
        $this->assertStringContainsString('Motivo: registro antigo', $html);
        $this->assertStringContainsString('Antes: a', $html);
        $this->assertStringContainsString('Depois: 0041', $html);
        $this->assertStringContainsString('Motivo: correcao legivel', $html);
        $this->assertStringContainsString('Antes: Vazio', $html);
        $this->assertStringContainsString('Depois: 0', $html);
        $this->assertStringContainsString('Antes: Não informado', $html);
        $this->assertStringContainsString('Depois: Não registrado', $html);
    }

    private function entrega(): object
    {
        return (object) ['id' => 9, 'entregue_em' => '2026-11-25 00:00:00', 'registrado_em' => '2026-11-25 10:00:00', 'recebedor' => 'Cliente', 'terceiro' => 0];
    }

    private function os(array $extras = []): object
    {
        return (object) ($extras + ['idOs' => 1, 'clientes_id' => 1, 'nomeCliente' => '<script>teste</script>', 'nome' => 'Técnico', 'dataInicial' => '2026-11-02', 'dataFinal' => '2026-11-06', 'descricaoProduto' => 'Placa inverter', 'defeito' => 'Não liga', 'observacoes' => '', 'laudoTecnico' => '', 'status' => 'Finalizado', 'faturado' => 0, 'celular_cliente' => '', 'telefone_cliente' => '', 'garantia' => 90]);
    }

    private function renderizar(bool $financeiro, bool $formalizada = true, bool $editavel = false, ?array $resposta = null, string $secao = 'anexos', array $extras = []): string
    {
        $env = $_ENV;
        $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = 'false';
        $publico = (bool) ($extras['pilotoForcarPublico'] ?? false);
        unset($extras['pilotoForcarPublico']);
        $_ENV['TRIFASE_PUBLICO_ENABLED'] = $publico ? 'true' : 'false';
        $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'true';
        $_ENV['TRIFASE_ORCAMENTOS_ENABLED'] = 'true';
        $v = new class($financeiro, $publico) {
            public object $load;
            public object $permission;
            public object $session;
            public object $security;
            public object $db;
            private array $dados = [];

            public function __construct(bool $financeiro, bool $editarOs)
            {
                $this->load = $this;
                $this->permission = new class($financeiro, $editarOs) {
                    public function __construct(private bool $financeiro, private bool $editarOs)
                    {
                    }
                    public function checkPermission($perfil, $permissao): bool
                    {
                        return ($permissao === 'vLancamento' && $this->financeiro) || ($permissao === 'eOs' && $this->editarOs);
                    }
                };
                $this->db = new class() {
                    public function select(): self
                    {
                        return $this;
                    }
                    public function where(): self
                    {
                        return $this;
                    }
                    public function get(): self
                    {
                        return $this;
                    }
                    public function row(): ?object
                    {
                        return null;
                    }
                    public function table_exists(): bool
                    {
                        return false;
                    }
                };
                $this->security = new class() {
                    public function get_csrf_token_name(): string
                    {
                        return 'MAPOS_TOKEN';
                    }

                    public function get_csrf_hash(): string
                    {
                        return 'hash';
                    }
                };
                $this->session = new class() {
                    public function userdata($chave): int
                    {
                        return 1;
                    }
                };
            }

            public function view(string $nome, array $dados = []): void
            {
                $this->dados = array_merge($this->dados, $dados);
                extract($this->dados);
                include APPPATH . 'views/' . $nome . '.php';
            }
        };
        $nivel = ob_get_level();
        ob_start();
        try {
            $v->view('trifase/os', $extras + [
                'os' => (object) ['idOs' => 1, 'clientes_id' => 1, 'nomeCliente' => '<script>teste</script>', 'nome' => 'Técnico', 'dataInicial' => '2026-11-02', 'dataFinal' => '2026-11-06', 'descricaoProduto' => 'Placa inverter', 'defeito' => 'Não liga', 'observacoes' => '', 'laudoTecnico' => '', 'status' => 'Finalizado', 'faturado' => (int) $formalizada, 'celular_cliente' => '', 'telefone_cliente' => '', 'garantia' => 90],
                'pode' => ['editar' => $editavel, 'editar_tecnico' => false, 'ver_cliente' => false, 'ver_financeiro' => $financeiro],
                'produtos' => [(object) ['idProdutos_os' => 1, 'descricao' => 'Fusível', 'quantidade' => 1, 'preco' => 500, 'subTotal' => 500]],
                'servicos' => [], 'anexos' => [], 'garantia_ate' => null,
                'anotacoes' => [], 'historico' => [], 'historico_disponivel' => true,
                'totais' => ['produtos' => 500, 'servicos' => 0, 'desconto' => 0, 'total' => 500],
                'pilotoFinanceiro' => $formalizada ? ['total_c' => 50000, 'recebido_c' => 20000, 'saldo_c' => 30000, 'situacao' => 'Parcialmente pago'] : null,
                'pilotoLink' => null, 'pilotoRespostaCliente' => $resposta, 'pilotoSecao' => $secao,
                'controle_estoque' => true,
            ]);
            return (string) ob_get_clean();
        } finally {
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
            $_ENV = $env;
        }
    }
}
