<?php

/**
 * Tentativas de login com falha, para o bloqueio temporário (#2870).
 *
 * Uma linha por escopo (usuario, cliente), tipo da chave (email, ip) e chave.
 * A chave é o SHA-256 do e-mail normalizado ou do IP: a tabela não guarda
 * nenhum dos dois em claro. Ver application/libraries/Limite_login.php.
 */
class Migration_create_login_attempts extends CI_Migration
{
    private $table = 'login_attempts';

    public function up()
    {
        $this->dbforge->add_field([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'escopo' => ['type' => 'VARCHAR', 'constraint' => 20],
            'tipo' => ['type' => 'VARCHAR', 'constraint' => 10],
            'chave' => ['type' => 'CHAR', 'constraint' => 64],
            'falhas' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'bloqueado_ate' => ['type' => 'DATETIME', 'null' => true],
            'ultima_falha' => ['type' => 'DATETIME'],
        ]);
        $this->dbforge->add_key('id', true);
        $this->dbforge->add_key('ultima_falha');
        // Charset e collation vêm da conexão (config/database.php), como nas outras tabelas.
        $this->dbforge->create_table($this->table, true, ['ENGINE' => 'InnoDB']);

        // Com db_debug desligado (produção) um CREATE com erro só vai para o
        // log e a versão avançaria mesmo assim.
        if (! $this->db->table_exists($this->table)) {
            throw new RuntimeException("Não foi possível criar a tabela {$this->table}; veja o log da aplicação.");
        }

        // Uma tentativa anterior pode ter criado a tabela ou o índice sem
        // avançar a versão. Só aceitar a restrição física esperada.
        $estado = $this->estadoIndiceChave();
        if ($estado === null) {
            if ($this->db->query('CREATE UNIQUE INDEX login_attempts_chave ON ' . $this->db->protect_identifiers($this->table, true) . ' (escopo, tipo, chave)') === false) {
                throw new RuntimeException('Não foi possível criar o índice único de tentativas de login; veja o log da aplicação.');
            }
        }

        if ($this->estadoIndiceChave() !== true) {
            throw new RuntimeException('Índice único de tentativas de login ausente ou incompatível.');
        }
    }

    /** null = ausente; false = presente mas incompatível; true = exato. */
    private function estadoIndiceChave(): ?bool
    {
        $consulta = $this->db->query(
            'SELECT NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, SUB_PART FROM information_schema.STATISTICS'
            . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX',
            [$this->db->dbprefix($this->table), 'login_attempts_chave']
        );
        if ($consulta === false) {
            throw new RuntimeException('Não foi possível verificar o índice de tentativas de login.');
        }

        $linhas = $consulta->result_array();
        if ($linhas === []) {
            return null;
        }

        $esperadas = ['escopo', 'tipo', 'chave'];
        if (count($linhas) !== count($esperadas)) {
            return false;
        }

        foreach ($linhas as $i => $linha) {
            if ((int) $linha['NON_UNIQUE'] !== 0 || (int) $linha['SEQ_IN_INDEX'] !== $i + 1
                || $linha['COLUMN_NAME'] !== $esperadas[$i] || $linha['SUB_PART'] !== null) {
                return false;
            }
        }

        return true;
    }

    public function down()
    {
        $this->dbforge->drop_table($this->table, true);
    }
}
