# Procedimento de encerramento e lançamento (padrão permanente, aprovado em 26/12/2026)

Vale para toda tarefa com código implantado em produção. Complementa a janela de implantação (`mapos5-operations`, `references/deploy.md`). Cada item precisa de evidência no relatório final; item não aplicável é declarado, não omitido. **Merge, implantação, restauração e a exclusão de qualquer recurso exigem autorização expressa.**

## 1. Antes do merge
1. Reconfirmar HEAD do PR, CI e conflito imediatamente antes. `gh pr merge --match-head-commit <SHA completo obtido da API>`: nunca digitar o SHA de memória (a trava existe para recusar o erro).
2. Separar o que mudou depois do commit homologado (só documentação ou formatação?) e registrar **à parte** os débitos pré-existentes do CI com a gravidade dos audits.
3. **Versão do lançamento (no PR da implantação, nunca depois):** `php scripts/release/release.php preparar <N>` (N consecutivo; fail-closed). O changelog **não** recebe o SHA do próprio commit.

## 2. Janela e identificação do código (ordem importa)
1. Backup novo da janela e provas de quiescência, como no procedimento da janela.
2. Depois de aplicar e conferir o código, e **antes de qualquer backup pós-implantação**, gravar o SHA completo do **último commit de código implantado** em `codigo.txt` e `release-git.txt` (guardando `…pre-<data>`). `release-git.txt` é copiado para cada pacote e o `MANIFESTO-CODIGO.txt` o repete.
3. Se um pacote já gerado guardar um marcador antigo, **nunca o alterar**: registrar a discrepância (SHA-256 completo + nota em `OPERACAO/`) e gerar uma cópia nova com nome exclusivo: `BACKUP_SUFIXO=pos-<sha-curto> bash backup-v5.sh`.
4. **Comparação antes × depois:** fotografia SQL (contagens, somas, hashes) e resumo por OS pelo código da aplicação (probe CLI somente leitura, removido ao final); hash dos registros reais sensíveis.
5. **Religar o timer de backup** e conferir a execução seguinte no journal (o timer é horário).

## 2b. Lições da primeira janela sob esta convenção (5.2.2.1, 26/12/2026)
- **O delta implantado é o do PR** (`git diff --name-only <base do PR> <merge>`), não o diff inteiro contra o commit implantado: o `app/` nunca recebe `docs/` e `tests/` dos PRs anteriores, então a conferência de base contra o diff inteiro "deriva" sem que haja deriva de código. Conferir a base **só dos arquivos do delta** e, no fim, classificar todas as divergências do `app/` contra o commit: só `docs/` e `tests/` podem divergir; nenhum arquivo de código e nenhum extra fora do Git (excluir `application/vendor/`, `.env`, `cache/` e `logs/`).
- **Ordem:** merge (travado ao head da API) → CI do push no commit do merge → quiescência → backup da janela com nome exclusivo (`BACKUP_SUFIXO=janela-antes-<versão>`) → snapshot → aplicar o delta e conferir hash a hash → fotografia antes × depois → nginx → smoke → **marcadores** → **tag anotada no commit do merge** → `release.php conferir` → manifesto → backup pós (`BACKUP_SUFIXO=pos-<sha-curto>`) → religar o timer.
- A entrada do changelog é fechada **no PR, antes do merge** (`release.php fechar AAAA-MM-DD`); o `conferir` reprova título "em preparação".
- Um laço que remove "tudo sem tag e sem container" **remove o que não foi verificado**: sempre listar nominalmente antes (ver `REGISTRO-DA-LIMPEZA.md` de 26/12/2026).

## 3. Conferências obrigatórias do lançamento
Depois da implantação, `php scripts/release/release.php conferir …` precisa passar. O script só compara os valores recebidos: `--sha` vem de `git rev-parse` do commit aplicado, `--tag-sha` da tag desreferenciada (`git rev-parse v<versão>^{commit}`), e o código em produção é provado pelo hash dos arquivos contra o commit (passo da janela) e pelo `conferir-identidade-codigo.py verificar` do pacote novo:
- **versão instalada = versão da tag de lançamento (sem o `v`) = versão registrada no changelog**;
- **SHA implantado = commit apontado pela tag de lançamento (desreferenciado, `git rev-parse v<versão>^{commit}`) = `codigo.txt` = `release-git.txt`**, todos SHA completos;
- a entrada do changelog não contém SHA.
Divergência interrompe o encerramento. Criar a tag anotada `v<versão>` e a tag `tarefa-<id>-implantada` no commit de código; **nunca mover nem apagar tags existentes**.

