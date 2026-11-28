<?php

defined('BASEPATH') or exit('No direct script access allowed');

/** Ator opcional do evento: preserva hashes legados e identifica o cliente autenticado. */
class Migration_trifase_orcamento_ator extends CI_Migration
{
    private const TABELA = 'trifase_orcamento_eventos';
    private const FK = 'tf_orc_ator_cliente';

    public function up()
    {
        if (! $this->db->table_exists(self::TABELA)) {
            return;
        }
        $colunas = [
            'ator_tipo' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'ator_cliente_id' => ['type' => 'INT', 'null' => true],
        ];
        foreach ($colunas as $coluna => $definicao) {
            if (! $this->db->field_exists($coluna, self::TABELA)
                && ! $this->dbforge->add_column(self::TABELA, [$coluna => $definicao])) {
                throw new RuntimeException('Não foi possível preparar o ator do orçamento.');
            }
        }
        if ($this->db->dbdriver === 'mysqli') {
            if (! $this->fkExiste()
                && ! $this->db->query('ALTER TABLE `' . self::TABELA . '` ADD CONSTRAINT `' . self::FK . '` FOREIGN KEY (`ator_cliente_id`) REFERENCES `clientes` (`idClientes`) ON DELETE RESTRICT ON UPDATE RESTRICT')) {
                throw new RuntimeException('Não foi possível proteger o ator do orçamento.');
            }
        }
    }

    private function fkExiste(): bool
    {
        return $this->db->query(
            'SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            [self::TABELA, self::FK]
        )->num_rows() > 0;
    }

    public function down()
    {
        if (! $this->db->table_exists(self::TABELA)) {
            return;
        }
        // Apagar a coluna apagaria a autoria de decisões já registradas.
        if ($this->db->field_exists('ator_tipo', self::TABELA)
            && $this->db->where('ator_tipo IS NOT NULL', null, false)->count_all_results(self::TABELA) > 0) {
            return;
        }
        if ($this->db->dbdriver === 'mysqli' && $this->fkExiste()
            && ! $this->db->query('ALTER TABLE `' . self::TABELA . '` DROP FOREIGN KEY `' . self::FK . '`')) {
            throw new RuntimeException('Não foi possível remover a proteção do ator.');
        }
        // ALTER direto evita a recriação de tabela do forge e preserva o restante do esquema.
        foreach (['ator_cliente_id', 'ator_tipo'] as $coluna) {
            if ($this->db->field_exists($coluna, self::TABELA)
                && ! $this->db->query('ALTER TABLE `' . self::TABELA . '` DROP COLUMN `' . $coluna . '`')) {
                throw new RuntimeException('Não foi possível remover a coluna do ator.');
            }
        }
    }
}
