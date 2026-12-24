# Cancelamento de cobrança e estornos

Página **Financeiro da OS**. São três operações diferentes; nenhuma muda o andamento
técnico, os itens da OS ou o vínculo com um retorno em garantia.

| Operação | Quando usar | Efeito |
| --- | --- | --- |
| Cancelar cobrança | Nada foi recebido (ou tudo já foi estornado) e a dívida será encerrada | Saldo zero, situação **Cobrança cancelada**; sem lançamento de dinheiro |
| Corrigir recebimento | O recebimento foi lançado errado; não houve devolução | Reduz o recebimento nativo e recompõe o saldo |
| Estornar recebimento (dinheiro devolvido) | O dinheiro já voltou ao cliente | Mantém a receita original, cria despesa paga e recompõe o saldo ou o cancela |

Correção e devolução podem ser parciais e apontam o recebimento original. A soma dos
ajustes nunca passa do valor recebido. Devolver e cancelar juntos exige que nada
permaneça recebido; para cancelar com vários recebimentos, devolva todos antes. Devolver e cancelar grava dois eventos na mesma
transação; se um falhar, nenhum permanece. O MapOS não executa Pix nem transferência.

`valor acordado - abatimento de garantia - valor cancelado - recebido líquido = saldo`

## Reversão de lançamento feito por engano

Permissão `reverterFinanceiro`, concedida só à administração. A ação aparece no
Histórico financeiro, junto do registro:

| Ação | Registro original | Efeito |
| --- | --- | --- |
| Reativar cobrança | Cancelamento de cobrança | O saldo volta a ser devido |
| Reverter lançamento de estorno | Devolução ao cliente que não ocorreu | A saída deixa o caixa; não cria receita |
| Reverter correção | Correção de recebimento | O recebimento volta a valer na data original |

A reversão é um evento `reverter` ligado ao original por `referencia_id`, que é único no
banco: cada registro só pode ser revertido uma vez. O original não é alterado.

Ordem: do mais recente para o mais antigo. Reative a cobrança antes de reverter o estorno
que a acompanhou. Se um recebimento ou devolução de garantia posterior já usa o valor, a
tela informa e recusa. A devolução de garantia é revertida no próprio retorno.

Se o dinheiro foi mesmo devolvido e depois voltou, não reverta: registre um novo
recebimento (reative a cobrança antes, se estiver cancelada).

## Confirmação

Cancelamento, estorno, correção, retificação, reversões e devolução de garantia pedem
justificativa e a frase `SIM, CONFIRMO` em `modal-confirm` (prop `digitar`). O servidor
valida a frase; chave de operação, trava da OS e revisão do histórico continuam valendo.

## Dados

A migração `20261224010000` acrescenta `recebimento_id` (com chave estrangeira) e
`criado_em` a `trifase_financeiro_eventos`, ambos nulos nos registros antigos, e
concede `cancelarCobranca` e `reverterFinanceiro` ao grupo de administração. Os eventos novos usam os tipos
`cancelar`, `devolver` com `recebimento_id` e `estornar` com `recebimento_id` quando
parcial. O estorno integral continua usando `referencia_id`.

## Limites

- OS com status Cancelado continua no acerto do cancelamento e na retificação.
- Devoluções da garantia ou do cancelamento da OS não identificam o recebimento de
  origem; nesses casos a correção e a devolução direta ficam bloqueadas.
- Cancelar a OS depois de cancelar a cobrança só aceita valor devido zero.
- OS cancelada com devolução direta registrada não admite retificação do recebimento.
- Página desatualizada não registra um segundo ajuste. Duas devoluções iguais, com o
  histórico recarregado e conferido entre elas, são aceitas porque podem ser legítimas.
- A reversão retira o efeito do lançamento na data original; relatórios já emitidos do
  período podem mudar. O histórico guarda quem reverteu e quando.

## Atualização

Pare as gravações (nginx), faça backup, troque o código e aplique a migração antes de
reabrir. O código anterior não reconhece o cancelamento e não pode gravar em paralelo.

## Reversão

Antes do primeiro uso, o código anterior funciona com as colunas novas. Depois de haver
cancelamento, devolução vinculada ou correção parcial, o código anterior ignora o valor
cancelado e mostraria a dívida novamente: não reverta só o código. Corrija para frente
ou restaure código, banco e arquivos do mesmo ponto, conciliando o que veio depois.
