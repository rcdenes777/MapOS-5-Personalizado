"""Executa a homologação funcional. Uso: python3 executar.py [--grupos A,B] [--ids A01,B02] [--gerar-roteiro CAMINHO] [--relatorio CAMINHO]"""
import argparse
import importlib
import json
import pathlib
import sys

sys.path.insert(0, str(pathlib.Path(__file__).parent))
import lib  # noqa: E402

for g in 'abcdefghij':
    try:
        importlib.import_module(f'grupo_{g}')
    except ModuleNotFoundError as e:
        if e.name != f'grupo_{g}':
            raise

ap = argparse.ArgumentParser()
ap.add_argument('--grupos', default='')
ap.add_argument('--ids', default='')
ap.add_argument('--gerar-roteiro', default='')
ap.add_argument('--relatorio', default='')
ap.add_argument('--ambiente', default='laboratório sintético (MySQL 8.4, PHP 8.5, limites de PHP iguais aos da produção)')
a = ap.parse_args()
if a.gerar_roteiro:
    lib.gerar_roteiro(a.gerar_roteiro)
    print('roteiro:', a.gerar_roteiro, len(lib.REGISTRO), 'cenários')
    sys.exit(0)
res = lib.executar(ids=set(filter(None, a.ids.split(','))), grupos=set(filter(None, a.grupos.upper().split(','))))
if a.relatorio:
    lib.gerar_relatorio(res, a.relatorio, 'Resultados da homologação funcional', a.ambiente)
cont = {s: sum(1 for r in res if r['status'] == s) for s in lib.STATUS}
print('RESUMO', json.dumps(cont, ensure_ascii=False))
sys.exit(1 if cont['REPROVADO'] or cont['BLOQUEADO'] else 0)
