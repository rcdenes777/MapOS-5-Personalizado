# Regras de negócio e invariantes

Base: código `d2f9b2e0`, documentação funcional existente e aceite HGT016. Este documento consolida as regras de maior impacto; não substitui o código, as migrations ou testes de contrato. A existência no código não significa que toda flag esteja ativa em toda instalação.

## 1. Estados independentes

| Dimensão | Fonte conceitual | Não equivale a |
| --- | --- | --- |
| Andamento técnico | Estado da OS e registro de conclusão | Pagamento ou retirada |
| Orçamento | Versão publicada, decisão e eventos | Receita formalizada |
| Financeiro | Obrigação, recebimentos, saldo e correções | Finalização técnica |
| Entrega | Evento de retirada e estado ativo | Quitação |
| Garantia | Referência de conclusão, prazo e avaliação de cobertura | Aprovação automática de reparo |
| Estoque/custo | Movimentação e custo capturado | Receita, lucro líquido ou pagamento |

Exemplo: uma OS pode estar em andamento e quitada; outra pode estar finalizada, com equipamento entregue e saldo a receber, desde que o fluxo de retirada tenha sido autorizado.

## 2. Autorização

Permissão de acesso à tela não substitui a autorização da ação. Validar no servidor o usuário, a operação, o vínculo do objeto e o estado atual. IDs, valores, autoria e permissões vindos do navegador não são autoridade. A alteração de cliente e finalização na mesma requisição precisa ser validada contra o cliente efetivo da operação, não apenas o anterior. Respeitar as restrições de troca de cliente quando há identificação/histórico. UI e API não podem contornar bloqueios de integridade.

As verificações de acesso e os limites devem ser lidos em [AGENTS.md](../../AGENTS.md), [permissions_map.php](../../application/config/permissions_map.php) e nos controllers/models correspondentes.

## 3. Orçamento e autoria

Uma versão publicada representa os itens, valores e condições daquele instante. Responder exige versão vigente, autorização do canal e confirmação conforme o contrato existente. Mudanças que invalidam o retrato não podem aprovar silenciosamente outro preço.

A decisão autenticada identifica o cliente pela sessão e pelo vínculo da OS. O link individual usa sua própria capacidade autorizada. O canal de equipe registra comunicação informada, não uma assinatura do cliente. O link agregado não permite decisão.

Os canais convergem para a regra transacional em [Trifase_orcamento_model](../../application/models/Trifase_orcamento_model.php). A checagem de vínculo e vigência protege inclusive o replay; chave e payload compatíveis não criam um segundo evento; chave reutilizada com dados diferentes é conflito. Uma decisão concorrente não pode produzir dois vencedores. Os eventos novos identificam o tipo de ator; registros legados sem essa informação não são reescritos. Ver migration [ator](../../application/database/migrations/20261128020000_trifase_orcamento_ator.php).

Publicação, negociação e decisão não faturam automaticamente. Consulte [orçamento integrado](../trifase/ORCAMENTO_PUBLICO_INTEGRADO.md), [condições](../trifase/CONDICOES_ORCAMENTO.md), [comunicação](../trifase-orcamento-comunicacao.md), [aceite HGT016](../trifase/ACEITE_HGT016_9783F4DD.md).

## 4. Financeiro

- Calcular valores no servidor, em centavos no módulo financeiro; distinguir obrigação, recebimento líquido, saldo e projeção no lançamento nativo.
- Não somar eventos e lançamentos como se fossem receitas distintas. Não criar receita de valor zero para concluir tecnicamente uma OS.
- Reenvio idêntico não duplica efeito financeiro; correção gera registro compensatório e preserva o original.
- Desconto e itens faturados ficam protegidos contra alterações genéricas; conciliação de legado é individual, somente quando o vínculo for comprovável.
- Valor desconhecido/indisponível não deve aparecer como zero. Filtros de lista não redefinem o total geral do cliente.

