#!/usr/bin/env bash
# Recuperação TOTAL do MapOS 5 Personalizado a partir de um ambiente VAZIO e de um pacote de backup com manifesto.
#
#   bash recuperar-total.sh --pacote <mapos-v5-….tar.gpg> --chave <chave-recuperacao.txt> --destino <pasta vazia> \
#        --projeto <nome-compose> --porta-painel <N> --porta-publico <N> [--imagens <pasta imagens-docker>] (--isolado | --producao-real)
#
# --isolado (ensaiado): recupera numa pasta nova, com projeto Compose, rede, volume e portas próprios, e NEUTRALIZA o que poderia
#   falar com o mundo: e-mail (SMTP), URL pública e cookie "secure". Grava ISOLADO.txt (o verificador só aceita ambientes marcados).
#   Antes de subir, PROVA o isolamento (compose estático + nenhum recurso homônimo) e, depois de subir, confere os containers criados.
# --producao-real (NÃO ensaiado de ponta a ponta): reservado a perda total da produção. Exige CONFIRMO_RECUPERACAO_REAL=1 e
#   autorização expressa; mantém as credenciais originais; monta o kit operacional (scripts, OPERACAO, chave, ATIVO, unidades systemd
#   geradas para o diretório novo, com --automatic). As portas informadas precisam ser as do pacote.
# RECUPERACAO_SO_ATE_KIT=1: para antes de subir qualquer container (ensaio da montagem do modo real sem iniciar nada).
#
# Pré-requisitos: docker + compose, gpg, tar, python3, curl, ss; o pacote e a chave; as imagens (presentes OU em --imagens OU
# reconstruídas por php-imagem/). Nada é apagado: se o destino não estiver vazio, o script para.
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
        --isolado) [ -z "$modo" ] || { echo 'Informe somente UM modo (--isolado ou --producao-real).' >&2; exit 2; }; modo=isolado; shift ;;
        --producao-real) [ -z "$modo" ] || { echo 'Informe somente UM modo (--isolado ou --producao-real).' >&2; exit 2; }; modo=real; shift ;;
        *) echo "Argumento desconhecido: $1" >&2; exit 2 ;;
    esac
done
for v in pacote chave destino projeto pp pu modo; do [ -n "${!v}" ] || { echo "Falta --${v//_/-} (ou o modo --isolado/--producao-real)." >&2; exit 2; }; done
[[ "$projeto" =~ ^[a-z0-9][a-z0-9_-]{2,40}$ ]] || { echo 'Nome de projeto inválido.' >&2; exit 2; }
[[ "$pp" =~ ^[0-9]{4,5}$ && "$pu" =~ ^[0-9]{4,5}$ && "$pp" != "$pu" ]] || { echo 'Portas inválidas.' >&2; exit 2; }
[ -s "$pacote" ] && [ -s "$chave" ] || { echo 'Pacote ou chave ausente.' >&2; exit 2; }
if [ "$modo" = isolado ]; then
    [ "$projeto" != mapos-v5-trabalho ] || { echo 'O modo isolado não pode usar o nome do projeto de produção.' >&2; exit 2; }
    case "$pp$pu" in *8100*|*8110*) echo 'O modo isolado não pode usar as portas de produção (8100/8110).' >&2; exit 2 ;; esac
else
    [ "${CONFIRMO_RECUPERACAO_REAL:-}" = 1 ] || { echo 'Modo real exige CONFIRMO_RECUPERACAO_REAL=1 e autorização expressa. Nada foi feito.' >&2; exit 2; }
fi
# Nenhum recurso Docker homônimo pode existir (nem parado): isso evitaria adotar volume, rede ou container de outro ambiente.
if docker ps -a --filter "label=com.docker.compose.project=$projeto" -q | grep -q .; then echo "Já existem containers do projeto '$projeto'; nada foi feito." >&2; exit 3; fi
for r in "${projeto}_banco" ; do docker volume inspect "$r" >/dev/null 2>&1 && { echo "O volume '$r' já existe; nada foi feito." >&2; exit 3; }; done
for r in "${projeto}_banco" "${projeto}_web"; do docker network inspect "$r" >/dev/null 2>&1 && { echo "A rede '$r' já existe; nada foi feito." >&2; exit 3; }; done
mkdir -p -- "$destino"; destino=$(cd -- "$destino" && pwd)
if [ -n "$(ls -A -- "$destino")" ]; then echo "O destino '$destino' não está vazio; nada foi feito." >&2; exit 3; fi
if [ "${RECUPERACAO_SO_ATE_KIT:-}" != 1 ]; then
    for porta in "$pp" "$pu"; do
        if ss -ltn "( sport = :$porta )" 2>/dev/null | grep -q LISTEN; then echo "A porta $porta já está em uso." >&2; exit 3; fi
    done
