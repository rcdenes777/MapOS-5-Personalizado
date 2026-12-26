#!/usr/bin/env bash
set -euo pipefail
umask 077
cd -- "$(dirname -- "$0")"
# Uso: restaurar-v5.sh <pasta extraída em backup/…> --so-verificar | --restaurar
#   --so-verificar  confere o pacote e o código em uso e NÃO restaura nada.
#   --restaurar     restaura (destrutivo). Este script restaura APENAS o pacote do upgrade 4.55→v5
#                   (banco na migration 20261018130000); qualquer outro é recusado antes de qualquer efeito.
# Sem o modo, ou com modo desconhecido, nada é feito.
origem=${1:-}
modo=${2:-}
case "$origem" in backup/*) ;; *) echo 'Informe a pasta extraída em backup/…' >&2; exit 2 ;; esac
case "$modo" in
    --so-verificar | --restaurar) ;;
    *) echo 'Informe o modo: --so-verificar ou --restaurar. Nada foi feito.' >&2; exit 2 ;;
esac
(cd "$origem" && sha256sum -c SHA256SUMS)
# Identidade do código: liga o app.tar do pacote, os marcadores e o manifesto, e confere o código em uso.
# Pacotes históricos (sem MANIFESTO-CODIGO.txt) passam com aviso explícito. ACEITAR_CODIGO_DIFERENTE=1 (somente o valor 1)
# é só para um restauro deliberado sobre outro código.
aceitar=()
if [ "${ACEITAR_CODIGO_DIFERENTE:-}" = 1 ]; then aceitar=(--aceitar-codigo-diferente); fi
restauro=()
if [ "$modo" = --restaurar ]; then restauro=(--exigir-itens-restauro); fi
python3 conferir-identidade-codigo.py verificar "$origem" --app app --codigo codigo.txt --release release-git.txt "${restauro[@]}" "${aceitar[@]}"
if [ "$modo" = --so-verificar ]; then
    echo 'Verificação concluída; nada foi restaurado.'
    exit 0
fi
# Pré-requisito do restauro, ANTES de qualquer efeito destrutivo.
versao_pacote=$(python3 conferir-identidade-codigo.py versao-banco "$origem/banco.sql" || true)
if [ "$versao_pacote" != 20261018130000 ]; then
    echo "Este script restaura apenas o pacote do upgrade 4.55→v5 (migration 20261018130000); este pacote está em '${versao_pacote:-desconhecida}'. Nada foi alterado. Não há ainda roteiro automatizado para restaurar um pacote atual (OPERACAO/ROLLBACK.md descreve só o rollback de caminho do upgrade): a restauração de um pacote atual exige um roteiro próprio, ensaiado em ambiente isolado e autorizado." >&2
    exit 4
fi
python3 confirmar-origem.py origem/banco.sql "$origem/banco.sql"
dc() { docker compose -p mapos-v5-trabalho -f compose.yml "$@"; }
sql() {
    dc exec -T mysql sh -ec '
      test "$MYSQL_DATABASE" = mapos_ensaio
      MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot "$@"
    ' sh "$@"
}
test -f codigo.txt
[[ "$(tr -d '[:space:]' < codigo.txt)" =~ ^[0-9a-f]{40}$ ]] || { echo 'codigo.txt não contém um SHA completo.' >&2; exit 1; }
test ! -e ATIVO
test -z "$(docker ps -q --filter name='^/mapos-v5-trabalho-nginx-1$')" || dc stop nginx
dc stop php-fpm
anterior=$(mktemp -d backup/copia-anterior.XXXXXX)
mv -- data storage "$anterior/"
mkdir -p storage data/{anexos,arquivos,uploads,userImage,os/editor,cache,logs}
tar -xf "$origem/arquivos.tar" -C data
dc run --rm --no-deps --entrypoint sh php-fpm -ec '
  chown -R www-data:www-data /private-storage /var/www/html/assets/anexos /var/www/html/assets/arquivos /var/www/html/assets/uploads /var/www/html/assets/userImage /var/www/html/assets/os/editor /var/www/html/application/cache /var/www/html/application/logs
'
sql -e 'DROP DATABASE IF EXISTS mapos_ensaio; CREATE DATABASE mapos_ensaio CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci; DROP DATABASE IF EXISTS mapos_volta; CREATE DATABASE mapos_volta CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;'
sql mapos_ensaio < "$origem/banco.sql"
sql mapos_volta < "$origem/banco.sql"
test "$(sql -N mapos_ensaio -e 'UPDATE migrations SET version=20240503170400 WHERE version=20261018130000; SELECT ROW_COUNT();')" = 1
dc up -d php-fpm
dc exec -T -u www-data php-fpm php index.php tools migrate
dc exec -T -u www-data php-fpm php < reconciliar-copia.php
python3 verificar-copias.py "$origem/arquivos.tar"
sql -e 'DROP DATABASE mapos_volta;'
dc up -d nginx
dc exec -T -u www-data php-fpm php < testar-http.php
