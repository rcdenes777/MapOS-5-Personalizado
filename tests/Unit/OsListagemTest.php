<?php

require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'controllers/Os.php';

/**
 * Listagem de OS migrada (#2842): filtros, status visíveis por configuração,
 * total calculado no SQL e as regras de exclusão.
 */
final class OsListagemTest extends MaposTestCase
{
    private function model(): Os_model
    {
        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, documento TEXT)');
        $this->db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT)');
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY AUTOINCREMENT, dataInicial TEXT, dataFinal TEXT, descricaoProduto TEXT, status TEXT, faturado INTEGER DEFAULT 0, desconto REAL, valor_desconto REAL, clientes_id INTEGER, usuarios_id INTEGER, lancamento INTEGER)');
        $this->db->query('CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, produtos_id INTEGER, quantidade INTEGER, preco REAL, subTotal REAL, desconto REAL DEFAULT 0, tipo_desconto TEXT)');
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, preco REAL)');
        $this->db->query('CREATE TABLE servicos_os (idServicos_os INTEGER PRIMARY KEY AUTOINCREMENT, os_id INTEGER, servicos_id INTEGER, quantidade REAL, preco REAL, subTotal REAL, desconto REAL DEFAULT 0, tipo_desconto TEXT)');
        $this->db->query('CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY AUTOINCREMENT, descricao TEXT, baixado INTEGER)');

        $this->db->query("INSERT INTO clientes (nomeCliente, documento) VALUES ('Ana Souza', '111.111.111-11'), ('Bruno 100% Lima', '222'), ('Carla', '333')");
        $this->db->query("INSERT INTO usuarios (nome) VALUES ('Técnico')");
        $this->db->query("INSERT INTO servicos (nome, preco) VALUES ('Formatação', 80)");

        $os = [
            // descricao, status, cliente, dataInicial, dataFinal, valor_desconto
            ['<p>Notebook <b>Dell</b></p>', 'Aberto', 1, '2026-10-01', '2026-10-05', 0],
            ['Celular Moto G', 'Orçamento', 2, '2026-10-02', '2026-10-10', 0],
            ['Impressora', 'Faturado', 1, '2026-09-01', '2026-09-03', 150],
            ['Notebook Acer', 'Cancelado', 3, '2026-10-03', '2026-10-04', 0],
        ];
        foreach ($os as $o) {
            $this->db->query('INSERT INTO os (descricaoProduto, status, clientes_id, usuarios_id, dataInicial, dataFinal, valor_desconto) VALUES (?, ?, ?, 1, ?, ?, ?)', [$o[0], $o[1], $o[2], $o[3], $o[4], $o[5]]);
        }

        // OS 1: produto 2 x 50 = 100 + serviço sem preço próprio (usa 80 do cadastro) x 2 = 160 → 260
        $this->db->query('INSERT INTO produtos_os (os_id, produtos_id, quantidade, preco, subTotal) VALUES (1, 1, 2, 50, 100)');
        $this->db->query('INSERT INTO servicos_os (os_id, servicos_id, quantidade, preco) VALUES (1, 1, 2, 0)');
        // OS 2: serviço com preço próprio e sem quantidade → conta 1
        $this->db->query('INSERT INTO servicos_os (os_id, servicos_id, quantidade, preco) VALUES (2, 1, 0, 45.5)');
        // OS 3: itens somam 200, mas o valor com desconto (150) vale
        $this->db->query('INSERT INTO produtos_os (os_id, produtos_id, quantidade, preco, subTotal) VALUES (3, 1, 4, 50, 200)');

        $model = $this->makeInstance(Os_model::class);
        $this->setPrivateProperty($model, 'db', $this->db);

        return $model;
    }

    private function ids(array $linhas): array
    {
        return array_map('intval', array_column($linhas, 'idOs'));
    }

    public function testCorrecaoComSeloNuloNaoRetornaTextoNullNemSeloDoRetrato(): void
    {
        $model = $this->model();
        $this->tabelasDeSelo();
        $this->db->query('INSERT INTO trifase_os_equipamentos (os_id, selo) VALUES (1, ?)', ['retrato']);
        $this->db->query('INSERT INTO trifase_equipamento_correcoes (id, os_id, depois) VALUES (1, 1, ?)', [json_encode(['selo' => null], JSON_THROW_ON_ERROR)]);
        $porId = array_column($model->listar([], 10, 0, null, true), null, 'idOs');
        $this->assertNull($porId[1]->selo_garantia);
        $this->assertSame(0, $model->contar(['pesquisa' => 'retrato'], null, true));
        $this->assertSame(0, $model->contar(['pesquisa' => 'null'], null, true));
    }

    /** Retratos e correções são opcionais e não dependem da extensão habilitada. */
    private function tabelasDeSelo(bool $correcoes = true): void
    {
        $this->db->query('CREATE TABLE trifase_os_equipamentos (os_id INTEGER PRIMARY KEY, selo TEXT)');
        if ($correcoes) {
            $this->db->query('CREATE TABLE trifase_equipamento_correcoes (id INTEGER PRIMARY KEY, os_id INTEGER, depois TEXT)');
        }
        $this->db->data_cache = [];
    }

    public function testBuscaDeSeloToleraTabelasOpcionaisAusentes(): void
    {
        $model = $this->model();
        $this->assertSame([], $model->listar(['pesquisa' => 'selo-inexistente'], 10, 0, null, true));
        $this->assertSame(0, $model->contar(['pesquisa' => 'selo-inexistente'], null, true));
        $this->assertSame(4, $model->contar([], null, true));
    }

    public function testBuscaRetratoSemTabelaDeCorrecoesMesmoComExtensaoDesligada(): void
    {
        $env = $_ENV;
        try {
            $_ENV['TRIFASE_EQUIPAMENTOS_ENABLED'] = 'false';
            $model = $this->model();
            $this->tabelasDeSelo(false);
            $this->db->query('INSERT INTO trifase_os_equipamentos (os_id, selo) VALUES (?, ?)', [1, '000123']);
            $linhas = $model->listar(['pesquisa' => '000123'], 10, 0, null, true);
            $this->assertSame([1], $this->ids($linhas));
            $this->assertSame('000123', $linhas[0]->selo_garantia);
            $this->assertSame(1, $model->contar(['pesquisa' => '000123'], null, true));
            $this->assertSame([], $model->listar(['pesquisa' => '000123'], 10, 0));
            $this->assertSame(0, $model->contar(['pesquisa' => '000123']));
            $this->assertSame(4, $model->contar([]));
            $this->assertSame([4, 1], $this->ids($model->listar(['pesquisa' => 'Notebook'], 10, 0)));
        } finally {
            $_ENV = $env;
        }
    }

    public function testUltimaCorrecaoInclusiveVaziaSubstituiORetrato(): void
    {
        $model = $this->model();
        $this->tabelasDeSelo();
        $this->db->query('INSERT INTO trifase_os_equipamentos (os_id, selo) VALUES (1, ?), (2, ?)', ['original-um', 'original-dois']);
        foreach ([[1, 1, 'antigo'], [2, 1, 'novo'], [3, 2, 'anterior'], [4, 2, '']] as $evento) {
            $this->db->query('INSERT INTO trifase_equipamento_correcoes (id, os_id, depois) VALUES (?, ?, ?)', [$evento[0], $evento[1], json_encode(['selo' => $evento[2]], JSON_THROW_ON_ERROR)]);
        }
        $this->assertSame([1], $this->ids($model->listar(['pesquisa' => 'novo'], 10, 0, null, true)));
        foreach (['antigo', 'original-um', 'anterior', 'original-dois'] as $selo) {
            $this->assertSame(0, $model->contar(['pesquisa' => $selo], null, true));
        }
        $porId = array_column($model->listar([], 10, 0, null, true), null, 'idOs');
        $this->assertSame('novo', $porId[1]->selo_garantia);
        $this->assertSame('', $porId[2]->selo_garantia);
    }

    public function testUltimaCorrecaoInvalidaMantemOsSemRecuperarSeloAnterior(): void
    {
        $model = $this->model();
        $this->tabelasDeSelo();
        $this->db->where('idOs', 1)->update('os', ['idOs' => 701]);
        $this->db->where('idOs', 4)->update('os', ['idOs' => 702]);
        $this->db->query('INSERT INTO trifase_os_equipamentos (os_id, selo) VALUES (701, ?), (2, ?), (3, ?)', ['retrato-antigo', 'retrato-saudavel', 'so-retrato']);
        foreach ([[1, 701, '{"selo":"historico-antigo"}'], [2, 701, '{invalido'], [3, 2, '{invalido'], [4, 2, '{"selo":"0041"}']] as $evento) {
            $this->db->query('INSERT INTO trifase_equipamento_correcoes (id, os_id, depois) VALUES (?, ?, ?)', $evento);
        }

        $linhas = $model->listar([], 10, 0, null, true);
        $this->assertSame([702, 701, 3, 2], $this->ids($linhas));
        $this->assertSame(4, $model->contar([], null, true));
        $porId = array_column($linhas, null, 'idOs');
        $this->assertNull($porId[701]->selo_garantia);
        $this->assertEquals(1, $porId[701]->selo_garantia_indisponivel);
        $this->assertSame('0041', $porId[2]->selo_garantia);
        $this->assertEquals(0, $porId[2]->selo_garantia_indisponivel);
        $this->assertSame('so-retrato', $porId[3]->selo_garantia);
        $this->assertEquals(0, $porId[3]->selo_garantia_indisponivel);

        foreach ([
            [['pesquisa' => 'retrato-antigo'], []], [['pesquisa' => 'historico-antigo'], []],
            [['pesquisa' => 'Ana Souza'], [701, 3]], [['pesquisa' => '701'], [701]],
            [['pesquisa' => '0041'], [2]], [['pesquisa' => '701', 'status' => 'Cancelado'], []],
            [['pesquisa' => 'Ana Souza', 'de' => '2026-10-01'], [701]],
        ] as [$filtros, $ids]) {
            $this->assertSame($ids, $this->ids($model->listar($filtros, 10, 0, null, true)));
            $this->assertSame(count($ids), $model->contar($filtros, null, true));
        }
        $semSelo = $model->listar(['pesquisa' => '701'], 10, 0);
        $this->assertSame([701], $this->ids($semSelo));
        $this->assertObjectNotHasProperty('selo_garantia_indisponivel', $semSelo[0]);
    }

    public function testListagemIsolaDocumentoNaoObjetoECampoConhecidoNaoTexto(): void
    {
        $model = $this->model();
        $this->tabelasDeSelo();
        $casos = [
            801 => ['null', 1, null],
            802 => ['5', 1, null],
            803 => ['"texto"', 1, null],
            804 => ['[1,2]', 1, null],
            805 => ['{"selo":["x"]}', 1, null],
            806 => ['{"marca":5}', 1, null],
            807 => ['{"marca":"nova"}', 0, 'RETRATO-807'],
            808 => ['{"selo":null}', 0, null],
            809 => ['{"selo":"0041"}', 0, '0041'],
            810 => ['{"selo":"","desconhecida":1}', 0, ''],
        ];
        foreach ($casos as $id => [$depois, $indisponivel, $selo]) {
            $this->db->query('INSERT INTO os (idOs, dataInicial, dataFinal, descricaoProduto, status, faturado, clientes_id, usuarios_id) VALUES (?, ?, ?, ?, ?, 0, 1, 1)', [$id, '2026-10-01', '2026-10-05', 'OS ' . $id, 'Aberto']);
            $this->db->query('INSERT INTO trifase_os_equipamentos (os_id, selo) VALUES (?, ?)', [$id, 'RETRATO-' . $id]);
            $this->db->query('INSERT INTO trifase_equipamento_correcoes (id, os_id, depois) VALUES (?, ?, ?)', [$id, $id, $depois]);
        }

        $linhas = $model->listar([], 100, 0, null, true);
        $this->assertSame(count($linhas), $model->contar([], null, true));
        $porId = array_column($linhas, null, 'idOs');
        foreach ($casos as $id => [$depois, $indisponivel, $selo]) {
            $this->assertSame($selo, $porId[$id]->selo_garantia, 'selo ' . $depois);
            $this->assertEquals($indisponivel, $porId[$id]->selo_garantia_indisponivel, 'indicador ' . $depois);
        }

        $this->assertSame([], $this->ids($model->listar(['pesquisa' => 'RETRATO-801'], 100, 0, null, true)));
        $this->assertSame(0, $model->contar(['pesquisa' => 'RETRATO-801'], null, true));
        $this->assertSame([809], $this->ids($model->listar(['pesquisa' => '0041'], 100, 0, null, true)));
        $this->assertSame([807], $this->ids($model->listar(['pesquisa' => 'RETRATO-807'], 100, 0, null, true)));
        $this->assertSame(0, $model->contar(['pesquisa' => 'desconhecida'], null, true));
    }

    public function testCorrecaoOrfaNaoApareceNemEntraNaBusca(): void
    {
        $model = $this->model();
        $this->tabelasDeSelo();
        $this->db->query('INSERT INTO trifase_equipamento_correcoes (id, os_id, depois) VALUES (1, 1, ?)', [json_encode(['selo' => 'orfao'])]);
        $this->assertSame([], $model->listar(['pesquisa' => 'orfao'], 10, 0, null, true));
        $this->assertSame(0, $model->contar(['pesquisa' => 'orfao'], null, true));
        $porId = array_column($model->listar([], 10, 0, null, true), null, 'idOs');
        $this->assertNull($porId[1]->selo_garantia);
    }

    public function testUltimaCorrecaoSemChaveSeloUsaRetrato(): void
    {
        $model = $this->model();
        $this->tabelasDeSelo();
        $this->db->query('INSERT INTO trifase_os_equipamentos (os_id, selo) VALUES (1, ?)', ['retrato']);
        $this->db->query('INSERT INTO trifase_equipamento_correcoes (id, os_id, depois) VALUES (1, 1, ?), (2, 1, ?)', [json_encode(['selo' => 'antigo']), json_encode(['marca' => 'outra'])]);
        $linhas = $model->listar(['pesquisa' => 'retrato'], 10, 0, null, true);
        $this->assertSame([1], $this->ids($linhas));
        $this->assertSame('retrato', $linhas[0]->selo_garantia);
        $this->assertSame(1, $model->contar(['pesquisa' => 'retrato'], null, true));
    }

    public function testSeloRepetidoPaginacaoCaracteresLiteraisEFiltros(): void
    {
        $env = $_ENV;
        try {
            $_ENV['TRIFASE_UI_PILOTO_ENABLED'] = 'true';
            $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'true';
            $model = $this->model();
            $this->tabelasDeSelo();
            $this->db->query('CREATE TABLE trifase_entregas_estado (os_id INTEGER PRIMARY KEY, evento_id INTEGER)');
            $this->db->query('CREATE TABLE trifase_entregas_eventos (id INTEGER PRIMARY KEY, os_id INTEGER, entregue_em TEXT)');
            $this->db->data_cache = [];
            $this->db->query('INSERT INTO trifase_os_equipamentos (os_id, selo) VALUES (1, ?), (3, ?), (4, ?)', ['REP%_!', 'REP%_!', 'outra']);
            $this->db->query('INSERT INTO trifase_equipamento_correcoes (id, os_id, depois) VALUES (1, 3, ?), (2, 3, ?)', [json_encode(['selo' => 'velho']), json_encode(['selo' => 'REP%_!'])]);
            $filtro = ['pesquisa' => 'REP%_!'];
            $visiveis = ['Aberto'];
            $primeira = $model->listar($filtro, 1, 0, $visiveis, true);
            $segunda = $model->listar($filtro, 1, 1, $visiveis, true);
            $this->assertSame([3, 1], array_merge($this->ids($primeira), $this->ids($segunda)));
            $this->assertSame(2, $model->contar($filtro, $visiveis, true));
            $this->assertSame([], $model->listar(['pesquisa' => 'REPxx!'], 10, 0, null, true));
            $this->assertSame([], $model->listar(['pesquisa' => "x' OR '1'='1"], 10, 0, null, true));
            foreach ([['status' => 'Cancelado'], ['de' => '2026-11-01'], ['ate' => '2026-08-01'], ['fila' => 'orcamentos'], ['entrega' => 'entregue']] as $extra) {
                $this->assertSame(0, $model->contar($filtro + $extra, $visiveis, true));
                $this->assertSame([], $model->listar($filtro + $extra, 10, 0, $visiveis, true));
            }
            $this->assertContains(3, $this->ids($model->listar(['pesquisa' => '3'], 10, 0, $visiveis, true)));
        } finally {
            $_ENV = $env;
        }
    }

    public function testListaTodasComTotalEClienteEmOrdemDecrescente(): void
    {
        $model = $this->model();
        $linhas = $model->listar([], 10, 0);

        $this->assertSame([4, 3, 2, 1], $this->ids($linhas));
        $this->assertSame(4, $model->contar([]));

        $porId = array_column($linhas, null, 'idOs');
        $this->assertEqualsWithDelta(260.0, $porId[1]->total, 0.001);
        $this->assertEqualsWithDelta(45.5, $porId[2]->total, 0.001);
        $this->assertEqualsWithDelta(150.0, $porId[3]->total, 0.001);
        $this->assertEqualsWithDelta(0.0, $porId[4]->total, 0.001);
        $this->assertSame('Ana Souza', $porId[1]->nomeCliente);
        $this->assertSame('Técnico', $porId[1]->responsavel);
    }

    public function testTotalUsaOSubTotalDoServicoComDescontoIndividual(): void
    {
        $model = $this->model();
        // 2 x 80 = 160 com 20 de desconto no item: vale o subTotal gravado (140).
        $this->db->query("INSERT INTO servicos_os (os_id, servicos_id, quantidade, preco, subTotal, desconto, tipo_desconto) VALUES (4, 1, 2, 80, 140, 20, 'real')");
        // Serviço sem desconto continua em preço x quantidade, mesmo com subTotal vazio.
        $this->db->query('INSERT INTO servicos_os (os_id, servicos_id, quantidade, preco) VALUES (4, 1, 1, 10)');

        $porId = array_column($model->listar([], 10, 0), null, 'idOs');

        $this->assertEqualsWithDelta(150.0, $porId[4]->total, 0.001);
        $this->assertEqualsWithDelta(260.0, $porId[1]->total, 0.001, 'As outras OS não mudam.');
    }

    public function testServicosFracionariosArredondamPorLinhaAntesDaSoma(): void
    {
        $model = $this->model();
        $this->db->query("INSERT INTO os (dataInicial, dataFinal, descricaoProduto, status, faturado, valor_desconto, clientes_id, usuarios_id) VALUES ('2026-11-01', '2026-11-01', 'ACH026 rounding', 'Aberto', 0, 0, 1, 1)");
        $osId = (int) $this->db->insert_id();
        $quantidades = [1.4999, 1.5, 1.5001, 1.5];
        foreach ($quantidades as $quantidade) {
            $this->db->insert('servicos_os', [
                'os_id' => $osId,
                'servicos_id' => 1,
                'quantidade' => $quantidade,
                'preco' => 1.01,
                'desconto' => 0,
            ]);
        }
        $this->db->insert('produtos_os', ['os_id' => $osId, 'produtos_id' => 1, 'quantidade' => 2, 'preco' => 10, 'subTotal' => 20]);

        // A referência usa os operandos devolvidos pelo próprio SQLite e o round() do PHP, não a expressão SQL de produção.
        $linhasServico = $this->db->where('os_id', $osId)->order_by('idServicos_os')->get('servicos_os')->result();
        $arredondados = array_map(static fn ($linha): float => round((float) $linha->preco * (float) $linha->quantidade, 2), $linhasServico);
        $this->assertSame([1.51, 1.52, 1.52, 1.52], $arredondados);

        $linha = array_column($model->listar([], 10, 0), null, 'idOs')[$osId];
        $this->assertEqualsWithDelta(6.07, (float) $linha->totalServicos, 0.000001);
        $this->assertEqualsWithDelta(20.0, (float) $linha->totalProdutos, 0.000001);
        $this->assertEqualsWithDelta(26.07, (float) $linha->total, 0.000001);
        $this->assertNotEqualsWithDelta(26.06, (float) $linha->total, 0.000001, 'Arredondar só depois de somar as linhas deve falhar este oráculo.');
    }

    public function testPesquisaPorClienteDocumentoEquipamentoENumero(): void
    {
        $model = $this->model();

        $this->assertSame([3, 1], $this->ids($model->listar(['pesquisa' => 'Ana'], 10, 0)));
        $this->assertSame([3, 1], $this->ids($model->listar(['pesquisa' => '111.111'], 10, 0)));
        $this->assertSame([4, 1], $this->ids($model->listar(['pesquisa' => 'Notebook'], 10, 0)));
        $this->assertSame([2], $this->ids($model->listar(['pesquisa' => '2'], 10, 0)));
        // % e _ da busca são literais, não curingas.
        $this->assertSame([2], $this->ids($model->listar(['pesquisa' => '100%'], 10, 0)));
        $this->assertSame([], $model->listar(['pesquisa' => "x' OR '1'='1"], 10, 0));
        $this->assertSame(2, $model->contar(['pesquisa' => 'Notebook']));
    }

    public function testNumeroDaOsEntraNaPesquisaSemAnularOsOutrosFiltros(): void
    {
        $model = $this->model();

        // "3" casa com a OS 3 (Faturado); com o filtro de status Aberto, nada.
        $this->assertContains(3, $this->ids($model->listar(['pesquisa' => '3'], 10, 0)));
        $this->assertSame([], $model->listar(['pesquisa' => '3', 'status' => 'Aberto'], 10, 0));
    }

    public function testFiltrosDeStatusEDatas(): void
    {
        $model = $this->model();

        $this->assertSame([2], $this->ids($model->listar(['status' => 'Orçamento'], 10, 0)));
        $this->assertSame([4, 2, 1], $this->ids($model->listar(['de' => '2026-10-01'], 10, 0)));
        $this->assertSame([4, 3, 1], $this->ids($model->listar(['ate' => '2026-10-05'], 10, 0)));
        $this->assertSame(2, $model->contar(['de' => '2026-10-01', 'ate' => '2026-10-05']));
    }

    public function testStatusVisiveisSoValemSemPesquisaNemStatus(): void
    {
        $model = $this->model();
        $visiveis = ['Aberto', 'Orçamento'];

        $this->assertSame([2, 1], $this->ids($model->listar([], 10, 0, $visiveis)));
        $this->assertSame(2, $model->contar([], $visiveis));
        // Com pesquisa ou status explícito, a lista configurada não restringe.
        $this->assertSame([4, 1], $this->ids($model->listar(['pesquisa' => 'Notebook'], 10, 0, $visiveis)));
        $this->assertSame([4], $this->ids($model->listar(['status' => 'Cancelado'], 10, 0, $visiveis)));
    }

    public function testPaginacaoUsaLimiteEOffsetComOsFiltros(): void
    {
        $model = $this->model();

        $this->assertSame([4, 3], $this->ids($model->listar([], 2, 0)));
        $this->assertSame([2, 1], $this->ids($model->listar([], 2, 2)));
        $this->assertSame([1], $this->ids($model->listar(['pesquisa' => 'Ana'], 1, 1)));
    }

    public function testExcluirFaturaPeloVinculoEPelasDescricoes(): void
    {
        $model = $this->model();
        foreach (['Fatura de OS Nº: 3 ', 'Fatura de OS Nº: 3', 'Fatura de OS - #3', 'Fatura de OS Nº: 30 ', 'Outro lançamento'] as $descricao) {
            $this->db->query('INSERT INTO lancamentos (descricao) VALUES (?)', [$descricao]);
        }

        $model->excluirFatura(3, 5);

        $restantes = array_column($this->db->query('SELECT descricao FROM lancamentos ORDER BY idLancamentos')->result_array(), 'descricao');
        $this->assertSame(['Fatura de OS Nº: 30 '], $restantes);
    }

    public function testExcluirFaturaPreservaLancamentosBaixados(): void
    {
        $model = $this->model();
        $this->db->query('INSERT INTO lancamentos (descricao, baixado) VALUES (?, 1)', ['Fatura de OS Nº: 3']);
        $this->db->query('INSERT INTO lancamentos (descricao, baixado) VALUES (?, 0)', ['Fatura de OS - #3']);

        $this->assertTrue($model->faturaBaixada(3, null));
        $this->assertFalse($model->faturaBaixada(4, null));

        $model->excluirFatura(3, null);

        $restantes = array_column($this->db->query('SELECT descricao FROM lancamentos')->result_array(), 'descricao');
        $this->assertSame(['Fatura de OS Nº: 3'], $restantes);
    }

    public function testFiltrosDaListagemSaoOsStatusDeOs(): void
    {
        $this->assertSame(array_keys(OS_STATUS_VARIANTES), Os::FILTROS['status']);
        $this->assertSame(['pesquisa', 'status', 'de', 'ate', 'financeiro', 'saldo', 'entrega', 'fila'], array_keys(Os::FILTROS));
    }

    public function testEntregaFiltraAntesDePaginarEPreservaCorrecoes(): void
    {
        $env = $_ENV;
        try {
            $_ENV['TRIFASE_UI_PILOTO_ENABLED'] = 'true';
            $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'true';
            $model = $this->model();
            $this->db->query('CREATE TABLE trifase_entregas_estado (os_id INTEGER PRIMARY KEY, evento_id INTEGER)');
            $this->db->query('CREATE TABLE trifase_entregas_eventos (id INTEGER PRIMARY KEY, os_id INTEGER, entregue_em TEXT)');
            $this->db->data_cache = [];
            $this->db->where_in('idOs', [1, 2])->update('os', ['status' => 'Finalizado']);
            $this->db->where('idOs', 3)->update('os', ['status' => 'Cancelado']);
            $this->db->where('idOs', 4)->update('os', ['status' => 'Aberto']);
            $this->db->insert('trifase_entregas_eventos', ['id' => 10, 'os_id' => 1, 'entregue_em' => '2026-11-10 14:30:00']);
            $this->db->insert('trifase_entregas_estado', ['os_id' => 1, 'evento_id' => 10]);
            $this->db->insert('trifase_entregas_estado', ['os_id' => 3, 'evento_id' => null]);
            $antes = $this->db->get('os')->result_array();
            $this->assertSame(2, $model->contar(['entrega' => 'pendente'], ['Aberto']));
            $this->assertSame([3], array_map(static fn ($o) => (int) $o->idOs, $model->listar(['entrega' => 'pendente'], 1, 0, ['Aberto'])));
            $this->assertSame([2], array_map(static fn ($o) => (int) $o->idOs, $model->listar(['entrega' => 'pendente'], 1, 1)));
            $this->assertSame(3, $model->contar(['entrega' => 'todas']));
            $entregue = $model->listar(['entrega' => 'entregue'], 10, 0);
            $this->assertCount(1, $entregue);
            $this->assertSame('Entregue em 10/11/2026', trifaseEntregaRotulo($entregue[0]));
            $this->assertSame('Aguardando retirada', trifaseEntregaRotulo((object) ['status' => 'Cancelado']));
            $this->assertSame('—', trifaseEntregaRotulo((object) ['status' => 'Aberto']));
            $this->db->where('os_id', 1)->delete('trifase_entregas_estado');
            $this->assertSame(0, $model->contar(['entrega' => 'entregue']));
            $this->assertSame(3, $model->contar(['entrega' => 'pendente']));
            $this->assertSame(1, $this->db->count_all('trifase_entregas_eventos'));
            $this->assertSame($antes, $this->db->get('os')->result_array());
            $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'false';
            $this->assertFalse(trifaseEntregaConsultaDisponivel($this->db));
        } finally {
            $_ENV = $env;
        }
    }

    public function testTextoCurtoTiraHtmlECorta(): void
    {
        $this->assertSame('Notebook Dell', osTextoCurto('<p>Notebook <b>Dell</b></p>'));
        $this->assertSame('Tela & teclado', osTextoCurto('Tela &amp; teclado'));
        $this->assertSame('linha 1 linha 2', osTextoCurto("linha 1<br>linha   2\n"));
        $this->assertSame('abcd…', osTextoCurto('abcdefghij', 5));
        $this->assertSame('', osTextoCurto(null));
        $this->assertSame('alert(1)', osTextoCurto('<script>alert(1)</script>'));
    }

    public function testEditavelSegueARegraDoIsEditable(): void
    {
        $aberta = (object) ['status' => 'Aberto', 'faturado' => 0];
        $faturada = (object) ['status' => 'Faturado', 'faturado' => 1];
        $cancelada = (object) ['status' => 'Cancelado', 'faturado' => 0];
        $marcadaFaturada = (object) ['status' => 'Finalizado', 'faturado' => '1'];

        $this->assertTrue(osEditavel($aberta, true, false));
        $this->assertFalse(osEditavel($aberta, false, true));
        $this->assertFalse(osEditavel($faturada, true, false));
        $this->assertFalse(osEditavel($cancelada, true, false));
        $this->assertFalse(osEditavel($marcadaFaturada, true, false));
        $this->assertTrue(osEditavel($faturada, true, true));
    }

    public function testStatusVisiveisDaConfiguracao(): void
    {
        $this->assertSame(['Aberto', 'Orçamento'], osStatusVisiveis('["Aberto","Orçamento"]'));
        $this->assertNull(osStatusVisiveis('[]'));
        $this->assertNull(osStatusVisiveis('não é json'));
        $this->assertNull(osStatusVisiveis(null));
        $this->assertSame(['Aberto'], osStatusVisiveis('["Aberto", "", 3]'));
    }

    public function testArquivosDosAnexosSoDentroDaPastaDeAnexos(): void
    {
        $raiz = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mapos-anexos-' . bin2hex(random_bytes(4));
        $pasta = $raiz . DIRECTORY_SEPARATOR . '10-2026' . DIRECTORY_SEPARATOR . 'OS-1';
        mkdir($pasta . DIRECTORY_SEPARATOR . 'thumbs', 0777, true);
        file_put_contents($pasta . DIRECTORY_SEPARATOR . 'a.jpg', 'x');
        file_put_contents($pasta . DIRECTORY_SEPARATOR . 'thumbs' . DIRECTORY_SEPARATOR . 'thumb_a.jpg', 'x');
        $fora = tempnam(sys_get_temp_dir(), 'fora');

        $anexos = [
            (object) ['path' => $pasta, 'anexo' => 'a.jpg', 'thumb' => 'thumb_a.jpg'],
            // path adulterado apontando para fora da pasta de anexos
            (object) ['path' => dirname($fora), 'anexo' => basename($fora), 'thumb' => ''],
            // nome com ../ é reduzido ao basename
            (object) ['path' => $pasta, 'anexo' => '../../../' . basename($fora), 'thumb' => null],
            // arquivo que não existe mais
            (object) ['path' => $pasta, 'anexo' => 'sumiu.pdf', 'thumb' => ''],
        ];

        $arquivos = osArquivosDosAnexos($anexos, $raiz);

        $this->assertSame([
            realpath($pasta . DIRECTORY_SEPARATOR . 'a.jpg'),
            realpath($pasta . DIRECTORY_SEPARATOR . 'thumbs' . DIRECTORY_SEPARATOR . 'thumb_a.jpg'),
        ], $arquivos);
        $this->assertSame([], osArquivosDosAnexos($anexos, $raiz . '-nao-existe'));

        unlink($fora);
        unlink($pasta . DIRECTORY_SEPARATOR . 'thumbs' . DIRECTORY_SEPARATOR . 'thumb_a.jpg');
        unlink($pasta . DIRECTORY_SEPARATOR . 'a.jpg');
        rmdir($pasta . DIRECTORY_SEPARATOR . 'thumbs');
        rmdir($pasta);
        rmdir(dirname($pasta));
        rmdir($raiz);
    }

    public function testDescricoesDaFatura(): void
    {
        $this->assertSame(['Fatura de OS Nº: 7 ', 'Fatura de OS Nº: 7', 'Fatura de OS - #7'], osDescricoesDaFatura(7));
    }

    /**
     * A listagem segue o padrão das telas migradas e o excluir limpa tudo o que
     * é da OS.
     */
    public function testControllerEViewSeguemOPadrao(): void
    {
        $controller = (string) file_get_contents(APPPATH . 'controllers/Os.php');
        preg_match('/public function gerenciar\(\).*?\n    }\n/s', $controller, $gerenciar);
        preg_match('/public function excluir\(\).*?\n    }\n/s', $controller, $excluir);

        $this->assertNotEmpty($gerenciar);
        $this->assertStringContainsString("'Nova OS'", $gerenciar[0]);
        $this->assertNotEmpty($excluir);
        $this->assertStringContainsString("'anotacoes_os'", $excluir[0]);
        $this->assertStringContainsString('delete($tabela)', $excluir[0]);
        $this->assertStringContainsString('planejarAnexos(', $excluir[0]);
        $this->assertStringContainsString('finalizarAnexos(', $excluir[0]);
        $this->assertStringContainsString('excluirFatura(', $excluir[0]);
        $this->assertStringNotContainsString('osArquivosDosAnexos(', $excluir[0]);
        $this->assertStringNotContainsString('@unlink(', $excluir[0]);
        $this->assertStringNotContainsString('${', $excluir[0]);

        $view = (string) file_get_contents(APPPATH . 'views/os/os.php');
        $this->assertStringContainsString("component('modal-confirm'", $view);
        $this->assertStringContainsString('osStatusPill(', $view);
        $this->assertStringNotContainsString('excluir_notificacao', $view);
        $this->assertStringNotContainsString('<script', $view);
        $this->assertStringNotContainsString('bx-', $view);
    }
}
