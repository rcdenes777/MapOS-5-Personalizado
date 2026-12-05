<?php

require_once APPPATH . 'models/Mapos_model.php';
require_once APPPATH . 'models/Financeiro_model.php';

if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://mapos.test/index.php/' . ltrim((string) $uri, '/');
    }
}

/**
 * Painel inicial (#2847): regras puras, as consultas do painel (SQLite) e a
 * view com e sem permissões.
 */
final class PainelTest extends MaposTestCase
{
    // --- Regras (painel_helper) ---------------------------------------

    public function testAnoDoBalanco(): void
    {
        $this->assertSame(2025, painelAno('2025', 2026));
        $this->assertSame(2027, painelAno('2027', 2026), 'O ano que vem pode (lançamentos futuros).');
        $this->assertSame(2026, painelAno('2028', 2026));
        $this->assertSame(2026, painelAno('1999', 2026));
        $this->assertSame(2026, painelAno('20x6', 2026));
        $this->assertSame(2026, painelAno(['2025'], 2026));
        $this->assertSame(2026, painelAno(null, 2026));
    }

    public function testSomaDosStatus(): void
    {
        $porStatus = ['Aberto' => 2, 'Em Andamento' => 3, 'Aguardando Peças' => 1, 'Faturado' => 9];

        $this->assertSame(6, painelSomar($porStatus, PAINEL_OS_ANDAMENTO));
        $this->assertSame(0, painelSomar($porStatus, PAINEL_OS_ORCAMENTO));
    }

    public function testBalancoTemOsDozeMesesEIgnoraOutroAno(): void
    {
        $balanco = painelBalanco([
            (object) ['mes' => '2026-01', 'tipo' => 'receita', 'total' => '100.50'],
            ['mes' => '2026-01', 'tipo' => 'despesa', 'total' => '40'],
            ['mes' => '2026-12', 'tipo' => 'receita', 'total' => '10'],
            ['mes' => '2025-12', 'tipo' => 'receita', 'total' => '999'],
            ['mes' => null, 'tipo' => 'receita', 'total' => '999'],
            ['mes' => '2026-13', 'tipo' => 'receita', 'total' => '999'],
            ['mes' => '2026-03', 'tipo' => 'outro', 'total' => '999'],
        ], 2026);

        $this->assertCount(12, $balanco['meses']);
        $this->assertSame('Jan', $balanco['meses'][0]);
        $this->assertSame(100.5, $balanco['receitas'][0]);
        $this->assertSame(40.0, $balanco['despesas'][0]);
        $this->assertSame(60.5, $balanco['saldo'][0]);
        $this->assertSame(10.0, $balanco['receitas'][11]);
        $this->assertSame(0.0, $balanco['receitas'][2], 'Tipo desconhecido não entra.');
        $this->assertSame(110.5, array_sum($balanco['receitas']), 'Outro ano e mês inválido não entram.');
    }

    public function testFatiasDeOsPorStatusNaOrdemDoFluxo(): void
    {
        $fatias = painelOsPorStatus(['Faturado' => 2, 'Aberto' => 1, 'Orçamento' => 0, 'Inventado' => 3, '' => 1]);

        $this->assertSame(['Aberto', 'Faturado', 'Inventado', 'Sem status'], array_column($fatias, 'status'));
        $this->assertSame(['info', 'success', 'neutral', 'neutral'], array_column($fatias, 'variante'));
        $this->assertSame([], painelOsPorStatus([]));
    }

    public function testEventoDaAgendaSoComTextoETotalComDesconto(): void
    {
        $os = (object) [
            'idOs' => 7, 'nomeCliente' => 'Ana <b>Souza</b>', 'status' => 'Em Andamento', 'dataInicial' => '2026-10-01', 'dataFinal' => '2026-10-10',
            'descricaoProduto' => '<p>Notebook <b>Dell</b></p>', 'totalProdutos' => '100', 'totalServicos' => '50', 'valor_desconto' => '0', 'faturado' => '0',
        ];

        $evento = painelEventoDaOs($os, 'http://mapos.test/os/visualizar/7', null, true);
        $this->assertSame('OS 7 · Ana <b>Souza</b>', $evento['title'], 'O texto vai cru: o JS usa textContent e o FullCalendar escapa o título.');
        $this->assertSame('2026-10-10', $evento['start']);
        $this->assertTrue($evento['allDay']);
        $this->assertSame('R$ 150,00', $evento['extendedProps']['total']);
        $this->assertSame('progress', $evento['extendedProps']['variante']);
        $this->assertSame('Notebook Dell', $evento['extendedProps']['equipamento']);
        $this->assertSame('10/10/2026', $evento['extendedProps']['dataFinal']);
        $this->assertFalse($evento['extendedProps']['faturado']);
        $this->assertNull($evento['extendedProps']['urlEditar']);
        foreach ($evento['extendedProps'] as $valor) {
            $this->assertFalse(is_string($valor) && str_contains($valor, '<b>Cliente'), 'Sem trechos de HTML montados no servidor.');
        }

        $os->valor_desconto = '135';
        $os->faturado = '1';
        $evento = painelEventoDaOs($os, 'u', 'e', true);
        $this->assertSame('R$ 135,00', $evento['extendedProps']['total']);
        $this->assertTrue($evento['extendedProps']['faturado']);
        $this->assertSame('e', $evento['extendedProps']['urlEditar']);
    }

