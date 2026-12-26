<?php

/**
 * Lançamento do MapOS 5 Personalizado: prepara a versão e confere as igualdades depois da implantação.
 *
 * Uso (na raiz do repositório, ou de `app/` em produção para `conferir`):
 *   php scripts/release/release.php preparar <N> [--raiz DIR]
 *       Grava a versão `<base oficial>.<N>` em application/config/versao_personalizada.php e abre a entrada
 *       "em preparação" no CHANGELOG-PERSONALIZADO.md. N precisa ser o próximo número (ou 1, se a base mudou).
 *   php scripts/release/release.php fechar AAAA-MM-DD [--raiz DIR]
 *       Troca "em preparação" pela data do lançamento no título da entrada atual (rodar no PR, antes do merge).
 *   php scripts/release/release.php conferir --tag vX.Y.Z.N --tag-sha SHA --sha SHA --codigo codigo.txt --release release-git.txt [--raiz DIR]
 *       Confere: versão instalada = tag (sem o "v") = título do changelog; e SHA implantado = commit da tag
 *       (já desreferenciado: `git rev-parse vX^{commit}`) = codigo.txt = release-git.txt. Sai com 1 se algo diverge.
 *   php scripts/release/release.php manifesto --tag … --sha … --migration … --backup-antes … --backup-depois …
 *       --data … --indisponibilidade … --houve-migration 0|1 --verificacao TEXTO [--verificacao TEXTO]... [--raiz DIR]
 *       Imprime o manifesto pós-implantação (Markdown). O SHA do lançamento vive aqui, nunca no changelog.
 *
 * Não usa Git nem rede; não escreve nada fora de `preparar`.
 */

const RELEASE_FORMATO_VERSAO = '/^(\d+\.\d+\.\d+)\.(\d+)$/';
const RELEASE_SHA = '/^[0-9a-f]{40}$/';

function releaseLerBase(string $raiz): string
{
    $c = (string) @file_get_contents($raiz . '/application/config/config.php');
    if (preg_match("/\\\$config\\['app_version'\\]\\s*=\\s*'([^']*)'/", $c, $m) !== 1) {
        throw new RuntimeException('app_version não encontrado em application/config/config.php.');
    }
    if (preg_match('/^\d+\.\d+\.\d+$/', $m[1]) !== 1) {
        throw new RuntimeException("app_version ('{$m[1]}') não é uma versão oficial no formato X.Y.Z; corrija antes de preparar um lançamento.");
    }

    return $m[1];
}

function releaseLerVersao(string $raiz): string
{
    $c = (string) @file_get_contents($raiz . '/application/config/versao_personalizada.php');
    if (preg_match("/\\\$config\\['app_versao_personalizada'\\]\\s*=\\s*'([^']*)'/", $c, $m) !== 1) {
        throw new RuntimeException('app_versao_personalizada não encontrada em application/config/versao_personalizada.php.');
    }

    return $m[1];
}

/** @return array{0:string,1:int}|null [base, N] */
function releaseDecompor(string $versao): ?array
{
    return preg_match(RELEASE_FORMATO_VERSAO, $versao, $m) === 1 ? [$m[1], (int) $m[2]] : null;
}

function releaseTituloChangelog(string $raiz): ?string
{
    $c = (string) @file_get_contents($raiz . '/CHANGELOG-PERSONALIZADO.md');

    return preg_match('/^## \[(\d+\.\d+\.\d+\.\d+)\]/m', $c, $m) === 1 ? $m[1] : null;
}

function releaseSecaoChangelog(string $raiz, string $versao): ?string
{
    $c = (string) @file_get_contents($raiz . '/CHANGELOG-PERSONALIZADO.md');
    $ini = strpos($c, '## [' . $versao . ']');
    if ($ini === false) {
        return null;
    }
    $fim = strpos($c, "\n## ", $ini + 1);

    return $fim === false ? substr($c, $ini) : substr($c, $ini, $fim - $ini);
}

