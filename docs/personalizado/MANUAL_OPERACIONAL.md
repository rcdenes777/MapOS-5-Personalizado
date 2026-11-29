# Manual operacional — MapOS 5 Personalizado

Referência de código: `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b` (28/11/2026). Este guia descreve as capacidades implementadas; a disponibilidade de cada módulo depende da instalação, das migrations, das flags e das permissões. Nomes de botões podem variar com a configuração. Não é uma autorização para executar testes em dados reais.

## 1. Jornada do atendimento

| Etapa | O que fazer | O que conferir |
| --- | --- | --- |
| Entrada | Localizar/cadastrar cliente, abrir OS, identificar equipamento e registrar defeito, acessórios e estado de entrada. | Cliente e unidade corretos; não copiar diagnóstico anterior. |
| Diagnóstico | Registrar laudo, peças, serviços e observações técnicas. | Separar dados internos dos dados que serão publicados. |
| Orçamento | Conferir itens, desconto, condições e publicar a versão que o cliente receberá. | Não confundir orçamento publicado com cobrança. |
| Negociação | Receber a decisão do cliente pelo canal autorizado ou registrar comunicação da equipe com os dados exigidos. | Versão vigente e autoria; não repetir a aprovação manualmente. |
| Execução | Atualizar andamento, registrar o trabalho e concluir tecnicamente quando pronto. | Data real de conclusão e prazo de garantia; não usar previsão como data real. |
| Financeiro | Formalizar cobrança, registrar recebimentos e conferir saldo quando houver valor a cobrar. | Sem recebimento fictício, sem duplicar receita. |
| Retirada | Registrar entrega, recebedor e confirmação; emitir comprovante quando necessário. | Saldo pendente exige ciência explícita; retirada não equivale a pagamento. |
| Retorno | Abrir atendimento vinculado à origem e unidade quando houver retorno em garantia. | Prazo original e nova avaliação de cobertura; não reabrir a origem automaticamente. |

As etapas financeira, técnica e de entrega são relacionadas, mas independentes. Uma OS pode estar finalizada e ter saldo pendente; uma OS quitada pode ainda estar em andamento.

## 2. Painel e consultas

O início operacional concentra indicadores de OS e avisos que dependem da permissão do usuário. Use os atalhos para consultar abertos, negociação, retornos e cancelamentos em processo. O filtro de negociação não deve ser confundido com OS em orçamento. Avisos financeiros e de estoque não concedem acesso a módulos.

Nas listas, utilize filtros de andamento e situação financeira conforme disponíveis. Uma ausência de informação financeira não significa saldo zero. Confira o detalhe da OS antes de registrar qualquer operação irreversível.

Referências: [Painel operacional](../trifase/PAINEL_OPERACIONAL.md), [filtros](../trifase/FILTROS_FINANCEIRO_OS.md), [buscas progressivas](../trifase/BUSCAS_PROGRESSIVAS.md).

## 3. Equipamento e histórico

Quando a identificação reutilizável estiver habilitada, selecione a unidade física pertencente ao cliente, não apenas a marca/modelo. Selo, série e IMEI identificam a unidade e não a peça do estoque. Para um novo atendimento da mesma unidade, registre novamente defeito, acessórios e estado de entrada. Os registros antigos permanecem associados à OS de origem.

Use os fluxos próprios de correção de identificação quando disponíveis; não troque silenciosamente o cliente ou substitua a identificação histórica. OS legadas com descrição livre não precisam ser convertidas automaticamente.

[Identificação de equipamentos](../trifase/EQUIPAMENTOS_LAB.md) · [Correção de identificação](../trifase/CORRECAO_IDENTIFICACAO_LAB.md).

## 4. Orçamento e comunicação

- Confira valores, peças, serviços, descontos e condições antes de publicar.
- A publicação gera uma versão consultável. Alterações relevantes podem invalidar a versão anterior; publique novamente quando o sistema exigir.
- O cliente pode decidir pela área autenticada ou pelo link individual de OS, quando a versão está vigente e o canal está autorizado. Não use o link agregado para aprovar.
- A equipe pode registrar comunicação real recebida por outro canal, distinguindo a data informada da data efetiva do registro. Não apresente esse registro como assinatura digital do cliente.
- Aprovação não implica pagamento, entrega ou conclusão automática. Consulte o histórico em caso de dúvida ou tentativa repetida.