[Financeiro](../trifase/FINANCEIRO_LAB.md) · [Separação OS/financeiro](../trifase/SEPARACAO_OS_FINANCEIRO_LAB.md).

## 5. Equipamento, conclusão e retirada

A unidade física está vinculada ao cliente; catálogo de marca/modelo é distinto. Cada atendimento registra seu próprio estado de entrada e identificação histórica. Retorno não herda automaticamente diagnóstico, itens cobrados, anexos, tokens ou pagamentos.

A conclusão registra referência real e prazo concedido. Reabertura, pagamento e previsão de entrega não reiniciam o prazo. Não inventar data histórica; usar o fluxo explícito de registro quando a data real é desconhecida. Uma entrega ativa por OS; correção preserva evento original. Retirada com saldo é permitida sob confirmação; terceiro exige autorização. Comprovante de retirada não é recibo de pagamento.

[Equipamentos](../trifase/EQUIPAMENTOS_LAB.md) · [Atendimentos](../trifase/ATENDIMENTOS_LAB.md) · [Entregas](../trifase/ENTREGAS_LAB.md).

## 6. Estoque e cancelamento

Entrada, saída e contagem preservam histórico. Quantidade insuficiente deve ser recusada; contagem concorrente exige nova conferência. Referência de custo de compra não é FIFO nem média ponderada. Custo de um item da OS deve preservar o valor registrado no uso; referência atual não corrige retroativamente o passado. Custo desconhecido é diferente de zero.

Pedido de cancelamento não altera por si só status, saldo ou estoque. Conferência técnica resolve destino de peças e registra serviço; conferência financeira requer autorização própria. Confirmação revalida o estado sob trava e não devolve peças uma segunda vez. Alterações relevantes de itens/status invalidam liberação técnica anterior. Não remover histórico para vencer um bloqueio.

[Estoque](../trifase/ESTOQUE_CUSTOS_LAB.md) · [Cancelamento](../trifase/CANCELAMENTO_OS.md).

## 7. Garantia

Retorno é nova OS com vínculo de origem; não reinicia automaticamente prazo. Dentro do prazo é situação temporal, não decisão de cobertura. Avaliação de cobertura, custos declarados e execução da solução mantêm registros próprios.

Troca do estoque registra uma unidade efetivamente retirada; troca externa não altera estoque. Devolução registra o dinheiro já devolvido e ajusta obrigação/recebimento; não envia Pix ou ordem de reembolso automaticamente. Correções preservam auditoria. Não atribuir custo de compra atual a reparos antigos.

[Retornos](../trifase/RETORNOS_LAB.md) · [Operações](../trifase/GARANTIA_OPERACOES_LAB.md).

## 8. Portal e privacidade

Os três canais não compartilham autorização. A sessão agregada é limitada à consulta de OS/anexos publicados do cliente. Cada solicitação revalida vínculo e vigência. Revogação/rotação expiram sessões anteriores; não aceitar caminho antigo do agregado. Não revelar token individual na listagem agregada.

Dados internos (custos, notas privadas, identificadores sensíveis, auditoria e chaves) não devem ser publicados por conveniência. Respostas privadas não podem ser armazenadas em cache compartilhado. Anexos exigem autorização também em GET/HEAD e Range; não servir bytes antes de verificar acesso.

[Contrato HGT016](../trifase/ACEITE_HGT016_TRANSPORTE.md) · [Link individual](../trifase/LINK_PUBLICO.md).

## 9. Integridade transversal

Mutações relacionadas usam as transações/travas existentes; nunca construir um segundo motor de regras no controller, JavaScript ou API. Concorrência, reenvios, mudança de dono e estados desatualizados são testes obrigatórios quando relevantes. A auditoria deve conservar eventos históricos e distinguir estado projetado de fato registrado. Desativação de flag não autoriza apagar histórico ou ignorar vínculo protegido. Ao mudar uma regra, atualizar este guia, testes e documentos específicos no mesmo conjunto revisado.
