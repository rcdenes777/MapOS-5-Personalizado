from pathlib import Path
import sys

# Sessões são encerradas na troca de versão. Os demais registros, inclusive
# logs e links históricos, precisam estar no backup final e na restauração.
def normalizar(arquivo):
    resultado = []
    for linha in Path(arquivo).read_bytes().splitlines():
        if linha.startswith(b'--') or not linha:
            continue
        if linha.startswith(b'INSERT INTO `ci_sessions` VALUES '):
            continue
        resultado.append(linha)
    return resultado

if normalizar(sys.argv[1]) != normalizar(sys.argv[2]):
    sys.exit('O banco mudou desde a restauração candidata. É preciso restaurar o backup final.')
print('O backup final coincide com a restauração candidata, exceto sessões.')
