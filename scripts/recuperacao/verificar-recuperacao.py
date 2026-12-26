#!/usr/bin/env python3
"""Verifica um ambiente recuperado por recuperar-total.sh (somente o ambiente isolado informado; nunca a produção).

  python3 verificar-recuperacao.py --ambiente <pasta> --projeto <projeto compose> --porta-painel N --porta-publico N
                                   --pacote-extraido <pasta .pacote> [--relatorio arquivo.md]

Confere: identidade do código e versão exibida, banco (dump idêntico ao do pacote, migrations, tabelas de negócio),
arquivos (SHA-256 de cada arquivo do arquivos.tar), anexos (registros x arquivos físicos x agrupamentos), usuários e
permissões, login e navegação por HTTP e operações reais (gerar link público) -- estas últimas só no ambiente isolado.
Altera no ambiente isolado: define uma senha TEMPORÁRIA aleatória para o usuário 1 (para o login) e gera um link público.
"""
import argparse
import hashlib
import http.cookiejar
import json
import re
import secrets
import subprocess
import sys
import tarfile
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ap = argparse.ArgumentParser()
ap.add_argument('--ambiente', required=True)
ap.add_argument('--projeto', required=True)
ap.add_argument('--porta-painel', required=True)
ap.add_argument('--porta-publico', required=True)
ap.add_argument('--pacote-extraido', required=True)
ap.add_argument('--relatorio')
ap.add_argument('--fotografia', help='fotografia-DEPOIS.txt de uma implantação, para comparar contagens e hashes (opcional)')
a = ap.parse_args()
AMB, PAC = Path(a.ambiente).resolve(), Path(a.pacote_extraido).resolve()
if a.projeto == 'mapos-v5-trabalho':
    sys.exit('Recusado: este verificador não roda contra o projeto de produção.')
# Este verificador ALTERA o ambiente que verifica (senha temporária do usuário 1, link público, migrate): só roda contra um ambiente
# criado por `recuperar-total.sh --isolado`, que grava ISOLADO.txt. Nunca contra produção nem contra uma recuperação real.
marca = AMB / 'ISOLADO.txt'
if not marca.is_file() or (AMB / 'KIT-OPERACIONAL.txt').exists():
    sys.exit('Recusado: o ambiente não tem ISOLADO.txt (ou é uma recuperação real). Este verificador só roda em ambiente isolado.')
info = dict(l.split('=', 1) for l in marca.read_text().splitlines() if '=' in l)
if info.get('projeto') != a.projeto or info.get('destino') != str(AMB) or info.get('porta_painel') != a.porta_painel or info.get('porta_publico') != a.porta_publico:
    sys.exit('Recusado: projeto, destino ou portas não conferem com o ISOLADO.txt.')
if a.porta_painel in ('8100', '8110') or a.porta_publico in ('8100', '8110'):
    sys.exit('Recusado: portas de produção.')
_iso = subprocess.run([sys.executable, str(Path(__file__).parent / 'isolamento.py'), 'posterior', str(AMB), a.projeto, a.porta_painel, a.porta_publico, '3', 'isolado'], capture_output=True, text=True)
if _iso.returncode != 0:
    sys.exit('Recusado: o estado efetivo do ambiente não é o do ensaio isolado.\n' + _iso.stdout[-600:])
resultados, falhas = [], 0


def reg(ok, texto):
    global falhas
    resultados.append(('OK   ' if ok else 'FALHA') + ' ' + texto)
    falhas += 0 if ok else 1
    print(resultados[-1])


def dc(*args, entrada=None):
    env = {'MAPOS_PAINEL_PORT': a.porta_painel, 'MAPOS_PUBLICO_PORT': a.porta_publico, 'PATH': '/usr/bin:/bin:/usr/local/bin'}
    return subprocess.run(['docker', 'compose', '-p', a.projeto, '-f', 'compose.yml', *args], cwd=AMB, env=env, input=entrada,
                          capture_output=True, text=True)


