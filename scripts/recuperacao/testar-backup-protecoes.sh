#!/usr/bin/env bash
# Prova, em SANDBOX com `docker` falso (nunca toca a produção nem o Docker real), as proteções do backup-v5.sh:
#  1. BACKUP_SUFIXO não sobrescreve um pacote de mesmo nome (saída 3) nem apaga pacotes antigos pela retenção;
#  2. o fluxo --automatic recusa copiar um pacote local que não abre;
#  3. um backup manual sem sufixo preserva o pacote do dia anterior com outro nome antes de substituí-lo.
set -uo pipefail
aqui=$(cd -- "$(dirname -- "$0")" && pwd)
sb=$(mktemp -d)
[ -n "${MANTER:-}" ] || trap 'rm -rf -- "$sb"' EXIT
mkdir -p "$sb/bin" "$sb/backup/v5" "$sb/app/application/config" "$sb/app/application/database/migrations" "$sb/ext/Backup-MapOS"
cp -- "$aqui/backup-v5.sh" "$aqui/conferir-identidade-codigo.py" "$aqui/comparar-dumps.py" "$sb/"
sed -i "s#^externo=.*#externo=$sb/ext#" "$sb/backup-v5.sh"
sed -i 's#^test -f ATIVO#test -f ATIVO#' "$sb/backup-v5.sh"
touch "$sb/ATIVO" "$sb/compose.yml" "$sb/nginx.conf" "$sb/php.ini" "$sb/mysql.env" "$sb/.env"
printf '#!/usr/bin/env bash\ntrue\n' > "$sb/aguardar-mysql.sh"
SHA=bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb; echo $SHA > "$sb/codigo.txt"; echo $SHA > "$sb/release-git.txt"
printf "<?php\n\$config['app_version'] = '5.2.2';\n" > "$sb/app/application/config/config.php"
echo '<?php' > "$sb/app/application/database/migrations/20261225020000_x.php"
echo 'senha-de-teste-descartavel' > "$sb/backup/chave-recuperacao.txt"
# docker falso: mysqldump devolve um dump mínimo e tar de arquivos devolve um tar vazio
cat > "$sb/bin/docker" <<'E'
#!/usr/bin/env bash
args="$*"
case "$args" in
  *mysqldump*) printf '%s\n' '-- dump' 'INSERT INTO `migrations` VALUES (20261225020000);' ;;
  *"tar --sort=name -cf - "*) tar -cf - -T /dev/null ;;
  *"cat /var/www/html/application/.env"*) echo 'X=1' ;;
  *) true ;;
esac
E
chmod +x "$sb/bin/docker"
# mountpoint falso (o disco externo "montado")
printf '#!/usr/bin/env bash\nexit 0\n' > "$sb/bin/mountpoint"; chmod +x "$sb/bin/mountpoint"
export PATH="$sb/bin:$PATH"
cd "$sb"
falhas=0
ok() { if [ "$1" = "$2" ]; then echo "PASS $3"; else echo "FAIL $3 (obtido=$1 esperado=$2)"; falhas=$((falhas + 1)); fi; }

# pacote antigo (> 30 dias) que a retenção apagaria numa execução diária sem sufixo
antigo=backup/v5/mapos-v5-2020-01-01.tar.gpg; echo velho > "$antigo"; touch -d '2020-01-02' "$antigo"
cp -p "$antigo" "$sb/ext/Backup-MapOS/mapos-v5-2020-01-01.tar.gpg"

# 1. sufixo: gera pacote novo, não apaga o antigo
BACKUP_SUFIXO=teste-a bash backup-v5.sh > saida1.txt 2>&1; ok "$?" 0 "BACKUP_SUFIXO gera o pacote exclusivo"
[ -f "backup/v5/mapos-v5-$(date +%F)-teste-a.tar.gpg" ]; ok "$?" 0 "o pacote exclusivo existe"
[ -f "$antigo" ]; ok "$?" 0 "a retenção NÃO apagou o pacote antigo numa execução com sufixo"
sha_antes=$(sha256sum "backup/v5/mapos-v5-$(date +%F)-teste-a.tar.gpg" | cut -d' ' -f1)
BACKUP_SUFIXO=teste-a bash backup-v5.sh > saida2.txt 2>&1; ok "$?" 3 "mesmo sufixo no mesmo dia é recusado (saída 3)"
ok "$(sha256sum "backup/v5/mapos-v5-$(date +%F)-teste-a.tar.gpg" | cut -d' ' -f1)" "$sha_antes" "o pacote exclusivo não foi sobrescrito"
BACKUP_SUFIXO='x/../y' bash backup-v5.sh > saida3.txt 2>&1; ok "$?" 2 "sufixo inválido é recusado"

