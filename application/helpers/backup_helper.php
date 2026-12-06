<?php

defined('BASEPATH') or exit('No direct script access allowed');

/** Exporta as tabelas persistentes em snapshot consistente e só a DDL das transitórias. */
function backupSqlSemDadosTemporarios(object $db, object $dbutil): string
{
    $nomes = ['ci_sessions', 'login_attempts', 'api_refresh_tokens', 'api_rate_limit', 'resets_de_senha'];
    if (! method_exists($db, 'query') || ! method_exists($db, 'list_tables')) {
        throw new RuntimeException('Conexão de banco incompatível com snapshot consistente.');
    }
    if (! property_exists($dbutil, 'db')) {
        throw new RuntimeException('Utilitário de backup sem conexão identificável.');
    }
    // O utilitário CI3 usa uma propriedade protegida, ligada ao driver por referência.
    $propDb = new ReflectionProperty($dbutil, 'db');
    if ($propDb->isPrivate() || $propDb->isStatic() || $propDb->hasHooks() || ! $propDb->isInitialized($dbutil)) {
        throw new RuntimeException('Conexão do utilitário de backup indisponível.');
    }
    $conexaoUtilitario = $propDb->getValue($dbutil);
    if (! is_object($conexaoUtilitario)) {
        throw new RuntimeException('Conexão do utilitário de backup indisponível.');
    }
    if ($conexaoUtilitario !== $db) {
        throw new RuntimeException('Utilitário de backup usa conexão distinta do snapshot.');
    }
    if (method_exists($db, 'trans_active') && $db->trans_active()) {
        throw new RuntimeException('Transação ativa impede snapshot consistente.');
    }

    $temDbDebug = property_exists($db, 'db_debug');
    $dbDebugAnterior = $temDbDebug ? $db->db_debug : null;
    $snapshotAtivo = false;

    try {
        if ($temDbDebug) {
            $db->db_debug = false;
        }

        $caracteristicasOriginais = backupCaracteristicasTransacao($db);

        // MySQL recusa SET TRANSACTION dentro de transação já aberta, inclusive
        // quando ela foi iniciada por SQL/mysqli fora do contador do CodeIgniter.
        // Nesse ponto nenhum START TRANSACTION foi emitido, então o estado do
        // chamador não é alterado; o backup é recusado com aviso explícito.
        if (! $db->query('SET TRANSACTION READ ONLY, ISOLATION LEVEL REPEATABLE READ', false, false)) {
            throw new RuntimeException(backupMensagemFalhaSnapshot($db));
        }
        try {
            if (! $db->query('START TRANSACTION WITH CONSISTENT SNAPSHOT', false, false)) {
                throw new RuntimeException('Não foi possível iniciar snapshot consistente.');
            }
            $snapshotAtivo = true;
        } finally {
            // Sem START, o SET anterior ainda afeta a próxima transação.
            if (! $snapshotAtivo) {
                try {
                    if ($db->query('SET TRANSACTION ' . $caracteristicasOriginais, false, false) !== true) {
                        throw new RuntimeException();
                    }
                } catch (Throwable $e) {
                    throw new RuntimeException('Não foi possível restaurar as características da próxima transação.', 0, $e);
                }
            }
        }

        $tabelas = backupListarTabelasSemCache($db);
        if (! is_array($tabelas)) {
            throw new RuntimeException('Estrutura do banco indisponível.');
        }

        $prefixo = property_exists($db, 'dbprefix') ? (string) $db->dbprefix : '';
        $temporarias = [];
        foreach ($nomes as $nome) {
            // Algumas migrations antigas usam nomes literais mesmo com prefixo configurado.
            $possiveis = array_unique([$nome, $prefixo . $nome]);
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

        backupValidarMotoresPersistentes($db, $persistentes);

        $prefs = ['format' => 'txt', 'foreign_key_checks' => true, 'add_drop' => true];
        $sql = $dbutil->backup($prefs + ['tables' => $persistentes, 'ignore' => $temporarias, 'add_insert' => true]);
        if (! is_string($sql) || $sql === '') {
            throw new RuntimeException('Exportação de dados indisponível.');
        }
        backupValidarEstruturasExportadas($sql, $persistentes);

        foreach ($temporarias as $tabela) {
            $parte = $dbutil->backup($prefs + ['tables' => [$tabela], 'add_insert' => false]);
            if (! is_string($parte) || $parte === '') {
                throw new RuntimeException('Exportação de estrutura indisponível.');
            }
            backupValidarEstruturasExportadas($parte, [$tabela]);
            $sql .= $parte;
        }

        $tabelasDepois = backupListarTabelasSemCache($db);
        if (! is_array($tabelasDepois) || ! backupListasTabelasIguais($tabelas, $tabelasDepois)) {
            throw new RuntimeException('Estrutura do banco alterada durante o backup.');
        }

        return "SET foreign_key_checks = 0;\n" . $sql . "SET foreign_key_checks = 1;\n";
    } catch (RuntimeException|LogicException $e) {
        throw $e;
    } catch (Throwable $e) {
        throw new RuntimeException('Exportação de backup incompleta.', 0, $e);
    } finally {
        // Limpeza verificada: o ROLLBACK precisa ser confirmado antes de a
        // função devolver SQL; se o encerramento falhar, nada é entregue como
        // sucesso. O db_debug é restaurado mesmo quando o ROLLBACK lança.
        $falhaLimpeza = null;
        if ($snapshotAtivo) {
            try {
                if ($db->query('ROLLBACK', false, false) === false) {
                    $falhaLimpeza = 'Não foi possível encerrar o snapshot consistente.';
                }
            } catch (Throwable $e) {
                $falhaLimpeza = 'Não foi possível encerrar o snapshot consistente.';
            }
        }
        if ($temDbDebug) {
            $db->db_debug = $dbDebugAnterior;
        }
        if ($falhaLimpeza !== null) {
            throw new RuntimeException($falhaLimpeza);
        }
    }
}

/**
 * Mensagem de recusa quando o snapshot não pode começar.
 *
 * O erro 1568 (SQLSTATE 25001) do MySQL é a recusa de SET TRANSACTION dentro de
 * uma transação em andamento; nesse caso o chamador mantém a própria transação.
 */
function backupMensagemFalhaSnapshot(object $db): string
{
    $codigo = 0;
    if (method_exists($db, 'error')) {
        $erro = $db->error();
        if (is_array($erro)) {
            $codigo = (int) ($erro['code'] ?? 0);
        }
    }

    return $codigo === 1568 ? 'Transação aberta impede snapshot consistente.' : 'Não foi possível iniciar snapshot consistente.';
}

/** Lê os padrões da sessão e converte somente valores MySQL conhecidos em SQL. */
function backupCaracteristicasTransacao(object $db): string
{
    $res = $db->query('SELECT @@session.transaction_isolation AS isolamento, @@session.transaction_read_only AS somente_leitura');
    $linha = is_object($res) && method_exists($res, 'row_array') ? $res->row_array() : null;
    $isolamento = match ($linha['isolamento'] ?? null) {
        'READ-UNCOMMITTED' => 'READ UNCOMMITTED',
        'READ-COMMITTED' => 'READ COMMITTED',
        'REPEATABLE-READ' => 'REPEATABLE READ',
        'SERIALIZABLE' => 'SERIALIZABLE',
        default => null,
    };
    $acesso = match ($linha['somente_leitura'] ?? null) {
        0, '0' => 'READ WRITE',
        1, '1' => 'READ ONLY',
        default => null,
    };
    if ($isolamento === null || $acesso === null) {
        throw new RuntimeException('Não foi possível consultar as características da sessão para o snapshot.');
    }

    return $acesso . ', ISOLATION LEVEL ' . $isolamento;
}

/** Lista as tabelas atuais do banco sem reaproveitar cache antigo da conexão. */
function backupListarTabelasSemCache(object $db): mixed
{
    if (property_exists($db, 'data_cache') && is_array($db->data_cache)) {
        unset($db->data_cache['table_names']);
    }

    return $db->list_tables();
}

/** Garante que todas as tabelas persistentes suportam leitura consistente em InnoDB. */
function backupValidarMotoresPersistentes(object $db, array $persistentes): void
{
    $res = $db->query('SHOW TABLE STATUS');
    if ($res === false || $res === null) {
        throw new RuntimeException('Não foi possível validar os motores das tabelas.');
    }
    if (! is_object($res) || ! method_exists($res, 'result_array')) {
        throw new RuntimeException('Resposta inválida ao validar motores das tabelas.');
    }

    $motores = [];
    foreach ($res->result_array() as $linha) {
        if (! is_array($linha)) {
            continue;
        }
        $nome = $linha['Name'] ?? $linha['name'] ?? null;
        $engine = $linha['Engine'] ?? $linha['engine'] ?? null;
        if (is_string($nome) && $nome !== '') {
            $motores[$nome] = is_string($engine) ? strtoupper($engine) : '';
        }
    }

    foreach ($persistentes as $tabela) {
        if (($motores[$tabela] ?? '') !== 'INNODB') {
            throw new RuntimeException('Tabela persistente sem suporte a snapshot consistente.');
        }
    }
}

/** Verifica se todas as tabelas esperadas tiveram sua DDL CREATE TABLE emitida. */
function backupValidarEstruturasExportadas(string $sql, array $tabelas): void
{
    foreach ($tabelas as $tabela) {
        $identificador = '(?:`' . preg_quote(str_replace('`', '``', $tabela), '/') . '`|' . preg_quote($tabela, '/') . ')';
        if (! preg_match('/(?:^|\R)\s*CREATE\s+TABLE\s+' . $identificador . '\s*\(/i', $sql)) {
            throw new RuntimeException('Exportação de estrutura indisponível.');
        }
    }
}

/** Compara conjuntos de tabelas independentemente da ordem retornada pelo banco. */
function backupListasTabelasIguais(array $antes, array $depois): bool
{
    $a = array_values(array_unique($antes));
    $b = array_values(array_unique($depois));
    sort($a);
    sort($b);

    return $a === $b;
}
