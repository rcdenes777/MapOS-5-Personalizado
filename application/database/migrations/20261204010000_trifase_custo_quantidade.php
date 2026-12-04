<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Migration_trifase_custo_quantidade extends CI_Migration
{
    public function up()
    {
        if ($this->db->dbdriver !== 'mysqli') {
            throw new RuntimeException('A atualização dos custos exige MySQL.');
        }
        $consulta = $this->db->query("SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT, GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'trifase_os_custos' AND COLUMN_NAME = 'quantidade'");
        $coluna = $consulta ? $consulta->row_array() : null;
        if (! $coluna || $coluna['IS_NULLABLE'] !== 'NO' || $coluna['COLUMN_DEFAULT'] !== null
            || $coluna['EXTRA'] !== '' || $coluna['COLUMN_COMMENT'] !== '' || $coluna['GENERATION_EXPRESSION'] !== '') {
            throw new RuntimeException('Esquema inesperado na quantidade do histórico de custos.');
        }
        if ($coluna['DATA_TYPE'] === 'double' && $coluna['COLUMN_TYPE'] === 'double') {
            return;
        }
        if ($coluna['DATA_TYPE'] !== 'int' || ! preg_match('/\Aint(?:\([0-9]+\))?\z/', $coluna['COLUMN_TYPE'])) {
            throw new RuntimeException('Tipo inesperado na quantidade do histórico de custos.');
        }
        if (! $this->db->query('ALTER TABLE `trifase_os_custos` MODIFY `quantidade` DOUBLE NOT NULL')) {
            throw new RuntimeException('Não foi possível ampliar a quantidade do histórico de custos.');
        }
        $verificacao = $this->db->query("SELECT DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT, GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'trifase_os_custos' AND COLUMN_NAME = 'quantidade'");
        $coluna = $verificacao ? $verificacao->row_array() : null;
        if (! $coluna || $coluna['DATA_TYPE'] !== 'double' || $coluna['COLUMN_TYPE'] !== 'double' || $coluna['IS_NULLABLE'] !== 'NO'
            || $coluna['COLUMN_DEFAULT'] !== null || $coluna['EXTRA'] !== '' || $coluna['COLUMN_COMMENT'] !== '' || $coluna['GENERATION_EXPRESSION'] !== '') {
            throw new RuntimeException('Não foi possível verificar a quantidade do histórico de custos.');
        }
    }

    public function down()
    {
        throw new RuntimeException('Preserve as quantidades históricas; não reduza o tipo da coluna.');
    }
}
