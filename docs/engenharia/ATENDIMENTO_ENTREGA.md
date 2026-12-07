# MOD-ATE / MOD-ENT — Conclusão técnica e entrega física

Baseline: d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Estado V-SRC: models integralmente lidos; controllers examinados nos contratos de ação. Dicionário físico: [cadastros/OS](banco/CADASTROS_OS.md#trifase_atendimentos), [operações](banco/OPERACOES.md#trifase_entregas_eventos). Nenhum teste executado nesta auditoria.

## Atendimento

Fonte: [Trifase_atendimento_model.php](../../application/models/Trifase_atendimento_model.php#L10-L109), [controller](../../application/controllers/Trifase_atendimentos.php).

| ID | Regra e aceitação | Método |
|---|---|---|
| ATE-001 | Operador positivo; status em Orçamento, Negociação, Orçamento recusado, Aberto, Aprovado, Em Andamento, Aguardando Peças, Finalizado. Não aceitar Cancelado/Faturado como origem. Mesmo status não grava. | alterarAndamento L10–29 |
| ATE-002 | Mudança para recusado exige fluxo de orçamento; Finalizado não permitido com pedido de cancelamento pendente. | prepararTransicao L31–56; [helper](../../application/helpers/trifase_atendimento_helper.php) |
| ATE-003 | Reabrir Finalizado exige ausência de retorno derivado e entrega ativa, e conclusão ou referência financeira conhecida. | prepararTransicao L35–44 |
| ATE-004 | Retorno cuja avaliação escolheu troca/devolução exige solução executada antes de concluir, quando módulo de garantia ativo. | prepararTransicao L46–51 |
| ATE-005 | Primeira conclusão usa referência financeira existente ou data atual; nunca a previsão dataFinal. | prepararTransicao L53–55 |
| ATE-006 | Registro manual somente Finalizado sem conclusão nem referência financeira. | registrarConclusao L58–66 |
| ATE-007 | Data real YYYY-MM-DD, entre entrada e hoje inclusive; prazo 0–9999, retorno força zero; usuário positivo. | gravarConclusao L82–96 |
| ATE-008 | Sob trava OS, inserir histórico e atualizar status juntos; conclusão registra dados próprios, sem obrigação ou recebimento. | alterarAndamento, transacao |

O estado 'Orçamento recusado' consta na lista inicial, mas uma transição direta para ele é recusada pelo helper. Não confundir lista de valores com transições autorizadas.

### Contrato HTTP

POST trifase_atendimentos/andamento/{id}: status, confirmar='1'. POST trifase_atendimentos/conclusao/{id}: conclusao, confirmar='1'. Ambos exigem vOs + eOs e operador da sessão. Não POST → 405. Erros de domínio tratados pelo controller; não pressupor o mesmo formato de resposta de outras ações.

### Semântica persistida

| Campo | Significado e escrita |
|---|---|
| trifase_atendimentos.os_id | OS concluída, PK/FK; uma referência por OS |
| concluido_em | data técnica real, não data prevista |
| garantia_dias | prazo capturado ao concluir; retorno força 0 |
| usuario_id | operador que registrou |
| registrado_em | instante do registro pelo servidor |

A referência alternativa `trifase_financeiro_obrigacoes.garantia_inicio` é consultada somente quando tabela/coluna existem. Alterar dataFinal ou reabrir não reescreve a conclusão anterior no model examinado.

## Entrega

Fonte: [Trifase_entrega_model.php](../../application/models/Trifase_entrega_model.php), [controller](../../application/controllers/Trifase_entregas.php).

| ID | Regra e aceitação | Método |
|---|---|---|
| ENT-001 | Entrega exige recebedor (150), itens (10000), observações opcionais (10000), terceiro '0'/'1' e confirmou_condicoes='1'. | registrar L36–44 |
| ENT-002 | Terceiro exige autorização (500); para titular, autorização armazenada vazia. UTF-8 sem NUL e trim. | registrar L45–48; texto L104 |
| ENT-003 | Data válida YYYY-MM-DD, não futura nem anterior à entrada. Gravar entregue_em com 00:00:00; registrado_em com horário real. | registrar L49–67 |
| ENT-004 | Uma entrega ativa; mesma operação/hash retorna ID; chave diferente com entrega existente ou mesma chave/hash diferente recusada. | registrar, repeticao L117–127 |
| ENT-005 | Equipamento do comprovante é retrato da OS ou substituta em garantia. | registrar L69 |
| ENT-006 | Inserir evento registrar e projeção ativa atomicamente; não atualizar OS, saldo ou estoque neste model. | registrar L65–76, transacao |
| ENT-007 | Correção exige evento ativo da mesma OS, motivo 5–500, operador positivo; inserir cancelar e remover projeção, conservar original. | cancelar L79–102 |
| ENT-008 | Comprovante somente evento registrar da OS pedida, com indicação de cancelamento se existente; seleção não contém autorização, observação ou custo. | comprovante L24–34 |

O model não exige quitação nem status Finalizado para registrar entrega. A confirmação de condições é obrigatória; não inventar bloqueio por saldo. Outras barreiras de acesso dependem do controller e helpers.

### HTTP

| Ação | Método | Permissões | Entrada |
|---|---|---|---|
| trifase_entregas/registrar/{id} | POST | vOs + registrarEntrega | recebedor, itens, observacoes, terceiro, autorizacao, entregue_em, confirmou_condicoes, operacao |
| trifase_entregas/cancelar/{id} | POST | vOs + corrigirEntrega | evento_id positivo, motivo, operacao |
| trifase_entregas/comprovante/{id}/{evento} | GET/HEAD | vOs | IDs da OS/evento |

### Semântica persistida

| Campo(s) | Finalidade |
|---|---|
| trifase_entregas_eventos.id/os_id | identidade do evento e atendimento |
| tipo | registrar ou cancelar |
| referencia_id | evento original na correção |
| entregue_em/registrado_em | data física informada vs instante de auditoria |
| usuario_id | operador de sessão |
| recebedor/terceiro/autorizacao | identificação, indicador e autorização declarada de terceiro |
| equipamento/itens | retratos textuais da unidade e itens entregues |
| observacoes/confirmou_condicoes | observação interna e confirmação explícita |
| motivo | justificativa da correção |
| operacao/payload_hash | idempotência global por chave; SHA256 do JSON dos dados normalizados/autor/OS |
| trifase_entregas_estado.os_id/evento_id | projeção de entrega atualmente ativa; join também verifica igualdade de os_id |

```mermaid
flowchart LR
 A[Sem entrega ativa] -->|registrar| B[Evento registrar e estado ativo]
 B -->|cancelar com motivo| C[Evento cancelar e remocao do estado]
 C -->|novo registro| B
```

## Rastreabilidade

Nomes de testes localizados, conteúdo integral/asserts e execução ainda a confirmar.

| Requisito | Método existente |
|---|---|
| ATE-005/008 | [TrifaseAtendimentoTest::testConcluirSemObrigacaoNaoCriaFinanceiroNemUsaPrevisao](../../tests/Unit/TrifaseAtendimentoTest.php#L36) |
| ATE-005 | [testReferenciaFinanceiraConhecidaPreservadaSemAlterarObrigacao](../../tests/Unit/TrifaseAtendimentoTest.php#L52) |
| ATE-006/007 | [testConclusaoManualUmaVezEDatasInvalidasNegadas](../../tests/Unit/TrifaseAtendimentoTest.php#L60) |
| ATE-003 | [testNaoReabreEntregueNemConclusaoDesconhecida](../../tests/Unit/TrifaseAtendimentoTest.php#L75) |
| ENT-004/007 | [TrifaseEntregaTest::testRetiradaReenvioECorrecaoPreservamOriginalEOs](../../tests/Unit/TrifaseEntregaTest.php#L42) |
| ENT-004 | [testSegundaEntregaAtivaEChaveReutilizadaComDadosDiferentesSaoRecusadas](../../tests/Unit/TrifaseEntregaTest.php#L64) |
| ENT-001/002 | [testTerceiroExigeAutorizacaoEConfirmacaoDeCondicoes](../../tests/Unit/TrifaseEntregaTest.php#L78) |
| ENT-008 | [testComprovanteConfereOsEOmiteInformacoesInternas](../../tests/Unit/TrifaseEntregaTest.php#L92) |
| ENT-003/007 | [testNaoCancelaEntregaDeOutraOsNemDataAnteriorAEntrada](../../tests/Unit/TrifaseEntregaTest.php#L109) |
| ENT-006 | [testFalhaNaProjecaoDesfazEventoInteiro](../../tests/Unit/TrifaseEntregaTest.php#L122) |

Pendências: flags e renderização por perfil, teste HTTP/CSRF, impressão real, concorrência MySQL e verificação de asserts. Não repetir operação em OS real.

### Complemento de interface

[Manual UI-02](MANUAL_OPERACOES_ESPECIALIZADAS.md) documenta conclusão, retirada e correção. ACH-043 registra dependência da apresentação piloto no atalho pós-cancelamento e na rota de retorno de entrega; validação em navegador com flags/capacidades isoladas pendente. Não confundir navegação com falha do comando.

## Evidência focal de conclusão, garantia e entrega — DSH-088/092 (06/12/2026)

Candidato `d80976f8db089db48e2077cec78b3b364a0a4aab`. DSH-088, `dsh/MAPOS-DSH-088/RECIBO-CONCLUSAO-ENTREGA.md`: modelos reais, saldo formalizado 13500c e recebido zero antes/depois; Em Andamento→Finalizado, conclusão 06/12, previsão 14/12, garantia 90 dias a partir da conclusão até 06/03/2027. Registro de entrega/retirada pelo próprio cliente sintético e evento/estado ativo vinculados. Cinco checks, RC0, manifesto 12/12 reportados; tentativa de bootstrap anterior RC255 registrada. São operações independentes compostas, não prova de que uma exige a outra.

DSH-092: via UI, OS quitada 13500c; Aberto→Em Andamento→Finalizado, conclusão 06/12, previsão 20/12 preservada, garantia 90 dias, entrega ativa e comprovante acessível. Após fechamento, saldo zero, pagamentos não repetidos e datas preservadas; oráculo nativo 9 PASS, manifesto 14/14. Ver [FIN](FINANCEIRO_OS.md). Em ambos os cenários, fatos técnicos, financeiros e entrega não são intercambiáveis. A retirada com saldo aberto observada no modelo não autoriza presumir política universal de entrega ou fluxo web idêntico. Sem provas de concorrência, autorização negativa, cancelamento, retorno em garantia e todos os ramos; nenhum novo teste.