    public function testCalendarioArredondaCadaMultiplicacaoDeServicoEPreservaOsFiltros(): void
    {
        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT)');
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY AUTOINCREMENT, dataInicial TEXT, dataFinal TEXT, garantia TEXT, descricaoProduto TEXT, defeito TEXT, status TEXT, observacoes TEXT, laudoTecnico TEXT, clientes_id INTEGER, usuarios_id INTEGER, garantias_id INTEGER, valorTotal REAL, desconto REAL, valor_desconto REAL, tipo_desconto TEXT, lancamento INTEGER, faturado INTEGER)');
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY AUTOINCREMENT, preco REAL)');
        $this->db->query('CREATE TABLE servicos_os (idServicos_os INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, servicos_id INTEGER, quantidade REAL, preco REAL, subTotal REAL, desconto REAL DEFAULT 0)');
        $this->db->query('CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, produtos_id INTEGER, quantidade INTEGER, preco REAL, subTotal REAL, desconto REAL DEFAULT 0)');
        $this->db->insert('clientes', ['nomeCliente' => 'ACH026']);
        $this->db->insert('servicos', ['preco' => 80]);

        $criarOs = function (string $data, string $status): int {
            $this->db->insert('os', ['dataInicial' => $data, 'dataFinal' => $data, 'garantia' => '', 'descricaoProduto' => 'ACH026 rounding', 'defeito' => '', 'status' => $status, 'observacoes' => '', 'laudoTecnico' => '', 'clientes_id' => 1, 'usuarios_id' => 1, 'garantias_id' => 0, 'valorTotal' => 0, 'desconto' => 0, 'valor_desconto' => 0, 'tipo_desconto' => 'real', 'lancamento' => 0, 'faturado' => 0]);

            return (int) $this->db->insert_id();
        };
        $arredondamento = $criarOs('2099-04-01', 'Aberto');
        $limites = $criarOs('2099-04-01', 'Aberto');
        $vizinha = $criarOs('2099-05-01', 'Aberto');
        $outroStatus = $criarOs('2099-04-01', 'Cancelado');
        foreach ([1.5, 1.5] as $quantidade) {
            $this->db->insert('servicos_os', ['os_id' => $arredondamento, 'servicos_id' => 1, 'quantidade' => $quantidade, 'preco' => 1.01, 'desconto' => 0]);
        }
        foreach ([1.4999, 1.5, 1.5001, 1.5] as $quantidade) {
            $this->db->insert('servicos_os', ['os_id' => $limites, 'servicos_id' => 1, 'quantidade' => $quantidade, 'preco' => 1.01, 'desconto' => 0]);
        }
        $this->db->insert('produtos_os', ['os_id' => $arredondamento, 'produtos_id' => 1, 'quantidade' => 2, 'preco' => 10, 'subTotal' => 20, 'desconto' => 0]);

        $model = $this->mapos();
        $eventos = array_column($model->calendario('2099-04-01', '2099-04-01', 'Aberto', true), null, 'idOs');
        $idsEventos = array_map('intval', array_keys($eventos));
        sort($idsEventos, SORT_NUMERIC);
        $this->assertSame([$arredondamento, $limites], $idsEventos, 'Linhas repetidas de serviços/produtos não podem duplicar a OS; data e status continuam filtrando.');
        $this->assertEqualsWithDelta(3.04, (float) $eventos[$arredondamento]->totalServicos, 0.000001);
        $this->assertEqualsWithDelta(20.0, (float) $eventos[$arredondamento]->totalProdutos, 0.000001);
        $this->assertSame('R$ 23,04', painelEventoDaOs($eventos[$arredondamento], '', null, true)['extendedProps']['total']);
        $this->assertEqualsWithDelta(6.07, (float) $eventos[$limites]->totalServicos, 0.000001);

        $semFinanceiro = array_column($model->calendario('2099-04-01', '2099-04-01', 'Aberto', false), null, 'idOs');
        $idsSemFinanceiro = array_map('intval', array_keys($semFinanceiro));
        sort($idsSemFinanceiro, SORT_NUMERIC);
        $this->assertSame([$arredondamento, $limites], $idsSemFinanceiro);
        foreach ($semFinanceiro as $evento) {
            foreach (['valorTotal', 'desconto', 'valor_desconto', 'tipo_desconto', 'lancamento', 'faturado', 'totalProdutos', 'totalServicos'] as $campo) {
                $this->assertObjectNotHasProperty($campo, $evento);
            }
            $this->assertArrayNotHasKey('total', painelEventoDaOs($evento, '', null)['extendedProps']);
        }
        $this->assertSame([$outroStatus], array_map(static fn ($os): int => (int) $os->idOs, $model->calendario('2099-04-01', '2099-04-01', 'Cancelado', true)));
        $this->assertSame([$vizinha], array_map(static fn ($os): int => (int) $os->idOs, $model->calendario('2099-05-01', '2099-05-01', 'Aberto', true)));
    }

    public function testDataPorExtenso(): void
    {
        $this->assertSame('sexta-feira, 9 de outubro de 2026', painelDataPorExtenso('2026-10-09'));
        $this->assertSame('domingo, 1 de março de 2026', painelDataPorExtenso('2026-03-01'));
        $this->assertSame('', painelDataPorExtenso('lixo'));
    }

    // --- Consultas ------------------------------------------------------

    private function banco(): void
    {
        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT)');
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY AUTOINCREMENT, status TEXT, dataFinal TEXT, clientes_id INTEGER)');
        $this->db->query('CREATE TABLE vendas (idVendas INTEGER PRIMARY KEY AUTOINCREMENT, status TEXT, dataVenda TEXT, clientes_id INTEGER)');
        $this->db->query('CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY AUTOINCREMENT, descricao TEXT, estoque INTEGER, estoqueMinimo INTEGER)');
        $this->db->query('CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY AUTOINCREMENT, tipo TEXT, descricao TEXT, cliente_fornecedor TEXT, data_vencimento TEXT,
            data_pagamento TEXT, baixado INTEGER, valor REAL, desconto REAL, valor_desconto REAL)');

        $this->db->query("INSERT INTO clientes (nomeCliente) VALUES ('Ana'), ('Bruno')");
        $this->db->query("INSERT INTO os (status, dataFinal, clientes_id) VALUES
            ('Aberto', '2026-10-20', 1), ('Em Andamento', '2026-10-05', 2), ('Aguardando Peças', NULL, 1),
            ('Faturado', '2026-09-01', 1), ('Orçamento', '2026-10-01', 2), ('Aberto', '2026-10-05', 9)");
        $this->db->query("INSERT INTO vendas (status, dataVenda, clientes_id) VALUES ('Aberto', '2026-10-01', 1), ('Faturado', '2026-10-02', 2), ('Orçamento', '2026-10-03', 2)");
        $this->db->query("INSERT INTO produtos (descricao, estoque, estoqueMinimo) VALUES ('Cabo', 1, 5), ('Mouse', 5, 5), ('Teclado', 9, 5), ('Sem mínimo', 0, 0), ('Tela', -2, 3)");
        $this->db->query("INSERT INTO lancamentos (tipo, descricao, data_vencimento, data_pagamento, baixado, valor, desconto, valor_desconto) VALUES
            ('receita', 'Jan', '2026-01-10', '2026-01-15', 1, 100, 0, 0),
            ('receita', 'Jan com desconto', '2026-01-10', '2026-01-20', 1, 100, 10, 90),
            ('despesa', 'Jan', '2026-01-05', '2026-01-05', 1, 30, 5, 0),
            ('receita', 'Pendente', '2026-11-01', NULL, 0, 50, 0, 0),
            ('despesa', 'Pendente antigo', '2026-02-01', NULL, NULL, 20, 0, 0),
            ('receita', 'Ano passado', '2025-12-31', '2025-12-31', 1, 999, 0, 0)");
    }

    private function mapos(): Mapos_model
    {
        $model = $this->makeInstance(Mapos_model::class);
        $model->db = $this->db;

        return $model;
    }

    private function financeiro(): Financeiro_model
    {
        $model = $this->makeInstance(Financeiro_model::class);
        $model->db = $this->db;

        return $model;
    }

    public function testAvisoContaSomentePendentesVencidosOuDeHojeSemLimitarALista(): void
    {
        $this->banco();
        $filtros = ['status' => 'pendente', 'de' => '1900-01-01', 'ate' => '2026-10-09'];
        $this->assertSame(1, $this->financeiro()->contar($filtros, '2026-10-09'));
        for ($i = 0; $i < 10; $i++) {
            $this->db->insert('lancamentos', ['tipo' => 'despesa', 'data_vencimento' => '2026-10-09', 'baixado' => 0, 'valor' => 10]);
        }
        $this->assertSame(11, $this->financeiro()->contar($filtros, '2026-10-09'));
    }

    public function testIndicadoresNaoSomamOutrosStatusEmAbertosNemExibemCancelados(): void
    {
        $resumoFilas = ['status' => ['Aberto' => 2, 'Aprovado' => 3, 'Em Andamento' => 4, 'Orçamento' => 5, 'Negociação' => 6, 'Cancelado' => 7],
            'filas' => ['andamento' => ['label' => 'Em atendimento', 'total' => 9], 'orcamentos' => ['label' => 'Aguardando orçamento', 'total' => 11]]];
        ob_start();
        try {
            include APPPATH . 'views/trifase/painel-filas.php';
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $dom = new DOMDocument();
        @$dom->loadHTML($html);
        $xp = new DOMXPath($dom);
        $abertos = $xp->query('//a[contains(@href, "status=Aberto")]');
        $this->assertSame(1, $abertos->length);
        $this->assertMatchesRegularExpression('/Abertos\s*2/u', $abertos->item(0)->textContent);
        $aprovacao = $xp->query('//a[contains(@href, "status=Negocia")]');
        $this->assertSame(1, $aprovacao->length);
        $this->assertMatchesRegularExpression('/cliente\s*6/u', $aprovacao->item(0)->textContent);
        $this->assertStringNotContainsString('status=Cancelado', $html);
    }

    public function testSemPendenciasNaoMostraBlocoVazioDeAvisos(): void
    {
        $dados = $this->dadosCompletos();
        $dados['avisos_pendencias'] = [];
        $this->assertStringNotContainsString('Precisa de atenção', $this->renderizar($dados));
    }

    public function testContagemPorStatus(): void
    {
        $this->banco();
        $mapos = $this->mapos();

        $this->assertSame(['Aberto' => 2, 'Aguardando Peças' => 1, 'Em Andamento' => 1, 'Faturado' => 1, 'Orçamento' => 1], $this->ordenado($mapos->contarPorStatus('os')));
        $this->assertSame(2, painelSomar($mapos->contarPorStatus('vendas'), PAINEL_VENDAS_ABERTAS));

        $this->expectException(InvalidArgumentException::class);
        $mapos->contarPorStatus('usuarios');
    }

    private function ordenado(array $lista): array
    {
        ksort($lista);

        return $lista;
    }

    public function testOsDaEntregaMaisProximaSemDataNoFim(): void
    {
        $this->banco();

        $linhas = $this->mapos()->osParaPainel(PAINEL_OS_ANDAMENTO, 10);
        $this->assertSame([6, 2, 1, 3], array_map('intval', array_column($linhas, 'idOs')), 'Mesma data: a OS mais nova primeiro; sem data no fim.');
        $this->assertNull($linhas[0]->nomeCliente, 'Cliente removido não some da lista.');
        $this->assertCount(2, $this->mapos()->osParaPainel(PAINEL_OS_ANDAMENTO, 2));
    }

    public function testVendasEmAbertoDaMaisRecente(): void
    {
        $this->banco();

        $this->assertSame([3, 1], array_map('intval', array_column($this->mapos()->vendasParaPainel(PAINEL_VENDAS_ABERTAS, 10), 'idVendas')));
    }

    public function testEstoqueBaixoSoComMinimoEOMaisAbaixoPrimeiro(): void
    {
        $this->banco();

        $this->assertSame(['Tela', 'Cabo', 'Mouse'], array_column($this->mapos()->produtosEstoqueBaixo(10), 'descricao'));
    }

    public function testBalancoAnualPeloPagamentoComOLiquido(): void
    {
        $this->banco();

        $balanco = painelBalanco($this->financeiro()->balancoAnual(2026), 2026);
        $this->assertSame(190.0, $balanco['receitas'][0], '100 + 90 (o líquido do que teve desconto).');
        $this->assertSame(25.0, $balanco['despesas'][0], 'A despesa também desconta (na v4 só a receita).');
        $this->assertSame(165.0, $balanco['saldo'][0]);
        $this->assertSame(190.0, array_sum($balanco['receitas']), 'Pendente e ano passado não entram.');
    }

    public function testProximosPendentesDoVencimentoMaisAntigo(): void
    {
        $this->banco();

        $linhas = $this->financeiro()->proximosPendentes(10);
        $this->assertSame(['Pendente antigo', 'Pendente'], array_column($linhas, 'descricao'), 'baixado NULL conta como pendente.');
        $this->assertSame(20.0, (float) $linhas[0]->liquido);
    }

    // --- View -----------------------------------------------------------

    private function renderizar(array $variaveis): string
    {
        $carregador = new class() {
            public function render(array $variaveis): string
            {
                extract($variaveis);
                ob_start();
                include APPPATH . 'views/mapos/painel.php';

                return (string) ob_get_clean();
            }
        };

        return $carregador->render($variaveis);
    }

    private function dadosCompletos(): array
    {
        $xss = '<script>alert(1)</script>';

        return [
            'hoje' => '2026-10-09',
            'pode' => ['os' => true, 'vendas' => true, 'lancamentos' => true, 'balanco' => true, 'produtos' => true],
            'os_por_status' => ['Aberto' => 2, 'Aguardando Peças' => 1, 'Orçamento' => 3],
            'os_grafico' => painelOsPorStatus(['Aberto' => 2, 'Aguardando Peças' => 1, 'Orçamento' => 3]),
            'os_lista' => [(object) ['idOs' => 5, 'status' => 'Aberto', 'dataFinal' => '2026-10-01', 'clientes_id' => 1, 'nomeCliente' => 'Ana ' . $xss]],
            'vendas_por_status' => ['Aberto' => 4],
            'vendas_lista' => [(object) ['idVendas' => 9, 'status' => 'Aberto', 'dataVenda' => '2026-10-02', 'clientes_id' => 1, 'nomeCliente' => 'Bia ' . $xss]],
            'mes' => ['receitas' => 100.0, 'despesas' => 40.0, 'saldo' => 60.0],
            'visao_geral' => ['saldo_realizado' => 0.0, 'a_receber' => 12.5, 'a_pagar' => 0.0, 'descontos' => 0.0],
            'lancamentos_lista' => [(object) ['idLancamentos' => 3, 'tipo' => 'despesa', 'descricao' => 'Luz ' . $xss, 'cliente_fornecedor' => 'CPFL', 'data_vencimento' => '2026-10-01', 'liquido' => '80']],
            'ano' => 2026,
            'anos' => [2027, 2026, 2025],
            'balanco' => painelBalanco([['mes' => '2026-10', 'tipo' => 'receita', 'total' => 100]], 2026),
            'avisos_pendencias' => ['lancamentos' => ['label' => '2 lançamentos vencidos ou vencendo hoje', 'href' => site_url('financeiro/lancamentos')], 'produtos' => ['label' => '1 produto abaixo ou no estoque mínimo', 'href' => site_url('produtos') . '?estoque=baixo']],
            'estoque_lista' => [(object) ['idProdutos' => 4, 'descricao' => 'Cabo ' . $xss, 'estoque' => 0, 'estoqueMinimo' => 5]],
        ];
    }

    public function testPainelCompletoEscapaEPassaOsDadosAoModulo(): void
    {
        $html = $this->renderizar($this->dadosCompletos());

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertSame(0, substr_count($html, '<script'), 'O início não precisa serializar dados de balanço.');
        $this->assertStringNotContainsString('id="painel-dados"', $html);
        $this->assertStringContainsString('data-module="painel/painel"', $html);
        $this->assertStringContainsString('Sexta-feira, 9 de outubro de 2026', $html);
        $this->assertStringNotContainsString('Saldo do mês', $html);
        $this->assertStringContainsString('1 aguardando peças', $html);
        $this->assertStringContainsString('data-agenda="http://mapos.test/index.php/mapos/calendario"', $html);
        $this->assertStringNotContainsString('data-grafico="balanco"', $html);
        $this->assertStringNotContainsString('data-grafico="os"', $html);
        $this->assertStringNotContainsString('id="titulo-lista-os"', $html, 'A lista de OS em andamento foi retirada do início.');
        $this->assertStringContainsString('2 lançamentos vencidos ou vencendo hoje', $html);
        $this->assertStringContainsString('1 produto abaixo ou no estoque mínimo', $html);
        $this->assertStringContainsString('id="agenda-os"', $html);
        $this->assertSame(count(OS_STATUS_VARIANTES), substr_count($html, 'data-agenda-pill='));
        $this->assertStringContainsString('produtos?estoque=baixo', $html);
        $this->assertStringNotContainsString('bx-', $html);
        $this->assertStringNotContainsString(' style=', $html);
    }

    public function testSemPermissoesNadaDosModulosAparece(): void
    {
        $html = $this->renderizar(['hoje' => '2026-10-09', 'pode' => ['os' => false, 'vendas' => false, 'lancamentos' => false, 'balanco' => false, 'produtos' => false]]);

        $this->assertStringContainsString('Bem-vindo ao Map-OS', $html);
        $this->assertStringNotContainsString('data-agenda', $html);
        $this->assertStringNotContainsString('painel-dados', $html);
        $this->assertStringNotContainsString('kpi', $html);
    }

    public function testCadaBlocoSoComASuaPermissao(): void
    {
        $dados = $this->dadosCompletos();
        $dados['pode'] = ['os' => false, 'vendas' => true, 'lancamentos' => false, 'balanco' => false, 'produtos' => false];

        $html = $this->renderizar($dados);
        $this->assertStringNotContainsString('Vendas em aberto', $html);
        $this->assertStringNotContainsString('Agenda de entregas', $html);
        $this->assertStringNotContainsString('Lançamentos a vencer', $html);
        $this->assertStringNotContainsString('Saldo do mês', $html);
        $this->assertStringNotContainsString('Estoque baixo', $html);
        $this->assertStringNotContainsString('Balanço de', $html);
        $this->assertStringNotContainsString('lançamentos vencidos', $html);
        $this->assertStringNotContainsString('produto abaixo', $html);
    }

    public function testAgendaSemFinanceiroNaoSerializaTotalNemFaturamento(): void
    {
        $os = (object) ['idOs' => 7, 'nomeCliente' => 'Cliente', 'status' => 'Finalizado', 'dataFinal' => '2026-11-10', 'totalProdutos' => 12345, 'totalServicos' => 67, 'valor_desconto' => 9800, 'faturado' => 1];
        foreach ([painelEventoDaOs($os, 'url', null), painelEventoDaOs($os, 'url', 'editar', false)] as $evento) {
            $this->assertArrayNotHasKey('total', $evento['extendedProps']);
            $this->assertArrayNotHasKey('faturado', $evento['extendedProps']);
            $this->assertSame('Finalizado', $evento['extendedProps']['status']);
            $this->assertStringNotContainsString('R$', json_encode($evento));
        }
    }

    public function testPainelTecnicoNaoIncluiCamposFinanceirosNoModalNemGraficos(): void
    {
        $d = $this->dadosCompletos();
        $d['pode']['lancamentos'] = false;
        $d['pode']['balanco'] = false;
        $html = $this->renderizar($d);
        foreach (['data-agenda-campo="total"', 'data-agenda-campo="faturado"', 'Balanço de', 'Saldo do mês', 'Lançamentos a vencer', 'R$', 'OS por status', 'data-grafico="os"'] as $financeiro) {
            $this->assertStringNotContainsString($financeiro, $html);
        }
        $this->assertStringContainsString('data-agenda-campo="equipamento"', $html);
        $this->assertStringContainsString('Agenda de entregas', $html);
    }

    public function testControllerChecaAsPermissoesEOCalendarioDevolveSoTexto(): void
    {
        $codigo = (string) file_get_contents(APPPATH . 'controllers/Mapos.php');
        preg_match('/public function index\(\).*?\n    }\n/s', $codigo, $index);
        preg_match('/public function calendario\(\).*?\n    }\n/s', $codigo, $calendario);

        $this->assertNotEmpty($index);
        foreach (['vOs', 'vVenda', 'vLancamento', 'rFinanceiro', 'vProduto'] as $permissao) {
            $this->assertStringContainsString("\$this->permite('{$permissao}')", $index[0]);
        }
        $this->assertStringContainsString('painelEventoDaOs(', $calendario[0]);
        $this->assertStringNotContainsString('<b>', $calendario[0]);
        $this->assertStringContainsString('array_keys(OS_STATUS_VARIANTES)', $calendario[0], 'O filtro de status só aceita os status de OS.');
    }
}
