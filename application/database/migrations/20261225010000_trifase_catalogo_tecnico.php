<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';

/**
 * Catálogo técnico (Tarefa 002). Somente aditiva: colunas opcionais, vocabulário de categorias e tipos,
 * atributos por tipo (definição, opções e valores) e códigos. Nenhum registro existente é reclassificado;
 * os códigos principais copiam o campo legado e as referências antigas ficam sem tipo.
 */
class Migration_trifase_catalogo_tecnico extends CI_Migration
{
    private const CATEGORIAS = [
        'climatizacao' => 'Climatização (ar-condicionado)',
        'informatica' => 'Informática',
        'energia' => 'Energia (solar e nobreaks)',
        'automacao' => 'Automação industrial',
        'eletrodomestico' => 'Eletrodomésticos',
        'outro' => 'Outros equipamentos eletrônicos',
    ];

    /** chave => [rótulo, categoria] */
    private const TIPOS = [
        'placa_ar_condicionado' => ['Placa de ar-condicionado', 'climatizacao'],
        'placa_mae' => ['Placa-mãe de computador', 'informatica'],
        'placa_notebook' => ['Placa de notebook', 'informatica'],
        'fonte_atx' => ['Fonte ATX', 'informatica'],
        'inversor_solar' => ['Inversor solar', 'energia'],
        'inversor_frequencia' => ['Inversor de frequência industrial', 'automacao'],
    ];

    /**
     * Atributos iniciais: todos opcionais e configuráveis. [chave, rótulo, tipo de dado, unidade, opções, filtrável].
     * Código PCB, Part Number, marca, revisão e variante já existem como campos universais e códigos: não repetem aqui.
     */
    private const ATRIBUTOS = [
        'placa_ar_condicionado' => [
            ['aplicacao', 'Aplicação', 'lista', null, ['evaporadora' => 'Evaporadora', 'condensadora' => 'Condensadora', 'display' => 'Display / interface', 'outra' => 'Outra'], 1],
            ['tecnologia', 'Tecnologia', 'lista', null, ['inverter' => 'Inverter', 'convencional' => 'Convencional (liga/desliga)'], 1],
            ['funcao_placa', 'Função da placa', 'lista', null, ['controle' => 'Controle', 'potencia' => 'Potência', 'display' => 'Display / interface', 'outra' => 'Outra'], 1],
            ['capacidade_btu', 'Capacidade', 'numero', 'BTU/h', null, 1],
            ['firmware', 'Firmware', 'texto', null, null, 0],
            ['eeprom', 'EEPROM', 'texto', null, null, 0],
            ['plataforma', 'Plataforma eletrônica', 'texto', null, null, 1],
        ],
        'placa_mae' => [
            ['socket', 'Socket', 'texto', null, null, 1],
            ['chipset', 'Chipset', 'texto', null, null, 1],
        ],
        'placa_notebook' => [
            ['plataforma', 'Plataforma', 'texto', null, null, 1],
        ],
        'fonte_atx' => [
            ['potencia_nominal', 'Potência nominal', 'numero', 'W', null, 1],
            ['padrao', 'Padrão', 'lista', null, ['atx' => 'ATX', 'sfx' => 'SFX', 'tfx' => 'TFX', 'outro' => 'Outro'], 1],
        ],
        'inversor_solar' => [
            ['potencia_nominal', 'Potência nominal', 'numero', 'kW', null, 1],
            ['tensao_entrada_min', 'Tensão de entrada mínima', 'numero', 'V', null, 1],
            ['tensao_entrada_max', 'Tensão de entrada máxima', 'numero', 'V', null, 1],
            ['tensao_saida', 'Tensão de saída', 'numero', 'V', null, 1],
            ['mppt', 'Número de MPPT', 'numero', null, null, 1],
        ],
        'inversor_frequencia' => [
            ['potencia_nominal', 'Potência nominal', 'numero', 'kW', null, 1],
            ['tensao_entrada_min', 'Tensão de entrada mínima', 'numero', 'V', null, 1],
            ['tensao_entrada_max', 'Tensão de entrada máxima', 'numero', 'V', null, 1],
            ['corrente_nominal', 'Corrente nominal', 'numero', 'A', null, 1],
            ['fases', 'Número de fases', 'numero', null, null, 1],
        ],
    ];

