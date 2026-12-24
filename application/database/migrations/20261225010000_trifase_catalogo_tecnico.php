<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';

/**
 * Catálogo técnico (Tarefa 002). Somente aditiva: colunas opcionais, vocabulário e códigos.
 * Nenhum registro existente é reclassificado; os códigos principais copiam o campo legado.
 */
class Migration_trifase_catalogo_tecnico extends CI_Migration
{
    /** [grupo, chave, rótulo, categoria à qual pertence (null = todas)] */
    private const VOCABULARIO = [
        ['categoria', 'climatizacao', 'Climatização (ar-condicionado)', null],
        ['categoria', 'nobreak', 'Nobreak (UPS)', null],
        ['categoria', 'inversor_solar', 'Inversor solar', null],
        ['categoria', 'vfd', 'Inversor de frequência (VFD)', null],
        ['categoria', 'soft_starter', 'Soft-starter', null],
        ['categoria', 'servo_drive', 'Servo drive', null],
        ['categoria', 'clp', 'CLP', null],
        ['categoria', 'fonte', 'Fonte de alimentação', null],
        ['categoria', 'eletrodomestico', 'Eletrodoméstico', null],
        ['categoria', 'outro', 'Outro equipamento eletrônico', null],
        ['tipo_equipamento', 'split_hi_wall', 'Split hi-wall', 'climatizacao'],
        ['tipo_equipamento', 'split_piso_teto', 'Split piso-teto', 'climatizacao'],
        ['tipo_equipamento', 'cassete', 'Cassete', 'climatizacao'],
        ['tipo_equipamento', 'janela', 'Janela', 'climatizacao'],
        ['tecnologia', 'inverter', 'Inverter', 'climatizacao'],
        ['tecnologia', 'convencional', 'Convencional (liga/desliga)', 'climatizacao'],
        ['aplicacao', 'evaporadora', 'Evaporadora', 'climatizacao'],
        ['aplicacao', 'condensadora', 'Condensadora', 'climatizacao'],
        ['funcao_placa', 'controle', 'Controle', null],
        ['funcao_placa', 'potencia', 'Potência', null],
        ['funcao_placa', 'display', 'Display / interface', null],
        ['funcao_placa', 'outra', 'Outra função', null],
    ];

