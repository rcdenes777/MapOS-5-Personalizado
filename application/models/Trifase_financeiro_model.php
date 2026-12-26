<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'libraries/Trifase_os_lock.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_atendimento_helper.php';
require_once APPPATH . 'helpers/trifase_retorno_helper.php';
require_once APPPATH . 'helpers/trifase_garantia_helper.php';

/** Regras financeiras e técnicas da extensão Trifase. */
class Trifase_financeiro_model extends CI_Model
{
    private const FORMAS = ['Pix', 'Dinheiro', 'Cartão de Crédito', 'Cartão de Débito', 'Transferência'];

    /** Entrada interna para ensaios com totais explícitos; não exposta por HTTP. */
    public function formalizar(int $osId, int $bruto, int $desconto, string $vencimento, int $usuario): array
    {
        return $this->transacao($osId, fn ($os) => $this->formalizarBloqueada($os, $bruto, $desconto, $vencimento, $usuario));
    }

    /** Calcula itens/descontos somente depois de obter a mesma trava dos editores. */
    public function formalizarCalculado(int $osId, string $vencimento, int $usuario, callable $calcular): array
    {
        return $this->transacao($osId, function ($os) use ($vencimento, $usuario, $calcular) {
            $t = $calcular($os);
            return $this->formalizarBloqueada($os, financeiroCentavos(number_format($t['bruto'], 2, '.', '')), financeiroCentavos(number_format($t['desconto'], 2, '.', '')), $vencimento, $usuario);
        });
    }

    private function formalizarBloqueada(object $os, int $bruto, int $desconto, string $vencimento, int $usuario): array
    {
        $this->dataValida($vencimento);
        if ($usuario <= 0 || $bruto <= 0 || $bruto > 999999999 || $desconto < 0 || $desconto >= $bruto) {
            throw new DomainException('Total inválido.');
        }
        $osId = (int) $os->idOs;
        if ((int) $os->faturado !== 0 || in_array($os->status, ['Faturado', 'Cancelado'], true) || $this->obrigacao($osId)) {
            throw new DomainException('OS já faturada ou cancelada.');
        }
        if (trifaseGarantiaOperacoesHabilitadas() && $this->db->table_exists('trifase_garantia_retornos') && $this->db->where('os_id', $osId)->count_all_results('trifase_garantia_retornos')) {
            require_once APPPATH . 'models/Trifase_orcamento_model.php';
            $q = new Trifase_orcamento_model();
            $q->db = $this->db;
            $av = $this->db->where('os_id', $osId)->where('tipo', 'avaliar')->order_by('id', 'desc')->get('trifase_garantia_eventos', 1)->row();
            $v = $q->atual($osId);
            $d = $v ? $q->decisao((int) $v->id) : null;
            $retrato = $q->retrato($os);
            if (! $av || $av->solucao !== 'novo_orcamento' || ! $v || ! $v->ativo || ! $d || $d->tipo !== 'aprovar'
                || ! hash_equals($v->conteudo_hash, $q->hash($retrato)) || $bruto - $desconto !== $retrato['total_c']) {
                throw new DomainException('Fature o retorno somente com novo orçamento vigente, aprovado e sem alterações nos itens ou valores.');
            }
        }
        $principal = $this->lancamento($osId, $bruto, $desconto, $vencimento, null, '', $usuario, false);
        $this->gravar('trifase_financeiro_obrigacoes', ['os_id' => $osId, 'bruto_c' => $bruto, 'desconto_c' => $desconto, 'vencimento' => $vencimento, 'principal_id' => $principal, 'usuario_id' => $usuario]);
        $this->gravar('trifase_financeiro_projecoes', ['lancamento_id' => $principal, 'os_id' => $osId, 'ativo' => 1]);
        $this->atualizar('os', ['faturado' => 1, 'lancamento' => $principal], ['idOs' => $osId]);
        return $this->resumo($osId);
    }

    public function receber(int $osId, int $valor, string $data, string $forma, string $chave, int $usuario): array
    {
        $this->dataValida($data);
        if ($usuario <= 0 || $valor <= 0 || ! in_array($forma, self::FORMAS, true)) {
            throw new DomainException('Recebimento inválido.');
        }
        return $this->transacao($osId, function ($os) use ($osId, $valor, $data, $forma, $chave, $usuario) {
            $hash = $this->hashOperacao([$osId, 'receber', $valor, $data, $forma, $usuario]);
            if ($id = $this->repeticao($chave, $hash)) {
                return ['evento_id' => $id] + $this->resumo($osId);
            }
            $o = $this->exigirObrigacao($osId);
            $r = $this->resumo($osId);
            if ($valor > $r['saldo_c']) {
                throw new DomainException('Recebimento excede saldo.');
            }
            if ($os->status === 'Cancelado' && ! $this->cancelamentoAdmiteRecebimento($osId)) {
                throw new DomainException('Saldo de OS cancelada exige retificação financeira autorizada.');
            }
            // Distribuição incremental: não altera a parcela de desconto de recebimentos anteriores.
            $descontoRestante = (int) $o->desconto_c - $this->descontoRecebido($osId);
            $parte = $valor === $r['saldo_c'] ? $descontoRestante : intdiv($descontoRestante * $valor, $r['saldo_c']);
            $lancamento = $this->lancamento($osId, $valor + $parte, $parte, $o->vencimento, $data, $forma, $usuario);
            $id = $this->gravarEvento(['os_id' => $osId, 'tipo' => 'receber', 'referencia_id' => null, 'valor_c' => $valor, 'desconto_c' => $parte, 'data_evento' => $data, 'forma' => $forma, 'lancamento_id' => $lancamento, 'usuario_id' => $usuario, 'motivo' => null, 'operacao' => $chave, 'payload_hash' => $hash]);
            $this->saldoNativo($osId, $usuario);
            return ['evento_id' => $id] + $this->resumo($osId);
        });
    }

    /** Uso interno, sob a mesma transação da confirmação de cancelamento com acerto financeiro. */
    public function acertarCancelamento(object $os, int $bruto, int $desconto, int $devolucao, string $data, string $forma, string $referencia, string $motivo, int $usuario, string $operacao): array
    {
        $osId = (int) $os->idOs;
        if ($usuario <= 0 || $bruto < 0 || $bruto > 999999999 || $desconto < 0 || $desconto > $bruto || $devolucao < 0) {
            throw new DomainException('Valores de acerto financeiro inválidos.');
        }
        $o = $this->obrigacao($osId);
        $r = $o !== null ? $this->resumo($osId) : ['total_c' => 0, 'recebido_c' => 0, 'saldo_c' => 0];
        $retido = (int) $r['recebido_c'];
        $liquido = $bruto - $desconto;
        $aDevolver = max(0, $retido - $liquido);
        if ($devolucao !== $aDevolver) {
            throw new DomainException('O valor da devolução deve corresponder ao cálculo do acerto.');
        }
        $despesaId = null;
        if ($devolucao > 0) {
            $this->dataValida($data);
            if (! in_array($forma, self::FORMAS, true) || trim($referencia) === '') {
                throw new DomainException('Informe data, forma e comprovante/referência da devolução ao cliente.');
            }
            $ultimo = $this->db->select_max('data_evento', 'data')->where('os_id', $osId)->where_not_in('tipo', ['desconto', 'forma'])->where(trifaseFinanceiroVigentes(), null, false)->get('trifase_financeiro_eventos')->row();
            if (! empty($ultimo->data) && $data < $ultimo->data) {
                throw new DomainException('Data da devolução anterior aos recebimentos desta OS.');
            }
            $valorDec = $this->decimal($devolucao);
            $despesaId = $this->gravar('lancamentos', [
                'descricao' => 'Devolução por cancelamento · OS #' . $osId,
                'valor' => $valorDec, 'desconto' => '0.00', 'valor_desconto' => $valorDec, 'tipo_desconto' => 'real',
                'data_vencimento' => $data, 'data_pagamento' => $data, 'baixado' => 1,
                'clientes_id' => (int) ($os->clientes_id ?? 0), 'cliente_fornecedor' => 'OS #' . $osId,
                'forma_pgto' => $forma, 'tipo' => 'despesa', 'usuarios_id' => $usuario,
            ]);
            if ($this->db->table_exists('trifase_financeiro_projecoes')) {
                $this->gravar('trifase_financeiro_projecoes', ['lancamento_id' => $despesaId, 'os_id' => $osId, 'ativo' => 1]);
            }
            $hashDev = $this->hashOperacao([$osId, 'devolver', $devolucao, $data, $forma, $referencia, $motivo, $usuario]);
            $this->gravarEvento([
                'os_id' => $osId, 'tipo' => 'devolver', 'referencia_id' => null, 'valor_c' => $devolucao, 'desconto_c' => 0,
                'data_evento' => $data, 'forma' => $forma, 'lancamento_id' => $despesaId, 'usuario_id' => $usuario,
                'motivo' => mb_substr('Comprovante: ' . trim($referencia) . ' · ' . trim($motivo), 0, 500),
                'operacao' => 'dev_' . mb_substr($operacao, 0, 58), 'payload_hash' => $hashDev,
            ]);
        }
        $descontoRecebido = $o !== null ? $this->descontoRecebido($osId) : 0;
        $novoDesconto = $desconto + $descontoRecebido;
        $novoBruto = $liquido + $novoDesconto + ($o !== null ? $this->descontosPosteriores($osId) : 0);
        if ($o !== null) {
            if ($this->db->table_exists('trifase_garantia_reembolsos') && $this->db->where('origem_id', $osId)->where('cancelado_id', null)->count_all_results('trifase_garantia_reembolsos') > 0) {
                throw new DomainException('Há devolução de garantia vinculada a esta OS. Preserve a cobrança de garantia.');
            }
            if ($this->cobrancaCancelada($osId)) {
                // O valor acordado e o cancelamento já registrados são o acerto: nada é reescrito.
                if ($liquido !== 0 || $retido !== 0) {
                    throw new DomainException('A cobrança desta OS já foi cancelada. Confirme o cancelamento da OS com valor devido zero.');
                }
                return $this->resumo($osId);
            }
            $this->atualizar('trifase_financeiro_obrigacoes', ['bruto_c' => $novoBruto, 'desconto_c' => $novoDesconto, 'usuario_id' => $usuario], ['os_id' => $osId]);
            $this->saldoNativo($osId, $usuario);
        } elseif ($bruto > 0 && $this->db->table_exists('trifase_financeiro_obrigacoes') && $this->db->table_exists('lancamentos')) {
            $vencimento = date('Y-m-d');
            $principal = $this->lancamento($osId, $novoBruto, $novoDesconto, $vencimento, null, '', $usuario, false);
            $this->gravar('trifase_financeiro_obrigacoes', ['os_id' => $osId, 'bruto_c' => $novoBruto, 'desconto_c' => $novoDesconto, 'vencimento' => $vencimento, 'principal_id' => $principal, 'usuario_id' => $usuario]);
            if ($this->db->table_exists('trifase_financeiro_projecoes')) {
                $this->gravar('trifase_financeiro_projecoes', ['lancamento_id' => $principal, 'os_id' => $osId, 'ativo' => $liquido > 0 ? 1 : 0]);
            }
            $this->atualizar('os', ['faturado' => 1, 'lancamento' => $principal], ['idOs' => $osId]);
            $this->saldoNativo($osId, $usuario);
        }
        return $this->obrigacao($osId) !== null ? $this->resumo($osId) : ['total_c' => 0, 'recebido_c' => 0, 'saldo_c' => 0, 'situacao' => 'Encerrado'];
    }

