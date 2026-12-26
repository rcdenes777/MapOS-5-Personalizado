#!/usr/bin/env bash
set -euo pipefail
umask 077
cd -- "$(dirname -- "$0")"
externo=/run/media/dragonblue/Geral_Kings_SKC600/Backup-MapOS
origem=$(cat ATIVO)
temp=$(mktemp -d backup/.teste-restauracao.XXXXXX)
db=mapos-backup-verificacao-$$
remover() { docker rm -f "$db" >/dev/null 2>&1 || true; rm -rf -- "$temp"; }
trap remover EXIT
mkdir "$temp/v5" "$temp/legado"
pacote_v5=${PACOTE_V5:-mapos-v5-$(date +%F).tar.gpg}
gpg --quiet --batch --pinentry-mode loopback --passphrase-file backup/chave-recuperacao.txt --decrypt "$externo/$pacote_v5" | tar -xf - -C "$temp/v5"
gpg --quiet --batch --pinentry-mode loopback --passphrase-file backup/chave-recuperacao.txt --decrypt "$externo/mapos-4.55.2-${origem##*/}.tar.gpg" | tar -xf - -C "$temp/legado"
(cd "$temp/v5" && sha256sum -c SHA256SUMS)
python3 conferir-identidade-codigo.py verificar "$temp/v5" --app app --codigo codigo.txt --release release-git.txt
(cd "$temp/legado" && sha256sum -c SHA256SUMS)
tar -tf "$temp/v5/arquivos.tar" | awk '/^private-storage\/anexos\// {q++} END {if(!q)exit 1;print "Armazenamento privado presente no backup."}'
imagem=$(docker inspect --format '{{.Image}}' mapos-v5-trabalho-mysql-1)
docker run -d --name "$db" --network none --tmpfs /var/lib/mysql:rw,size=512m -e MYSQL_ALLOW_EMPTY_PASSWORD=yes "$imagem" >/dev/null
pronto=false
for i in {1..40}; do
    if docker exec "$db" sh -ec 'test "$(cat /proc/1/comm)" = mysqld; mysql -uroot -N -e "SELECT 1"' >/dev/null 2>&1; then
        pronto=true
        break
    fi
    sleep 1
done
if [[ "$pronto" != true ]]; then docker logs --tail 15 "$db" >&2; exit 1; fi
docker exec "$db" mysql -uroot -e 'CREATE DATABASE copia_v5; CREATE DATABASE copia_legado;'
docker exec -i "$db" mysql -uroot copia_v5 < "$temp/v5/banco.sql"
docker exec -i "$db" mysql -uroot copia_legado < "$temp/legado/banco.sql"
docker exec "$db" mysql -uroot -N -e "SELECT 'v5', (SELECT COUNT(*) FROM copia_v5.os), (SELECT COUNT(*) FROM copia_v5.anexos), (SELECT COUNT(*) FROM copia_v5.trifase_financeiro_eventos); SELECT '4.55.2', (SELECT COUNT(*) FROM copia_legado.os), (SELECT COUNT(*) FROM copia_legado.anexos), (SELECT COUNT(*) FROM copia_legado.os_recebimentos);"
echo 'Os dois bancos foram restaurados em um contêiner descartável sem rede.'
