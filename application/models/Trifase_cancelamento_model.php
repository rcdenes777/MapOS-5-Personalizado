<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'libraries/Trifase_os_lock.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_garantia_helper.php';
require_once APPPATH . 'helpers/trifase_retorno_helper.php';

/** Pedido não muda a OS; confirmação exige conferência atual e conciliação. */
class Trifase_cancelamento_model extends CI_Model
{
    public function historico(int $os): array
    {
        return $this->db->where('os_id', $os)->order_by('id', 'desc')->get('trifase_cancelamentos')->result();
    }

    public function atual(int $os): ?object
    {
        return $this->db->where('os_id', $os)->where_in('tipo', ['solicitar', 'retirar', 'confirmar'])->order_by('id', 'desc')->get('trifase_cancelamentos', 1)->row() ?: null;
    }

    /** Fila de cancelamentos pendentes para análise financeira, sem N+1. */
    public function pendentes(array $resumos = []): array
    {
        if (! $this->db->table_exists('trifase_cancelamentos')) {
            return [];
        }
        $ultimos = '(SELECT os_id, MAX(id) AS max_id FROM trifase_cancelamentos WHERE tipo IN (\'solicitar\', \'retirar\', \'confirmar\') GROUP BY os_id) tf_ultimos';
        $linhas = $this->db->select('c.id AS pedido_id, c.os_id, c.solicitante, c.motivo, c.criado_em, o.status, o.clientes_id, o.faturado, cl.nomeCliente')
            ->from('trifase_cancelamentos c')
            ->join($ultimos, 'tf_ultimos.max_id = c.id')
            ->join('os o', 'o.idOs = c.os_id')
            ->join('clientes cl', 'cl.idClientes = o.clientes_id', 'left')
            ->where('c.tipo', 'solicitar')
            ->where('o.status !=', 'Cancelado')
            ->order_by('c.id', 'desc')
            ->get()
            ->result();
        if ($linhas === []) {
            return [];
        }
        $ids = array_map(static fn ($l) => (int) $l->os_id, $linhas);
        $faltantes = array_values(array_diff($ids, array_keys($resumos)));
        if ($faltantes !== [] && trifaseFinanceiroClienteDisponivel($this->db)) {
            require_once APPPATH . 'models/Trifase_financeiro_model.php';
            $f = new Trifase_financeiro_model();
            $f->db = $this->db;
            $resumos += $f->resumos($faltantes);
        }
        $itens = [];
        foreach ($linhas as $l) {
            $osId = (int) $l->os_id;
            $osObj = (object) ['idOs' => $osId, 'status' => $l->status, 'faturado' => $l->faturado];
            $c = $this->conferencia($osObj);
            $tecnica = $this->tecnicaValida($osId, (int) $l->pedido_id, $c);
            $r = $resumos[$osId] ?? null;
            $itens[] = [
                'os_id' => $osId,
                'pedido_id' => (int) $l->pedido_id,
                'clientes_id' => (int) $l->clientes_id,
                'nomeCliente' => (string) ($l->nomeCliente ?? 'Cliente removido'),
                'solicitante' => (string) $l->solicitante,
                'motivo' => (string) $l->motivo,
                'criado_em' => (string) $l->criado_em,
                'tecnica_concluida' => $tecnica !== null && $c['pecas'] === [],
                'total_c' => $r !== null ? (int) $r['total_c'] : null,
                'recebido_c' => $r !== null ? (int) ($r['recebido_original_c'] ?? $r['recebido_c']) : null,
                'devolvido_c' => $r !== null ? (int) ($r['reembolsado_c'] ?? 0) : null,
                'saldo_c' => $r !== null ? (int) $r['saldo_c'] : null,
                'resumo' => $r,
            ];
        }
        return $itens;
    }

