#!/usr/bin/env bash
set -euo pipefail

container=${1:?Informe o nome do contêiner MySQL}
banco=${2:?Informe o banco esperado}
for tentativa in {1..12}; do
    if timeout 5s docker exec "$container" sh -ec '
        test "$MYSQL_DATABASE" = "$1"
        if [ -n "${MYSQL_ROOT_PASSWORD_FILE:-}" ]; then
            MYSQL_PWD=$(cat -- "$MYSQL_ROOT_PASSWORD_FILE")
        else
            MYSQL_PWD=${MYSQL_ROOT_PASSWORD:?}
        fi
        export MYSQL_PWD
        mysql --protocol=socket -uroot \
            --connect-timeout=3 --batch --skip-column-names -e "SELECT 1" "$1"
    ' sh "$banco" >/dev/null 2>&1; then
        echo "MySQL respondeu à consulta de prontidão (tentativa $tentativa/12)."
        exit 0
    fi
    echo "MySQL indisponível para o backup (tentativa $tentativa/12)." >&2
    if ((tentativa < 12)); then
        sleep 5
    fi
done
echo "Backup não iniciado: MySQL não respondeu no prazo." >&2
exit 1
