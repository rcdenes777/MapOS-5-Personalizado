# MOD-ORC — Publicação, negociação e comunicação da equipe

Baseline: d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Complementa [decisão e autoria](ORCAMENTO_DECISAO.md). V-SRC: leitura direta de [model](../../application/models/Trifase_orcamento_model.php), [controller](../../application/controllers/Trifase_orcamentos.php) e [helper](../../application/helpers/trifase_orcamento_helper.php). Não é resultado de execução. Tipos e restrições físicas em [banco](banco/ORCAMENTOS_PORTAIS.md).

## Retrato e publicação

| ID | Regra e critério verificável | Fonte |
|---|---|---|
| ORC-PUB-001 | Retrato consulta peças e serviços da OS por ID de linha ordenado; quantidade finita e >0; nome limpo de HTML e limitado a 500 caracteres; valores monetários em centavos. | model::retrato L14–44 |
| ORC-PUB-002 | Retrato contém OS, cliente, itens (tipo,item,nome,quantidade,unitario_c,desconto_c,total_c) e pecas_c,servicos_c,desconto_c,total_c. Quantidade é string derivada de float; valor em centavos arredondado, não negativo e limitado a 1 bilhão de reais antes da conversão. | retrato; centavos L621–627 |
| ORC-PUB-003 | Hash SHA256 do JSON do retrato comercial. Apresentação é adicionada ao conteúdo depois da conferência do hash comercial; não confundir conteudo_hash com SHA256 de todos os bytes da coluna conteudo. | hash L46–49, publicarSobTrava L95–107 |
| ORC-PUB-004 | Operador positivo, chave 16–64 caracteres, hash esperado 64 hex minúsculos; trava OS; replay exato retorna versão existente. Nova publicação recusa entrega ativa, Cancelado, itens vazios ou hash divergente. | publicar L72–80, publicarSobTrava L84–98 |
| ORC-PUB-005 | JSON final <=60000 bytes; número = quantidade de versões da OS +1; inserir versão e evento, apontar estado ativo para nova versão. Tudo sob mesma transação. | publicarSobTrava L99–116 |
| ORC-PUB-006 | Alterar status para Negociação somente se estiver em etapa de orçamento. Se retorno e módulo de garantia ativo, registrar orçamento no fluxo de garantia sob mesma trava. | publicarSobTrava L117–125 |
| ORC-PUB-007 | Retirada exige versão atual ativa, operador e chave válidos; grava retirar, ativo=0; se status Orçamento recusado, retorna a Orçamento. Não exclui versão nem troca token neste método. | retirar L261–283 |
| ORC-PUB-008 | Proteção de histórico independe da flag de orçamento quando existe tabela/versão. Exclusão de cadastro de item ligado a OS publicada com desconto efetivo é protegida pelo helper; falha ao reconstruir retrato é tratada conservadoramente. | helper::trifaseOrcamentoTemHistorico L9–13, trifaseCatalogoItemProtegido L178+ |

## Condições comerciais e dados publicados

Campos POST publico_equipamento, publico_defeito, publico_diagnostico, publico_pagamento, publico_prazo, publico_garantia têm limites 500,4000,4000,1000,500,8000 caracteres, respectivamente; UTF-8, texto trim, controles específicos recusados. Não obter notas privadas diretamente no retrato comercial. Quando condicoes_opcoes='1', o servidor converte as escolhas em texto fechado:

- Pagamento: à vista, cartão 2–24 parcelas, outra condição; pelo menos uma opção.
- Prazo: vazio, 1/2/3/5/7/10/15/20/30 dias úteis, ou personalizado não vazio. Importar/aguardar peça altera texto e referência de início do prazo.
- Garantia: 30/60/90/120 dias ou texto personalizado não vazio; termo opcional deve existir, texto limpo incorporado à publicação.
- Reabertura de escolhas interpreta textos conhecidos; quando termo antigo não corresponde ao cadastro atual, preserva texto personalizado em vez de substituir.

