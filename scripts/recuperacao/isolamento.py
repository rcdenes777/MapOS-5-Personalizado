#!/usr/bin/env python3
"""Prova de isolamento de um ambiente recuperado do MapOS 5 Personalizado (somente leitura).

  isolamento.py estatico  <destino> <projeto> <porta-painel> <porta-publico> <img-php> <img-mysql> <img-nginx> <isolado|real>
      Lê o JSON de `docker compose config --format json` em <destino>/.compose-resolvido.json e reprova o que não for o esperado.
  isolamento.py posterior <destino> <projeto> <porta-painel> <porta-publico> <n-containers-esperados>
      Confere, nos containers JÁ criados do projeto, o estado EFETIVO: rótulos, binds, volume, rede e portas realmente publicadas.

Usado por recuperar-total.sh (antes e depois de subir, e de novo depois do banco) e por verificar-recuperacao.py.
"""
import json
import os
import subprocess
import sys

SERVICOS = {'mysql', 'php-fpm', 'nginx'}
REDES_POR_SERVICO = {'mysql': {'banco'}, 'php-fpm': {'web', 'banco'}, 'nginx': {'web'}}
PROIBIDAS = ('privileged', 'network_mode', 'cap_add', 'devices', 'pid', 'ipc', 'volumes_from', 'extra_hosts', 'container_name', 'userns_mode',
             'security_opt', 'sysctls', 'ports_extra', 'dns', 'links', 'external_links')


def sob(src, destino):
    src = os.path.realpath(src)
    return src == destino or src.startswith(destino.rstrip(os.sep) + os.sep)


def checar_estatico(c, destino, projeto, pp, pu, im_php, im_mysql, im_nginx):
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
        if redes != REDES_POR_SERVICO.get(nome, set()):
            erros.append(f'{nome}: redes {sorted(redes)} diferentes das esperadas {sorted(REDES_POR_SERVICO.get(nome, []))}')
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
    if not (c.get('networks', {}).get('banco', {}).get('internal')):
        erros.append('a rede do banco não é interna')
    if (c.get('networks', {}).get('web', {}) or {}).get('internal'):
        erros.append('a rede web não pode ser interna (a porta não seria publicada); verifique o compose')
    return erros


def checar_posterior(dados, destino, projeto, pp, pu, esperados):
    erros = []
    if len(dados) != esperados:
        erros.append(f'{len(dados)} containers no projeto (esperado {esperados})')
    for c in dados:
        nome = c['Name'].lstrip('/')
        lab = c['Config']['Labels']
        if lab.get('com.docker.compose.project') != projeto:
            erros.append(f'{nome}: projeto {lab.get("com.docker.compose.project")} != {projeto}')
        if lab.get('com.docker.compose.project.working_dir') != destino:
            erros.append(f'{nome}: working_dir {lab.get("com.docker.compose.project.working_dir")} != destino')
        if c['HostConfig'].get('Privileged') or c['HostConfig'].get('NetworkMode') in ('host',) or c['HostConfig'].get('PidMode'):
            erros.append(f'{nome}: privilégio, rede host ou pid compartilhado')
        for m in c['Mounts']:
            if m['Type'] == 'bind' and not sob(m['Source'], destino):
                erros.append(f'{nome}: bind efetivo fora do destino {m["Source"]}')
            if m['Type'] == 'volume' and m['Name'] != f'{projeto}_banco':
                erros.append(f'{nome}: volume efetivo {m["Name"]} diferente de {projeto}_banco')
        for rede in c['NetworkSettings']['Networks']:
            if rede not in (f'{projeto}_web', f'{projeto}_banco'):
                erros.append(f'{nome}: rede efetiva {rede} fora do projeto')
        for porta, lig in (c['NetworkSettings']['Ports'] or {}).items():
            for b in lig or []:
                if b['HostIp'] != '127.0.0.1' or b['HostPort'] not in (pp, pu):
                    erros.append(f'{nome}: porta {porta} efetivamente publicada em {b["HostIp"]}:{b["HostPort"]}')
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
        erros = checar_estatico(c, destino, projeto, pp, pu, im_php, im_mysql, im_nginx)
        rotulo = 'ISOLAMENTO ESTÁTICO'
        ok = '   isolamento estático aprovado: 3 serviços, imagens e redes por serviço esperadas, portas em 127.0.0.1, binds só sob o destino, volume e redes do projeto sem driver_opts, rede do banco interna'
    elif len(argv) >= 7 and argv[1] == 'posterior':
        destino, projeto, pp, pu, n = argv[2:7]
        erros = checar_posterior(inspecionar(projeto), destino, projeto, pp, pu, int(n))
        rotulo = 'CONFERÊNCIA DO ESTADO EFETIVO'
        ok = f'   estado efetivo aprovado: {n} container(s) do projeto, binds só sob o destino, volume e redes do projeto, portas em 127.0.0.1, sem privilégio'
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
