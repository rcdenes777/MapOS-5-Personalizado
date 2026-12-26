# Tarefa 001.1 — Descontos e correções de pagamentos (especificação v4.1)

**Versão: v4.1 — 25/12/2026 — IMPLANTADA EM PRODUÇÃO (tag `tarefa-001-1-implantada`, PR #17, merge commit `a4ffca6d`).** Registro em [IMPLANTACAO.md](IMPLANTACAO.md).
A implementação foi homologada e **implantada** (PR [#17](https://github.com/rcdenes777/MapOS-5-Personalizado/pull/17)). Esta pasta contém documentos, o protótipo com dados fictícios e evidências; o plano está em [PLANO-IMPLANTACAO.md](PLANO-IMPLANTACAO.md) e o resultado da implantação em [IMPLANTACAO.md](IMPLANTACAO.md). O commit que contém esta versão é o da cabeça da branch `docs/tarefa-001-1-especificacao` (o SHA completo está na mensagem de publicação e no histórico da branch).

## Os casos que motivam a tarefa
- **OS 39:** valor original R$ 50,00, recebido R$ 40,00 em dinheiro, desconto concedido R$ 10,00 depois da aprovação do orçamento e da entrega; saldo final R$ 0,00 (Quitado).
- **OS 24:** R$ 150,00 recebidos em 24/12, registrados como Pix e pagos em dinheiro; corrigir a forma sem devolução fictícia, sem novo recebimento e sem mudar a data.

## Ordem de leitura sugerida (para o revisor externo)
1. [REGRAS-E-IMPACTOS.md](REGRAS-E-IMPACTOS.md) — arquitetura lida no código, regras de negócio (RD desconto, RF forma, RV visão do cliente, RC comuns, RR relatórios), efeitos financeiros nos dois casos, impactos por área, as 14 decisões, o confronto entre decisões e o plano de provas.
2. [DECISOES-14.md](DECISOES-14.md) — as 14 decisões (assunto, regra, alternativas, recomendação, consequências, situação) e os pontos complementares P1–P7 ratificados.
3. [INVENTARIO.md](INVENTARIO.md) — o que existe hoje na página "Financeiro da OS", nas visões e documentos do cliente e nos relatórios e listas; onde a garantia continua acessível.
4. [prototipo/index.html](prototipo/index.html) + [CAPTURAS.md](CAPTURAS.md) — protótipo e galeria de imagens (todos os estados em 1280 e 390 px, claro e escuro).
5. [REVISOES.md](REVISOES.md) — o que o Sol (independente) e a Luna (visual) apontaram, rodada a rodada, e como foi tratado.
6. [LIMITACOES-E-PENDENCIAS.md](LIMITACOES-E-PENDENCIAS.md) — o que **não** foi provado e o que depende do proprietário.
6b. [PLANO-IMPLANTACAO.md](PLANO-IMPLANTACAO.md) — delta de 25 arquivos, ensaio em cópia isolada, janela, comparação financeira, rollback e indisponibilidade estimada (preparado, **não executado**).
7. [testes/](testes/) — resultado e script dos testes do protótipo (190 verificações).
8. [capturas-atual/](capturas-atual/) — páginas reais atuais (laboratório sintético) para comparar o padrão visual.
9. Agenda oficial: [CRONOGRAMA.md](../catalogo-tecnico/CRONOGRAMA.md); base da Tarefa 001: [CANCELAMENTO_COBRANCA_ESTORNOS.md](../CANCELAMENTO_COBRANCA_ESTORNOS.md).

## Como abrir o protótipo
O GitHub mostra HTML como código. **Baixe `prototipo/index.html` e abra no navegador** (arquivo único, sem servidor e sem internet). A barra superior troca o estado: Financeiro da OS (OS 39 antes e depois, descontos sucessivos, OS 24 antes e depois, reversões e bloqueios, sem recebimento, cobrança cancelada, OS cancelada), documentos e visões do cliente (portal e link público, impressão A4 e cupom, recibos) e relatórios e listas (D06). O seletor "Perfil" mostra o que o técnico enxerga; o botão de tema alterna claro e escuro. Quem não puder abrir o HTML encontra todas as telas em [CAPTURAS.md](CAPTURAS.md).

## Estado em uma frase
As 14 decisões estão aprovadas e P1–P7 ratificados; a implementação foi homologada funcionalmente (laboratório HTTPS, parecer externo **CONFERE COM RESSALVAS, sem bloqueantes**). **Implantada em 25/12/2026; as correções financeiras das OS 39 e 24 serão feitas pelo proprietário pela interface.**

## O que não está aqui
Backups, bancos de dados, credenciais, fotografias de clientes e dados pessoais. Os dados do protótipo são fictícios, com os valores financeiros dos dois casos.
