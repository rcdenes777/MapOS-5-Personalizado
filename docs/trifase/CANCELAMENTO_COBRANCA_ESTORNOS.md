# Cancelamento de cobrança e estornos

Página **Financeiro da OS**. São três operações diferentes; nenhuma muda o andamento
técnico, os itens da OS ou o vínculo com um retorno em garantia.

| Operação | Quando usar | Efeito |
| --- | --- | --- |
| Cancelar cobrança | Nada foi recebido (ou tudo já foi estornado) e a dívida será encerrada | Saldo zero, situação **Cobrança cancelada**; sem lançamento de dinheiro |
| Corrigir recebimento | O recebimento foi lançado errado; não houve devolução | Reduz o recebimento nativo e recompõe o saldo |
| Estornar recebimento (dinheiro devolvido) | O dinheiro já voltou ao cliente | Mantém a receita original, cria despesa paga e recompõe o saldo ou o cancela |

Correção e devolução podem ser parciais e apontam o recebimento original. A soma dos
ajustes nunca passa do valor recebido. Devolver e cancelar grava dois eventos na mesma
transação; se um falhar, nenhum permanece. O MapOS não executa Pix nem transferência.

`valor acordado - abatimento de garantia - valor cancelado - recebido líquido = saldo`

## Dados

A migração `20261224010000` acrescenta `recebimento_id` (com chave estrangeira) e
`criado_em` a `trifase_financeiro_eventos`, ambos nulos nos registros antigos, e
concede `cancelarCobranca` ao grupo de administração. Os eventos novos usam os tipos
`cancelar`, `devolver` com `recebimento_id` e `estornar` com `recebimento_id` quando
parcial. O estorno integral continua usando `referencia_id`.

## Limites

- OS com status Cancelado continua no acerto do cancelamento e na retificação.
- Devoluções da garantia ou do cancelamento da OS não identificam o recebimento de
  origem; nesses casos a correção do recebimento continua bloqueada.
- Não há reativação de cobrança cancelada nem reversão de devolução lançada por engano.

## Reversão

Antes do primeiro uso, o código anterior funciona com as colunas novas. Depois de haver
cancelamento, devolução vinculada ou correção parcial, o código anterior ignora o valor
cancelado e mostraria a dívida novamente: não reverta só o código. Corrija para frente
ou restaure código, banco e arquivos do mesmo ponto, conciliando o que veio depois.