Fonte: [helper L23–171](../../application/helpers/trifase_orcamento_helper.php#L23-L171), [controller L294–318](../../application/controllers/Trifase_orcamentos.php#L294-L318). Essas condições são apresentação do orçamento, não registro de pagamento real, promessa automática de entrega ou alteração do prazo técnico de garantia.

## Negociação auditada

| ID | Regra e aceite | Fonte |
|---|---|---|
| ORC-NEG-001 | Exigir módulos financeiro/entrega ativos, tabelas de obrigação/evento/projeção, cancelamento, lançamentos, cobranças e coluna negociacao. | negociacaoIndisponivel L196–220 |
| ORC-NEG-002 | Recusar Cancelado/Faturado, faturado!=0, lançamento, entrega, obrigação/eventos/projeção, cobrança, descrição histórica de fatura, pedido de cancelamento pendente. | validarNegociacao L222–239 |
| ORC-NEG-003 | Exigir versão vigente e hash anterior; calcular desconto sobre total + desconto anterior via osCalcularDesconto, sem gravar na prévia. | validarNegociacao, calcularNegociacao L240–258, preverDesconto L131–140 |
| ORC-NEG-004 | Prévia HTTP salva versão/hash/expiração em sessão por OS durante 600s; confirmação exige mesmo hash, versão, prazo e confirmar='1'. | controller::prever_desconto L94–120, negociar_desconto L123–152 |
| ORC-NEG-005 | Motivo interno UTF-8 não vazio até 2000; chave e hashes; recusar proposta sem alteração e hash proposto divergente. | model::negociarDesconto L143–166 |
| ORC-NEG-006 | Atualizar desconto na OS, reler/recalcular, publicar nova versão preservando apresentação anterior, auditar motivo e valores antes/depois em JSON. Falha reverte desconto e publicação; link não é alterado. | negociarDesconto L167–181 |

```mermaid
sequenceDiagram
 participant U as Operador
 participant C as Controller
 participant M as Model
 U->>C: POST prever_desconto
 C->>M: Calcular sem gravar
 M-->>C: retrato/hash_proposto
 C-->>U: Previa e sessao 600s
 U->>C: POST negociar_desconto
 C->>C: Conferir sessao e confirmacao
 C->>M: Trava OS e revalidacao
 M->>M: Atualizar desconto e recalcular
 M->>M: Inserir versao/evento e estado ativo
 M-->>C: Commit ou rollback
```

## Resposta registrada pela equipe e regularização

| ID | Regra observada | Fonte |
|---|---|---|
| ORC-COM-001 | Canal telefone/whatsapp/presencial; data YYYY-MM-DD ou datetime-local YYYY-MM-DDTHH:mm não futura. Data sem hora persiste comunicado_data, comunicado_em NULL; datetime persiste comunicado_em, comunicado_data NULL. | validarComunicacao L313–341 |
| ORC-COM-002 | Normalizar CRLF; observação UTF-8 até 2000, recusar controles e caracteres bidi listados. Regularização exige justificativa trim 5–2000 e mesmos controles. | validarComunicacao L342–364 |
| ORC-COM-003 | Resposta interna normal exige confirmar_retrato e hash da prévia no controller; model revalida hash atual. Se versão registrada selecionada ficou obsoleta e não há entrega, pode criar novo retrato e decisão atomicamente, sem publicação manual. | controller L195–224, model L443–459, snapshotParaResposta L492–529 |
| ORC-COM-004 | Regularização exige entrega ativa; se retrato atual não vigente, pode aceitar versão histórica ativa de mesmo cliente e ID, em OS não Cancelado. | model L431–442, L463–466 |
| ORC-COM-005 | Com entrega ativa, canal público não registra decisão nova; equipe só registra data informada até a data de entrega, grava entrega_id e regularizacao_tardia=1. Sem mudar andamento após entrega. | model L467–488 |
| ORC-COM-006 | Regularização tem justificativa e permissão extra; resposta interna normal com entrega também marca tardia quando aceita, mas não passa pela validação de justificativa da regularização explícita. Não confundir esses caminhos. | registrarRespostaInterna L301, registrarRegularizacao L307, validarComunicacao L353–363, registrarResposta L468–478 |
| ORC-COM-007 | criado_em é horário efetivo de gravação, diferente de data/hora de comunicação; nome informado da pessoa e operador da sessão são distintos. | evento L594–603 |

## Contratos HTTP internos

Prefixo trifase_orcamentos/{acao}/{id}. ID inteiro positivo e OS existente; não POST nas mutações retorna 405. Permissões cumulativas vOs+vLancamento para visualizar (GET/HEAD); acrescentar eOs+publicarOrcamento em todas as mutações, e regularizarOrcamento na regularização.

| Ação | Campos POST principais | Resposta |
|---|---|---|
| publicar | retrato_hash,operacao,confirmar e apresentação/condições acima | flash e redirect conforme controller |
| prever_desconto | versao,hash_anterior,tipo(real/porcento),valor,motivo | painel com prévia; sem mutação do domínio |
| negociar_desconto | versao,hash_anterior,hash_proposto,tipo,valor_codificado,motivo_codificado,operacao,confirmar | Base64 estrito de valor/motivo; valida prévia; redirect ou erro |
| retirar | versao,operacao,confirmar | desativar publicação |
| registrar_resposta | retrato_hash,confirmar_retrato,versao,decisao,nome,confirmar,operacao,canal,comunicado_em,observacao | flash sucesso/erro e redirect à seção compartilhamento |
| regularizar_resposta | versao,decisao,nome,confirmar,operacao,canal,comunicado_em,observacao,justificativa | redirect em sucesso; 422 texto de domínio/500 runtime |

Campos lidos por comunicacaoPost exigem application/x-www-form-urlencoded; leitura via input_stream sem transformação adicional. Não documentar como JSON API. Erros de permissão explícitos 403, mas MY_Controller pode bloquear antes.

## Testes e revisão

Oráculos derivados (não executados): mudança de item após prévia recusa publicação; alteração só de apresentação não equivale a mudança de hash comercial; falha após atualizar desconto reverte; expiração de prévia e hash divergente recusados; nova versão preserva condições; comunicação só data não inventa hora; equipe pode registrar novo retrato quando permitido; regularização usa versão histórica do mesmo cliente, sem mudar entrega/status; rejeitar data posterior à entrega; reenvio não cria versão/decisão duplicada. Associar asserts existentes em [inventário](INVENTARIO.md) e validar no laboratório. Verificar particularmente diferença entre regularização explícita e resposta interna tardia normal antes de eventual mudança de regra.

## Evidência focal da jornada ordinária — DSH-098 (06/12/2026)

Candidato `d80976f8db089db48e2077cec78b3b364a0a4aab`. Recibo `dsh/MAPOS-DSH-098/RECIBO-JORNADA-CANONICA.md` e consolidação [ACHADOS](ACHADOS_REVISAO.md): execução UI + DB reportada com publicação de versão 1, peças 10000c, serviço 5000c, desconto 1500c, líquido 13500c; uma aprovação normal do cliente sintético, estado comercial Aprovado. Oráculo 7/7 (versão ativa, composição/líquido, dois itens no retrato, vínculo da aprovação e unicidade da versão). Estoque 10→8 na inclusão e 8→8 durante publicação/aprovação; versões 0→1; obrigações, eventos financeiros, entrega, faturamento, lançamentos e cobranças zero.

**Regra confirmada no recorte:** publicar/aprovar orçamento não repete baixa de estoque nem constitui recebimento, faturamento ou entrega. A prova liga versão, retrato, valores e autoria/decisão conforme o caso executado; não demonstra todos os canais, replay, CSRF, autorização negativa, concorrência ou regularização tardia. Quatro estados PASS e provas componentes, RC0 e manifesto 3/3 reportados; freeze v1.0.3 adotado localmente conforme consolidação. Não declarar todos os oráculos históricos desta página executados. A jornada de fechamento DSH-092 é outra fixture/run; não fundi-las numa única E2E.
