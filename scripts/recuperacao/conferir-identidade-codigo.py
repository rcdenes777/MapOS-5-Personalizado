#!/usr/bin/env python3
"""Identidade do código nos backups do MapOS 5 Personalizado.

Antes, a restauração só testava se `codigo.txt` EXISTIA. Esta ferramenta liga três coisas:
  1. o código (árvore de `app/`, por impressão digital),
  2. os marcadores (`codigo.txt` e `release-git.txt`, SHA completo do commit),
  3. o manifesto do pacote (`MANIFESTO-CODIGO.txt`, coberto pelo `SHA256SUMS`).

Modos
  gerar <app> <release-git.txt> <codigo.txt>
      Imprime o conteúdo de MANIFESTO-CODIGO.txt (usado pelo backup-v5.sh).
  versao-banco <banco.sql>
      Imprime a versão gravada na tabela migrations do dump (saída 1 se não reconhecer).
  verificar <diretorio-do-backup-extraido> [--app <app>] [--codigo <codigo.txt>] [--release <release-git.txt>]
            [--aceitar-codigo-diferente] [--exigir-itens-restauro]
      Confere um pacote JÁ EXTRAÍDO (nunca toca a produção).

Compatibilidade: pacotes históricos não têm MANIFESTO-CODIGO.txt. Eles são aceitos em modo
"histórico" (aviso explícito, identidade NÃO verificável), nunca bloqueados por isso.

Códigos de saída: 0 ok (ou histórico com aviso) | 1 inconsistência | 2 uso | 3 código em uso difere do backup.
Somente leitura: não escreve em nenhum diretório passado como argumento.
"""
import hashlib
import io
import re
import sys
import tarfile
from pathlib import Path

FORMATO = '1'
NOME_MANIFESTO = 'MANIFESTO-CODIGO.txt'
SHA40 = re.compile(r'^[0-9a-f]{40}$')
# O que NÃO faz parte da identidade do código: segredo, cache, logs e dados privados.
EXCLUIR = ('application/.env', 'application/cache/', 'application/logs/', 'application/storage/')


def incluir(rel):
    return not any(rel == e.rstrip('/') or rel.startswith(e) for e in EXCLUIR)


def sha_arquivo(fh):
    h = hashlib.sha256()
    for bloco in iter(lambda: fh.read(1 << 20), b''):
        h.update(bloco)
    return h.hexdigest()


def arvore_de_diretorio(app):
    base = Path(app)
    itens = {}
    for p in base.rglob('*'):
        if p.is_symlink() or not p.is_file():
            continue
        rel = p.relative_to(base).as_posix()
        if incluir(rel):
            with p.open('rb') as fh:
                itens[rel] = sha_arquivo(fh)
    return itens


def arvore_de_tar(caminho):
    itens = {}
    with tarfile.open(caminho) as tf:
        for m in tf:
            if not m.isreg():
                continue
            nome = m.name
            if nome.startswith('./'):
                nome = nome[2:]
            if not nome.startswith('app/'):
                continue
            rel = nome[4:]
            if incluir(rel):
                itens[rel] = sha_arquivo(tf.extractfile(m))
    return itens


def impressao(itens):
    h = hashlib.sha256()
    for rel in sorted(itens):
        h.update(rel.encode('utf-8') + b'\0' + itens[rel].encode() + b'\n')
    return h.hexdigest()


def migration_maxima(rels):
    nums = [int(m.group(1)) for r in rels for m in [re.match(r'application/database/migrations/(\d{14})_.*\.php$', r)] if m]
    return max(nums) if nums else 0


def checksums(d):
    """Recalcula o SHA-256 de cada arquivo listado no SHA256SUMS. Retorna (listados:set, erros:list)."""
    listados, erros = set(), []
    sums = Path(d) / 'SHA256SUMS'
    for linha in sums.read_text(encoding='utf-8').splitlines():
        mm = re.match(r'^([0-9a-f]{64})  (.+)$', linha)
        if not mm:
            continue
        esperado, nome = mm.group(1), mm.group(2)
        listados.add(nome)
        alvo = (Path(d) / nome)
        if '..' in Path(nome).parts or not alvo.is_file():
            erros.append(f'{nome} listado no SHA256SUMS não existe no pacote')
            continue
        with alvo.open('rb') as fh:
            if sha_arquivo(fh) != esperado:
                erros.append(f'o SHA-256 de {nome} não confere com o SHA256SUMS')
    return listados, erros


