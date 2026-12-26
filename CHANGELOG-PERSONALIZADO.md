# Changelog do MapOS 5 Personalizado

Registro dos **lançamentos em produção** do MapOS 5 Personalizado. É separado do `CHANGELOG.md`, que é o do Map-OS oficial (upstream) e não deve receber as alterações deste produto.

## Convenção de versão

- Formato `<versão oficial de origem>.<N>`, por exemplo `5.2.2.1`. É uma **convenção própria, não SemVer estrito**: serve para ordenar os lançamentos do Personalizado entre si e não deve ser comparada com as versões do upstream.
- As três primeiras partes são a versão oficial do Map-OS usada como base (`app_version`, em `application/config/config.php`). **N** conta os lançamentos do Personalizado em produção sobre essa base.
- N só sobe numa **implantação autorizada em produção**. Commits, PRs, testes, documentação, laboratórios e limpeza de branches não mudam a versão. Não existe numeração retroativa.
- A versão fica em `application/config/versao_personalizada.php` (arquivo que o upstream não possui). Se a base oficial mudar, a versão é refeita de propósito e N volta a 1.
- Cada lançamento é conferido depois da implantação (`php scripts/release/release.php conferir …`): versão instalada = tag de lançamento (sem o `v`) = título desta entrada, e SHA implantado = commit da tag = `codigo.txt` = `release-git.txt`. O SHA do commit do próprio lançamento **não** é escrito aqui (um commit não pode conter o próprio hash): ele fica no manifesto pós-implantação.

## [Não lançado]

## [5.2.2.1] - em preparação

Primeiro lançamento sob esta convenção. Tag de lançamento prevista: `v5.2.2.1`.

### Adicionado
- Versão do Personalizado exibida no login, no rodapé e no menu (`5.2.2.1`), mantendo a versão oficial de origem (`5.2.2`) identificada.
- Tela "Atualização" com rótulos separados: versão instalada do Personalizado, base oficial de origem e versão oficial consultada (upstream). A aplicação de releases oficiais continua bloqueada.
- `scripts/release/release.php`: prepara a versão e confere as igualdades de um lançamento.

## Linha do tempo anterior ao versionamento

Implantações anteriores à convenção. Todas rodaram com `app_version` `5.2.2` e **não receberam número do Personalizado** (sem numeração retroativa). Identificadas apenas pela tag da tarefa e pelo commit de código.

| Tag da tarefa | Commit de código | Data | Origem |
|---|---|---|---|
| `tarefa-001-implantada` | `95bc6df1` | 24/12/2026 | PR #10 — cancelamento de cobrança, estorno e reversão financeira |
| `tarefa-002-implantada` | `bc1f3d33` | 24/12/2026 | PR #14 — identificação da OS (versão **anterior** à visualização da OS) |
| `tarefa-002-os-visualizacao-implantada` | `ac297f12` | 25/12/2026 | PR #15 — visualização da OS e edição de itens |
| `tarefa-001-1-implantada` | `a4ffca6d` | 25/12/2026 | PR #17 — descontos e correção da forma de pagamento |

As tags não seguem uma regra única de "uma tag por tarefa concluída": `tarefa-002-implantada` aponta para a identificação da OS e a visualização tem a sua própria tag. As tags existentes não são movidas nem recriadas.