    /**
     * Corrige um recebimento sem movimentar dinheiro nem alterar o valor devido.
     * Sem valor informado, corrige todo o recebimento ainda disponível.
     */
    public function estornar(int $osId, int $eventoId, string $motivo, string $data, string $chave, int $usuario, ?int $valor = null, ?int $historicoConferido = null): array
    {
        return $this->corrigirRecebimento($osId, $eventoId, $motivo, $data, $chave, $usuario, null, $valor, $historicoConferido);
    }

    /** Encerra o saldo de uma cobrança sem recebimento líquido. Não registra entrada de dinheiro. */
    public function cancelarCobranca(int $osId, int $saldoConferido, string $motivo, string $chave, int $usuario, ?int $historicoConferido = null): array
    {
        $motivo = $this->justificativa($motivo, $usuario);
        return $this->transacao($osId, function ($os) use ($osId, $saldoConferido, $motivo, $chave, $usuario, $historicoConferido) {
            $hash = $this->hashOperacao([$osId, 'cancelar', $saldoConferido, $motivo, $usuario]);
            if ($id = $this->repeticao($chave, $hash)) {
                return ['evento_id' => $id] + $this->resumo($osId);
            }
            $this->conferirHistorico($osId, $historicoConferido);
            $id = $this->registrarCancelamentoCobranca($os, $this->resumo($osId), $saldoConferido, $motivo, $chave, $hash, $usuario);
            return ['evento_id' => $id] + $this->resumo($osId);
        });
    }

    /**
     * Registra dinheiro já devolvido ao cliente, vinculado ao recebimento original.
     * O saldo volta a ser devido; com $cancelarSaldo, é encerrado na mesma transação,
     * em um evento próprio.
     */
    public function devolver(int $osId, int $eventoId, int $valor, string $data, string $forma, string $motivo, bool $cancelarSaldo, string $chave, int $usuario, ?int $historicoConferido = null): array
    {
        $this->dataValida($data);
        $motivo = $this->justificativa($motivo, $usuario);
        if ($valor <= 0 || ! in_array($forma, self::FORMAS, true)) {
            throw new DomainException('Informe o valor e a forma da devolução.');
        }
        if ($data > date('Y-m-d')) {
            throw new DomainException('A devolução deve ter ocorrido até hoje.');
        }
        return $this->transacao($osId, function ($os) use ($osId, $eventoId, $valor, $data, $forma, $motivo, $cancelarSaldo, $chave, $usuario, $historicoConferido) {
            $hash = $this->hashOperacao([$osId, 'devolver', $eventoId, $valor, $data, $forma, $motivo, $cancelarSaldo, $usuario]);
            if ($id = $this->repeticao($chave, $hash)) {
                return ['evento_id' => $id] + $this->resumo($osId);
            }
            $this->exigirOperacoesDeCobranca($os);
            $this->conferirHistorico($osId, $historicoConferido);
            if ($this->temDevolucaoSemVinculo($osId)) {
                throw new DomainException('Há devolução de garantia sem recebimento identificado nesta OS. Continue pela garantia para não devolver o mesmo valor duas vezes.');
            }
            $evento = $this->recebimento($osId, $eventoId);
            if ($data < $evento->data_evento) {
                throw new DomainException('A devolução não pode ser anterior ao recebimento.');
            }
            if ($valor > $this->disponivel($evento)) {
                throw new DomainException('O valor supera o disponível para devolução neste recebimento.');
            }
            $decimal = $this->decimal($valor);
            $despesa = $this->gravar('lancamentos', [
                'descricao' => 'Devolução ao cliente · OS #' . $osId . ' · recebimento #' . $eventoId,
                'valor' => $decimal, 'desconto' => '0.00', 'valor_desconto' => $decimal, 'tipo_desconto' => 'real',
                'data_vencimento' => $data, 'data_pagamento' => $data, 'baixado' => 1,
                'clientes_id' => $os->clientes_id, 'cliente_fornecedor' => 'OS #' . $osId,
                'forma_pgto' => $forma, 'tipo' => 'despesa', 'usuarios_id' => $usuario,
            ]);
            $this->gravar('trifase_financeiro_projecoes', ['lancamento_id' => $despesa, 'os_id' => $osId, 'ativo' => 1]);
            $id = $this->gravarEvento([
                'os_id' => $osId, 'tipo' => 'devolver', 'referencia_id' => null, 'recebimento_id' => $eventoId,
                'valor_c' => $valor, 'desconto_c' => 0, 'data_evento' => $data, 'forma' => $forma, 'lancamento_id' => $despesa,
                'usuario_id' => $usuario, 'motivo' => $motivo, 'operacao' => $chave, 'payload_hash' => $hash,
            ]);
            if ($cancelarSaldo) {
                $r = $this->resumo($osId);
                $this->registrarCancelamentoCobranca($os, $r, $r['saldo_c'], $motivo, 'can_' . substr(hash('sha256', $chave), 0, 60), $hash, $usuario);
            }
            $this->saldoNativo($osId, $usuario);
            return ['evento_id' => $id] + $this->resumo($osId);
        });
    }

    /**
     * Neutraliza um cancelamento de cobrança, uma devolução ou uma correção lançados por
     * engano. O registro original permanece; a reversão não é entrada de dinheiro.
     */
    public function reverter(int $osId, int $eventoId, string $motivo, string $chave, int $usuario, int $historicoConferido): array
    {
        $motivo = $this->justificativa($motivo, $usuario);
        return $this->transacao($osId, function ($os) use ($osId, $eventoId, $motivo, $chave, $usuario, $historicoConferido) {
            $hash = $this->hashOperacao([$osId, 'reverter', $eventoId, $motivo, $usuario]);
            if ($id = $this->repeticao($chave, $hash)) {
                return ['evento_id' => $id] + $this->resumo($osId);
            }
            $original = $this->db->where(['id' => $eventoId, 'os_id' => $osId])->get('trifase_financeiro_eventos', 1)->row();
            if (! $original || ! $this->admiteReversao($original)) {
                throw new DomainException('Este registro não admite reversão.');
            }
            if ($impedimento = $this->impedimentoReversao($os, $original)) {
                throw new DomainException($impedimento);
            }
            $this->conferirHistorico($osId, $historicoConferido);
            if (in_array($original->tipo, ['desconto', 'forma'], true)) {
                return $this->reverterNovo($osId, $original, $motivo, $chave, $hash, $usuario);
            }
            $desconto = (int) $original->desconto_c;
            if ($original->tipo !== 'cancelar') {
                // Um recebimento posterior pode ter usado o desconto: volta só o que está livre (o resíduo, se quitar).
                $livre = (int) $this->exigirObrigacao($osId)->desconto_c - $this->descontoRecebido($osId);
                $desconto = (int) $original->valor_c === $this->resumo($osId)['saldo_c'] ? $livre : min($desconto, $livre);
            }
            $id = $this->gravarEvento([
                'os_id' => $osId, 'tipo' => 'reverter', 'referencia_id' => $eventoId, 'valor_c' => $original->valor_c, 'desconto_c' => $desconto,
                'data_evento' => date('Y-m-d'), 'forma' => '', 'lancamento_id' => null, 'usuario_id' => $usuario,
                'motivo' => $motivo, 'operacao' => $chave, 'payload_hash' => $hash,
            ]);
            if ($original->tipo === 'devolver') {
                // A saída nunca ocorreu: sai do caixa sem criar receita. O valor segue no evento original.
                $this->anularProjecao((int) $original->lancamento_id);
            }
            if ($original->tipo !== 'cancelar') {
                $this->projetarRecebimento($this->recebimento($osId, (int) ($original->recebimento_id ?? $original->referencia_id)));
            }
            $r = $this->resumo($osId);
            if ($r['saldo_c'] < 0 || $r['recebido_c'] < 0 || $r['total_c'] < 0) {
                throw new DomainException('A reversão deixaria valores inconsistentes. Confira o histórico.');
            }
            $this->saldoNativo($osId, $usuario);
            return ['evento_id' => $id] + $r;
        });
    }

