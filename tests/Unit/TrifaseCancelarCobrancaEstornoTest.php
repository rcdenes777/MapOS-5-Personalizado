<?php

require_once APPPATH . 'controllers/Trifase_financeiro.php';
require_once APPPATH . 'models/Trifase_financeiro_model.php';
require_once APPPATH . 'models/Financeiro_model.php';
require_once APPPATH . 'libraries/Trifase_financeiro_busca.php';
require_once APPPATH . 'database/migrations/20261031120000_trifase_financeiro_lab.php';
require_once APPPATH . 'database/migrations/20261224010000_trifase_cancelar_cobranca_estorno.php';
require_once BASEPATH . 'database/DB_forge.php';
require_once BASEPATH . 'database/drivers/sqlite3/sqlite3_forge.php';

final class TrifaseCancelarCobrancaEstornoTest extends MaposTestCase
{
    private Trifase_financeiro_model $f;
    private Financeiro_model $n;
    private int $chave = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY, status TEXT, faturado INTEGER DEFAULT 0, lancamento INTEGER, clientes_id INTEGER)');
        $this->db->query('CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY AUTOINCREMENT, descricao TEXT, valor DECIMAL, desconto DECIMAL, valor_desconto DECIMAL, tipo_desconto TEXT, data_vencimento TEXT, data_pagamento TEXT, baixado INTEGER, clientes_id INTEGER, cliente_fornecedor TEXT, forma_pgto TEXT, tipo TEXT, usuarios_id INTEGER)');
        $this->db->query('CREATE TABLE trifase_garantia_retornos (os_id INTEGER, origem_id INTEGER)');
        $this->db->query('CREATE TABLE permissoes (idPermissao INTEGER PRIMARY KEY, situacao INTEGER, permissoes TEXT)');
        $this->db->insert('permissoes', ['idPermissao' => 1, 'situacao' => 1, 'permissoes' => '{"vOs":1}']);
        $this->db->insert('permissoes', ['idPermissao' => 2, 'situacao' => 1, 'permissoes' => '{"vOs":1}']);
        foreach ([26 => 'Finalizado', 29 => 'Finalizado'] as $id => $status) {
            $this->db->insert('os', ['idOs' => $id, 'status' => $status, 'clientes_id' => 1]);
        }
        $this->db->insert('trifase_garantia_retornos', ['os_id' => 29, 'origem_id' => 26]);
        $m = new class() extends Migration_trifase_financeiro_lab {
            public object $dbforge;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $m->up();
        $this->f = new Trifase_financeiro_model();
        $this->f->db = $this->db;
        $this->n = new Financeiro_model();
        $this->n->db = $this->db;
    }

    private function migrar(): void
    {
        $m = new class() extends Migration_trifase_cancelar_cobranca_estorno {
            public object $dbforge;
            public object $load;
        };
        $m->db = $this->db;
        $m->dbforge = new CI_DB_sqlite3_forge($this->db);
        $m->load = new class() {
            public function helper($nomes): void
            {
                foreach ((array) $nomes as $nome) {
                    require_once APPPATH . 'helpers/' . $nome . '_helper.php';
                }
            }
        };
        $m->up();
        $m->up();
    }

    private function cobrar(int $desconto = 0): void
    {
        $this->migrar();
        $this->f->formalizar(26, 15000 + $desconto, $desconto, '2026-11-15', 7);
    }

    private function k(): string
    {
        return 'operacao-ficticia-' . ++$this->chave;
    }

    private function receber(int $valor): int
    {
        return $this->f->receber(26, $valor, '2026-11-01', 'Pix', $this->k(), 7)['evento_id'];
    }

    private function devolver(int $evento, int $valor, bool $cancelar, ?string $chave = null): array
    {
        return $this->f->devolver(26, $evento, $valor, '2026-11-05', 'Pix', 'Sem conserto', $cancelar, $chave ?? $this->k(), 7);
    }

    public function testDescontosParciaisSucessivosQuitamSemGerarReceitaERevertemEmOrdem(): void
    {
        $this->cobrar();
        $this->receber(10000);
        $descontar = fn (int $valor, int $saldo) => $this->f->concederDesconto(26, $valor, 'Acordo', $saldo, $this->f->revisaoHistorico(26), $this->k(), 7);
        $a = $descontar(100, 5000);
        $this->assertSame([14900, 10000, 4900], [$a['total_c'], $a['recebido_c'], $a['saldo_c']]);
        $this->recusa(fn () => $descontar(4901, 4900), 'passar do saldo');
        $b = $descontar(4900, 4900);
        $r = $this->f->resumo(26);
        $this->assertSame([10000, 10000, 0, 'Quitado'], [$r['total_c'], $r['recebido_c'], $r['saldo_c'], $r['situacao']]);
        $this->assertSame($r, $this->f->resumos([26])[26]);
        $this->assertSame(2, $this->db->count_all_results('lancamentos'));
        $reverter = fn (int $id) => $this->f->reverter(26, $id, 'Revisão', $this->k(), 7, $this->f->revisaoHistorico(26));
        $this->recusa(fn () => $reverter($a['evento_id']), 'último desconto');
        $this->assertSame(4900, $reverter($b['evento_id'])['saldo_c']);
        $this->assertSame(5000, $reverter($a['evento_id'])['saldo_c']);
    }

    /** D11: o desconto já concedido entra no acerto uma única vez; sem devolução a maior nem abatimento repetido. */
    public function testAcertoDoCancelamentoDepoisDeDescontoNaoContaDuasVezes(): void
    {
        foreach ([[10000, 10000, 0, 0, 'retém tudo o recebido'], [9000, 9000, 1000, 0, 'devolve a diferença exata'], [12000, 12000, 0, 2000, 'fica a receber']] as [$liquido, $total, $devolucao, $saldoEsperado, $descricao]) {
            $this->db->query('DELETE FROM trifase_financeiro_eventos');
            $this->db->query('DELETE FROM trifase_financeiro_obrigacoes');
            $this->db->query('DELETE FROM lancamentos');
            $this->db->query('DELETE FROM trifase_financeiro_projecoes');
            $this->db->where('idOs', 26)->update('os', ['status' => 'Finalizado', 'faturado' => 0, 'lancamento' => null]);
            $this->cobrar();
            $this->receber(10000);
            $this->f->concederDesconto(26, 1000, 'Acordo', 5000, $this->f->revisaoHistorico(26), $this->k(), 7);
            $os = $this->db->where('idOs', 26)->get('os')->row();
            $this->f->acertarCancelamento($os, $liquido, 0, $devolucao, $devolucao > 0 ? '2026-11-06' : '', $devolucao > 0 ? 'Pix' : '', $devolucao > 0 ? 'Comprovante fictício' : '', 'Acerto', 7, $this->k());
            $r = $this->f->resumo(26);
            $this->assertSame($total, $r['total_c'], $descricao);
            $this->assertSame($saldoEsperado, $r['saldo_c'], $descricao);
            $this->assertSame($devolucao, (int) ($r['reembolsado_c'] ?? 0), $descricao . ': valor devolvido');
            $despesas = $this->db->where('tipo', 'despesa')->get('lancamentos')->result();
            $this->assertSame($devolucao > 0 ? [$devolucao] : [], array_map(static fn ($l) => (int) round($l->valor * 100), $despesas), $descricao . ': caixa nativo só tem a devolução exata');
            $this->assertSame($r, $this->f->resumos([26])[26], $descricao);
            $this->assertSame(1000, $this->f->composicao(26)['descontos_c'], 'O desconto continua registrado uma única vez.');
        }
    }

    public function testReversaoDeFormaRecusaProjecaoInativaOuDeOutraOs(): void
    {
        $this->cobrar();
        $evento = $this->receber(15000);
        $c = $this->f->corrigirForma(26, $evento, 'Pix', 'Dinheiro', 'Forma', $this->f->revisaoHistorico(26), $this->k(), 7);
        $lanc = (int) $this->db->where('id', $evento)->get('trifase_financeiro_eventos')->row()->lancamento_id;
        $this->db->where('lancamento_id', $lanc)->update('trifase_financeiro_projecoes', ['ativo' => 0]);
        $this->recusa(fn () => $this->f->reverter(26, $c['evento_id'], 'Revisão', $this->k(), 7, $this->f->revisaoHistorico(26)), 'não está ativo');
        $this->assertSame('Dinheiro', $this->db->where('idLancamentos', $lanc)->get('lancamentos')->row()->forma_pgto, 'A forma do lançamento não foi tocada.');
    }

    public function testFormaPercorreTodasAsOpcoesEReciboSegueUltimaCorrecaoVigente(): void
    {
        $this->cobrar();
        $evento = $this->receber(15000);
        $original = $this->db->where('id', $evento)->get('trifase_financeiro_eventos')->row_array();
        $anterior = 'Pix';
        $formas = ['Dinheiro', 'Cartão de Crédito', 'Cartão de Débito', 'Transferência', 'Pix'];
        $correcoes = [];
        foreach ($formas as $forma) {
            $correcoes[] = $this->f->corrigirForma(26, $evento, $anterior, $forma, 'Forma efetiva', $this->f->revisaoHistorico(26), $this->k(), 7)['evento_id'];
            $recibo = $this->f->recibo(26, $evento);
            $this->assertSame($forma, $recibo['evento']->forma);
            $this->assertSame('2026-11-01', $recibo['evento']->data_evento);
            $this->assertNotNull($recibo['forma_corrigida_em']);
            $this->assertSame($forma, $this->db->where('idLancamentos', $original['lancamento_id'])->get('lancamentos')->row()->forma_pgto);
            $anterior = $forma;
        }
        foreach (array_reverse($correcoes, true) as $i => $correcao) {
            $this->f->reverter(26, $correcao, 'Revisão', $this->k(), 7, $this->f->revisaoHistorico(26));
            $recibo = $this->f->recibo(26, $evento);
            $this->assertSame($formas[$i - 1] ?? 'Pix', $recibo['evento']->forma);
            $this->assertSame($i === 0, $recibo['forma_corrigida_em'] === null);
        }
        $this->assertSame($original, $this->db->where('id', $evento)->get('trifase_financeiro_eventos')->row_array());
        $this->assertSame(2, $this->db->count_all_results('lancamentos'));
    }

    /** Confere o módulo, o caixa nativo e a listagem com a mesma verdade. */
    private function verificar(int $recebido, int $saldo, int $cancelado, string $situacao, int $entradas, int $saidas): void
    {
        $r = $this->f->resumo(26);
        $this->assertSame([$recebido, $saldo, $situacao], [$r['recebido_c'], $r['saldo_c'], $r['situacao']]);
        $this->assertSame($r, $this->f->resumos([26])[26]);
        $c = $this->f->composicao(26);
        $this->assertSame([15000, $cancelado], [$c['acordado_c'], $c['cancelado_c']]);
        $this->assertSame($saldo, $c['acordado_c'] - $c['cancelado_c'] - $c['recebido_c']);
        $this->assertSame($recebido, $c['recebimentos_c'] - $c['estornado_c']);
        $t = $this->n->totais([], '2026-11-20');
        $this->assertEqualsWithDelta($entradas / 100, $t['receitas_pagas'], 0.001);
        $this->assertEqualsWithDelta($saldo / 100, $t['receitas_pendentes'], 0.001);
        $v = $this->n->visaoGeral();
        $this->assertEqualsWithDelta(($entradas - $saidas) / 100, $v['saldo_realizado'], 0.001);
        $this->assertEqualsWithDelta($saldo / 100, $v['a_receber'], 0.001);
        $this->assertSame('Finalizado', $this->db->where('idOs', 26)->get('os')->row()->status);
        $this->assertSame(26, (int) $this->db->where('os_id', 29)->get('trifase_garantia_retornos')->row()->origem_id);
    }

    private function recusa(callable $acao, string $trecho): void
    {
        $antes = [$this->db->get('trifase_financeiro_eventos')->result_array(), $this->db->get('lancamentos')->result_array(), $this->db->get('trifase_financeiro_projecoes')->result_array()];
        try {
            $acao();
        } catch (DomainException $e) {
            $this->assertStringContainsString($trecho, $e->getMessage());
            $this->assertSame($antes, [$this->db->get('trifase_financeiro_eventos')->result_array(), $this->db->get('lancamentos')->result_array(), $this->db->get('trifase_financeiro_projecoes')->result_array()]);
            return;
        }
        $this->fail('Operação aceita: ' . $trecho);
    }

    public function testCancelaCobrancaSemPagamentoPreservandoValorHistoricoERetorno(): void
    {
        $this->cobrar();
        $this->verificar(0, 15000, 0, 'Pendente', 0, 0);
        $chave = $this->k();
        $r = $this->f->cancelarCobranca(26, 15000, 'Retorno 29 sem conserto', $chave, 7);
        $this->verificar(0, 0, 15000, 'Cobrança cancelada', 0, 0);
        $this->assertSame(1, $this->db->count_all('lancamentos'));
        $e = $this->db->get('trifase_financeiro_eventos')->row();
        $this->assertSame(['cancelar', 15000, 'Retorno 29 sem conserto', 7], [$e->tipo, (int) $e->valor_c, $e->motivo, (int) $e->usuario_id]);
        $this->assertMatchesRegularExpression('/\A\d{4}-\d\d-\d\d \d\d:\d\d:\d\d\z/', $e->criado_em);
        $this->assertSame($r, $this->f->cancelarCobranca(26, 15000, 'Retorno 29 sem conserto', $chave, 7));
        $this->recusa(fn () => $this->f->cancelarCobranca(26, 15000, 'De novo', $this->k(), 7), 'Não há saldo');
        $this->recusa(fn () => $this->receber(100), 'excede saldo');
        $this->assertSame('Cobrança cancelada', $this->f->resumoCliente(26)['situacao']);
    }

    public function testCancelamentoExigeJustificativaSaldoConferidoENenhumPagamento(): void
    {
        $this->cobrar();
        $this->recusa(fn () => $this->f->cancelarCobranca(26, 15000, '  ', $this->k(), 7), 'justificativa');
        $this->recusa(fn () => $this->f->cancelarCobranca(26, 14000, 'x', $this->k(), 7), 'saldo mudou');
        $this->receber(5000);
        $this->recusa(fn () => $this->f->cancelarCobranca(26, 10000, 'x', $this->k(), 7), 'Há valor recebido');
        $this->receber(10000);
        $this->recusa(fn () => $this->f->cancelarCobranca(26, 1, 'x', $this->k(), 7), 'Há valor recebido');
        $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
    }

    public function testDevolucaoIntegralMantemOuCancelaACobranca(): void
    {
        $this->cobrar(1001);
        $a = $this->receber(15000);
        $this->devolver($a, 15000, false);
        $this->verificar(0, 15000, 0, 'Pendente', 15000, 15000);
        $b = $this->receber(15000);
        $this->verificar(15000, 0, 0, 'Quitado', 30000, 15000);
        $this->devolver($b, 15000, true);
        $this->verificar(0, 0, 15000, 'Cobrança cancelada', 30000, 30000);
        $this->assertSame(['receber', 'devolver', 'receber', 'devolver', 'cancelar'], array_column($this->f->historico(26), 'tipo'));
        $this->assertSame([], $this->f->recebimentosDisponiveis(26));
    }

    public function testPagamentoParcialDevolvidoComCancelamentoDoSaldo(): void
    {
        $this->cobrar();
        $a = $this->receber(5000);
        $chave = $this->k();
        $r = $this->devolver($a, 5000, true, $chave);
        $this->verificar(0, 0, 15000, 'Cobrança cancelada', 5000, 5000);
        $this->assertSame($r, $this->devolver($a, 5000, true, $chave));
        $this->assertSame(3, $this->db->count_all('trifase_financeiro_eventos'));
        $this->recusa(fn () => $this->devolver($a, 5000, true), 'supera o disponível');
        $this->recusa(fn () => $this->f->devolver(26, $a, 4000, '2026-11-05', 'Pix', 'Sem conserto', true, $chave, 7), 'outros dados');
    }

    public function testEstornosParciaisEmMultiplosRecebimentosRespeitamODisponivel(): void
    {
        $this->cobrar(1001);
        $a = $this->receber(10000);
        $b = $this->receber(5000);
        $this->devolver($a, 3000, false);
        $this->verificar(12000, 3000, 0, 'Parcialmente pago', 15000, 3000);
        $this->f->estornar(26, $a, 'Digitado a mais', '2026-11-06', $this->k(), 7, 2000);
        $this->verificar(10000, 5000, 0, 'Parcialmente pago', 13000, 3000);
        $this->assertSame([$a => 5000, $b => 5000], $this->f->recebimentosDisponiveis(26));
        $this->recusa(fn () => $this->devolver($a, 5001, false), 'supera o disponível');
        $this->recusa(fn () => $this->f->estornar(26, $a, 'x', '2026-11-06', $this->k(), 7, 5001), 'supera o disponível');
        $this->f->estornar(26, $a, 'Restante errado', '2026-11-07', $this->k(), 7);
        $this->verificar(5000, 10000, 0, 'Parcialmente pago', 8000, 3000);
        $this->recusa(fn () => $this->f->estornar(26, $a, 'x', '2026-11-07', $this->k(), 7), 'supera o disponível');
        $this->f->estornar(26, $b, 'Todo errado', '2026-11-07', $this->k(), 7);
        $this->verificar(0, 15000, 0, 'Pendente', 3000, 3000);
        $this->receber(15000);
        $this->verificar(15000, 0, 0, 'Quitado', 18000, 3000);
        $this->assertEqualsWithDelta(10.01, $this->n->visaoGeral()['descontos'], 0.001);
        $this->assertSame(['corrigido_c' => 7000, 'devolvido_c' => 3000], array_intersect_key($this->f->recibo(26, $a), ['corrigido_c' => 0, 'devolvido_c' => 0]));
    }

    public function testDevolucaoParcialNaoCancelaCobrancaComValorAindaRecebido(): void
    {
        $this->cobrar();
        $a = $this->receber(15000);
        $this->recusa(fn () => $this->devolver($a, 5000, true), 'Há valor recebido');
        $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
    }

    public function testPaginaDesatualizadaNaoRepeteAMesmaDevolucaoComOutraChave(): void
    {
        $this->cobrar();
        $a = $this->receber(15000);
        $enviar = fn (int $conferido) => $this->f->devolver(26, $a, 3000, '2026-11-05', 'Pix', 'x', false, $this->k(), 7, $conferido);
        $aba = $this->f->revisaoHistorico(26);
        $enviar($aba);
        $this->recusa(fn () => $enviar($aba), 'mudou');
        $this->recusa(fn () => $this->f->estornar(26, $a, 'x', '2026-11-05', $this->k(), 7, 1000, $aba), 'mudou');
        // O recebido líquido volta ao valor que a aba antiga conhecia; ainda assim ela é recusada.
        $this->receber(3000);
        $this->verificar(15000, 0, 0, 'Quitado', 18000, 3000);
        $this->recusa(fn () => $enviar($aba), 'mudou');
        $enviar($this->f->revisaoHistorico(26));
        $this->verificar(12000, 3000, 0, 'Parcialmente pago', 18000, 6000);
    }

    /** Outra aba grava entre duas leituras da tela: a página que não mostra a devolução não pode autorizar outra. */
    public function testDevolucaoGravadaDuranteALeituraDaTelaNaoAutorizaRepeticao(): void
    {
        $this->cobrar();
        foreach (['revisaoHistorico', 'resumo', 'historico', 'composicao', 'recebimentosDisponiveis'] as $ponto) {
            $a = $this->receber($this->f->resumo(26)['saldo_c']);
            $modelo = new class() extends Trifase_financeiro_model {
                public string $ponto = '';
                public ?Closure $intercalar = null;
                private function depois(string $metodo, mixed $lido): mixed
                {
                    if ($metodo === $this->ponto && $this->intercalar !== null) {
                        $acao = $this->intercalar;
                        $this->intercalar = null;
                        $acao();
                    }
                    return $lido;
                }
                public function revisaoHistorico(int $osId): int
                {
                    return $this->depois(__FUNCTION__, parent::revisaoHistorico($osId));
                }
                public function resumo(int $osId): array
                {
                    return $this->depois(__FUNCTION__, parent::resumo($osId));
                }
                public function historico(int $osId): array
                {
                    return $this->depois(__FUNCTION__, parent::historico($osId));
                }
                public function composicao(int $osId): array
                {
                    return $this->depois(__FUNCTION__, parent::composicao($osId));
                }
                public function recebimentosDisponiveis(int $osId): array
                {
                    return $this->depois(__FUNCTION__, parent::recebimentosDisponiveis($osId));
                }
            };
            $modelo->db = $this->db;
            $modelo->ponto = $ponto;
            $modelo->intercalar = fn () => $this->devolver($a, 3000, false);
            $c = new class() extends Trifase_financeiro {
                public object $db;
                public object $input;
                public object $financeiro_os;
                public object $session;
                public object $permission;
                public object $load;
                public $data = [];
                public function __construct()
                {
                    $this->session = new class() {
                        public function userdata($campo = null)
                        {
                            return 2;
                        }
                    };
                    $this->permission = new class() {
                        public function checkPermission($grupo, $permissao)
                        {
                            return false;
                        }
                    };
                    $this->load = new class() {
                        public function helper($nomes): void
                        {
                            require_once APPPATH . 'helpers/usuarios_helper.php';
                        }
                    };
                    $this->input = new class() {
                        public function method($maiusculo = false)
                        {
                            return 'GET';
                        }
                        public function post($campo = null, $xss = null)
                        {
                            return null;
                        }
                    };
                }
                public function layout()
                {
                    return $this->data;
                }
            };
            $c->db = $this->db;
            $c->financeiro_os = $modelo;
            $tela = $this->invokeMethod($c, 'tela', [$this->db->where('idOs', 26)->get('os')->row()]);
            $this->assertNull($modelo->intercalar, $ponto);
            $devolucao = $this->f->revisaoHistorico(26);
            if (! in_array($devolucao, array_map('intval', array_column($tela['financeiroEventos'], 'id')), true)) {
                $this->assertLessThan($devolucao, $tela['historicoRevisao'], $ponto);
            }
            $this->recusa(fn () => $this->f->devolver(26, $a, 3000, '2026-11-05', 'Pix', 'Sem conserto', false, $this->k(), 7, $tela['historicoRevisao']), 'mudou');
        }
    }

    public function testDevolucaoRecusaDadosInvalidosEOutraOs(): void
    {
        $this->cobrar();
        $a = $this->receber(15000);
        $this->f->formalizar(29, 1000, 0, '2026-11-15', 7);
        $tentar = fn (int $os, int $valor, string $data, string $forma, string $motivo) => fn () => $this->f->devolver($os, $a, $valor, $data, $forma, $motivo, false, $this->k(), 7);
        $this->recusa($tentar(29, 1000, '2026-11-05', 'Pix', 'x'), 'inexistente nesta OS');
        $this->recusa($tentar(26, 1000, '2026-10-31', 'Pix', 'x'), 'anterior ao recebimento');
        $this->recusa($tentar(26, 1000, date('Y-m-d', strtotime('+2 days')), 'Pix', 'x'), 'até hoje');
        $this->recusa($tentar(26, 1000, '2026-11-05', 'Cheque', 'x'), 'forma da devolução');
        $this->recusa($tentar(26, 0, '2026-11-05', 'Pix', 'x'), 'valor');
        $this->recusa($tentar(26, 1000, '2026-11-05', 'Pix', ''), 'justificativa');
    }

    public function testFalhaNoCancelamentoDesfazADevolucaoInteira(): void
    {
        $this->cobrar();
        $a = $this->receber(15000);
        $this->db->query("CREATE TRIGGER falhar BEFORE INSERT ON trifase_financeiro_eventos WHEN NEW.tipo = 'cancelar' BEGIN SELECT RAISE(ABORT, 'falha simulada'); END");
        try {
            $this->db->db_debug = false;
            @$this->devolver($a, 15000, true);
            $this->fail('Não simulou falha.');
        } catch (RuntimeException $e) {
            $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
            $this->assertSame(1, $this->db->count_all('trifase_financeiro_eventos'));
        }
    }

    public function testRegistrosAnterioresAMigracaoContinuamValidos(): void
    {
        $this->f->formalizar(26, 15000, 0, '2026-11-15', 7);
        $a = $this->receber(5000);
        $b = $this->receber(4000);
        $this->f->estornar(26, $b, 'Antigo', '2026-11-02', $this->k(), 7);
        $this->recusa(fn () => $this->f->estornar(26, $a, 'x', '2026-11-02', $this->k(), 7, 100), 'integral');
        $this->recusa(fn () => $this->devolver($a, 5000, true), 'Atualize o banco');
        $antes = $this->f->resumo(26);
        $this->migrar();
        $this->assertSame($antes, $this->f->resumo(26));
        $this->assertSame([$a => 5000], $this->f->recebimentosDisponiveis(26));
        $this->devolver($a, 5000, true);
        $this->verificar(0, 0, 15000, 'Cobrança cancelada', 5000, 5000);
    }

    public function testDevolucaoAntigaSemVinculoContinuaBloqueandoCorrecaoEDevolucaoDireta(): void
    {
        $this->cobrar();
        $a = $this->receber(15000);
        $this->db->insert('trifase_financeiro_eventos', ['os_id' => 26, 'tipo' => 'devolver', 'valor_c' => 9000, 'desconto_c' => 0, 'data_evento' => '2026-11-02', 'forma' => 'Pix', 'usuario_id' => 7, 'operacao' => 'antiga-sem-vinculo', 'payload_hash' => 'x']);
        $this->recusa(fn () => $this->f->estornar(26, $a, 'x', '2026-11-03', $this->k(), 7), 'Há devolução');
        $this->recusa(fn () => $this->devolver($a, 6000, false), 'garantia');
    }

    public function testOsCanceladaNaoUsaEstasOperacoes(): void
    {
        $this->cobrar();
        $a = $this->receber(5000);
        $this->db->where('idOs', 26)->update('os', ['status' => 'Cancelado']);
        $this->recusa(fn () => $this->devolver($a, 5000, true), 'OS cancelada');
    }

    private function reverter(int $evento, ?string $chave = null, ?int $conferido = null): array
    {
        return $this->f->reverter(26, $evento, 'Lançado por engano', $chave ?? $this->k(), 1, $conferido ?? $this->f->revisaoHistorico(26));
    }

    private function cancelar(): int
    {
        return $this->f->cancelarCobranca(26, $this->f->resumo(26)['saldo_c'], 'Engano', $this->k(), 7)['evento_id'];
    }

    /** O original fica byte a byte igual; a reversão é um evento próprio, vinculado. */
    private function conferirVinculo(array $antes, int $original): void
    {
        $eventos = $this->db->order_by('id')->get('trifase_financeiro_eventos')->result_array();
        $this->assertSame($antes, array_slice($eventos, 0, count($antes)));
        $ultimo = end($eventos);
        $this->assertSame(['reverter', $original, 1, 'Lançado por engano', ''], [$ultimo['tipo'], (int) $ultimo['referencia_id'], (int) $ultimo['usuario_id'], $ultimo['motivo'], $ultimo['forma']]);
        $this->assertNull($ultimo['lancamento_id']);
        $this->assertNotEmpty($ultimo['criado_em']);
    }

    public function testReativaCobrancaPermiteNovoCancelamentoENovoRecebimento(): void
    {
        $this->cobrar();
        $c = $this->cancelar();
        $antes = $this->db->order_by('id')->get('trifase_financeiro_eventos')->result_array();
        $chave = $this->k();
        $r = $this->reverter($c, $chave);
        $this->conferirVinculo($antes, $c);
        $this->verificar(0, 15000, 0, 'Pendente', 0, 0);
        $this->assertSame(1, $this->db->count_all('lancamentos'));
        $this->assertSame($r, $this->reverter($c, $chave));
        $this->recusa(fn () => $this->reverter($c), 'já foi revertido');
        $c2 = $this->cancelar();
        $this->verificar(0, 0, 15000, 'Cobrança cancelada', 0, 0);
        $this->recusa(fn () => $this->reverter($c), 'já foi revertido');
        $this->reverter($c2);
        $this->receber(15000);
        $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
    }

    public function testReverteEstornoIntegralEParcialSemCriarReceita(): void
    {
        $this->cobrar(1001);
        $a = $this->receber(15000);
        foreach ([15000, 4000] as $valor) {
            $e = $this->devolver($a, $valor, false)['evento_id'];
            $antes = $this->db->order_by('id')->get('trifase_financeiro_eventos')->result_array();
            $this->reverter($e);
            $this->conferirVinculo($antes, $e);
            $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
            $this->recusa(fn () => $this->reverter($e), 'já foi revertido');
        }
        $this->assertEqualsWithDelta(0, $this->n->visaoGeral()['a_pagar'], 0.001);
        $this->assertSame([$a => 15000], $this->f->recebimentosDisponiveis(26));
        $this->devolver($a, 15000, true);
        $this->verificar(0, 0, 15000, 'Cobrança cancelada', 15000, 15000);
    }

    public function testEstornoComCancelamentoAssociadoExigeReativarPrimeiro(): void
    {
        $this->cobrar();
        $a = $this->receber(5000);
        $e = $this->devolver($a, 5000, true)['evento_id'];
        $os = $this->db->where('idOs', 26)->get('os')->row();
        $c = $this->f->revisaoHistorico(26);
        $this->assertSame([$e => 'Reative primeiro a cobrança cancelada no registro #' . $c . '.', $c => null], $this->f->reversiveis($os));
        $this->recusa(fn () => $this->reverter($e), 'Reative primeiro');
        $this->reverter($c);
        $this->verificar(0, 15000, 0, 'Pendente', 5000, 5000);
        $this->reverter($e);
        $this->verificar(5000, 10000, 0, 'Parcialmente pago', 5000, 0);
        $this->assertSame([], $this->f->reversiveis($os));
    }

    public function testReverteCorrecaoIntegralEParcialEPermiteCorrigirDeNovo(): void
    {
        $this->cobrar(1001);
        $a = $this->receber(15000);
        $nativo = $this->db->where('idLancamentos', $this->f->historico(26)[0]->lancamento_id)->get('lancamentos')->row_array();
        foreach ([null, 3333, null] as $valor) {
            $e = $this->f->estornar(26, $a, 'Correção errada', '2026-11-06', $this->k(), 7, $valor)['evento_id'];
            $this->assertNotNull($this->f->recibo(26, $a));
            $this->reverter($e);
            $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
            $this->assertEquals($nativo, $this->db->where('idLancamentos', $nativo['idLancamentos'])->get('lancamentos')->row_array());
            $this->assertNull($this->f->recibo(26, $a)['estorno']);
        }
        $this->assertEqualsWithDelta(10.01, $this->n->visaoGeral()['descontos'], 0.001);
    }

    public function testMovimentacaoPosteriorImpedeReversaoIsolada(): void
    {
        $this->cobrar();
        $a = $this->receber(15000);
        $d = $this->devolver($a, 5000, false)['evento_id'];
        $b = $this->receber(5000);
        $this->recusa(fn () => $this->reverter($d), 'posterior');
        $c = $this->f->estornar(26, $b, 'Duplicado', '2026-11-06', $this->k(), 7)['evento_id'];
        $this->reverter($d);
        $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
        $this->recusa(fn () => $this->reverter($c), 'posterior');
        $this->recusa(fn () => $this->reverter($a), 'não admite');
        $this->recusa(fn () => $this->f->reverter(29, $c, 'x', $this->k(), 1, 0), 'não admite');
    }

    public function testDevolucaoECorrecaoDoMesmoRecebimentoReversiveisEmQualquerOrdem(): void
    {
        $this->cobrar(1001);
        $a = $this->receber(15000);
        $d = $this->devolver($a, 5000, false)['evento_id'];
        $c = $this->f->estornar(26, $a, 'x', '2026-11-06', $this->k(), 7)['evento_id'];
        $this->verificar(0, 15000, 0, 'Pendente', 5000, 5000);
        $this->reverter($d);
        $this->verificar(5000, 10000, 0, 'Parcialmente pago', 5000, 0);
        $this->reverter($c);
        $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
    }

    public function testReversaoDaCorrecaoNaoRepeteDescontoJaReaplicado(): void
    {
        $this->cobrar(1500);
        $a = $this->receber(15000);
        $c = $this->f->estornar(26, $a, 'x', '2026-11-06', $this->k(), 7, 3000)['evento_id'];
        $b = $this->receber(3000);
        $this->devolver($b, 3000, false);
        $this->reverter($c);
        $this->verificar(15000, 0, 0, 'Quitado', 18000, 3000);
        $this->assertEqualsWithDelta(15, $this->n->visaoGeral()['descontos'], 0.001);
        $c = $this->f->estornar(26, $a, 'x', '2026-11-06', $this->k(), 7)['evento_id'];
        $this->reverter($c);
        $this->verificar(15000, 0, 0, 'Quitado', 18000, 3000);
        $this->assertEqualsWithDelta(15, $this->n->visaoGeral()['descontos'], 0.001);
    }

    public function testQuitacaoPorReversaoDeEstornoLevaOResiduoDoDesconto(): void
    {
        $this->cobrar(1500);
        $a = $this->receber(5000);
        $d = $this->devolver($a, 2000, false)['evento_id'];
        $this->receber(10000);
        $this->reverter($d);
        $this->verificar(15000, 0, 0, 'Quitado', 15000, 0);
        $this->assertEqualsWithDelta(15, $this->n->visaoGeral()['descontos'], 0.001);
    }

    /** Sequências sorteadas (semente fixa): a cada passo, módulo e lançamentos nativos contam a mesma história. */
    public function testSequenciasSorteadasMantemCaixaSaldoEDesconto(): void
    {
        $this->migrar();
        mt_srand(20261224);
        $feitas = [];
        for ($os = 1000; $os < 1250; $os++) {
            // Valores pequenos alternados: quitação exata e resíduo de centavo aparecem com frequência.
            $total = $os % 2 ? mt_rand(3, 12) : mt_rand(3, 20000);
            $desconto = mt_rand(0, $os % 2 ? 12 : 3000);
            $this->db->insert('os', ['idOs' => $os, 'status' => 'Finalizado', 'clientes_id' => 1]);
            $this->f->formalizar($os, $total + $desconto, $desconto, '2026-11-15', 7);
            $passos = [];
            for ($i = 0; $i < 14; $i++) {
                $saldo = $this->f->resumo($os)['saldo_c'];
                $disponiveis = $this->f->recebimentosDisponiveis($os);
                $reversiveis = array_keys(array_filter($this->f->reversiveis($this->db->where('idOs', $os)->get('os')->row()), 'is_null'));
                $evento = $disponiveis === [] ? 0 : array_rand($disponiveis);
                $parte = fn (int $maximo) => mt_rand(0, 2) === 0 ? $maximo : mt_rand(1, $maximo);
                $acao = ['receber', 'receber', 'devolver', 'corrigir', 'reverter', 'reverter', 'cancelar'][mt_rand(0, 6)];
                if (($acao === 'receber' && $saldo > 0) || ($acao === 'cancelar' && $saldo > 0 && $this->f->resumo($os)['recebido_c'] === 0)) {
                    $acao === 'receber' ? $this->f->receber($os, $parte($saldo), '2026-11-01', 'Pix', $this->k(), 7) : $this->f->cancelarCobranca($os, $saldo, 'x', $this->k(), 7);
                } elseif ($acao === 'devolver' && $evento) {
                    $this->f->devolver($os, $evento, $parte($disponiveis[$evento]), '2026-11-05', 'Pix', 'x', false, $this->k(), 7);
                } elseif ($acao === 'corrigir' && $evento) {
                    $this->f->estornar($os, $evento, 'x', '2026-11-05', $this->k(), 7, $parte($disponiveis[$evento]));
                } elseif ($acao === 'reverter' && $reversiveis !== []) {
                    $this->f->reverter($os, $reversiveis[array_rand($reversiveis)], 'x', $this->k(), 1, $this->f->revisaoHistorico($os));
                } else {
                    continue;
                }
                $passos[] = $acao;
                $feitas[$acao] = ($feitas[$acao] ?? 0) + 1;
                $r = $this->f->resumo($os);
                $caixa = $pendente = $descontos = 0;
                foreach ($this->db->select('l.*')->from('lancamentos l')->join('trifase_financeiro_projecoes p', 'p.lancamento_id = l.idLancamentos')->where('p.os_id', $os)->where('p.ativo', 1)->get()->result() as $l) {
                    $liquido = (int) round($l->valor_desconto * 100);
                    $caixa += $l->baixado ? ($l->tipo === 'despesa' ? -$liquido : $liquido) : 0;
                    $pendente += $l->baixado ? 0 : $liquido;
                    $descontos += (int) round($l->valor * 100) - $liquido;
                    $this->assertGreaterThanOrEqual(0, (int) round($l->desconto * 100), "OS {$os}: " . implode(',', $passos));
                }
                $cancelado = ($r['cancelado_c'] ?? 0) > 0;
                $this->assertSame([$r['recebido_c'], $r['saldo_c'], $cancelado ? true : $desconto], [$caixa, $pendente, $cancelado ? $descontos <= $desconto : $descontos], "OS {$os} total {$total}: " . implode(',', $passos));
                $this->assertSame($r, $this->f->resumos([$os])[$os]);
            }
        }
        foreach (['receber', 'devolver', 'corrigir', 'reverter', 'cancelar'] as $acao) {
            $this->assertGreaterThan(50, $feitas[$acao] ?? 0, $acao);
        }
    }

    public function testAbaAnteriorAReativacaoNaoCancelaDeNovo(): void
    {
        $this->cobrar();
        $aba = $this->f->revisaoHistorico(26);
        $cancelar = fn (int $revisao) => $this->f->cancelarCobranca(26, 15000, 'x', $this->k(), 7, $revisao);
        $this->reverter($cancelar($aba)['evento_id']);
        $this->recusa(fn () => $cancelar($aba), 'mudou');
        $cancelar($this->f->revisaoHistorico(26));
        $this->verificar(0, 0, 15000, 'Cobrança cancelada', 0, 0);
    }

    public function testReversaoExigeJustificativaHistoricoAtualEOsAtiva(): void
    {
        $this->cobrar();
        $c = $this->cancelar();
        $this->recusa(fn () => $this->f->reverter(26, $c, ' ', $this->k(), 1, $c), 'justificativa');
        $this->recusa(fn () => $this->reverter($c, null, $c - 1), 'mudou');
        $this->db->where('idOs', 26)->update('os', ['status' => 'Cancelado']);
        $this->recusa(fn () => $this->reverter($c), 'OS está cancelada');
    }

    public function testFalhaDepoisDoEventoDeReversaoDesfazTudo(): void
    {
        $this->cobrar();
        $d = $this->devolver($this->receber(15000), 15000, false)['evento_id'];
        $this->db->query("CREATE TRIGGER falhar BEFORE UPDATE ON lancamentos BEGIN SELECT RAISE(ABORT, 'falha simulada'); END");
        $this->db->db_debug = false;
        try {
            @$this->reverter($d);
            $this->fail('Não simulou falha.');
        } catch (RuntimeException $e) {
            $this->verificar(0, 15000, 0, 'Pendente', 15000, 15000);
            $this->assertSame($d, $this->f->revisaoHistorico(26));
        }
    }

    public function testFraseDeConfirmacaoAceitaCaixaEEspacosExternos(): void
    {
        foreach (['SIM, CONFIRMO', ' sim, confirmo ', "Sim, Confirmo\u{00A0}"] as $texto) {
            $this->assertTrue(trifaseConfirmacaoDigitada($texto));
        }
        foreach (['', 'SIM', 'SIM CONFIRMO', 'SIM,  CONFIRMO', '1', null, ['SIM, CONFIRMO'], "SIM, CONFIRMO\xff"] as $texto) {
            $this->assertFalse(trifaseConfirmacaoDigitada($texto));
        }
    }

    public function testMigracaoConcedePermissaoSomenteAAdministracao(): void
    {
        $this->migrar();
        $p = array_column($this->db->order_by('idPermissao')->get('permissoes')->result_array(), 'permissoes');
        $this->assertSame(['vOs' => 1, 'cancelarCobranca' => 1, 'reverterFinanceiro' => 1], json_decode($p[0], true));
        $this->assertSame(['vOs' => 1], json_decode($p[1], true));
    }

    public function testFiltrosNaoTratamCobrancaCanceladaComoPagaNemPendente(): void
    {
        $_ENV['TRIFASE_FINANCEIRO_ENABLED'] = 'true';
        try {
            $this->cobrar();
            $this->f->cancelarCobranca(26, 15000, 'x', $this->k(), 7);
            $contar = function (array $filtro): int {
                $this->db->from('os');
                Trifase_financeiro_busca::aplicar($this->db, $filtro);
                return $this->db->where('os.idOs', 26)->count_all_results();
            };
            $this->assertSame([0, 0, 0, 1, 0, 1], array_map($contar, [
                ['financeiro' => 'quitada'], ['financeiro' => 'pendente'], ['saldo' => 'pendente'],
                ['financeiro' => 'cobranca_cancelada'], ['pendencia' => 'receber'], ['pendencia' => 'nenhuma'],
            ]));
        } finally {
            unset($_ENV['TRIFASE_FINANCEIRO_ENABLED']);
        }
    }
}
