<?php

require_once APPPATH . 'helpers/backup_helper.php';

final class BackupSqlTest extends MaposTestCase
{
    private const TEMPORARIAS = ['ci_sessions', 'login_attempts', 'api_refresh_tokens', 'api_rate_limit', 'resets_de_senha'];

    public function testSeparaEstruturasSemPedirDadosTemporarios(): void
    {
        $db = new class {
            public string $dbprefix = 'p_';
            public function list_tables(): array
            {
                return ['ci_sessions', 'p_ci_sessions', 'login_attempts', 'api_refresh_tokens', 'api_rate_limit', 'resets_de_senha', 'migrations'];
            }
        };
        $util = new class {
            public array $chamadas = [];
            public function backup(array $prefs): string
            {
                $this->chamadas[] = $prefs;
                return implode('', array_map(static fn ($t) => "CREATE TABLE `$t` (id INT);\n", $prefs['tables']));
            }
        };
        $sql = backupSqlSemDadosTemporarios($db, $util);
        self::assertSame(['migrations'], $util->chamadas[0]['tables']);
        self::assertTrue($util->chamadas[0]['add_insert']);
        foreach (array_slice($util->chamadas, 1) as $chamada) {
            self::assertFalse($chamada['add_insert']);
            self::assertCount(1, $chamada['tables']);
        }
        self::assertCount(7, $util->chamadas);
        self::assertSame(1, substr_count($sql, 'SET foreign_key_checks = 0;'));
        self::assertSame(1, substr_count($sql, 'SET foreign_key_checks = 1;'));
    }

    public function testFalhaSeEstruturaFaltarAntesDeExportar(): void
    {
        $db = new class {
            public string $dbprefix = '';
            public function list_tables(): array { return ['migrations']; }
        };
        $util = new class {
            public function backup(array $prefs): string { throw new LogicException('não deve exportar'); }
        };
        $this->expectException(RuntimeException::class);
        backupSqlSemDadosTemporarios($db, $util);
    }

    public function testAceitaShowCreateSemAspas(): void
    {
        $db = new class {
            public string $dbprefix = '';
            public function list_tables(): array { return array_merge(BackupSqlTest::nomes(), ['migrations']); }
        };
        $util = new class {
            public function backup(array $prefs): string { return 'CREATE TABLE ' . $prefs['tables'][0] . ' (id INT);'; }
        };
        self::assertStringContainsString('CREATE TABLE ci_sessions (', backupSqlSemDadosTemporarios($db, $util));
    }

    public static function nomes(): array
    {
        return self::TEMPORARIAS;
    }
}
