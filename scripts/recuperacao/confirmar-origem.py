from pathlib import Path
import re
import sys

financeiro = {
    b'os_financeiro', b'os_recebimentos', b'os_revisoes_orcamento',
    b'lancamentos', b'cobrancas', b'migrations',
}
linha_registro = re.compile(rb'^INSERT INTO `([^\x60]+)` VALUES ')
def registros(dump):
    comeco = {}
    for linha in Path(dump).read_bytes().split(b'\n'):
        nome = linha_registro.match(linha)
        if nome and nome[1] in financeiro:
            comeco.setdefault(nome[1], []).append(linha)
    return comeco

if registros(sys.argv[1]) != registros(sys.argv[2]):
    sys.exit('A origem financeira mudou desde o ensaio. A conciliação precisa ser refeita antes de ativar a v5.')
print('Histórico de migração, cobranças, revisões e recebimentos coincidem com a base ensaiada.')