# 2. manual sem sufixo: primeiro cria o diário; depois substitui preservando o anterior
bash backup-v5.sh > saida4.txt 2>&1; ok "$?" 0 "backup diário manual funciona"
dia="backup/v5/mapos-v5-$(date +%F).tar.gpg"; sha_dia=$(sha256sum "$dia" | cut -d' ' -f1)
[ ! -f "$antigo" ]; ok "$?" 0 "a retenção (sem sufixo) apaga o pacote diário com mais de 30 dias, como sempre"
sleep 1
bash backup-v5.sh > saida5.txt 2>&1; ok "$?" 0 "segundo backup manual no mesmo dia funciona"
preservados=$(ls backup/v5 | grep -c -- '-substituido-'); ok "$preservados" 1 "o pacote diário substituído foi preservado com outro nome"
ok "$(sha256sum backup/v5/*-substituido-*.tar.gpg | cut -d' ' -f1)" "$sha_dia" "o preservado é idêntico ao pacote que foi substituído"

# 2b. segundo disco com pacote DIFERENTE de mesmo nome: a cópia antiga do 2º disco é preservada antes da substituição
dia_ext="$sb/ext/Backup-MapOS/mapos-v5-$(date +%F).tar.gpg"
echo 'unica-copia-antiga-no-segundo-disco' > "$dia_ext"; sha_ext=$(sha256sum "$dia_ext" | cut -d' ' -f1)
antes_ext=$(ls "$sb/ext/Backup-MapOS" | grep -c -- '-substituido-')
sleep 1; bash backup-v5.sh > saida7.txt 2>&1; ok "$?" 0 "backup com segundo disco divergente funciona"
depois_ext=$(ls "$sb/ext/Backup-MapOS" | grep -c -- '-substituido-'); ok "$((depois_ext - antes_ext))" 1 "a cópia antiga do segundo disco foi preservada com outro nome"
achou=$(sha256sum "$sb"/ext/Backup-MapOS/*-substituido-*.tar.gpg | cut -d' ' -f1 | grep -c -x "$sha_ext"); ok "$achou" 1 "existe, no segundo disco, uma cópia preservada idêntica à única cópia antiga"

# 3a. automático com cópia externa idêntica: nada a fazer (não reverifica nem reescreve)
bash backup-v5.sh --automatic > saida8.txt 2>&1; ok "$?" 0 "--automatic com a cópia externa já idêntica termina sem trabalho"

# 3b. automático: pacote local VÁLIDO ao abrir, mas com SHA256SUMS adulterado, não é copiado
dia="backup/v5/mapos-v5-$(date +%F).tar.gpg"
t2=$(mktemp -d); gpg --quiet --batch --pinentry-mode loopback --passphrase-file backup/chave-recuperacao.txt --decrypt "$dia" | tar -xf - -C "$t2"
echo 'adulterado' >> "$t2/banco.sql"
(cd "$t2" && tar -cf - $(ls)) | gpg --quiet --batch --yes --pinentry-mode loopback --passphrase-file backup/chave-recuperacao.txt --symmetric --cipher-algo AES256 --compress-algo none --output "$dia.novo"; mv "$dia.novo" "$dia"; rm -rf "$t2"
rm -f "$dia_ext"
bash backup-v5.sh --automatic > saida9.txt 2>&1; ok "$?" 1 "--automatic recusa pacote que abre mas não confere no SHA256SUMS"
[ ! -f "$dia_ext" ]; ok "$?" 0 "o pacote adulterado não foi copiado ao segundo disco"

# 3. automático: pacote local corrompido não é copiado ao segundo disco
rm -f "$sb"/ext/Backup-MapOS/mapos-v5-$(date +%F).tar.gpg; head -c 100 /dev/urandom > "$dia"
bash backup-v5.sh --automatic > saida6.txt 2>&1; ok "$?" 1 "--automatic recusa um pacote local que não abre"
[ ! -f "$sb/ext/Backup-MapOS/mapos-v5-$(date +%F).tar.gpg" ]; ok "$?" 0 "o pacote corrompido não foi copiado ao segundo disco"
exit $falhas
