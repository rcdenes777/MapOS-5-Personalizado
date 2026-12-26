# Versionamento do MapOS 5 Personalizado — auditoria e proposta (26/12/2026)

**Estado:** a auditoria é um fato verificado; a **proposta NÃO está aplicada** e aguarda a aprovação do proprietário. Nenhuma numeração retroativa foi inventada e nenhum mecanismo foi alterado.

## 1. Auditoria

| Pergunta | Resposta verificada |
|---|---|
| Versão original usada como base | **MAP-OS 5.2.2**, do projeto de Ramon Silva (`RamonSilva20/mapos`). Tag `v5.2.2`; ponto de bifurcação em `9a4c5dc3` (29/10/2026, `fix(api): aplica a delegação de permissões na API de usuários`). O primeiro commit do fork é de 31/10/2026 (`docs: planejar integracao Trifase isolada na v5.2.2`). |
| Versão atual do MapOS 5 Personalizado | **5.2.2** (`application/config/config.php`, linha 10: `$config['app_version'] = '5.2.2';`), exatamente a da base. Produção idêntica. |
| Onde a versão é definida | Só em `application/config/config.php` (`app_version`). Não há versão em `composer.json` nem em `package.json`. |
| Onde é exibida | Rodapé do painel (`application/views/tema/rodape.php`, linha 17), tela de login (`application/views/mapos/login.php`) e `MY_Controller` (chave `versao`). |
| Incremento automático | **Não existe.** O único código que grava `app_version` é o atualizador do upstream (`Github_updater`), cuja aplicação está **bloqueada** neste produto (`Mapos::atualizarMapos` responde 403). |
| As implantações anteriores incrementaram a versão? | **Não.** `app_version` é `5.2.2` em `bc1f3d33`, `95bc6df1` (Tarefa 001), `ac297f12` (Tarefa 002) e `a4ffca6d` (Tarefa 001.1). |
| Histórico de versões / changelog | `CHANGELOG.md` é o do **upstream** (Keep a Changelog + SemVer), vai até `[5.2.2]`, e `[Unreleased]` está vazio: **nenhuma das 399 alterações do fork foi registrada nele**. |
| Relação versão × migration × tag × commit | Não há relação formal. A **migration** usa timestamp próprio (tabela `migrations`; hoje `20261225020000`). As **tags** são por tarefa (`tarefa-001-implantada`, `tarefa-002-implantada`, `tarefa-002-os-visualizacao-implantada`, `tarefa-001-1-implantada`), não por versão. O **commit** é identificado em `codigo.txt` e `release-git.txt` (estavam desatualizados). |
| "5.0.53", "5.0.54" ou equivalente | **Não encontrei em lugar nenhum**: nem no código, no histórico Git (conteúdo e mensagens), na documentação, nos registros do workspace ou no AI Memory. As únicas versões 5.0.x do repositório são `5.0.0` e `5.0.1`, entradas do CHANGELOG do upstream (out/2026). Se esses números vêm de outra fonte (por exemplo um registro seu), preciso que o proprietário indique qual. |

### Divergência encontrada
A tela **Configurações → Atualização** (`Mapos::atualizacao`) consulta as releases do **upstream** e compara com `app_version`. Como o fork declara 5.2.2 e o upstream já publicou v5.3.0 a v5.3.4 (e a série 6.0.0), a tela pode mostrar essas releases como "atualização disponível" para o MapOS 5 Personalizado. A aplicação está bloqueada (403), portanto **não há risco de sobrescrever o código**, mas a informação é enganosa. `UPDATER_PRERELEASES=false` em produção.

## 2. Proposta de padrão permanente (para aprovação)

**Princípios:** a versão pública mede **lançamentos em produção**, não commits, tentativas de correção nem laboratório; a base do upstream continua visível; usa a estrutura existente (`app_version`, CHANGELOG, tags, `codigo.txt`/`release-git.txt`).

1. **Formato:** `app_version = <base do upstream>.<N>` — por exemplo `5.2.2.1`, `5.2.2.2` — em que **N** é o contador de lançamentos do Personalizado sobre aquela base. Ordena corretamente no `version_compare` do PHP (`5.2.2 < 5.2.2.1 < 5.2.3`). Quando o upstream for incorporado de forma deliberada, a base muda (por exemplo `5.3.4.1`) e N reinicia.
   - *Alternativa B:* `5.2.2+pers.N` (SemVer estrito, metadado de build); o `version_compare` do PHP trata o sinal `+` de forma menos previsível.
   - *Alternativa C:* uma linha própria (por exemplo `5.0.N`), se o proprietário já usa uma numeração que queira manter; exige que ele informe o número de partida.
2. **Quando incrementa:** somente numa **janela de implantação em produção** bem-sucedida e autorizada. Uma implantação pode reunir várias tarefas. Commits, PRs, testes, laboratórios e retentativas **não** incrementam.
3. **Primeiro número:** o próximo lançamento será `5.2.2.1`. **Sem numeração retroativa:** as quatro implantações anteriores ficam registradas pelas tags de tarefa, na tabela de "linha do tempo pré-versionamento" do changelog do Personalizado.
4. **Registro:** um arquivo próprio `CHANGELOG-PERSONALIZADO.md` (Keep a Changelog), para não conflitar com o `CHANGELOG.md` do upstream. Cada lançamento registra versão, data, tarefa(s), commit de código, migration, tag e backup da janela.
5. **Tags:** a tag anotada `v5.2.2.N` aponta para o **commit de código implantado** (o merge do PR). A tag `tarefa-…-implantada` continua existindo, por tarefa. Tags existentes nunca são movidas.
6. **Identificação operacional:** `codigo.txt` e `release-git.txt` recebem o SHA completo do commit de código implantado; commits só de documentação posteriores **não** os alteram. O HEAD do GitHub pode estar à frente por documentação; isso é registrado, não corrigido.
7. **Conferência cruzada na janela:** `app_version` (arquivo implantado) = versão da tag = entrada do changelog = `codigo.txt`. Qualquer divergência interrompe o encerramento.

### Automação (proposta, não implementada)
- `tools/preparar-release.sh <N>` (no repositório): exige árvore limpa, grava `app_version` com a mesma expressão que o atualizador já usa, cria a entrada do `CHANGELOG-PERSONALIZADO.md` a partir de um modelo e faz o commit `chore(release): 5.2.2.N` **dentro do PR da implantação** (o `config.php` é parte do delta).
- No procedimento da janela: depois de conferir os hashes, um passo grava `codigo.txt`/`release-git.txt`, cria e publica a tag `v5.2.2.N` e confere a igualdade do item 7. Esse passo é `fail-closed`.
- Para a tela "Atualização": decisão do proprietário entre (a) manter, (b) ocultar as releases do upstream e mostrar apenas a versão do Personalizado, (c) apontá-la para o próprio repositório. Qualquer opção altera código e exige um PR separado.

### O que precisa ser aprovado
1. O formato (A, B ou C) e, se C, o número de partida.
2. O arquivo `CHANGELOG-PERSONALIZADO.md` separado do upstream.
3. A automação `tools/preparar-release.sh` e o passo de tag/identificação na janela.
4. O que fazer com a tela "Atualização".