## 4. Manifesto posterior à implantação
`php scripts/release/release.php manifesto … --houve-migration 0|1 --verificacao …` (campos obrigatórios; recusa vazios ou inválidos) gera o manifesto com: versão do Personalizado e base oficial, tag, SHA, migration final, data, indisponibilidade medida, backups antes e depois, resultado das verificações e procedimento de recuperação. Arquivar em `docs/trifase/<tarefa>/` e em `OPERACAO/`. É nele (e não no changelog) que o SHA do lançamento aparece.

## 5. Backups e restauração
1. Conferir o pacote da janela (SHA-256, gpg e tar abrem, `SHA256SUMS`, **identidade do código**) e a cópia no segundo disco.
2. Todo pacote novo traz `MANIFESTO-CODIGO.txt` (SHA do commit, impressão digital da árvore de `app/`, migration mais nova). Verificação: `python3 conferir-identidade-codigo.py verificar <pacote extraído> --app app --codigo codigo.txt --release release-git.txt` (recalcula todos os SHA-256 do `SHA256SUMS`, exige cobertura de `banco.sql`, `arquivos.tar`, `app.tar`, manifesto e marcador). **O SHA do commit é declarado, não derivado**: a prova do commit vem do hash Git externo e do hash dos arquivos aplicados, não deste verificador.
3. Antes de qualquer restauração: `bash restaurar-v5.sh <pasta extraída> --so-verificar` (não restaura nada). O script exige o modo explícito (`--so-verificar` ou `--restaurar`) e recusa qualquer outro; `ACEITAR_CODIGO_DIFERENTE` só vale com o valor `1`; e `--restaurar` **só restaura o pacote do upgrade 4.55→v5 (migration 20261018130000)**: um pacote atual (por exemplo `20261225020000`) é recusado antes de qualquer efeito, e **não existe ainda** um roteiro de restauração de pacote atual (o `OPERACAO/ROLLBACK.md` cobre só o rollback de caminho do upgrade): ele precisa ser elaborado e ensaiado em ambiente isolado, e qualquer restauração real exige autorização expressa. Pacote **histórico** (sem manifesto) passa com aviso explícito; código em uso diferente do backup bloqueia; banco mais novo que o código bloqueia; em pacote com manifesto, `SHA256SUMS` ausente, manifesto/`app.tar`/`banco.sql`/marcador sem cobertura exata, migration não reconhecida ou marcadores vivos desatualizados em relação ao manifesto (com a árvore de código igual) bloqueiam. Testar a restauração **somente em ambiente isolado** (`testar-restauracao-backup.sh`, contêiner sem rede). Restaurar em produção só com autorização expressa e **nunca sobre lançamentos reais novos** sem ela.

## 6. Git e limpeza (antes de remover qualquer coisa)
Verificar, **no momento da ação** e com a fonte autoritativa (GitHub), todos os itens:
1. **Pontas remotas atualizadas:** buscar de novo e comparar com o SHA classificado; apagar com `git push --force-with-lease=refs/heads/<b>:<sha> origin :<b>`.
2. **Ancestralidade:** todos os commits na `v5-trifase` (`git merge-base --is-ancestor`).
3. **PRs associados:** nenhum aberto.
4. **Commits exclusivos:** nenhum (`git cherry`); branch com trabalho exclusivo, tarefa suspensa ou finalidade não esclarecida **nunca** é apagada, nem por antiguidade nem por assunto parecido.
5. **HEAD destacado** de cada worktree (`git worktree list`).
6. **Arquivos não rastreados** e alterações não commitadas (`git status --short --ignored`).
7. **Stashes** (`git stash list`).
8. **Montagens e volumes dos containers:** o nome com o id da tarefa **não** prova propriedade; conferir `docker inspect`, volumes e quem os usa, e o diretório de laboratório associado.
9. **Referências documentais e de recuperação:** citação em docs/registros, ponta coincidindo com SHA de snapshot, backup, tag ou versão implantada.
Antes de apagar branches (e **somente depois de o PR #19 e as ferramentas estarem revisados**): gerar o **bundle** das referências (`git bundle create … <refs>`; `git bundle verify`) e registrar nome → SHA. `v5-trifase` local só por `--ff-only`; nada de reset destrutivo ou force push.

## 7. Ambientes locais
Remover só o que foi criado para a tarefa; **listar, sem remover,** containers parados, volumes órfãos e imagens (com o espaço recuperável); preservar backups, `app.pre-*`, evidências de homologação, o histórico de decisões e tudo o que pertence a tarefa pendente ou suspensa. Laboratório exposto por HTTPS: túnel e proxy removidos, contas temporárias desativadas, configuração restaurada, arquivo de senhas apagado.

## 8. Registro
Atualizar `PROGRESSO.md`, a documentação da tarefa e o **AI Memory**; relatório final com SHA, versão, migration, backups, comparação, indisponibilidade, verificações, branches removidas e preservadas, PRs e pendências. **Não iniciar outra tarefa sem autorização.**
