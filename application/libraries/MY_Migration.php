<?php

defined('BASEPATH') or exit('No direct script access allowed');

class MY_Migration extends CI_Migration
{
    public function version($target_version)
    {
        $atual = (string) $this->_get_version();
        if ($atual !== '0' && ! isset($this->find_migrations()[$atual])) {
            $this->_error_string = 'A versão de migração ' . $atual . ' não pertence a esta instalação. Verifique a origem do banco e faça o ensaio de migração em uma cópia.';

            return false;
        }

        return parent::version($target_version);
    }

    protected function _get_version()
    {
        $consulta = $this->db->select('version')->limit(2)->get($this->_migration_table);
        if ($consulta === false || $consulta->num_rows() !== 1 || $consulta->row()->version === null) {
            throw new RuntimeException('A tabela de migrações deve conter exatamente uma versão válida. Confira o schema antes de prosseguir.');
        }

        return $consulta->row()->version;
    }

    protected function _update_version($migration)
    {
        if ($this->db->update($this->_migration_table, ['version' => $migration]) !== true
            || (string) $this->_get_version() !== (string) $migration) {
            throw new RuntimeException('Não foi possível confirmar a versão da migração. Confira o schema e a versão antes de tentar novamente.');
        }
    }
}