def sql(consulta, banco=True):
    r = dc('exec', '-T', 'mysql', 'sh', '-c', 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot -N ' + ('"$MYSQL_DATABASE" ' if banco else '') + '-e "$1"', 'sh', consulta)
    if r.returncode != 0:
        raise RuntimeError(r.stderr[:300])
    return [linha.split('\t') for linha in r.stdout.splitlines() if linha != '']


def um(consulta):
    return sql(consulta)[0][0]


# ---------- 1. código e versão
ident = subprocess.run([sys.executable, str(Path(__file__).parent / 'conferir-identidade-codigo.py'), 'verificar', str(PAC), '--app', str(AMB / 'app'),
                        '--codigo', str(AMB / 'codigo.txt'), '--release', str(AMB / 'release-git.txt')], capture_output=True, text=True)
reg(ident.returncode == 0 and 'IDENTIDADE=verificada' in ident.stdout and 'CODIGO_EM_USO=igual' in ident.stdout, 'identidade do código: pacote × marcadores × manifesto × árvore em uso')
man = dict(l.split('=', 1) for l in (PAC / 'MANIFESTO-CODIGO.txt').read_text().splitlines() if '=' in l)
mig_banco = int(um('SELECT version FROM migrations'))
reg(str(mig_banco) == man.get('migration_maxima_no_codigo'), f'migration do banco ({mig_banco}) = migration mais nova do código ({man.get("migration_maxima_no_codigo")})')
saida = dc('exec', '-T', '-u', 'www-data', 'php-fpm', 'php', 'index.php', 'tools', 'migrate')
reg(saida.returncode == 0, f'tools migrate executou sem erro (saída: {saida.stdout.strip()[:60] or "vazia"})')
reg(um('SELECT version FROM migrations') == str(mig_banco), 'a versão de migrations não mudou após o migrate')

# ---------- 2. banco: dump idêntico ao do pacote
dump = dc('exec', '-T', 'mysql', 'sh', '-ec', 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --column-statistics=0 --skip-dump-date "$MYSQL_DATABASE"')


import importlib.util
_spec = importlib.util.spec_from_file_location('ident', Path(__file__).parent / 'conferir-identidade-codigo.py')
ident_mod = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(ident_mod)
orig, rec = ident_mod.normalizar_dump((PAC / 'banco.sql').read_text()), ident_mod.normalizar_dump(dump.stdout)
so_orig = [l for l in orig if l not in set(rec)]
so_rec = [l for l in rec if l not in set(orig)]
inserts_ok = [l for l in orig if l.startswith('INSERT')] == [l for l in rec if l.startswith('INSERT')]
reg(orig == rec, f'dump do banco recuperado = dump do pacote linha a linha ({len(orig)} linhas; exceto sessões e a reescrita CHARACTER SET do MySQL 8.4): diferenças={len(so_orig)}/{len(so_rec)}')
reg(inserts_ok, 'todos os registros (INSERT) idênticos ao pacote, na mesma ordem')
tabelas = int(um("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE()"))
n_dump = len(re.findall(r'^CREATE TABLE ', (PAC / 'banco.sql').read_text(), flags=re.M))
reg(tabelas == n_dump, f'{tabelas} tabelas no banco = {n_dump} CREATE TABLE do dump')

# ---------- 3. registros de negócio (contagens do banco recuperado, comparadas com a fotografia da implantação)
cont = {t: int(um(f'SELECT COUNT(*) FROM `{t}`')) for t in ['os', 'clientes', 'usuarios', 'permissoes', 'lancamentos', 'anexos', 'trifase_financeiro_obrigacoes', 'trifase_financeiro_eventos',
                                                           'trifase_financeiro_projecoes', 'trifase_garantia_retornos', 'trifase_garantia_reembolsos', 'trifase_entregas_eventos', 'trifase_os_equipamentos', 'trifase_publico_anexos']}
print('   contagens:', json.dumps(cont))
foto_dep = Path(a.fotografia) if a.fotografia else Path(__file__).resolve().parents[2] / 'testes/tarefa-001-1/implantacao/fotografia-DEPOIS.txt'
if foto_dep.is_file():
    ref = dict(l.split('\t', 1) for l in foto_dep.read_text().splitlines() if '\t' in l)
    pares = {'count_os': 'os', 'count_obrigacoes': 'trifase_financeiro_obrigacoes', 'eventos_total': 'trifase_financeiro_eventos', 'count_lancamentos': 'lancamentos',
             'count_garantia_retornos': 'trifase_garantia_retornos', 'garantia_reembolsos': 'trifase_garantia_reembolsos', 'count_entregas': 'trifase_entregas_eventos', 'count_os_equipamentos': 'trifase_os_equipamentos'}
    for k, t in pares.items():
        if k in ref:
            reg(ref[k].strip() == str(cont[t]), f'{t}: {cont[t]} = fotografia da implantação ({ref[k].strip()})')
    for k in ('hash_os', 'hash_obrigacoes', 'hash_eventos', 'hash_lancamentos', 'hash_projecoes'):
        q = {'hash_os': "SELECT MD5(GROUP_CONCAT(CONCAT_WS('|',idOs,status,faturado,clientes_id) ORDER BY idOs)) FROM os",
             'hash_obrigacoes': "SELECT MD5(GROUP_CONCAT(CONCAT_WS('|',os_id,bruto_c,desconto_c,vencimento,origem) ORDER BY os_id)) FROM trifase_financeiro_obrigacoes",
             'hash_eventos': "SELECT MD5(GROUP_CONCAT(CONCAT_WS('|',id,os_id,tipo,referencia_id,valor_c,desconto_c,data_evento,forma,lancamento_id,recebimento_id) ORDER BY id)) FROM trifase_financeiro_eventos",
             'hash_lancamentos': "SELECT MD5(GROUP_CONCAT(CONCAT_WS('|',idLancamentos,valor,desconto,baixado,data_pagamento,forma_pgto,tipo) ORDER BY idLancamentos)) FROM lancamentos",
             'hash_projecoes': "SELECT MD5(GROUP_CONCAT(CONCAT_WS('|',lancamento_id,os_id,ativo) ORDER BY lancamento_id)) FROM trifase_financeiro_projecoes"}[k]
        if k in ref:
            try:
                reg(ref[k].strip() == sql('SET SESSION group_concat_max_len=10000000; ' + q)[0][0], f'{k} (conteúdo, não só contagem) = fotografia da implantação')
            except Exception as e:  # noqa: BLE001
                reg(False, f'{k}: {e}')
reg(cont['usuarios'] >= 1 and cont['permissoes'] >= 1, f'usuários ({cont["usuarios"]}) e grupos de permissão ({cont["permissoes"]}) presentes')
perm = int(um("SELECT JSON_LENGTH(permissoes) FROM permissoes WHERE idPermissao=(SELECT permissoes_id FROM usuarios WHERE idUsuarios=1)"))
reg(perm == 63, f'grupo do usuário 1 tem {perm} chaves de permissão (esperado 63, incluindo concederDesconto)')
semcfg = int(um("SELECT COUNT(*) FROM configuracoes"))
reg(semcfg > 0, f'{semcfg} configurações do sistema presentes')

# ---------- 4. arquivos: SHA-256 de cada arquivo do arquivos.tar
mapa = {'private-storage/': AMB / 'storage', 'var/www/html/assets/': AMB / 'data'}
total, ruins = 0, []
with tarfile.open(PAC / 'arquivos.tar') as tf:
    for m in tf:
        if not m.isreg():
            continue
        destino = next((base / m.name[len(p):] for p, base in mapa.items() if m.name.startswith(p)), None)
        total += 1
        if destino is None or not destino.is_file():
            ruins.append(m.name)
            continue
        if hashlib.sha256(tf.extractfile(m).read()).hexdigest() != hashlib.sha256(destino.read_bytes()).hexdigest():
            ruins.append(m.name)
reg(total > 0 and not ruins, f'{total} arquivos do pacote presentes e idênticos (SHA-256) no ambiente recuperado' + (f'; divergentes: {ruins[:3]}' if ruins else ''))

# ---------- 5. anexos: registros x arquivos x agrupamentos
linhas = sql('SELECT idAnexos, os_id, path, anexo, thumb FROM anexos')
sem_arq = [r for r in linhas if not (AMB / 'storage' / r[2].replace('anexos/', 'anexos/', 1) / r[3]).is_file()]
sem_thumb = [r for r in linhas if r[4] and not (AMB / 'storage' / r[2] / 'thumbs' / r[4]).is_file()]
reg(not sem_arq and not sem_thumb, f'{len(linhas)} registros de anexos: todos os arquivos originais e miniaturas existem (faltando: {len(sem_arq)}+{len(sem_thumb)})')
fis = [p for p in (AMB / 'storage' / 'anexos').rglob('*') if p.is_file()]
guardas = [p for p in fis if p.name == 'index.html']
thumbs = [p for p in fis if p.name.startswith('thumb_')]
orig = [p for p in fis if p.name != 'index.html' and not p.name.startswith('thumb_')]
nomes_banco = {r[3] for r in linhas}
orfaos = [p for p in orig if p.name not in nomes_banco]
reg(len(orig) == len(linhas) and not orfaos, f'arquivos físicos em storage/anexos: {len(fis)} = {len(orig)} originais (= {len(linhas)} registros) + {len(thumbs)} miniaturas + {len(guardas)} index.html de proteção de pasta; órfãos: {len(orfaos)}')
os_com_anexo = len({r[1] for r in linhas})
reg(True, f'agrupamentos: {os_com_anexo} OS com anexos; {len({r[2] for r in linhas})} pastas OS/mês distintas; publicados ao cliente (trifase_publico_anexos): {cont["trifase_publico_anexos"]}')

# ---------- 6. HTTP: login, navegação e operação real (somente neste ambiente isolado)
senha = secrets.token_urlsafe(24)
hash_ = dc('exec', '-T', 'php-fpm', 'php', '-r', 'echo password_hash(fgets(STDIN), PASSWORD_DEFAULT);', entrada=senha).stdout.strip()
sql("UPDATE usuarios SET senha='" + hash_.replace("'", "") + "' WHERE idUsuarios=1")
email = um('SELECT email FROM usuarios WHERE idUsuarios=1')
base = f'http://127.0.0.1:{a.porta_painel}/index.php/'
cj = http.cookiejar.CookieJar()
op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj), urllib.request.HTTPRedirectHandler())


