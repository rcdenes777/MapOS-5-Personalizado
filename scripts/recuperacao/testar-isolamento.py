#!/usr/bin/env python3
"""Testes de isolamento.py com estruturas sintéticas (não usam Docker)."""
import copy
import importlib.util
import unittest
from pathlib import Path

spec = importlib.util.spec_from_file_location('iso', Path(__file__).resolve().parent / 'isolamento.py')
iso = importlib.util.module_from_spec(spec)
spec.loader.exec_module(iso)
D, P, PP, PU = '/tmp/destino-x', 'ensaio', '18242', '18243'
PHP, MY, NG = 'img-php', 'img-mysql', 'img-nginx'


def compose_ok():
    return {
        'services': {
            'mysql': {'image': MY, 'networks': {'banco': None}, 'volumes': [{'type': 'volume', 'source': 'banco', 'target': '/var/lib/mysql'}]},
            'php-fpm': {'image': PHP, 'networks': {'interna': None, 'banco': None}, 'volumes': [{'type': 'bind', 'source': D + '/app', 'target': '/x'}]},
            'nginx': {'image': NG, 'networks': {'web': None, 'interna': None}, 'ports': [{'host_ip': '127.0.0.1', 'published': PP, 'target': 8000}, {'host_ip': '127.0.0.1', 'published': PU, 'target': 8010}],
                      'volumes': [{'type': 'bind', 'source': D + '/nginx.conf', 'target': '/y'}]},
        },
        'volumes': {'banco': {'name': 'ensaio_banco'}},
        'networks': {'web': {'name': 'ensaio_web'}, 'interna': {'name': 'ensaio_interna', 'internal': True}, 'banco': {'name': 'ensaio_banco', 'internal': True}},
    }


def cont(papel, redes, mounts, portas):
    return {'Name': f'/ensaio-{papel}-1', 'Config': {'Labels': {'com.docker.compose.project': P, 'com.docker.compose.project.working_dir': D, 'com.docker.compose.service': papel}},
            'HostConfig': {}, 'State': {'Running': True}, 'Mounts': mounts,
            'NetworkSettings': {'Networks': {f'ensaio_{r}': {} for r in redes}, 'Ports': portas}}


def efetivo_ok():
    return [
        cont('mysql', ['banco'], [{'Type': 'volume', 'Name': 'ensaio_banco', 'Destination': '/var/lib/mysql'}], {}),
        cont('php-fpm', ['interna', 'banco'], [{'Type': 'bind', 'Source': D + '/app', 'Destination': '/x'}], {}),
        cont('nginx', ['web', 'interna'], [{'Type': 'bind', 'Source': D + '/nginx.conf', 'Destination': '/y'}],
             {'8000/tcp': [{'HostIp': '127.0.0.1', 'HostPort': PP}], '8010/tcp': [{'HostIp': '127.0.0.1', 'HostPort': PU}]}),
    ]


