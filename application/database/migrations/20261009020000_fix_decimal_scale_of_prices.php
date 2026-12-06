<?php

/** Preços e saldo com duas casas decimais (#2938). */
class Migration_fix_decimal_scale_of_prices extends CI_Migration
{
    /** tabela => [coluna => aceita null] */
    private const COLUNAS = [
        'contas' => ['saldo' => true],
        'produtos' => ['precoCompra' => true, 'precoVenda' => false],
        'servicos' => ['preco' => false],
    ];

    public function up()
    {
        // Exige janela sem outros escritores/DDL: estas leituras não bloqueiam
        // alterações concorrentes. DDL MySQL tem commit implícito; em retry,
        // colunas já convertidas e válidas não são alteradas de novo.
        $pendentes = [];
        foreach (self::COLUNAS as $tabela => $colunas) {
            foreach ($colunas as $coluna => $nulo) {
                if ($this->escala($tabela, $coluna, $nulo) === 0) {
                    $pendentes[] = [$tabela, $coluna, $nulo];
                }
            }
        }

        foreach ($pendentes as [$tabela, $coluna]) {
            // Identificadores fixos de COLUNAS, nunca dados externos.
            $fora = $this->db->query("SELECT 1 FROM `$tabela` WHERE `$coluna` < -99999999 OR `$coluna` > 99999999 LIMIT 1");
            if ($fora === false || $fora->num_rows() !== 0) {
                throw new RuntimeException("ACH052: capacidade de $tabela.$coluna excedida ou não verificável.");
            }
        }

        foreach ($pendentes as [$tabela, $coluna, $nulo]) {
            $antes = $this->valores($tabela, $coluna);
            $nullSql = $nulo ? 'NULL DEFAULT NULL' : 'NOT NULL';
            if ($this->db->query("ALTER TABLE `$tabela` MODIFY `$coluna` DECIMAL(10,2) $nullSql") !== true) {
                // CI_Migration ignora o retorno de up(); a exceção interrompe
                // antes da atualização de migrations.version.
                throw new RuntimeException("ACH052: ALTER falhou em $tabela.$coluna.");
            }
            $avisos = $this->db->query('SHOW WARNINGS');
            if ($avisos === false || $avisos->num_rows() !== 0
                || $this->escala($tabela, $coluna, $nulo) !== 2
                || $antes !== $this->valores($tabela, $coluna)) {
                throw new RuntimeException("ACH052: pós-condição não confirmada em $tabela.$coluna.");
            }
        }
    }

    private function escala(string $tabela, string $coluna, bool $nulo): int
    {
        $consulta = $this->db->query(
            'SELECT c.DATA_TYPE, c.COLUMN_TYPE, c.NUMERIC_PRECISION, c.NUMERIC_SCALE, c.IS_NULLABLE,
                    c.COLUMN_DEFAULT, c.EXTRA, c.COLUMN_COMMENT
             FROM INFORMATION_SCHEMA.COLUMNS c
             JOIN INFORMATION_SCHEMA.TABLES t ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
             WHERE c.TABLE_SCHEMA = DATABASE() AND c.TABLE_NAME = ? AND c.COLUMN_NAME = ? AND t.TABLE_TYPE = ?',
            [$tabela, $coluna, 'BASE TABLE']
        );
        $meta = $consulta !== false && $consulta->num_rows() === 1 ? $consulta->row_array() : null;
        if ($meta !== null
            && $meta['DATA_TYPE'] === 'decimal'
            && (string) $meta['NUMERIC_PRECISION'] === '10'
            && $meta['IS_NULLABLE'] === ($nulo ? 'YES' : 'NO')
            && ($meta['COLUMN_DEFAULT'] === null || ($nulo && $meta['COLUMN_DEFAULT'] === 'NULL'))
            && $meta['EXTRA'] === ''
            && $meta['COLUMN_COMMENT'] === '') {
            $escala = (string) $meta['NUMERIC_SCALE'];
            if (in_array($escala, ['0', '2'], true) && $meta['COLUMN_TYPE'] === "decimal(10,$escala)") {
                return (int) $escala;
            }
        }

        throw new RuntimeException("ACH052: estrutura ausente, incompatível ou não verificável em $tabela.$coluna.");
    }

    private function valores(string $tabela, string $coluna): array
    {
        // Compara a distribuição exata (inclui NULL e duplicatas), sem float.
        // O cast só é feito após validar a faixa ou confirmar o tipo alvo.
        $consulta = $this->db->query("SELECT CAST(`$coluna` AS DECIMAL(10,2)) AS valor, COUNT(*) AS total
            FROM `$tabela` GROUP BY valor ORDER BY valor");
        if ($consulta === false) {
            throw new RuntimeException("ACH052: valores não verificáveis em $tabela.$coluna.");
        }

        return $consulta->result_array();
    }

    public function down()
    {
        // Não volta para DECIMAL(10,0): isso descartaria centavos.
    }
}