function releasePreparar(string $raiz, int $n): string
{
    $base = releaseLerBase($raiz);
    $versaoAtual = releaseLerVersao($raiz);
    $atual = releaseDecompor($versaoAtual);
    if ($atual === null) {
        throw new RuntimeException("A versão personalizada atual ('{$versaoAtual}') não está no formato <X.Y.Z>.<N>; corrija à mão antes de preparar (nada foi gravado).");
    }
    if ($n < 1) {
        throw new RuntimeException('N precisa ser 1 ou maior.');
    }
    // Nota: o contador parte do ARQUIVO CANDIDATO; a última release realmente implantada é conferida pelo `conferir` e pela tag.
    $esperado = $atual[0] === $base ? $atual[1] + 1 : 1;
    if ($n !== $esperado) {
        throw new RuntimeException("N deve ser {$esperado} (a base oficial é {$base} e a versão atual é " . releaseLerVersao($raiz) . ').');
    }
    $nova = $base . '.' . $n;
    $changelog = (string) file_get_contents($raiz . '/CHANGELOG-PERSONALIZADO.md');
    if (str_contains($changelog, '## [' . $nova . ']')) {
        throw new RuntimeException("O changelog já tem a entrada {$nova}.");
    }
    if (! str_contains($changelog, "## [Não lançado]\n")) {
        throw new RuntimeException('O changelog precisa ter a seção "## [Não lançado]".');
    }
    $arquivo = $raiz . '/application/config/versao_personalizada.php';
    $php = (string) file_get_contents($arquivo);
    $novoPhp = preg_replace("/(\\\$config\\['app_versao_personalizada'\\]\\s*=\\s*)'[^']*';/", "\$1'" . $nova . "';", $php, 1, $trocas);
    if ($trocas !== 1) {
        throw new RuntimeException('Não foi possível gravar a nova versão.');
    }
    $entrada = "## [Não lançado]\n\n## [{$nova}] - em preparação\n\nTag de lançamento prevista: `v{$nova}`.\n\n### Adicionado\n- (descreva aqui o que entra neste lançamento)\n";
    $novoChangelog = str_replace("## [Não lançado]\n", $entrada, $changelog);
    $arquivoChangelog = $raiz . '/CHANGELOG-PERSONALIZADO.md';
    $reparar = static function () use ($arquivo, $php, $arquivoChangelog, $changelog): string {
        // O reparo também é verificado: se não conseguir restaurar, a mensagem diz que o estado está parcial.
        // Só restaura o que realmente difere do original (um arquivo que a gravação nem chegou a tocar fica como está).
        $restaurar = static function (string $caminho, string $original): bool {
            if ((string) @file_get_contents($caminho) === $original) {
                return true;
            }

            return @file_put_contents($caminho, $original) === strlen($original) && (string) @file_get_contents($caminho) === $original;
        };
        $ok1 = $restaurar($arquivo, $php);
        $ok2 = $restaurar($arquivoChangelog, $changelog);

        return ($ok1 && $ok2) ? 'a versão e o changelog foram restaurados ao estado anterior e conferidos'
            : 'ATENÇÃO: o reparo falhou; CONFIRA à mão application/config/versao_personalizada.php e CHANGELOG-PERSONALIZADO.md (estado possivelmente parcial)';
    };
    if (@file_put_contents($arquivo, $novoPhp) !== strlen($novoPhp)) {
        throw new RuntimeException('Não foi possível gravar a nova versão; ' . $reparar() . '.');
    }
    if (@file_put_contents($arquivoChangelog, $novoChangelog) !== strlen($novoChangelog)) {
        throw new RuntimeException('Não foi possível gravar o changelog; ' . $reparar() . '.');
    }
    if (releaseLerVersao($raiz) !== $nova || releaseTituloChangelog($raiz) !== $nova) {
        throw new RuntimeException('A leitura de confirmação não bate com o que foi gravado; ' . $reparar() . '.');
    }

    return $nova;
}

/** Fecha a entrada em preparação do changelog com a data do lançamento (AAAA-MM-DD). Roda no PR da implantação, antes do merge. */
function releaseFechar(string $raiz, string $data): string
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
    if ($d === false || $d->format('Y-m-d') !== $data) {
        throw new RuntimeException("Data inválida ('{$data}'): use AAAA-MM-DD.");
    }
    $versao = releaseLerVersao($raiz);
    if (releaseDecompor($versao) === null) {
        throw new RuntimeException("A versão personalizada ('{$versao}') é inválida.");
    }
    $arquivo = $raiz . '/CHANGELOG-PERSONALIZADO.md';
    $c = (string) file_get_contents($arquivo);
    $antigo = "## [{$versao}] - em preparação";
    if (substr_count($c, $antigo) !== 1) {
        throw new RuntimeException("A entrada '{$antigo}' precisa existir exatamente uma vez (já foi fechada?).");
    }
    $novo = str_replace($antigo, "## [{$versao}] - {$data}", $c);
    if (@file_put_contents($arquivo, $novo) !== strlen($novo) || ! str_contains((string) file_get_contents($arquivo), "## [{$versao}] - {$data}")) {
        $restaurado = (string) file_get_contents($arquivo) === $c || (@file_put_contents($arquivo, $c) === strlen($c) && (string) file_get_contents($arquivo) === $c);

        throw new RuntimeException('Não foi possível gravar o changelog; ' . ($restaurado ? 'o conteúdo anterior foi restaurado e conferido.' : 'ATENÇÃO: o reparo falhou; CONFIRA CHANGELOG-PERSONALIZADO.md à mão.'));
    }

    return "{$versao} - {$data}";
}

