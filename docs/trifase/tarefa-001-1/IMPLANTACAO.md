# Tarefa 001.1 — Registro da implantação em produção (25/12/2026)

**Resultado:** implantada. Tag `tarefa-001-1-implantada` → `a4ffca6d6b351528d06144edd87739d31963b4d4` (merge commit do [PR #17](https://github.com/rcdenes777/MapOS-5-Personalizado/pull/17); pais `39f2698a` e `b67d27d2`). Plano seguido: [PLANO-IMPLANTACAO.md](PLANO-IMPLANTACAO.md).

| Item | Resultado |
|---|---|
| Código | 25 arquivos (23 alterados + 2 novos) aplicados sobre a base `ac297f12`, hash conferido contra o commit (25/25); base conferida antes (23/23 iguais). Sem `composer install`. |
| Migration | `20261225020000`: `migrations` de `20261225010000` para `20261225020000`; grupo Administrador (o único) de 61 para 63 chaves (`concederDesconto`, `corrigirFormaPagamento`); demais permissões preservadas. |
| Indisponibilidade | **79 s** (nginx parado 23:52:53, reaberto 23:54:12). O php-fpm ficou parado por menos tempo. A estimativa do plano era de 10 a 15 minutos. |
| Backup da janela | `backup/v5/mapos-v5-2026-12-25.tar.gpg`, 579.819.212 bytes, SHA-256 `e66c3fa0ef42a7acef37616e220b27f8053f3c800ee3bcda87597685d4324320`; gpg e tar abrem; cópia no segundo disco conferida pelo script. Pacote anterior do dia preservado (`…-pre-a4ffca6d`). Snapshot do código: `app.pre-a4ffca6d-20261225-235341`. |
| Antes × depois | Fotografia SQL (contagens, somas e hash de obrigações, eventos, lançamentos, projeções e OS) e probe CLI somente leitura (resumo por OS pelo código da aplicação): **as únicas diferenças** são a versão da migration e o JSON do grupo Administrador. 17 obrigações com resumo idêntico, 35 lançamentos, 21 eventos, 0 eventos `desconto`/`forma`. |
| OS 39 e 24 reais | Intactas: hash dos eventos, obrigações e lançamentos idênticos antes e depois. |
| Smoke | painel 307, login 200, público 200; log da janela sem ERROR/WARNING; três containers em execução. Conteúdo: bloco financeiro do cliente renderizado por CLI para as 17 OS e os 18 recibos conferidos. |
| Backup automático | Timer religado às 23:54; execução das 00:00 conferida (journal: pacote verificado e copiado ao segundo disco; `mapos-v5-2026-12-26.tar.gpg`, 579.860.190 bytes). |
| CI do merge | PHPUnit, PHPStan e `php -l` passam. Três jobs falham **igualmente na base** `39f2698a`: ver abaixo. |

## Efeito visível ratificado
A OS real **26** (cobrança cancelada, origem `novo`, sem acerto confirmado) passa a mostrar a composição: valor original R$ 150,00, cobrança cancelada R$ 150,00, valor final R$ 0,00. É o efeito de P1. Os valores financeiros dela não mudaram.

## Débitos técnicos pré-existentes do CI (registrados separadamente, não resolvidos)
| Job | Causa | Gravidade | Relação com a implantação |
|---|---|---|---|
| Dependências (`composer audit`) | `guzzlehttp/guzzle` (1 **alta**: cabeçalho de proxy em servidores CLI; 1 média e 3 baixas), `guzzlehttp/psr7` (média), `setasign/fpdi` (2 médias, negação de serviço), `vlucas/phpdotenv` (1 média, 3 baixas) | nenhuma crítica; 1 alta | nenhuma: `composer.lock` não mudou; a alta afeta servidores CLI, não o PHP-FPM web |
| Build de CSS (`npm audit`) | `domutils` (**alta**, vários) e `css-what` (moderada), dependências de build via `svgo` | 2 altas, 2 moderadas; nenhuma crítica | nenhuma: ferramenta de build, não vai para produção |
| Lint (php-cs-fixer) | `tests/Integration/TrifaseOrcamentoMysql.php` e `tests/Unit/TrifaseCancelamentoEntregaTest.php` fora do padrão | estilo | nenhuma |

Corrigir esses débitos depende de decisão do proprietário.

## Limites
- Não foram criados lançamentos fictícios em produção, nem sessão administrativa sintética; a validação de conteúdo foi por CLI somente leitura. O primeiro uso real das duas operações será do proprietário, pela interface, como administrador.
- Rollback só de código vale **apenas** enquanto não existirem eventos `desconto`/`forma`; depois do primeiro uso real, ver o §6 do plano.
