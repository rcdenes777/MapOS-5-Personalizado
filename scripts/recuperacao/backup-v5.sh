#!/usr/bin/env bash
set -euo pipefail
umask 077
cd -- "$(dirname -- "$0")"
test -f ATIVO
exec 9>backup/.v5.lock
if ! flock -n 9; then
    echo 'Já existe uma execução de backup em andamento.' >&2
    exit 75
fi
export TZ=America/Sao_Paulo
# BACKUP_SUFIXO gera um pacote de NOME EXCLUSIVO (mapos-v5-AAAA-MM-DD-<sufixo>.tar.gpg), nunca sobrescreve
# um pacote existente (local ou no segundo disco) e fica fora da rotação de 30 dias dos pacotes diários.
sufixo="${BACKUP_SUFIXO:-}"
if [ -n "$sufixo" ]; then
    [[ "$sufixo" =~ ^[A-Za-z0-9._-]{3,40}$ ]] || { echo 'BACKUP_SUFIXO inválido.' >&2; exit 2; }
    nome="mapos-v5-$(date +%F)-$sufixo.tar.gpg"
else
    nome="mapos-v5-$(date +%F).tar.gpg"
fi
local="backup/v5/$nome"
if [ -n "$sufixo" ] && [ -e "$local" ]; then
    echo "Já existe $nome; um pacote de nome exclusivo nunca é sobrescrito." >&2
    exit 3
fi
chave=backup/chave-recuperacao.txt
test -s "$chave"
externo=/run/media/dragonblue/Geral_Kings_SKC600
destino="$externo/Backup-MapOS"
# Verificação completa de um pacote: abre, SHA256SUMS recalculado e identidade do código (sem tocar em nada).
verificar_pacote() {
    local pacote=$1 tmp
    tmp=$(mktemp -d backup/v5/.verificacao.XXXXXX)
    if gpg --quiet --batch --pinentry-mode loopback --passphrase-file "$chave" --decrypt "$pacote" | tar -xf - -C "$tmp" &&
        (cd "$tmp" && sha256sum -c SHA256SUMS >/dev/null) &&
        python3 conferir-identidade-codigo.py verificar "$tmp" --app app --codigo codigo.txt --release release-git.txt --aceitar-codigo-diferente >/dev/null; then
        rm -rf -- "$tmp"
        return 0
    fi
    rm -rf -- "$tmp"
    return 1
}
copiar_externo() {
    if ! mountpoint -q "$externo"; then
        echo 'Segundo disco indisponível. Backup local preservado para nova tentativa.' >&2
        return 1
    fi
    mkdir -p -- "$destino"
    if [ -n "$sufixo" ] && [ -e "$destino/$nome" ] && ! cmp -s "$local" "$destino/$nome"; then
        echo "Já existe $nome no segundo disco com outro conteúdo; não sobrescrevo." >&2
        return 1
    fi
    if [ -s "$destino/$nome" ] && cmp -s "$local" "$destino/$nome"; then
        echo "Cópia já conferida no segundo disco: $nome"
        return 0
    fi
    copia=$(mktemp -- "$destino/.mapos.XXXXXX")
    if cp -- "$local" "$copia" && cmp -s "$local" "$copia"; then
        # Se o segundo disco já tem um pacote de mesmo nome e conteúdo diferente, ele pode ser a única cópia antiga: preservar.
        if [ -e "$destino/$nome" ]; then
            externo_preservado="$destino/${nome%.tar.gpg}-substituido-$(date +%H%M%S).tar.gpg"
            [ ! -e "$externo_preservado" ] || { rm -f -- "$copia"; echo "Já existe $(basename "$externo_preservado") no segundo disco; não sobrescrevo." >&2; return 1; }
            cp -p -- "$destino/$nome" "$externo_preservado"
            echo "Cópia anterior do segundo disco preservada: $(basename "$externo_preservado")"
        fi
        mv -- "$copia" "$destino/$nome"
        echo "Cópia criptografada conferida no segundo disco: $nome"
    else
        rm -f -- "$copia"
        return 1
    fi
}

if [[ ${1:-} == --automatic && -s "$local" ]]; then
    # Não copiar para o segundo disco um pacote local corrompido: conferir que abre antes.
    if mountpoint -q "$externo" && [ -s "$destino/$nome" ] && cmp -s "$local" "$destino/$nome"; then
        echo "Cópia já conferida no segundo disco: $nome"
        echo "Backup diário já existente: $nome"
        exit 0
    fi
    # Só chega aqui quando é preciso copiar: o pacote local passa por abertura, SHA256SUMS e identidade antes.
    verificar_pacote "$local" || {
        echo "O pacote local $nome não passou na verificação (abrir, SHA256SUMS, identidade); não será copiado. Investigue antes de continuar." >&2
        exit 1
    }
    copiar_externo
    echo "Backup diário já existente: $nome"
    exit 0
fi

bash ./aguardar-mysql.sh mapos-v5-trabalho-mysql-1 mapos_ensaio
temp=$(mktemp -d backup/v5/.captura.XXXXXX)
trap 'rm -rf -- "$temp"' EXIT

