#!/bin/bash
# Executa a homologação no navegador (Playwright em contêiner) contra o laboratório. Uso: executar.sh [args do executar.py]
# Variáveis: HOMOLOG_BASE (padrão http://127.0.0.1:18972/index.php/), HOMOLOG_EVID, HOMOLOG_SAIDA. O laboratório é criado por
# testes/tarefa-002/lab.sh (workspace) ou por equivalente com MySQL em 127.0.0.1:13306 e usuários admin/restrito/leitura.
AQUI="$(cd "$(dirname "$0")" && pwd)"; SAIDA="${HOMOLOG_SAIDA:-$AQUI/saida}"; EVID="${HOMOLOG_EVID:-$SAIDA/evidencias}"; mkdir -p "$SAIDA" "$EVID"
docker run --rm --network host -u "$(id -u):$(id -g)" -e HOME=/tmp -e HOMOLOG_BASE -e HOMOLOG_DB_HOST -e HOMOLOG_DB_PORT -v "$AQUI:/h" -v "$SAIDA:/saida" -v "$EVID:/evidencias" \
  mcr.microsoft.com/playwright/python:v1.49.1-jammy sh -c 'pip install -q --user playwright==1.49.1 pymysql 2>/dev/null; cd /h && python3 executar.py "$@"' _ "$@"
