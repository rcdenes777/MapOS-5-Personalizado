# Tarefa 001.1 — Plano de implantação (preparado e EXECUTADO em 25/12/2026; resultado em [IMPLANTACAO.md](IMPLANTACAO.md))

**Estado:** preparado. Merge e implantação dependem de autorização expressa do proprietário, para cada operação. Este plano segue o método já usado nas Tarefas 001 e 002 (`mapos5-operations`, `references/deploy.md`). Nada aqui toca produção, banco ou dados reais.

## 1. O que será implantado
- **PR:** [#17](https://github.com/rcdenes777/MapOS-5-Personalizado/pull/17) → `v5-trifase`. Commit homologado funcionalmente: `efc8fbe666d12541e914ade8613bec551c8395e8`. O head do PR tem depois mais um commit só de formatação de teste e de documentação; **confirmar o SHA exato imediatamente antes do merge** (`--match-head-commit`).
- **Base em produção:** `ac297f12cce5c1fd9f6b9b8bd787fa72109de8bd` (a `v5-trifase` atual, `39f2698a`, difere dela só em `docs/`).
- **Delta implantável (25 arquivos, 0 remoções, sem mudança de `composer.json`/`composer.lock`/`package*.json`):**
  - 1 migration nova: `application/database/migrations/20261225020000_trifase_permissoes_desconto_forma.php`.
  - 1 view nova: `application/views/trifase/ajustes-pagamento.php`.
  - 22 arquivos alterados em `application/` (controllers `Trifase_financeiro`, `Permissoes`, `Publico_cliente`, `Relatorios`; models `Trifase_financeiro_model`, `Trifase_garantia_model`; library `Trifase_financeiro_busca`; helpers; views do financeiro, recibo, portal, link público, impressões, relatório e lista; `config/permissions_map.php`).
  - 1 arquivo em `assets/`: `assets/js/modules/componentes/confirmacao-digitada.js`. `assets/dist` **não muda** (o build do CSS saiu idêntico).
- `docs/` e `tests/` não vão para o host de produção.

## 2. Estado do CI do PR (honesto)
- Passam: PHPUnit, PHPStan, `php -l`.
- Falham 3 jobs que **já falham na `v5-trifase`** (`39f2698a`), por motivos alheios a esta tarefa: advisories de dependências (`composer audit`, `npm audit` no job de CSS) e 2 arquivos de teste antigos fora do padrão do php-cs-fixer (`tests/Integration/TrifaseOrcamentoMysql.php`, `tests/Unit/TrifaseCancelamentoEntregaTest.php`). O PR não introduz falha nova. Corrigir esses débitos fica fora do escopo e depende de decisão do proprietário.

## 3. Ensaio já feito (cópia isolada com dados reais restaurada do backup; só local)
- **Totais financeiros antes × depois:** as 17 obrigações da cópia têm resumo individual, em lote e projeção do cliente **idênticos** entre o código atual de produção (`39f2698a`) e o novo (mesmo hash de resultado; total R$ 1.425,00, recebido R$ 1.415,00, saldo R$ 10,00). Sem eventos novos, o código novo não muda nenhum número.
- **Migration de permissões:** grupo Administrador de 61 para 63 chaves (`concederDesconto`, `corrigirFormaPagamento`), JSON válido, segunda execução sem efeito, demais chaves e grupos intactos; `down()` recusa de propósito.
- **Não ensaiado:** o comando `tools migrate` da produção em si (a migration foi executada pela classe na cópia real e, pelo fluxo "Atualizar banco" do próprio sistema, no laboratório sintético); persistência após reinício; renderização real do PDF do relatório.

## 4. Janela (ordem; cada passo só com a autorização expressa da operação)
Variáveis e comandos no formato de `references/deploy.md` (`W`, `APP`, `dc` com `-p mapos-v5-trabalho`; sem `name:` no `compose.yml`).

**0. Antes da janela, somente leitura**
1. Confirmar head do PR, CI e ausência de conflito (`gh pr view 17 --json headRefOid,mergeable,mergeStateStatus`).
2. Fotografar o estado financeiro e de negócio, para a comparação final (contagens e somas, sem copiar dados de clientes): `os`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_eventos` (por tipo), `trifase_financeiro_projecoes`, `lancamentos` (soma de valor e de desconto por tipo), `trifase_entregas_eventos`, `trifase_garantia_retornos`, `trifase_os_equipamentos`, `permissoes` (hash do JSON por grupo), tabela `migrations` (esperado: `20261225010000`). **Guardar o resumo por OS** (total, recebido, saldo, situação) das obrigações pelo código atual.
3. Confirmar a flag efetiva do módulo financeiro (`TRIFASE_FINANCEIRO_*`) por leitura sanitizada da configuração, sem expor segredos.
4. Conferir que não existem eventos `desconto`/`forma` (esperado: 0; é pré-condição do rollback só de código, §6).
5. Confirmar que o usuário do proprietário pertence ao grupo Administrador (as novas operações são exclusivas dele).

**1. Merge (autorização separada)**: `gh pr merge 17 --merge --match-head-commit <SHA>` (merge commit, nunca squash). Aguardar o CI de `push` no novo HEAD.

**2. Fechar a entrada e provar quiescência**: parar o timer de backup, `dc stop nginx`, aguardar 20 s e exigir `0` transação, `0` processo ativo e ≥ 600 s desde a última sessão.

**3. Backup novo da janela (não o diário)**: copiar o pacote do dia para `...-pre-<sha-curto>.tar.gpg`, rodar `backup-v5.sh`, exigir `mtime` posterior ao início, registrar o SHA-256 e abrir o gpg.

**4. Código**: `dc stop php-fpm`; snapshot `app.pre-<sha>-<data>`; conferir que os 23 arquivos alterados em produção têm o hash da base `ac297f12` e que os 2 novos não existem; aplicar só o delta (`git archive`); conferir o hash de cada arquivo contra o commit. **Sem** `composer install`.

**5. Migration**: `dc up -d php-fpm` e `docker exec -u www-data … php index.php tools migrate 20261225020000`. Confirmar `migrations` = `20261225020000` e o grupo Administrador com as duas chaves (61 → 63 chaves na cópia; confirmar a contagem real na leitura do passo 0).

**6. Reabrir e conferir**: `dc up -d nginx`; smoke (`painel=307`, `login=200`, `publico=200`); log só com linhas posteriores ao início; probe CLI **somente leitura** (carregar cada model com alias explícito) removido ao final.
- **Comparação antes × depois (critério de aceite):** todas as contagens do passo 0 idênticas; resumo por OS idêntico; `lancamentos` com as mesmas somas; apenas `migrations` e o JSON do grupo Administrador mudaram. Renderizar por CLI (dados reais, leitura) o bloco financeiro do cliente e o recibo de uma OS já paga e conferir que não mudaram.
- **Sem criar registro de teste em produção** e sem login sintético; sem sessão administrativa real, declarar a limitação.

**7. Fechamento**: religar o timer de backup após o smoke; três containers `running`; registrar SHA, versão da migration, pacote de backup, snapshot de código e as limitações no checkpoint; remover cópias de laboratório com dados de clientes (manter só JSON/PNG de evidência).

## 5. OS reais 39 e 24
Nenhum passo da janela as altera: não há script de dados, e a comparação do passo 6 prova que as obrigações, os eventos e os lançamentos delas permanecem idênticos. A concessão do desconto da OS 39 e a correção da forma da OS 24 serão feitas depois **pelo proprietário, pela interface**, como administrador.

## 6. Rollback
1. **Só de código (~3 min), válido apenas enquanto não houver eventos `desconto`/`forma`** (conferir por contagem): parar nginx; restaurar os 23 arquivos da base `ac297f12`; remover os 2 arquivos novos; reiniciar php-fpm e abrir nginx. A migration é aditiva: as duas chaves extras no grupo Administrador são ignoradas pelo código antigo. **Não** rodar `tools migrate` no código antigo.
2. **Depois do primeiro uso real, NÃO voltar só o código** (regra C7 da especificação): o código antigo ignoraria os descontos (o saldo reapareceria) e a forma materializada divergiria do recibo. Nesse caso: corrigir para frente (reverter pela interface, como administrador) ou restaurar código, banco e arquivos do mesmo ponto (perde o que foi feito depois do backup).
3. **Banco, último recurso:** parar nginx e php-fpm, decifrar o pacote da janela, `sha256sum -c`, `DROP/CREATE` com a collation original e importar `banco.sql`. Não usar `restaurar-v5.sh`.

## 7. Estimativa de indisponibilidade
**Cerca de 10 a 15 minutos com o nginx parado** (painel e link público fora do ar), dominados pelo backup novo e pela verificação do pacote; php-fpm parado por 1 a 2 minutos. É uma **estimativa baseada no método das tarefas anteriores, não medida para esta versão**: o tempo real do backup depende do tamanho atual dos dados e será medido na janela.

## 8. Decisões do proprietário já registradas
Reversões de desconto e de correção da forma exclusivas do grupo Administrador; composição financeira de garantias e cobranças canceladas quando há fonte confiável do valor original; homologação funcional aprovada em 25/12/2026.