    public function up()
    {
        $this->colunas('trifase_equipamento_modelos', [
            'revisao' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false, 'default' => ''],
            'variante' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'linha' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'categoria' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'tipo_equipamento' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'tecnologia' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'aplicacao' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'funcao_placa' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'chave_identidade' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
        ]);
        $this->colunas('trifase_os_equipamentos', ['referencia' => ['type' => 'TEXT', 'null' => true]]);
        $this->criar('trifase_catalogo_vocabulario', [
            'id' => ['type' => 'INT', 'auto_increment' => true], 'grupo' => ['type' => 'VARCHAR', 'constraint' => 24],
            'chave' => ['type' => 'VARCHAR', 'constraint' => 40], 'rotulo' => ['type' => 'VARCHAR', 'constraint' => 80],
            'categoria_chave' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'ativo' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'usuario_id' => ['type' => 'INT'], 'criado_em' => ['type' => 'DATETIME'],
        ]);
        $this->criar('trifase_catalogo_codigos', [
            'id' => ['type' => 'INT', 'auto_increment' => true], 'modelo_id' => ['type' => 'INT'],
            'tipo' => ['type' => 'VARCHAR', 'constraint' => 16], 'valor' => ['type' => 'VARCHAR', 'constraint' => 100],
            'busca' => ['type' => 'VARCHAR', 'constraint' => 120],
            'estado' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true], 'fonte' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'usuario_id' => ['type' => 'INT'], 'criado_em' => ['type' => 'DATETIME'],
        ]);
        $this->indice('trifase_catalogo_vocabulario', 'tf_voc_chave', ['grupo', 'chave'], true);
        $this->indice('trifase_catalogo_codigos', 'tf_cod_unico', ['modelo_id', 'tipo', 'busca'], true);
        $this->indice('trifase_catalogo_codigos', 'tf_cod_busca', ['busca'], false);
        $this->indice('trifase_equipamento_modelos', 'tf_modelo_identidade', ['chave_identidade'], true);
        if ($this->db->dbdriver === 'mysqli') {
            $existe = $this->db->query("SELECT CONSTRAINT_NAME FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'trifase_catalogo_codigos' AND CONSTRAINT_NAME = 'tf_cod_modelo'")->num_rows() > 0;
            if (! $existe && ! $this->db->query('ALTER TABLE `trifase_catalogo_codigos` ADD CONSTRAINT `tf_cod_modelo` FOREIGN KEY (`modelo_id`) REFERENCES `trifase_equipamento_modelos` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT')) {
                throw new RuntimeException('Não foi possível proteger os códigos do catálogo.');
            }
        }
        $this->semear();
        $this->preencher();
    }

    private function colunas(string $tabela, array $campos): void
    {
        foreach ($campos as $nome => $definicao) {
            if (! $this->db->field_exists($nome, $tabela) && ! $this->dbforge->add_column($tabela, [$nome => $definicao])) {
                throw new RuntimeException('Não foi possível preparar o catálogo técnico.');
            }
        }
        $this->db->data_cache = [];
    }

    private function criar(string $nome, array $campos): void
    {
        if ($this->db->table_exists($nome)) {
            return;
        }
        $this->dbforge->add_field($campos);
        $this->dbforge->add_key('id', true);
        if (! $this->dbforge->create_table($nome, true, $this->db->dbdriver === 'mysqli' ? ['ENGINE' => 'InnoDB'] : [])) {
            throw new RuntimeException('Não foi possível preparar o catálogo técnico.');
        }
    }

    private function indice(string $tabela, string $nome, array $colunas, bool $unico): void
    {
        if ($this->db->dbdriver === 'mysqli') {
            if ($this->db->query('SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?', [$tabela, $nome])->num_rows() > 0) {
                return;
            }
            $sql = 'CREATE ' . ($unico ? 'UNIQUE ' : '') . "INDEX `{$nome}` ON `{$tabela}` (`" . implode('`, `', $colunas) . '`)';
        } else {
            $sql = 'CREATE ' . ($unico ? 'UNIQUE ' : '') . "INDEX IF NOT EXISTS {$nome} ON {$tabela} (" . implode(', ', $colunas) . ')';
        }
        if (! $this->db->query($sql)) {
            throw new RuntimeException('Não foi possível proteger o catálogo técnico contra duplicidade.');
        }
    }

    private function semear(): void
    {
        foreach (self::VOCABULARIO as [$grupo, $chave, $rotulo, $categoria]) {
            if ($this->db->where(['grupo' => $grupo, 'chave' => $chave])->count_all_results('trifase_catalogo_vocabulario') === 0
                && ! $this->db->insert('trifase_catalogo_vocabulario', ['grupo' => $grupo, 'chave' => $chave, 'rotulo' => $rotulo, 'categoria_chave' => $categoria, 'ativo' => 1, 'usuario_id' => 0, 'criado_em' => date('Y-m-d H:i:s')])) {
                throw new RuntimeException('Não foi possível preparar as listas do catálogo.');
            }
        }
    }

    /** Copia o campo legado como código principal e calcula a guarda de duplicidade, sem classificar nada. */
    private function preencher(): void
    {
        foreach ($this->db->get('trifase_equipamento_modelos')->result() as $m) {
            if ($this->db->where(['modelo_id' => $m->id, 'tipo' => 'principal'])->count_all_results('trifase_catalogo_codigos') === 0
                && trifaseCatalogoBusca($m->modelo) !== ''
                && ! $this->db->insert('trifase_catalogo_codigos', ['modelo_id' => $m->id, 'tipo' => 'principal', 'valor' => $m->modelo, 'busca' => trifaseCatalogoBusca($m->modelo), 'usuario_id' => (int) $m->usuario_id, 'criado_em' => $m->atualizado_em])) {
                throw new RuntimeException('Não foi possível copiar o código principal.');
            }
            if ($m->chave_identidade === null) {
                $identidade = trifaseCatalogoIdentidade($m->tipo, $m->marca, $m->modelo, (string) $m->revisao, (string) $m->variante);
                // Duplicidade já existente fica sem guarda: não une nem altera cadastros históricos.
                if ($this->db->where('chave_identidade', $identidade)->count_all_results('trifase_equipamento_modelos') === 0) {
                    $this->db->where('id', $m->id)->update('trifase_equipamento_modelos', ['chave_identidade' => $identidade]);
                }
            }
        }
    }

    public function down()
    {
        throw new RuntimeException('Preserve o catálogo técnico e o histórico; desligue a extensão sem apagar dados.');
    }
}
