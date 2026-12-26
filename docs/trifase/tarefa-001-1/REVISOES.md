# Tarefa 001.1 — Relatório das revisões (até a v4.1, 25/12/2026)

**Estado: especificação.** Nada foi implementado. Nenhuma migration, banco ou registro financeiro real foi alterado. Os dados do protótipo são fictícios, com os valores e as formas reais dos dois casos (OS 39 e OS 24). Antes de aceitar cada achado, o Farol (autor) o conferiu no código ou nos dados; nenhum foi aceito apenas pelo relato do revisor.

## 1. Sol (revisão independente de regras, código e consultas somente leitura)

| # | Texto revisado | Veredito | O que apontou e como foi tratado |
|---|---|---|---|
| 1 | v1 | **NÃO CONFERE** para aprovar como estava | Os dois casos conferem no banco. Lacunas da proposta: relatórios nativos filtram por **vencimento** (a v1 dizia pagamento); o **acerto do cancelamento** regrava `bruto_c/desconto_c` e descontaria duas vezes; a **reversão** atual não suporta os novos tipos; a busca recalcula o total à parte em SQL; atualizar só `lancamentos.forma_pgto` não basta (recibo, correção de valor e devolução com forma própria leem outras fontes); `MAX(data_evento)`; "Transferência" fora do filtro nativo. Todos conferidos no código e incorporados |
| 2 | v2 | **CONFERE COM RESSALVAS** para apresentar | Sete ressalvas (acerto, reversão, elegibilidade, conciliação, replay, relatórios por critério de data, recibo e plano de provas). Incorporadas na v2.1 |
| 3 | v3 (cliente vê original, desconto e final) | **CONFERE COM RESSALVAS** como decisões pendentes | Fonte do "valor original", listas e totais do cliente (portal soma todas as OS; link público soma as da página), recibo como fluxo separado, F8 × decisão 13, decisão 5 e D4. Incorporadas na v3.1 |
| 4 | v3.1 | Manteve **CONFERE COM RESSALVAS** | Ajustes de redação (composição só quando fecha, agregado misto, inventário do recibo, D4 e decisão 10 "a confirmar"). Aplicados |
| 5 | v4 (14 decisões aprovadas; integração aos relatórios e à lista) | **CONFERE COM RESSALVAS** para apresentar à homologação | Devolução do acerto = `max(0, …)` com a diferença exata exigida pela T001; preservar as recusas atuais da T001; "sem recebimento elegível por consequência" não é invariante (exigir a checagem RF6); totais com pendências mudam por consequência; grão do bloco do relatório (um por desconto vigente, só `financeiroCustom`, filtros e XLS); permissão `rFinanceiro`; original só de fonte imutável; agregado misto; RV9; data da correção vigente; P6 não promete consultar arquivo antigo; D14 ratificada em geral. Aplicados |
| 6 | **v4.1** (ratificação P1 a P7 e coluna "Num. Garantia") | **CONFERE COM RESSALVAS** para publicar como candidata à homologação e à revisão externa | **Contradição RF8 × RF7 comprovada:** com correções sucessivas, reverter a última deve deixar a forma e a nota da correção anterior, e só sem correção vigente volta à original. **RV1/P5:** a fonte imutável exige identificar o acerto confirmado e a origem (não basta `origem` diferente de legado); `total_original_c` do helper não é fonte histórica; crédito de garantia só reduz o devido e reembolso/estorno só o recebido líquido. §6: célula sem cabeçalho. RR3: "cabe em 978 px" e o cartão móvel precisam de prova real. Inventário: separar número da garantia, prazo/termo e crédito/reembolso (as impressões **não** mostram o número). Ampliar testes (`TrifaseFinanceiroClienteTest`, `TrifaseFinanceiroClienteViewTest`, `TrifaseImpressaoTest`, `TrifaseCancelarCobrancaEstornoTest`, teste responsivo da lista). **Todos aplicados nesta versão. Conferiu o CL3 no HTML (80−20=60; 80−80=0; legado sem original)** |

**Limites declarados:** o Sol não executou operações novas nem suíte de testes, não avaliou pixels e **não releu os textos depois das correções da rodada 6**. Itens que ele marcou como **bloqueantes para implementar** (não para apresentar) estão em [LIMITACOES-E-PENDENCIAS.md](LIMITACOES-E-PENDENCIAS.md).

## 2. Luna (revisão visual, só sobre imagens)

**Revisão em contexto único (DEGRADED): sem independência de contexto.**