def req(url, dados=None, base_url=base, seguir=True):
    try:
        r = op.open(urllib.request.Request(base_url + url, data=None if dados is None else urllib.parse.urlencode(dados).encode()), timeout=30)
        return r.status, r.read()
    except urllib.error.HTTPError as e:
        return e.code, e.read()


st, pg = req('login')
html = pg.decode('utf-8', 'replace')
reg(st == 200 and 'Versão ' in html, 'tela de login responde 200 e exibe a versão: ' + (re.search(r'Versão [0-9.]+[^<]{0,20}', html).group(0) if re.search(r'Versão [0-9.]+', html) else '?'))
nome = re.search(r'name="csrf-token-name" content="([^"]+)"', html)
cook = re.search(r'name="csrf-cookie-name" content="([^"]+)"', html)
tok = next((c.value for c in cj if cook and c.name == cook.group(1)), None)
dados = {nome.group(1): tok} if nome and tok else {}
st, corpo = req('login/verificarLogin?ajax=true', dados | {'email': email, 'senha': senha})
reg(st == 200 and json.loads(corpo).get('result') is True, 'login administrativo aceito com a senha temporária do ensaio')
os_id = int(um('SELECT os_id FROM trifase_financeiro_obrigacoes ORDER BY os_id LIMIT 1'))
paginas = ['', 'os/gerenciar', 'clientes/gerenciar', 'produtos/gerenciar', 'servicos/gerenciar', 'garantias/gerenciar', 'financeiro/lancamentos', 'usuarios/gerenciar', 'permissoes/gerenciar',
           f'os/visualizar/{os_id}', f'trifase_financeiro/visualizar/{os_id}', 'mapos/atualizacao']