    /** Devolução da garantia ou do cancelamento da OS tem correção própria e não entra aqui. */
    private function admiteReversao(object $evento): bool
    {
        return $evento->tipo === 'cancelar'
            || in_array($evento->tipo, ['desconto', 'forma'], true)
            || ($evento->tipo === 'devolver' && ! empty($evento->recebimento_id))
            || ($evento->tipo === 'estornar' && empty($evento->retificacao_cancelamento));
    }

    /** Mesma regra na tela e na gravação: o texto orienta a ordem correta. */
    private function impedimentoReversao(object $os, object $evento): ?string
    {
        $osId = (int) $os->idOs;
        if ($this->reversoes($osId)[(int) $evento->id] ?? null) {
            return 'Este registro já foi revertido.';
        }
        if (! $this->operacoesDeCobrancaDisponiveis()) {
            return 'Atualize o banco de dados antes de usar esta operação.';
        }
        if ($os->status === 'Cancelado') {
            return 'A OS está cancelada. O acerto já confirmado só pode ser corrigido pela retificação financeira.';
        }
        if ($evento->tipo === 'cancelar') {
            return null;
        }
        if ($cancelamento = $this->cancelamentoVigente($osId)) {
            return 'Reative primeiro a cobrança cancelada no registro #' . $cancelamento->id . '.';
        }
        if ($evento->tipo === 'desconto') {
            return $this->impedimentoReversaoDesconto($osId, $evento);
        }
        if ($evento->tipo === 'forma') {
            return $this->impedimentoReversaoForma($osId, $evento);
        }
        if ((int) $evento->valor_c > $this->resumo($osId)['saldo_c']) {
            return 'Há recebimento ou devolução de garantia posterior que já usa este valor. Corrija primeiro o registro mais recente.';
        }
        return null;
    }

    /** Registros reversíveis da OS e o que impede cada um: [evento => null|orientação]. */
    public function reversiveis(object $os): array
    {
        $r = [];
        $reversoes = $this->reversoes((int) $os->idOs);
        foreach ($this->eventos((int) $os->idOs) as $e) {
            if ($this->admiteReversao($e) && ! isset($reversoes[(int) $e->id])) {
                $r[(int) $e->id] = $this->impedimentoReversao($os, $e);
            }
        }
        return $r;
    }

    /** @return array<int, int> evento original => evento que o reverteu */
    public function reversoes(int $osId): array
    {
        $r = [];
        foreach ($this->eventos($osId) as $e) {
            if ($e->tipo === 'reverter') {
                $r[(int) $e->referencia_id] = (int) $e->id;
            }
        }
        return $r;
    }

    private function vigentes(int $osId): array
    {
        $reversoes = $this->reversoes($osId);
        return array_values(array_filter($this->eventos($osId), static fn ($e) => $e->tipo !== 'reverter' && ! isset($reversoes[(int) $e->id])));
    }

    /** Desconto que a reversão deixou de devolver, por já estar em outro recebimento; negativo se recebeu o resíduo da quitação. */
    private function descontoNaoDevolvido(int $osId, ?int $recebimentoId = null): int
    {
        $eventos = array_column($this->eventos($osId), null, 'id');
        $total = 0;
        foreach ($this->reversoes($osId) as $original => $reversao) {
            $e = $eventos[$original];
            if (! in_array($e->tipo, ['cancelar', 'desconto', 'forma'], true) && ($recebimentoId === null || $recebimentoId === (int) ($e->recebimento_id ?? $e->referencia_id))) {
                $total += (int) $e->desconto_c - (int) $eventos[$reversao]->desconto_c;
            }
        }
        return $total;
    }

