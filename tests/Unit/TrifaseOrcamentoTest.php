<?php

require_once APPPATH . 'models/Trifase_orcamento_model.php';
require_once APPPATH . 'models/Trifase_entrega_model.php';
require_once APPPATH . 'database/migrations/20261102000000_trifase_entregas.php';
require_once APPPATH . 'database/migrations/20261102020000_trifase_orcamentos.php';
require_once APPPATH . 'database/migrations/20261119010000_trifase_orcamento_comunicacao.php';
require_once APPPATH . 'database/migrations/20261119020000_trifase_orcamento_regularizacao.php';
require_once APPPATH . 'database/migrations/20261124010000_trifase_orcamento_data_comunicacao.php';
require_once APPPATH . 'database/migrations/20261128020000_trifase_orcamento_ator.php';
require_once BASEPATH . 'database/DB_forge.php';
require_once BASEPATH . 'database/drivers/sqlite3/sqlite3_forge.php';

final class TrifaseOrcamentoTest extends MaposTestCase
{
    private Trifase_orcamento_model $modelo;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY, clientes_id INTEGER, status TEXT, faturado INTEGER, valor_desconto REAL, tipo_desconto TEXT, desconto REAL)');
        $this->db->insert('os', ['idOs' => 1, 'clientes_id' => 3, 'status' => 'Em Andamento', 'faturado' => 0, 'valor_desconto' => 145, 'tipo_desconto' => 'real', 'desconto' => 5]);
        $this->db->insert('os', ['idOs' => 2, 'clientes_id' => 4, 'status' => 'Aberto', 'faturado' => 0]);
        $this->db->query('CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY, descricao TEXT, precoVenda REAL, precoCompra REAL)');
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY, nome TEXT, preco REAL)');
        $this->db->query('CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY, os_id INTEGER, produtos_id INTEGER, preco REAL, quantidade REAL, subTotal REAL, desconto REAL, tipo_desconto TEXT)');
        $this->db->query('CREATE TABLE servicos_os (idServicos_os INTEGER PRIMARY KEY, os_id INTEGER, servicos_id INTEGER, preco REAL, quantidade REAL, subTotal REAL, desconto REAL, tipo_desconto TEXT)');
        $this->db->insert('produtos', ['idProdutos' => 1, 'descricao' => 'Peça de teste', 'precoVenda' => 30, 'precoCompra' => 7.13]);
        $this->db->insert('servicos', ['idServicos' => 1, 'nome' => 'Serviço de teste', 'preco' => 100]);
        $this->db->insert('produtos_os', ['idProdutos_os' => 1, 'os_id' => 1, 'produtos_id' => 1, 'preco' => 30, 'quantidade' => 2, 'subTotal' => 50, 'desconto' => 10, 'tipo_desconto' => 'real']);
        $this->db->insert('servicos_os', ['idServicos_os' => 1, 'os_id' => 1, 'servicos_id' => 1, 'preco' => 100, 'quantidade' => 1, 'subTotal' => 100, 'desconto' => 0]);
        $this->db->query('CREATE TABLE os_historico (os_id INTEGER, status_anterior TEXT, status_novo TEXT, usuarios_id INTEGER, data_hora TEXT)');
        $this->db->query('CREATE TABLE trifase_publico_links (os_id INTEGER, token_hash TEXT, expira_em INTEGER)');
        $this->token = str_repeat('a', 64);
        $this->db->insert('trifase_publico_links', ['os_id' => 1, 'token_hash' => hash('sha256', $this->token), 'expira_em' => time() + 86400]);
        $m = new class() extends Migration_trifase_orcamentos {
            public object $dbforge;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $m->up();
        $m->up();
        if ($this->name() !== 'testMigracaoComunicacaoAditivaPreservaLegadoAoExecutarDuasVezes') {
            $m = new class() extends Migration_trifase_orcamento_comunicacao {
                public object $dbforge;
            };
            $m->db = $this->db;
            $m->dbforge = new CI_DB_sqlite3_forge($this->db);
            $m->up();
        }
        if (! in_array($this->name(), ['testMigracaoComunicacaoAditivaPreservaLegadoAoExecutarDuasVezes', 'testMigracaoRegularizacaoPreservaLegado'], true)) {
            $this->migrarRegularizacao();
        }
        $m = new class() extends Migration_trifase_orcamento_data_comunicacao {
            public object $dbforge;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $m->up();
        $m->up();
        $this->migrarAtor();
        $this->migrarAtor();
        $this->modelo = new Trifase_orcamento_model();
        $this->modelo->db = $this->db;
    }

    private function entregar(string $chave = 'entrega'): array
    {
        $m = new class() extends Migration_trifase_entregas {
            public object $dbforge;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $m->up();
        $entregas = new Trifase_entrega_model();
        $entregas->db = $this->db;
        $id = $entregas->registrar(1, ['recebedor' => 'Cliente QA', 'entregue_em' => date('Y-m-d'),
            'itens' => 'Equipamento sintético', 'terceiro' => '0', 'confirmou_condicoes' => '1'], 7, $this->chave($chave));
        return [$entregas, $id];
    }

    public function testOrcamentoPublicadoDoClienteNaoExpõeOutraOsOuVersaoDesatualizada(): void
    {
        $this->assertTrue(method_exists($this->modelo, 'publicadoParaCliente'));
        $versao = $this->publicar();
        $this->assertNull($this->modelo->publicadoParaCliente(1, 4));
        $this->assertSame($versao, (int) $this->modelo->publicadoParaCliente(1, 3)->id);
        $this->db->where('idServicos_os', 1)->update('servicos_os', ['preco' => 99]);
        $this->assertNull($this->modelo->publicadoParaCliente(1, 3));
    }

    public function testPublicacaoAposEntregaPreservaVersaoAprovadaEConsultaMesmoSemFlag(): void
    {
        $versao = $this->publicar();
        $this->modelo->responder(1, $this->token, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('aprovada'));
        $this->entregar();
        $env = $_ENV;
        $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'false';
        try {
            foreach (['Em Andamento', 'Finalizado', 'Aberto', 'Estado personalizado'] as $status) {
                $this->db->where('idOs', 1)->update('os', ['status' => $status]);
                $antes = $this->estadoOperacional();
                $atual = (array) $this->modelo->atual(1);
                $eventos = $this->modelo->eventos(1);
                $links = $this->db->get('trifase_publico_links')->result_array();
                $decisao = (array) $this->modelo->decisao($versao);
                try {
                    $this->publicar('apos-entrega');
                    $this->fail('Publicou outra versão após entrega ativa');
                } catch (DomainException $e) {
                    $this->assertStringContainsString('entregue', $e->getMessage());
                }
                $this->assertSame($antes, $this->estadoOperacional());
                $this->assertSame($atual, (array) $this->modelo->atual(1));
                $this->assertSame($decisao, (array) $this->modelo->decisao($versao));
                $this->assertEquals($eventos, $this->modelo->eventos(1));
                $this->assertSame($links, $this->db->get('trifase_publico_links')->result_array());
                $this->assertCount(1, $this->modelo->historico(1));
                $this->assertSame($versao, (int) $this->modelo->publicado(1, $this->token)->id);
            }
        } finally {
            $_ENV = $env;
        }
    }

    public function testReenvioDePublicacaoAnteriorAEntregaNaoDuplicaNemAceitaPayloadDiferente(): void
    {
        $versao = $this->publicar();
        $this->entregar();
        $antes = $this->estadoOperacional();
        $eventos = $this->modelo->eventos(1);
        $this->assertSame($versao, $this->publicar());
        $this->assertSame($antes, $this->estadoOperacional());
        $this->assertEquals($eventos, $this->modelo->eventos(1));
        $this->assertCount(1, $this->modelo->historico(1));
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Chave já utilizada com outros dados.');
        $this->modelo->publicar(1, $this->modelo->hash($this->retrato()), 7, $this->chave('publicar'), ['diagnostico' => 'Outro diagnóstico']);
    }

    public static function quebrasDeLinha(): array
    {
        return ['normal LF' => [false, "\n"], 'normal CRLF' => [false, "\r\n"],
            'tardia LF' => [true, "\n"], 'tardia CRLF' => [true, "\r\n"]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('quebrasDeLinha')]
    public function testComunicacaoMultilinhaNormalizaAntesDoLimiteEHash(bool $tardia, string $quebra): void
    {
        $versao = $this->publicar();
        if ($tardia) {
            $this->entregar();
        }
        $fim = "\nConversa registrada.\nFim";
        $canonico = str_repeat('é', 2000 - mb_strlen($fim)) . $fim;
        $texto = str_replace("\n", $quebra, $canonico);
        $dados = ['canal' => 'whatsapp', 'comunicado_em' => date('Y-m-d\TH:i'), 'observacao' => $texto];
        if ($tardia) {
            $dados['justificativa'] = $texto;
        }
        $metodo = $tardia ? 'registrarRegularizacao' : 'registrarRespostaInterna';
        $chave = $this->chave('multilinha');
        $this->modelo->$metodo(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, $dados);
        $evento = (array) $this->modelo->decisao($versao);
        $this->assertSame($canonico, $evento['observacao']);
        $this->assertSame(2000, mb_strlen($evento['observacao']));
        $this->assertSame($tardia ? $canonico : null, $evento['justificativa']);
        $dados['observacao'] = $canonico;
        if ($tardia) {
            $dados['justificativa'] = $canonico;
        }
        $this->modelo->$metodo(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, $dados);
        $this->assertSame($evento, (array) $this->modelo->decisao($versao));
        $this->assertCount(2, $this->modelo->eventos(1));
    }

    public function testMultilinhaContinuaNegandoControlesBidiUtf8ETamanhoSemEfeitos(): void
    {
        $versao = $this->publicar();
        $this->entregar();
        $dados = ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i'), 'observacao' => 'Nota válida', 'justificativa' => 'Motivo válido'];
        $invalidos = [null, [], 1, "\xff", str_repeat('é', 2001)];
        foreach (array_merge(range(0, 31), [127], range(128, 159), range(0x202a, 0x202e), range(0x2066, 0x2069)) as $controle) {
            if ($controle !== 10) {
                $invalidos[] = 'Texto' . mb_chr($controle, 'UTF-8') . 'inválido';
            }
        }
        $antes = $this->estadoOperacional();
        foreach (['observacao', 'justificativa'] as $campo) {
            foreach ($invalidos as $valor) {
                try {
                    $this->modelo->registrarRegularizacao(1, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('controle'), 7, array_replace($dados, [$campo => $valor]));
                    $this->fail('Aceitou valor proibido em ' . $campo);
                } catch (DomainException $e) {
                    $this->assertNull($this->modelo->decisao($versao));
                    $this->assertSame($antes, $this->estadoOperacional());
                    $this->assertCount(1, $this->modelo->eventos(1));
                }
            }
        }
    }

    public function testEntregaAtivaBloqueiaLinkPublicoMasPermiteLancamentoDaEquipe(): void
    {
        $versao = $this->publicar();
        [$entregas, $entrega] = $this->entregar();
        $antes = $this->db->get('os')->result_array();
        try {
            $this->modelo->responder(1, $this->token, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('publica'));
            $this->fail('Aceitou decisão pelo link após entrega ativa');
        } catch (DomainException $e) {
            $this->assertStringContainsString('entregue', $e->getMessage());
            $this->assertNull($this->modelo->decisao($versao));
        }
        // A equipe pode lançar o fato depois da entrega, preservando status e entrega.
        $this->modelo->registrarRespostaInterna(
            1,
            $versao,
            'aprovar',
            'Cliente QA',
            '1',
            $this->chave('interna'),
            7,
            ['canal' => 'presencial', 'comunicado_em' => date('Y-m-d')]
        );
        $this->assertSame('aprovar', $this->modelo->decisao($versao)->tipo);
        $this->assertSame($antes, $this->db->get('os')->result_array());
        $this->assertSame($entrega, (int) $entregas->ativa(1)->id);
        $this->assertNotNull($this->modelo->publicado(1, $this->token));
        $this->assertCount(2, $this->modelo->eventos(1));
    }

    public function testOsAbertaAprovadaFinalizadaEEntregueNoMesmoDiaNaoTemConflitoTemporal(): void
    {
        $hoje = date('Y-m-d');
        $this->db->query('ALTER TABLE os ADD COLUMN dataInicial TEXT');
        $this->db->where('idOs', 1)->update('os', ['dataInicial' => $hoje, 'status' => 'Aberto']);
        $versao = $this->publicar('mesmo-dia');
        $this->modelo->registrarRespostaInterna(
            1,
            $versao,
            'aprovar',
            'Cliente QA',
            '1',
            $this->chave('aprovacao-mesmo-dia'),
            7,
            ['canal' => 'presencial', 'comunicado_em' => $hoje]
        );
        $this->assertSame('Aprovado', $this->db->where('idOs', 1)->get('os')->row()->status);
        $this->db->where('idOs', 1)->update('os', ['status' => 'Finalizado']);
        [$entregas, $entrega] = $this->entregar('entrega-mesmo-dia');
        $evento = $this->db->where('id', $entrega)->get('trifase_entregas_eventos')->row();
        $this->assertSame($hoje . ' 00:00:00', $evento->entregue_em);
        $this->assertSame($hoje, substr($evento->entregue_em, 0, 10));
        $this->assertSame('Finalizado', $this->db->where('idOs', 1)->get('os')->row()->status);
        $this->assertSame($entrega, (int) $entregas->ativa(1)->id);
        try {
            $this->modelo->responder(1, $this->token, $versao, 'recusar', 'Cliente QA', '1', $this->chave('link-mesmo-dia'));
            $this->fail('Aceitou decisão pelo link após entrega no mesmo dia');
        } catch (DomainException $e) {
            $this->assertStringContainsString('entregue', $e->getMessage());
        }
    }

    public function testReenvioDeDecisaoAnteriorAEntregaNaoDuplicaEConflitoPermaneceNegado(): void
    {
        $versao = $this->publicar();
        $chave = $this->chave('antes-entrega');
        $this->modelo->responder(1, $this->token, $versao, 'aprovar', 'Cliente QA', '1', $chave);
        $decisao = (array) $this->modelo->decisao($versao);
        $this->entregar();
        $this->modelo->responder(1, $this->token, $versao, 'aprovar', 'Cliente QA', '1', $chave);
        $this->assertSame($decisao, (array) $this->modelo->decisao($versao));
        $this->assertCount(2, $this->modelo->eventos(1));
        $this->expectException(DomainException::class);
        $this->modelo->responder(1, $this->token, $versao, 'recusar', 'Cliente QA', '1', $chave);
    }

    public function testReenvioInternoAposEntregaPreservaMetadadosEOperadorSemNovoEvento(): void
    {
        $versao = $this->publicar();
        $dados = ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i'), 'observacao' => 'Referência interna QA'];
        $chave = $this->chave('interna-antes-entrega');
        $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, $dados);
        $evento = (array) $this->modelo->decisao($versao);
        [$entregas, $entrega] = $this->entregar();
        $antes = $this->estadoOperacional();
        $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, $dados);
        $this->assertSame($evento, (array) $this->modelo->decisao($versao));
        $this->assertCount(2, $this->modelo->eventos(1));
        $this->assertSame($antes, $this->estadoOperacional());
        $this->assertSame($entrega, (int) $entregas->ativa(1)->id);
        $this->expectException(DomainException::class);
        $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, array_replace($dados, ['canal' => 'whatsapp']));
    }

    public function testCorrecaoDeEntregaReavaliaVersaoETokenSemAceitarFormularioObsoleto(): void
    {
        $antiga = $this->publicar();
        [$entregas, $entrega] = $this->entregar();
        $entregas->cancelar(1, $entrega, 'Entrega registrada por engano', 7, $this->chave('corrigir-entrega'));
        $nova = $this->publicar('nova-versao');
        $this->assertNotSame($antiga, $nova);
        $this->assertCount(2, $this->db->get('trifase_entregas_eventos')->result());
        try {
            $this->modelo->responder(1, $this->token, $antiga, 'aprovar', 'Cliente QA', '1', $this->chave('obsoleta'));
            $this->fail('Aceitou versão obsoleta após correção');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao($antiga));
        }
        $this->modelo->responder(1, $this->token, $nova, 'recusar', 'Cliente QA', '1', $this->chave('apos-correcao'));
        $this->assertSame('recusar', $this->modelo->decisao($nova)->tipo);
        $this->assertNull($entregas->ativa(1));
    }

    public function testEntregaPermaneceBloqueandoMesmoComFeatureFlagDesligada(): void
    {
        $versao = $this->publicar();
        $this->entregar();
        $env = $_ENV;
        $_ENV['TRIFASE_ENTREGAS_ENABLED'] = 'false';
        try {
            $this->expectException(DomainException::class);
            $this->modelo->responder(1, $this->token, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('flag-desligada'));
        } finally {
            $_ENV = $env;
        }
    }

    public function testRegularizacaoExigeEntregaAtiva(): void
    {
        $versao = $this->publicar();
        $this->expectException(DomainException::class);
        $this->modelo->registrarRegularizacao(
            1,
            $versao,
            'aprovar',
            'Cliente QA',
            '1',
            $this->chave('tardia'),
            7,
            ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i'), 'justificativa' => 'Registro atrasado']
        );
    }

    public function testRegularizacaoPersisteTresCanaisEDecisoesSemAlterarOperacao(): void
    {
        foreach (['telefone', 'whatsapp', 'presencial'] as $canal) {
            foreach (['aprovar', 'recusar'] as $tipo) {
                $versao = $this->publicar($canal . $tipo);
                $this->db->where('id', $versao)->update('trifase_orcamento_versoes', ['criado_em' => date('Y-m-d H:i:s', time() - 7200)]);
                [$entregas, $entrega] = $this->entregar('entrega-' . $canal . $tipo);
                $dados = ['canal' => $canal, 'comunicado_em' => date('Y-m-d\TH:i', time() - 3600), 'justificativa' => 'Registro atrasado', 'observacao' => 'Cliente confirmou'];
                $antes = $this->estadoOperacional();
                $inicio = date('Y-m-d H:i:s');
                $chave = $this->chave('tardia-' . $canal . $tipo);
                $this->modelo->registrarRegularizacao(1, $versao, $tipo, 'Cliente QA', '1', $chave, 7, $dados);
                $evento = (array) $this->modelo->decisao($versao);
                $this->modelo->registrarRegularizacao(1, $versao, $tipo, 'Cliente QA', '1', $chave, 7, $dados);
                $this->assertSame($evento, (array) $this->modelo->decisao($versao));
                $this->assertSame(1, (int) $evento['regularizacao_tardia']);
                $this->assertSame($canal, $evento['canal']);
                $this->assertSame($tipo, $evento['tipo']);
                $this->assertSame($dados['justificativa'], $evento['justificativa']);
                $this->assertGreaterThan(0, (int) $evento['entrega_id']);
                $this->assertGreaterThanOrEqual($inicio, $evento['criado_em']);
                $this->assertLessThanOrEqual(date('Y-m-d H:i:s'), $evento['criado_em']);
                $this->assertSame($antes, $this->estadoOperacional());
                $entregas->cancelar(1, $entrega, 'Entrega sintética encerrada para próximo caso', 7, $this->chave('corrigir-' . $canal . $tipo));
            }
        }
    }

    private function migrarRegularizacao(): void
    {
        $m = new class() extends Migration_trifase_orcamento_regularizacao {
            public object $dbforge;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $m->up();
    }

    public function testMigracaoRegularizacaoPreservaLegado(): void
    {
        $versao = $this->publicar();
        $this->modelo->registrarRespostaInterna(
            1,
            $versao,
            'aprovar',
            'Cliente QA',
            '1',
            $this->chave('legado'),
            7,
            ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i')]
        );
        $antes = (array) $this->modelo->decisao($versao);
        $this->migrarRegularizacao();
        $this->migrarRegularizacao();
        $depois = (array) $this->modelo->decisao($versao);
        $this->assertSame(0, (int) $depois['regularizacao_tardia']);
        $this->assertNull($depois['justificativa']);
        $this->assertNull($depois['entrega_id']);
        unset($depois['regularizacao_tardia'], $depois['justificativa'], $depois['entrega_id']);
        $this->assertSame($antes, $depois);
    }

    public function testRegularizacaoRejeitaDadosInvalidosESegundaDecisao(): void
    {
        $versao = $this->publicar();
        $this->db->where('id', $versao)->update('trifase_orcamento_versoes', ['criado_em' => date('Y-m-d H:i:s', time() - 7200)]);
        $this->entregar();
        $dados = ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i', time() - 3600), 'justificativa' => 'Registro atrasado'];
        $invalidos = [];
        foreach ([null, [], 1, '', 'abcd', str_repeat('é', 2001), "motivo\0", "motivo\r", "\xff", "motivo\u{202e}"] as $valor) {
            $invalidos[] = array_replace($dados, ['justificativa' => $valor]);
        }
        foreach (['2026-02-30T10:00', '2026-11-19 10:00', [], date('Y-m-d\TH:i', time() + 120)] as $valor) {
            $invalidos[] = array_replace($dados, ['comunicado_em' => $valor]);
        }
        $invalidos[] = array_replace($dados, ['canal' => 'email']);
        $invalidos[] = array_replace($dados, ['observacao' => "nota\u{202e}"]);
        $antes = $this->estadoOperacional();
        foreach ($invalidos as $invalido) {
            try {
                $this->modelo->registrarRegularizacao(1, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('invalida'), 7, $invalido);
                $this->fail('Aceitou dados inválidos');
            } catch (DomainException $e) {
                $this->assertNull($this->modelo->decisao($versao));
                $this->assertSame($antes, $this->estadoOperacional());
            }
        }
        foreach ([0, -1] as $usuario) {
            try {
                $this->modelo->registrarRegularizacao(1, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('operador'), $usuario, $dados);
                $this->fail('Aceitou operador inválido');
            } catch (DomainException $e) {
                $this->assertNull($this->modelo->decisao($versao));
            }
        }
        $chave = $this->chave('decisao-tardia');
        $this->modelo->registrarRegularizacao(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, $dados);
        $evento = (array) $this->modelo->decisao($versao);
        foreach (['canal' => 'whatsapp', 'comunicado_em' => date('Y-m-d\TH:i', time() - 1800), 'justificativa' => 'Outro motivo', 'observacao' => 'Nova nota'] as $campo => $valor) {
            try {
                $this->modelo->registrarRegularizacao(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, array_replace($dados, [$campo => $valor]));
                $this->fail('Aceitou conflito de metadados');
            } catch (DomainException $e) {
                $this->assertSame('Chave já utilizada com outros dados.', $e->getMessage());
                $this->assertSame($evento, (array) $this->modelo->decisao($versao));
            }
        }
        foreach (['aprovar', 'recusar'] as $tipo) {
            try {
                $this->modelo->registrarRegularizacao(1, $versao, $tipo, 'Cliente QA', '1', $this->chave('segunda-' . $tipo), 7, $dados);
                $this->fail('Aceitou segunda decisão');
            } catch (DomainException $e) {
                $this->assertSame($evento, (array) $this->modelo->decisao($versao));
            }
        }
    }

    public function testRegularizacaoLimitaComunicacaoPelaEntregaEAceitaMesmoMinuto(): void
    {
        $versao = $this->publicar();
        $this->db->where('id', $versao)->update('trifase_orcamento_versoes', ['criado_em' => date('Y-m-d H:i:s', time() - 7200)]);
        [, $entrega] = $this->entregar();
        // Precisão de dia: a comparação é pela data, não pelo horário.
        $this->db->where('id', $entrega)->update('trifase_entregas_eventos', ['entregue_em' => date('Y-m-d H:i:00', strtotime('-1 day'))]);
        $dados = ['canal' => 'presencial', 'comunicado_em' => date('Y-m-d'), 'justificativa' => 'Registro atrasado'];
        try {
            $this->modelo->registrarRegularizacao(1, $versao, 'recusar', 'Cliente QA', '1', $this->chave('posterior'), 7, $dados);
            $this->fail('Aceitou comunicação posterior à entrega');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao($versao));
        }
        $dados['comunicado_em'] = date('Y-m-d', strtotime('-1 day'));
        $this->modelo->registrarRegularizacao(1, $versao, 'recusar', 'Cliente QA', '1', $this->chave('mesmo-minuto'), 7, $dados);
        $this->assertSame($entrega, (int) $this->modelo->decisao($versao)->entrega_id);
    }

    public function testRegularizacaoRejeitaVersaoSubstituidaRetiradaOuCancelada(): void
    {
        $antiga = $this->publicar();
        $versao = $this->publicar('nova');
        $this->entregar();
        $dados = ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i'), 'justificativa' => 'Registro atrasado'];
        foreach (['substituida', 'retirada', 'cancelada'] as $caso) {
            $this->db->where('os_id', 1)->update('trifase_orcamento_estado', ['ativo' => $caso === 'retirada' ? 0 : 1]);
            $this->db->where('idOs', 1)->update('os', ['status' => $caso === 'cancelada' ? 'Cancelado' : 'Finalizado']);
            try {
                $this->modelo->registrarRegularizacao(1, $caso === 'substituida' ? $antiga : $versao, 'aprovar', 'Cliente QA', '1', $this->chave($caso), 7, $dados);
                $this->fail('Aceitou versão indisponível');
            } catch (DomainException $e) {
                $this->assertNull($this->modelo->decisao($versao));
                $this->assertNull($this->modelo->decisao($antiga));
            }
        }
    }

    public function testRegularizacaoFalhaNoInsertReverteTudo(): void
    {
        $versao = $this->publicar();
        $this->entregar();
        $antes = $this->estadoOperacional();
        $eventos = $this->modelo->eventos(1);
        $this->db->db_debug = false;
        $this->db->query("CREATE TRIGGER falha_tardia BEFORE INSERT ON trifase_orcamento_eventos BEGIN UPDATE os SET status = 'ALTERADO'; SELECT RAISE(FAIL, 'falha tardia'); END");
        set_error_handler(static fn ($nivel, $mensagem) => $mensagem === 'SQLite3::exec(): falha tardia');
        try {
            $this->modelo->registrarRegularizacao(
                1,
                $versao,
                'aprovar',
                'Cliente QA',
                '1',
                $this->chave('falha-tardia'),
                7,
                ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i'), 'justificativa' => 'Registro atrasado']
            );
            $this->fail('Aceitou falha no insert');
        } catch (RuntimeException $e) {
            $this->assertSame($antes, $this->estadoOperacional());
            $this->assertEquals($eventos, $this->modelo->eventos(1));
            $this->assertNull($this->modelo->decisao($versao));
        } finally {
            restore_error_handler();
        }
    }

    public function testRegularizacaoPreservaTodasEtapasTecnicasEInicioMinutoVersao(): void
    {
        foreach (['Aberto', 'Orçamento', 'Negociação', 'Orçamento recusado', 'Aprovado', 'Em Andamento', 'Finalizado', 'Estado personalizado'] as $indice => $status) {
            $versao = $this->publicar('etapa-' . $indice);
            [$entregas, $entrega] = $this->entregar('entrega-etapa-' . $indice);
            $minuto = date('Y-m-d H:i:00', time() - 60);
            $this->db->where('id', $versao)->update('trifase_orcamento_versoes', ['criado_em' => substr($minuto, 0, 17) . '59']);
            $this->db->where('idOs', 1)->update('os', ['status' => $status]);
            $antes = $this->estadoOperacional();
            $this->modelo->registrarRegularizacao(
                1,
                $versao,
                'aprovar',
                'Cliente QA',
                '1',
                $this->chave('status-' . $indice),
                7,
                ['canal' => 'telefone', 'comunicado_em' => str_replace(' ', 'T', substr($minuto, 0, 16)), 'justificativa' => str_repeat('é', 2000)]
            );
            $this->assertSame($antes, $this->estadoOperacional());
            $this->assertSame($minuto, $this->modelo->decisao($versao)->comunicado_em);
            $entregas->cancelar(1, $entrega, 'Entrega sintética encerrada para próximo caso', 7, $this->chave('corrigir-etapa-' . $indice));
        }
        $metodo = new ReflectionMethod(Trifase_orcamento_model::class, 'registrarRegularizacao');
        $this->assertTrue($metodo->isPublic());
        $this->assertSame(8, $metodo->getNumberOfRequiredParameters());
        $this->assertSame('void', (string) $metodo->getReturnType());
    }

    public function testRegularizacaoNegaDecisaoNormalPreexistenteEEntregaCancelada(): void
    {
        $versao = $this->publicar();
        $this->modelo->responder(1, $this->token, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('normal-anterior'));
        [$entregas, $entrega] = $this->entregar();
        $dados = ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i'), 'justificativa' => 'Registro atrasado'];
        $evento = (array) $this->modelo->decisao($versao);
        try {
            $this->modelo->registrarRegularizacao(1, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('segunda-tardia'), 7, $dados);
            $this->fail('Aceitou decisão anterior');
        } catch (DomainException $e) {
            $this->assertSame($evento, (array) $this->modelo->decisao($versao));
        }
        $entregas->cancelar(1, $entrega, 'Entrega registrada por engano', 7, $this->chave('cancelar-entrega'));
        $nova = $this->publicar('apos-decisao');
        $this->expectException(DomainException::class);
        $this->modelo->registrarRegularizacao(1, $nova, 'aprovar', 'Cliente QA', '1', $this->chave('cancelada-tardia'), 7, $dados);
    }

    private function estadoOperacional(): array
    {
        $estado = [];
        foreach (['os', 'os_historico', 'produtos', 'produtos_os', 'servicos_os', 'trifase_entregas_estado', 'trifase_entregas_eventos'] as $tabela) {
            $estado[$tabela] = $this->db->get($tabela)->result_array();
        }
        return $estado;
    }

    private function chave(string $id): string
    {
        return str_pad($id, 24, '_');
    }
    private function retrato(): array
    {
        return $this->modelo->retrato($this->db->where('idOs', 1)->get('os')->row());
    }
    private function publicar(string $chave = 'publicar'): int
    {
        return $this->modelo->publicar(1, $this->modelo->hash($this->retrato()), 7, $this->chave($chave));
    }

    public function testMigracaoComunicacaoAditivaPreservaLegadoAoExecutarDuasVezes(): void
    {
        $versao = $this->publicar();
        $this->db->insert('trifase_orcamento_eventos', ['os_id' => 1, 'versao_id' => $versao,
            'tipo' => 'recusar', 'nome' => 'Cliente legado', 'usuario_id' => 7, 'decisao_versao' => $versao,
            'criado_em' => '2026-01-01 10:00:00', 'operacao' => $this->chave('legado'), 'payload_hash' => str_repeat('a', 64)]);
        $antes = (array) $this->modelo->decisao($versao);
        $arquivo = APPPATH . 'database/migrations/20261119010000_trifase_orcamento_comunicacao.php';
        $this->assertFileExists($arquivo);
        require_once $arquivo;
        $m = new class() extends Migration_trifase_orcamento_comunicacao {
            public object $dbforge;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $m->up();
        $m->up();
        $depois = (array) $this->modelo->decisao($versao);
        foreach (['canal', 'comunicado_em', 'observacao'] as $campo) {
            $this->assertArrayHasKey($campo, $depois);
            $this->assertNull($depois[$campo]);
            unset($depois[$campo]);
        }
        $this->assertSame($antes, $depois);
    }

    public function testComunicacaoInternaPersisteTresCanaisNoMesmoEventoDeAprovacaoOuRecusa(): void
    {
        foreach (['telefone', 'whatsapp', 'presencial'] as $canal) {
            foreach (['aprovar', 'recusar'] as $tipo) {
                $versao = $this->publicar($canal . $tipo);
                $this->db->where('id', $versao)->update('trifase_orcamento_versoes', ['criado_em' => date('Y-m-d H:i:s', time() - 86400)]);
                $data = date('Y-m-d\TH:i', time() - 3600);
                $dados = ['canal' => $canal, 'comunicado_em' => $data, 'observacao' => 'Cliente informado.'];
                $chave = $this->chave('resposta-' . $canal . $tipo);
                $antes = date('Y-m-d H:i:s');
                $this->modelo->registrarRespostaInterna(1, $versao, $tipo, 'Cliente QA', '1', $chave, 7, $dados);
                $this->modelo->registrarRespostaInterna(1, $versao, $tipo, 'Cliente QA', '1', $chave, 7, $dados);
                $evento = $this->modelo->decisao($versao);
                $this->assertSame($canal, $evento->canal);
                $this->assertSame(str_replace('T', ' ', $data) . ':00', $evento->comunicado_em);
                $this->assertSame('Cliente informado.', $evento->observacao);
                $this->assertSame(7, (int) $evento->usuario_id);
                $this->assertSame($tipo, $evento->tipo);
                $this->assertGreaterThanOrEqual($antes, $evento->criado_em);
                $this->assertLessThanOrEqual(date('Y-m-d H:i:s'), $evento->criado_em);
                $this->assertSame(1, $this->db->where('decisao_versao', $versao)->count_all_results('trifase_orcamento_eventos'));
                $this->assertSame('Em Andamento', $this->db->where('idOs', 1)->get('os')->row()->status);
            }
        }
    }

    public function testComunicacaoInvalidaNaoGravaEventoNemAlteraStatus(): void
    {
        $versao = $this->publicar();
        $valida = ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i')];
        $invalidas = [[], ['canal' => 'telefone'], ['comunicado_em' => $valida['comunicado_em']]];
        foreach (['', [], null, 1, 'email', 'Telefone', "telefone\0"] as $canal) {
            $invalidas[] = array_replace($valida, ['canal' => $canal]);
        }
        foreach (['', [], null, 1, '2026-02-30T10:00', '2026-11-19 10:00', '2026-11-19T25:00',
            '2026-11-19T10:00:00', '2026-1-01T10:00', "2026-11-19T10:00\n", date('Y-m-d\TH:i', time() + 120), '2026-02-30'] as $data) {
            $invalidas[] = array_replace($valida, ['comunicado_em' => $data]);
        }
        foreach ([[], null, 1, str_repeat('é', 2001), "nota\0", "nota\r", "nota\x7f", "\xff"] as $nota) {
            $invalidas[] = array_replace($valida, ['observacao' => $nota]);
        }
        foreach ($invalidas as $dados) {
            try {
                $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('invalida'), 7, $dados);
                $this->fail('Aceitou metadados inválidos: ' . var_export($dados, true));
            } catch (DomainException $e) {
                $this->assertNull($this->modelo->decisao($versao));
                $this->assertSame(1, $this->db->count_all('trifase_orcamento_eventos'));
                $this->assertSame('Em Andamento', $this->db->where('idOs', 1)->get('os')->row()->status);
            }
        }
    }

    public function testComunicacaoAnteriorAVersaoEAceitaComoFatoDeclarado(): void
    {
        $versao = $this->publicar();
        $minuto = date('Y-m-d H:i:00', time() - 300);
        $this->db->where('id', $versao)->update('trifase_orcamento_versoes', ['criado_em' => substr($minuto, 0, 17) . '59']);
        $dados = ['canal' => 'presencial', 'comunicado_em' => date('Y-m-d\TH:i', strtotime($minuto) - 86400)];
        $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('data-antes'), 7, $dados);
        $this->assertSame('aprovar', $this->modelo->decisao($versao)->tipo);
        $this->assertNull($this->modelo->decisao($versao)->comunicado_data);
    }

    public function testIdempotenciaInternaIncluiTodosOsMetadados(): void
    {
        $versao = $this->publicar();
        $this->db->where('id', $versao)->update('trifase_orcamento_versoes', ['criado_em' => date('Y-m-d H:i:s', time() - 86400)]);
        $dados = ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i', time() - 3600), 'observacao' => 'Concordou'];
        $chave = $this->chave('idempotencia');
        $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, $dados);
        $antes = (array) $this->modelo->decisao($versao);
        foreach (['canal' => 'whatsapp', 'comunicado_em' => date('Y-m-d\TH:i', time() - 1800), 'observacao' => 'Outra nota'] as $campo => $valor) {
            try {
                $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $chave, 7, array_replace($dados, [$campo => $valor]));
                $this->fail('Reutilizou chave com metadado alterado: ' . $campo);
            } catch (DomainException $e) {
                $this->assertSame('Chave já utilizada com outros dados.', $e->getMessage());
                $this->assertSame($antes, (array) $this->modelo->decisao($versao));
            }
        }
        $this->assertSame(2, $this->db->count_all('trifase_orcamento_eventos'));
    }

    public function testMetadadosPublicosPermanecemNulos(): void
    {
        $versao = $this->publicar();
        $this->modelo->responder(1, $this->token, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('publica'));
        foreach ($this->modelo->eventos(1) as $evento) {
            $this->assertNull($evento->canal);
            $this->assertNull($evento->comunicado_em);
            $this->assertNull($evento->observacao);
        }
    }

    public function testRespostaInternaExigeNomeConfirmacaoOperadorEComunicacao(): void
    {
        $versao = $this->publicar();
        $dados = ['canal' => 'whatsapp', 'comunicado_em' => date('Y-m-d\TH:i'), 'observacao' => str_repeat('é', 2000)];
        foreach ([[[], '1', 7], ["Pessoa\0QA", '1', 7], ['ab', '1', 7], [str_repeat('a', 161), '1', 7],
            ["\xff", '1', 7], ['Cliente QA', [], 7], ['Cliente QA', '0', 7], ['Cliente QA', '1', 0]] as [$nome, $confirmado, $operador]) {
            try {
                $this->modelo->registrarRespostaInterna(1, $versao, 'recusar', $nome, $confirmado, $this->chave('nome-invalido'), $operador, $dados);
                $this->fail('Aceitou identidade ou confirmação inválida');
            } catch (DomainException $e) {
                $this->assertNull($this->modelo->decisao($versao));
            }
        }
        $this->modelo->registrarRespostaInterna(1, $versao, 'recusar', 'Cliente QA', '1', $this->chave('limite-nota'), 7, $dados);
        $this->assertSame($dados['observacao'], $this->modelo->decisao($versao)->observacao);
        $metodo = new ReflectionMethod(Trifase_orcamento_model::class, 'registrarRespostaInterna');
        $this->assertSame(8, $metodo->getNumberOfRequiredParameters());
        $this->assertSame('array', (string) $metodo->getParameters()[7]->getType());
    }

    public function testApresentacaoPublicadaCongelaTextosSemVazarDadosInternos(): void
    {
        $this->db->query('ALTER TABLE os ADD COLUMN laudoTecnico TEXT');
        $this->db->query('ALTER TABLE os ADD COLUMN observacoes TEXT');
        $this->db->where('idOs', 1)->update('os', ['laudoTecnico' => 'LAUDO_INTERNO', 'observacoes' => 'NOTA_PRIVADA']);
        $dados = ['equipamento' => 'LG · Inverter', 'defeito' => 'Não liga', 'diagnostico' => 'Falha na fonte', 'pagamento' => 'Na retirada', 'prazo' => '5 dias úteis', 'garantia' => '90 dias', 'observacoes' => 'NAO_PUBLICAR'];
        $hash = $this->modelo->hash($this->retrato());
        $id = $this->modelo->publicar(1, $hash, 7, $this->chave('texto'), $dados);
        $this->assertSame($id, $this->modelo->publicar(1, $hash, 7, $this->chave('texto'), $dados));
        $publicado = $this->modelo->publicado(1, $this->token);
        $this->assertNotNull($publicado);
        $conteudo = json_decode($publicado->conteudo, true);
        $this->assertSame('Falha na fonte', $conteudo['apresentacao']['diagnostico']);
        $this->assertSame(14500, $conteudo['total_c']);
        foreach (['NOTA_PRIVADA', 'LAUDO_INTERNO', 'NAO_PUBLICAR'] as $privado) {
            $this->assertStringNotContainsString($privado, $publicado->conteudo);
        }
        $this->db->where('idOs', 1)->update('os', ['laudoTecnico' => 'Outro laudo']);
        $this->assertSame($publicado->conteudo, $this->modelo->publicado(1, $this->token)->conteudo);
        try {
            $this->modelo->publicar(1, $hash, 7, $this->chave('texto'), array_replace($dados, ['diagnostico' => 'Outro diagnóstico']));
            $this->fail('Reutilizou chave com texto diferente');
        } catch (DomainException $e) {
            $this->assertSame(1, $this->db->count_all('trifase_orcamento_versoes'));
        }
        $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Cliente QA', '1', $this->chave('resposta-texto'));
        $this->assertSame('aprovar', $this->modelo->decisao($id)->tipo);
    }

    public function testCondicoesSelecionadasFicamGravadasNaVersaoPublicada(): void
    {
        $termos = [7 => ['textoGarantia' => '<p>Cobre o reparo executado.</p>']];
        $dados = trifaseOrcamentoCondicoes(['pagamento_vista' => '1', 'pagamento_cartao' => '1', 'pagamento_parcelas' => '3',
            'prazo_dias' => '5', 'prazo_aguardar' => '1', 'garantia_dias' => '120', 'termo_garantia_id' => '7'], $termos);
        $this->modelo->publicar(1, $this->modelo->hash($this->retrato()), 7, $this->chave('condicoes'), $dados);
        $publicado = $this->modelo->publicado(1, $this->token);
        $conteudo = json_decode($publicado->conteudo, true);
        foreach ($dados as $campo => $texto) {
            $this->assertSame($texto, $conteudo['apresentacao'][$campo]);
        }
        $termos[7]['textoGarantia'] = 'Condição alterada depois';
        $this->assertSame($publicado->conteudo, $this->modelo->publicado(1, $this->token)->conteudo);
        $this->assertStringNotContainsString($termos[7]['textoGarantia'], $publicado->conteudo);
    }

    public function testTextosInvalidosNaoPublicam(): void
    {
        foreach ([['diagnostico' => []], ['defeito' => str_repeat('a', 4001)], ['garantia' => "teste\0"]] as $dados) {
            try {
                $this->modelo->publicar(1, $this->modelo->hash($this->retrato()), 7, $this->chave('invalido'), $dados);
                $this->fail('Aceitou texto inválido');
            } catch (DomainException $e) {
                $this->assertSame(0, $this->db->count_all('trifase_orcamento_versoes'));
            }
        }
    }

    public function testAprovacaoAtualizaEtapasDeOrcamentoSemVoltarOsEmExecucao(): void
    {
        foreach (['Orçamento', 'Negociação', 'Aberto', 'Em Andamento', 'Aguardando Peças', 'Finalizado', 'Aprovado'] as $indice => $status) {
            $this->db->where('idOs', 1)->update('os', ['status' => $status]);
            $id = $this->publicar('publicar-' . $indice);
            $this->db->empty_table('os_historico');
            $antes = $this->db->where('idOs', 1)->get('os')->row_array();
            $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Cliente QA', '1', $this->chave('aprovar-' . $indice));
            $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Cliente QA', '1', $this->chave('aprovar-' . $indice));
            $muda = in_array($antes['status'], ['Aberto', 'Orçamento', 'Negociação'], true);
            $depois = $this->db->where('idOs', 1)->get('os')->row_array();
            $this->assertSame($muda ? 'Aprovado' : $antes['status'], $depois['status']);
            unset($antes['status'], $depois['status']);
            $this->assertSame($antes, $depois);
            $this->assertSame($muda ? 1 : 0, $this->db->count_all('os_historico'));
            if ($muda) {
                $h = $this->db->get('os_historico')->row();
                $this->assertNull($h->usuarios_id);
                $this->assertSame('Negociação', $h->status_anterior);
                $this->assertSame($this->modelo->decisao($id)->criado_em, $h->data_hora);
            }
        }
    }

    public function testRecusaAtualizaEtapasDeOrcamentoSemVoltarOsEmExecucao(): void
    {
        foreach (['Orçamento', 'Negociação', 'Aberto', 'Em Andamento', 'Finalizado', 'Aprovado'] as $i => $status) {
            $this->db->where('idOs', 1)->update('os', ['status' => $status]);
            $id = $this->publicar('recusa-' . $i);
            $this->db->empty_table('os_historico');
            $antes = $this->db->where('idOs', 1)->get('os')->row_array();
            $this->modelo->responder(1, $this->token, $id, 'recusar', 'Cliente QA', '1', $this->chave('recusar-' . $i));
            $this->modelo->responder(1, $this->token, $id, 'recusar', 'Cliente QA', '1', $this->chave('recusar-' . $i));
            $muda = in_array($antes['status'], ['Aberto', 'Orçamento', 'Negociação'], true);
            $depois = $this->db->where('idOs', 1)->get('os')->row_array();
            $this->assertSame($muda ? 'Orçamento recusado' : $antes['status'], $depois['status']);
            unset($antes['status'], $depois['status']);
            $this->assertSame($antes, $depois);
            $this->assertSame($muda ? 1 : 0, $this->db->count_all('os_historico'));
            if ($muda) {
                $this->assertSame($this->modelo->decisao($id)->criado_em, $this->db->get('os_historico')->row()->data_hora);
            }
        }
    }

    public function testRecusaInternaAtribuiOperadorEContaSomenteVersaoVigente(): void
    {
        require_once APPPATH . 'libraries/Trifase_os_fila.php';
        $env = $_ENV;
        try {
            $_ENV['TRIFASE_ORCAMENTOS_ENABLED'] = 'true';
            $_ENV['TRIFASE_UI_PILOTO_ENABLED'] = 'true';
            $this->db->where('idOs', 1)->update('os', ['status' => 'Aberto']);
            $versao = $this->publicar();
            $this->db->empty_table('trifase_publico_links');
            $this->modelo->registrarRespostaInterna(1, $versao, 'recusar', 'Cliente QA', '1', $this->chave('resposta-interna'), 7, ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i')]);
            $this->modelo->registrarRespostaInterna(1, $versao, 'recusar', 'Cliente QA', '1', $this->chave('resposta-interna'), 7, ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i')]);
            $this->assertSame(7, (int) $this->modelo->decisao($versao)->usuario_id);
            $this->assertSame(2, $this->db->count_all('os_historico'));
            $this->assertSame('Orçamento recusado', $this->db->where('idOs', 1)->get('os')->row()->status);
            $this->db->from('os');
            Trifase_os_fila::aplicar($this->db, 'recusados');
            $this->assertSame(1, $this->db->count_all_results());
            $this->db->where('idProdutos_os', 1)->update('produtos_os', ['subTotal' => 55]);
            $this->db->from('os');
            Trifase_os_fila::aplicar($this->db, 'recusados');
            $this->assertSame(0, $this->db->count_all_results());
            $this->assertTrue($this->modelo->reavaliarRecusa($this->db->where('idOs', 1)->get('os')->row(), 7));
            $this->assertSame('Orçamento', $this->db->where('idOs', 1)->get('os')->row()->status);
            $nova = $this->publicar('revisao');
            $this->assertSame('Negociação', $this->db->where('idOs', 1)->get('os')->row()->status);
            $this->assertNull($this->modelo->decisao($nova));
            $this->assertSame('recusar', $this->modelo->decisao($versao)->tipo);
            $this->expectException(DomainException::class);
            $this->modelo->registrarRespostaInterna(1, $versao, 'aprovar', 'Cliente QA', '1', $this->chave('resposta-antiga'), 7, ['canal' => 'telefone', 'comunicado_em' => date('Y-m-d\TH:i')]);
        } finally {
            $_ENV = $env;
        }
    }

    public function testFalhaNoHistoricoReverteTambemAResposta(): void
    {
        $this->db->where('idOs', 1)->update('os', ['status' => 'Orçamento']);
        $id = $this->publicar();
        $this->db->db_debug = false;
        $this->db->query("CREATE TRIGGER falha_historico BEFORE INSERT ON os_historico BEGIN SELECT RAISE(FAIL, 'falha historico'); END");
        set_error_handler(static fn ($nivel, $mensagem) => $mensagem === 'SQLite3::exec(): falha historico');
        try {
            $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Cliente QA', '1', $this->chave('falha'));
            $this->fail('Registrou decisão sem histórico');
        } catch (RuntimeException $e) {
            $this->assertNull($this->modelo->decisao($id));
            $this->assertSame('Negociação', $this->db->where('idOs', 1)->get('os')->row()->status);
        } finally {
            restore_error_handler();
        }
    }

    public function testVersaoExplicitaImutavelECentavosNaoExpondoCusto(): void
    {
        $antes = $this->db->get('os')->result_array();
        $r = $this->retrato();
        $this->assertSame(14500, $r['total_c']);
        $this->assertSame(1000, $r['itens'][0]['desconto_c']);
        $id = $this->publicar();
        $this->assertSame($id, $this->publicar());
        $this->assertSame(1, $this->db->count_all('trifase_orcamento_versoes'));
        $this->assertStringNotContainsString('precoCompra', $this->modelo->atual(1)->conteudo);
        $this->assertEquals($antes, $this->db->get('os')->result_array());
        $this->assertNotNull($this->modelo->publicado(1, $this->token));
        $this->assertNull($this->modelo->publicado(2, $this->token));
    }

    public function testDecisaoIdempotenteNaoFaturaNemMudaAndamentoERecusaOutraResposta(): void
    {
        $id = $this->publicar();
        $antes = $this->db->get('os')->result_array();
        $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Pessoa QA', '1', $this->chave('decisao'));
        $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Pessoa QA', '1', $this->chave('decisao'));
        foreach ([['recusar', 'Pessoa QA', 'decisao'], ['recusar', 'Pessoa QA', 'outra']] as [$tipo, $nome, $chave]) {
            try {
                $this->modelo->responder(1, $this->token, $id, $tipo, $nome, '1', $this->chave($chave));
                $this->fail('Sobrescreveu decisão');
            } catch (DomainException $e) {
                $this->assertSame('aprovar', $this->modelo->decisao($id)->tipo);
            }
        }
        $this->assertSame(2, $this->db->count_all('trifase_orcamento_eventos'));
        $this->assertSame($antes, $this->db->get('os')->result_array());
    }

    public function testPrecoMudadoImpedeDecidirVersaoAntigaENovaMantemHistorico(): void
    {
        $id = $this->publicar();
        $original = $this->modelo->atual(1)->conteudo;
        $this->db->where('idProdutos_os', 1)->update('produtos_os', ['subTotal' => 40]);
        $this->assertNull($this->modelo->publicado(1, $this->token));
        try {
            $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Pessoa QA', '1', $this->chave('antiga'));
            $this->fail('Aprovou preço alterado');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao($id));
        }
        $novo = $this->publicar('segunda');
        $this->modelo->responder(1, $this->token, $novo, 'recusar', 'Pessoa QA', '1', $this->chave('recusa'));
        $this->assertSame('recusar', $this->modelo->decisao($novo)->tipo);
        $this->assertSame($original, $this->modelo->historico(1)[1]->conteudo);
        $this->assertSame(2, (int) $this->modelo->atual(1)->numero);
        try {
            $this->modelo->responder(1, $this->token, $id, 'aprovar', 'Pessoa QA', '1', $this->chave('outra-antiga'));
            $this->fail('Aprovou versão substituída');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao($id));
        }
    }

    public function testRetiradaRevogacaoExpiracaoTokenErradoECancelamentoNegamResposta(): void
    {
        $id = $this->publicar();
        foreach ([str_repeat('b', 64), [], null] as $token) {
            $this->assertNull($this->modelo->publicado(1, $token));
            try {
                $this->modelo->responder(1, $token, $id, 'aprovar', 'Pessoa QA', '1', $this->chave('invalida'));
                $this->fail('Aceitou token inválido');
            } catch (DomainException $e) {
                $this->assertNull($this->modelo->decisao($id));
            }
        }
        $this->db->update('trifase_publico_links', ['expira_em' => time() - 1]);
        $this->assertNull($this->modelo->publicado(1, $this->token));
        $this->db->update('trifase_publico_links', ['expira_em' => time() + 60, 'token_hash' => null]);
        $this->assertNull($this->modelo->publicado(1, $this->token));
        $this->db->update('trifase_publico_links', ['token_hash' => hash('sha256', $this->token)]);
        $this->modelo->retirar(1, $id, 7, $this->chave('retirar'));
        $this->modelo->retirar(1, $id, 7, $this->chave('retirar'));
        $this->assertNull($this->modelo->publicado(1, $this->token));
        $this->assertTrue(trifaseOrcamentoTemHistorico($this->db, 1));
        $this->assertSame(2, $this->db->count_all('trifase_orcamento_eventos'));
        $this->db->where('idOs', 1)->update('os', ['status' => 'Cancelado']);
        $this->expectException(DomainException::class);
        $this->publicar('cancelada');
    }

    public function testPreviaAntigaEConfirmacaoInvalidaNaoGravam(): void
    {
        try {
            $this->modelo->publicar(1, str_repeat('0', 64), 7, $this->chave('hash'));
            $this->fail('Publicou prévia desatualizada');
        } catch (DomainException $e) {
            $this->assertSame(0, $this->db->count_all('trifase_orcamento_versoes'));
        }
        $id = $this->publicar();
        foreach ([['', '1', 'aprovar'], [[], '1', 'aprovar'], ['Pessoa QA', '0', 'aprovar'], ['Pessoa QA', '1', 'pagar'], ["Pessoa\0QA", '1', 'aprovar']] as [$nome, $confirmar, $tipo]) {
            try {
                $this->modelo->responder(1, $this->token, $id, $tipo, $nome, $confirmar, $this->chave('invalida'));
                $this->fail('Aceitou resposta inválida');
            } catch (DomainException $e) {
                $this->assertNull($this->modelo->decisao($id));
            }
        }
    }
    public function testFalhaAoPublicarReverteVersaoEEvento(): void
    {
        $this->db->db_debug = false;
        $this->db->query("CREATE TRIGGER falhar_publicacao BEFORE INSERT ON trifase_orcamento_estado BEGIN SELECT RAISE(FAIL, 'falha simulada'); END");
        // A falha deliberada do SQLite emite também um aviso PHP; aceitar
        // somente esse aviso específico, preservando o handler nos demais.
        set_error_handler(static fn ($nivel, $mensagem) => $mensagem === 'SQLite3::exec(): falha simulada');
        try {
            $this->publicar();
            $this->fail('Confirmou publicação incompleta');
        } catch (RuntimeException $e) {
            $this->assertSame(0, $this->db->count_all('trifase_orcamento_versoes'));
            $this->assertSame(0, $this->db->count_all('trifase_orcamento_eventos'));
            $this->assertNull($this->modelo->atual(1));
        } finally {
            restore_error_handler();
        }
    }

    private function migrarAtor(bool $baixo = false): void
    {
        $m = new class() extends Migration_trifase_orcamento_ator {
            public object $dbforge;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $baixo ? $m->down() : $m->up();
    }

    private function estadoDoOrcamento(): array
    {
        $estado = [];
        foreach (['os', 'os_historico', 'trifase_orcamento_versoes', 'trifase_orcamento_eventos', 'trifase_orcamento_estado'] as $tabela) {
            $estado[$tabela] = $this->db->get($tabela)->result_array();
        }
        return $estado;
    }

    public function testMigracaoAtorAdicionaColunasIdempotenteERecuperaAposDown(): void
    {
        $this->assertFileExists(APPPATH . 'database/migrations/20261128020000_trifase_orcamento_ator.php');
        foreach (['ator_tipo', 'ator_cliente_id'] as $coluna) {
            $this->assertTrue($this->db->field_exists($coluna, 'trifase_orcamento_eventos'));
        }
        // O setUp já executou up() duas vezes; uma terceira não pode falhar nem duplicar a FK.
        $this->migrarAtor();
        $this->migrarAtor();
        $this->assertTrue($this->db->field_exists('ator_tipo', 'trifase_orcamento_eventos'));
        $this->assertTrue($this->db->field_exists('ator_cliente_id', 'trifase_orcamento_eventos'));

        $this->migrarAtor(true);
        $this->assertFalse($this->db->field_exists('ator_tipo', 'trifase_orcamento_eventos'));
        $this->assertFalse($this->db->field_exists('ator_cliente_id', 'trifase_orcamento_eventos'));

        // Reaplicar depois de um down parcial precisa recuperar o esquema.
        $this->migrarAtor();
        $this->migrarAtor();
        $this->assertTrue($this->db->field_exists('ator_tipo', 'trifase_orcamento_eventos'));
        $this->assertTrue($this->db->field_exists('ator_cliente_id', 'trifase_orcamento_eventos'));

        // Evento legado continua válido com ator nulo.
        $this->db->insert('trifase_orcamento_eventos', ['os_id' => 1, 'versao_id' => 1, 'tipo' => 'recusar',
            'nome' => 'Cliente legado', 'usuario_id' => 7, 'decisao_versao' => 1, 'criado_em' => '2026-01-01 10:00:00',
            'operacao' => $this->chave('legado-ator'), 'payload_hash' => str_repeat('a', 64)]);
        $legado = $this->db->where('operacao', $this->chave('legado-ator'))->get('trifase_orcamento_eventos')->row();
        $this->assertNull($legado->ator_tipo);
        $this->assertNull($legado->ator_cliente_id);
    }

    public function testMigracaoAtorRecuperaCadaEstadoParcial(): void
    {
        foreach (['ator_tipo', 'ator_cliente_id'] as $ausente) {
            $this->db->query('ALTER TABLE trifase_orcamento_eventos DROP COLUMN ' . $ausente);
            $this->assertFalse($this->db->field_exists($ausente, 'trifase_orcamento_eventos'));
            $this->migrarAtor();
            $this->migrarAtor();
            $this->assertTrue($this->db->field_exists('ator_tipo', 'trifase_orcamento_eventos'));
            $this->assertTrue($this->db->field_exists('ator_cliente_id', 'trifase_orcamento_eventos'));
        }
    }

    public function testDownDoAtorPreservaColunasQuandoExisteAtorGravado(): void
    {
        $versao = $this->publicar();
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $this->chave('ator-down'));
        foreach (['cliente_autenticado', 'equipe', 'link_publico'] as $tipo) {
            $this->db->where('decisao_versao', $versao)->update('trifase_orcamento_eventos', ['ator_tipo' => $tipo]);
            $antes = $this->estadoDoOrcamento();
            $this->migrarAtor(true);
            $this->assertTrue($this->db->field_exists('ator_tipo', 'trifase_orcamento_eventos'));
            $this->assertTrue($this->db->field_exists('ator_cliente_id', 'trifase_orcamento_eventos'));
            $this->assertSame($antes, $this->estadoDoOrcamento());
        }
        // Sem ator gravado, o down pode remover as colunas (prova em banco descartável).
        $this->db->empty_table('trifase_orcamento_eventos');
        $this->migrarAtor(true);
        $this->assertFalse($this->db->field_exists('ator_tipo', 'trifase_orcamento_eventos'));
        $this->assertFalse($this->db->field_exists('ator_cliente_id', 'trifase_orcamento_eventos'));
    }

    public function testClienteAutenticadoAprovaEPersisteAtorSemOperador(): void
    {
        $versao = $this->publicar();
        $this->assertTrue(method_exists($this->modelo, 'responderAutenticado'));
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $this->chave('portal-aprova'));
        $evento = (array) $this->modelo->decisao($versao);
        $this->assertSame('cliente_autenticado', $evento['ator_tipo']);
        $this->assertSame(3, (int) $evento['ator_cliente_id']);
        $this->assertNull($evento['usuario_id']);
        $this->assertSame('aprovar', $evento['tipo']);
        $this->assertSame('Cliente QA', $evento['nome']);
        $this->assertSame(1, $this->db->where('decisao_versao', $versao)->count_all_results('trifase_orcamento_eventos'));
    }

    public function testClienteAutenticadoDeOutraOsNaoDecideNemAlteraEstado(): void
    {
        $versao = $this->publicar();
        $antes = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 4, 'Cliente QA', $versao, 'aprovar', '1', $this->chave('outro-cliente'));
            $this->fail('Aceitou decisão de outro cliente');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao($versao));
            $this->assertSame($antes, $this->estadoDoOrcamento());
        }
        // O cliente dono continua podendo decidir.
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $this->chave('dono-decide'));
        $this->assertSame('cliente_autenticado', $this->modelo->decisao($versao)->ator_tipo);
    }

    public function testClienteAutenticadoRejeitaVersaoAusenteObsoletaOuAlterada(): void
    {
        $vazio = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 3, 'Cliente QA', 1, 'aprovar', '1', $this->chave('sem-versao'));
            $this->fail('Aceitou decisão sem versão publicada');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao(1));
            $this->assertSame($vazio, $this->estadoDoOrcamento());
        }

        $antiga = $this->publicar();
        $vigente = $this->publicar('vigente');
        $antes = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $antiga, 'aprovar', '1', $this->chave('obsoleta'));
            $this->fail('Aceitou versão substituída');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao($antiga));
            $this->assertSame($antes, $this->estadoDoOrcamento());
        }

        $this->db->where('idProdutos_os', 1)->update('produtos_os', ['subTotal' => 40]);
        $alterado = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $vigente, 'aprovar', '1', $this->chave('alterada'));
            $this->fail('Aceitou retrato alterado sem nova publicação');
        } catch (DomainException $e) {
            $this->assertNull($this->modelo->decisao($vigente));
            $this->assertSame($alterado, $this->estadoDoOrcamento());
        }
    }

    public function testClienteAutenticadoNaoDecidePublicacaoDesativada(): void
    {
        $versao = $this->publicar();
        $this->db->where('os_id', 1)->update('trifase_orcamento_estado', ['ativo' => 0]);
        $antes = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $this->chave('portal-inativo'));
            $this->fail('Aceitou publicação desativada');
        } catch (DomainException $e) {
            $this->assertStringContainsString('indisponível ou atualizado', $e->getMessage());
            $this->assertNull($this->modelo->decisao($versao));
            $this->assertSame($antes, $this->estadoDoOrcamento());
        }
    }

    public function testClienteAutenticadoNaoDecideDuasVezesComChaveNova(): void
    {
        $versao = $this->publicar();
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $this->chave('portal-primeira'));
        $antes = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'recusar', '1', $this->chave('portal-segunda'));
            $this->fail('Aceitou segunda decisão');
        } catch (DomainException $e) {
            $this->assertStringContainsString('já recebeu uma decisão', $e->getMessage());
            $this->assertSame($antes, $this->estadoDoOrcamento());
            $this->assertSame(1, $this->db->where('decisao_versao', $versao)->count_all_results('trifase_orcamento_eventos'));
        }
    }

    public function testReenvioAutenticadoAposDesativacaoERecusadoSemEfeito(): void
    {
        $versao = $this->publicar();
        $chave = $this->chave('portal-reenvio-desativado');
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $chave);
        $this->db->where('os_id', 1)->update('trifase_orcamento_estado', ['ativo' => 0]);
        $antes = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $chave);
            $this->fail('Aceitou reenvio após desativação');
        } catch (DomainException $e) {
            $this->assertStringContainsString('indisponível ou atualizado', $e->getMessage());
            $this->assertSame($antes, $this->estadoDoOrcamento());
            $this->assertSame(1, $this->db->where('decisao_versao', $versao)->count_all_results('trifase_orcamento_eventos'));
        }
    }

    public function testReenvioDoMesmoAtorEVersaoNaoDuplicaEvento(): void
    {
        $versao = $this->publicar();
        $chave = $this->chave('portal-reenvio');
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $chave);
        $evento = (array) $this->modelo->decisao($versao);
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $chave);
        $this->assertSame($evento, (array) $this->modelo->decisao($versao));
        $this->assertSame(1, $this->db->where('decisao_versao', $versao)->count_all_results('trifase_orcamento_eventos'));
    }

    public function testMesmaChaveDeOutroAtorOsOuVersaoConflitaSemSegundoEvento(): void
    {
        $versao = $this->publicar();
        $chave = $this->chave('portal-conflito');
        $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $chave);
        $evento = (array) $this->modelo->decisao($versao);
        $nova = $this->publicar('segunda');
        foreach ([[1, 4, 'Cliente QA', $versao, 'Este orçamento não pertence ao cliente autenticado.'],
            [1, 3, 'Cliente QA', $nova, 'Chave já utilizada com outros dados.'],
            [2, 4, 'Cliente QA', $nova, 'Orçamento indisponível ou atualizado. Reabra e confira a versão.']] as [$os, $cliente, $nome, $alvo, $erro]) {
            try {
                $this->modelo->responderAutenticado($os, $cliente, $nome, $alvo, 'aprovar', '1', $chave);
                $this->fail('Aceitou a mesma chave para outro ator, OS ou versão');
            } catch (DomainException $e) {
                $this->assertSame($erro, $e->getMessage());
                $this->assertSame($evento, (array) $this->modelo->decisao($versao));
            }
        }
        $this->assertSame(1, $this->db->where('decisao_versao', $versao)->count_all_results('trifase_orcamento_eventos'));
        $this->assertNull($this->modelo->decisao($nova));
    }

    public function testClienteAutenticadoNaoDecideAposEntrega(): void
    {
        $versao = $this->publicar();
        $this->entregar();
        $antes = $this->estadoDoOrcamento();
        try {
            $this->modelo->responderAutenticado(1, 3, 'Cliente QA', $versao, 'aprovar', '1', $this->chave('apos-entrega-autenticado'));
            $this->fail('Aceitou decisão autenticada após entrega');
        } catch (DomainException $e) {
            $this->assertStringContainsString('entregue', $e->getMessage());
            $this->assertNull($this->modelo->decisao($versao));
            $this->assertSame($antes, $this->estadoDoOrcamento());
        }
    }

    public function testCanaisLegadosContinuamComEsquemaParcial(): void
    {
        foreach (['ator_tipo', 'ator_cliente_id'] as $ausente) {
            $this->db->query('ALTER TABLE trifase_orcamento_eventos DROP COLUMN ' . $ausente);
            $publica = $this->publicar('pub-' . $ausente);
            $this->modelo->responder(1, $this->token, $publica, 'aprovar', 'Cliente QA', '1', $this->chave('publico-' . $ausente));
            $this->assertNull($this->modelo->decisao($publica)->usuario_id);
            $interna = $this->publicar('int-' . $ausente);
            $this->modelo->registrarRespostaInterna(
                1,
                $interna,
                'recusar',
                'Cliente QA',
                '1',
                $this->chave('equipe-' . $ausente),
                7,
                ['canal' => 'telefone', 'comunicado_em' => '2026-11-20T10:00']
            );
            $this->assertSame(7, (int) $this->modelo->decisao($interna)->usuario_id);
            $this->migrarAtor();
        }
    }

    public function testIdentidadeLegadaPublicaEInternaPermaneceByteAIgual(): void
    {
        $publica = $this->publicar();
        $this->modelo->responder(1, $this->token, $publica, 'aprovar', 'Cliente QA', '1', $this->chave('legado-publico'));
        $evento = (array) $this->modelo->decisao($publica);
        $this->assertSame(
            hash('sha256', json_encode(['responder', 1, $publica, 'aprovar', 'Cliente QA'], JSON_THROW_ON_ERROR)),
            $evento['payload_hash']
        );
        $this->assertSame('link_publico', $evento['ator_tipo']);
        $this->assertNull($evento['ator_cliente_id']);
        $this->assertNull($evento['usuario_id']);

        $interna = $this->publicar('interna');
        $this->modelo->registrarRespostaInterna(
            1,
            $interna,
            'recusar',
            'Cliente QA',
            '1',
            $this->chave('legado-interno'),
            7,
            ['canal' => 'telefone', 'comunicado_em' => '2026-11-20T10:00']
        );
        $staff = (array) $this->modelo->decisao($interna);
        $normalizada = ['canal' => 'telefone', 'comunicado_em' => '2026-11-20 10:00:00', 'comunicado_data' => null, 'observacao' => null];
        $this->assertSame(
            hash('sha256', json_encode(['resposta_interna', 1, $interna, 'recusar', 'Cliente QA', 7, $normalizada], JSON_THROW_ON_ERROR)),
            $staff['payload_hash']
        );
        $this->assertSame('equipe', $staff['ator_tipo']);
        $this->assertNull($staff['ator_cliente_id']);
        $this->assertSame(7, (int) $staff['usuario_id']);
    }
}
