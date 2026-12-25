# Tarefa 001.1 — Relatório das revisões (25/12/2026)

**Estado: especificação.** Nada foi implementado. Nenhuma migration, banco ou registro financeiro real foi alterado. Os dados do protótipo são fictícios, com os valores e as formas reais dos dois casos (OS 39 e OS 24).

## Sol (revisão independente das regras e dos impactos)

| Rodada | Texto revisado | Veredito | O que apontou e como foi tratado |
|---|---|---|---|
| 1 | v1 | **NÃO CONFERE** para aprovar como estava | Confirmou os dois casos no banco. Apontou: relatórios nativos filtram por **vencimento** (e não por pagamento); o **acerto do cancelamento** regrava `bruto_c/desconto_c` e descontaria duas vezes; a **reversão** atual não suporta os novos tipos; a busca recalcula o total à parte em SQL; atualizar só `lancamentos.forma_pgto` não basta (recibo, correção de valor, devolução com forma própria); data do último evento (`MAX(data_evento)`); "Transferência" fora do filtro nativo. O Farol conferiu cada ponto no código antes de aceitar; todos procederam e foram incorporados |
| 2 | v2 | **CONFERE COM RESSALVAS** para apresentar (não autoriza implementar) | Sete ressalvas (acerto, reversão, elegibilidade F6/F7, conciliação, replay, relatórios por critério de data, recibo, plano de provas). Incorporadas na v2.1 |
| 3 | v3 (decisão do cliente ver original/desconto/final) | **CONFERE COM RESSALVAS** para apresentar **como decisões pendentes** | Fonte e composição do "valor original", listas e totais do cliente (portal soma todas as OS; link público soma as da página), recibo (fluxo separado, identificador e avisos da T001), F8 contra decisão 13, decisão 5 e D4. Incorporadas na v3.1 |
| 4 | v3.1 | Mantém **CONFERE COM RESSALVAS** para apresentar | Ajustes de redação em A2 (composição só quando fecha, com a escolha de linhas pendente), agregado misto, inventário do recibo, F8/V6 citando 13a/13b, D4 e decisão 10 como "proposta a confirmar". Aplicados |

Limites declarados pelo Sol: revisão de texto, código e consultas somente leitura; **sem reteste em runtime e sem reler o protótipo** nas últimas rodadas. Ele não releu o texto depois do último ajuste de redação (rodada 4), aplicado conforme a orientação dele.
Itens que o Sol marcou como **bloqueantes para implementar** (não para apresentar), já descritos nas regras: definir a composição quando houver garantia ou cancelamento, e a fonte do original; reversão por tipo; acerto do cancelamento (D10); paridade entre `resumo`, `resumos` em SQL e busca; forma efetiva num único ponto; datas de caixa (C5).

## Luna (revisão visual do protótipo)

Revisão em **contexto único (DEGRADED)**: só avalia imagens, sem independência de contexto.

| Rodada | Resultado |
|---|---|
| 1 | Padrão visual das seções novas **CONFERE**. Defeitos do protótipo: texto do recebimento cortado a 390 px; confirmação sem estado consistente nas capturas; barra de demonstração escondida pelo menu; "Corrigir/Estornar" só como cartão-resumo. Todos corrigidos |
| 2 (reconferência) | Quatro itens CONFERE; ressalvas: confirmações só habilitadas nas capturas; "X0" sem "Registrar recebimento" (comportamento existente da página real, fora da tarefa) |
| 3 (esta etapa: cliente, documentos, novos estados, validações, perfil Técnico) | Ressalvas e divergências: resumo sem "Valor original"; tabela A4 a 390 px sem indicação de rolagem; barra pouco visível no escuro; capturas de confirmação desabilitada. Corrigidos |
| 4 (segunda passagem) | **CONFERE** nos quatro itens: resumo com cinco valores, pílula "Parcialmente paga" no escuro, dica de rolagem do A4, barra visível, confirmações desabilitada × habilitada nos dois tamanhos. Observação: "X0" sem "Registrar recebimento" é comportamento existente |

Padrão observado e não alterado: o rótulo de botão desabilitado no tema escuro é apagado (classes `disabled:*` do próprio app).

## Verificações do Farol

- Teste de navegador do protótipo: **141 de 141** verificações passam (15 estados; validações do desconto; justificativa e `SIM, CONFIRMO`; reversões e seus bloqueios; perfil Técnico; conteúdo dos documentos do cliente sem dados internos; barra de demonstração; ausência de rolagem lateral e de ids duplicados; console e rede sem erros).
- Os checks que eram frouxos foram endurecidos; o teste prova o comportamento do **protótipo**, não do sistema.
- O protótipo foi derivado do HTML real da página (laboratório sintético, código `39f2698a`), com CSS, fontes e ícones embutidos.

## Ressalvas e limites ainda existentes

1. **Nada foi provado em MySQL nem no sistema real:** são regras, impactos e protótipo estático.
2. Oito decisões do proprietário em aberto (6, 8, 9, 10, 11, 12, 13a/13b e 14); D4 (desconto que zeraria o total sem recebido) e a escolha das linhas quando houver desconto com garantia ou cancelamento ficam **a confirmar**.
3. O esclarecimento A1 (valor original = valor acordado da obrigação, `bruto − desconto`) e A2 (composição só quando fecha) são propostas do Farol, revisadas pelo Sol, **sem decisão do proprietário**.
4. O protótipo é um **único arquivo HTML**; o GitHub o exibe como código. Para navegar, baixe o arquivo e abra no navegador; as capturas em `capturas/` mostram cada estado.
5. A reversão só do código, depois do primeiro uso das novas operações, **não é segura** (o código antigo ignoraria descontos e mostraria "Total cobrado R$ 50,00" ao cliente); critério igual ao da Tarefa 001.
