<?php

require_once APPPATH . 'helpers/backup_helper.php';

/**
 * Resultado falso com o único contrato que o helper consome nos testes.
 */
final class BackupResultadoFalso
{
    public function __construct(private array $linhas)
    {
    }

    public function result_array(): array
    {
        return $this->linhas;
    }

    public function row_array(): array
    {
        return $this->linhas[0];
    }
}

/**
 * Conexão falsa que registra as consultas e honra o contrato do helper:
 * query(), list_tables(), trans_active(), error(), dbprefix, db_debug, data_cache.
 *
 * O snapshot consistente só é aceito quando as três consultas de controle
 * (SET TRANSACTION, START TRANSACTION, ROLLBACK) respondem verdadeiro.
 */
final class BackupBancoFalso
{
    public array $consultas = [];

    public int $listagens = 0;

    public array $falhas = [];

    public array $lancar = [];

    public array $erro = ['code' => 0, 'message' => ''];

    public array $caracteristicas = ['isolamento' => 'REPEATABLE-READ', 'somente_leitura' => 0];

    public function __construct(
        public array $tabelas,
        public string $dbprefix = '',
        public bool $db_debug = true,
        public array $data_cache = [],
        public bool $transacaoAtiva = false,
        public ?array $motores = null,
    ) {
    }

    public function list_tables(): array
    {
        ++$this->listagens;

        return $this->tabelas;
    }

    public function trans_active(): bool
    {
        return $this->transacaoAtiva;
    }

    public function error(): array
    {
        return $this->erro;
    }

    public function query($sql, $binds = false, $return = false)
    {
        $this->consultas[] = $sql;
        foreach ($this->lancar as $prefixo => $excecao) {
            if (str_starts_with((string) $sql, $prefixo)) {
                throw $excecao;
            }
        }
        foreach ($this->falhas as $prefixo => $retorno) {
            if (str_starts_with((string) $sql, $prefixo)) {
                return $retorno;
            }
        }
        if (str_starts_with((string) $sql, 'SELECT @@session.transaction_isolation')) {
            return new BackupResultadoFalso([$this->caracteristicas]);
        }
        if (str_starts_with((string) $sql, 'SHOW TABLE STATUS')) {
            $linhas = [];
            foreach ($this->tabelas as $tabela) {
                $linhas[] = ['Name' => $tabela, 'Engine' => $this->motores[$tabela] ?? 'InnoDB'];
            }

            return new BackupResultadoFalso($linhas);
        }

        return true;
    }
}

/**
 * Utilitário falso: devolve a DDL das tabelas pedidas, como o utilitário real.
 */
final class BackupUtilitarioFalso
{
    public array $chamadas = [];

    /** @var array<int,string> tabelas que não devem ter CREATE TABLE emitido */
    public array $omitir = [];

    public function __construct(protected object $db, private bool $identificadoresComAspas = true)
    {
    }

    public function backup(array $prefs): string
    {
        $this->chamadas[] = $prefs;
        $sql = '';
        foreach ($prefs['tables'] as $tabela) {
            if (in_array($tabela, $this->omitir, true)) {
                continue;
            }
            $identificador = $this->identificadoresComAspas ? "`$tabela`" : $tabela;
            $sql .= "CREATE TABLE $identificador (id INT);\n";
        }

        return $sql;
    }
}

final class BackupSqlTest extends MaposTestCase
{
    private const TEMPORARIAS = ['ci_sessions', 'login_attempts', 'api_refresh_tokens', 'api_rate_limit', 'resets_de_senha'];

    public function testSeparaEstruturasSemPedirDadosTemporarios(): void
    {
        $db = new BackupBancoFalso(
            ['ci_sessions', 'p_ci_sessions', 'login_attempts', 'api_refresh_tokens', 'api_rate_limit', 'resets_de_senha', 'migrations'],
            'p_'
        );
        $util = new BackupUtilitarioFalso($db);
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
        // Estado original lido antes do SET; encerramento por último.
        self::assertStringStartsWith('SELECT @@session.transaction_isolation', $db->consultas[0]);
        self::assertStringStartsWith('SET TRANSACTION READ ONLY', $db->consultas[1]);
        self::assertStringStartsWith('START TRANSACTION WITH CONSISTENT SNAPSHOT', $db->consultas[2]);
        self::assertSame('ROLLBACK', $db->consultas[count($db->consultas) - 1]);
        self::assertTrue($db->db_debug);
    }

