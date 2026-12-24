<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Somente aditiva: vínculo de estornos parciais/devoluções com o recebimento,
 * horário de registro dos eventos e permissões de cancelar cobrança e reverter registros.
 * Eventos anteriores ficam com as colunas nulas; nenhum valor é recalculado.
 */
class Migration_trifase_cancelar_cobranca_estorno extends CI_Migration
{
    public function up()
    {
        foreach ([
            'recebimento_id' => ['type' => 'INT', 'null' => true],
            'criado_em' => ['type' => 'DATETIME', 'null' => true],
        ] as $coluna => $definicao) {
            if (! $this->db->field_exists($coluna, 'trifase_financeiro_eventos')
                && ! $this->dbforge->add_column('trifase_financeiro_eventos', [$coluna => $definicao])) {
                throw new RuntimeException('Não foi possível preparar o histórico de estornos e cancelamentos de cobrança.');
            }
        }
        $this->db->data_cache = [];
        $this->vincularRecebimento();
        $this->concederAdministracao();
    }

    private function vincularRecebimento(): void
    {
        if ($this->db->dbdriver !== 'mysqli') {
            return;
        }
        $existe = $this->db->query("SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'trifase_financeiro_eventos' AND CONSTRAINT_NAME = 'tf_ev_rec'")->num_rows() > 0;
        if (! $existe && ! $this->db->query('ALTER TABLE `trifase_financeiro_eventos` ADD CONSTRAINT `tf_ev_rec` FOREIGN KEY (`recebimento_id`) REFERENCES `trifase_financeiro_eventos` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT')) {
            throw new RuntimeException('Não foi possível proteger o vínculo entre estornos e recebimentos.');
        }
    }

    /** Os demais grupos começam sem a permissão; o administrador concede na tela. */
    private function concederAdministracao(): void
    {
        $this->load->helper(['general', 'usuarios']);
        $consulta = $this->db->where('idPermissao', PERMISSAO_ADMIN)->where('situacao', 1)->get('permissoes', 1);
        if (! $consulta) {
            throw new RuntimeException('Não foi possível consultar o grupo de administração da instalação.');
        }
        $grupo = $consulta->row();
        if (! $grupo) {
            return;
        }
        $mapa = json_decode_legacy((string) $grupo->permissoes);
        if (! is_array($mapa)) {
            throw new RuntimeException('O grupo de administração tem permissões inválidas.');
        }
        $novas = $mapa + ['cancelarCobranca' => 1, 'reverterFinanceiro' => 1];
        if ($novas === $mapa) {
            return;
        }
        // A atualização condicional preserva qualquer mudança feita por outra sessão.
        if (! $this->db->query(
            'UPDATE permissoes SET permissoes = ? WHERE idPermissao = ? AND situacao = 1 AND CAST(permissoes AS BINARY) = CAST(? AS BINARY)',
            [json_encode($novas, JSON_THROW_ON_ERROR), PERMISSAO_ADMIN, $grupo->permissoes]
        ) || $this->db->affected_rows() !== 1) {
            throw new RuntimeException('O grupo de administração foi alterado durante a migração. Execute novamente.');
        }
    }

    public function down()
    {
        throw new RuntimeException('Preserve os estornos e cancelamentos de cobrança já registrados.');
    }
}