def ler_sha(caminho):
    texto = Path(caminho).read_text(encoding='utf-8').strip()
    return texto


def ler_manifesto(caminho):
    dados = {}
    for linha in Path(caminho).read_text(encoding='utf-8').splitlines():
        if '=' in linha and not linha.startswith('#'):
            k, v = linha.split('=', 1)
            dados[k.strip()] = v.strip()
    return dados


def versao_no_dump(dump):
    """Versão gravada na tabela `migrations` do banco.sql.

    Exige UM único INSERT na tabela, com UMA única tupla contendo UM inteiro. Zero ocorrências, vários
    INSERTs, várias tuplas no mesmo INSERT ou valor não inteiro = não reconhecida (None).
    """
    texto = Path(dump).read_text(encoding='utf-8', errors='replace')
    inserts = re.findall(r"INSERT INTO `migrations`(?:\s*\([^)]*\))?\s+VALUES\s*(.*?);", texto, flags=re.DOTALL | re.IGNORECASE)
    if len(inserts) != 1:
        return None
    # A cláusula INTEIRA depois de VALUES precisa ser exatamente uma tupla "(<inteiro>)" ou "('<inteiro>')", com aspas
    # pareadas e nada mais (nem segunda tupla, nem texto sobrando).
    m = re.fullmatch(r"\s*\(\s*(?:(\d+)|'(\d+)'|\"(\d+)\")\s*\)\s*", inserts[0])
    if m is None:
        return None
    return int(next(g for g in m.groups() if g is not None))


def normalizar_dump(texto):
    """Linhas de um dump para comparação de recuperação.

    - descarta comentários (`--`), linhas vazias e as linhas de INSERT de `ci_sessions` (sessões são encerradas na troca);
    - aceita UMA única reescrita conhecida do MySQL 8.4 na reimportação, e só em **linhas de definição de coluna dentro de um
      CREATE TABLE** (duas colunas de espaço, o nome da coluna entre crases e o tipo, até `CHARACTER SET utf8mb4 COLLATE x`): `COLLATE x` vira `CHARACTER SET utf8mb4 COLLATE x`.
      Qualquer outra linha, em especial todo INSERT (dados), é comparada BRUTA.
    """
    saida = []
    dentro = False
    for linha in texto.splitlines():
        if not linha or linha.startswith('--') or linha.startswith('INSERT INTO `ci_sessions` VALUES '):
            continue
        if linha.startswith('CREATE TABLE '):
            dentro = True
        elif linha.startswith(') ENGINE='):
            dentro = False
        elif dentro and re.match(r'^  `[^`]+` ', linha):
            linha = linha.replace(' CHARACTER SET utf8mb4 COLLATE ', ' COLLATE ')
        saida.append(linha)
    return saida


def cmd_gerar(app, release, codigo):
    rel_sha, cod_sha = ler_sha(release), ler_sha(codigo)
    itens = arvore_de_diretorio(app)
    cfg = Path(app, 'application/config/config.php')
    versao_app = ''
    if cfg.is_file():
        m = re.search(r"\$config\['app_version'\]\s*=\s*'([^']*)'", cfg.read_text(encoding='utf-8', errors='replace'))
        versao_app = m.group(1) if m else ''
    pers = ''
    pf = Path(app, 'application/config/versao_personalizada.php')
    if pf.is_file():
        m = re.search(r"'app_versao_personalizada'\]\s*=\s*'([^']*)'", pf.read_text(encoding='utf-8', errors='replace'))
        pers = m.group(1) if m else ''
    print(f'formato={FORMATO}')
    print(f'release_git={rel_sha}')
    print(f'codigo_txt={cod_sha}')
    print(f'app_arvore_sha256={impressao(itens)}')
    print(f'app_arquivos={len(itens)}')
    print(f'migration_maxima_no_codigo={migration_maxima(itens)}')
    print(f'app_version={versao_app}')
    print(f'app_versao_personalizada={pers}')
    return 0


