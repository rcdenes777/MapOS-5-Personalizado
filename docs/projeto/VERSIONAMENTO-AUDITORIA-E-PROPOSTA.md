# Versionamento do MapOS 5 Personalizado — auditoria e convenção aprovada (26/12/2026)

**Estado:** a **convenção (alternativa A, `5.2.2.N`) foi aprovada** pelo proprietário em 26/12/2026. A implementação é uma **candidata em revisão**, em branch separada ([PR #20](https://github.com/rcdenes777/MapOS-5-Personalizado/pull/20), **rascunho**) e **não foi implantada**: a implantação exige autorização específica. O número inicial `5.2.2.1` é uma **proposta**. Nenhuma numeração retroativa foi inventada.

## 1. Auditoria (fatos verificados)

| Pergunta | Resposta |
|---|---|
| Versão original usada como base | **MAP-OS 5.2.2**, do projeto de Ramon Silva (`RamonSilva20/mapos`). Tag `v5.2.2`; ponto de bifurcação em `9a4c5dc3` (29/10/2026). Primeiro commit do fork: 31/10/2026 (`docs: planejar integracao Trifase isolada na v5.2.2`). |
| Versão atual do Personalizado (produção, `a4ffca6d`) | **5.2.2**, igual à base: `application/config/config.php`, linha 10 (`$config['app_version'] = '5.2.2';`). |
| Onde é definida / exibida | Definida só em `config.php` (não há versão em `composer.json` nem `package.json`). Exibida no login, no rodapé e no menu lateral (via `MY_Controller`), e na tela "Atualização". |
| Incremento automático | **Não existe.** O único código que grava `app_version` é o atualizador do upstream, **bloqueado** neste produto (`Mapos::atualizarMapos` → 403). |
| As implantações anteriores incrementaram a versão? | **Não.** `app_version` é `5.2.2` em `bc1f3d33`, `95bc6df1`, `ac297f12` e `a4ffca6d`. |
| Changelog | `CHANGELOG.md` é o do **upstream** e vai até `[5.2.2]`; nenhuma das 399 alterações do fork foi registrada nele. |
| Versão × migration × tag × commit | Sem relação formal: a migration usa timestamp próprio (hoje `20261225020000`); as tags são por tarefa; o commit era identificado por `codigo.txt`/`release-git.txt` (estavam desatualizados). |
| "5.0.53", "5.0.54" ou equivalente | **Não existe em nenhuma fonte verificada** (código, histórico Git — conteúdo e mensagens —, documentação, registros do workspace e AI Memory). As únicas 5.0.x do repositório são `5.0.0` e `5.0.1`, entradas do CHANGELOG do upstream. |
| Tela "Atualização" | Informativa ("Consultar versão oficial do Map-OS"): mostra a versão instalada, o aviso de bloqueio e a última release do **upstream**. Não oferece nem compara atualização (`temAtualizacao` não é chamado); a aplicação responde 403. O ruído era só mostrar uma versão oficial (5.3.x/6.0) ao lado de uma "versão instalada" que era a do Personalizado. |

## 2. Convenção aprovada

1. **Formato:** `app_versao_personalizada = <versão oficial de origem>.<N>`, por exemplo `5.2.2.1`. **Convenção própria do MapOS 5 Personalizado, não SemVer estrito.** Serve para ordenar os lançamentos do Personalizado entre si; **não** deve ser comparada nem misturada com as versões do upstream.
2. **Versão oficial de origem preservada:** `app_version` continua sendo a versão do Map-OS oficial em que o produto se baseia (`5.2.2`). Os testes existentes sobre `app_version` (série 5.x, maior que 4.55.2) continuam valendo.
3. **Versão personalizada independente:** fica em `application/config/versao_personalizada.php`, **arquivo que o upstream não possui**, carregado pelo autoload. Uma integração do upstream não o sobrescreve; e se ela mudar `app_version`, o teste `VersaoPersonalizadaTest` **falha** até que a versão seja refeita de propósito (`php scripts/release/release.php preparar 1`, N volta a 1).
4. **Quando incrementa:** somente numa **implantação autorizada em produção**. Uma implantação pode reunir várias tarefas. Commits intermediários, testes, laboratórios, documentação e limpeza de branches **não** incrementam.
5. **Sem retroativo:** as quatro implantações anteriores ficam na "linha do tempo anterior ao versionamento" do `CHANGELOG-PERSONALIZADO.md`, identificadas só por tag e commit.
6. **Interface:** a versão do Personalizado aparece no login, no rodapé (`Versão: 5.2.2.1 (Personalizado; base oficial 5.2.2)`) e no menu. A tela "Atualização" separa três rótulos: versão instalada do Personalizado, base oficial de origem e versão oficial consultada (upstream). O bloqueio da aplicação de releases oficiais é mantido.

### Número inicial proposto: **5.2.2.1**
Justificativa: `5.2.2` é a base oficial e o estado atual de produção ainda **não** tem versão do Personalizado (pré-convenção); o primeiro lançamento em produção que adotar a convenção é, por definição, o lançamento nº 1 sobre essa base. Propor `5.2.2.0` confundiria "a base" com "um lançamento"; propor outro número exigiria inventar histórico. O PR #20 já traz `5.2.2.1` e `CHANGELOG-PERSONALIZADO.md` com a entrada "em preparação".

## 3. Procedimento de lançamento (permanente)
1. **Antes do merge, no PR da implantação:** `php scripts/release/release.php preparar <N>` (N precisa ser o próximo número, ou 1 se a base mudou; fail-closed) grava a versão e abre a entrada do changelog. O `config`/changelog fazem parte do delta de código e **a versão nunca é alterada depois do deploy**.
2. **Sem autorreferência:** o SHA do próprio commit de lançamento **não** entra no changelog (um commit não contém o próprio hash). Ele vai para o manifesto pós-implantação.
3. **Depois da implantação (obrigatório):** `php scripts/release/release.php conferir --tag v<versão> --tag-sha <git rev-parse v<versão>^{commit}> --sha <SHA implantado> --codigo codigo.txt --release release-git.txt` confere as igualdades abaixo. **O script só compara os valores que recebe**: eles precisam vir de fontes independentes — `--sha` de `git rev-parse` no repositório do commit que se aplicou, `--tag-sha` da tag **desreferenciada** no GitHub, e a identidade do código em produção pelo **hash dos arquivos** (a janela já confere cada arquivo contra o commit) e por `conferir-identidade-codigo.py verificar` no backup novo. As igualdades:
   - **versão instalada = versão da tag (sem o `v`) = título da entrada do changelog**; e
   - **SHA implantado = commit apontado pela tag de lançamento = `codigo.txt` = `release-git.txt`** (SHA completo de 40 caracteres).
   Qualquer divergência interrompe o encerramento.
4. **Manifesto posterior:** `php scripts/release/release.php manifesto …` gera o manifesto (versão, base oficial, tag, SHA, migration, backups antes e depois, data, indisponibilidade, verificações e procedimento de recuperação), que é arquivado em `docs/` e em `OPERACAO/`.
5. **Tags:** a tag anotada `v<versão>` aponta para o commit de código implantado; as tags `tarefa-*-implantada` continuam existindo e **nenhuma tag existente é movida**.

## 4. O que ainda depende de decisão
- **Autorização específica** para mergear o PR #20 e implantar o lançamento `5.2.2.1`.
- Merge futuro do upstream (5.3.x/6.0): decisão deliberada; o teste de base obriga a refazer a versão.
