<?php

/** Projeção somente de leitura: filtra antes de contar/paginar, sem N+1. */
final class Trifase_financeiro_busca
{
    public const OPCOES = [
        'nao_faturada' => 'Não faturada',
        'pendente' => 'Em aberto',
        'parcial' => 'Parcialmente paga',
        'quitada' => 'Quitada',
        'anterior' => 'Faturamento anterior',
        'reembolsada' => 'Reembolsada',
        'encerrada_garantia' => 'Encerrada por garantia',
        'cobranca_cancelada' => 'Cobrança ou saldo cancelado',
        'cancelamento_pendente' => 'Cancelamentos pendentes',
    ];

    public static function ativo(array $filtros): bool
    {
        return isset(self::OPCOES[$filtros['financeiro'] ?? '']) || ($filtros['saldo'] ?? '') === 'pendente'
            || isset($filtros['pendencia']) || isset($filtros['vencimento_de']) || isset($filtros['vencimento_ate']);
    }

    public static function aplicar(object $db, array $filtros): void
    {
        if (! self::ativo($filtros)) {
            return;
        }
        $cancelamento = $db->table_exists('trifase_cancelamentos')
            ? "(os.status != 'Cancelado' AND COALESCE((SELECT tfc.tipo FROM trifase_cancelamentos tfc WHERE tfc.os_id = os.idOs AND tfc.tipo IN ('solicitar', 'retirar', 'confirmar') ORDER BY tfc.id DESC LIMIT 1), '') = 'solicitar')"
            : '1 = 0';
        if (($filtros['pendencia'] ?? '') === 'cancelamento') {
            $db->where('(' . $cancelamento . ')', null, false);
        }
        if (($filtros['financeiro'] ?? '') === 'cancelamento_pendente') {
            if (! $db->table_exists('trifase_cancelamentos')) {
                $db->where('1 = 0', null, false);
            } else {
                $db->where("os.status != 'Cancelado' AND COALESCE((SELECT tfc.tipo FROM trifase_cancelamentos tfc WHERE tfc.os_id = os.idOs AND tfc.tipo IN ('solicitar', 'retirar', 'confirmar') ORDER BY tfc.id DESC LIMIT 1), '') = 'solicitar'", null, false);
            }
            if (($filtros['saldo'] ?? '') !== 'pendente' && ! isset($filtros['pendencia']) && ! isset($filtros['vencimento_de']) && ! isset($filtros['vencimento_ate'])) {
                return;
            }
        }
        if (! trifaseFinanceiroHabilitado()
            || ! $db->table_exists('trifase_financeiro_obrigacoes') || ! $db->table_exists('trifase_financeiro_eventos')) {
            return;
        }
        // Mesma aritmética inteira de resumos()/trifaseGarantiaResumo():
        // recebimentos menos estornos e reembolsos; obrigação menos créditos ativos e saldo cancelado.
        $eventos = "(SELECT os_id, SUM(CASE WHEN tipo = 'receber' THEN valor_c WHEN tipo = 'estornar' THEN -valor_c ELSE 0 END) AS recebido_c, SUM(CASE WHEN tipo = 'devolver' THEN valor_c ELSE 0 END) AS devolvido_c, SUM(CASE WHEN tipo = 'desconto' THEN valor_c ELSE 0 END) AS desconto_pos_c, SUM(CASE WHEN tipo = 'cancelar' THEN valor_c ELSE 0 END) AS cancelado_c FROM trifase_financeiro_eventos WHERE " . trifaseFinanceiroVigentes() . ' GROUP BY os_id)';
        $creditos = $db->table_exists('trifase_garantia_reembolsos')
            ? '(SELECT origem_id, SUM(valor_c) AS reembolsado_c, SUM(credito_c) AS credito_c FROM trifase_garantia_reembolsos WHERE cancelado_id IS NULL GROUP BY origem_id)'
            : '(SELECT NULL AS origem_id, 0 AS reembolsado_c, 0 AS credito_c)';
        $vencimento = isset($filtros['vencimento_de']) || isset($filtros['vencimento_ate']) ? ', o.vencimento' : '';
        $projecao = '(SELECT o.os_id' . $vencimento . ', o.bruto_c - o.desconto_c - COALESCE(e.desconto_pos_c, 0) - COALESCE(c.credito_c, 0) - COALESCE(e.cancelado_c, 0) AS total_c, COALESCE(e.cancelado_c, 0) AS cancelado_c,'
            . ' COALESCE(e.recebido_c, 0) - COALESCE(e.devolvido_c, 0) - COALESCE(c.reembolsado_c, 0) AS recebido_c,'
            . ' COALESCE(c.credito_c, 0) AS credito_c, COALESCE(e.devolvido_c, 0) + COALESCE(c.reembolsado_c, 0) AS reembolsado_c'
            . ' FROM trifase_financeiro_obrigacoes o LEFT JOIN ' . $eventos . ' e ON e.os_id = o.os_id'
            . ' LEFT JOIN ' . $creditos . ' c ON c.origem_id = o.os_id) tf_os_financeiro';
        $db->join($projecao, 'tf_os_financeiro.os_id = os.idOs', 'left', false);
        if (isset(self::OPCOES[$filtros['financeiro'] ?? '']) && $filtros['financeiro'] !== 'cancelamento_pendente') {
            $situacao = "CASE WHEN tf_os_financeiro.os_id IS NULL THEN CASE WHEN COALESCE(os.faturado, 0) = 1 THEN 'anterior' ELSE 'nao_faturada' END"
                . " WHEN tf_os_financeiro.cancelado_c > 0 AND tf_os_financeiro.recebido_c = tf_os_financeiro.total_c THEN 'cobranca_cancelada'"
                . " WHEN tf_os_financeiro.total_c = 0 AND tf_os_financeiro.credito_c > 0 THEN CASE WHEN tf_os_financeiro.reembolsado_c > 0 THEN 'reembolsada' ELSE 'encerrada_garantia' END"
                . " WHEN tf_os_financeiro.recebido_c = tf_os_financeiro.total_c THEN 'quitada'"
                . " WHEN tf_os_financeiro.recebido_c = 0 THEN 'pendente' ELSE 'parcial' END";
            $db->where('(' . $situacao . ') = ' . $db->escape($filtros['financeiro']), null, false);
        }
        foreach (['vencimento_de' => '>=', 'vencimento_ate' => '<='] as $campo => $operador) {
            if (isset($filtros[$campo])) {
                $db->where('tf_os_financeiro.vencimento ' . $operador, $filtros[$campo]);
            }
        }
        $pendencia = $filtros['pendencia'] ?? '';
        if (in_array($pendencia, ['todas', 'nao_apurado'], true)) {
            $encerradaSemCobranca = $db->table_exists('trifase_cancelamentos')
                ? "(COALESCE(os.faturado, 0) = 0 AND os.status = 'Cancelado' AND EXISTS (SELECT 1 FROM trifase_cancelamentos tfc WHERE tfc.os_id = os.idOs AND tfc.tipo = 'confirmar'))"
                : '1 = 0';
            $naoApurado = '(tf_os_financeiro.os_id IS NULL AND NOT (' . $encerradaSemCobranca . '))';
            $db->where($pendencia === 'todas'
                ? '(' . $cancelamento . ' OR tf_os_financeiro.total_c != tf_os_financeiro.recebido_c OR ' . $naoApurado . ')'
                : '(NOT (' . $cancelamento . ') AND ' . $naoApurado . ')', null, false);
        }

        if (in_array($pendencia, ['receber', 'devolver', 'nenhuma'], true)) {
            $db->where('NOT (' . $cancelamento . ')', null, false);
            if ($pendencia === 'nenhuma') {
                $semCobranca = $db->table_exists('trifase_cancelamentos')
                    ? " OR (tf_os_financeiro.os_id IS NULL AND COALESCE(os.faturado, 0) = 0 AND os.status = 'Cancelado' AND EXISTS (SELECT 1 FROM trifase_cancelamentos tfc WHERE tfc.os_id = os.idOs AND tfc.tipo = 'confirmar'))"
                    : '';
                $db->where('(tf_os_financeiro.total_c = tf_os_financeiro.recebido_c' . $semCobranca . ')', null, false);
            } else {
                $db->where('tf_os_financeiro.total_c ' . ($pendencia === 'receber' ? '>' : '<') . ' tf_os_financeiro.recebido_c', null, false);
            }
        }
        if (($filtros['saldo'] ?? '') === 'pendente') {
            $db->where('tf_os_financeiro.total_c > tf_os_financeiro.recebido_c', null, false);
        }
    }
}
