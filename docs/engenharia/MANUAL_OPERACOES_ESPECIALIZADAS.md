# UI-02 — Manual operacional: orçamento, financeiro, cancelamento, entrega e garantia

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. **V-SRC/INV**: manual derivado das views, mapa e controllers, sem execução ou capturas novas. Complementa [UI-01](MANUAL_OPERACIONAL_UI.md). Capacidades são requisitos do mapa, não perfis reais. Comandos devem revalidar estado, versão, posse, autorização e dados; visibilidade de botão não comprova autorização nem sucesso. Não executar pagamentos, comunicações ou alterações reais para documentar.

## 1. Orçamento — operador comercial e cliente

Entrada: OS piloto, seção Orçamento e link (quando disponível), ou [trifase_orcamentos/visualizar](../../application/controllers/Trifase_orcamentos.php). Mapa [L65–73](../../application/config/permissions_map.php#L65-L73): consulta vOs+vLancamento; publicação, retirada, negociação e resposta registrada também eOs+publicarOrcamento; regularização exige regularizarOrcamento adicional.

| ID | Ação | Formulário e resultado esperado |
|---|---|---|
| UI-008 | Conferir e publicar | [orcamento-painel L77–98](../../application/views/trifase/orcamento-painel.php#L77-L98): prévia itens atuais; se vazia pede adicionar peças/serviços; publicar exige OS não Cancelado e não entregue na UI. Revisar equipamento (500), defeito e diagnóstico público (4000 cada), condições, confirmação. Envia retrato_hash e operacao; publica versão, não cobrança. Anotações internas não são publicadas automaticamente. |
| UI-009 | Condições | [orcamento-condicoes](../../application/views/trifase/orcamento-condicoes.php): à vista, cartão (2–24 parcelas na UI), condição adicional, prazo dias úteis ou personalizado, importação/aguardo, garantia 30/60/90/120 ou texto, termo cadastrado. Texto do termo congela na versão. Não confundir prazo prometido com conclusão/retirada. |
| UI-010 | Negociar desconto | [orcamento-painel L26–75](../../application/views/trifase/orcamento-painel.php#L26-L75): proposta em reais/% e motivo; prévia servidor; revisar total anterior/novo e textos preservados; confirmar divulgação pelo mesmo link. Hidden: versão, hash anterior/proposto, operação, tipo e base64 de valor/motivo; base64 não é criptografia. Alterar proposta volta à consulta. Sem publicação ativa/vigente/elegível, não apresentar confirmação de negociação. |
| UI-011 | Registrar resposta comunicada | [orcamento-resumo L17–32](../../application/views/trifase/orcamento-resumo.php#L17-L32), [campos](../../application/views/trifase/orcamento-resposta-campos.php): aprovou/recusou, telefone/WhatsApp/presencial, nome, data informada, observação interna. Conferir retrato/hash e confirmar. A tela explicita que não é assinatura nem consentimento digital do cliente. Hora real de registro distinta da data comunicada. |
| UI-012 | Regularização tardia | [orcamento-resumo L33–54](../../application/views/trifase/orcamento-resumo.php#L33-L54): versão histórica em caso elegível de entrega e retrato indisponível/alterado; justificar atraso, registrar decisão comunicada e confirmar. Não substituir retrato original nem reabrir fluxo comercial automaticamente. |
| UI-013 | Retirar publicação / histórico | [orcamento-painel L9–24](../../application/views/trifase/orcamento-painel.php#L9-L24) confirma retirada preservando versão/resposta; [L99–132](../../application/views/trifase/orcamento-painel.php#L99-L132) lista versões, conteúdo JSON, data, eventos e motivo interno da negociação. Retirar orçamento não equivale a revogar todo link de acompanhamento. |
| UI-014 | Consulta externa | [orcamento-publico](../../application/views/trifase/orcamento-publico.php): versão, conteúdo e retorno ao acompanhamento; decisão e sessão variam por canal. Não inferir que esta view isolada permite aprovar. Ver [portal](PORTAL_CLIENTE.md), [decisão](ORCAMENTO_DECISAO.md). |

Exemplo fictício: diagnóstico R$100, peça R$200; conferir orçamento R$300, negociar desconto total R$30, conferir nova versão R$270; cliente comunica aprovação da nova versão. Repetir tentativa sobre versão anterior, sem efeitos. Os valores são oráculo proposto, não execução observada. [Publicação e negociação](ORCAMENTO_PUBLICACAO.md), [testes core](TESTES_MODULOS_CRITICOS.md).

## 2. Financeiro da OS — obrigação, recebimento e correções

Entrada: menu Financeiro das OS ou ficha OS; [Trifase_financeiro](../../application/controllers/Trifase_financeiro.php), flag especializada. Mapa [L93–105](../../application/config/permissions_map.php#L93-L105): consulta/recibo vOs+vLancamento; formalizar também eOs+aLancamento; receber aLancamento; estornar estornarRecebimento; retificar retificarFinanceiroCancelado; conciliar eOs+eLancamento. Não tratar lançamento nativo como comando de edição de projeção especializada.

| ID | Ação | Formulário e resultado esperado |
|---|---|---|
| UI-015 | Registrar cobrança | [financeiro L46–64](../../application/views/trifase/financeiro.php#L46-L64): sem obrigação; vencimento obrigatório; total deriva de itens/descontos; se faturado antigo, oferece conciliação, não outra cobrança. Formalizar não finaliza serviço. |
| UI-016 | Conferir faturamento antigo | [conciliar](../../application/views/trifase/conciliar.php): lançamento, líquido, vencimento, não recebido; se inelegível mostra motivo. Escolher andamento real (Aberto/Em Andamento/Aguardando Peças/Finalizado), confirmar vínculo e valor. Reutiliza lançamento; não deduz conclusão nem migra pagamento antigo ambíguo automaticamente. |
| UI-017 | Registrar recebimento | [financeiro L65–86](../../application/views/trifase/financeiro.php#L65-L86): total acordado, recebido líquido, saldo e situação; ajustes garantia separados; formulário se saldo>0, capacidade e estado. [formulario-recebimento](../../application/views/trifase/formulario-recebimento.php): valor R$, data e forma, operação e CSRF. Registrar dinheiro já recebido, não transação bancária. |
| UI-018 | Histórico e recibo | [financeiro L89–115](../../application/views/trifase/financeiro.php#L89-L115): recebimentos, estornos, devoluções, regularização, operador, data, motivo; recibo por evento, inclusive estornado identificado. |
| UI-019 | Estornar | [financeiro L117–130](../../application/views/trifase/financeiro.php#L117-L130): recebimento elegível, data, motivo até500; modal confirma recomposição do saldo e preservação de histórico. Não devolve dinheiro. Guardas adicionais de devolução/cancelamento. |
| UI-020 | Retificar cancelamento / validar saldo anterior | [financeiro L23–30 e L131–152](../../application/views/trifase/financeiro.php#L131-L152): OS cancelada, capacidade específica, sem devolução/abatimento e total compatível; escolher erro de lançamento/pagamento não compensado ou validar saldo anterior, evento, data, justificativa; modal. OS continua cancelada; não transfere dinheiro. |

Exemplo fictício: obrigação R$270, recebimento R$100 → saldo R$170; estorno válido desse registro → saldo R$270, histórico preservado. Não usar exemplo como regra universal após cancelamento/garantia. [Financeiro OS](FINANCEIRO_OS.md), [correções](FINANCEIRO_CORRECOES.md).

## 3. Cancelamento — passagem entre técnico, financeiro e atendimento

Entrada: OS piloto Atendimento → Pedido e histórico de cancelamento, ou [controller](../../application/controllers/Trifase_cancelamentos.php). Consulta vOs; pedido/retirada/conferência/retirar_item também eOs; confirmar adicional vLancamento/eLancamento ([mapa L81–87](../../application/config/permissions_map.php#L81-L87)). A view tem três etapas e estado concluído (L1–23). Cancelar OS e retirar pedido são operações diferentes.

| ID | Ação | Formulário e resultado esperado |
|---|---|---|
| UI-021 | Registrar pedido | [cancelamento L27–39](../../application/views/trifase/cancelamento.php#L27-L39): origem cliente/assistência, motivo obrigatório, operação; não muda automaticamente saldo ou entrega. |
| UI-022 | Retirar pedido | [L50–57](../../application/views/trifase/cancelamento.php#L50-L57): motivo e pedido_id; preserva atendimento, não desfaz automaticamente itens já conferidos/movidos. |
| UI-023 | Conferir peças/serviços | [L64–108](../../application/views/trifase/cancelamento.php#L64-L108): linha/quantidade, devolver peça ou registrar consumo/perda, motivo, confirmar; serviço não executado pode ser retirado. Não devolver peça consumida nem repetir entrada por replay. |
| UI-024 | Concluir técnica | [L113–139](../../application/views/trifase/cancelamento.php#L113-L139): hash técnico, confirmar serviços remanescentes executados, observação opcional; se peças pendentes botão desabilitado. A conferência deve ser revalidada após alteração relevante. |
| UI-025 | Simular acerto | [L144–195](../../application/views/trifase/cancelamento.php#L144-L195): cobrança original, recebido, devolvido e total devido; informar devido e desconto, simular via POST. [controller L117–126](../../application/controllers/Trifase_cancelamentos.php#L117-L126): retorna página de cálculo, não confirmação. Resultado a receber/a devolver/sem pendência. |
| UI-026 | Confirmar cancelamento | [L196–217](../../application/views/trifase/cancelamento.php#L196-L217): se devolução, valor/data/forma/referência; justificativa e confirmações acerto, financeiro e cancelamento, conforme caso. Envia hash/pedido/operação; registrar acerto, não transferência bancária. Se técnico sem capacidade financeira, aguarda etapa financeira. |
| UI-027 | Entregar e consultar histórico | [L225–251](../../application/views/trifase/cancelamento.php#L225-L251): comprovante se entregue, caso contrário botão Registrar entrega; histórico motivo, autor, solicitante e data. A navegação depende da UI piloto e flag de entrega (ACH-043). |

Exemplo fictício: recebido R$200, devido R$80, desconto R$30 → devido líquido R$50, devolver R$150 se nenhuma devolução prévia e demais guardas válidas. Uma peça devolvida e outra perdida devem gerar efeitos distintos. Ver [cancelamento](CANCELAMENTO_OS.md), [estoque](ESTOQUE_CUSTOS.md), [correções financeiras](FINANCEIRO_CORRECOES.md).

## 4. Conclusão e entrega — não são pagamento

| ID | Ação | Formulário e resultado esperado |
|---|---|---|
| UI-028 | Atualizar andamento | [andamento-tecnico L1–12](../../application/views/trifase/andamento-tecnico.php#L1-L12): vOs/eOs, status permitido, confirmação; não oferecer Cancelado/Faturado diretamente, recusa depende do estado. Primeira finalização registra referência de garantia; reabertura preserva referência. |
| UI-029 | Conclusão real ausente | [L14–25](../../application/views/trifase/andamento-tecnico.php#L14-L25): Finalizado sem referência, data entre entrada e hoje e confirmação. Caminho financeiro anterior [tecnico](../../application/views/trifase/tecnico.php) tem formulário distinto; não presumir paridade. |
| UI-030 | Editar dados técnicos | [formulario-tecnico](../../application/views/trifase/formulario-tecnico.php): equipamento, defeito, observação interna, laudo (20 mil caracteres na UI), previsão; readonly para legado não conciliado. Preservar itens/descontos/pagamentos/conclusão. |
| UI-031 | Registrar retirada | [entrega L33–57](../../application/views/trifase/entrega.php#L33-L57): vOs+registrarEntrega; data, recebedor, próprio/terceiro, autorização terceiro, itens/acessórios, observações, confirmação das condições/saldo. Pode ter saldo aberto. Controller [L22–35](../../application/controllers/Trifase_entregas.php#L22-L35) POST e permissão; backend valida estado. |
| UI-032 | Corrigir registro de entrega | [entrega L10–31](../../application/views/trifase/entrega.php#L10-L31): vOs+corrigirEntrega, motivo 5–500, modal; cancela registro com histórico, não retirada física, não altera dinheiro/garantia. Registrar nova entrega depois se necessário. |
| UI-033 | Consultar comprovante | [entrega L61–78](../../application/views/trifase/entrega.php#L61-L78) histórico; [controller L54–70](../../application/controllers/Trifase_entregas.php#L54-L70) vOs, GET/HEAD, OS/evento, 404 se não localizado. |

[Contrato atendimento/entrega](ATENDIMENTO_ENTREGA.md). Flag de apresentação não habilita módulos. Não assumir que Finalizado, Faturado, Cancelado ou data prevista significam retirada.

## 5. Retorno em garantia — avaliação distinta da execução

Entrada: OS original elegível, Registrar retorno; [mapa L51–59](../../application/config/permissions_map.php#L51-L59), [contrato](RETORNOS_GARANTIA.md).

| ID | Ação | Formulário e resultado esperado |
|---|---|---|
| UI-034 | Abrir OS de retorno | [retorno-novo](../../application/views/trifase/retorno-novo.php): vOs/aOs/eOs; unidade e referência original, novo defeito obrigatório, itens/acessórios e estado de entrada opcionais, confirmação. Nova OS preserva atendimento e prazo original. |
| UI-035 | Avaliar | [retorno L14–47](../../application/views/trifase/retorno.php#L14-L47): vOs/eOs, origem, unidade, cobertura, diagnóstico quando concluir, solução, justificativa, confirmação. Não executa cobrança, troca nem devolução. |
| UI-036 | Custo interno | [retorno L55–79](../../application/views/trifase/retorno.php#L55-L79): vOs/eOs/vCustoInterno/eCustoInterno, valor, minutos 0–100000, descrição/referência e confirmação antidupla contagem; custo não é automaticamente despesa paga. |
| UI-037 | Novo orçamento | [garantia-operacoes L19–24](../../application/views/trifase/garantia-operacoes.php#L19-L24): itens da OS retorno, prévia e aprovação se financeiro permitido; não formalizar automaticamente; alteração exige aprovação da versão aplicável. |
| UI-038 | Trocar unidade | [L26–48](../../application/views/trifase/garantia-operacoes.php#L26-L48): vOs/eOs/vProduto/trocarGarantia, origem externa ou estoque, produto se estoque, modelo, tipo, marca/modelo, pelo menos selo/série/IMEI, destino antiga, custo externo se permitido, motivo e confirmação. Baixa uma unidade se estoque; nova unidade/histórico; não cobra automaticamente. |
| UI-039 | Registrar devolução por garantia | [L50–70](../../application/views/trifase/garantia-operacoes.php#L50-L70): vOs/eOs/vLancamento/reembolsarGarantia, hash financeiro, parcial ou encerramento total, valor já devolvido (zero se cabível), data, forma, referência, motivo, confirmação. Parcial abate cobrança e mantém saldo; total devolve recebido líquido e cancela saldo. Dinheiro devolvido fora do sistema. |
| UI-040 | Corrigir devolução lançada por engano | [L71–88](../../application/views/trifase/garantia-operacoes.php#L71-L88): adicional estornarRecebimento, ID reembolso, motivo, confirmação explícita de que dinheiro NÃO foi devolvido. Preserva histórico, não faz transferência bancária. |

Exemplo fictício: obrigação original R$500, recebido R$200, saldo R$300; devolução parcial de R$50 → cobrança R$450, recebido líquido R$150, saldo R$300; encerramento total posterior, devolver restante líquido R$150 e cancelar saldo, conforme elegibilidade. Testar uma operação por vez, controlar origem/retorno, não confundir retificação com nova devolução.

## 6. Critérios de homologação e mensagens

| Cenário | Oráculo de UI e persistência |
|---|---|
| UI-T06 | Orçamento: prévia, confirmação, versão e canal; resposta antiga recusada, histórico intacto, sem custo/notas privadas no link. |
| UI-T07 | Financeiro: obrigação, recebimento, recibo, estorno; confirmar saldo/ledger e ausência de pagamento externo; modal cancelado não grava. |
| UI-T08 | Cancelamento: etapas por perfil, simulação sem escrita, técnica obsoleta negada, acerto confirmado e entrega independente. |
| UI-T09 | Entrega: perfil com/sem capacidade, flags piloto/entrega separadas, rota de retorno, data/terceiro, comprovante e correção; ACH-043. |
| UI-T10 | Garantia: nova OS e unidade, cobertura, troca externa/estoque, devolução/correção, origem preservada; negativas isoladas. |
| UI-T11 | Fluxo de erro: domínio 422/validação conforme controller, sem duplicação após timeout/retry, mensagem específica, foco/scroll, valores preservados e resultado da persistência; não inferir códigos uniformes. Exemplo entrega [controller L97–112](../../application/controllers/Trifase_entregas.php#L97-L112) JSON result/redirecionar ou erro. |

Capturar desktop/mobile, capacidades, flags e estado de fixture por etapa, incluir controles positivos e negativos. Reutilizar cenários CORE-J01–05 e famílias existentes, não multiplicar testes por tela sem necessidade. [Plano](TESTES_MELHORIAS.md). [UI-03](MANUAL_ESTOQUE_ADMIN_CLIENTE.md) cobre administração/estoque/catálogo e cliente. Pendentes mensagens de todos os controllers, capturas reais e validação. Nenhum screenshot produzido nesta rodada.

### SEM-REV S04 — operações com fatos reais
Orçamento publicado e decisão versionada distintos de cobrança; recebimento/estorno/devolução são registros de fatos com políticas próprias, não transferência. Retirar pedido não desfaz retirada de itens; entrega física não deve ser falseada para liberar cancelamento (SEM-02/03). Exemplo de garantia parcial/total é condicionado a elegibilidade e reconciliação de créditos, não regra universal. Atalho de entrega precisa de flag/rota disponível (ACH-043). Testar UI com domínio/persistência, não apenas presença de botões.