    public function up()
    {
        $this->colunas('trifase_equipamento_modelos', [
            'revisao' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => false, 'default' => ''],
            'variante' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => false, 'default' => ''],
            'linha' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'tipo_id' => ['type' => 'INT', 'null' => true],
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
            'tipo' => ['type' => 'VARCHAR', 'constraint' => 16], 'valor' => ['type' => 'VARCHAR', 'constraint' => 160],
            'busca' => ['type' => 'VARCHAR', 'constraint' => 480], // 3 x 160: a maiúscula de um caractere pode ocupar até 3

            'estado' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true], 'fonte' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'usuario_id' => ['type' => 'INT'], 'criado_em' => ['type' => 'DATETIME'],
        ]);
        $this->criar('trifase_catalogo_atributos', [
            'id' => ['type' => 'INT', 'auto_increment' => true], 'tipo_id' => ['type' => 'INT'],
            'chave' => ['type' => 'VARCHAR', 'constraint' => 40], 'rotulo' => ['type' => 'VARCHAR', 'constraint' => 80],
            'tipo_dado' => ['type' => 'VARCHAR', 'constraint' => 10], 'unidade' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'obrigatorio' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0], 'filtravel' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'ordem' => ['type' => 'INT', 'default' => 0], 'ativo' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'usuario_id' => ['type' => 'INT'], 'criado_em' => ['type' => 'DATETIME'],
        ]);
        $this->criar('trifase_catalogo_opcoes', [
            'id' => ['type' => 'INT', 'auto_increment' => true], 'atributo_id' => ['type' => 'INT'],
            'chave' => ['type' => 'VARCHAR', 'constraint' => 40], 'rotulo' => ['type' => 'VARCHAR', 'constraint' => 80],
            'ordem' => ['type' => 'INT', 'default' => 0], 'ativo' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'usuario_id' => ['type' => 'INT'], 'criado_em' => ['type' => 'DATETIME'],
        ]);
        $this->criar('trifase_catalogo_valores', [
            'id' => ['type' => 'INT', 'auto_increment' => true], 'modelo_id' => ['type' => 'INT'], 'atributo_id' => ['type' => 'INT'],
            'valor_texto' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true], 'valor_busca' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'valor_numero' => ['type' => 'DECIMAL', 'constraint' => '20,6', 'null' => true], 'valor_booleano' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'opcao_id' => ['type' => 'INT', 'null' => true],
            'usuario_id' => ['type' => 'INT'], 'atualizado_em' => ['type' => 'DATETIME'],
        ]);
        $this->indice('trifase_catalogo_vocabulario', 'tf_voc_chave', ['grupo', 'chave'], true);
        $this->indice('trifase_catalogo_codigos', 'tf_cod_unico', ['modelo_id', 'tipo', 'busca'], true);
        $this->indice('trifase_catalogo_codigos', 'tf_cod_busca', ['busca'], false);
        $this->indice('trifase_catalogo_atributos', 'tf_atr_chave', ['tipo_id', 'chave'], true);
        $this->indice('trifase_catalogo_opcoes', 'tf_opc_chave', ['atributo_id', 'chave'], true);
        $this->indice('trifase_catalogo_valores', 'tf_val_unico', ['modelo_id', 'atributo_id'], true);
        $this->indice('trifase_catalogo_valores', 'tf_val_numero', ['atributo_id', 'valor_numero'], false);
        $this->indice('trifase_catalogo_valores', 'tf_val_opcao', ['atributo_id', 'opcao_id'], false);
        $this->indice('trifase_catalogo_valores', 'tf_val_busca', ['atributo_id', 'valor_busca'], false);
        $this->indice('trifase_equipamento_modelos', 'tf_modelo_identidade', ['chave_identidade'], true);
        $this->indice('trifase_equipamento_modelos', 'tf_modelo_tipo', ['tipo_id'], false);
        $this->chave('trifase_catalogo_codigos', 'tf_cod_modelo', 'modelo_id', 'trifase_equipamento_modelos');
        $this->chave('trifase_catalogo_atributos', 'tf_atr_tipo', 'tipo_id', 'trifase_catalogo_vocabulario');
        $this->chave('trifase_catalogo_opcoes', 'tf_opc_atributo', 'atributo_id', 'trifase_catalogo_atributos');
        $this->chave('trifase_catalogo_valores', 'tf_val_modelo', 'modelo_id', 'trifase_equipamento_modelos');
        $this->chave('trifase_catalogo_valores', 'tf_val_atributo', 'atributo_id', 'trifase_catalogo_atributos');
        $this->chave('trifase_catalogo_valores', 'tf_val_opcao_fk', 'opcao_id', 'trifase_catalogo_opcoes');
        $this->chave('trifase_equipamento_modelos', 'tf_modelo_tipo_fk', 'tipo_id', 'trifase_catalogo_vocabulario');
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

    /** Integridade referencial: tudo RESTRICT (definições são desativadas, nunca apagadas). Só no MySQL; o SQLite dos testes não altera tabela. */
    private function chave(string $tabela, string $nome, string $coluna, string $referencia): void
    {
        if ($this->db->dbdriver !== 'mysqli') {
            return;
        }
        $existe = $this->db->query('SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?', [$tabela, $nome])->num_rows() > 0;
        if (! $existe && ! $this->db->query("ALTER TABLE `{$tabela}` ADD CONSTRAINT `{$nome}` FOREIGN KEY (`{$coluna}`) REFERENCES `{$referencia}` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT")) {
            throw new RuntimeException('Não foi possível proteger a integridade do catálogo técnico.');
        }
    }

    private function inserirSeAusente(string $tabela, array $chaves, array $dados): int
    {
        $existente = $this->db->where($chaves)->get($tabela, 1)->row();
        if ($existente) {
            return (int) $existente->id;
        }
        if (! $this->db->insert($tabela, $chaves + $dados)) {
            throw new RuntimeException('Não foi possível preparar as listas do catálogo.');
        }

        return (int) $this->db->insert_id();
    }

    private function semear(): void
    {
        $agora = date('Y-m-d H:i:s');
        $base = ['ativo' => 1, 'usuario_id' => 0, 'criado_em' => $agora];
        foreach (self::CATEGORIAS as $chave => $rotulo) {
            $this->inserirSeAusente('trifase_catalogo_vocabulario', ['grupo' => 'categoria', 'chave' => $chave], ['rotulo' => $rotulo, 'categoria_chave' => null] + $base);
        }
        foreach (self::TIPOS as $chave => [$rotulo, $categoria]) {
            $tipoId = $this->inserirSeAusente('trifase_catalogo_vocabulario', ['grupo' => 'tipo_equipamento', 'chave' => $chave], ['rotulo' => $rotulo, 'categoria_chave' => $categoria] + $base);
            foreach (self::ATRIBUTOS[$chave] ?? [] as $ordem => [$atributo, $rotuloAtributo, $tipoDado, $unidade, $opcoes, $filtravel]) {
                $atributoId = $this->inserirSeAusente('trifase_catalogo_atributos', ['tipo_id' => $tipoId, 'chave' => $atributo], [
                    'rotulo' => $rotuloAtributo, 'tipo_dado' => $tipoDado, 'unidade' => $unidade, 'obrigatorio' => 0, 'filtravel' => $filtravel, 'ordem' => ($ordem + 1) * 10,
                ] + $base);
                $posicao = 0;
                foreach ($opcoes ?? [] as $chaveOpcao => $rotuloOpcao) {
                    $this->inserirSeAusente('trifase_catalogo_opcoes', ['atributo_id' => $atributoId, 'chave' => $chaveOpcao], ['rotulo' => $rotuloOpcao, 'ordem' => (++$posicao) * 10] + $base);
                }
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
