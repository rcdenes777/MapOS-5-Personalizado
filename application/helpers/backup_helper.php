<?php

defined('BASEPATH') or exit('No direct script access allowed');

/** Exporta a estrutura das tabelas transitórias sem ler seus dados. */
function backupSqlSemDadosTemporarios(object $db, object $dbutil): string
{
    $nomes = ['ci_sessions', 'login_attempts', 'api_refresh_tokens', 'api_rate_limit', 'resets_de_senha'];
    $tabelas = $db->list_tables();
    if (! is_array($tabelas)) {
        throw new RuntimeException('Estrutura do banco indisponível.');
    }
    $temporarias = [];
    foreach ($nomes as $nome) {
        // Algumas migrations antigas usam nomes literais mesmo com prefixo configurado.
        $possiveis = array_unique([$nome, $db->dbprefix . $nome]);
        $encontradas = array_values(array_intersect($possiveis, $tabelas));
        if ($encontradas === []) {
            throw new RuntimeException('Estrutura transitória incompleta.');
        }
        $temporarias = array_merge($temporarias, $encontradas);
    }
    $persistentes = array_values(array_diff($tabelas, $temporarias));
    // CI3 interpreta tables=[] como todas as tabelas.
    if ($persistentes === []) {
        throw new RuntimeException('Estrutura persistente incompleta.');
    }
    $prefs = ['format' => 'txt', 'foreign_key_checks' => true, 'add_drop' => true];
    $sql = $dbutil->backup($prefs + ['tables' => $persistentes, 'ignore' => $temporarias, 'add_insert' => true]);
    if (! is_string($sql) || $sql === '') {
        throw new RuntimeException('Exportação de dados indisponível.');
    }
    foreach ($temporarias as $tabela) {
        $parte = $dbutil->backup($prefs + ['tables' => [$tabela], 'add_insert' => false]);
        $identificador = '(?:`' . preg_quote(str_replace('`', '``', $tabela), '/') . '`|' . preg_quote($tabela, '/') . ')';
        if (! is_string($parte) || ! preg_match('/\bCREATE\s+TABLE\s+' . $identificador . '\s*\(/i', $parte)) {
            throw new RuntimeException('Exportação de estrutura indisponível.');
        }
        $sql .= $parte;
    }

    return "SET foreign_key_checks = 0;\n" . $sql . "SET foreign_key_checks = 1;\n";
}