for p in paginas:
    st, corpo = req(p)
    reg(st == 200 and b'Fatal error' not in corpo and b'A PHP Error' not in corpo, f'GET /{p or "(painel)"} -> {st}')
st, corpo = req('mapos/atualizacao')
reg(b'bloqueada no MapOS 5 Personalizado' in corpo, 'tela Atualização mantém o bloqueio da aplicação de releases oficiais')
miniaturas = 0
for r in linhas:
    if r[4]:
        st, corpo = req(f'os/anexo/{r[0]}/thumb')
        miniaturas += 1 if st == 200 and len(corpo) > 100 else 0
reg(miniaturas == sum(1 for r in linhas if r[4]), f'{miniaturas} miniaturas abertas por HTTP autenticado (esperado {sum(1 for r in linhas if r[4])})')
abre = 0
for r in linhas:
    st, corpo = req(f'os/anexo/{r[0]}')
    abre += 1 if st == 200 and len(corpo) > 100 else 0
reg(abre == len(linhas), f'{abre}/{len(linhas)} anexos (imagens e vídeos) baixados por HTTP autenticado')

# operação real: gerar link público da OS
st, corpo = req(f'trifase/gerenciar/{os_id}')
campo = re.search(r'name="MAPOS_CSRF_TOKEN" value="([a-f0-9]+)"', corpo.decode('utf-8', 'replace'))
if campo:
    req(f'trifase/gerar/{os_id}', {'MAPOS_CSRF_TOKEN': campo.group(1)})
    st, corpo = req(f'trifase/gerenciar/{os_id}')
    url = re.search(r'publico/os/([a-f0-9]{64})', corpo.decode('utf-8', 'replace'))
