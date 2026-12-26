#!/usr/bin/env bash
# Recuperação TOTAL do MapOS 5 Personalizado a partir de um ambiente VAZIO e de um pacote de backup com manifesto.
#
#   bash recuperar-total.sh --pacote <mapos-v5-….tar.gpg> --chave <chave-recuperacao.txt> --destino <pasta vazia> \
#        --projeto <nome-compose> --porta-painel <N> --porta-publico <N> [--imagens <pasta backup/imagens-docker>] --isolado
#
# Modo --isolado (o único ensaiado): recupera numa pasta nova, com projeto Compose, rede, volume e portas próprios,
#   e NEUTRALIZA o que poderia falar com o mundo: e-mail (SMTP), URL pública e cookie "secure". Nunca toca a produção.
# Modo --producao-real: reservado a perda total da produção (mesmo nome de projeto e portas de produção, credenciais
#   originais mantidas). NÃO foi ensaiado; exige CONFIRMO_RECUPERACAO_REAL=1 e autorização expressa do proprietário.
#
# Pré-requisitos: docker + compose, gpg, tar, python3, curl; o pacote e a chave; as imagens (já presentes OU em --imagens
# OU reconstruídas pela receita recuperacao/php-imagem). Nada é apagado: se o destino não estiver vazio, o script para.
set -euo pipefail
umask 077
aqui=$(cd -- "$(dirname -- "$0")" && pwd)
pacote= chave= destino= projeto= pp= pu= imagens= modo=
while [ $# -gt 0 ]; do
    case "$1" in
        --pacote) pacote=$2; shift 2 ;;
        --chave) chave=$2; shift 2 ;;
        --destino) destino=$2; shift 2 ;;
        --projeto) projeto=$2; shift 2 ;;
        --porta-painel) pp=$2; shift 2 ;;
        --porta-publico) pu=$2; shift 2 ;;
        --imagens) imagens=$2; shift 2 ;;
        --isolado) modo=isolado; shift ;;
        --producao-real) modo=real; shift ;;
        *) echo "Argumento desconhecido: $1" >&2; exit 2 ;;
    esac
done
for v in pacote chave destino projeto pp pu modo; do [ -n "${!v}" ] || { echo "Falta --${v//_/-} (ou o modo --isolado/--producao-real)." >&2; exit 2; }; done
[[ "$projeto" =~ ^[a-z0-9][a-z0-9_-]{2,40}$ ]] || { echo 'Nome de projeto inválido.' >&2; exit 2; }
[[ "$pp" =~ ^[0-9]{4,5}$ && "$pu" =~ ^[0-9]{4,5}$ && "$pp" != "$pu" ]] || { echo 'Portas inválidas.' >&2; exit 2; }
[ -s "$pacote" ] && [ -s "$chave" ] || { echo 'Pacote ou chave ausente.' >&2; exit 2; }
if [ "$modo" = isolado ]; then
    [ "$projeto" != mapos-v5-trabalho ] || { echo 'O modo isolado não pode usar o nome do projeto de produção.' >&2; exit 2; }
    if [ -n "$(docker compose ls -q --all 2>/dev/null | grep -x "$projeto" || true)" ]; then echo "Já existe um projeto Compose '$projeto'." >&2; exit 2; fi
else
    [ "${CONFIRMO_RECUPERACAO_REAL:-}" = 1 ] || { echo 'Modo real exige CONFIRMO_RECUPERACAO_REAL=1 e autorização expressa. Nada foi feito.' >&2; exit 2; }
fi
mkdir -p -- "$destino"; destino=$(cd -- "$destino" && pwd)
if [ -n "$(ls -A -- "$destino")" ]; then echo "O destino '$destino' não está vazio; nada foi feito." >&2; exit 3; fi
for porta in "$pp" "$pu"; do
    if ss -ltn "( sport = :$porta )" 2>/dev/null | grep -q LISTEN; then echo "A porta $porta já está em uso." >&2; exit 3; fi
done
t0=$(date +%s)
etapa() { printf '[%3ss] %s\n' "$(( $(date +%s) - t0 ))" "$*"; }

etapa "1/8 decifrando e extraindo o pacote"
mkdir "$destino/.pacote"
gpg --quiet --batch --pinentry-mode loopback --passphrase-file "$chave" --decrypt "$pacote" | tar -xf - -C "$destino/.pacote"
(cd "$destino/.pacote" && sha256sum -c SHA256SUMS >/dev/null)
python3 "$aqui/conferir-identidade-codigo.py" verificar "$destino/.pacote" --exigir-itens-restauro