fi
t0=$(date +%s)
etapa() { printf '[%3ss] %s\n' "$(( $(date +%s) - t0 ))" "$*"; }

etapa "1/9 decifrando e extraindo o pacote"
mkdir "$destino/.pacote"
gpg --quiet --batch --pinentry-mode loopback --passphrase-file "$chave" --decrypt "$pacote" | tar -xf - -C "$destino/.pacote"
(cd "$destino/.pacote" && sha256sum -c SHA256SUMS >/dev/null)
python3 "$aqui/conferir-identidade-codigo.py" verificar "$destino/.pacote" --exigir-itens-restauro

etapa "2/9 imagens Docker"
imagem_php=$(sed -nE 's/^ +image: (mapos5-[^ ]+)$/\1/p' "$destino/.pacote/config/compose.yml" | head -1)
imagem_mysql=$(sed -nE 's/^ +image: (mysql:[^ ]+)$/\1/p' "$destino/.pacote/config/compose.yml" | head -1)
imagem_nginx=$(sed -nE 's/^ +image: (nginx@[^ ]+)$/\1/p' "$destino/.pacote/config/compose.yml" | head -1)
for img in "$imagem_php" "$imagem_mysql" "$imagem_nginx"; do
    if docker image inspect "$img" >/dev/null 2>&1; then echo "   presente: $img"; continue; fi
    [ -n "$imagens" ] || { echo "Imagem ausente: $img. Informe --imagens <pasta> ou reconstrua (php-imagem/)." >&2; exit 4; }
    (cd "$imagens" && sha256sum -c SHA256SUMS >/dev/null)
    arq=$(ls "$imagens"/*.tar | grep -F "$(echo "${img%%[:@]*}" | sed 's#.*/##')" | head -1)
    [ -n "$arq" ] || { echo "Sem arquivo de imagem para $img em $imagens." >&2; exit 4; }
    docker load -i "$arq" >/dev/null
    docker image inspect "$img" >/dev/null 2>&1 || { echo "A imagem $img não ficou disponível após o carregamento." >&2; exit 4; }
    echo "   carregada de $(basename "$arq"): $img"
done

etapa "3/9 montando código, configuração e marcadores"
tar -xf "$destino/.pacote/app.tar" -C "$destino"
cp -- "$destino/.pacote/config/compose.yml" "$destino/.pacote/config/nginx.conf" "$destino/.pacote/config/php.ini" "$destino/.pacote/config/mysql.env" "$destino/"
cp -- "$destino/.pacote/config/release-git.txt" "$destino/release-git.txt"
cp -- "$destino/.pacote/config/release-git.txt" "$destino/codigo.txt"
if [ "$modo" = real ]; then
    # Portas de produção vêm do pacote; divergência é recusada em vez de silenciosamente trocada.
    [ "$(grep -E '^MAPOS_PAINEL_PORT=' "$destino/.pacote/config/.env" | cut -d= -f2)" = "$pp" ] && [ "$(grep -E '^MAPOS_PUBLICO_PORT=' "$destino/.pacote/config/.env" | cut -d= -f2)" = "$pu" ] \
        || { echo 'As portas informadas diferem das do pacote (config/.env).' >&2; exit 3; }
    cp -- "$destino/.pacote/config/.env" "$destino/.env"
else
    printf 'MAPOS_PAINEL_PORT=%s\nMAPOS_PUBLICO_PORT=%s\n' "$pp" "$pu" > "$destino/.env"
fi
mkdir -p "$destino/origem"
cmp -s "$destino/.pacote/config/aplicacao.env" "$destino/app/application/.env" || { echo 'AVISO: o .env do pacote difere do .env dentro de app.tar.' >&2; }
python3 "$aqui/conferir-identidade-codigo.py" verificar "$destino/.pacote" --app "$destino/app" --codigo "$destino/codigo.txt" --release "$destino/release-git.txt" --exigir-itens-restauro
if [ "$modo" = isolado ]; then
    env_app="$destino/app/application/.env"
    sed -i -E \
        -e 's#^APP_BASEURL=.*#APP_BASEURL="http://127.0.0.1:'"$pp"'/"#' \
        -e 's#^TRIFASE_PUBLIC_BASEURL=.*#TRIFASE_PUBLIC_BASEURL="http://127.0.0.1:'"$pu"'"#' \
        -e 's#^APP_COOKIE_SECURE=.*#APP_COOKIE_SECURE=false#' \
        -e 's#^EMAIL_SMTP_HOST=.*#EMAIL_SMTP_HOST=#' -e 's#^EMAIL_SMTP_USER=.*#EMAIL_SMTP_USER=#' -e 's#^EMAIL_SMTP_PASS=.*#EMAIL_SMTP_PASS=#' \
        "$env_app"
    printf 'projeto=%s\ndestino=%s\nporta_painel=%s\nporta_publico=%s\nneutralizado=smtp,url-publica,cookie-secure\n' "$projeto" "$destino" "$pp" "$pu" > "$destino/ISOLADO.txt"
fi

etapa "4/9 restaurando anexos, fotografias e demais arquivos"
mkdir -p "$destino/.x" "$destino/storage" "$destino/data/anexos" "$destino/data/arquivos" "$destino/data/uploads" "$destino/data/userImage" "$destino/data/os/editor" "$destino/data/cache" "$destino/data/logs"
tar -xf "$destino/.pacote/arquivos.tar" -C "$destino/.x"
cp -a "$destino/.x/private-storage/." "$destino/storage/"
for d in arquivos uploads userImage anexos; do if [ -d "$destino/.x/var/www/html/assets/$d" ]; then cp -a "$destino/.x/var/www/html/assets/$d/." "$destino/data/$d/"; fi; done
if [ -d "$destino/.x/var/www/html/assets/os/editor" ]; then cp -a "$destino/.x/var/www/html/assets/os/editor/." "$destino/data/os/editor/"; fi
rm -rf -- "$destino/.x"

dc() { (cd "$destino" && MAPOS_PAINEL_PORT="$pp" MAPOS_PUBLICO_PORT="$pu" docker compose -p "$projeto" -f compose.yml "$@"); }

etapa "5/9 provando o isolamento do Compose antes de subir"
dc config --format json > "$destino/.compose-resolvido.json"
python3 - "$destino" "$projeto" "$pp" "$pu" "$imagem_php" "$imagem_mysql" "$imagem_nginx" "$modo" <<'PY'
import json, os, sys
destino, projeto, pp, pu, im_php, im_mysql, im_nginx, modo = sys.argv[1:9]
c = json.load(open(os.path.join(destino, '.compose-resolvido.json')))
erros = []
if set(c.get('services', {})) != {'mysql', 'php-fpm', 'nginx'}:
    erros.append(f"serviços inesperados: {sorted(c.get('services', {}))}")
esperadas = {'mysql': im_mysql, 'php-fpm': im_php, 'nginx': im_nginx}
for nome, svc in c.get('services', {}).items():
    if svc.get('image') != esperadas.get(nome):
        erros.append(f'{nome}: imagem {svc.get("image")} diferente da esperada')
    for proibido in ('privileged', 'network_mode', 'cap_add', 'devices', 'pid', 'ipc', 'volumes_from', 'extra_hosts', 'container_name', 'userns_mode'):
        if svc.get(proibido):
            erros.append(f'{nome}: opção proibida {proibido}')
    for p in svc.get('ports', []) or []:
        if p.get('host_ip') != '127.0.0.1':
            erros.append(f'{nome}: porta {p.get("published")} não está presa a 127.0.0.1')
        if str(p.get('published')) not in (pp, pu):
            erros.append(f'{nome}: porta publicada {p.get("published")} fora das informadas')
    for v in svc.get('volumes', []) or []:
        if v.get('type') == 'bind':
            src = os.path.realpath(v['source'])
            if not (src == destino or src.startswith(destino + os.sep)):
                erros.append(f'{nome}: bind fora do destino: {v["source"]}')
        elif v.get('type') == 'volume':
            if v.get('source') != 'banco':
                erros.append(f'{nome}: volume nomeado inesperado: {v.get("source")}')
        else:
            erros.append(f'{nome}: tipo de montagem inesperado: {v.get("type")}')
for nome, v in (c.get('volumes') or {}).items():
    if v.get('external') or v.get('name') != f'{projeto}_{nome}':
        erros.append(f'volume {nome}: externo ou com nome fora do projeto ({v.get("name")})')
for nome, n in (c.get('networks') or {}).items():
    if n.get('external') or n.get('name') != f'{projeto}_{nome}':
        erros.append(f'rede {nome}: externa ou com nome fora do projeto ({n.get("name")})')
if not (c.get('networks', {}).get('banco', {}).get('internal')):
    erros.append('a rede do banco não é interna')
if erros:
    print('ISOLAMENTO REPROVADO:', *erros, sep='\n  - ')
    sys.exit(1)
print('   isolamento estático aprovado: 3 serviços, imagens esperadas, portas em 127.0.0.1, montagens só sob o destino, volume e redes do projeto, rede do banco interna')
PY
rm -f -- "$destino/.compose-resolvido.json"

if [ "$modo" = real ]; then
    etapa "6/9 montando o kit operacional (modo real)"
    # Lista explícita das ferramentas; `cp -n` nunca sobrescreve o que veio do pacote (compose, nginx, php.ini, .env, marcadores).
    for f in aguardar-mysql.sh backup-v5.sh restaurar-v5.sh comparar-dumps.py conferir-identidade-codigo.py confirmar-origem.py reconciliar-copia.php \
             testar-http.php verificar-copias.py verificar-recuperacao.py recuperar-total.sh testar-identidade-codigo.py testar-restaurar-modos.sh \
             testar-backup-protecoes.sh testar-restauracao-backup.sh; do
        [ -f "$aqui/$f" ] && cp -n -p -- "$aqui/$f" "$destino/" || echo "   AVISO: ferramenta ausente em $aqui: $f" >&2
    done
    mkdir -p "$destino/backup/v5" "$destino/OPERACAO" "$destino/recuperacao"
    if [ -d "$aqui/php-imagem" ]; then cp -a "$aqui/php-imagem" "$destino/recuperacao/"; elif [ -d "$aqui/recuperacao/php-imagem" ]; then cp -a "$aqui/recuperacao/php-imagem" "$destino/recuperacao/"; else echo "   AVISO: receita php-imagem não encontrada" >&2; fi
    tar -xf "$destino/.pacote/operacao.tar" -C "$destino" 2>/dev/null || true
    install -m 600 -- "$chave" "$destino/backup/chave-recuperacao.txt"
    echo "backup/final-recuperado-$(date +%Y%m%d)" > "$destino/ATIVO"
    mkdir -p "$destino/systemd"
    printf '[Unit]\nDescription=Backup criptografado do MapOS 5\n\n[Service]\nType=oneshot\nExecStart=/usr/bin/bash "%s/backup-v5.sh" --automatic\nTimeoutStartSec=10min\nUMask=0077\n' "$destino" > "$destino/systemd/mapos-v5-backup.service"
    printf '[Unit]\nDescription=Verificação horária do backup diário do MapOS 5\n\n[Timer]\nOnStartupSec=1min\nOnCalendar=*-*-* *:00:00 America/Sao_Paulo\nPersistent=true\n\n[Install]\nWantedBy=timers.target\n' > "$destino/systemd/mapos-v5-backup.timer"
    printf 'Kit operacional montado em %s. Pendente de ação humana: (1) copiar systemd/* para ~/.config/systemd/user/ e `systemctl --user enable --now mapos-v5-backup.timer`; (2) conferir a constante `externo=` do backup-v5.sh (ponto de montagem do segundo disco); (3) reconfigurar o túnel (token fora do pacote); (4) conferir APP_BASEURL.\n' "$destino" > "$destino/KIT-OPERACIONAL.txt"
    command -v systemd-analyze >/dev/null && systemd-analyze --user verify "$destino/systemd/mapos-v5-backup.service" "$destino/systemd/mapos-v5-backup.timer" 2>&1 | grep -v -E '^$' | sed 's/^/   systemd-analyze: /' || true
else
    etapa "6/9 (modo isolado: o kit operacional não é montado)"
fi
if [ "${RECUPERACAO_SO_ATE_KIT:-}" = 1 ]; then
    etapa "parado antes de subir containers (RECUPERACAO_SO_ATE_KIT=1)"
    printf 'PARADO_ANTES_DE_SUBIR projeto=%s destino=%s modo=%s\n' "$projeto" "$destino" "$modo"
    exit 0
fi

etapa "7/9 subindo o banco (volume novo) e importando"
dc up -d mysql >/dev/null
for i in $(seq 1 90); do
    if dc exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot -N -e "SELECT 1"' >/dev/null 2>&1; then pronto=1; break; fi
    sleep 2
done
[ "${pronto:-}" = 1 ] || { echo 'O MySQL não ficou pronto em 180 s.' >&2; exit 5; }
dc exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot "$MYSQL_DATABASE"' < "$destino/.pacote/banco.sql"

etapa "8/9 subindo a aplicação"
dc up -d php-fpm nginx >/dev/null
for i in $(seq 1 60); do
    codigo=$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$pp/index.php/login" || true)
    [ "$codigo" = 200 ] && break
    sleep 1
done
[ "$codigo" = 200 ] || { echo "A tela de login não respondeu 200 (obtido: $codigo)." >&2; exit 6; }
# Conferência pós-subida: todo container pertence ao projeto e ao destino; nenhuma porta fora de 127.0.0.1.
python3 - "$projeto" "$destino" "$pp" "$pu" <<'PY'
import json, subprocess, sys
projeto, destino, pp, pu = sys.argv[1:5]
ids = subprocess.run(['docker', 'ps', '-aq', '--filter', f'label=com.docker.compose.project={projeto}'], capture_output=True, text=True).stdout.split()
dados = json.loads(subprocess.run(['docker', 'inspect', *ids], capture_output=True, text=True).stdout)
erros = []
if len(dados) != 3:
    erros.append(f'{len(dados)} containers no projeto (esperado 3)')
for c in dados:
    nome = c['Name'].lstrip('/')
    lab = c['Config']['Labels']
    if lab.get('com.docker.compose.project.working_dir') != destino:
        erros.append(f'{nome}: working_dir {lab.get("com.docker.compose.project.working_dir")} != destino')
    for m in c['Mounts']:
        if m['Type'] == 'bind' and not (m['Source'] == destino or m['Source'].startswith(destino + '/')):
            erros.append(f'{nome}: bind fora do destino {m["Source"]}')
        if m['Type'] == 'volume' and not m['Name'].startswith(projeto + '_'):
            erros.append(f'{nome}: volume fora do projeto {m["Name"]}')
    for porta, lig in (c['NetworkSettings']['Ports'] or {}).items():
        for b in lig or []:
            if b['HostIp'] != '127.0.0.1' or b['HostPort'] not in (pp, pu):
                erros.append(f'{nome}: porta {porta} publicada em {b["HostIp"]}:{b["HostPort"]}')
if erros:
    print('CONFERÊNCIA PÓS-SUBIDA REPROVADA:', *erros, sep='\n  - '); sys.exit(1)
print('   conferência pós-subida aprovada: 3 containers do projeto, binds só sob o destino, volume do projeto, portas em 127.0.0.1')
PY

etapa "9/9 concluído"
total=$(( $(date +%s) - t0 ))
printf 'RECUPERACAO_OK projeto=%s painel=http://127.0.0.1:%s publico=http://127.0.0.1:%s tempo_s=%s modo=%s\n' "$projeto" "$pp" "$pu" "$total" "$modo" | tee "$destino/RECUPERACAO.txt"
if [ "$modo" = real ]; then
    # A cópia decifrada do pacote contém dados reais: no modo real ela não fica no disco depois de concluir.
    rm -rf -- "$destino/.pacote"
    echo "   pacote decifrado removido do destino (modo real)."
fi