else:
    url = None
reg(url is not None, f'operação real: link público da OS {os_id} gerado pelo painel')
pub = f'http://127.0.0.1:{a.porta_publico}/index.php/'
if url:
    st, _ = req('publico/os/' + url.group(1), base_url=pub)
    reg(st == 200, f'porta pública abre a OS pelo link gerado -> {st}')
for rota, esperado in (('login', 404), ('financeiro/lancamentos', 404)):
    st, _ = req(rota, base_url=pub)
    reg(st == esperado, f'porta pública bloqueia /{rota} -> {st} (esperado {esperado})')
st, _ = req('login/sair')

# ---------- 7. segurança do ensaio
# Controle POSITIVO: a mesma sonda, numa rede comum (bridge padrão), precisa FUNCIONAR; senão "falhar" não prova nada (host sem internet).
_ctl = subprocess.run(['docker', 'run', '--rm', '--entrypoint', 'bash', 'mysql:8.4', '-c', 'timeout 5 bash -c "exec 3<>/dev/tcp/1.1.1.1/443"'], capture_output=True, text=True)
CONTROLE = _ctl.returncode == 0
reg(CONTROLE, 'controle positivo: a sonda de saída funciona numa rede comum (sem ele, "sem saída" seria inconclusivo)' if CONTROLE else 'controle positivo FALHOU (host sem saída para 1.1.1.1:443): a prova de "sem saída de rede" é INCONCLUSIVA')
if CONTROLE:
    php = dc('exec', '-T', 'php-fpm', 'php', '-r', 'echo @fsockopen("1.1.1.1", 443, $e, $m, 4) ? "ABRIU" : "BLOQUEADO";').stdout.strip()
    reg(php == 'BLOQUEADO', f'container php-fpm SEM saída de rede (fsockopen 1.1.1.1:443 -> {php})')
    my = dc('exec', '-T', 'mysql', 'bash', '-c', 'timeout 5 bash -c "exec 3<>/dev/tcp/1.1.1.1/443" >/dev/null 2>&1 && echo ABRIU || echo BLOQUEADO').stdout.strip()
    reg(my == 'BLOQUEADO', f'container mysql SEM saída de rede (/dev/tcp 1.1.1.1:443 -> {my})')
    dns = dc('exec', '-T', 'php-fpm', 'php', '-r', 'echo @gethostbyname("example.com") === "example.com" ? "SEM-DNS" : "COM-DNS";').stdout.strip()
    reg(dns == 'SEM-DNS', f'container php-fpm sem resolução de nomes externos ({dns})')
env_app = (AMB / 'app/application/.env').read_text()
reg('EMAIL_SMTP_USER=\n' in env_app and 'EMAIL_SMTP_PASS=\n' in env_app, 'ambiente isolado sem credenciais de e-mail (SMTP neutralizado)')
rel = '\n'.join(resultados) + f'\n\nRESULTADO: {len(resultados) - falhas}/{len(resultados)} verificações OK; {falhas} falha(s).\n'
if a.relatorio:
    Path(a.relatorio).write_text(rel)
print(f'\nRESULTADO: {len(resultados) - falhas}/{len(resultados)} OK; {falhas} falha(s)')
sys.exit(1 if falhas else 0)
