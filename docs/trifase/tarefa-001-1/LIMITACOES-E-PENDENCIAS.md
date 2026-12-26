# Tarefa 001.1 — Limitações e pendências (v4.1, atualizado após a implementação, 25/12/2026)

> **Atualização:** a implementação existe e foi homologada em laboratório (PR #17). Os itens 1 e 2 abaixo valem para a **especificação**; para a implementação, o que continua não provado é: o sistema de produção real, o `tools migrate` em produção, a renderização real do PDF do relatório e a persistência após reinício. Veja [PLANO-IMPLANTACAO.md](PLANO-IMPLANTACAO.md).

Este arquivo existe para que o revisor externo saiba o que **não** foi provado e o que ainda depende do proprietário.

## 1. O que NÃO foi provado
1. **Nada foi executado em MySQL nem no sistema real.** São regras, impactos e um protótipo estático (HTML). O código da aplicação (commit base `39f2698a`, igual ao de produção `ac297f12` em `application/`) **não foi alterado**.
2. O protótipo é derivado do HTML real da página, mas **não é o sistema**: a lógica (validações, estados, reversões, perfil Técnico) é JavaScript de demonstração. Os 190 testes do protótipo provam o comportamento **do protótipo**, não o do sistema.
3. As afirmações sobre o código (por exemplo, "o acerto do cancelamento regrava `bruto_c/desconto_c`", "os relatórios nativos filtram por vencimento", "a reversão atual não suporta os novos tipos") foram **lidas no código e conferidas pelo Sol**, sem teste de execução.
4. Valores dos casos reais (OS 39 e OS 24) vieram de um backup restaurado em laboratório isolado (somente leitura). **Nenhum dado real ou pessoal está neste repositório.**

## 2. Limites das revisões
- **Sol (revisão independente de texto, código e consultas somente leitura):** não executou operações novas e não avaliou pixels. As últimas edições de redação foram aplicadas **depois** de cada parecer; a rodada final cobre a ratificação v4.1 (ver [REVISOES.md](REVISOES.md)).
- **Luna (revisão visual):** feita em **contexto único (DEGRADED)** e só sobre imagens. **O estado CL3 e a nota da lista LST (v4.1) não passaram por ela.** A rolagem funcional não é verificável por PNG (foi testada no navegador).
- **Não houve homologação visual do proprietário** nem revisão independente externa até esta publicação.

## 3. Pendências do proprietário
- **Homologação visual** do protótipo (layout das telas, documentos do cliente, relatório, lista) e a autorização expressa de implementação em laboratório.
- Os pontos P1 a P7 já foram **ratificados**; o layout de P3 (coluna "Descontos" e bloco informativo) fica sujeito à homologação visual.

## 4. Itens técnicos que a implementação terá de resolver (apontados pelo Sol como bloqueantes **para implementar**, não para apresentar)
- Composição quando há garantia ou cobrança cancelada e a **fonte imutável do valor original** (obrigação formalizada pelo módulo, não regravada pelo acerto; legado = bloco atual).
- **Reversão por tipo** (`desconto` e `forma`) no modelo financeiro, sem a regra `valor ≤ saldo` e sem reprojetar recebimento onde não há.
- **Acerto do cancelamento da OS** (D11): descontos entram uma única vez; devolução `max(0, recebido líquido pré-acerto − valor final)` com a diferença exata exigida pela T001; preservar as recusas atuais (garantia ativa; cobrança já cancelada).
- **Paridade** entre `resumo()`, `resumos()` (SQL em lote), a projeção independente da busca (`Trifase_financeiro_busca`) e a composição.
- **Forma efetiva** resolvida num único ponto (projeção, recibo reemitido, histórico, correções de valor); a devolução mantém forma própria.
- **Datas de caixa:** os eventos `desconto` e `forma` não entram no `MAX(data_evento)` que limita devoluções.
- **Relatório personalizado:** grão do bloco informativo (um por desconto vigente), filtros e XLS; o relatório rápido (que compartilha o modelo) não recebe o bloco.
- **Filtro "Transferência"** nos relatórios sem alterar a constante nativa.
- **Efeito visível sobre a T001** (P1): OS com garantia ou cobrança cancelada **sem desconto** passam a mostrar a composição quando há fonte confiável; os testes e telas da T001 que assumem o bloco atual precisarão de atualização (`TrifaseFinanceiroClienteTest`, `TrifaseFinanceiroClienteViewTest`, `TrifaseImpressaoTest`, `TrifaseCancelarCobrancaEstornoTest` e um teste responsivo da lista).
- **Fonte imutável do valor original:** identificar o acerto de cancelamento da OS confirmado e a origem da obrigação; `total_original_c` não é fonte histórica.
- **Correções sucessivas da forma** (RF7/RF8): a forma efetiva e a indicação do recibo seguem a última correção vigente.
- **Ocultação de "Num. Garantia":** confirmar no sistema real a largura (978 px), o ponto de quebra do cartão móvel e a condição `$filtrarFinanceiro`.

## 5. Riscos conhecidos
- **Voltar só o código** depois do primeiro uso das novas operações **não é seguro**: o código antigo ignoraria os descontos (o cliente veria "Total cobrado R$ 50,00") e a forma materializada divergiria do recibo. A volta segura é corrigir para frente ou restaurar código, banco e arquivos do mesmo ponto (mesmo critério da T001).
- A lista real "Financeiro das OS" **já excede a largura** a 1280 px (1027 px em 978 px); a coluna nova só cabe com a ocultação responsiva de "Num. Garantia" (autorizada pelo proprietário).
- Relatórios já emitidos mudam quando gerados de novo (limite já aceito na T001); o sistema não guarda cópia de emissões (P6).

## 6. O que o revisor externo pode contestar (sugestão)
Contradições entre RD/RF/RV/RC/RR e as decisões D01–D14; promessas que o código não sustenta; casos financeiros não cobertos (garantia + desconto + reversão); risco de dupla contagem; vazamento de dado interno ao cliente; e qualquer ponto em que o protótipo não represente a regra escrita.