    private function cancelamentoVigente(int $osId): ?object
    {
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'cancelar') {
                return $e;
            }
        }
        return null;
    }

    /** O lançamento nativo vale o que resta do recebimento; os dados originais ficam no evento. */
    private function projetarRecebimento(object $recebimento): void
    {
        $a = $this->ajustes($recebimento);
        $liquido = (int) $recebimento->valor_c - $a['corrigido_c'];
        if ($liquido === 0) {
            $this->anularProjecao((int) $recebimento->lancamento_id);
            return;
        }
        $desconto = (int) $recebimento->desconto_c - $a['desconto_corrigido_c'];
        $this->atualizar('lancamentos', ['valor' => $this->decimal($liquido + $desconto), 'desconto' => $this->decimal($desconto), 'valor_desconto' => $this->decimal($liquido), 'baixado' => 1, 'data_pagamento' => $recebimento->data_evento], ['idLancamentos' => $recebimento->lancamento_id]);
        $this->atualizar('trifase_financeiro_projecoes', ['ativo' => 1], ['lancamento_id' => $recebimento->lancamento_id]);
    }

    private function anularProjecao(int $lancamentoId): void
    {
        $this->atualizar('lancamentos', ['valor' => '0.00', 'desconto' => '0.00', 'valor_desconto' => '0.00', 'baixado' => 0, 'data_pagamento' => null], ['idLancamentos' => $lancamentoId]);
        $this->atualizar('trifase_financeiro_projecoes', ['ativo' => 0], ['lancamento_id' => $lancamentoId]);
    }

    /** Uso interno, sob a trava da OS. */
    private function registrarCancelamentoCobranca(object $os, array $resumo, int $saldoConferido, string $motivo, string $chave, string $hash, int $usuario): int
    {
        $this->exigirOperacoesDeCobranca($os);
        if ($resumo['recebido_c'] !== 0) {
            throw new DomainException('Há valor recebido nesta OS. A cobrança só pode ser cancelada quando todo o valor recebido tiver sido devolvido ou corrigido.');
        }
        if ($resumo['saldo_c'] <= 0) {
            throw new DomainException('Não há saldo a receber para cancelar.');
        }
        if ($resumo['saldo_c'] !== $saldoConferido) {
            throw new DomainException('O saldo mudou desde a conferência. Recarregue a página e confira novamente.');
        }
        $id = $this->gravarEvento([
            'os_id' => (int) $os->idOs, 'tipo' => 'cancelar', 'referencia_id' => null, 'valor_c' => $saldoConferido, 'desconto_c' => 0,
            'data_evento' => date('Y-m-d'), 'forma' => '', 'lancamento_id' => null, 'usuario_id' => $usuario,
            'motivo' => $motivo, 'operacao' => $chave, 'payload_hash' => $hash,
        ]);
        $this->saldoNativo((int) $os->idOs, $usuario);
        return $id;
    }

    private function exigirOperacoesDeCobranca(object $os): void
    {
        if (! $this->operacoesDeCobrancaDisponiveis()) {
            throw new DomainException('Atualize o banco de dados antes de usar esta operação.');
        }
        if ($os->status === 'Cancelado') {
            throw new DomainException('Em OS cancelada, use o acerto do cancelamento ou a retificação financeira.');
        }
    }

    public function operacoesDeCobrancaDisponiveis(): bool
    {
        return $this->db->field_exists('recebimento_id', 'trifase_financeiro_eventos');
    }

    /** ID do último evento da OS: só cresce, mesmo quando os valores voltam ao que eram. */
    public function revisaoHistorico(int $osId): int
    {
        return (int) ($this->db->select_max('id', 'id')->where('os_id', $osId)->get('trifase_financeiro_eventos')->row()->id ?? 0);
    }

    /** Página desatualizada ou enviada duas vezes não registra um segundo ajuste. */
    private function conferirHistorico(int $osId, ?int $conferido): void
    {
        if ($conferido !== null && $conferido !== $this->revisaoHistorico($osId)) {
            throw new DomainException('O histórico financeiro mudou desde a conferência. Confira o histórico antes de registrar novamente.');
        }
    }

    private function justificativa(string $motivo, int $usuario): string
    {
        $motivo = trim($motivo);
        if ($usuario <= 0 || $motivo === '' || ! mb_check_encoding($motivo, 'UTF-8') || mb_strlen($motivo) > 500) {
            throw new DomainException('Informe a justificativa, com até 500 caracteres.');
        }
        return $motivo;
    }

    private function recebimento(int $osId, int $eventoId): object
    {
        return $this->db->where(['id' => $eventoId, 'os_id' => $osId, 'tipo' => 'receber'])->get('trifase_financeiro_eventos', 1)->row()
            ?? throw new DomainException('Recebimento inexistente nesta OS.');
    }

    /** @return array{corrigido_c:int,desconto_corrigido_c:int,devolvido_c:int} */
    private function ajustes(object $recebimento): array
    {
        $r = ['corrigido_c' => 0, 'desconto_corrigido_c' => 0, 'devolvido_c' => 0];
        foreach ($this->vigentes((int) $recebimento->os_id) as $e) {
            if ((int) $recebimento->id !== (int) ($e->recebimento_id ?? $e->referencia_id)) {
                continue;
            }
            if ($e->tipo === 'estornar') {
                $r['corrigido_c'] += (int) $e->valor_c;
                $r['desconto_corrigido_c'] += (int) $e->desconto_c;
            } elseif ($e->tipo === 'devolver') {
                $r['devolvido_c'] += (int) $e->valor_c;
            }
        }
        $r['desconto_corrigido_c'] += $this->descontoNaoDevolvido((int) $recebimento->os_id, (int) $recebimento->id);
        return $r;
    }

    private function disponivel(object $recebimento): int
    {
        $a = $this->ajustes($recebimento);
        return (int) $recebimento->valor_c - $a['corrigido_c'] - $a['devolvido_c'];
    }

    /** Valor ainda ajustável de cada recebimento da OS, por ID do evento. */
    public function recebimentosDisponiveis(int $osId): array
    {
        $r = [];
        foreach ($this->eventos($osId) as $e) {
            if ($e->tipo === 'receber' && ($valor = $this->disponivel($e)) > 0) {
                $r[(int) $e->id] = $valor;
            }
        }
        return $r;
    }

    private function cobrancaCancelada(int $osId): bool
    {
        return $this->cancelamentoVigente($osId) !== null;
    }

    /** Devoluções da garantia ou do cancelamento da OS não identificam o recebimento de origem. */
    public function temDevolucaoSemVinculo(int $osId): bool
    {
        if (trifaseGarantiaCreditos($this->db, $osId)['reembolsado_c'] > 0) {
            return true;
        }
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'devolver' && empty($e->recebimento_id)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Valores apresentados na página Financeiro da OS.
     * acordado - abatimento de garantia - cancelado - recebido líquido = saldo.
     */
    public function composicao(int $osId): array
    {
        $o = $this->exigirObrigacao($osId);
        $r = $this->resumo($osId);
        $c = ['acordado_c' => (int) $o->bruto_c - (int) $o->desconto_c, 'recebimentos_c' => 0, 'corrigido_c' => 0,
            'devolvido_c' => $r['reembolsado_c'] ?? 0, 'recebido_c' => $r['recebido_c'], 'cancelado_c' => $r['cancelado_c'] ?? 0,
            'abatimento_garantia_c' => $r['abatimento_garantia_c'] ?? 0, 'saldo_c' => $r['saldo_c'], 'descontos_c' => $r['desconto_concedido_c'] ?? 0];
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'receber') {
                $c['recebimentos_c'] += (int) $e->valor_c;
            } elseif ($e->tipo === 'estornar') {
                $c['corrigido_c'] += (int) $e->valor_c;
            }
        }
        $c['estornado_c'] = $c['corrigido_c'] + $c['devolvido_c'];
        return $c;
    }

    public function retificarCancelamento(int $osId, int $eventoId, string $tipo, string $motivo, string $data, string $chave, int $usuario): array
    {
        if (! in_array($tipo, ['lancamento_incorreto', 'nao_compensado', 'validar_saldo_anterior'], true)) {
            throw new DomainException('Escolha o tipo de retificação financeira.');
        }
        return $this->corrigirRecebimento($osId, $eventoId, $motivo, $data, $chave, $usuario, $tipo);
    }

    private function corrigirRecebimento(int $osId, int $eventoId, string $motivo, string $data, string $chave, int $usuario, ?string $retificacao, ?int $valor = null, ?int $historicoConferido = null): array
    {
        $this->dataValida($data);
        $motivo = trim($motivo);
        if ($usuario <= 0 || $motivo === '' || ! mb_check_encoding($motivo, 'UTF-8') || mb_strlen($motivo) > 500) {
            throw new DomainException('Informe a justificativa da correção.');
        }
        if ($valor !== null && $valor <= 0) {
            throw new DomainException('Informe um valor positivo para a correção.');
        }
        return $this->transacao($osId, function ($os) use ($osId, $eventoId, $motivo, $data, $chave, $usuario, $retificacao, $valor, $historicoConferido) {
            $payload = [$osId, 'estornar', $eventoId, $motivo, $data, $usuario];
            if ($retificacao !== null) {
                $payload[] = $retificacao;
            }
            if ($valor !== null) {
                $payload[] = ['valor_c' => $valor];
            }
            $hash = $this->hashOperacao($payload);
            if ($id = $this->repeticao($chave, $hash)) {
                return ['evento_id' => $id] + $this->resumo($osId);
            }
            $this->exigirObrigacao($osId);
            $this->conferirHistorico($osId, $historicoConferido);
            $cancelada = $os->status === 'Cancelado';
            if ($retificacao !== null && ! $cancelada) {
                throw new DomainException('Esta retificação é exclusiva para OS canceladas.');
            }
            $confirmacao = $cancelada ? $this->acertoConfirmado($osId) : [];
            $acerto = $confirmacao['acerto'] ?? [];
            if ($retificacao !== null && ($data < ($confirmacao['data'] ?? '') || $data > date('Y-m-d'))) {
                throw new DomainException('Informe uma data de retificação entre a confirmação do cancelamento e hoje.');
            }
            $resumo = $this->resumo($osId);
            if ($this->temDevolucaoSemVinculo($osId)
                || ($retificacao !== null && (($resumo['abatimento_garantia_c'] ?? 0) > 0 || ($resumo['reembolsado_c'] ?? 0) > 0))) {
                throw new DomainException('Há devolução ou abatimento registrado nesta OS. Confira o histórico antes de corrigir o recebimento.');
            }
            if ($cancelada && $retificacao === null && ($acerto['resultado'] ?? '') !== 'a_receber') {
                throw new DomainException('Para corrigir um recebimento após o acerto do cancelamento, use a retificação financeira autorizada.');
            }
            if ($retificacao !== null && ($resumo['total_c'] <= 0 || $resumo['total_c'] !== ($acerto['total_final_c'] ?? null))) {
                throw new DomainException('A retificação exige valor devido no acerto confirmado do cancelamento.');
            }
            $validarSaldoAnterior = $retificacao === 'validar_saldo_anterior';
            $tipoOriginal = $validarSaldoAnterior ? 'estornar' : 'receber';
            $evento = $this->db->where(['id' => $eventoId, 'os_id' => $osId, 'tipo' => $tipoOriginal])->get('trifase_financeiro_eventos')->row();
            $vigentes = $this->vigentes($osId);
            if (! $evento || array_filter($vigentes, static fn ($e) => (int) $e->referencia_id === $eventoId) !== [] || $data < $evento->data_evento) {
                throw new DomainException('Registro inexistente, já corrigido ou data inválida.');
            }
            $ajustes = $validarSaldoAnterior ? null : $this->ajustes($evento);
            $corrigivel = $ajustes === null ? 0 : (int) $evento->valor_c - $ajustes['corrigido_c'];
            $disponivel = $corrigivel - ($ajustes['devolvido_c'] ?? 0);
            $corrigir = $valor ?? $disponivel;
            if (! $validarSaldoAnterior && ($disponivel <= 0 || $corrigir > $disponivel)) {
                throw new DomainException('O valor supera o disponível para estorno neste recebimento.');
            }
            $integral = $corrigir === (int) $evento->valor_c;
            if (! $validarSaldoAnterior && ! $integral && ! $this->operacoesDeCobrancaDisponiveis()) {
                throw new DomainException('Esta operação exige a correção integral do recebimento.');
            }
            $descontoRestante = (int) $evento->desconto_c - ($ajustes['desconto_corrigido_c'] ?? 0);
            $parte = $corrigivel <= 0 || $corrigir === $corrigivel ? $descontoRestante : intdiv($descontoRestante * $corrigir, $corrigivel);
            $saldoAnterior = $retificacao !== null && $resumo['saldo_c'] > 0 && ! $this->cancelamentoAdmiteRecebimento($osId);
            if ($validarSaldoAnterior) {
                $estornos = array_filter($vigentes, static fn ($e) => $e->tipo === 'estornar');
                $ultimoEstorno = end($estornos);
                if (! $saldoAnterior || $resumo['recebido_c'] < 0 || (int) ($ultimoEstorno->id ?? 0) !== $eventoId) {
                    throw new DomainException('Confira o saldo pendente e o estorno mais recente antes de validar o saldo anterior.');
                }
            } elseif ($saldoAnterior) {
                throw new DomainException('Valide o saldo anterior antes de corrigir outro recebimento.');
            } elseif ($resumo['recebido_c'] < $corrigir) {
                throw new DomainException('A correção deixaria o total recebido negativo.');
            }
            // A referência é única no banco: depois de uma reversão, a nova correção usa o vínculo.
            $referencia = $validarSaldoAnterior || ($integral && $this->db->where('referencia_id', $eventoId)->count_all_results('trifase_financeiro_eventos') === 0);
            $dados = [
                'os_id' => $osId, 'tipo' => $validarSaldoAnterior ? 'regularizar' : 'estornar', 'referencia_id' => $referencia ? $eventoId : null,
                'valor_c' => $validarSaldoAnterior ? 0 : $corrigir, 'desconto_c' => $validarSaldoAnterior ? 0 : $parte,
                'data_evento' => $data, 'forma' => $validarSaldoAnterior ? '' : $this->formaEfetiva($osId, (int) $evento->id), 'lancamento_id' => null,
                'usuario_id' => $usuario, 'motivo' => $motivo, 'operacao' => $chave, 'payload_hash' => $hash,
            ];
            if ($retificacao !== null) {
                $dados['retificacao_cancelamento'] = $retificacao;
            }
            if (! $referencia) {
                $dados['recebimento_id'] = $eventoId;
            }
            $id = $this->gravarEvento($dados);
            if (! $validarSaldoAnterior) {
                $this->projetarRecebimento($evento);
            }
            $this->saldoNativo($osId, $usuario);
            return ['evento_id' => $id] + $this->resumo($osId);
        });
    }

    public function cancelamentoAdmiteRecebimento(int $osId): bool
    {
        if (($this->acertoConfirmado($osId)['acerto']['resultado'] ?? '') === 'a_receber') {
            return true;
        }
        return $this->db->field_exists('retificacao_cancelamento', 'trifase_financeiro_eventos')
            && $this->db->where('os_id', $osId)->where_in('tipo', ['estornar', 'regularizar'])
                ->where_in('retificacao_cancelamento', ['lancamento_incorreto', 'nao_compensado', 'validar_saldo_anterior'])
                ->count_all_results('trifase_financeiro_eventos') > 0;
    }

    private function acertoConfirmado(int $osId): array
    {
        $confirmacao = $this->db->table_exists('trifase_cancelamentos')
            ? $this->db->where('os_id', $osId)->where('tipo', 'confirmar')->order_by('id', 'desc')->get('trifase_cancelamentos', 1)->row()
            : null;
        $retrato = $confirmacao ? json_decode($confirmacao->retrato, true, 32, JSON_THROW_ON_ERROR) : [];
        return $confirmacao ? ['acerto' => $retrato['acerto'] ?? [], 'data' => substr($confirmacao->criado_em, 0, 10)] : [];
    }

    public function resumo(int $osId): array
    {
        $o = $this->exigirObrigacao($osId);
        $recebido = 0;
        $devolvidoCancelamento = 0;
        $cancelado = 0;
        $descontos = 0;
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'desconto') {
                $descontos += (int) $e->valor_c;
            } elseif ($e->tipo === 'devolver') {
                $devolvidoCancelamento += (int) $e->valor_c;
            } elseif ($e->tipo === 'cancelar') {
                $cancelado += (int) $e->valor_c;
            } elseif ($e->tipo === 'receber' || $e->tipo === 'estornar') {
                $recebido += ($e->tipo === 'receber' ? 1 : -1) * (int) $e->valor_c;
            }
        }
        $original = (int) $o->bruto_c - (int) $o->desconto_c;
        $creditos = trifaseGarantiaCreditos($this->db, $osId);
        $creditos['reembolsado_c'] += $devolvidoCancelamento;
        return $this->comDescontos(trifaseGarantiaResumo($this->db, $osId, $original - $descontos, $recebido, $creditos, $cancelado), $original, $descontos);
    }

    /** Descontos posteriores reduzem o devido; o acordado original continua sendo o `total_original_c`. */
    private function comDescontos(array $resumo, int $original, int $descontos): array
    {
        if ($descontos > 0) {
            $resumo['desconto_concedido_c'] = $descontos;
            $resumo['valor_original_c'] = $original;
            if (isset($resumo['total_original_c'])) {
                $resumo['total_original_c'] = $original;
            }
        }
        return $resumo;
    }

    /** Soma dos descontos posteriores vigentes da OS. */
    private function descontosPosteriores(int $osId): int
    {
        $total = 0;
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'desconto') {
                $total += (int) $e->valor_c;
            }
        }
        return $total;
    }

    /** Projeções em lote para uma página de OS; evita uma consulta por recebimento. */
    public function resumos(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn ($id) => $id > 0)));
        if ($ids === [] || ! trifaseFinanceiroProjecaoDisponivel($this->db)) {
            return [];
        }
        $recebidos = [];
        $devolvidosCancelamento = [];
        $cancelados = [];
        $descontosPos = [];
        foreach ($this->db->select("os_id, SUM(CASE WHEN tipo = 'receber' THEN valor_c WHEN tipo = 'estornar' THEN -valor_c ELSE 0 END) AS recebido_c, SUM(CASE WHEN tipo = 'devolver' THEN valor_c ELSE 0 END) AS devolvido_c, SUM(CASE WHEN tipo = 'desconto' THEN valor_c ELSE 0 END) AS desconto_pos_c, SUM(CASE WHEN tipo = 'cancelar' THEN valor_c ELSE 0 END) AS cancelado_c", false)
            ->where_in('os_id', $ids)->where(trifaseFinanceiroVigentes(), null, false)->group_by('os_id')->get('trifase_financeiro_eventos')->result() as $linha) {
            $recebidos[(int) $linha->os_id] = (int) $linha->recebido_c;
            $devolvidosCancelamento[(int) $linha->os_id] = (int) $linha->devolvido_c;
            $cancelados[(int) $linha->os_id] = (int) $linha->cancelado_c;
            $descontosPos[(int) $linha->os_id] = (int) $linha->desconto_pos_c;
        }
        $creditos = [];
        if ($this->db->table_exists('trifase_garantia_reembolsos')) {
            foreach ($this->db->select('origem_id, SUM(valor_c) AS reembolsado_c, SUM(credito_c) AS abatimento_garantia_c', false)
                ->where_in('origem_id', $ids)->where('cancelado_id', null)->group_by('origem_id')->get('trifase_garantia_reembolsos')->result() as $c) {
                $creditos[(int) $c->origem_id] = ['reembolsado_c' => (int) $c->reembolsado_c, 'abatimento_garantia_c' => (int) $c->abatimento_garantia_c];
            }
        }
        $resumos = [];
        foreach ($this->db->where_in('os_id', $ids)->get('trifase_financeiro_obrigacoes')->result() as $o) {
            $id = (int) $o->os_id;
            $total = (int) $o->bruto_c - (int) $o->desconto_c;
            $descPos = $descontosPos[$id] ?? 0;
            $recebido = $recebidos[$id] ?? 0;
            $cred = $creditos[$id] ?? ['reembolsado_c' => 0, 'abatimento_garantia_c' => 0];
            $cred['reembolsado_c'] += $devolvidosCancelamento[$id] ?? 0;
            $resumos[$id] = $this->comDescontos(trifaseGarantiaResumo($this->db, $id, $total - $descPos, $recebido, $cred, $cancelados[$id] ?? 0), $total, $descPos);
        }
        return $resumos;
    }

    /**
     * Projeção para o cliente: somente total, pago, saldo e situação.
     * Não inclui bruto, desconto interno, custos, margens ou histórico.
     */
    public function resumoCliente(int $osId): ?array
    {
        if ($osId <= 0 || ! trifaseFinanceiroOsGerida($this->db, $osId)) {
            return null;
        }

        return $this->projecaoCliente($this->resumo($osId), $this->originaisConfiaveis([$osId])[$osId] ?? null);
    }

    /** Totais das obrigações formalizadas de todas as OS do cliente, sem paginação. */
    public function consolidadoCliente(int $clienteId): array
    {
        if ($clienteId <= 0) {
            return ['total_c' => 0, 'pago_c' => 0, 'saldo_c' => 0];
        }
        $ordens = $this->db->select('idOs')->where('clientes_id', $clienteId)->get('os')->result();
        return $this->painelCliente(array_map(static fn ($os) => (int) $os->idOs, $ordens))['totais'];
    }

    /** Versão em lote para listagens; OS sem obrigação ficam fora do mapa. */
    public function resumosCliente(array $ids): array
    {
        return $this->painelCliente($ids)['ordens'];
    }

    /** Detalhes e totais derivados do mesmo conjunto de obrigações. */
    public function painelCliente(array $ids): array
    {
        $ordens = [];
        $totais = ['total_c' => 0, 'pago_c' => 0, 'saldo_c' => 0];
        $resumos = $this->resumos($ids);
        $originais = $this->originaisConfiaveis(array_keys($resumos));
        $parcelas = ['descontos_c' => 0, 'garantia_c' => 0, 'cancelado_c' => 0];
        foreach ($resumos as $id => $resumo) {
            $ordem = $this->projecaoCliente($resumo, $originais[$id] ?? null);
            $ordens[$id] = $ordem;
            foreach (array_keys($totais) as $campo) {
                $totais[$campo] += $ordem[$campo];
            }
            $parcelas['descontos_c'] += (int) ($resumo['desconto_concedido_c'] ?? 0);
            $parcelas['garantia_c'] += (int) ($resumo['abatimento_garantia_c'] ?? 0);
            $parcelas['cancelado_c'] += (int) ($resumo['cancelado_c'] ?? 0);
        }
        // O original só aparece quando todas as OS têm fonte confiável e a conta fecha com as parcelas exibidas.
        if (array_sum($parcelas) > 0 && $ordens !== [] && count($originais) === count($ordens)
            && array_sum($originais) - array_sum($parcelas) === $totais['total_c']) {
            $totais['original_c'] = array_sum($originais);
            foreach ($parcelas as $campo => $valor) {
                if ($valor > 0) {
                    $totais[$campo] = $valor;
                }
            }
        } elseif ($parcelas['descontos_c'] > 0) {
            $totais['descontos_c'] = $parcelas['descontos_c'];
        }
        return ['ordens' => $ordens, 'totais' => $totais];
    }

    /** Uma linha por desconto vigente, restrita às OS dos lançamentos já filtrados. */
    public function descontosParaRelatorio(array $lancamentos): array
    {
        $nomes = [];
        foreach ($lancamentos as $linha) {
            $l = (array) $linha;
            if (($l['tipo'] ?? '') === 'receita' && (int) ($l['idLancamentos'] ?? 0) > 0) {
                $nomes[(int) $l['idLancamentos']] = (string) ($l['cliente_fornecedor'] ?? '');
            }
        }
        if ($nomes === [] || ! trifaseFinanceiroProjecaoDisponivel($this->db)) {
            return [];
        }
        $os = [];
        foreach ($this->db->select('os_id, lancamento_id')->where('ativo', 1)->where_in('lancamento_id', array_keys($nomes))
            ->order_by('lancamento_id')->get('trifase_financeiro_projecoes')->result() as $p) {
            $os[(int) $p->os_id] ??= $nomes[(int) $p->lancamento_id];
        }
        if ($os === []) {
            return [];
        }
        $ids = array_keys($os);
        foreach ($this->db->select('os.idOs, clientes.nomeCliente')->from('os')->join('clientes', 'clientes.idClientes = os.clientes_id', 'left')
            ->where_in('os.idOs', $ids)->get()->result() as $c) {
            $os[(int) $c->idOs] = (string) ($c->nomeCliente ?? '');
        }
        $resumos = $this->resumos($ids);
        $originais = $this->originaisConfiaveis($ids);
        $descontos = [];
        foreach ($this->db->select('os_id, valor_c, data_evento')->where_in('os_id', $ids)->where('tipo', 'desconto')
            ->where(trifaseFinanceiroVigentes(), null, false)->order_by('id')->get('trifase_financeiro_eventos')->result() as $e) {
            $id = (int) $e->os_id;
            if (isset($resumos[$id])) {
                $descontos[] = ['os' => $id, 'cliente' => $os[$id], 'original_c' => $originais[$id] ?? null,
                    'desconto_c' => (int) $e->valor_c, 'final_c' => $resumos[$id]['total_c'], 'data' => $e->data_evento];
            }
        }
        return $descontos;
    }

    /** Não reconstrói originais de obrigações legadas ou regravadas no acerto. */
    private function originaisConfiaveis(array $ids): array
    {
        if ($ids === [] || ! $this->db->field_exists('origem', 'trifase_financeiro_obrigacoes')
            || ! $this->db->table_exists('trifase_cancelamentos')) {
            return [];
        }
        $acertos = array_fill_keys(array_column($this->db->select('os_id')->where_in('os_id', $ids)
            ->where('tipo', 'confirmar')->get('trifase_cancelamentos')->result_array(), 'os_id'), true);
        $originais = [];
        foreach ($this->db->select('os_id, bruto_c, desconto_c')->where_in('os_id', $ids)
            ->where('origem', 'novo')->get('trifase_financeiro_obrigacoes')->result() as $o) {
            if (! isset($acertos[(int) $o->os_id])) {
                $originais[(int) $o->os_id] = (int) $o->bruto_c - (int) $o->desconto_c;
            }
        }
        return $originais;
    }

    private function projecaoCliente(array $resumo, ?int $original): array
    {
        $total = (int) $resumo['total_c'];
        $pago = (int) $resumo['recebido_c'];
        $situacao = (string) $resumo['situacao'];
        $variant = 'neutral';

        if ($situacao === 'Quitado' && $total === 0) {
            $situacao = 'Sem cobrança';
        } elseif ($situacao === 'Pendente') {
            $situacao = 'Em aberto';
            $variant = 'warning';
        } elseif ($situacao === 'Parcialmente pago') {
            $situacao = 'Parcialmente paga';
            $variant = 'warning';
        } elseif ($situacao === 'Quitado') {
            $situacao = 'Quitada';
            $variant = 'success';
        } elseif ($situacao === 'Reembolsado') {
            $situacao = 'Reembolsada';
            $variant = 'info';
        } elseif ($situacao === 'Encerrado por garantia') {
            $situacao = 'Encerrada por garantia';
            $variant = 'info';
        }

        $projecao = ['total_c' => $total, 'pago_c' => $pago, 'saldo_c' => (int) $resumo['saldo_c'],
            'situacao' => $situacao, 'situacao_variant' => $variant];
        $desconto = (int) ($resumo['desconto_concedido_c'] ?? 0);
        $garantia = (int) ($resumo['abatimento_garantia_c'] ?? 0);
        $cancelado = (int) ($resumo['cancelado_c'] ?? 0);
        if ($original !== null && $desconto >= 0 && $garantia >= 0 && $cancelado >= 0
            && $desconto + $garantia + $cancelado > 0 && $original - $desconto - $garantia - $cancelado === $total) {
            $projecao['composicao'] = ['original_c' => $original, 'desconto_c' => $desconto,
                'garantia_c' => $garantia, 'cancelado_c' => $cancelado];
        }
        return $projecao;
    }

    /** Documento de um evento específico: não expõe chave, hash ou notas privadas. */
    public function recibo(int $osId, int $eventoId): ?array
    {
        $evento = $this->db->select('id, os_id, valor_c, data_evento, forma, usuario_id')
            ->where(['os_id' => $osId, 'id' => $eventoId, 'tipo' => 'receber'])
            ->get('trifase_financeiro_eventos', 1)->row();
        if (! $evento) {
            return null;
        }
        $estorno = null;
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'estornar' && (int) $e->referencia_id === $eventoId) {
                $estorno = (object) ['id' => $e->id, 'data_evento' => $e->data_evento];
            }
        }
        $completo = $this->recebimento($osId, $eventoId);
        $evento->forma = $this->formaEfetiva($osId, $eventoId);
        $correcao = $this->ultimaCorrecaoDaForma($osId, $eventoId);
        return ['evento' => $evento, 'estorno' => $estorno, 'forma_corrigida_em' => $correcao === null ? null : substr((string) ($correcao->criado_em ?? $correcao->data_evento), 0, 10), 'cobranca' => $this->resumoCliente($osId), 'emitido_em' => date('Y-m-d H:i')]
            + array_intersect_key($this->ajustes($completo), ['corrigido_c' => 0, 'devolvido_c' => 0]);
    }

    public function historico(int $osId): array
    {
        return $this->eventos($osId);
    }

    public function alterarAndamento(int $osId, string $status, int $usuario): void
    {
        if (trifaseAtendimentoHabilitado() || trifaseAtendimentoDaOs($this->db, $osId) !== null || trifaseRetornoTemDerivados($this->db, $osId)) {
            require_once APPPATH . 'models/Trifase_atendimento_model.php';
            $tecnico = new Trifase_atendimento_model();
            $tecnico->db = $this->db;
            $tecnico->alterarAndamento($osId, $status, $usuario);
            return;
        }

        if ($usuario <= 0 || ! in_array($status, ['Orçamento', 'Negociação', 'Orçamento recusado', 'Aberto', 'Aprovado', 'Em Andamento', 'Aguardando Peças', 'Finalizado'], true)) {
            throw new DomainException('Andamento inválido. Cancelamento exige conciliação financeira.');
        }
        $this->transacao($osId, function ($os) use ($osId, $status, $usuario) {
            $this->exigirObrigacao($osId);
            trifaseValidarMudancaDeAndamento($this->db, $os, $status);
            if ($os->status !== $status) {
                if (! $this->db->table_exists('os_historico')) {
                    throw new DomainException('Histórico da OS indisponível.');
                }
                $this->gravar('os_historico', ['os_id' => $osId, 'status_anterior' => $os->status, 'status_novo' => $status, 'usuarios_id' => $usuario, 'data_hora' => date('Y-m-d H:i:s')]);
                $this->atualizar('os', ['status' => $status], ['idOs' => $osId]);
                $o = $this->exigirObrigacao($osId);
                if ($status === 'Finalizado' && property_exists($o, 'garantia_inicio') && empty($o->garantia_inicio)) {
                    $this->atualizar('trifase_financeiro_obrigacoes', ['garantia_inicio' => date('Y-m-d')], ['os_id' => $osId]);
                }
            }
            return $this->resumo($osId);
        });
    }

    public function salvarTecnico(int $osId, array $dados, int $usuario): void
    {
        if ($usuario <= 0 || array_diff(array_keys($dados), ['descricaoProduto', 'defeito', 'observacoes', 'laudoTecnico', 'dataFinal']) !== []) {
            throw new DomainException('O formulário técnico não altera valores ou vínculos financeiros.');
        }
        foreach (['descricaoProduto', 'defeito', 'observacoes', 'laudoTecnico'] as $campo) {
            if (isset($dados[$campo])) {
                if (! is_string($dados[$campo]) || strlen($dados[$campo]) > 60000) {
                    throw new DomainException('Texto inválido ou muito extenso.');
                }
                $dados[$campo] = osTextoParaGravar($dados[$campo]);
            }
        }
        if (isset($dados['dataFinal'])) {
            $this->dataValida($dados['dataFinal']);
        }
        $this->transacao($osId, function ($os) use ($osId, $dados, $usuario) {
            $o = $this->obrigacao($osId);
            if (! $o && trifaseAtendimentoDaOs($this->db, $osId) === null && isset($dados['dataFinal']) && $dados['dataFinal'] !== $os->dataFinal) {
                throw new DomainException('A data final desta OS antiga também referencia a garantia. Concilie antes de alterá-la.');
            }
            if ($os->status === 'Cancelado') {
                throw new DomainException('OS cancelada não aceita edição técnica.');
            }
            if ($dados !== []) {
                $this->atualizar('os', $dados, ['idOs' => $osId]);
                $this->historicoTecnico($osId, 'Dados técnicos atualizados.', $usuario);
            }
            return $o ? $this->resumo($osId) : [];
        });
    }

    public function metadados(int $osId): object
    {
        $o = $this->exigirObrigacao($osId);
        if ($tecnico = trifaseAtendimentoDaOs($this->db, $osId)) {
            $o->garantia_inicio = $tecnico->concluido_em;
        }
        return $o;
    }

    public function registrarConclusao(int $osId, string $data, int $usuario): void
    {
        if (trifaseAtendimentoHabilitado() || trifaseAtendimentoDaOs($this->db, $osId) !== null || trifaseRetornoTemDerivados($this->db, $osId)) {
            require_once APPPATH . 'models/Trifase_atendimento_model.php';
            $tecnico = new Trifase_atendimento_model();
            $tecnico->db = $this->db;
            $tecnico->registrarConclusao($osId, $data, $usuario);
            return;
        }

        $this->dataValida($data);
        if ($usuario <= 0 || $data > date('Y-m-d')) {
            throw new DomainException('A conclusão deve ser uma data já ocorrida.');
        }
        $this->transacao($osId, function ($os) use ($osId, $data, $usuario) {
            $o = $this->exigirObrigacao($osId);
            if ($os->status !== 'Finalizado' || ! empty($o->garantia_inicio)) {
                throw new DomainException('A conclusão só pode ser registrada uma vez, em uma OS finalizada.');
            }
            $this->atualizar('trifase_financeiro_obrigacoes', ['garantia_inicio' => $data], ['os_id' => $osId]);
            $this->historicoTecnico($osId, 'Conclusão registrada: ' . $data, $usuario);
            return $this->resumo($osId);
        });
    }

    private function historicoTecnico(int $osId, string $texto, int $usuario): void
    {
        $this->gravar('anotacoes_os', ['os_id' => $osId, 'anotacao' => '[Operador #' . $usuario . '] ' . $texto, 'data_hora' => date('Y-m-d H:i:s')]);
    }

    /** Relatório de conciliação: nunca vincula lançamentos por semelhança de texto. */
    public function legado(int $osId): array
    {
        $os = $this->db->where('idOs', $osId)->get('os')->row();
        $erro = null;
        $l = null;
        if (! $os || (int) $os->faturado !== 1 || $this->obrigacao($osId)) {
            $erro = 'OS sem faturamento legado elegível.';
        } elseif ($os->status === 'Cancelado') {
            $erro = 'OS cancelada exige conciliação manual.';
        } elseif (empty($os->lancamento)) {
            $erro = 'Vínculo financeiro ausente; não será inferido pela descrição.';
        } else {
            $l = $this->db->where('idLancamentos', $os->lancamento)->get('lancamentos')->row();
            if (! $l || $l->tipo !== 'receita' || (int) $l->clientes_id !== (int) $os->clientes_id) {
                $erro = 'Lançamento inexistente ou incompatível com o cliente da OS.';
            } elseif ((int) $l->baixado !== 0 || ! empty($l->data_pagamento)) {
                $erro = 'Pagamento antigo exige conferência manual; não será recriado ou duplicado.';
            } elseif (financeiroLiquido($l) <= 0 || financeiroLiquido($l) > (float) $l->valor || (float) $l->valor > 9999999.99) {
                $erro = 'Valores antigos inconsistentes.';
            } elseif ($this->db->where('lancamento', $l->idLancamentos)->count_all_results('os') !== 1) {
                $erro = 'Lançamento compartilhado entre OS.';
            } elseif ($this->db->table_exists('vendas') && $this->db->where('lancamentos_id', $l->idLancamentos)->count_all_results('vendas') > 0) {
                $erro = 'Lançamento também vinculado a venda.';
            } elseif ($this->db->table_exists('cobrancas') && $this->db->where('os_id', $osId)->count_all_results('cobrancas') > 0) {
                $erro = 'Cobrança externa deve ser conciliada antes.';
            } else {
                $iguais = $this->db->where_in('descricao', osDescricoesDaFatura($osId))->where('idLancamentos !=', $l->idLancamentos)->count_all_results('lancamentos');
                if ($iguais > 0) {
                    $erro = 'Existem outros lançamentos com a descrição histórica desta OS; confira possíveis duplicidades.';
                }
            }
        }
        return ['os' => $os, 'lancamento' => $l, 'elegivel' => $erro === null, 'motivo' => $erro];
    }

    public function conciliarLegado(int $osId, string $status, int $usuario): array
    {
        if ($usuario <= 0 || ! in_array($status, ['Orçamento', 'Negociação', 'Orçamento recusado', 'Aberto', 'Aprovado', 'Em Andamento', 'Aguardando Peças', 'Finalizado'], true)) {
            throw new DomainException('Informe o andamento real; Faturado não determina conclusão.');
        }
        return $this->transacao($osId, function ($os) use ($osId, $status, $usuario) {
            if (! empty($os->lancamento)) {
                $sufixo = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
                $this->db->query('SELECT idLancamentos FROM lancamentos WHERE idLancamentos = ?' . $sufixo, [$os->lancamento]);
            }
            $a = $this->legado($osId);
            if (! $a['elegivel']) {
                throw new DomainException($a['motivo']);
            }
            $l = $a['lancamento'];
            $this->dataValida((string) $l->data_vencimento);
            $bruto = financeiroCentavos(number_format((float) $l->valor, 2, '.', ''));
            $liquido = financeiroCentavos(number_format(financeiroLiquido($l), 2, '.', ''));
            $this->gravar('trifase_financeiro_obrigacoes', ['os_id' => $osId, 'bruto_c' => $bruto, 'desconto_c' => $bruto - $liquido, 'vencimento' => $l->data_vencimento, 'principal_id' => $l->idLancamentos, 'usuario_id' => $usuario, 'origem' => 'legado']);
            $this->gravar('trifase_financeiro_projecoes', ['lancamento_id' => $l->idLancamentos, 'os_id' => $osId, 'ativo' => 1]);
            if ($os->status !== $status) {
                if (! $this->db->table_exists('os_historico')) {
                    throw new DomainException('Histórico indisponível.');
                }
                $this->gravar('os_historico', ['os_id' => $osId, 'status_anterior' => $os->status, 'status_novo' => $status, 'usuarios_id' => $usuario, 'data_hora' => date('Y-m-d H:i:s')]);
                $this->atualizar('os', ['status' => $status], ['idOs' => $osId]);
            }
            $this->historicoTecnico($osId, 'Faturamento legado conciliado pelo vínculo #' . $l->idLancamentos . '; valores e vencimento preservados. Conclusão não inferida.', $usuario);
            return $this->resumo($osId);
        });
    }

    /** Uso interno, sob a mesma transação da devolução de garantia. */
    public function sincronizarSaldoGarantia(int $osId, int $usuario): void
    {
        $r = $this->resumo($osId);
        if ($r['total_c'] < 0 || $r['recebido_c'] < 0 || $r['saldo_c'] < 0) {
            throw new DomainException('A correção conflita com movimentações posteriores. Concilie o histórico.');
        }
        $this->saldoNativo($osId, $usuario);
    }

    private function saldoNativo(int $osId, int $usuario): void
    {
        $o = $this->exigirObrigacao($osId);
        $saldo = $this->resumo($osId)['saldo_c'];
        $desconto = (int) $o->desconto_c - $this->descontoRecebido($osId);
        $this->atualizar('lancamentos', ['valor' => $this->decimal($saldo + $desconto), 'desconto' => $this->decimal($desconto), 'valor_desconto' => $this->decimal($saldo), 'usuarios_id' => $usuario], ['idLancamentos' => $o->principal_id]);
        $this->atualizar('trifase_financeiro_projecoes', ['ativo' => $saldo > 0 ? 1 : 0], ['lancamento_id' => $o->principal_id]);
    }

    private function descontoRecebido(int $osId): int
    {
        $valor = 0;
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'receber' || $e->tipo === 'estornar') {
                $valor += ($e->tipo === 'receber' ? 1 : -1) * (int) $e->desconto_c;
            }
        }
        return $valor - $this->descontoNaoDevolvido($osId);
    }

    private function eventos(int $osId): array
    {
        return $this->db->where('os_id', $osId)->order_by('id')->get('trifase_financeiro_eventos')->result();
    }

    private function obrigacao(int $id): ?object
    {
        if (! $this->db->table_exists('trifase_financeiro_obrigacoes')) {
            return null;
        }
        return $this->db->where('os_id', $id)->get('trifase_financeiro_obrigacoes')->row() ?: null;
    }

    private function exigirObrigacao(int $id): object
    {
        return $this->obrigacao($id) ?? throw new DomainException('Obrigação inexistente.');
    }

    private function repeticao(string $chave, string $hash): ?int
    {
        if (! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $chave)) {
            throw new DomainException('Chave de operação inválida.');
        }
        $e = $this->db->where('operacao', $chave)->get('trifase_financeiro_eventos')->row();
        if ($e && ! hash_equals($e->payload_hash, $hash)) {
            throw new DomainException('Chave já utilizada com outros dados.');
        }
        return $e ? (int) $e->id : null;
    }

    private function hashOperacao(array $dados): string
    {
        return hash('sha256', json_encode($dados, JSON_THROW_ON_ERROR));
    }

    private function dataValida(string $data): void
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
        if (! $d || $d->format('Y-m-d') !== $data) {
            throw new DomainException('Data inválida.');
        }
    }

    private function decimal(int $centavos): string
    {
        return intdiv($centavos, 100) . '.' . str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private function lancamento(int $osId, int $bruto, int $desconto, string $vencimento, ?string $pagamento, string $forma, int $usuario, bool $projetar = true): int
    {
        $os = $this->db->where('idOs', $osId)->get('os')->row();
        $id = $this->gravar('lancamentos', ['descricao' => 'Fatura de OS - #' . $osId . ($pagamento ? ' - Recebimento' : ' - Saldo'), 'valor' => $this->decimal($bruto), 'desconto' => $this->decimal($desconto), 'valor_desconto' => $this->decimal($bruto - $desconto), 'tipo_desconto' => 'real', 'data_vencimento' => $vencimento, 'data_pagamento' => $pagamento, 'baixado' => $pagamento ? 1 : 0, 'clientes_id' => $os->clientes_id, 'cliente_fornecedor' => 'OS #' . $osId, 'forma_pgto' => $forma, 'tipo' => 'receita', 'usuarios_id' => $usuario]);
        if ($projetar) {
            $this->gravar('trifase_financeiro_projecoes', ['lancamento_id' => $id, 'os_id' => $osId, 'ativo' => 1]);
        }
        return $id;
    }

    /** O horário do registro existe a partir da migração 20261224010000. */
    private function gravarEvento(array $dados): int
    {
        if ($this->db->field_exists('criado_em', 'trifase_financeiro_eventos')) {
            $dados['criado_em'] = date('Y-m-d H:i:s');
        }
        return $this->gravar('trifase_financeiro_eventos', $dados);
    }

    private function gravar(string $tabela, array $dados): int
    {
        if (! $this->db->insert($tabela, $dados)) {
            throw new RuntimeException('Falha na gravação financeira.');
        }
        return (int) $this->db->insert_id();
    }

    private function atualizar(string $tabela, array $dados, array $onde): void
    {
        if (! $this->db->where($onde)->update($tabela, $dados)) {
            throw new RuntimeException('Falha na atualização financeira.');
        }
    }


    /** Tipo do evento da OS; vazio se não existir (usado para decidir quem pode reverter). */
    public function tipoDoEvento(int $osId, int $eventoId): string
    {
        $e = $this->db->select('tipo')->where(['id' => $eventoId, 'os_id' => $osId])->get('trifase_financeiro_eventos', 1)->row();

        return $e ? (string) $e->tipo : '';
    }

    /** Forma efetiva do recebimento: a da última correção vigente; sem ela, a original (que nunca é alterada). */
    public function formaEfetiva(int $osId, int $recebimentoId): string
    {
        $correcao = $this->ultimaCorrecaoDaForma($osId, $recebimentoId);
        return $correcao !== null ? (string) $correcao->forma : (string) $this->recebimento($osId, $recebimentoId)->forma;
    }

    private function ultimaCorrecaoDaForma(int $osId, int $recebimentoId): ?object
    {
        $ultima = null;
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'forma' && (int) $e->recebimento_id === $recebimentoId) {
                $ultima = $e;
            }
        }
        return $ultima;
    }

    /** Bloqueios comuns às duas operações novas (D12): OS cancelada e cobrança cancelada. */
    private function exigirOperacoesNovas(object $os): void
    {
        $this->exigirOperacoesDeCobranca($os);
        if ($this->cobrancaCancelada((int) $os->idOs)) {
            throw new DomainException('A cobrança desta OS está cancelada. Reative a cobrança antes de conceder desconto ou corrigir a forma de pagamento.');
        }
    }

    /**
     * Desconto concedido depois da formalização (RD1 a RD7). Registro novo: a obrigação, o orçamento e os
     * recebimentos não mudam; reduz o devido e o saldo.
     */
    public function concederDesconto(int $osId, int $valor, string $motivo, int $saldoConferido, int $historicoConferido, string $chave, int $usuario): array
    {
        $motivo = $this->justificativa($motivo, $usuario);
        if ($valor <= 0 || $valor > 999999999 || $saldoConferido < 0) {
            throw new DomainException('Informe um desconto maior que zero, com até dois centavos.');
        }
        return $this->transacao($osId, function ($os) use ($osId, $valor, $motivo, $saldoConferido, $historicoConferido, $chave, $usuario) {
            $hash = $this->hashOperacao([$osId, 'desconto', $valor, $saldoConferido, $motivo, $usuario, $historicoConferido]);
            if ($id = $this->repeticao($chave, $hash)) {
                return ['evento_id' => $id] + $this->resumo($osId);
            }
            $this->exigirObrigacao($osId);
            $this->exigirOperacoesNovas($os);
            $this->conferirHistorico($osId, $historicoConferido);
            $r = $this->resumo($osId);
            if ($saldoConferido !== $r['saldo_c']) {
                throw new DomainException('O saldo mudou depois que você abriu a tela. Recarregue e confira antes de conceder o desconto.');
            }
            if ($valor > $r['saldo_c']) {
                throw new DomainException('O desconto não pode passar do saldo a receber.');
            }
            if ($r['recebido_c'] <= 0 && $valor === $r['saldo_c']) {
                throw new DomainException('Sem recebimento líquido, para eliminar a dívida use "Cancelar cobrança", não um desconto de 100%.');
            }
            $id = $this->gravarEvento([
                'os_id' => $osId, 'tipo' => 'desconto', 'referencia_id' => null, 'valor_c' => $valor, 'desconto_c' => 0,
                'data_evento' => date('Y-m-d'), 'forma' => '', 'lancamento_id' => null, 'usuario_id' => $usuario,
                'motivo' => $motivo, 'operacao' => $chave, 'payload_hash' => $hash,
            ]);
            $this->saldoNativo($osId, $usuario);
            return ['evento_id' => $id] + $this->resumo($osId);
        });
    }

    /** Motivo pelo qual o recebimento não pode ter a forma corrigida (RF6); null se elegível. */
    public function impedimentoForma(int $osId, int $eventoId): ?string
    {
        $rec = $this->db->where(['id' => $eventoId, 'os_id' => $osId, 'tipo' => 'receber'])->get('trifase_financeiro_eventos', 1)->row();
        if (! $rec) {
            return 'Recebimento inexistente nesta OS.';
        }
        $a = $this->ajustes($rec);
        if ($a['corrigido_c'] > 0 || $a['devolvido_c'] > 0) {
            return 'Indisponível nesta versão: o recebimento tem ajuste monetário vigente (correção ou devolução).';
        }
        if ($this->temDevolucaoSemVinculo($osId)) {
            return 'Há devolução sem vínculo de recebimento nesta OS. Confira o histórico antes de corrigir a forma.';
        }
        if ($bloqueio = $this->impedimentoVinculo($osId, (int) $rec->lancamento_id)) {
            return $bloqueio;
        }
        return null;
    }

    /** Corrige SÓ a forma de um recebimento (RF1 a RF7). O evento original mantém a forma original. */
    public function corrigirForma(int $osId, int $eventoId, string $formaAnterior, string $formaNova, string $motivo, int $historicoConferido, string $chave, int $usuario): array
    {
        $motivo = $this->justificativa($motivo, $usuario);
        if (! in_array($formaNova, self::FORMAS, true) || ! in_array($formaAnterior, self::FORMAS, true)) {
            throw new DomainException('Escolha uma forma de pagamento válida.');
        }
        return $this->transacao($osId, function ($os) use ($osId, $eventoId, $formaAnterior, $formaNova, $motivo, $historicoConferido, $chave, $usuario) {
            $hash = $this->hashOperacao([$osId, 'forma', $eventoId, $formaAnterior, $formaNova, $motivo, $usuario, $historicoConferido]);
            if ($id = $this->repeticao($chave, $hash)) {
                return ['evento_id' => $id] + $this->resumo($osId);
            }
            $this->exigirObrigacao($osId);
            $this->exigirOperacoesNovas($os);
            $this->conferirHistorico($osId, $historicoConferido);
            if ($bloqueio = $this->impedimentoForma($osId, $eventoId)) {
                throw new DomainException($bloqueio);
            }
            $atual = $this->formaEfetiva($osId, $eventoId);
            if ($formaAnterior !== $atual) {
                throw new DomainException('A forma registrada mudou depois que você abriu a tela. Recarregue e confira.');
            }
            if ($formaNova === $atual) {
                throw new DomainException('Escolha uma forma diferente da atual.');
            }
            $rec = $this->recebimento($osId, $eventoId);
            $id = $this->gravarEvento([
                'os_id' => $osId, 'tipo' => 'forma', 'referencia_id' => null, 'valor_c' => 0, 'desconto_c' => 0,
                'data_evento' => date('Y-m-d'), 'forma' => $formaNova, 'lancamento_id' => null, 'usuario_id' => $usuario,
                'motivo' => $motivo, 'operacao' => $chave, 'payload_hash' => $hash, 'recebimento_id' => $eventoId,
            ]);
            $this->atualizar('lancamentos', ['forma_pgto' => $formaNova], ['idLancamentos' => (int) $rec->lancamento_id]);
            return ['evento_id' => $id] + $this->resumo($osId);
        });
    }

    /** O lançamento do recebimento precisa estar ativo, ser desta OS e ser uma receita baixada. */
    private function impedimentoVinculo(int $osId, int $lancamentoId): ?string
    {
        $proj = $this->db->where('lancamento_id', $lancamentoId)->get('trifase_financeiro_projecoes', 1)->row();
        if (! $proj || (int) $proj->ativo !== 1 || (int) $proj->os_id !== $osId) {
            return 'O lançamento deste recebimento não está ativo nesta OS. Confira o histórico.';
        }
        $l = $this->db->select('tipo, baixado')->where('idLancamentos', $lancamentoId)->get('lancamentos', 1)->row();
        if (! $l || $l->tipo !== 'receita' || (int) $l->baixado !== 1) {
            return 'O lançamento deste recebimento não está baixado como receita.';
        }

        return null;
    }

    private function impedimentoReversaoDesconto(int $osId, object $evento): ?string
    {
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'desconto' && (int) $e->id > (int) $evento->id) {
                return 'Só o último desconto vigente pode ser revertido: reverta antes o desconto #' . $e->id . '.';
            }
        }
        if ((int) (trifaseGarantiaCreditos($this->db, $osId)['abatimento_garantia_c'] ?? 0) > 0) {
            return 'Há abatimento de garantia nesta OS: desfaça primeiro a operação de garantia.';
        }
        return null;
    }

    private function impedimentoReversaoForma(int $osId, object $evento): ?string
    {
        $rec = (int) $evento->recebimento_id;
        foreach ($this->vigentes($osId) as $e) {
            if ($e->tipo === 'forma' && (int) $e->recebimento_id === $rec && (int) $e->id > (int) $evento->id) {
                return 'Só a última correção vigente da forma pode ser revertida: reverta antes a correção #' . $e->id . '.';
            }
        }
        if ($bloqueio = $this->impedimentoVinculo($osId, (int) ($this->recebimento($osId, $rec)->lancamento_id ?? 0))) {
            return $bloqueio;
        }
        $a = $this->ajustes($this->recebimento($osId, $rec));
        if ($a['corrigido_c'] > 0 || $a['devolvido_c'] > 0) {
            return 'Há ajuste monetário vigente posterior neste recebimento: corrija ou reverta esse ajuste antes.';
        }
        if ($this->temDevolucaoSemVinculo($osId)) {
            return 'Há devolução sem vínculo de recebimento nesta OS. Confira o histórico antes de reverter.';
        }
        return null;
    }

    /** Reversão de desconto ou de correção da forma: evento novo; o original fica intacto (D14). */
    private function reverterNovo(int $osId, object $original, string $motivo, string $chave, string $hash, int $usuario): array
    {
        $id = $this->gravarEvento([
            'os_id' => $osId, 'tipo' => 'reverter', 'referencia_id' => (int) $original->id, 'valor_c' => (int) $original->valor_c, 'desconto_c' => 0,
            'data_evento' => date('Y-m-d'), 'forma' => '', 'lancamento_id' => null, 'usuario_id' => $usuario,
            'motivo' => $motivo, 'operacao' => $chave, 'payload_hash' => $hash,
        ]);
        if ($original->tipo === 'forma') {
            $rec = $this->recebimento($osId, (int) $original->recebimento_id);
            $this->atualizar('lancamentos', ['forma_pgto' => $this->formaEfetiva($osId, (int) $original->recebimento_id)], ['idLancamentos' => (int) $rec->lancamento_id]);
        } else {
            $this->saldoNativo($osId, $usuario);
        }
        $r = $this->resumo($osId);
        if ($r['saldo_c'] < 0 || $r['recebido_c'] < 0 || $r['total_c'] < 0) {
            throw new DomainException('A reversão deixaria valores inconsistentes. Confira o histórico.');
        }
        return ['evento_id' => $id] + $r;
    }

    private function transacao(int $osId, callable $acao): array
    {
        $lock = new Trifase_os_lock($this->db, $osId);
        try {
            $retorno = $acao($lock->os);
            $lock->finalizar(true);
            return $retorno;
        } catch (Throwable $erro) {
            $lock->finalizar(false);
            throw $erro;
        }
    }
}
