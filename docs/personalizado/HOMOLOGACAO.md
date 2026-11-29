# Testes e homologação

Guia baseado no workflow real do CI, manifestos de dependências e evidências HGT016. Executar em checkout limpo do SHA candidato, preferencialmente laboratório descartável, sem dados reais. Não confundir testes de unidade/SQLite com MySQL/HTTP em produção.

## 1. Preparação

PHP 8.5, Composer 2, extensões requeridas, Node 22+ e dependências instaladas pelos lockfiles. Não atualizar lockfiles como efeito colateral de um teste. Para reproduzir os testes do projeto:

```sh
composer install --no-interaction --no-progress
composer validate --no-check-all --no-check-publish
composer install --dry-run --no-interaction --no-scripts
application/vendor/bin/php-cs-fixer fix --dry-run --diff
composer analyse
composer audit --abandoned=report
composer test
npm ci
npm audit --audit-level=high
npm run build
npm run test:js
git status --short
```

Comandos no laboratório/checkout, não na aplicação servida. O formatador acima é dry-run; `composer format` escreve arquivos, devendo ser usado somente em escopo autorizado. O lint PHP completo segue o comando e exclusões em [ci.yml](../../.github/workflows/ci.yml). Não incluir logs gerados e dependências de runtime na análise como se fossem fontes rastreadas.

## 2. Gates do GitHub Actions

| Job | Evidência esperada |
| --- | --- |
| Lint (php -l) | Sintaxe e Composer/lock válidos |
| Lint (php-cs-fixer) | Dry-run sem arquivos a corrigir |
| Análise estática (PHPStan) | Sem erros novos frente ao baseline existente |
| Dependências (composer audit) | Sem falhas do audit |
| Testes (PHPUnit) | Suíte executada e aprovada, não apenas job pulado |
| Build de CSS | Build e audit npm, sem CSS compilado divergente |

Todos os jobs aplicáveis devem passar no candidato exato antes do release. Confirmar também a execução na branch principal após integração. O HGT016 teve uma falha de formatação após o primeiro deploy; foi corrigida sem alterar lógica e a lição é não omitir o gate de estilo. Não mascarar falhas mudando regras ou baseline.

## 3. Testes por risco

| Área | Positivos e negativos mínimos |
| --- | --- |
| OS / cliente | Criar/editar/finalizar autorizado; negar troca de dono incompatível, finalização usando autorização de cliente antigo, usuário sem permissão. |
| Orçamento | Publicar/consultar/decidir; versão obsoleta, revogação, dono errado, repetição idempotente, segunda decisão, concorrência entre canais. |
| Financeiro | Parcial, quitação, correção, centavos, desconhecido, dupla submissão, inconsistência de legado. |
| Estoque | Entrada/saída/contagem, saldo insuficiente, concorrência, custo histórico e correção. |
| Entrega/garantia | Retirada com confirmação, terceiro, correção, prazo preservado, novo retorno, troca/devolução autorizada. |
| Cancelamento | Solicitação não altera estoque/financeiro; conferência técnica e financeira separadas, invalidação por mudança relevante, sem dupla devolução. |
| Portal | Dono correto, filtros, resumo, versão publicada, mídia publicada; IDs de outro cliente e anexos privados negados. |
| Segurança | CSRF, autorização de método, sessão, escaping, ausência de token em logs/URLs novas, sem cache compartilhado. |
| Interface | Desktop/mobile, tabela completa, ações acessíveis, prévia/download separados, impressão sem regressão. |

Testar mutações concorrentes no motor MySQL usado em implantação, não apenas por chamada serial. Verificar o efeito persistido: evento único, contagem, saldo e ausência de mutação em falha. Não comparar apenas texto de resposta.

## 4. Testes específicos de portal

Scripts presentes em [tests/e2e](../../tests/e2e/):

- `npm run test:e2e:portal-media` — mídia HTTP agregada.
- `npm run test:e2e:portal-orcamento` — orçamento autenticado.
- `npm run test:e2e:orcamento` — canais e regularização após entrega.
- `portal-transport.cjs`, `portal-transport-security.cjs`, `portal-transport-contract.cjs` — contratos e transporte; ler requisitos de cada script antes de executar.
- [TRANSPORT_MIGRATION.md](../../tests/e2e/TRANSPORT_MIGRATION.md) explica a substituição da suíte antiga de token no path.

Usar endpoints, contas fictícias e configuração do laboratório exigidos pelos scripts; não apontar inadvertidamente para produção. O servidor/proxy real precisa de teste separado autorizado.

Smokes de transporte: raiz com fragmento troca para URL limpa; A→B no mesmo navegador mostra somente B; sem fragmento retoma sessão válida; inválido não recai na sessão anterior; rotação/revogação/expiração retornam 410; IDs de outro cliente 404; imagem 200; vídeo Range 206; HEAD sem corpo; cache privado/no-store e CDN DYNAMIC/BYPASS, sem HIT/Age. Testar link individual legado sintético separado. Não coletar tokens em evidências.

## 5. Homologação visual e manual

Registrar revisão, viewport, condição, perfil de teste e captura. Conferir a tabela em desktop, largura de celular, contraste, navegação, foco e controles; não concluir que artefato de captura full-page é defeito sem reproduzir no viewport. Usar navegador real para mídia/fluxos quando necessário.

Pendências manuais da release HGT016 (não comprovadas na produção):

1. Com conta de cliente autorizada para OS sintética/descartável, abrir a versão publicada própria e decidir; conferir exatamente um evento. O replay exato da mesma chave deve ser idempotente; nova chave para segunda decisão deve ser recusada. Não realizar experimentos em orçamento real.
2. Como administrador autorizado, gerar, renovar e revogar link agregado de teste; conferir o acesso anterior invalidado e novo válido, lista e impressão. Remover apenas fixtures autorizadas, sem apagar auditoria existente.
3. Se relevante, validar navegador interno de aplicativo de mensagens em dispositivo real; atualmente não homologado.

Não solicitar senhas em Git/relatórios. Se não houver conta segura, manter o item como não executado.

## 6. Recibo e interpretação

Registrar SHA, ambiente e versões, comandos, resultados, contagem de testes/asserções, casos ignorados e falhas, baseline comparável, mudanças, evidências, bloqueios e decisão. Um teste reexecutado em ambiente diferente não substitui automaticamente a evidência anterior.

Na HGT016, o CI final passou 6/6 no commit implantado. Uma repetição local posterior do PHPUnit apresentou 12 erros e 4 falhas em bootstrap/get_instance/sqlite; isso ficou documentado, não se declarou toda suíte local verde. Os ensaios do laboratório e os smokes de produção têm escopos distintos. Ver [RELEASES.md](RELEASES.md).

Referências de homologação anteriores: [roteiro histórico](../trifase/ROTEIRO_HOMOLOGACAO.md), [revisão corretiva PR4](../revisao-corretiva-pr4.md), [evidências de comunicação](../evidencias-orcamento-comunicacao.md), [aceite HGT016](../trifase/ACEITE_HGT016_9783F4DD.md).
