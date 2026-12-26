#!/usr/bin/env python3
"""Prova de isolamento de um ambiente recuperado do MapOS 5 Personalizado (somente leitura).

  isolamento.py estatico  <destino> <projeto> <porta-painel> <porta-publico> <img-php> <img-mysql> <img-nginx> <isolado|real>
      Lê o JSON de `docker compose config --format json` em <destino>/.compose-resolvido.json e reprova o que não for o esperado.
  isolamento.py posterior <destino> <projeto> <porta-painel> <porta-publico> <n-containers-esperados> <isolado|real>
      Confere, nos containers JÁ criados do projeto, o estado EFETIVO: rótulos, binds, volume, rede e portas realmente publicadas.

Usado por recuperar-total.sh (antes e depois de subir, e de novo depois do banco) e por verificar-recuperacao.py.
"""
import json
import os
import subprocess
import sys

SERVICOS = {'mysql', 'php-fpm', 'nginx'}
# Redes por papel. No modo isolado o PHP e o MySQL só ficam em redes INTERNAS (sem rota para fora): o nginx faz a ponte e é o único com a rede web.
REDES_POR_SERVICO = {
    'real': {'mysql': {'banco'}, 'php-fpm': {'web', 'banco'}, 'nginx': {'web'}},
    'isolado': {'mysql': {'banco'}, 'php-fpm': {'interna', 'banco'}, 'nginx': {'web', 'interna'}},
}
INTERNAS = {'real': {'banco'}, 'isolado': {'banco', 'interna'}}
PROIBIDAS = ('privileged', 'network_mode', 'cap_add', 'devices', 'pid', 'ipc', 'volumes_from', 'extra_hosts', 'container_name', 'userns_mode',
             'security_opt', 'sysctls', 'ports_extra', 'dns', 'links', 'external_links')


def sob(src, destino):
    src = os.path.realpath(src)
    return src == destino or src.startswith(destino.rstrip(os.sep) + os.sep)


def checar_estatico(c, destino, projeto, pp, pu, im_php, im_mysql, im_nginx, modo='isolado'):
    erros = []
    servicos = c.get('services') or {}
    if set(servicos) != SERVICOS:
        erros.append(f'serviços inesperados: {sorted(servicos)}')
    esperadas = {'mysql': im_mysql, 'php-fpm': im_php, 'nginx': im_nginx}
    for nome, svc in servicos.items():
        if svc.get('image') != esperadas.get(nome):
            erros.append(f'{nome}: imagem {svc.get("image")} diferente da esperada')
        for proibido in PROIBIDAS:
            if svc.get(proibido):
                erros.append(f'{nome}: opção proibida {proibido}')
        redes = set((svc.get('networks') or {}).keys()) if isinstance(svc.get('networks'), dict) else set(svc.get('networks') or [])
        esperadas_redes = REDES_POR_SERVICO[modo].get(nome, set())
        if redes != esperadas_redes:
            erros.append(f'{nome}: redes {sorted(redes)} diferentes das esperadas {sorted(esperadas_redes)} (modo {modo})')
        for p in svc.get('ports', []) or []:
            if p.get('host_ip') != '127.0.0.1':
                erros.append(f'{nome}: porta {p.get("published")} não está presa a 127.0.0.1')
            if str(p.get('published')) not in (pp, pu):
                erros.append(f'{nome}: porta publicada {p.get("published")} fora das informadas')
        for v in svc.get('volumes', []) or []:
            tipo = v.get('type')
            if tipo == 'bind':
                if not sob(v['source'], destino):
                    erros.append(f'{nome}: bind fora do destino: {v["source"]}')
            elif tipo == 'volume':
                if v.get('source') != 'banco' or nome != 'mysql':
                    erros.append(f'{nome}: volume nomeado inesperado: {v.get("source")}')
            else:
                erros.append(f'{nome}: tipo de montagem inesperado: {tipo}')
    for nome, v in (c.get('volumes') or {}).items():
        if v.get('external') or v.get('name') != f'{projeto}_{nome}' or v.get('driver_opts') or (v.get('driver') not in (None, 'local')):
            erros.append(f'volume {nome}: externo, com driver_opts/driver diferente de local, ou com nome fora do projeto ({v.get("name")})')
    for nome, n in (c.get('networks') or {}).items():
        if n.get('external') or n.get('name') != f'{projeto}_{nome}' or n.get('driver_opts') or (n.get('driver') not in (None, 'bridge')):
            erros.append(f'rede {nome}: externa, com driver_opts/driver diferente de bridge, ou com nome fora do projeto ({n.get("name")})')
    for nome in INTERNAS[modo]:
        if not (c.get('networks', {}).get(nome, {}) or {}).get('internal'):
            erros.append(f'a rede {nome} deveria ser interna (sem saída) no modo {modo}')
    if (c.get('networks', {}).get('web', {}) or {}).get('internal'):
        erros.append('a rede web não pode ser interna (a porta não seria publicada); verifique o compose')
    if set((c.get('networks') or {}).keys()) != ({'web', 'banco'} | ({'interna'} if modo == 'isolado' else set())):
        erros.append(f'redes definidas inesperadas: {sorted((c.get("networks") or {}).keys())}')
    return erros