etapa "2/8 imagens Docker"
imagem_php=$(sed -nE 's/^ +image: (mapos5-[^ ]+)$/\1/p' "$destino/.pacote/config/compose.yml" | head -1)
imagem_mysql=$(sed -nE 's/^ +image: (mysql:[^ ]+)$/\1/p' "$destino/.pacote/config/compose.yml" | head -1)
imagem_nginx=$(sed -nE 's/^ +image: (nginx@[^ ]+)$/\1/p' "$destino/.pacote/config/compose.yml" | head -1)
for img in "$imagem_php" "$imagem_mysql" "$imagem_nginx"; do
    if docker image inspect "$img" >/dev/null 2>&1; then echo "   presente: $img"; continue; fi
    [ -n "$imagens" ] || { echo "Imagem ausente: $img. Informe --imagens <pasta> ou reconstrua (recuperacao/php-imagem)." >&2; exit 4; }
    (cd "$imagens" && sha256sum -c SHA256SUMS >/dev/null)
    base=$(echo "$img" | sed -E 's/@.*//; s/[:\/]/-/g')
    arq=$(ls "$imagens"/*.tar | grep -F "$(echo "${img%%[:@]*}" | sed 's#.*/##')" | head -1)
    [ -n "$arq" ] || { echo "Sem arquivo de imagem para $img em $imagens." >&2; exit 4; }
    docker load -i "$arq" >/dev/null
    docker image inspect "$img" >/dev/null 2>&1 || { echo "A imagem $img não ficou disponível após o carregamento." >&2; exit 4; }
    echo "   carregada de $(basename "$arq"): $img"
done

etapa "3/8 montando código, configuração e marcadores"
tar -xf "$destino/.pacote/app.tar" -C "$destino"
cp -- "$destino/.pacote/config/compose.yml" "$destino/.pacote/config/nginx.conf" "$destino/.pacote/config/php.ini" "$destino/.pacote/config/mysql.env" "$destino/"
cp -- "$destino/.pacote/config/release-git.txt" "$destino/release-git.txt"
cp -- "$destino/.pacote/config/release-git.txt" "$destino/codigo.txt"
printf 'MAPOS_PAINEL_PORT=%s\nMAPOS_PUBLICO_PORT=%s\n' "$pp" "$pu" > "$destino/.env"
mkdir -p "$destino/origem"
cmp -s "$destino/.pacote/config/aplicacao.env" "$destino/app/application/.env" || { echo 'AVISO: o .env do pacote difere do .env dentro de app.tar.' >&2; }
python3 "$aqui/conferir-identidade-codigo.py" verificar "$destino/.pacote" --app "$destino/app" --codigo "$destino/codigo.txt" --release "$destino/release-git.txt" --exigir-itens-restauro
if [ "$modo" = isolado ]; then
    env_app="$destino/app/application/.env"
    # Neutraliza a saída para o mundo SOMENTE neste ambiente isolado (o .env não faz parte da identidade do código).
    sed -i -E \
        -e 's#^APP_BASEURL=.*#APP_BASEURL="http://127.0.0.1:'"$pp"'/"#' \
        -e 's#^TRIFASE_PUBLIC_BASEURL=.*#TRIFASE_PUBLIC_BASEURL="http://127.0.0.1:'"$pu"'"#' \
        -e 's#^APP_COOKIE_SECURE=.*#APP_COOKIE_SECURE=false#' \
        -e 's#^EMAIL_SMTP_HOST=.*#EMAIL_SMTP_HOST=#' -e 's#^EMAIL_SMTP_USER=.*#EMAIL_SMTP_USER=#' -e 's#^EMAIL_SMTP_PASS=.*#EMAIL_SMTP_PASS=#' \
        "$env_app"
    printf 'ISOLADO: SMTP, URL pública e cookie secure neutralizados neste ambiente (%s)\n' "$projeto" > "$destino/ISOLADO.txt"
fi

etapa "4/8 restaurando anexos, fotografias e demais arquivos"
mkdir -p "$destino/.x" "$destino/storage" "$destino/data/anexos" "$destino/data/arquivos" "$destino/data/uploads" "$destino/data/userImage" "$destino/data/os/editor" "$destino/data/cache" "$destino/data/logs"
tar -xf "$destino/.pacote/arquivos.tar" -C "$destino/.x"
cp -a "$destino/.x/private-storage/." "$destino/storage/"
for d in arquivos uploads userImage anexos; do [ -d "$destino/.x/var/www/html/assets/$d" ] && cp -a "$destino/.x/var/www/html/assets/$d/." "$destino/data/$d/"; done
[ -d "$destino/.x/var/www/html/assets/os/editor" ] && cp -a "$destino/.x/var/www/html/assets/os/editor/." "$destino/data/os/editor/"
rm -rf -- "$destino/.x"

dc() { (cd "$destino" && MAPOS_PAINEL_PORT="$pp" MAPOS_PUBLICO_PORT="$pu" docker compose -p "$projeto" -f compose.yml "$@"); }
etapa "5/8 subindo o banco (volume novo)"
dc up -d mysql >/dev/null
for i in $(seq 1 90); do
    if dc exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot -N -e "SELECT 1"' >/dev/null 2>&1; then pronto=1; break; fi
    sleep 2
done
[ "${pronto:-}" = 1 ] || { echo 'O MySQL não ficou pronto em 180 s.' >&2; exit 5; }

etapa "6/8 importando o banco"
dc exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot "$MYSQL_DATABASE"' < "$destino/.pacote/banco.sql"

etapa "7/8 subindo a aplicação"
dc up -d php-fpm nginx >/dev/null
for i in $(seq 1 60); do
    codigo=$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$pp/index.php/login" || true)
    [ "$codigo" = 200 ] && break
    sleep 1
done
[ "$codigo" = 200 ] || { echo "A tela de login não respondeu 200 (obtido: $codigo)." >&2; exit 6; }

etapa "8/8 concluído"
total=$(( $(date +%s) - t0 ))
printf 'RECUPERACAO_OK projeto=%s painel=http://127.0.0.1:%s publico=http://127.0.0.1:%s tempo_s=%s modo=%s\n' "$projeto" "$pp" "$pu" "$total" "$modo" | tee "$destino/RECUPERACAO.txt"