    public function testFalhaSeEstruturaFaltarAntesDeExportar(): void
    {
        $db = new BackupBancoFalso(['migrations']);
        $util = new BackupUtilitarioFalso($db);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Estrutura transitória incompleta.');
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertSame([], $util->chamadas);
        }
    }

    public function testAceitaShowCreateSemAspas(): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations']));
        $util = new BackupUtilitarioFalso($db, identificadoresComAspas: false);
        self::assertStringContainsString('CREATE TABLE ci_sessions (', backupSqlSemDadosTemporarios($db, $util));
    }

    public function testRecusaTransacaoDoChamadorRegistradaNoCodeIgniter(): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations']), transacaoAtiva: true);
        $util = new BackupUtilitarioFalso($db);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Transação ativa impede snapshot consistente.');
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertSame([], $db->consultas, 'Nada pode ser executado antes da recusa.');
            self::assertTrue($db->db_debug);
        }
    }

    public function testRecusaTransacaoAbertaForaDoContadorCodeIgniter(): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations']));
        // MySQL recusa SET TRANSACTION dentro de transação já aberta (erro 1568).
        $db->falhas = ['SET TRANSACTION' => false];
        $db->erro = ['code' => 1568, 'message' => "Transaction characteristics can't be changed while a transaction is in progress"];
        $util = new BackupUtilitarioFalso($db);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Transação aberta impede snapshot consistente.');
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertSame([], $util->chamadas, 'Sem snapshot não há exportação.');
            self::assertTrue($db->db_debug);
        }
    }

    public function testRestauraCaracteristicasOriginaisQuandoStartFalha(): void
    {
        $db = new BackupBancoFalso(['migrations']);
        $db->caracteristicas = ['isolamento' => 'SERIALIZABLE', 'somente_leitura' => '1'];
        $db->falhas = ['START TRANSACTION' => false];
        $util = new BackupUtilitarioFalso($db);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Não foi possível iniciar snapshot consistente.');
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertSame([
                'SET TRANSACTION READ ONLY, ISOLATION LEVEL REPEATABLE READ',
                'START TRANSACTION WITH CONSISTENT SNAPSHOT',
                'SET TRANSACTION READ ONLY, ISOLATION LEVEL SERIALIZABLE',
            ], array_slice($db->consultas, 1));
            self::assertSame([], $util->chamadas);
            self::assertTrue($db->db_debug);
        }
    }

    public function testRecusaLimpezaFalhaAposStart(): void
    {
        $db = new BackupBancoFalso(['migrations']);
        $db->lancar = ['START TRANSACTION' => new RuntimeException('START falhou')];
        $db->falhas = ['SET TRANSACTION READ WRITE, ISOLATION LEVEL REPEATABLE READ' => false];
        $util = new BackupUtilitarioFalso($db);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Não foi possível restaurar as características da próxima transação.');
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertSame([], $util->chamadas);
            self::assertNotContains('ROLLBACK', $db->consultas);
            self::assertTrue($db->db_debug);
        }
    }

    public function testNaoDevolveSqlQuandoRollbackFalha(): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations']));
        $db->falhas = ['ROLLBACK' => false];
        $util = new BackupUtilitarioFalso($db);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Não foi possível encerrar o snapshot consistente.');
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertTrue($db->db_debug, 'db_debug é restaurado mesmo na falha de limpeza.');
        }
    }

    public function testRestauraDbDebugQuandoRollbackLanca(): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations']));
        $db->lancar = ['ROLLBACK' => new RuntimeException('conexão caiu no rollback')];
        $util = new BackupUtilitarioFalso($db);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Não foi possível encerrar o snapshot consistente.');
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertTrue($db->db_debug);
            self::assertSame('ROLLBACK', $db->consultas[count($db->consultas) - 1]);
        }
    }

    public function testRecusaRespostaInvalidaAoValidarMotores(): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations']));
        $db->falhas = ['SHOW TABLE STATUS' => ['migrations']];
        $util = new BackupUtilitarioFalso($db);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Resposta inválida ao validar motores das tabelas.');
        backupSqlSemDadosTemporarios($db, $util);
    }

    public function testRecusaTabelaPersistenteForaDoInnoDB(): void
    {
        $db = new BackupBancoFalso(
            array_merge(self::TEMPORARIAS, ['migrations', 'legado']),
            motores: ['legado' => 'MyISAM']
        );
        $util = new BackupUtilitarioFalso($db);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Tabela persistente sem suporte a snapshot consistente.');
        backupSqlSemDadosTemporarios($db, $util);
    }

    public function testRecusaDdlOmitidaDeTabelaPersistente(): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations', 'clientes']));
        $util = new BackupUtilitarioFalso($db);
        $util->omitir = ['migrations'];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Exportação de estrutura indisponível.');
        backupSqlSemDadosTemporarios($db, $util);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('vinculosInvalidos')]
    public function testRecusaVinculoInvalidoSemConsultarOuExportar(string $caso, string $mensagem): void
    {
        $db = new BackupBancoFalso(array_merge(self::TEMPORARIAS, ['migrations']));
        $outra = new BackupBancoFalso($db->tabelas);
        $exportador = new BackupUtilitarioFalso($db);
        $util = match ($caso) {
            'ausente' => new class($exportador) {
                public function __construct(private BackupUtilitarioFalso $exportador)
                {
                }

                public function backup(array $prefs): string
                {
                    return $this->exportador->backup($prefs);
                }
            },
            'não inicializado' => new class {
                protected object $db;
            },
            'nulo' => new class {
                protected ?object $db = null;
            },
            'inacessível' => new class($db) {
                public function __construct(private object $db)
                {
                }
            },
            'divergente' => new BackupUtilitarioFalso($outra),
        };

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($mensagem);
        try {
            backupSqlSemDadosTemporarios($db, $util);
        } finally {
            self::assertSame([], $db->consultas);
            self::assertSame(0, $db->listagens);
            self::assertSame([], $outra->consultas);
            self::assertSame(0, $outra->listagens);
            self::assertSame([], $exportador->chamadas);
            if ($util instanceof BackupUtilitarioFalso) {
                self::assertSame([], $util->chamadas);
            }
            self::assertTrue($db->db_debug);
        }
    }

    public static function vinculosInvalidos(): iterable
    {
        yield 'ausente' => ['ausente', 'Utilitário de backup sem conexão identificável.'];
        foreach (['não inicializado', 'nulo', 'inacessível'] as $caso) {
            yield $caso => [$caso, 'Conexão do utilitário de backup indisponível.'];
        }
        yield 'divergente' => ['divergente', 'Utilitário de backup usa conexão distinta do snapshot.'];
    }

    public static function nomes(): array
    {
        return self::TEMPORARIAS;
    }
}