def checar_posterior(dados, destino, projeto, pp, pu, esperados, modo='isolado'):
    erros = []
    por_servico = {}
    for c in dados:
        por_servico.setdefault(c['Config']['Labels'].get('com.docker.compose.service'), []).append(c)
    papeis = {'mysql'} if esperados == 1 else SERVICOS
    if set(por_servico) != papeis or any(len(v) != 1 for v in por_servico.values()):
        erros.append(f'papéis/serviços {sorted(k or "?" for k in por_servico)} diferentes dos esperados {sorted(papeis)} (um container por papel)')
    for c in dados:
        nome = c['Name'].lstrip('/')
        papel = c['Config']['Labels'].get('com.docker.compose.service')
        lab = c['Config']['Labels']
        if lab.get('com.docker.compose.project') != projeto:
            erros.append(f'{nome}: projeto {lab.get("com.docker.compose.project")} != {projeto}')
        if lab.get('com.docker.compose.project.working_dir') != destino:
            erros.append(f'{nome}: working_dir {lab.get("com.docker.compose.project.working_dir")} != destino')
        if c['HostConfig'].get('Privileged') or c['HostConfig'].get('NetworkMode') in ('host',) or c['HostConfig'].get('PidMode'):
            erros.append(f'{nome}: privilégio, rede host ou pid compartilhado')
        if not c['State'].get('Running'):
            erros.append(f'{nome}: não está em execução')
        volumes = [m for m in c['Mounts'] if m['Type'] == 'volume']
        for m in c['Mounts']:
            if m['Type'] == 'bind' and not sob(m['Source'], destino):
                erros.append(f'{nome}: bind efetivo fora do destino {m["Source"]}')
            if m['Type'] not in ('bind', 'volume'):
                erros.append(f'{nome}: tipo de montagem efetiva inesperado {m["Type"]}')
        if papel == 'mysql':
            if [(m['Name'], m['Destination']) for m in volumes] != [(f'{projeto}_banco', '/var/lib/mysql')]:
                erros.append(f'{nome}: o volume efetivo do MySQL deveria ser só {projeto}_banco em /var/lib/mysql: {[(m["Name"], m["Destination"]) for m in volumes]}')
        elif volumes:
            erros.append(f'{nome}: container sem volume nomeado esperado, mas montou {[m["Name"] for m in volumes]}')
        redes = set(c['NetworkSettings']['Networks'])
        esperadas = {f'{projeto}_{r}' for r in REDES_POR_SERVICO[modo].get(papel, set())}
        if redes != esperadas:
            erros.append(f'{nome}: redes efetivas {sorted(redes)} diferentes das esperadas {sorted(esperadas)} (modo {modo})')
        publicadas = {}
        for porta, lig in (c['NetworkSettings']['Ports'] or {}).items():
            for b in lig or []:
                publicadas[porta] = (b['HostIp'], b['HostPort'])
        requeridas = {'8000/tcp': ('127.0.0.1', pp), '8010/tcp': ('127.0.0.1', pu)} if papel == 'nginx' else {}
        if publicadas != requeridas:
            erros.append(f'{nome}: publicações efetivas {publicadas} diferentes das exigidas {requeridas}')
    return erros


def inspecionar(projeto):
    ids = subprocess.run(['docker', 'ps', '-aq', '--filter', f'label=com.docker.compose.project={projeto}'], capture_output=True, text=True).stdout.split()
    if not ids:
        return []
    return json.loads(subprocess.run(['docker', 'inspect', *ids], capture_output=True, text=True).stdout or '[]')


def main(argv):
    if len(argv) >= 9 and argv[1] == 'estatico':
        destino, projeto, pp, pu, im_php, im_mysql, im_nginx, modo = argv[2:10]
        c = json.load(open(os.path.join(destino, '.compose-resolvido.json')))
        erros = checar_estatico(c, destino, projeto, pp, pu, im_php, im_mysql, im_nginx, modo)
        rotulo = 'ISOLAMENTO ESTÁTICO'
        ok = f'   isolamento estático aprovado (modo {modo}): 3 serviços, imagens e redes por serviço exatas, portas em 127.0.0.1, binds só sob o destino, volume e redes do projeto sem driver_opts, rede do banco interna'
    elif len(argv) >= 8 and argv[1] == 'posterior':
        destino, projeto, pp, pu, n, modo = argv[2:8]
        erros = checar_posterior(inspecionar(projeto), destino, projeto, pp, pu, int(n), modo)
        rotulo = 'CONFERÊNCIA DO ESTADO EFETIVO'
        ok = f'   estado efetivo aprovado (modo {modo}): {n} container(s), um por papel, MySQL com {projeto}_banco em /var/lib/mysql, redes exatas por papel, publicações exigidas só em 127.0.0.1, sem privilégio'
    else:
        print(__doc__, file=sys.stderr)
        return 2
    if erros:
        print(f'{rotulo} REPROVADO:', *erros, sep='\n  - ')
        return 1
    print(ok)
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
