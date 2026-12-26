#!/usr/bin/env bash
# Prova, em SANDBOX com um `docker` falso, que o restaurar-v5.sh recusa antes de qualquer efeito destrutivo:
# sem modo, modo inválido, ACEITAR_CODIGO_DIFERENTE != 1 e pacote fora da migration suportada.
# Nunca roda na pasta de produção nem chama o Docker real.
set -uo pipefail
aqui=$(cd -- "$(dirname -- "$0")" && pwd)
sandbox=$(mktemp -d)
trap 'rm -rf -- "$sandbox"' EXIT
mkdir -p "$sandbox/bin" "$sandbox/backup/pkg/config" "$sandbox/app/application/config" "$sandbox/app/application/database/migrations"
cp -- "$aqui/restaurar-v5.sh" "$aqui/conferir-identidade-codigo.py" "$sandbox/"
# docker falso: registra a chamada e falha
printf '#!/usr/bin/env bash\necho "docker $*" >> "%s/docker.log"\nexit 99\n' "$sandbox" > "$sandbox/bin/docker"
chmod +x "$sandbox/bin/docker"
export PATH="$sandbox/bin:$PATH"
: > "$sandbox/docker.log"

SHA=aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa
printf "<?php\n\$config['app_version'] = '5.2.2';\n" > "$sandbox/app/application/config/config.php"
echo '<?php // m' > "$sandbox/app/application/database/migrations/20261225020000_x.php"
echo "$SHA" > "$sandbox/codigo.txt"; echo "$SHA" > "$sandbox/release-git.txt"
mkdir -p "$sandbox/app.tmp" && tar -cf "$sandbox/backup/pkg/app.tar" -C "$sandbox" app
echo "$SHA" > "$sandbox/backup/pkg/config/release-git.txt"
montar() { # $1 = versão da migration no dump
    printf -- "-- dump\nINSERT INTO \`migrations\` VALUES (%s);\n" "$1" > "$sandbox/backup/pkg/banco.sql"
    echo anexos > "$sandbox/backup/pkg/arquivos.tar"
    (cd "$sandbox/backup/pkg" && sha256sum banco.sql app.tar arquivos.tar config/release-git.txt > SHA256SUMS)
}
falhas=0
caso() { # descrição, código esperado, comando...
    local desc=$1 esperado=$2; shift 2
    (cd "$sandbox" && "$@") > "$sandbox/saida.txt" 2>&1
    local rc=$?
    local chamadas
    chamadas=$(wc -l < "$sandbox/docker.log")
    if [ "$rc" = "$esperado" ] && [ "$chamadas" = 0 ]; then
        echo "PASS $desc (saída $rc, nenhuma chamada ao docker)"
    else
        echo "FAIL $desc (saída $rc, esperado $esperado; chamadas ao docker: $chamadas)"; sed 's/^/   /' "$sandbox/saida.txt" | head -5; falhas=$((falhas + 1))
    fi
}

montar 20261225020000
caso "sem modo" 2 bash restaurar-v5.sh backup/pkg
caso "modo inválido (--so-verifcar)" 2 bash restaurar-v5.sh backup/pkg --so-verifcar
caso "pasta fora de backup/" 2 bash restaurar-v5.sh /tmp --so-verificar
caso "--so-verificar não restaura nada" 0 bash restaurar-v5.sh backup/pkg --so-verificar
caso "--restaurar com pacote fora da migration suportada (20261225020000)" 4 bash restaurar-v5.sh backup/pkg --restaurar
caso "ACEITAR_CODIGO_DIFERENTE=0 não vale como aceite" 4 env ACEITAR_CODIGO_DIFERENTE=0 bash restaurar-v5.sh backup/pkg --restaurar
# arquivos.tar existe mas NÃO está coberto pelo SHA256SUMS: o restauro é recusado antes de qualquer efeito
montar 20261018130000
(cd "$sandbox/backup/pkg" && sha256sum banco.sql app.tar config/release-git.txt > SHA256SUMS)
caso "--restaurar com arquivos.tar fora do SHA256SUMS" 1 bash restaurar-v5.sh backup/pkg --restaurar
caso "--so-verificar do mesmo pacote histórico ainda funciona (só avisa)" 0 bash restaurar-v5.sh backup/pkg --so-verificar
montar 20261018130000
printf '#!/usr/bin/env python3\nimport sys\nsys.exit(7)\n' > "$sandbox/confirmar-origem.py"   # barreira: o fluxo suportado para aqui, sem chegar ao docker
caso "--restaurar com a migration suportada passa pelas travas e para na confirmação de origem" 7 bash restaurar-v5.sh backup/pkg --restaurar
echo "chamadas ao docker no total: $(wc -l < "$sandbox/docker.log")"
exit $falhas