| # | Escopo | Resultado |
|---|---|---|
| 1 | Protótipo inicial | Padrão visual **CONFERE**. Defeitos corrigidos: texto do recebimento cortado a 390 px, confirmação sem estado consistente, barra de demonstração coberta pelo menu, "Corrigir/Estornar" só como cartão-resumo |
| 2 | Reconferência | Quatro itens CONFERE; observação: "Registrar recebimento" ausente em cobrança cancelada é comportamento existente da página real |
| 3 | Cliente, documentos, estados novos, validações e perfil Técnico (v3) | Divergências corrigidas: resumo sem "Valor original"; tabela A4 a 390 px sem indicação de rolagem; barra pouco visível no escuro; capturas de confirmação |
| 4 | Segunda passagem (v3) | **CONFERE** nos quatro itens |
| 5 | Alterações da v4 (lista, relatório, composição com garantia, recibo com indicação, OS cancelada, barra) | **DIVERGE (importante)** em dois itens: coluna nova da lista aparecia como segundo "Total" no cartão móvel (rótulo herdado da célula clonada) e cortava "Acerto financeiro" a 1280 px; relatório PDF a 390 px cortava colunas sem indicar rolagem. Os demais, **CONFERE** |
| 6 | Segunda passagem (v4) | **CONFERE** nos dois itens (rótulo "Descontos"; "Acerto financeiro" e "Ações" visíveis; dica de rolagem do relatório) |

**Não revisados pela Luna (v4.1):** o estado **CL3** (garantia sem desconto, cobrança cancelada sem desconto e obrigação legada) e a nota da lista **LST** sobre "Num. Garantia". Padrão observado e **não alterado**: o rótulo de botão desabilitado no tema escuro é apagado (classes `disabled:*` do próprio app).

## 3. Testes do protótipo (Farol)

- **190 de 190** verificações passam em navegador real (resultado em [testes/resultado-testes-prototipo-v4.1.log](testes/resultado-testes-prototipo-v4.1.log); script em [testes/testar-prototipo.py](testes/testar-prototipo.py)).
- Cobrem: 20 estados em 1280 e 390 px, claro e escuro (sem rolagem lateral, sem ids duplicados, barra de demonstração visível); validações do desconto (vazio, não numérico, zero, negativo, mais de 2 casas, maior que o saldo, 100% sem recebimento); justificativa e `SIM, CONFIRMO`; reversões e bloqueios; perfil Técnico; ausência de dado interno nos documentos do cliente; composição com garantia e cobrança cancelada; legado preserva o bloco atual; lista com coluna "Descontos" e rótulo de célula; relatório com bloco informativo depois dos totais.
- **Limite:** provam o comportamento do **protótipo**, não o do sistema. Duas asserções que eram frouxas foram endurecidas ao longo do trabalho.

## 4. Implementação (25/12/2026, tarde e noite)

| # | Revisão | Resultado |
|---|---|---|
| 7 | **Sol — implementação `bb58b477`** | **NÃO CONFERE.** BLOQUEANTE: salvar o grupo Administrador apagava `concederDesconto`/`corrigirFormaPagamento` (o catálogo de permissões não as conhecia). IMPORTANTES: reversão por tipo só checava a permissão antiga; cartão "Desconto concedido" ausente; histórico da forma sem anterior → nova; consolidado do cliente sem explicar a garantia; coluna "Cliente" do relatório mostrava "OS #…"; vínculo da projeção na correção da forma. **Todos corrigidos** (`159d6b7a`) |
| 8 | Sol — `159d6b7a` | CONFERE COM RESSALVAS: histórico usava o conjunto final de reversões (falso em Pix→Dinheiro→Cartão); reversão da forma sem a checagem de vínculo; tipo vazio no gate; teste D11 com asserção tautológica. **Corrigidos** (`efc8fbe6`) |
| 9 | Sol — `efc8fbe6` | **CONFERE**, sem bloqueante (leitura do delta e dos testes; não reexecutou suíte nem navegador) |
| 10 | Luna — telas reais | 5 itens: 3 CONFERE; DIVERGE: ordem das seções (histórico movido ao fim, como no protótipo) e recibo escuro (artefato da captura: o recibo real é branco). Contexto único (DEGRADED) |
| 11 | **Homologação funcional independente (ChatGPT, navegador, laboratório HTTPS)** | **CONFERE COM RESSALVAS, sem bloqueantes e sem defeito funcional.** Executou: desconto, quitação e reversão; correção da forma e reversão; recibo e histórico; descontos sucessivos e ordem das reversões; bloqueio de desconto integral; cancelamento e reativação da cobrança; bloqueios de cobrança cancelada; confirmação explícita. Permissões do técnico, relatórios PDF/XLS, concorrência, portal e celular ficam amparados pelas evidências do Farol, Sol e Luna |

**Testes (Farol):** PHPUnit completo 2611 OK; PHPStan 0; JS 240; MySQL 8.4 descartável (descontos sucessivos, paridade resumo/lote, **disputa de dois descontos simultâneos: um gravado, um recusado**); navegador real em PC (1280) e celular (390); 403 para não administrador. Roteiros em `testes/tarefa-001-1/implementacao/` (fora do repositório).

**Decisões definitivas do proprietário (25/12/2026):** reversões de desconto e de correção da forma exclusivas do grupo Administrador; composição de garantias e cobranças canceladas quando há fonte confiável; homologação funcional aprovada.

## 5. O que ainda não foi feito
Merge e implantação (dependem de autorização expressa); testes no sistema real de produção; renderização real do PDF do relatório. Ver [PLANO-IMPLANTACAO.md](PLANO-IMPLANTACAO.md) e [LIMITACOES-E-PENDENCIAS.md](LIMITACOES-E-PENDENCIAS.md).