def cmd_verificar(argv):
    args = {'app': None, 'codigo': None, 'release': None, 'aceitar': False, 'restauro': False}
    pos = []
    i = 0
    while i < len(argv):
        a = argv[i]
        if a == '--app':
            args['app'] = argv[i + 1]; i += 2
        elif a == '--codigo':
            args['codigo'] = argv[i + 1]; i += 2
        elif a == '--release':
            args['release'] = argv[i + 1]; i += 2
        elif a == '--aceitar-codigo-diferente':
            args['aceitar'] = True; i += 1
        elif a == '--exigir-itens-restauro':
            args['restauro'] = True; i += 1
        else:
            pos.append(a); i += 1
    if len(pos) != 1:
        print(__doc__, file=sys.stderr)
        return 2
    d = Path(pos[0])
    erros, avisos = [], []

    marcador = d / 'config' / 'release-git.txt'
    if not marcador.is_file():
        erros.append('config/release-git.txt ausente no pacote')
        marcador_sha = None
    else:
        marcador_sha = ler_sha(marcador)
        if not SHA40.match(marcador_sha):
            avisos.append(f'marcador interno não é um SHA completo de 40 caracteres: {marcador_sha[:12]!r}')

    # Marcadores do código em uso: precisam ser SHA completos e concordar entre si.
    if args['codigo'] and args['release']:
        cod, rel = ler_sha(args['codigo']), ler_sha(args['release'])
        for nome, valor in (('codigo.txt', cod), ('release-git.txt', rel)):
            if not SHA40.match(valor):
                erros.append(f'{nome} do código em uso não contém um SHA completo de 40 caracteres')
        if cod != rel:
            erros.append(f'codigo.txt ({cod[:8]}) difere de release-git.txt ({rel[:8]}) no código em uso')

    manifesto = d / NOME_MANIFESTO
    historico = not manifesto.is_file()
    estado = {}
    if historico and (d / 'SHA256SUMS').is_file():
        listados_h, erros_sum = checksums(d)
        erros.extend(erros_sum)
        if args['restauro']:
            for obrigatorio in ('banco.sql', 'arquivos.tar'):
                if obrigatorio not in listados_h:
                    erros.append(f'{obrigatorio} é consumido pela restauração e não está coberto pelo SHA256SUMS')
    elif historico and args['restauro']:
        erros.append('SHA256SUMS ausente: a restauração exige os itens verificados')
    if historico:
        print(f'IDENTIDADE=historico-nao-verificavel (pacote sem {NOME_MANIFESTO}); marcador interno={marcador_sha[:8] if marcador_sha else "?"}')
        avisos.append('pacote histórico: a identidade do código não pode ser comprovada contra um manifesto; '
                      'o marcador interno é informativo e pode estar desatualizado')
    else:
        m = ler_manifesto(manifesto)
        estado = m
        if m.get('formato') != FORMATO:
            erros.append(f'formato de manifesto desconhecido: {m.get("formato")!r}')
        sums = d / 'SHA256SUMS'
        if not sums.is_file():
            erros.append('SHA256SUMS ausente em um pacote com manifesto de identidade')
        else:
            listados, erros_sum = checksums(d)
            erros.extend(erros_sum)
            for obrigatorio in (NOME_MANIFESTO, 'app.tar', 'arquivos.tar', 'banco.sql', 'config/release-git.txt'):
                if obrigatorio not in listados:
                    erros.append(f'{obrigatorio} não está coberto pelo SHA256SUMS')
        if marcador_sha is not None and m.get('release_git') != marcador_sha:
            erros.append(f'release_git do manifesto ({m.get("release_git", "")[:8]}) difere de config/release-git.txt ({marcador_sha[:8]})')
        if m.get('release_git') != m.get('codigo_txt'):
            erros.append('release_git e codigo_txt do manifesto divergem')
        app_tar = d / 'app.tar'
        if not app_tar.is_file():
            erros.append('app.tar ausente')
        else:
            itens = arvore_de_tar(app_tar)
            if impressao(itens) != m.get('app_arvore_sha256'):
                erros.append('a árvore de app.tar não corresponde à impressão digital do manifesto')
            if str(len(itens)) != m.get('app_arquivos'):
                erros.append('quantidade de arquivos de app.tar difere do manifesto')
            mig = migration_maxima(itens)
            if str(mig) != m.get('migration_maxima_no_codigo'):
                erros.append('migration mais nova de app.tar difere do manifesto')
            dump = d / 'banco.sql'
            ver = versao_no_dump(dump) if dump.is_file() else None
            if mig == 0 or m.get('migration_maxima_no_codigo', '0') in ('', '0'):
                erros.append('o manifesto/app.tar não informa a migration mais nova do código')
            if ver is None:
                erros.append('não foi possível reconhecer a versão de migrations no banco.sql de um pacote com manifesto')
            elif ver > mig:
                erros.append(f'o banco do pacote está na migration {ver}, mais nova que o código do próprio pacote ({mig})')
        if not erros:
            print(f'IDENTIDADE=verificada release_git={m.get("release_git", "")[:8]} versao={m.get("app_versao_personalizada") or m.get("app_version")}')

    # Marcadores vivos contra o manifesto: dois marcadores iguais entre si podem estar ambos desatualizados.
    if not historico and (args['codigo'] or args['release']):
        for rotulo, caminho in (('codigo.txt', args['codigo']), ('release-git.txt', args['release'])):
            if caminho and Path(caminho).is_file():
                vivo = ler_sha(caminho)
                if SHA40.match(vivo) and vivo != estado.get('release_git'):
                    mesma_arvore = bool(args['app']) and impressao(arvore_de_diretorio(args['app'])) == estado.get('app_arvore_sha256')
                    if mesma_arvore:
                        erros.append(f'{rotulo} do código em uso ({vivo[:8]}) não corresponde ao SHA do manifesto ({estado.get("release_git", "")[:8]}) '
                                     'embora a árvore de código seja igual: marcador desatualizado')
                    else:
                        avisos.append(f'{rotulo} do código em uso ({vivo[:8]}) difere do SHA do backup ({estado.get("release_git", "")[:8]})')

    # Código EM USO (o que vai rodar depois de restaurar o banco).
    saida = 0
    if args['app']:
        em_uso = arvore_de_diretorio(args['app'])
        mig_uso = migration_maxima(em_uso)
        dump = d / 'banco.sql'
        ver = versao_no_dump(dump) if dump.is_file() else None
        if ver is not None and ver > mig_uso:
            erros.append(f'o banco do backup está na migration {ver}, mais nova que o código em uso ({mig_uso}): '
                         'restaurar quebraria o sistema')
        if not historico:
            if impressao(em_uso) == estado.get('app_arvore_sha256'):
                print('CODIGO_EM_USO=igual ao do backup')
            else:
                msg = ('o código em uso DIFERE do código do backup '
                       f'(marcador do backup {estado.get("release_git", "")[:8]}; '
                       f'migration do código em uso {mig_uso}, do backup {estado.get("migration_maxima_no_codigo")})')
                if args['aceitar']:
                    avisos.append(msg + ' [aceito explicitamente]')
                else:
                    print('CODIGO_EM_USO=diferente')
                    erros_codigo = msg
                    saida = 3
                    avisos.append(erros_codigo + ': use --aceitar-codigo-diferente só se for intencional')
        else:
            avisos.append('código em uso não pode ser comparado a um pacote histórico')

    for a in avisos:
        print('AVISO:', a)
    for e in erros:
        print('ERRO:', e)
    if erros:
        return 1
    return saida


def main(argv):
    if len(argv) < 2:
        print(__doc__, file=sys.stderr)
        return 2
    if argv[1] == 'gerar' and len(argv) == 5:
        return cmd_gerar(argv[2], argv[3], argv[4])
    if argv[1] == 'verificar':
        return cmd_verificar(argv[2:])
    if argv[1] == 'versao-banco' and len(argv) == 3:
        v = versao_no_dump(argv[2])
        print('' if v is None else v)
        return 0 if v is not None else 1
    print(__doc__, file=sys.stderr)
    return 2


if __name__ == '__main__':
    sys.exit(main(sys.argv))