/**
 * @param array{raiz:string,tag:string,tag_sha:string,sha:string,codigo:string,release:string} $p
 *
 * @return array{0:bool,1:list<string>}
 */
function releaseConferir(array $p): array
{
    $linhas = [];
    $ok = true;
    $reg = static function (bool $bom, string $texto) use (&$linhas, &$ok): void {
        $linhas[] = ($bom ? 'OK    ' : 'FALHA ') . $texto;
        $ok = $ok && $bom;
    };
    $versao = releaseLerVersao($p['raiz']);
    $base = releaseLerBase($p['raiz']);
    $dec = releaseDecompor($versao);
    $reg($dec !== null, "formato da versão instalada ({$versao}) é <base>.<N>");
    $reg($dec !== null && $dec[0] === $base, "a base da versão ({$versao}) é a versão oficial de origem ({$base})");
    $tagVersao = str_starts_with($p['tag'], 'v') ? substr($p['tag'], 1) : '(tag sem o prefixo v)';
    $reg($tagVersao === $versao, "versão instalada ({$versao}) = tag de lançamento sem o v ({$tagVersao})");
    $titulo = releaseTituloChangelog($p['raiz']);
    $reg($titulo === $versao, 'versão instalada (' . $versao . ') = título mais recente do changelog (' . ($titulo ?? 'ausente') . ')');
    $secao = $titulo !== null ? releaseSecaoChangelog($p['raiz'], $titulo) : null;
    $reg($secao !== null && preg_match('/^## \[' . preg_quote((string) $titulo, '/') . '\] - \d{4}-\d{2}-\d{2}\s*$/m', $secao) === 1, 'a entrada do changelog tem a data do lançamento (não está "em preparação")');
    $reg($secao !== null && preg_match('/\b[0-9a-f]{40}\b/', $secao) !== 1, 'a entrada do changelog não contém SHA (sem autorreferência)');

    $codigo = trim((string) @file_get_contents($p['codigo']));
    $release = trim((string) @file_get_contents($p['release']));
    foreach (['SHA implantado' => $p['sha'], 'SHA do commit da tag (desreferenciado)' => $p['tag_sha'], 'codigo.txt' => $codigo, 'release-git.txt' => $release] as $nome => $valor) {
        $reg(preg_match(RELEASE_SHA, $valor) === 1, "{$nome} é um SHA completo de 40 caracteres");
    }
    $reg($p['sha'] === $p['tag_sha'], 'SHA implantado = commit apontado pela tag de lançamento');
    $reg($p['sha'] === $codigo, 'SHA implantado = codigo.txt');
    $reg($p['sha'] === $release, 'SHA implantado = release-git.txt');

    return [$ok, $linhas];
}

/** @param array<string,mixed> $p */
function releaseManifesto(array $p): string
{
    $versao = releaseLerVersao($p['raiz']);
    $base = releaseLerBase($p['raiz']);
    if (releaseDecompor($versao) === null) {
        throw new RuntimeException("A versão personalizada ('{$versao}') é inválida.");
    }
    if (preg_match(RELEASE_SHA, (string) ($p['sha'] ?? '')) !== 1) {
        throw new RuntimeException('--sha precisa ser um SHA completo de 40 caracteres.');
    }
    if (($p['tag'] ?? '') !== 'v' . $versao) {
        throw new RuntimeException("--tag precisa ser v{$versao} (a versão instalada).");
    }
    if (preg_match('/^\d{14}$/', (string) ($p['migration'] ?? '')) !== 1) {
        throw new RuntimeException('--migration precisa ser um timestamp de 14 dígitos.');
    }
    foreach (['data', 'indisponibilidade', 'backup_antes', 'backup_depois'] as $k) {
        if (trim((string) ($p[$k] ?? '')) === '') {
            throw new RuntimeException('--' . str_replace('_', '-', $k) . ' não pode ficar vazio.');
        }
    }
    $verificacoes = array_values(array_filter(array_map('trim', $p['verificacoes'] ?? []), static fn ($v) => $v !== ''));
    if ($verificacoes === [] || count($verificacoes) !== count($p['verificacoes'] ?? [])) {
        throw new RuntimeException('Informe ao menos uma --verificacao e nenhuma em branco.');
    }
    if (! in_array((string) ($p['houve_migration'] ?? ''), ['0', '1'], true)) {
        throw new RuntimeException('--houve-migration precisa ser 0 ou 1.');
    }
    $migrou = (string) $p['houve_migration'] === '1';
    $out = "# Manifesto de implantação — MapOS 5 Personalizado {$versao}\n\n";
    $out .= "| Campo | Valor |\n|---|---|\n";
    $out .= "| Versão do Personalizado | `{$versao}` |\n| Base oficial de origem | Map-OS `{$base}` |\n";
    $out .= "| Tag de lançamento | `{$p['tag']}` |\n| SHA do código implantado | `{$p['sha']}` |\n";
    $out .= "| Migration final | `{$p['migration']}` |\n| Data | {$p['data']} |\n| Indisponibilidade medida | {$p['indisponibilidade']} |\n";
    $out .= "| Backup antes da janela | `{$p['backup_antes']}` |\n| Backup depois da janela | `{$p['backup_depois']}` |\n\n";
    $out .= "## Verificações\n";
    foreach ($verificacoes as $v) {
        $out .= "- {$v}\n";
    }
    $out .= "\n## Recuperação\n";
    $out .= $migrou
        ? "1. Esta implantação **alterou o schema** (migration {$p['migration']}): o rollback só de código vale apenas se o código anterior tolera o schema novo (migrations aditivas). Confirme isso antes; senão, a volta exige o pacote de backup anterior à janela.\n"
        : "1. Código: restaurar os arquivos do snapshot `app.pre-<sha-curto>` da janela (rollback só de código; esta implantação não alterou o schema) e conferir os hashes; não rodar `tools migrate` no código antigo.\n";
    $out .= "   Depois do primeiro uso real das funções novas, voltar só o código pode divergir dos dados: corrija para frente ou restaure código e banco do mesmo ponto, com autorização.\n";
    $out .= "2. Dados: pacote `{$p['backup_antes']}` (anterior à janela). Antes de qualquer restauração: `bash restaurar-v5.sh <pasta extraída> --so-verificar`.\n";
    $out .= "3. Nunca restaurar backup sobre lançamentos reais novos sem autorização expressa do proprietário.\n";

    return $out;
}

