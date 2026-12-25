# Tarefa 001.1 — Descontos e correções de pagamentos: regras propostas e impactos (v3.1, PARA APROVAÇÃO FINAL)

Status: **PROPOSTA. Nada foi implementado nem alterado em produção.** Base: produção em `ac297f12` (código `39f2698a`); dados lidos no backup restaurado de 25/12/2026 17:00 (laboratório sem rede, somente leitura).
**v3.1:** incorpora as ressalvas da revisão final do Sol à v3 (fonte do valor original, listas e totais do cliente, recibo, decisão 5, F8 e decisão 13). **v3 (25/12/2026):** incorpora a aprovação parcial do proprietário (decisões #1, #2, #3 alterada, #4, #5 e #7), a visão do cliente com valor original, desconto e valor final, a inclusão de "Transferência" no filtro, os documentos do cliente e a tabela completa das 14 decisões (`DECISOES-14.md`). Ainda **não está autorizada a implementação**. A v3 mantém o que a v2.1 incorporou: o parecer independente do Sol sobre a v1 (que não aprovou a proposta como estava) e as ressalvas da confirmação sobre a v2 ("confere com ressalvas para apresentar", não autoriza implementar); v1, v2.0 e pareceres estão preservados em `evidencias/`.

## 1. Casos reais que motivam a tarefa

| | OS 39 | OS 24 |
|---|---|---|
| Situação | Finalizada, faturada | Finalizada, faturada |
| Obrigação | R$ 50,00 (bruto 5000 c, desconto 0) | R$ 150,00 (bruto 15000 c, desconto 0) |
| Recebimento vigente | R$ 40,00 em Dinheiro, pago em 24/12 (evento 21) | R$ 150,00 em Pix, pago em 24/12 (evento 17) |
| Vencimento da cobrança | 23/12 | 07/12 |
| Saldo hoje | **R$ 10,00 em aberto** (lançamento principal 34 ativo, não baixado) | R$ 0,00 (principal 26 inativo) |
| Problema | O desconto de R$ 10,00 foi concedido depois do orçamento e da entrega e não tem onde ser registrado | A forma efetiva foi dinheiro; está como Pix |
| Observação | — | Há um recebimento anterior de R$ 150,00 em Pix (09/12, evento 14) já corrigido por estorno de registro (evento 15, "selecionado OS errada"); **não houve devolução de dinheiro**. Ele não faz parte do caso e não bloqueia a correção do evento 17 |

## 2. O que existe hoje (lido no código)

- A **obrigação** guarda `bruto_c` e `desconto_c` desde a formalização. O saldo sai de eventos em `trifase_financeiro_eventos` (`receber`, `estornar`, `devolver`, `cancelar`, `reverter`). Cada recebimento tem um **lançamento nativo** (projeção em `lancamentos`).
- Fórmula vigente: `valor acordado − abatimento de garantia − valor cancelado − recebido líquido = saldo`.
- Eventos nunca são apagados nem editados; reverter cria outro evento, único por registro, só para administradores.
- **Exceção que importa:** o **acerto de cancelamento da OS** regrava `bruto_c` e `desconto_c` com o valor devido negociado definitivo (a obrigação não é "fixa" nesse caso).
- **O que falta:** (a) reduzir o valor devido depois de haver recebimento (hoje só cancelar a cobrança inteira, com recebido líquido zero, ou o abatimento por garantia); (b) mudar só a forma de um recebimento ("Corrigir recebimento" reduz o valor; "Estornar" devolve dinheiro).

## 3. As quatro operações que não podem ser confundidas

| Operação | Pergunta que responde | Valor devido | Dinheiro recebido | Existe? |
|---|---|---|---|---|
| **Conceder desconto** | "Quanto o cliente deixou de dever por acordo?" | **Reduz** | Nenhum efeito | Nova |
| **Corrigir forma de pagamento** | "Por qual meio o dinheiro realmente entrou?" | Nenhum | Nenhum no valor; **só a forma** | Nova |
| Cancelar cobrança | "A dívida deixou de existir sem receber" | Zera o saldo | Exige recebido líquido zero | T001 |
| Corrigir recebimento / Estornar | "Foi lançado errado" / "o dinheiro voltou ao cliente" | Reabre o saldo | Reduz o recebido | T001 |

Cada tela diz o que a operação **não** faz ("não devolve dinheiro", "não cria recebimento").

## 4. Regras de negócio propostas

### 4.1 Conceder desconto (registro posterior)
- **D1.** Disponível para OS com cobrança formalizada neste módulo, em qualquer andamento (inclusive após aprovação do orçamento e entrega), com ou sem recebimento parcial. **Não** para OS cancelada nem com cobrança cancelada vigente (valem os fluxos da T001).
- **D2.** É um **registro novo** (evento `desconto`) ligado à obrigação. Obrigação original, orçamento, itens, desconto nativo da OS, aprovações, entrega, estoque e lançamentos de recebimento **não são alterados**. A parcela do desconto **não** é gravada nos lançamentos dos recebimentos (os relatórios somam `valor − desconto` deles).
- **D3.** Valor: maior que zero, em centavos inteiros, e **não superior ao saldo** no momento do registro (a tela envia o saldo conferido; se mudou, recusa).
- **D4.** (**proposta a confirmar:** interpretação do comando, que cita o cancelamento "quando não houver recebimento e a intenção for cancelar integralmente") Se o **recebido líquido for zero** (após correções, estornos e devoluções), um desconto que zere o total não é permitido: usar "Cancelar cobrança". Com recebimento líquido, o desconto pode quitar o saldo (OS 39).
- **D5.** Justificativa obrigatória (até 500 caracteres) e confirmação digitada `SIM, CONFIRMO`; registra quem, quando e por quê.
- **D6.** Vários descontos permitidos; cada um é um registro. `total devido = acordado − descontos vigentes − abatimento de garantia − valor cancelado`.
- **D7.** A data do desconto é a do registro (hoje), só para auditoria; **não** altera a cronologia de caixa (ver C5).
- **D8.** **Reversão** (administrador): só do **último desconto vigente** da obrigação, a qualquer momento enquanto não houver cobrança cancelada, OS cancelada nem reembolso de garantia ativo (nesses casos desfazer primeiro o que veio depois). A reversão **não exige** saldo suficiente nem recebimento: recompõe o saldo (receber depois não reprecifica lançamentos já existentes). OS cancelada continua bloqueada (não se sugere descancelar).
- **D9.** Permissão nova `concederDesconto` (administradores), concedida por migration aditiva.
- **D10.** **Acerto do cancelamento da OS (regra nova, exigida pelo Sol):** o valor devido negociado no acerto é o **definitivo e já inclui** os descontos posteriores vigentes: "valor do acerto" é o **líquido definitivo** confirmado (`total_final_c`, já com o desconto negociado no cancelamento); `desconto_c` continua sendo o que a T001 grava (desconto do acerto + parcela original já apropriada) e os descontos posteriores vigentes são somados **só ao `bruto_c`**, de modo que `bruto − desconto − descontos posteriores = valor do acerto`, **uma única vez** (um só dono do total confirmado; depois do acerto `bruto − desconto` deixa de ser o "acordado histórico"); os eventos de desconto permanecem no histórico, e o orçamento não muda. A retificação exige `total vigente = total do acerto confirmado`. Testes cobrem acerto, reativação e retificação com desconto prévio: OS de R$ 50 / recebido 40 / desconto 10 acertada em R$ 40 fica com retido 40 e saldo 0 (não vira R$ 30), e acerto com desconto original + devolução.

### 4.2 Corrigir forma de pagamento
- **F1.** Aplica-se a **um recebimento** (evento `receber`), escolhido na lista; altera **somente** a forma, dentre as do módulo (Pix, Dinheiro, Cartão de Crédito, Cartão de Débito, Transferência) e diferente da efetiva.
- **F2.** Valor, data de pagamento, saldo, situação, quantidade de recebimentos e total recebido **não mudam**; sem devolução, sem novo recebimento, sem segunda receita.
- **F3.** O evento original **mantém a forma original**. A correção é evento novo (`forma`), ligado ao recebimento por `recebimento_id` (não por `referencia_id` nem `lancamento_id`, que são únicos), com valor e desconto zero. A **forma efetiva** é resolvida num único ponto (último registro `forma` vigente do recebimento, por ordem de id; sem ele, a original) e usada na projeção, no recibo reemitido, no histórico e nas correções de valor. A forma anterior é derivada do histórico e conferida na confirmação.
- **F4.** O lançamento nativo do recebimento passa a mostrar a forma efetiva. A **devolução tem forma própria** informada na operação: não herda nem é reclassificada.
- **F5.** Justificativa e `SIM, CONFIRMO`; permissão nova `corrigirFormaPagamento` (administradores).
- **F6 (elegibilidade precisa).** O recebimento-alvo precisa ter: líquido restante igual ao valor original (sem correção parcial/devolução **vigentes** ligadas a ele; ajustes já revertidos não bloqueiam), lançamento projetado **ativo**, vínculo íntegro; a OS não pode ser cancelada nem ter devolução sem vínculo de recebimento. Um ajuste de **outro** recebimento (como o estorno 15, do recebimento 14) não bloqueia o evento 17. Bloqueios comuns à correção **e** à reversão da forma: OS cancelada, cobrança cancelada vigente e devolução sem vínculo de recebimento. Devolução nunca é reclassificada.
- **F7.** Pode corrigir mais de uma vez; **reversão** só da última correção vigente **do mesmo recebimento**, e só se não houver ajuste **monetário vigente** posterior do mesmo recebimento (correção de valor ou devolução; ajustes já revertidos, outra `forma` e outros recebimentos não impedem).
- **F8.** O recibo reemitido mostra a **forma efetiva** (determinado pelo proprietário). A nota "corrigida em dd/mm/aaaa (original: Pix)" depende da decisão **13a** e a validade dos recibos já impressos, da **13b**; ambas continuam em aberto.
- **F9.** (**Aprovado**, decisão 7) A opção **"Transferência"** é acrescentada ao **filtro** de forma dos relatórios (hoje só DOC/TED, entre outras), **preservando as existentes**; a constante nativa e o formulário de lançamentos não mudam. Teste: o filtro "Transferência" do PDF/XLS encontra recebimentos do módulo.

### 4.4 Visão do cliente e documentos (decisão 3, alterada pelo proprietário)
- **V1.** Quando houver desconto vigente **e a composição fechar** (esclarecimento A2), o bloco "Pagamento" mostra **Valor original, Desconto concedido, Valor final, Pago, Saldo a pagar** e a situação. Sem desconto, permanece como hoje ("Total cobrado, Pago, Saldo a pagar").
- **V2.** Onde: portal autenticado (bloco da OS e resumo consolidado da lista e do painel), link público (bloco da OS, resumo e detalhe da OS na página do cliente), impressão A4 e térmica da OS, e recibo. As **tabelas** das listas (pílula "Pagamento" e "Saldo a pagar") não mudam.
- **V3.** Caso de referência (OS 39): valor original R$ 50,00 · desconto concedido R$ 10,00 · valor final R$ 40,00 · recebido em dinheiro R$ 40,00 · saldo R$ 0,00 · **Quitado**.
- **V4.** Justificativa, operador, número de registro dos novos eventos e reversões ficam **só no histórico interno**; desconto revertido some da visão do cliente. Exceção existente: o recibo mantém o identificador do recebimento e os avisos da T001.
- **V5.** O orçamento aprovado, sua versão e a resposta do cliente **não mudam**; o documento financeiro mostra a composição ao lado.
- **V6.** Recibo reemitido: mostra a **forma efetiva** (OS 24: Dinheiro) e o bloco "Cobrança" como **resumo atual datado da emissão** ("situação em dd/mm/aaaa hh:mm": valor original, desconto, valor final, recebido, saldo, situação), **sem** snapshot histórico. O **valor e a data originais do recebimento e o saldo da OS não mudam pela correção da forma**. A nota "corrigida em… (original: Pix)" depende da **13a**; a validade dos recibos já impressos, da **13b**.
- **V7.** Histórico administrativo: cada registro mostra tipo, valor, forma original e corrigida, justificativa, responsável, data/hora e, nas reversões, o registro revertido.
- **V8.** Esclarecimentos A1, A2, B e C (ver `DECISOES-14.md`) a confirmar.
- **V9.** A projeção do cliente é uma lista fechada de campos (valores numéricos e situação), sem metadados, HTML ou JSON; `resumoCliente`, `resumosCliente`, `consolidadoCliente` e `Publico_cliente::financeiro` devolvem o mesmo conjunto.

### 4.3 Regras comuns
- **C1.** **Eventos originais são imutáveis**; só as **projeções derivadas** (lançamento do recebimento, lançamento principal de saldo) são recalculadas.
- **C2.** Conciliação obrigatória: `Σ lançamentos de receita baixados e ativos (valor − desconto) − Σ despesas baixadas e ativas de devolução/garantia vinculadas à origem = recebido líquido`; `total devido = acordado − descontos − abatimento − cancelado`; `saldo = total − recebido`. Teste de conciliação entre OS, eventos, lançamentos e relatórios.
- **C3.** Nomes e cores distintos no histórico para desconto, estorno, cancelamento e correção de forma.
- **C4.** As funcionalidades da T001 continuam; a suíte existente roda como regressão.
- **C5.** **Cronologia de caixa:** os eventos `desconto` e `forma` **não** entram no cálculo da "data do último evento" que limita devoluções do cancelamento e da garantia (hoje `MAX(data_evento)`), pois não movimentam caixa. A data deles é só de auditoria.
- **C6.** **Replay e concorrência:** mesma chave + mesmo payload devolve o **mesmo id de evento** com o **resumo atual**, sem criar nada nem reaplicar registro revertido (nem após a reversão); mesma chave com payload diferente é recusada. O hash inclui operação, OS, operador, motivo normalizado e os dados **conferidos pelo usuário** (desconto: valor, saldo e revisão do histórico; forma: recebimento, forma anterior conferida, forma nova, revisão), **sem** data do servidor nem forma anterior recalculada no retry. Mesma trava da OS; evento e projeção na **mesma transação** (falha desfaz os dois).
- **C7.** **Sem volta só do código:** depois do primeiro desconto ou da primeira correção de forma, o código antigo ignoraria descontos (o saldo reapareceria) e a forma materializada divergiria do recibo. Reversão segura = corrigir para frente ou restaurar código, banco e arquivos do mesmo ponto (mesmo critério da T001).

## 5. Efeitos financeiros nos dois casos

| | OS 39 antes | OS 39 depois do desconto de R$ 10,00 | OS 24 antes | OS 24 depois da correção |
|---|---|---|---|---|
| Valor acordado | 50,00 | 50,00 | 150,00 | 150,00 |
| Desconto concedido | — | **10,00** | — | — |
| Total devido | 50,00 | **40,00** | 150,00 | 150,00 |
| Recebido líquido | 40,00 | 40,00 | 150,00 | 150,00 |
| Saldo | **10,00** | **0,00** | 0,00 | 0,00 |
| Situação | Parcialmente pago | **Quitado** | Quitado | Quitado |
| Lançamento principal (saldo) | R$ 10,00 ativo, não baixado | inativo | inativo | inativo |
| Lançamento do recebimento | 40,00 Dinheiro | igual | 150,00 **Pix** | 150,00 **Dinheiro** |

### Relatórios nativos (corrigido pelo parecer do Sol)
| Relatório | Critério de data | OS 39 | OS 24 |
|---|---|---|---|
| Financeiro → Movimentações (lista e caixa) | **data de pagamento** | sem mudança (receita 40,00 em 24/12) | R$ 150,00 passa de Pix para **Dinheiro em 24/12** |
| Relatórios financeiros (PDF/XLS) e receitas brutas | **data de vencimento** (OS 39: 23/12; OS 24: 07/12) | sem mudança na receita; a **pendência de R$ 10,00 deixa de aparecer** (lançamento principal inativo) | a forma muda **no período que contém 07/12**, não em 24/12 |
Os gráficos mensais agrupam por mês e tipo e **não mudam de valor** com nenhuma das duas operações. Relatório já emitido muda ao ser gerado de novo (limite já aceito na reversão da T001). Receita baixada e lista de lançamentos com pendências são coisas distintas e ambas são conferidas nos testes.

## 6. Impactos e pontos de código (a provar nos testes)

| Área | Efeito / o que muda |
|---|---|
| Resumo financeiro | `resumo()`, `resumos()` (SQL em lote), `composicao()` e a **projeção independente da busca** (`Trifase_financeiro_busca`) devem somar os descontos vigentes de forma idêntica (senão a OS aparece "Quitada" na linha e "Parcial" no filtro). `trifaseGarantiaResumo`: `total_original_c` continua sendo o acordado; o desconto posterior é um campo próprio; `trifaseGarantiaCreditos` continua só garantia |
| Reversão | `reverter` ganha ramos por tipo: `desconto` e `forma` não usam a regra `valor ≤ saldo` nem reprojetam recebimento do mesmo modo; `descontoNaoDevolvido` não conta as reversões dos novos tipos |
| Acerto do cancelamento | Regra D10; testes de acerto, reativação e retificação |
| Garantia | O reembolso integral usa o total vigente (já com desconto). Testes: desconto → garantia → reversão (com as operações de garantia ligadas e desligadas) |
| Cliente e documentos (decisão 3) | `projecaoCliente` ganha valor original, desconto concedido e valor final (sem justificativa nem operador); `consolidadoCliente` e `Publico_cliente::financeiro` somam a linha informativa; mudam `conecte/partes/financeiro`, `conecte/os` e `conecte/painel` (resumo), `trifase/publico-financeiro`, `trifase/cliente-publico` (resumo e detalhe), impressão A4 e cupom e `trifase/recibo`. Forma efetiva num único ponto (recibo, histórico, projeção) |
| Filtro de relatórios | `relatorios_helper` (filtro de forma) recebe "Transferência"; constante nativa e formulário de lançamentos intactos |
| Datas de caixa | C5 |
| Banco de dados | Sem coluna nova (`tipo varchar(16)`, `forma`, `recebimento_id`). Migration **aditiva** só para as duas permissões (o valor original vem do par `bruto/desconto` da obrigação, esclarecimento A1) |
| Orçamento aprovado | Não muda: continua R$ 50,00 (histórico); o documento financeiro mostra a composição 50,00 / 10,00 / 40,00 |
| Estoque, entrega, andamento da OS | Sem alteração |

## 7. As 14 decisões (situação em 25/12/2026)

Seis marcadas pelo proprietário (#1, #2, #3 alterada, #4, #5, #7); **oito em aberto, sem presumir aprovação**. Texto também em `DECISOES-14.md`.

| Nº | Assunto | Regra proposta | Alternativas | Recomendação do Farol | Consequências práticas | Situação da aprovação |
|---|---|---|---|---|---|---|
| 1 | Quem concede desconto e corrige forma | Somente administradores (permissões novas `concederDesconto` e `corrigirFormaPagamento`) | Também técnicos com permissão própria; só o dono | Só administradores | Técnico não vê os controles; reduz risco de desconto indevido | **APROVADA** (25/12/2026) |
| 2 | Limite do desconto; "nada recebido" | Desconto > 0 e ≤ saldo devedor; com recebido líquido zero não zera o total: usar **Cancelar cobrança** | Percentual máximo; exigir segunda aprovação | Até o saldo; cancelamento pela operação específica | Impede cobrança "zerada" sem trilha de cancelamento; quita saldo parcial (OS 39). **Interpretação D4 a confirmar:** o comando aprova o limite do saldo e o uso do cancelamento "quando não houver recebimento e a intenção for cancelar integralmente"; o Farol aplica isso como bloqueio do desconto que zera o total com recebido líquido zero | **APROVADA** (25/12/2026), com D4 a confirmar |
| 3 | O que o cliente enxerga do desconto | Mostrar **valor original, desconto concedido e valor final** (e pago, saldo, situação) no portal, link público, impressão e recibo; justificativa só no histórico interno; orçamento aprovado intacto | Só total/pago/saldo (regra anterior) | Era "não mostrar"; **alterada pelo proprietário** | Cliente vê a composição (OS 39: 50,00 / 10,00 / 40,00); exige mudar 7 telas e documentos | **ALTERADA e APROVADA** (25/12/2026) |
| 4 | Correção de forma em recebimento com ajuste vigente | Bloquear nesta versão (ajuste monetário vigente: correção parcial ou devolução) | Permitir com regras para a saída já lançada | Bloquear | Recebimentos com ajuste não podem mudar de forma; ajustes revertidos não bloqueiam | **APROVADA** (25/12/2026) |
| 5 | OS 24: qual recebimento corrigir | Evento 17 (R$ 150,00, 24/12/2026): Pix → Dinheiro, data original preservada; o evento 14 (09/12, já estornado) fica fora | Corrigir outro recebimento | Evento 17 | Receita, saldo e data não mudam; só a **forma efetiva** do evento 17 e do lançamento muda; o evento 17 e o histórico conservam **Pix** como forma original | **APROVADA** (25/12/2026) |
| 6 | Relatório próprio de descontos concedidos | Fora desta tarefa; o desconto aparece no Financeiro da OS, no histórico e nos documentos do cliente | Criar relatório agora | Fora desta tarefa | Sem relatório novo; consultas por OS continuam possíveis | **EM ABERTO** |
| 7 | "Transferência" × filtro financeiro | Acrescentar a opção "Transferência" ao **filtro** dos relatórios, preservando as existentes (DOC, TED etc.); a lista nativa de lançamentos não muda | Manter só DOC/TED | Acrescentar ao filtro | Correções e recebimentos em "Transferência" passam a ser encontrados no PDF/XLS | **APROVADA** (25/12/2026) |
| 8 | Efeito em relatórios de períodos já emitidos | Relatório emitido não é reescrito; ao gerar de novo reflete a forma efetiva; a confirmação avisa o administrador | Congelar a forma por fechamento de período | Aceitar e avisar | Reemissão pode diferir de um PDF antigo (mesmo limite já aceito na reversão da T001) | **EM ABERTO** |
| 9 | Descontos sucessivos na mesma OS | Permitidos; cada um é um registro; reversão só do último vigente | Um único desconto por OS | Permitir | Mais flexível; reversão em ordem do mais recente ao mais antigo | **EM ABERTO** |
| 10 | Desconto antes da entrega ou sem pagamento parcial | Permitido em OS com cobrança formalizada, com ou sem recebimento (respeitada a decisão 2; **zerar sem recebido segue como proposta a confirmar**, D4) | Só após entrega ou após o primeiro recebimento | Permitir com cobrança formalizada | Não depende do andamento técnico; sem recebimento o desconto fica abaixo do total | **EM ABERTO** |
| 11 | Acerto do cancelamento da OS com desconto prévio (D10) | O valor do acerto é o líquido definitivo e já inclui os descontos posteriores, uma única vez; eventos preservados | Zerar os descontos no acerto; bloquear o acerto | Incorporar uma única vez | Evita o desconto contado duas vezes (R$ 40 não vira R$ 30) | **EM ABERTO** |
| 12 | OS cancelada ou com cobrança cancelada | Fora desta tarefa; as duas operações ficam indisponíveis e explicam o motivo | Permitir com regras próprias | Fora desta tarefa | Valem os fluxos da T001 (retificação, reativação) | **EM ABERTO** |
| 13 | Recibo com forma corrigida (duas partes) | Já determinado no comando: o recibo reemitido mostra a **forma efetiva**. **13a (em aberto):** acrescentar a nota/indicação comercial "corrigida em dd/mm (original: Pix)" (o histórico administrativo já guarda a forma original). **13b (em aberto):** validade dos recibos já impressos; o bloco "Cobrança" é o **resumo atual datado da reemissão**, sem snapshot histórico | Só a forma efetiva, sem nota; ou nota completa | Forma efetiva + nota; impressos continuam válidos | Cliente com recibo antigo pode ter forma diferente do reemitido; a nota explica a diferença | **EM ABERTO** (parte determinada no comando) |
| 14 | Reversão do desconto e da forma (D8/F7) | Só administradores; só o último desconto vigente; só a última forma do mesmo recebimento e sem ajuste monetário vigente posterior; bloqueada com OS cancelada ou cobrança cancelada | Sem reversão; reversão livre | Ratificar a regra | Erros podem ser desfeitos sem apagar histórico; nunca por reverter só o código | **EM ABERTO** |

## Esclarecimentos propostos (derivam das decisões aprovadas; confirmar junto com a aprovação final)
- **A1. Fonte do valor original (revisado após o parecer do Sol):** é o **valor acordado da obrigação** (`bruto − desconto`), que nos casos desta tarefa coincide com o total do orçamento aprovado (OS 39: R$ 50,00). Ele só muda na formalização ou no acerto do cancelamento da OS; OS cancelada está fora desta tarefa (D1). O orçamento aprovado **não** é a fonte (a formalização usa os totais da OS e não exige orçamento publicado). Depois do acerto (D10) o par `bruto/desconto` já representa o acordo final; por isso a composição do cliente não é exibida para OS cancelada.
- **A2. Quando a composição aparece:** o bloco "Valor original / Desconto concedido / Valor final" só é exibido quando a **fonte do original é conhecida** e `original − desconto posterior − abatimento de garantia − cobrança cancelada = valor final`, **com todas as parcelas explicitadas** no bloco. Caso contrário vale o bloco atual ("Total cobrado"), sem composição; nenhum componente é omitido em silêncio. Origem desconhecida (`origem=legado`, sem fonte confiável) = ND, e o legado não é apresentado como histórico. **Pendente de decisão do proprietário:** quando houver desconto junto com garantia ou cobrança cancelada, escolher entre exibir as linhas "Abatimento de garantia" e/ou "Cobrança cancelada" para a conta fechar (recomendação do Farol) ou manter o bloco atual.
- **B. Totais consolidados:** o **portal** soma **todas** as OS do cliente (`consolidadoCliente`); o **link público** soma as OS **entregues à página** (`Publico_cliente::financeiro`), universo a validar com filtros e paginação, sem afirmar que é o mesmo do portal. Detalhe e consolidado compartilham a **semântica** dos valores, não o formato; o consolidado usa totais próprios e só considera obrigações formalizadas do universo. "Total cobrado" soma os valores finais; "Descontos concedidos" é linha **informativa**, não deduzida de novo. **Agregado misto:** "Valor original" (soma) só aparece se **todas** as OS com desconto do universo têm original conhecido; senão a linha é omitida (ND) ou mostrada como subtotal com o universo explícito, nunca como se cobrisse tudo. Nas listas (tabelas) cada linha continua com a pílula "Pagamento" e o "Saldo a pagar", sem mudança.
- **C. O que o cliente nunca vê:** justificativa, operador, número de registro dos novos eventos, reversões e metadados. A projeção do cliente é uma **lista fechada** de campos numéricos e a situação (nada de HTML, JSON ou texto livre). Exceção existente: o **recibo** mantém o identificador do próprio recebimento e os avisos da T001 (por exemplo, estorno); nunca mostra justificativa, operador nem os números dos eventos de desconto e de forma.

## 8. Plano de provas (RED primeiro) para depois da aprovação
Regressões obrigatórias em MySQL real: 1 centavo, saldo exato, saldo + 1, zero recebido, descontos sucessivos, replay igual e com payload diferente, concorrência (dois registros simultâneos), rollback físico de evento + projeção, desconto → garantia → reversão, desconto → acerto de cancelamento → retificação, correção de forma → recibo/histórico/relatórios, devolução com forma própria, ajuste posterior à correção, e a suíte completa da T001; **documentos do cliente**: portal, link público, impressão A4/térmica e recibo mostram 50,00/10,00/40,00 e **nunca** a justificativa; filtro "Transferência" nos relatórios. Casos RED explícitos: paridade entre `resumo`, `resumos` (SQL) e a busca/filtros; recebimento 17 **elegível** e 14 **inelegível**; relatório PDF/XLS por **vencimento** (período de 07/12 e 23/12) e Movimentações por **pagamento** (24/12); devolução com data histórica não barrada por eventos de auditoria; serialização entre operações simultâneas e ausência de efeitos colaterais nas negativas.

## 9. Fora do escopo (preservado)
Descontos de orçamento/negociação (já decididos), reprecificar obrigações, edição direta de lançamentos nativos, relatórios novos, cobrança Pix/Efí, Tarefas 002.1 (suspensa), 003, 004, 005, 006, 007.

## 10. Depois da aprovação (nada começou)
Branch e worktree já preparadas (`feat/tarefa-001-1-descontos-pagamentos`, sem commit); testes RED; implementação; suíte completa; laboratório HTTP e navegador; Luna (visual) e Sol (independente); ensaio em cópia do backup; **autorização expressa** para backup, migration e deploy em produção.
