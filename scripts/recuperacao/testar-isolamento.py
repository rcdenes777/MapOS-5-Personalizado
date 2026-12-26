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
            'php-fpm': {'image': PHP, 'networks': {'web': None, 'banco': None}, 'volumes': [{'type': 'bind', 'source': D + '/app', 'target': '/x'}]},
            'nginx': {'image': NG, 'networks': {'web': None}, 'ports': [{'host_ip': '127.0.0.1', 'published': PP, 'target': 8000}, {'host_ip': '127.0.0.1', 'published': PU, 'target': 8010}],
                      'volumes': [{'type': 'bind', 'source': D + '/nginx.conf', 'target': '/y'}]},
        },
        'volumes': {'banco': {'name': 'ensaio_banco'}},
        'networks': {'web': {'name': 'ensaio_web'}, 'banco': {'name': 'ensaio_banco', 'internal': True}},
    }


def efetivo_ok():
    return [{'Name': '/ensaio-nginx-1', 'Config': {'Labels': {'com.docker.compose.project': P, 'com.docker.compose.project.working_dir': D}}, 'HostConfig': {}, 'Mounts': [{'Type': 'bind', 'Source': D + '/app'}],
             'NetworkSettings': {'Networks': {'ensaio_web': {}}, 'Ports': {'8000/tcp': [{'HostIp': '127.0.0.1', 'HostPort': PP}]}}}]


class T(unittest.TestCase):
    def est(self, c):
        return iso.checar_estatico(c, D, P, PP, PU, PHP, MY, NG)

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
        self.assertEqual(iso.checar_posterior(efetivo_ok(), D, P, PP, PU, 1), [])
        for nome, mut in {
            'outro projeto': lambda d: d[0]['Config']['Labels'].update({'com.docker.compose.project': 'mapos-v5-trabalho'}),
            'outro destino': lambda d: d[0]['Config']['Labels'].update({'com.docker.compose.project.working_dir': '/home/x/producao'}),
            'bind fora': lambda d: d[0]['Mounts'].append({'Type': 'bind', 'Source': '/var/lib/docker'}),
            'volume de produção': lambda d: d[0]['Mounts'].append({'Type': 'volume', 'Name': 'mapos-v5-trabalho_banco'}),
            'rede de produção': lambda d: d[0]['NetworkSettings']['Networks'].update({'mapos-v5-trabalho_web': {}}),
            'porta em 0.0.0.0': lambda d: d[0]['NetworkSettings']['Ports'].update({'9000/tcp': [{'HostIp': '0.0.0.0', 'HostPort': PP}]}),
            'privilegiado': lambda d: d[0]['HostConfig'].update({'Privileged': True}),
            'rede host': lambda d: d[0]['HostConfig'].update({'NetworkMode': 'host'}),
        }.items():
            d = copy.deepcopy(efetivo_ok())
            mut(d)
            self.assertTrue(iso.checar_posterior(d, D, P, PP, PU, 1), f'deveria reprovar: {nome}')
        self.assertTrue(iso.checar_posterior([], D, P, PP, PU, 1), 'quantidade errada de containers')


if __name__ == '__main__':
    unittest.main(verbosity=1)