class T(unittest.TestCase):
    def est(self, c):
        return iso.checar_estatico(c, D, P, PP, PU, PHP, MY, NG, 'isolado')

    def test_aprovado(self):
        self.assertEqual(self.est(compose_ok()), [])

    def test_reprova_cada_violacao(self):
        casos = {
            'serviço extra': lambda c: c['services'].update({'x': {'image': 'y'}}),
            'imagem trocada': lambda c: c['services']['mysql'].update({'image': 'outra'}),
            'porta em 0.0.0.0': lambda c: c['services']['nginx']['ports'][0].update({'host_ip': '0.0.0.0'}),
            'porta fora das informadas': lambda c: c['services']['nginx']['ports'][0].update({'published': '8100'}),
            'bind fora do destino': lambda c: c['services']['php-fpm']['volumes'].append({'type': 'bind', 'source': '/etc', 'target': '/e'}),
            'bind por symlink/.. fora': lambda c: c['services']['php-fpm']['volumes'].append({'type': 'bind', 'source': D + '/../../etc', 'target': '/e'}),
            'volume externo': lambda c: c['volumes']['banco'].update({'external': True}),
            'volume com nome de outro projeto': lambda c: c['volumes']['banco'].update({'name': 'mapos-v5-trabalho_banco'}),
            'volume com driver_opts': lambda c: c['volumes']['banco'].update({'driver_opts': {'type': 'none', 'o': 'bind', 'device': '/'}}),
            'rede externa': lambda c: c['networks']['web'].update({'external': True}),
            'php-fpm com a rede web (saída)': lambda c: c['services']['php-fpm'].update({'networks': {'web': None, 'banco': None}}),
            'rede interna não interna': lambda c: c['networks']['interna'].update({'internal': False}),
            'rede definida a mais': lambda c: c['networks'].update({'extra': {'name': 'ensaio_extra'}}),
            'rede com driver macvlan': lambda c: c['networks']['web'].update({'driver': 'macvlan'}),
            'banco não interno': lambda c: c['networks']['banco'].update({'internal': False}),
            'privileged': lambda c: c['services']['nginx'].update({'privileged': True}),
            'network_mode host': lambda c: c['services']['php-fpm'].update({'network_mode': 'host'}),
            'serviço em rede errada': lambda c: c['services']['mysql'].update({'networks': {'web': None, 'banco': None}}),
            'volume nomeado em outro serviço': lambda c: c['services']['nginx'].update({'volumes': [{'type': 'volume', 'source': 'banco', 'target': '/z'}]}),
            'container_name fixo': lambda c: c['services']['mysql'].update({'container_name': 'mapos-v5-trabalho-mysql-1'}),
        }
        for nome, mut in casos.items():
            c = copy.deepcopy(compose_ok())
            mut(c)
            self.assertTrue(self.est(c), f'deveria reprovar: {nome}')

    def test_estado_efetivo(self):
        self.assertEqual(iso.checar_posterior(efetivo_ok(), D, P, PP, PU, 3, 'isolado'), [])
        self.assertEqual(iso.checar_posterior(efetivo_ok()[:1], D, P, PP, PU, 1, 'isolado'), [])
        casos = {
            'mysql sem volume': lambda d: d[0].update({'Mounts': []}),
            'mysql com volume de produção': lambda d: d[0]['Mounts'][0].update({'Name': 'mapos-v5-trabalho_banco'}),
            'mysql com volume no destino errado': lambda d: d[0]['Mounts'][0].update({'Destination': '/tmp'}),
            'php-fpm com volume nomeado': lambda d: d[1]['Mounts'].append({'Type': 'volume', 'Name': 'ensaio_banco', 'Destination': '/z'}),
            'mysql só em rede de teste': lambda d: d[0]['NetworkSettings'].update({'Networks': {'teste_web': {}}}),
            'php-fpm com a rede web (saída)': lambda d: d[1]['NetworkSettings']['Networks'].update({'ensaio_web': {}}),
            'php-fpm sem a rede interna': lambda d: d[1]['NetworkSettings']['Networks'].pop('ensaio_interna'),
            'nginx sem a publicação 8010': lambda d: d[2]['NetworkSettings']['Ports'].pop('8010/tcp'),
            'nginx sem nenhuma publicação': lambda d: d[2]['NetworkSettings'].update({'Ports': {}}),
            'porta publicada pelo php-fpm': lambda d: d[1]['NetworkSettings']['Ports'].update({'9000/tcp': [{'HostIp': '127.0.0.1', 'HostPort': PP}]}),
            'nginx em 0.0.0.0': lambda d: d[2]['NetworkSettings']['Ports']['8000/tcp'][0].update({'HostIp': '0.0.0.0'}),
            'nginx em porta diferente': lambda d: d[2]['NetworkSettings']['Ports']['8000/tcp'][0].update({'HostPort': '8100'}),
            'papel duplicado': lambda d: d.append(copy.deepcopy(d[1])),
            'papel ausente': lambda d: d.pop(2),
            'container parado': lambda d: d[1]['State'].update({'Running': False}),
            'outro projeto': lambda d: d[0]['Config']['Labels'].update({'com.docker.compose.project': 'mapos-v5-trabalho'}),
            'outro destino': lambda d: d[0]['Config']['Labels'].update({'com.docker.compose.project.working_dir': '/home/x/producao'}),
            'bind fora': lambda d: d[1]['Mounts'].append({'Type': 'bind', 'Source': '/var/lib/docker', 'Destination': '/q'}),
            'montagem tmpfs': lambda d: d[1]['Mounts'].append({'Type': 'tmpfs'}),
            'privilegiado': lambda d: d[1]['HostConfig'].update({'Privileged': True}),
            'rede host': lambda d: d[1]['HostConfig'].update({'NetworkMode': 'host'}),
        }
        for nome, mut in casos.items():
            d = copy.deepcopy(efetivo_ok())
            mut(d)
            n = 3
            self.assertTrue(iso.checar_posterior(d, D, P, PP, PU, n, 'isolado'), f'deveria reprovar: {nome}')

    def test_modo_real_usa_as_redes_originais(self):
        d = efetivo_ok()
        d[1]['NetworkSettings']['Networks'] = {'ensaio_web': {}, 'ensaio_banco': {}}
        d[2]['NetworkSettings']['Networks'] = {'ensaio_web': {}}
        self.assertEqual(iso.checar_posterior(d, D, P, PP, PU, 3, 'real'), [])
        self.assertTrue(iso.checar_posterior(d, D, P, PP, PU, 3, 'isolado'), 'o mesmo estado reprova no modo isolado (PHP com saída)')


if __name__ == '__main__':
    unittest.main(verbosity=1)