function releaseArgs(array $argv): array
{
    $args = ['verificacoes' => []];
    $pos = [];
    for ($i = 0; $i < count($argv); $i++) {
        if (str_starts_with($argv[$i], '--')) {
            $chave = str_replace('-', '_', substr($argv[$i], 2));
            $valor = $argv[++$i] ?? '';
            if ($chave === 'verificacao') {
                $args['verificacoes'][] = $valor;
            } else {
                $args[$chave] = $valor;
            }
        } else {
            $pos[] = $argv[$i];
        }
    }
    $args['_pos'] = $pos;

    return $args;
}

function releaseMain(array $argv): int
{
    $cmd = $argv[1] ?? '';
    $a = releaseArgs(array_slice($argv, 2));
    $a['raiz'] = realpath($a['raiz'] ?? getcwd()) ?: ($a['raiz'] ?? getcwd());
    try {
        if ($cmd === 'preparar') {
            $bruto = $a['_pos'][0] ?? '';
            if (preg_match('/^[1-9]\d{0,5}$/', $bruto) !== 1) {
                fwrite(STDERR, "N precisa ser um inteiro positivo (recebido: '{$bruto}').\n");

                return 2;
            }
            echo 'Versão preparada: ' . releasePreparar($a['raiz'], (int) $bruto) . "\n";

            return 0;
        }
        if ($cmd === 'fechar') {
            $bruto = $a['_pos'][0] ?? '';
            echo 'Changelog fechado: ' . releaseFechar($a['raiz'], $bruto) . "\n";

            return 0;
        }
        if ($cmd === 'conferir') {
            foreach (['tag', 'tag_sha', 'sha', 'codigo', 'release'] as $k) {
                if (! isset($a[$k])) {
                    fwrite(STDERR, "Falta --" . str_replace('_', '-', $k) . "\n");

                    return 2;
                }
            }
            [$ok, $linhas] = releaseConferir($a);
            echo implode("\n", $linhas), "\n", $ok ? "RESULTADO: lançamento conferido.\n" : "RESULTADO: DIVERGÊNCIA; não encerrar o lançamento.\n";

            return $ok ? 0 : 1;
        }
        if ($cmd === 'manifesto') {
            foreach (['tag', 'sha', 'migration', 'backup_antes', 'backup_depois', 'data', 'indisponibilidade', 'houve_migration'] as $k) {
                if (! isset($a[$k])) {
                    fwrite(STDERR, "Falta --" . str_replace('_', '-', $k) . "\n");

                    return 2;
                }
            }
            echo releaseManifesto($a);

            return 0;
        }
    } catch (RuntimeException $e) {
        fwrite(STDERR, 'ERRO: ' . $e->getMessage() . "\n");

        return 1;
    }
    fwrite(STDERR, "Uso: release.php preparar <N> | conferir --tag … | manifesto --tag …\n");

    return 2;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    exit(releaseMain($argv));
}