    /** Projeta somente cancelamentos confirmados; ausência de faturamento não prova saldo zero. */
    public function resumosEncerrados(array $ids, array $resumos): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));
        if ($ids === [] || ! $this->db->table_exists('trifase_cancelamentos')) {
            return $resumos;
        }
        $eventos = $this->db->select('c.os_id, c.retrato')->from('trifase_cancelamentos c')
            ->join('os o', 'o.idOs = c.os_id')->where_in('c.os_id', $ids)
            ->where('o.status', 'Cancelado')->where('c.tipo', 'confirmar')
            ->order_by('c.id', 'asc')->get()->result();
        foreach ($eventos as $e) {
            $id = (int) $e->os_id;
            $r = json_decode($e->retrato, true);
            if (! isset($resumos[$id]) && is_array($r) && array_key_exists('financeiro', $r) && $r['financeiro'] === null
                && (int) ($r['acerto']['total_final_c'] ?? 0) === 0) {
                $resumos[$id] = ['total_c' => 0, 'recebido_c' => 0, 'saldo_c' => 0, 'situacao' => 'Sem pendência'];
            }
            if (isset($resumos[$id]) && $resumos[$id]['saldo_c'] === 0 && ($resumos[$id]['cancelado_c'] ?? 0) === 0) {
                $resumos[$id]['situacao'] = 'Sem pendência';
            }
        }
        return $resumos;
    }

    public function conferencia(object $os): array
    {
        $id = (int) $os->idOs;
        $pecas = $this->db->select('i.idProdutos_os AS id, i.produtos_id, i.quantidade, i.preco, i.subTotal, p.descricao AS nome')->from('produtos_os i')
            ->join('produtos p', 'p.idProdutos = i.produtos_id', 'left')->where('i.os_id', $id)->order_by('i.idProdutos_os')->get()->result_array();
        $servicos = $this->db->select('i.*, s.nome')->from('servicos_os i')->join('servicos s', 's.idServicos = i.servicos_id', 'left')->where('i.os_id', $id)->order_by('i.idServicos_os')->get()->result_array();
        $bloqueios = [];
        if (in_array($os->status, ['Cancelado', 'Faturado', 'Finalizado'], true)) {
            $bloqueios[] = 'Atendimento cancelado, faturado legado ou concluído: concilie o encerramento antes de cancelar.';
        }
        $financeiro = null;
        if (trifaseFinanceiroOsGerida($this->db, $id)) {
            if (trifaseFinanceiroProjecaoDisponivel($this->db)) {
                require_once APPPATH . 'models/Trifase_financeiro_model.php';
                $f = new Trifase_financeiro_model();
                $f->db = $this->db;
                $financeiro = $f->resumo($id);
            } else {
                // Sem a tabela de eventos o saldo é desconhecido: não cancelar às cegas.
                $bloqueios[] = 'A projeção financeira está indisponível nesta instalação. Concilie o financeiro antes de cancelar.';
            }
        } elseif ((int) ($os->faturado ?? 0) === 1 || ! empty($os->lancamento)) {
            $bloqueios[] = 'Existe faturamento ou lançamento anterior não conciliado. Concilie-o no financeiro antes do cancelamento.';
        }
        require_once APPPATH . 'helpers/os_helper.php';
        if ($this->db->table_exists('lancamentos') && $this->db->where_in('descricao', osDescricoesDaFatura($id))->count_all_results('lancamentos')) {
            if ($financeiro === null || ! $this->db->table_exists('trifase_financeiro_projecoes')
                || $this->db->where_in('descricao', osDescricoesDaFatura($id))->where('NOT EXISTS (SELECT 1 FROM trifase_financeiro_projecoes tfp WHERE tfp.lancamento_id = lancamentos.idLancamentos AND tfp.os_id = ' . $id . ')', null, false)->count_all_results('lancamentos') > 0) {
                $bloqueios[] = 'Existem lançamentos nativos vinculados à fatura desta OS. Concilie-os no financeiro.';
            }
        }
        if ($this->db->table_exists('trifase_financeiro_eventos') && $this->db->where('os_id', $id)->count_all_results('trifase_financeiro_eventos') && $financeiro === null) {
            $bloqueios[] = 'Há eventos financeiros sem obrigação identificada. Solicite conferência do financeiro.';
        }
        if ($this->db->table_exists('cobrancas') && $this->db->where('os_id', $id)->count_all_results('cobrancas') > 0) {
            $bloqueios[] = 'Existe cobrança associada à OS. Confira sua situação no financeiro.';
        }
        if ($this->db->table_exists('trifase_atendimentos') && $this->db->where('os_id', $id)->count_all_results('trifase_atendimentos')) {
            $bloqueios[] = 'A conclusão técnica já está registrada. Preserve-a e concilie o atendimento antes de cancelar.';
        }
        if ($this->db->table_exists('trifase_entregas_estado') && $this->db->where('os_id', $id)->where('evento_id IS NOT NULL', null, false)->count_all_results('trifase_entregas_estado')) {
            $bloqueios[] = 'Há entrega física registrada. Confira o comprovante antes de cancelar.';
        }
        if (trifaseRetornoTemDerivados($this->db, $id) || trifaseGarantiaResolucaoExecutada($this->db, $id)) {
            $bloqueios[] = 'Há retorno ou solução de garantia vinculada. Preserve o histórico e concilie a garantia.';
        }
        $retrato = ['os' => $id, 'status' => $os->status, 'pecas' => $pecas, 'servicos' => $servicos, 'financeiro' => $financeiro, 'bloqueios' => $bloqueios];
        return $retrato + ['hash' => hash('sha256', json_encode($retrato, JSON_THROW_ON_ERROR))];
    }

    public function solicitar(int $id, string $origem, string $motivo, int $usuario, string $operacao): int
    {
        if (! in_array($origem, ['cliente', 'assistencia'], true)) {
            throw new DomainException('Escolha se o pedido foi feito pelo cliente ou por iniciativa da assistência.');
        }
        $motivo = $this->texto($motivo, 2000);
        return $this->executar($id, $usuario, $operacao, ['solicitar', $origem, $motivo], function ($os) use ($id, $origem, $motivo, $usuario, $operacao) {
            if ($os->status === 'Cancelado' || ($this->atual($id)->tipo ?? '') === 'solicitar') {
                throw new DomainException('Esta OS já está cancelada ou tem pedido pendente. Confira o histórico.');
            }
            $cliente = $this->db->select('nomeCliente')->where('idClientes', (int) $os->clientes_id)->get('clientes', 1)->row();
            if ($origem === 'cliente' && ($cliente === null || trim((string) $cliente->nomeCliente) === '')) {
                throw new DomainException('Confira o cliente vinculado à OS antes de registrar o pedido.');
            }
            $nome = (string) ($cliente->nomeCliente ?? '');
            $solicitante = $origem === 'cliente' ? mb_substr('Cliente: ' . $nome, 0, 160) : 'Por iniciativa da assistência';
            $retrato = $this->conferencia($os);
            if ($retrato['bloqueios'] !== []) {
                throw new DomainException(implode(' ', $retrato['bloqueios']));
            }
            $retrato['solicitacao'] = ['origem' => $origem, 'cliente_id' => (int) $os->clientes_id, 'nome_cliente' => $nome];
            return $this->evento($id, 'solicitar', null, $solicitante, $motivo, $retrato, $usuario, $operacao);
        });
    }

    public function retirar(int $id, int $pedido, string $motivo, int $usuario, string $operacao): int
    {
        $motivo = $this->texto($motivo, 2000);
        return $this->executar($id, $usuario, $operacao, ['retirar', $pedido, $motivo], function ($os) use ($id, $pedido, $motivo, $usuario, $operacao) {
            $p = $this->pedido($id, $pedido);
            return $this->evento($id, 'retirar', $pedido, $p->solicitante, $motivo, $this->conferencia($os), $usuario, $operacao);
        });
    }

    public function retirarItem(int $id, int $pedido, string $tipo, int $item, int $usuario, string $operacao, ?string $perda = null, ?int $quantidade = null): int
    {
        if ($quantidade !== null && ($tipo !== 'produto' || $quantidade <= 0)) {
            throw new DomainException('Informe uma quantidade inteira de peças maior que zero.');
        }
        if (! in_array($tipo, ['produto', 'servico'], true)) {
            throw new DomainException('Tipo de item inválido.');
        }
        if ($perda !== null) {
            if ($tipo !== 'produto') {
                throw new DomainException('Somente peças podem ser registradas como consumidas.');
            }
            $perda = $this->texto($perda, 2000);
        }
        $dados = ['retirar_item', $pedido, $tipo, $item];
        if ($perda !== null) {
            $dados[] = $perda;
        }
        if ($quantidade !== null) {
            $dados[] = ['quantidade' => $quantidade];
        }
        return $this->executar($id, $usuario, $operacao, $dados, function ($os) use ($id, $pedido, $tipo, $item, $usuario, $operacao, $perda, $quantidade) {
            $solicitacao = $this->pedido($id, $pedido);
            $conferencia = $this->conferencia($os);
            if ($conferencia['bloqueios'] !== []) {
                throw new DomainException(implode(' ', $conferencia['bloqueios']));
            }
            $produto = $tipo === 'produto';
            $tabela = $produto ? 'produtos_os' : 'servicos_os';
            $chave = $produto ? 'idProdutos_os' : 'idServicos_os';
            $campoId = $produto ? 'id' : $chave;
            $itens = $conferencia[$produto ? 'pecas' : 'servicos'];
            $registro = array_column($itens, null, $campoId)[$item] ?? null;
            if ($registro === null) {
                throw new DomainException('O item já foi retirado ou não pertence a esta OS.');
            }

            $disponivel = (int) $registro['quantidade'];
            $processada = $quantidade ?? $disponivel;
            if ($produto && ($processada <= 0 || $processada > $disponivel)) {
                throw new DomainException('A quantidade supera o que resta nesta linha. Recarregue a página.');
            }
            $restante = $disponivel - $processada;
            $movimento = null;
            $motivo = $produto ? 'Peça não utilizada devolvida ao estoque' : 'Serviço não executado retirado';
            $custo = null;
            if ($perda !== null) {
                $motivo = 'Peça consumida ou perdida';
                if ($this->db->table_exists('trifase_os_custos')) {
                    $custo = $this->db->where(['os_id' => $id, 'tipo' => 'produto', 'item_id' => $item])
                        ->order_by('id', 'desc')->get('trifase_os_custos', 1)->row()->custo_unitario_c ?? null;
                }
            }
            if ($produto) {
                require_once APPPATH . 'models/Trifase_estoque_model.php';
                $estoque = new Trifase_estoque_model();
                $estoque->db = $this->db;
                $produtoId = (int) $registro['produtos_id'];
                $saldoBaixa = $estoque->saldoBaixaDaLinha($id, $item, $produtoId);
                $devolvida = $perda === null && $saldoBaixa >= $disponivel ? $processada : 0;
                $tipoMovimento = $perda !== null ? 'os_consumo' : ($devolvida > 0 ? 'os_devolucao' : 'os_conciliacao');
                if ($perda === null && $devolvida === 0) {
                    $motivo = 'Peça não utilizada conciliada sem entrada no estoque: baixa não comprovada para toda a linha';
                }
                if ($saldoBaixa > 0) {
                    $movimento = $estoque->movimentar($produtoId, $tipoMovimento, $processada, null, date('Y-m-d'), $motivo, 'OS #' . $id . ' · pedido #' . $pedido, $usuario, hash('sha256', 'cancelamento:' . $operacao), null, ['os_id' => $id, 'os_item_id' => $item]);
                }
            }

            if ($restante > 0) {
                $linha = $this->db->where(['os_id' => $id, $chave => $item])->get($tabela, 1)->row();
                $subtotal = financeiroCentavos((string) $registro['subTotal']);
                $bruto = financeiroCentavos((string) $registro['preco']) * $restante;
                // Rateia o total existente sem aplicar desconto ao acerto financeiro.
                $retirado = intdiv($subtotal, $disponivel) * $processada + min($subtotal % $disponivel, $processada);
                $subtotalRestante = $subtotal - $retirado;
                $dadosRestantes = ['quantidade' => $restante];
                if (($linha->tipo_desconto ?? null) === 'porcento') {
                    [$desconto] = osDescontoDoItem($bruto / 100, 'porcento', $linha->desconto);
                    $subtotalRestante = financeiroCentavos((string) $desconto['subTotal']);
                } elseif (($linha->tipo_desconto ?? null) === 'real') {
                    $dadosRestantes['desconto'] = financeiroDecimal(max(0, $bruto - $subtotalRestante));
                }
                $retirado = $subtotal - $subtotalRestante;
                $dadosRestantes['subTotal'] = financeiroDecimal($subtotalRestante);
                $registro['subTotal'] = financeiroDecimal($retirado);
                $gravado = $this->db->where(['os_id' => $id, $chave => $item])->update($tabela, $dadosRestantes);
            } else {
                $gravado = $this->db->where(['os_id' => $id, $chave => $item])->delete($tabela);
            }
            if (! $gravado || $this->db->affected_rows() !== 1) {
                throw new RuntimeException('Não foi possível retirar o item.');
            }
            if ($conferencia['financeiro'] === null && ! $this->db->where('idOs', $id)->update('os', ['desconto' => 0, 'valor_desconto' => 0, 'tipo_desconto' => null])) {
                throw new RuntimeException('Não foi possível atualizar o desconto da OS.');
            }
            if ($produto) {
                $registro['quantidade'] = $processada;
            }
            $descricao = $motivo . ': ' . $registro['nome'] . ' · Qtd. ' . $registro['quantidade'];
            $retrato = ['tipo' => $tipo, 'item' => $registro, 'movimento_estoque_id' => $movimento];
            if ($produto && $perda === null) {
                $retrato['quantidade_devolvida_estoque'] = $devolvida;
            }
            if ($restante > 0) {
                $retrato['quantidade_restante'] = $restante;
            }
            if ($perda !== null) {
                $descricao .= ' · ' . $perda;
                $retrato['custo_unitario_c'] = $custo !== null ? (int) $custo : null;
            }
            return $this->evento($id, $perda !== null ? 'consumir_peca' : 'retirar_item', $pedido, $solicitacao->solicitante, $descricao, $retrato, $usuario, $operacao);
        });
    }

    public function hashTecnico(array $c): string
    {
        $pecas = array_map(static fn ($i) => [$i['id'], $i['produtos_id'], $i['quantidade']], $c['pecas']);
        $servicos = array_map(static fn ($i) => [$i['idServicos_os'], $i['servicos_id'], $i['quantidade']], $c['servicos']);
        return hash('sha256', json_encode([$c['os'], $c['status'], $pecas, $servicos], JSON_THROW_ON_ERROR));
    }

    public function tecnicaValida(int $id, int $pedido, array $c): ?object
    {
        $e = $this->db->where('os_id', $id)->where('pedido_id', $pedido)->where('tipo', 'tecnica')->order_by('id', 'desc')->get('trifase_cancelamentos', 1)->row();
        if ($e === null || $c['pecas'] !== []) {
            return null;
        }
        $r = json_decode($e->retrato, true, 32, JSON_THROW_ON_ERROR);
        if ($c['servicos'] !== [] && ($r['tecnica']['servicos_vinculados_executados'] ?? false) !== true) {
            return null;
        }
        return isset($r['hash_tecnico']) && hash_equals($r['hash_tecnico'], $this->hashTecnico($c)) ? $e : null;
    }

    public function conferirTecnica(int $id, int $pedido, array $dados, int $usuario, string $operacao): int
    {
        return $this->executar($id, $usuario, $operacao, ['tecnica', $pedido, $dados], function ($os) use ($id, $pedido, $dados, $usuario, $operacao) {
            $p = $this->pedido($id, $pedido);
            $c = $this->conferencia($os);
            if ($os->status === 'Cancelado' || ! is_string($dados['hash_tecnico'] ?? null) || ! hash_equals($this->hashTecnico($c), $dados['hash_tecnico'])) {
                throw new DomainException('Os dados técnicos mudaram. Reabra a conferência.');
            }
            if ($c['pecas'] !== []) {
                throw new DomainException('Registre a devolução ou o consumo de cada peça antes de liberar a conferência financeira.');
            }
            $servicosConferidos = ($dados['servicos_executados'] ?? '') === '1'
                || ($c['servicos'] === [] && ($dados['servicos_nao_executados'] ?? '') === '1');
            if (($dados['pecas_nao_utilizadas'] ?? '') !== '1' || ! $servicosConferidos) {
                throw new DomainException('Confirme peças e serviços. Pendências técnicas precisam ser conciliadas antes de liberar o financeiro.');
            }
            if (isset($dados['financeiro_conferido'])) {
                throw new DomainException('A conferência técnica não registra conferência financeira.');
            }
            $obs = $this->texto($dados['observacoes_tecnicas'] ?? '', 2000, false);
            $c['hash_tecnico'] = $this->hashTecnico($c);
            $c['tecnica'] = ['pecas_conferidas' => true, 'servicos_conferidos' => true, 'servicos_vinculados_executados' => ($dados['servicos_executados'] ?? '') === '1', 'observacoes' => $obs];
            return $this->evento($id, 'tecnica', $pedido, $p->solicitante, $obs !== '' ? $obs : 'Peças e serviços conferidos pelo responsável técnico.', $c, $usuario, $operacao);
        });
    }

    /** Cálculo do acerto financeiro de cancelamento: 3 resultados possíveis sem cobrança automática. */
    public function calcularAcerto(?array $financeiro, int $devido, int $desconto): array
    {
        if ($devido < 0 || $devido > 999999999 || $desconto < 0 || $desconto > $devido) {
            throw new DomainException('Informe valor devido e desconto negociado válidos (o desconto não pode superar o valor devido).');
        }
        $liquido = $devido - $desconto;
        $recebidoBruto = $financeiro !== null ? (int) ($financeiro['recebido_original_c'] ?? $financeiro['recebido_c']) : 0;
        $jaDevolvido = $financeiro !== null ? (int) ($financeiro['reembolsado_c'] ?? 0) : 0;
        $retido = $financeiro !== null ? (int) $financeiro['recebido_c'] : 0;
        $aDevolver = max(0, $retido - $liquido);
        $aReceber = max(0, $liquido - $retido);
        $resultado = $aDevolver > 0 ? 'a_devolver' : ($aReceber > 0 ? 'a_receber' : 'sem_pendencias');
        return [
            'valor_devido_c' => $devido,
            'desconto_c' => $desconto,
            'total_final_c' => $liquido,
            'recebido_bruto_c' => $recebidoBruto,
            'ja_devolvido_c' => $jaDevolvido,
            'recebido_liquido_c' => $retido,
            'a_devolver_c' => $aDevolver,
            'a_receber_c' => $aReceber,
            'resultado' => $resultado,
        ];
    }

    public function centavos(mixed $valor, bool $padraoZero = true): int
    {
        if (is_int($valor)) {
            if ($valor < 0 || $valor > 999999999) {
                throw new DomainException('Valor monetário inválido.');
            }
            return $valor;
        }
        if (! is_string($valor)) {
            if ($padraoZero && $valor === null) {
                return 0;
            }
            throw new DomainException('Valor monetário inválido.');
        }
        $t = trim(str_replace(['R$', ' '], '', $valor));
        if ($t === '') {
            if ($padraoZero) {
                return 0;
            }
            throw new DomainException('Informe o valor monetário.');
        }
        if (str_contains($t, ',')) {
            $t = str_replace('.', '', $t);
            $t = str_replace(',', '.', $t);
        }
        if (! preg_match('/\A(\d{1,7})(?:\.(\d{1,2}))?\z/', $t, $m)) {
            throw new DomainException('Valor monetário inválido.');
        }
        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    public function confirmar(int $id, int $pedido, array $dados, int $usuario, string $operacao): int
    {
        return $this->executar($id, $usuario, $operacao, ['confirmar', $pedido, $dados], function ($os) use ($id, $pedido, $dados, $usuario, $operacao) {
            $p = $this->pedido($id, $pedido);
            $c = $this->conferencia($os);
            if (! is_string($dados['hash'] ?? null) || ! hash_equals($c['hash'], $dados['hash'])) {
                throw new DomainException('A OS mudou desde a conferência. Reabra o cancelamento e confira os dados atuais.');
            }
            $tecnica = $this->tecnicaValida($id, $pedido, $c);
            if ($tecnica === null) {
                throw new DomainException('A conferência financeira exige peças removidas da OS e conferência técnica registrada para os itens atuais.');
            }
            if ($c['bloqueios'] !== []) {
                throw new DomainException(implode(' ', $c['bloqueios']));
            }
            if (($dados['financeiro_conferido'] ?? '') !== '1' || ($dados['confirmar'] ?? '') !== '1') {
                throw new DomainException('Confirme a conferência financeira e o cancelamento.');
            }
            $devido = $this->centavos($dados['valor_devido'] ?? null);
            $desconto = $this->centavos($dados['desconto'] ?? null);
            $acerto = $this->calcularAcerto($c['financeiro'], $devido, $desconto);
            $exigeAcerto = $c['financeiro'] !== null || $devido > 0 || $desconto > 0;
            $observacoes = $this->texto($dados['conferencia'] ?? '', 2000, $exigeAcerto);
            if ($exigeAcerto) {
                if (($dados['acerto_confirmado'] ?? '') !== '1') {
                    throw new DomainException('Confirme os valores do acerto financeiro (valor devido, desconto e cálculo de devolução ou saldo) antes de concluir o cancelamento.');
                }
                require_once APPPATH . 'models/Trifase_financeiro_model.php';
                $f = new Trifase_financeiro_model();
                $f->db = $this->db;
                $dataDev = '';
                $formaDev = '';
                $refDev = '';
                if ($acerto['a_devolver_c'] > 0) {
                    $informadoDev = $this->centavos($dados['valor_devolucao'] ?? null, false);
                    if ($informadoDev !== $acerto['a_devolver_c']) {
                        throw new DomainException('O valor informado para devolução deve corresponder exatamente ao valor a devolver calculado no acerto.');
                    }
                    $dataDev = $this->texto($dados['data_devolucao'] ?? '', 10, true);
                    $formaDev = $this->texto($dados['forma_devolucao'] ?? '', 64, true);
                    $refDev = $this->texto($dados['referencia_devolucao'] ?? '', 300, true);
                    $acerto['devolucao'] = ['valor_c' => $informadoDev, 'data' => $dataDev, 'forma' => $formaDev, 'referencia' => $refDev];
                } elseif (isset($dados['valor_devolucao']) && trim((string) $dados['valor_devolucao']) !== '' && $this->centavos($dados['valor_devolucao']) !== 0) {
                    throw new DomainException('Não há valor a devolver neste cancelamento.');
                }
                $c['financeiro_apos_acerto'] = $f->acertarCancelamento($os, $devido, $desconto, $acerto['a_devolver_c'], $dataDev, $formaDev, $refDev, $observacoes, $usuario, $operacao);
                // Sem obrigação anterior, o novo saldo precisa ter sido constituído.
                if ($c['financeiro'] === null && $acerto['a_receber_c'] > 0
                    && ((int) ($c['financeiro_apos_acerto']['total_c'] ?? -1) !== $acerto['total_final_c']
                        || (int) ($c['financeiro_apos_acerto']['saldo_c'] ?? -1) !== $acerto['a_receber_c']
                        || (int) ($c['financeiro_apos_acerto']['recebido_c'] ?? -1) !== 0)) {
                    throw new DomainException('Não foi possível constituir o saldo a receber do cancelamento. Confira a estrutura financeira antes de confirmar.');
                }
            } elseif (isset($dados['valor_devolucao']) && trim((string) $dados['valor_devolucao']) !== '' && $this->centavos($dados['valor_devolucao']) !== 0) {
                throw new DomainException('Não há valor a devolver neste cancelamento.');
            }
            $motivo = $observacoes !== '' ? $observacoes : 'Conferência financeira confirmada após a liberação técnica; sem observações adicionais.';
            $c['acerto'] = $acerto;
            $c['conferencia'] = ['tecnica_evento_id' => (int) $tecnica->id, 'tecnico_id' => (int) $tecnica->usuario_id, 'financeiro_conferido' => true, 'observacoes' => $observacoes, 'acerto' => $acerto];
            $evento = $this->evento($id, 'confirmar', $pedido, $p->solicitante, $motivo, $c, $usuario, $operacao);
            if (! $this->db->insert('os_historico', ['os_id' => $id, 'status_anterior' => $os->status, 'status_novo' => 'Cancelado', 'usuarios_id' => $usuario, 'data_hora' => date('Y-m-d H:i:s')])
                || ! $this->db->where('idOs', $id)->update('os', ['status' => 'Cancelado'])) {
                throw new RuntimeException('Não foi possível confirmar o cancelamento.');
            }
            return $evento;
        });
    }

    private function pedido(int $id, int $pedido): object
    {
        $p = $this->atual($id);
        if ($p === null || $p->tipo !== 'solicitar' || (int) $p->id !== $pedido) {
            throw new DomainException('Pedido alterado ou já encerrado. Reabra a OS.');
        }
        return $p;
    }

    private function texto(mixed $valor, int $limite, bool $obrigatorio = true): string
    {
        if (! is_string($valor) || ! mb_check_encoding($valor, 'UTF-8') || ($obrigatorio && trim($valor) === '') || mb_strlen($valor) > $limite || preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $valor)) {
            throw new DomainException('Informe solicitante, motivo e conferência válidos, respeitando os limites dos campos.');
        }
        return trim($valor);
    }

    private string $hashOperacao = '';

    private function executar(int $id, int $usuario, string $operacao, array $dados, callable $acao): int
    {
        if ($usuario <= 0 || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $operacao)) {
            throw new DomainException('Operador ou identificador inválido. Reabra a OS.');
        }
        $hash = hash('sha256', json_encode([$id, $usuario, $dados], JSON_THROW_ON_ERROR));
        $lock = new Trifase_os_lock($this->db, $id);
        try {
            $anterior = $this->db->where('operacao', $operacao)->get('trifase_cancelamentos', 1)->row();
            if ($anterior !== null) {
                if (! hash_equals($anterior->payload_hash, $hash)) {
                    throw new DomainException('Chave já utilizada com outros dados.');
                }
                $lock->finalizar(true);
                return (int) $anterior->id;
            }
            $this->hashOperacao = $hash;
            $resultado = $acao($lock->os);
            $lock->finalizar(true);
            return $resultado;
        } catch (Throwable $e) {
            $lock->finalizar(false);
            throw $e;
        }
    }

    private function evento(int $id, string $tipo, ?int $pedido, string $solicitante, string $motivo, array $retrato, int $usuario, string $operacao): int
    {
        $json = json_encode($retrato, JSON_THROW_ON_ERROR);
        if (strlen($json) > 60000 || ! $this->db->insert('trifase_cancelamentos', ['os_id' => $id, 'tipo' => $tipo, 'pedido_id' => $pedido, 'solicitante' => $solicitante, 'motivo' => $motivo, 'retrato' => $json, 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s'), 'operacao' => $operacao, 'payload_hash' => $this->hashOperacao])) {
            throw new RuntimeException('Não foi possível preservar o registro do cancelamento.');
        }
        return (int) $this->db->insert_id();
    }
}
