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

    public function testAbasPreservamItensEExibemSomenteASecaoSelecionada(): void
    {
        $resumo = $this->renderizar(true, false);
        $this->assertStringContainsString('id="piloto-anexos"', $resumo);
        $this->assertStringNotContainsString('id="piloto-historico-atendimento"', $resumo);
        $this->assertStringContainsString('?secao=historico#os-secoes', $resumo);
        $historico = $this->renderizar(true, false, secao: 'historico');
        $this->assertStringContainsString('id="piloto-historico-atendimento"', $historico);
        $this->assertStringContainsString('id="piloto-anotacoes"', $historico);
        $this->assertStringContainsString('Fusível', $historico);
        $this->assertStringNotContainsString('id="piloto-anexos"', $historico);
        $atendimento = $this->renderizar(true, false, secao: 'atendimento');
        $this->assertStringContainsString('&lt;script&gt;', $atendimento);
        $this->assertStringNotContainsString('<script>', $atendimento);
        $this->assertStringContainsString('Não informado', $atendimento);
    }

    public function testAtalhosReutilizamAsSecoesEIndicamEntregaAtiva(): void
    {
        $html = $this->renderizar(true, true, false, null, 'anexos', [
            'pilotoEntrega' => (object) ['entregue_em' => '2026-11-25 00:00:00'],
        ]);
        $this->assertStringContainsString('Entregue', $html);
        foreach (['?secao=anexos#os-secoes', '?secao=compartilhamento#os-secoes', '?secao=entrega#os-secoes',
            '?secao=historico#os-secoes', '?secao=atendimento#os-secoes'] as $link) {
            $this->assertStringContainsString($link, $html);
        }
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

    private function renderizar(bool $financeiro, bool $formalizada = true, bool $editavel = false, ?array $resposta = null, string $secao = 'anexos', array $extras = []): string
    {
        $env = $_ENV;
        $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = 'false';
        $_ENV['TRIFASE_PUBLICO_ENABLED'] = 'false';
        $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'true';
        $_ENV['TRIFASE_ORCAMENTOS_ENABLED'] = 'true';
        $v = new class($financeiro) {
            public object $load;
            public object $permission;
            public object $session;
            private array $dados = [];

            public function __construct(bool $financeiro)
            {
                $this->load = $this;
                $this->permission = new class($financeiro) {
                    public function __construct(private bool $financeiro)
                    {
                    }
                    public function checkPermission($perfil, $permissao): bool
                    {
                        return $permissao === 'vLancamento' && $this->financeiro;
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
