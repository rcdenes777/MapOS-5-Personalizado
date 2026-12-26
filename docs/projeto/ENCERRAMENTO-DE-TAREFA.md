# Procedimento de encerramento de tarefa (padrão permanente, a partir de 26/12/2026)

Complementa a janela de implantação (`mapos5-operations`, `references/deploy.md`). Vale para toda tarefa com código implantado em produção. Cada item precisa de evidência no relatório final; item não aplicável é declarado, não omitido. Merge, implantação e exclusão de qualquer recurso continuam dependendo de autorização expressa.

## 1. Antes do merge
1. Confirmar o HEAD do PR, o CI e a ausência de conflito imediatamente antes (`gh pr merge --match-head-commit <SHA completo obtido da API>`; nunca digitar o SHA de memória).
2. Separar o que mudou depois do commit homologado (apenas documentação/formatação?) e registrar o débito pré-existente do CI **à parte**, com a gravidade dos audits.

## 2. Depois da implantação
1. **Identificação da versão:** gravar o SHA completo do **último commit de código implantado** em `producao/mapos-v5/codigo.txt` e `release-git.txt` (guardando `…pre-<data>`), e criar a nota em `OPERACAO/`. Commits só de documentação posteriores não alteram esses arquivos; o HEAD do GitHub pode estar à frente e isso é registrado.
2. **Versão pública e histórico:** quando a proposta de `VERSIONAMENTO-AUDITORIA-E-PROPOSTA.md` estiver aprovada, incrementar `app_version`, registrar o lançamento em `CHANGELOG-PERSONALIZADO.md` e conferir versão = tag = changelog = `codigo.txt`. Até lá, registrar no relatório que `app_version` não mudou.
3. **Tag de implantação:** criar `tarefa-<id>-implantada` (anotada) no commit de código implantado e publicar só essa tag. Nunca mover nem apagar tags existentes.
4. **Backups:** conferir o pacote da janela (SHA-256, gpg e tar abrem, 2º disco), o pacote anterior do dia preservado, o snapshot `app.pre-<sha>-<data>` e o **religamento do timer** (`mapos-v5-backup.timer` é horário: conferir a execução seguinte no journal).
5. **Antes × depois:** fotografia de contagens e somas, resumo por OS pelo código da aplicação (probe CLI somente leitura, removido ao final) e hash das OS reais sensíveis.

## 3. Sincronização e limpeza (Git)
1. `git fetch --prune`; `v5-trifase` local = remota (somente `--ff-only`; nunca reset destrutivo nem force push).
2. Conferir PRs abertos; mergear apenas os autorizados e comprovadamente só de documentação.
3. **Branches da tarefa:** remover a branch remota e a local **somente** se (a) todos os commits pertencem à `v5-trifase` (`git merge-base --is-ancestor`), (b) não há PR aberto, (c) não é citada em docs/registros, (d) a ponta não coincide com SHA de snapshot, backup, tag ou versão implantada. Antes, gerar o bundle das referências e registrar nome → SHA no documento de organização. Branches com commits exclusivos, tarefas suspensas e finalidade não esclarecida **nunca** são apagadas.
4. Remover worktrees da tarefa já integradas e podar as fantasmas (`git worktree prune`), depois de conferir que não há alteração não commitada nem commit só local.
5. Verificar que nenhum repositório local tem commit ausente do GitHub (`git log --branches --not --remotes`).

## 4. Ambientes locais
1. Remover containers, redes e bancos criados **para esta tarefa** (nome com o id da tarefa), preservando evidências e roteiros em `testes/<tarefa>/`.
2. Nunca remover: backups válidos, pacotes `pre-*`, snapshots `app.pre-*`, evidências de homologação, histórico de decisões e o que pertence a tarefa pendente ou suspensa.
3. Volumes órfãos, imagens e containers parados antigos são **listados** no relatório com o espaço recuperável; a remoção depende de aprovação.
4. Laboratório exposto por HTTPS: túnel e proxy removidos, contas temporárias desativadas, `APP_BASEURL` restaurado, arquivo de senhas apagado.

## 5. Registro
1. Atualizar `PROGRESSO.md`, a documentação da tarefa em `docs/trifase/` (README, plano, registro da implantação) e o **AI Memory** (estado final, SHA, migration, backup, indisponibilidade, lições).
2. Relatório final ao proprietário: SHA implantado, migration, backups, comparação antes × depois, indisponibilidade medida, verificações, ressalvas, branches removidas e preservadas, PRs e pendências. Não iniciar nova tarefa sem autorização.