[Orçamento integrado](../trifase/ORCAMENTO_PUBLICO_INTEGRADO.md) · [Condições](../trifase/CONDICOES_ORCAMENTO.md) · [Comunicação da equipe](../trifase-orcamento-comunicacao.md).

## 5. Financeiro, estoque e retirada

Na seção financeira, formalize apenas o valor efetivamente devido. Registre cada recebimento real e confira Pendente, Parcialmente pago ou Quitado. Se houver lançamento equivocado, utilize a correção/estorno autorizado, preservando o histórico; o sistema não executa uma devolução bancária automaticamente nesse fluxo.

No estoque, use movimentações com quantidade, motivo e dados de custo quando exigidos. O custo histórico de uso não é o preço de venda, nem o saldo de caixa. Não preencha custo desconhecido com zero.

Ao entregar o equipamento, registre a data real e o recebedor. Para terceiro, registre a autorização do cliente conforme solicitado. Se houver saldo, leia o aviso e confirme apenas quando a retirada for autorizada. Uma correção de entrega exige motivo e preserva o registro anterior.

[Financeiro](../trifase/FINANCEIRO_LAB.md) · [Estoque e custos](../trifase/ESTOQUE_CUSTOS_LAB.md) · [Entregas](../trifase/ENTREGAS_LAB.md).

## 6. Cancelamento e garantia

Cancelamento é um procedimento, não apenas a troca de status: solicitação, conferência técnica de peças/serviços, conferência financeira por quem possui permissão e confirmação final. Não devolver estoque duas vezes. Se o sistema bloquear uma etapa, resolva a pendência pelo fluxo próprio, sem editar diretamente o banco.

Em garantia, abrir novo atendimento ligado ao anterior. Estar dentro do prazo não significa cobertura automaticamente aprovada. Registre avaliação, diagnóstico e solução. Novo orçamento, troca e devolução de valor têm procedimentos próprios, com auditoria; não simule transferências ou pagamentos.

[Cancelamento](../trifase/CANCELAMENTO_OS.md) · [Conclusão técnica](../trifase/ATENDIMENTOS_LAB.md) · [Retornos](../trifase/RETORNOS_LAB.md) · [Operações de garantia](../trifase/GARANTIA_OPERACOES_LAB.md).

## 7. Área do cliente

| Canal | Acesso | Pode responder orçamento? |
| --- | --- | --- |
| Área autenticada | Conta do próprio cliente | Sim, quando elegível e publicado |
| Link individual da OS | Link válido daquela OS | Sim, quando elegível e publicado |
| Link agregado | Link geral do cliente, sem login | Não; somente consulta |

Na área autenticada, abra **Minhas OS**, use os filtros e selecione o atendimento. Consulte o orçamento publicado; se houver ação de resposta disponível, confira a versão e confirme a decisão desejada. Anexos publicados podem ser visualizados; imagens têm prévia, vídeos podem ser reproduzidos, e baixar é uma ação separada. O acesso a outros clientes e a anexos não publicados deve ser negado.

Na administração, o gerenciamento do link geral exige permissões de cliente, OS e financeiro. Gere o link somente para o destinatário correto. O formato atual contém um fragmento após `#`; copie o link inteiro, sem alterá-lo. Renovação substitui o acesso anterior; revogação interrompe o acesso. Se o navegador interno do aplicativo de mensagens não abrir o fluxo, tente um navegador normal com JavaScript e cookies habilitados. Não compartilhe links ou cookies com terceiros.

Links agregados no formato antigo não funcionam na release atual. O link individual legado é um canal diferente. O link geral não dá acesso à negociação de uma OS.

[Contrato do transporte agregado](../trifase/ACEITE_HGT016_TRANSPORTE.md) · [Estado da release](RELEASES.md).

## 8. Quando algo não funcionar

Anote a tela, horário, ação tentada, mensagem apresentada e revisão do sistema, sem copiar tokens ou dados pessoais desnecessários. Não repita operações financeiras às cegas. Confirme se a ação já foi registrada no histórico. A administração deve verificar permissões, flags e migrations antes de concluir que existe defeito. Consulte [Operação e manutenção](OPERACAO.md).