banco() {
    docker exec mapos-v5-trabalho-mysql-1 sh -ec '
      test "$MYSQL_DATABASE" = mapos_ensaio
      MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqldump -uroot --single-transaction --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --column-statistics=0 --skip-dump-date "$MYSQL_DATABASE"
    '
}
arquivos() {
    docker exec mapos-v5-trabalho-php-fpm-1 tar --sort=name -cf - -C / private-storage var/www/html/assets/arquivos var/www/html/assets/uploads var/www/html/assets/userImage var/www/html/assets/os/editor var/www/html/assets/anexos
}
estavel=false
for tentativa in 1 2 3; do
    banco > "$temp/banco.sql"
    test -s "$temp/banco.sql"
    arquivos > "$temp/arquivos.tar"
    tar -tf "$temp/arquivos.tar" >/dev/null
    banco > "$temp/conferencia.sql"
    arquivos > "$temp/conferencia.tar"
    if python3 comparar-dumps.py "$temp/banco.sql" "$temp/conferencia.sql" >/dev/null &&
        cmp -s "$temp/arquivos.tar" "$temp/conferencia.tar"; then
        estavel=true
        break
    fi
    sleep 2
done
test "$estavel" = true || { echo 'Dados mudaram durante a captura; backup anterior preservado.' >&2; exit 1; }
mkdir "$temp/config"
docker exec mapos-v5-trabalho-php-fpm-1 cat /var/www/html/application/.env > "$temp/config/aplicacao.env"
cp -- compose.yml nginx.conf php.ini mysql.env .env release-git.txt "$temp/config/"
if [ -d OPERACAO ]; then
    tar --sort=name -cf "$temp/operacao.tar" OPERACAO
fi
tar --sort=name -cf "$temp/app.tar" app
tar -tf "$temp/app.tar" >/dev/null
# Identidade do código: liga a árvore de app/, codigo.txt, release-git.txt e a migration mais nova.
python3 conferir-identidade-codigo.py gerar app release-git.txt codigo.txt > "$temp/MANIFESTO-CODIGO.txt"
test -s "$temp/MANIFESTO-CODIGO.txt"
if [ "$(tr -d '[:space:]' < codigo.txt)" != "$(tr -d '[:space:]' < release-git.txt)" ]; then
    echo 'AVISO: codigo.txt e release-git.txt divergem; o manifesto registra os dois.' >&2
fi
(
    cd -- "$temp"
    itens_sha=(banco.sql arquivos.tar app.tar MANIFESTO-CODIGO.txt config/.env config/*)
    itens_tar=(banco.sql arquivos.tar app.tar MANIFESTO-CODIGO.txt config SHA256SUMS)
    if [ -f operacao.tar ]; then
        itens_sha+=(operacao.tar)
        itens_tar=(banco.sql arquivos.tar app.tar MANIFESTO-CODIGO.txt operacao.tar config SHA256SUMS)
    fi
    sha256sum "${itens_sha[@]}" > SHA256SUMS
    tar -cf - "${itens_tar[@]}"
) | gpg --quiet --batch --yes --pinentry-mode loopback --passphrase-file "$chave"     --symmetric --cipher-algo AES256 --compress-algo none --output "$temp/pacote.tar.gpg"
gpg --quiet --batch --pinentry-mode loopback --passphrase-file "$chave" --decrypt "$temp/pacote.tar.gpg" |
    tar -tf - >/dev/null
# Verifica o pacote ANTES de publicá-lo: SHA256SUMS, identidade do código e correspondência com app/ atual.
mkdir "$temp/verificacao"
gpg --quiet --batch --pinentry-mode loopback --passphrase-file "$chave" --decrypt "$temp/pacote.tar.gpg" |
    tar -xf - -C "$temp/verificacao"
(cd "$temp/verificacao" && sha256sum -c SHA256SUMS >/dev/null)
python3 conferir-identidade-codigo.py verificar "$temp/verificacao" --app app --codigo codigo.txt --release release-git.txt
rm -rf -- "$temp/verificacao"
# Nunca sobrescrever um pacote existente sem guardá-lo: o pacote anterior do mesmo nome é preservado com sufixo de hora.
if [ -e "$local" ]; then
    preservado="${local%.tar.gpg}-substituido-$(date +%H%M%S).tar.gpg"
    [ ! -e "$preservado" ] || { echo "Já existe $preservado; abortando sem sobrescrever." >&2; exit 3; }
    cp -p -- "$local" "$preservado"
    echo "Pacote anterior preservado: $(basename "$preservado")"
fi
mv -- "$temp/pacote.tar.gpg" "$local"
copiar_externo
# Retenção aplicada apenas aos pacotes diários criados por este script; uma execução com BACKUP_SUFIXO nunca apaga nada.
if [ -z "$sufixo" ]; then
find backup/v5 -maxdepth 1 -type f -name 'mapos-v5-????-??-??.tar.gpg' -mtime +30 -delete
if mountpoint -q "$externo"; then
    find "$destino" -maxdepth 1 -type f -name 'mapos-v5-????-??-??.tar.gpg' -mtime +30 -delete
fi
fi
echo "Backup verificado: backup/v5/$nome"
