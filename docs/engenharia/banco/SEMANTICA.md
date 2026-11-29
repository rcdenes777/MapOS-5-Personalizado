# DAT-SEM-01 — Dicionário semântico verificado (recortes 1 a 11)

Baseline de código d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Fonte física [DOC-DB-01](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual). Estado V-SRC: significado observado em leitura direta dos caminhos de escrita/consulta dos models; não prova de todos os consumidores. Tipos, nullabilidade, índices e defaults: [dicionário físico](README.md). Não reproduz dados reais. O significado de campos não documentados aqui permanece pendente no inventário semântico, mesmo quando o nome parece autoexplicativo.

## trifase_atendimentos (5 campos)

[Contrato do módulo](../ATENDIMENTO_ENTREGA.md) · [Fonte de implementação](../../../application/models/Trifase_atendimento_model.php#L82-L96)

| Campo | Semântica observada |
|---|---|
| `os_id` | OS cuja conclusão técnica foi registrada; uma referência por OS. |
| `concluido_em` | Data real da conclusão, não previsão de entrega. |
| `garantia_dias` | Prazo capturado na conclusão; zero para retorno. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `registrado_em` | Instante do registro da conclusão pelo servidor. |

## trifase_entregas_estado (2 campos)

[Contrato do módulo](../ATENDIMENTO_ENTREGA.md) · [Fonte de implementação](../../../application/models/Trifase_entrega_model.php#L11-L17)

| Campo | Semântica observada |
|---|---|
| `os_id` | OS com entrega ativa. |
| `evento_id` | Evento de registro de entrega ativo; consulta verifica também igualdade de OS. |

## trifase_entregas_eventos (17 campos)

[Contrato do módulo](../ATENDIMENTO_ENTREGA.md) · [Fonte de implementação](../../../application/models/Trifase_entrega_model.php#L36-L102)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `os_id` | Identificador da OS do registro. |
| `tipo` | registrar ou cancelar (correção). |
| `referencia_id` | Evento original apontado pela correção. |
| `entregue_em` | Data física informada da retirada, armazenada com 00:00:00. |
| `registrado_em` | Instante de gravação pelo servidor. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `recebedor` | Nome informado de quem retirou. |
| `terceiro` | Indicador 0/1 de retirada por terceiro. |
| `autorizacao` | Autorização declarada de terceiro; vazia para titular. |
| `equipamento` | Retrato textual da unidade entregue, incluindo substituta quando aplicável. |
| `itens` | Descrição dos itens entregues. |
| `observacoes` | Observações declaradas no registro. |
| `confirmou_condicoes` | Confirmação explícita das condições de retirada. |
| `motivo` | Justificativa da correção. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_equipamento_correcoes (9 campos)

[Contrato do módulo](../EQUIPAMENTOS_CADASTROS.md) · [Fonte de implementação](../../../application/models/Trifase_equipamento_model.php#L66-L113)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `os_id` | Identificador da OS do registro. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `antes` | JSON dos campos corrigíveis antes da alteração. |
| `depois` | JSON dos campos corrigíveis depois da alteração; sobrepõe retrato na leitura porOs. |
| `motivo` | Justificativa da correção de identificação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_equipamento_modelos (7 campos)

[Contrato do módulo](../EQUIPAMENTOS_CADASTROS.md) · [Fonte de implementação](../../../application/models/Trifase_equipamento_model.php#L223-L245)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `tipo` | Classe placa/celular/outro. |
| `marca` | Marca do catálogo. |
| `modelo` | Nome do modelo do catálogo. |
| `chave` | SHA256 do JSON de tipo e marca/modelo normalizados. |
| `usuario_id` | Operador da criação do catálogo; correção de cadastro não reatribui este campo. |
| `atualizado_em` | Instante da criação ou atualização de catálogo. |

## trifase_equipamentos (9 campos)

[Contrato do módulo](../EQUIPAMENTOS_CADASTROS.md) · [Fonte de implementação](../../../application/models/Trifase_equipamento_model.php#L174-L204)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `modelo_id` | Modelo de catálogo da unidade física. |
| `cliente_id` | Cliente proprietário da unidade. |
| `selo` | Identificador de selo declarado. |
| `selo_chave` | SHA256 do selo sem whitespace e em maiúsculas; NULL quando selo vazio. |
| `serie` | Número de série declarado. |
| `imei` | IMEI declarado. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |

## trifase_os_equipamentos (14 campos)

[Contrato do módulo](../EQUIPAMENTOS_CADASTROS.md) · [Fonte de implementação](../../../application/models/Trifase_equipamento_model.php#L209-L220)

| Campo | Semântica observada |
|---|---|
| `os_id` | OS à qual pertence o retrato de entrada. |
| `equipamento_id` | Unidade física vinculada. |
| `tipo` | Tipo capturado no vínculo. |
| `marca` | Marca capturada no vínculo. |
| `modelo` | Modelo capturado no vínculo. |
| `selo` | Selo capturado no vínculo. |
| `serie` | Série capturada no vínculo. |
| `imei` | IMEI capturado no vínculo. |
| `itens_recebidos` | Itens recebidos nesta entrada. |
| `estado_entrada` | Estado físico declarado nesta entrada. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `vinculado_em` | Instante do vínculo. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_cadastros_eventos (10 campos)

[Contrato do módulo](../EQUIPAMENTOS_CADASTROS.md) · [Fonte de implementação](../../../application/models/Trifase_cadastro_model.php#L20-L107)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `tipo` | Discriminador cliente/modelo/unidade. |
| `recurso_id` | PK da tabela correspondente ao tipo; referência polimórfica. |
| `antes` | JSON anterior; para cliente deriva do evento anterior. |
| `depois` | JSON dos campos alteráveis após a correção. |
| `motivo` | Justificativa da mudança explícita. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_estoque_eventos (16 campos)

[Contrato do módulo](../ESTOQUE_CUSTOS.md) · [Fonte de implementação](../../../application/models/Trifase_estoque_model.php#L36-L102)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `produto_id` | Produto associado ao movimento. |
| `tipo` | Tipo do movimento; determina efeito físico e semântica da quantidade. |
| `origem` | Descrição textual da origem da operação. |
| `quantidade` | Delta físico ou quantidade de inicialização/consumo/conciliação, conforme tipo. |
| `saldo_antes` | Saldo antes do movimento; inicial registra zero. |
| `saldo_depois` | Saldo físico após movimento. |
| `custo_unitario_c` | Custo unitário informado em centavos, nullable. |
| `data_movimento` | Data declarada do movimento. |
| `motivo` | Justificativa da movimentação. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |
| `os_id` | Identificador da OS do registro. |
| `os_item_id` | ID da linha produtos_os, validada junto com OS e produto. |

## trifase_os_custos (12 campos)

[Contrato do módulo](../ESTOQUE_CUSTOS.md) · [Fonte de implementação](../../../application/models/Trifase_estoque_model.php#L106-L216)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `os_id` | Identificador da OS do registro. |
| `item_id` | ID da linha de produto ou serviço, conforme tipo. |
| `tipo` | Discriminador produto/servico. |
| `quantidade` | Quantidade inteira capturada no registro; resumo usa quantidade atual convertida para int. |
| `custo_unitario_c` | Custo unitário em centavos; NULL para referência desconhecida. |
| `descricao` | Descrição capturada na inclusão ou motivo informado na correção. |
| `origem` | Origem do custo: cadastro na inclusão ou custo informado pela equipe. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_servico_custos (9 campos)

[Contrato do módulo](../ESTOQUE_CUSTOS.md) · [Fonte de implementação](../../../application/models/Trifase_estoque_model.php#L132-L154)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `servico_id` | Serviço cujo custo unitário de referência foi definido. |
| `valor_c` | Custo unitário em centavos. |
| `motivo` | Justificativa da definição. |
| `anterior` | ID da versão anterior esperada ou zero para primeira definição. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_garantia_retornos (12 campos)

[Contrato do módulo](../RETORNOS_GARANTIA.md) · [Fonte de implementação](../../../application/models/Trifase_retorno_model.php#L142-L164)

| Campo | Semântica observada |
|---|---|
| `os_id` | Identificador da OS do registro. |
| `origem_id` | OS raiz da garantia. |
| `anterior_id` | OS imediatamente anterior na cadeia de retorno. |
| `equipamento_id` | Unidade física capturada no retorno. |
| `cliente_id` | Cliente da OS raiz. |
| `conclusao_origem` | Data real de conclusão congelada da origem. |
| `prazo_origem` | Prazo em dias capturado da origem. |
| `vencimento_origem` | Conclusão + prazo; NULL quando sem prazo positivo. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_garantia_eventos (14 campos)

[Contrato do módulo](../RETORNOS_GARANTIA.md) · [Fonte de implementação](../../../application/models/Trifase_retorno_model.php#L266-L271)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `os_id` | Identificador da OS do registro. |
| `tipo` | avaliar, custo ou corrigir_custo. |
| `cobertura` | avaliacao/coberto/nao_coberto em avaliação; vazio em eventos de custo. |
| `diagnostico` | Diagnóstico informado na avaliação. |
| `solucao` | Solução selecionada ou vazio quando indefinida. |
| `motivo` | Motivo da avaliação, descrição do custo ou justificativa de correção. |
| `valor_c` | Custo interno declarado em centavos, inclusive valor original em correção. |
| `minutos` | Tempo de trabalho declarado; correção reproduz valor original. |
| `referencia_id` | Evento de custo corrigido. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_garantia_operacoes (10 campos)

[Contrato do módulo](../RETORNOS_GARANTIA.md) · [Fonte de implementação](../../../application/models/Trifase_garantia_model.php#L270-L281)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `os_id` | Identificador da OS do registro. |
| `origem_id` | Raiz da garantia. |
| `avaliacao_id` | Evento de avaliação que fundamenta a operação. |
| `tipo` | orcamento/troca/reembolso/corrigir_reembolso. |
| `dados` | JSON de contexto específico da operação. |
| `usuario_id` | Identificador do operador que realizou a ação. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave de identificação de operação para controle de reenvio. |
| `payload_hash` | Hash do conteúdo da operação; usado para recusar reutilização incompatível da chave. |

## trifase_garantia_trocas (10 campos)

[Contrato do módulo](../RETORNOS_GARANTIA.md) · [Fonte de implementação](../../../application/models/Trifase_garantia_model.php#L110-L116)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `os_id` | OS de retorno em que se executou a troca. |
| `origem_id` | Raiz da garantia. |
| `evento_id` | Evento de execução da troca. |
| `antiga_id` | Unidade física substituída. |
| `nova_id` | Unidade física substituta. |
| `produto_id` | Produto de estoque utilizado, NULL na troca externa. |
| `identificacao` | JSON da identificação da substituta. |
| `destino_antiga` | Destino declarado da unidade antiga. |
| `custo_c` | Custo interno conhecido em centavos ou NULL. |

## trifase_garantia_reembolsos (13 campos)

[Contrato do módulo](../RETORNOS_GARANTIA.md) · [Fonte de implementação](../../../application/models/Trifase_garantia_model.php#L120-L196)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `os_id` | OS de retorno. |
| `origem_id` | OS raiz cuja obrigação é ajustada. |
| `evento_id` | Operação de reembolso. |
| `valor_c` | Valor monetário devolvido em centavos. |
| `credito_c` | Abatimento em centavos aplicado à obrigação; pode diferir de valor_c. |
| `modo` | parcial ou total. |
| `data_evento` | Data declarada da devolução. |
| `forma` | Forma declarada da devolução. |
| `referencia` | Referência declarada do fato financeiro. |
| `motivo` | Justificativa. |
| `despesa_id` | Lançamento de despesa projetado. |
| `cancelado_id` | Operação corretiva; NULL enquanto não corrigido. |

## api_refresh_tokens (10 campos)

[Contrato do módulo](../API_V1.md) · [Fonte de implementação](../../../application/models/../libraries/Refresh_token.php#L64-L188)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador do registro/evento; gerado pelo banco. |
| `usuario_id` | Operador dono da sessão API. |
| `familia` | Identificador aleatório da cadeia de renovação. |
| `token_hash` | SHA256 do refresh token; não guarda token original. |
| `criado_em` | Instante de emissão. |
| `expira_em` | Prazo do refresh token. |
| `usado_em` | Instante de consumo na renovação; NULL se ainda não usado. |
| `revogado_em` | Instante de revogação da família/token; NULL se não revogado. |
| `ip` | IP associado à emissão, limitado a 45 caracteres. |
| `user_agent` | User-agent associado à emissão, limitado a 255 caracteres. |

## Segundo recorte — orçamento, financeiro, canais públicos e núcleo OS

## trifase_orcamento_versoes (7 campos)

[Contrato do módulo](../ORCAMENTO_PUBLICACAO.md) · [Fonte de implementação](../../../application/models/Trifase_orcamento_model.php#L84-L125)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade do registro, gerada pelo banco. |
| `os_id` | Identificador da OS relacionada. |
| `numero` | Número sequencial por OS, calculado como quantidade de versões +1. |
| `conteudo` | JSON do retrato comercial da versão e apresentação opcional; não reconstruir do cadastro vivo. |
| `conteudo_hash` | SHA256 do retrato comercial antes de acrescentar apresentação; não é hash integral do JSON persistido. |
| `usuario_id` | Operador que publicou/criou a versão. |
| `criado_em` | Instante de gravação pelo servidor. |

## trifase_orcamento_eventos (20 campos)

[Contrato do módulo](../ORCAMENTO_PUBLICACAO.md) · [Fonte de implementação](../../../application/models/Trifase_orcamento_model.php#L383-L603)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade do registro, gerada pelo banco. |
| `os_id` | Identificador da OS relacionada. |
| `versao_id` | Versão a que pertence o evento. |
| `tipo` | publicar, retirar, aprovar ou recusar, conforme evento. |
| `nome` | Nome informado de quem decidiu; vazio na publicação/retirada. |
| `usuario_id` | Operador da equipe; NULL nas respostas diretas do cliente. |
| `criado_em` | Instante de gravação pelo servidor. |
| `decisao_versao` | ID da versão para eventos decisórios; NULL para publicação/retirada, permitindo UNIQUE de decisão. |
| `operacao` | Chave idempotente de operação, sujeita à validação do módulo. |
| `payload_hash` | SHA256 dos dados da operação normalizada, usado na comparação de reenvio. |
| `canal` | telefone, whatsapp ou presencial quando comunicação registrada pela equipe. |
| `comunicado_em` | Data/hora informada da comunicação; NULL quando só data conhecida. |
| `observacao` | Observação declarada da comunicação, nullable. |
| `regularizacao_tardia` | Indicador de registro após entrega ou regularização explícita. |
| `justificativa` | Motivo declarado na regularização explícita; não inferir preenchimento em todo evento tardio. |
| `entrega_id` | ID da entrega ativa referenciada ao registrar comunicação tardia. |
| `comunicado_data` | Data informada sem hora; alternativa a comunicado_em. |
| `negociacao` | JSON de auditoria do desconto: motivo, versão anterior, tipo, valor solicitado e totais/descontos antes/depois. |
| `ator_tipo` | Tipo de autor da decisão: equipe, link_publico ou cliente_autenticado; outros eventos/legado podem ser NULL. |
| `ator_cliente_id` | Cliente da sessão autenticada que decidiu; NULL para equipe/link público/legado. |

## trifase_orcamento_estado (3 campos)

[Contrato do módulo](../ORCAMENTO_PUBLICACAO.md) · [Fonte de implementação](../../../application/models/Trifase_orcamento_model.php#L51-L54)

| Campo | Semântica observada |
|---|---|
| `os_id` | OS com apontador da última publicação. |
| `versao_id` | Versão corrente, join também exige mesma OS. |
| `ativo` | 1 publicação ativa, 0 retirada; ativo não comprova que hash ainda é vigente. |

## trifase_financeiro_obrigacoes (8 campos)

[Contrato do módulo](../FINANCEIRO_CORRECOES.md) · [Fonte de implementação](../../../application/models/Trifase_financeiro_model.php#L29-L152)

| Campo | Semântica observada |
|---|---|
| `os_id` | OS da obrigação, uma por OS. |
| `bruto_c` | Total bruto em centavos; acerto pode preservar descontos já apropriados ao recompor bruto. |
| `desconto_c` | Desconto total em centavos; inclui parcela já apropriada após acerto. |
| `vencimento` | Data de vencimento da obrigação. |
| `principal_id` | ID do lançamento nativo principal que projeta o saldo, não nova receita adicional. |
| `usuario_id` | Operador da formalização/conciliação ou acerto que atualiza obrigação. |
| `garantia_inicio` | Referência técnica legada da data de conclusão; registro de atendimento prevalece na leitura de metadados. |
| `origem` | Marcador de origem da obrigação; conciliada usa legado; criação comum usa default físico. |

## trifase_financeiro_eventos (14 campos)

[Contrato do módulo](../FINANCEIRO_CORRECOES.md) · [Fonte de implementação](../../../application/models/Trifase_financeiro_model.php#L59-L240)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade do registro, gerada pelo banco. |
| `os_id` | Identificador da OS relacionada. |
| `tipo` | receber, estornar, devolver ou regularizar; projeção interpreta por tipo. |
| `referencia_id` | Evento de recebimento ou estorno corrigido; NULL em fato original. |
| `valor_c` | Valor líquido em centavos; estorno armazena magnitude positiva, regularizar zero. |
| `desconto_c` | Parcela do desconto apropriada/revertida em centavos; zero em devolução/regularização. |
| `data_evento` | Data declarada do fato financeiro/correção. |
| `forma` | Meio de pagamento informado ou do evento corrigido; vazio em regularizar. |
| `lancamento_id` | Lançamento nativo de recebimento/despesa quando existe; NULL em correção. |
| `usuario_id` | Operador associado ao registro; quando atualizado, ver regra do módulo. |
| `motivo` | Justificativa de correção ou texto com comprovante e motivo na devolução. |
| `operacao` | Chave idempotente de operação, sujeita à validação do módulo. |
| `payload_hash` | SHA256 dos dados da operação normalizada, usado na comparação de reenvio. |
| `retificacao_cancelamento` | Tipo autorizado de retificação de cancelada, nullable: lancamento_incorreto, nao_compensado, validar_saldo_anterior. |

## trifase_financeiro_projecoes (3 campos)

[Contrato do módulo](../FINANCEIRO_CORRECOES.md) · [Fonte de implementação](../../../application/models/Trifase_financeiro_model.php#L585-L660)

| Campo | Semântica observada |
|---|---|
| `lancamento_id` | Lançamento nativo que projeta obrigação/evento; identidade da projeção. |
| `os_id` | Obrigação financeira a que pertence a projeção. |
| `ativo` | Indicador de projeção vigente; principal ativo se saldo>0; estorno desativa recebimento. |

## trifase_cancelamentos (11 campos)

[Contrato do módulo](../CANCELAMENTO_OS.md) · [Fonte de implementação](../../../application/models/Trifase_cancelamento_model.php#L484-L516)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade do registro, gerada pelo banco. |
| `os_id` | Identificador da OS relacionada. |
| `tipo` | Discriminador de evento do cancelamento (solicitar, retirar, etapas técnicas/itens, confirmar); interpretar pelo fluxo. |
| `pedido_id` | ID do pedido original, NULL na solicitação; referência lógica. |
| `solicitante` | Texto de quem solicitou (cliente cadastrado ou iniciativa da assistência), preservado nos eventos. |
| `motivo` | Justificativa do evento. |
| `retrato` | JSON de conferência e dados específicos do evento (solicitação, itens, acerto, etc.), limite 60000 bytes. |
| `usuario_id` | Operador associado ao registro; quando atualizado, ver regra do módulo. |
| `criado_em` | Instante de gravação pelo servidor. |
| `operacao` | Chave idempotente de operação, sujeita à validação do módulo. |
| `payload_hash` | SHA256 dos dados da operação normalizada, usado na comparação de reenvio. |

## trifase_cliente_publico_links (5 campos)

[Contrato do módulo](../PORTAL_CLIENTE.md) · [Fonte de implementação](../../../application/models/Trifase_cliente_publico_model.php#L21-L112)

| Campo | Semântica observada |
|---|---|
| `cliente_id` | Cliente titular do único slot agregado. |
| `token_hash` | SHA256 do token atual; NULL revogado; comparado também na sessão. |
| `token_cifrado` | Cópia cifrada recuperável pelo painel autorizado; NULL revogado. |
| `expira_em` | Epoch em segundos; só válido se maior que agora. |
| `usuario_id` | Operador emissor; revogação não altera este campo. |

## trifase_publico_links (6 campos)

[Contrato do módulo](../LINK_INDIVIDUAL.md) · [Fonte de implementação](../../../application/models/Trifase_publico_model.php#L23-L121)

| Campo | Semântica observada |
|---|---|
| `os_id` | OS titular do slot individual. |
| `token_hash` | SHA256 do token individual atual; NULL revogado; sem UNIQUE físico. |
| `expira_em` | Epoch em segundos; NULL revogado. |
| `usuario_id` | Operador de emissão ou renovação; revogação preserva. |
| `token_cifrado` | Cópia cifrada vinculada à OS para recuperação autorizada. |
| `validade_dias` | Prazo em dias usado na emissão/renovação; mantido na revogação. |

## trifase_publico_anexos (2 campos)

[Contrato do módulo](../LINK_INDIVIDUAL.md) · [Fonte de implementação](../../../application/models/Trifase_publico_model.php#L124-L197)

| Campo | Semântica observada |
|---|---|
| `os_id` | OS a cuja seleção pública pertence o anexo. |
| `anexo_id` | Anexo publicado daquela OS; par composto identifica a seleção, não o arquivo físico. |

## os_historico (6 campos)

[Contrato do módulo](../ORDENS_SERVICO.md) · [Fonte de implementação](../../../application/models/Os_model.php#L684-L717)

| Campo | Semântica observada |
|---|---|
| `idHistorico` | Identificador do evento de andamento. |
| `os_id` | Identificador da OS relacionada. |
| `status_anterior` | Estado anterior; NULL na abertura. |
| `status_novo` | Estado registrado na transição. |
| `usuarios_id` | Operador que mudou status; NULL quando sem usuário interno. |
| `data_hora` | Instante registrado da mudança; ordenação desempata por idHistorico. |

## os (18 campos)

[Contrato do módulo](../ORDENS_SERVICO.md) · [Fonte de implementação](../../../application/helpers/os_helper.php#L204-L259)

| Campo | Semântica observada |
|---|---|
| `idOs` | Identidade do atendimento. |
| `dataInicial` | Data de entrada/início informada. |
| `dataFinal` | Data final informada/previsão; não equivale a conclusão técnica no módulo especializado. |
| `garantia` | Prazo informado em dias (0..9999 ou vazio); conclusão pode congelar valor próprio. |
| `descricaoProduto` | Descrição textual do equipamento na OS. |
| `defeito` | Defeito informado na entrada. |
| `status` | Andamento técnico/comercial da OS; Faturado/Cancelado legados possuem barreiras próprias. |
| `observacoes` | Observações do atendimento, texto tratado no formulário. |
| `laudoTecnico` | Laudo/diagnóstico registrado pela equipe. |
| `valorTotal` | Bruto gravado pelo faturamento legado (Os::faturar L2001–2008); não é fonte única do total vivo. |
| `desconto` | Desconto geral informado em reais ou percentual; faturamento legado grava magnitude efetiva, ver caminho. |
| `valor_desconto` | Total líquido após desconto geral; zero representa ausência de desconto no formulário; não é quantia descontada. |
| `tipo_desconto` | Tipo real/porcento ou NULL sem desconto. |
| `clientes_id` | Cliente vinculado à OS. |
| `usuarios_id` | Técnico responsável selecionado no formulário, não necessariamente autor de cada evento. |
| `lancamento` | ID do lançamento de faturamento/principal; não inferir vínculo pela descrição. |
| `faturado` | Indicador de faturamento, distinto de pagamento e conclusão. |
| `garantias_id` | Termo de garantia cadastrado opcional. |

## anexos (6 campos)

[Contrato do módulo](../LINK_INDIVIDUAL.md) · [Fonte de implementação](../../../application/controllers/Os.php#L1670-L1781)

| Campo | Semântica observada |
|---|---|
| `idAnexos` | Identidade do registro de anexo. |
| `anexo` | Nome de arquivo armazenado, gerado no upload atual. |
| `thumb` | Nome de miniatura quando redimensionamento funciona; vazio quando não gerada. |
| `url` | Campo legado de URL; upload atual grava vazio. |
| `path` | Pasta relativa a STORAGE_PATH no upload atual; legado pode diferir. |
| `os_id` | OS dona do anexo; vinculação não significa publicação. |

## anotacoes_os (4 campos)

[Contrato do módulo](../ORDENS_SERVICO.md) · [Fonte de implementação](../../../application/controllers/Os.php#L2083-L2121)

| Campo | Semântica observada |
|---|---|
| `idAnotacoes` | Identidade da anotação. |
| `anotacao` | Texto com prefixo de autor no fluxo interno, limite total 255; eventos financeiros também registram prefixo de operador. |
| `data_hora` | Instante de gravação da anotação. |
| `os_id` | OS da anotação. |

## servicos (4 campos)

[Contrato do módulo](../ORDENS_SERVICO.md) · [Fonte de implementação](../../../application/controllers/Servicos.php#L89-L117)

| Campo | Semântica observada |
|---|---|
| `idServicos` | Identidade do serviço de catálogo. |
| `nome` | Nome do serviço informado. |
| `descricao` | Descrição cadastrada do serviço. |
| `preco` | Preço comercial de referência em reais, validado pelo formulário; não custo interno. |

## garantias (5 campos)

[Contrato do módulo](../ORCAMENTO_PUBLICACAO.md) · [Fonte de implementação](../../../application/controllers/Garantias.php#L92-L117)

| Campo | Semântica observada |
|---|---|
| `idGarantias` | Identidade do termo de garantia. |
| `dataGarantia` | Data de criação do termo, mantida na edição. |
| `refGarantia` | Referência/nome do termo. |
| `textoGarantia` | Texto cadastrado do termo; publicação incorpora uma cópia textual. |
| `usuarios_id` | Operador que criou o termo, não reatribuído na edição observada. |


## Terceiro recorte — cadastros, itens e autorização

Os campos sem significado operacional comprovado estão marcados PENDENTE, excluídos da contagem semântica. Referências complementares nos contratos vinculados.

## produtos (10 campos)

[Contrato do módulo](../ITENS_CATALOGO.md) · [Fonte de implementação](../../../application/helpers/produtos_helper.php#L42-L69)

| Campo | Semântica observada |
|---|---|
| `idProdutos` | Identificador do produto de catálogo. |
| `codDeBarra` | Código de barras informado. |
| `descricao` | Descrição do produto. |
| `unidade` | Sigla da unidade de medida. |
| `precoCompra` | Preço unitário de compra de referência em reais, nullable quando desconhecido; acesso a custo interno. |
| `precoVenda` | Preço unitário comercial de referência em reais. |
| `estoque` | Saldo físico inteiro; edição direta bloqueada quando auditável. |
| `estoqueMinimo` | Limite de aviso de estoque baixo, nullable; zero não ativa alerta. |
| `saida` | Indicador de saída de estoque conforme seleção de cadastro. |
| `entrada` | Indicador de entrada de estoque conforme seleção de cadastro. |

## produtos_os (9 campos)

[Contrato do módulo](../ITENS_CATALOGO.md) · [Fonte de implementação](../../../application/helpers/os_helper.php#L363-L453)

| Campo | Semântica observada |
|---|---|
| `idProdutos_os` | Identificador da linha de peça da OS. |
| `quantidade` | Quantidade inteira da linha de produto; distinta da quantidade decimal admitida para serviço. |
| `descricao` | PENDENTE: campo legado não escrito pelo helper atual; origem e consumidores não confirmados. |
| `preco` | Preço comercial unitário em reais capturado na linha de produto. |
| `os_id` | OS dona da linha. |
| `produtos_id` | Produto de catálogo vinculado. |
| `subTotal` | Total líquido da linha após desconto individual, em reais. |
| `desconto` | Desconto individual informado em reais ou percentual; zero sem desconto. |
| `tipo_desconto` | real/porcento ou NULL. |

## servicos_os (9 campos)

[Contrato do módulo](../ITENS_CATALOGO.md) · [Fonte de implementação](../../../application/helpers/os_helper.php#L363-L453)

| Campo | Semântica observada |
|---|---|
| `idServicos_os` | Identificador da linha de serviço da OS. |
| `servico` | PENDENTE: campo legado não escrito pelo helper atual; origem e consumidores não confirmados. |
| `quantidade` | Quantidade da linha de serviço, admite decimal; custo especializado ainda converte para int (ACH-001). |
| `preco` | Preço comercial unitário em reais capturado na linha; serviço legado sem preço usa referência do cadastro. |
| `os_id` | OS dona da linha. |
| `servicos_id` | Serviço de catálogo vinculado. |
| `subTotal` | Total líquido da linha após desconto individual, em reais. |
| `desconto` | Desconto individual informado em reais ou percentual; zero sem desconto. |
| `tipo_desconto` | real/porcento ou NULL. |

## clientes (21 campos)

[Contrato do módulo](../CLIENTES_USUARIOS_PERMISSOES.md) · [Fonte de implementação](../../../application/helpers/clientes_helper.php#L26-L49)

| Campo | Semântica observada |
|---|---|
| `idClientes` | Identidade do cadastro de cliente/fornecedor. |
| `asaas_id` | Identificador do cliente no gateway Asaas, consultado/reutilizado e persistido pela integração (Gateways/Asaas.php L326–358). |
| `nomeCliente` | Nome cadastrado. |
| `sexo` | Campo selecionado nos relatórios de clientes e exportado na coluna Sexo do XLSX rápido ([model L66–117](../../../application/models/Relatorios_model.php#L66-L117), [controller L84–124](../../../application/controllers/Relatorios.php#L84-L124)); formulário atual examinado não o escreve. Domínio de valores e origem histórica não comprovados. |
| `pessoa_fisica` | Classificação 1 se documento alfanumérico normalizado tem 11 caracteres, senão 0 no helper. |
| `documento` | Documento informado; normalização auxiliar usada para classificação. |
| `telefone` | Telefone informado. |
| `celular` | Celular informado. |
| `email` | Email cadastrado; também identificador de login do cliente. |
| `senha` | Hash de senha; edição vazia preserva; política de inicialização em CLI-004. |
| `dataCadastro` | Data da criação no controller. |
| `rua` | Logradouro informado. |
| `numero` | Número do endereço informado. |
| `bairro` | Bairro informado. |
| `cidade` | Município informado. |
| `estado` | UF normalizada/validada no formulário. |
| `cep` | CEP informado. |
| `contato` | Contato informado no cadastro. |
| `complemento` | Complemento do endereço. |
| `fornecedor` | Indicador booleano de fornecedor. |
| `token_versao` | Versão dos access tokens API do cliente; alteração de senha via model incrementa. |

## usuarios (26 campos)

[Contrato do módulo](../CLIENTES_USUARIOS_PERMISSOES.md) · [Fonte de implementação](../../../application/helpers/usuarios_helper.php#L187-L239)

| Campo | Semântica observada |
|---|---|
| `idUsuarios` | Identificador do operador; ID 1 possui proteção especial. |
| `nome` | Nome cadastrado do operador. |
| `rg` | RG informado. |
| `cpf` | CPF cadastrado, normalizado para máscara se 11 dígitos. |
| `cep` | CEP informado. |
| `rua` | Logradouro informado. |
| `numero` | Número do endereço informado. |
| `bairro` | Bairro informado. |
| `cidade` | Município informado. |
| `estado` | UF normalizada/validada no formulário. |
| `email` | Email cadastrado em minúsculas pelo helper. |
| `senha` | Hash da senha do operador; nunca retornar ao formulário. |
| `telefone` | Telefone informado. |
| `celular` | Celular informado. |
| `situacao` | Indicador ativo=1/inativo=0. |
| `dataCadastro` | Data de criação da conta. |
| `permissoes_id` | Grupo de permissões associado. |
| `dataExpiracao` | Data de expiração opcional da conta; consultada para estado de sessão. |
| `url_image_user` | Referência de imagem do usuário, persistida pelo Mapos_model (L401). |
| `totp_secreto` | Segredo TOTP cifrado; NULL ao desativar. |
| `totp_ativado_em` | Instante de ativação do 2FA; NULL ao desativar. |
| `totp_ultimo_passo` | Último passo temporal aceito; atualização condicional impede repetição. |
| `tema_modo` | Preferência de modo do tema, persistida por salvarTemaModo. |
| `token_versao` | Versão de access tokens de API; incrementada em troca de senha/desativação no model. |
| `sessao_versao` | Versão de sessão do painel; incrementada na troca de senha. |
| `tema_cor` | Preferência de cor do tema, persistida por salvarTemaCor. |

## permissoes (6 campos)

[Contrato do módulo](../CLIENTES_USUARIOS_PERMISSOES.md) · [Fonte de implementação](../../../application/controllers/Permissoes.php#L68-L108)

| Campo | Semântica observada |
|---|---|
| `idPermissao` | Identidade do grupo; ID 1 é grupo Administrador. |
| `nome` | Nome do grupo, máximo 80 no formulário. |
| `permissoes` | Mapa de códigos conhecidos 0/1 em JSON; leitor aceita legado serializado. |
| `situacao` | Grupo ativo=1; inativo não concede permissões. |
| `data` | Data da criação do grupo. |
| `exigir_2fa` | Indicador de obrigatoriedade de ativação de 2FA para grupo. |

## usuarios_codigos_recuperacao (5 campos)

[Contrato do módulo](../CLIENTES_USUARIOS_PERMISSOES.md) · [Fonte de implementação](../../../application/models/Mapos_model.php#L459-L505)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade do registro de código. |
| `usuario_id` | Operador titular. |
| `codigo_hash` | Hash do código de recuperação; não armazenar/exibir código original na documentação. |
| `criado_em` | Instante da emissão/substituição. |
| `usado_em` | Instante de consumo; NULL enquanto não usado, UPDATE condicional de uso único. |


## Quarto recorte — vendas, lançamentos e cobranças

Fontes complementares nos contratos vinculados; campos sem evidência suficiente permanecem PENDENTE, não contados como semântica verificada.

## vendas (14 campos)

[Contrato do módulo](../VENDAS.md) · [Fonte de implementação](../../../application/controllers/Vendas.php#L830-L893)

| Campo | Semântica observada |
|---|---|
| `idVendas` | Identidade da venda. |
| `dataVenda` | Data comercial informada no formulário, usada como referência da garantia de venda. |
| `valorTotal` | Bruto capturado no faturamento, após descontos individuais dos itens e antes do desconto geral; o total vivo é calculado pelo model. |
| `desconto` | Valor digitado do desconto geral, em reais ou percentual conforme tipo_desconto; preservado no faturamento. |
| `valor_desconto` | Líquido após desconto geral; faturamento grava total calculado; alteração de itens zera para recálculo. |
| `tipo_desconto` | real/porcento ou NULL. |
| `faturado` | Indicador de faturamento; criação grava 0, faturar grava 1. |
| `observacoes` | Observações internas tratadas pelo helper do formulário. |
| `observacoes_cliente` | Observações destinadas ao cliente, tratadas pelo helper do formulário. |
| `clientes_id` | Cliente associado à venda. |
| `usuarios_id` | Vendedor indicado; não necessariamente autor de cada ação. |
| `lancamentos_id` | Lançamento nativo principal vinculado ao faturamento. |
| `status` | Estado escolhido do conjunto OS_STATUS_VARIANTES; faturar define Faturado. |
| `garantia` | Prazo de garantia de venda em dias, vazio ou 0..9999 no formulário. |

## itens_de_vendas (8 campos)

[Contrato do módulo](../VENDAS.md) · [Fonte de implementação](../../../application/controllers/Vendas.php#L600-L711)

| Campo | Semântica observada |
|---|---|
| `idItens` | Identidade da linha de produto da venda. |
| `subTotal` | Subtotal líquido após desconto individual, em reais. |
| `quantidade` | Quantidade inteira positiva de unidades do produto. |
| `preco` | Preço comercial unitário em reais capturado na linha. |
| `vendas_id` | Venda proprietária da linha. |
| `produtos_id` | Produto do catálogo. |
| `desconto` | Desconto individual em reais ou percentual. |
| `tipo_desconto` | real/porcento ou NULL. |

## lancamentos (20 campos)

[Contrato do módulo](../FINANCEIRO_NATIVO.md) · [Fonte de implementação](../../../application/helpers/financeiro_helper.php#L206-L293)

| Campo | Semântica observada |
|---|---|
| `idLancamentos` | Identidade do lançamento nativo. |
| `descricao` | Descrição do fato financeiro; parcelas acrescentam sufixos; faturamento gera descrição informada. |
| `valor` | Valor bruto em reais. |
| `desconto` | Desconto monetário em reais nos caminhos nativos e especializados examinados. |
| `valor_desconto` | Valor líquido, não magnitude de desconto; leitura aceita fallback legado valor−desconto quando não positivo. |
| `tipo_desconto` | Tipo de desconto; formulário financeiro e faturamento examinado gravam real. |
| `data_vencimento` | Data de vencimento do lançamento. |
| `data_pagamento` | Data declarada de pagamento/recebimento, NULL se em aberto. |
| `baixado` | Indicador de baixa; 1 tratado como pago, 0 ou NULL pendente. |
| `cliente_fornecedor` | Nome/texto de contraparte, podendo existir sem vínculo ao cadastro; projeções OS usam identificação textual própria. |
| `forma_pgto` | Forma declarada de pagamento/recebimento, nullable conforme fluxo. |
| `tipo` | receita ou despesa. |
| `anexo` | PENDENTE: campo não escrito pelo formulário financeiro atual examinado; consumidores e origem ainda não confirmados. |
| `observacoes` | Observações financeiras informadas. |
| `clientes_id` | Cliente associado, opcional no lançamento livre; o formulário valida nome e ID. |
| `categorias_id` | PENDENTE: FK física para categorias; regras de classificação e uso efetivo ainda não confirmados. |
| `contas_id` | PENDENTE: FK física para contas; regras de movimentação e saldo ainda não confirmadas. |
| `vendas_id` | Vínculo lógico para venda, escrito por vendaFaturaDoFormulario; sem FK física nessa direção. |
| `usuarios_id` | Operador responsável pela gravação/última edição nos caminhos examinados. |
| `os_id` | PENDENTE: coluna indexada, sem FK física no snapshot; escritores/consumidores ainda a confirmar. Não confundir com os.lancamento ou projeção especializada. |

## cobrancas (20 campos)

[Contrato do módulo](../COBRANCAS_GATEWAYS.md) · [Fonte de implementação](../../../application/libraries/Gateways/Asaas.php#L211-L241)

| Campo | Semântica observada |
|---|---|
| `idCobranca` | Identidade local da cobrança. |
| `charge_id` | Identificador remoto retornado pelo provedor, usado nas ações de consulta/confirmação/cancelamento. |
| `conditional_discount_date` | PENDENTE: campo legado/integração, não confirmado nos escritores examinados. |
| `created_at` | PENDENTE: timestamp físico nullable, origem e utilização não confirmadas nos escritores examinados. |
| `custom_id` | PENDENTE: significado operacional e relação não confirmados. |
| `expire_at` | Data de vencimento/expiração informada pelo provedor. |
| `message` | Mensagem textual de cobrança, preenchida nos caminhos Asaas/Gerencianet. |
| `payment_method` | Método de emissão local, boleto ou link nos caminhos examinados. |
| `payment_url` | URL de pagamento retornada pelo provedor quando disponível. |
| `request_delivery_address` | PENDENTE: opção existente em payload Gerencianet, mas persistência/consumidores da coluna não confirmados. |
| `status` | Status remoto persistido; não equivale à baixa de lançamento. |
| `total` | Total armazenado como texto de centavos nos escritores examinados. |
| `barcode` | Código de barras retornado pelo provedor ou vazio. |
| `link` | URL externa para pagamento/consulta conforme resposta do provedor. |
| `payment_gateway` | Nome da biblioteca do gateway, validado contra configuração ao executar ações. |
| `payment` | Tipo/dados de pagamento retornados pelo provedor; formato varia conforme gateway. |
| `pdf` | URL de PDF/boleto retornada pelo provedor. |
| `vendas_id` | Venda de origem quando cobrança de venda. |
| `os_id` | OS de origem quando cobrança de OS. |
| `clientes_id` | Cliente associado à cobrança no momento de emissão. |


## Quinto recorte — infraestrutura, segurança e administração

Referências complementares nos contratos dos módulos; campos de framework e legado não comprovados permanecem PENDENTE e não entram na contagem.

## api_rate_limit (3 campos)

[Contrato do módulo](../AUTENTICACAO_SESSOES.md) · [Fonte de implementação](../../../application/libraries/REST_Controller.php#L450-L477)

| Campo | Semântica observada |
|---|---|
| `chave` | HMAC-SHA256 do IP percebido, usando encryption_key. |
| `janela` | Janela fixa em minutos desde epoch, intdiv(time(),60). |
| `total` | Contador de requisições da chave naquela janela; incremento SQL e limite por configuração. |

## ci_sessions (4 campos)

[Contrato do módulo](../AUTENTICACAO_SESSOES.md) · [Fonte de implementação](../../../application/config/config.php#L404-L412)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade da sessão persistida; backup exclui tabela por conter identificadores de sessão (Mapos::backup). |
| `ip_address` | REMOTE_ADDR no INSERT do driver database CI3; filtro por IP em leitura, atualização, validação e remoção quando match_ip está ativo. Default de APP_SESS_MATCH_IP é false; valor efetivo do ambiente não verificado. |
| `timestamp` | Epoch em segundos de time() na gravação da sessão; atualização mesmo sem alteração do payload. GC remove timestamp anterior a time() − maxlifetime. Não confundir coleta física com expiração lógica de autenticação. |
| `data` | Dados de sessão serializados pelo handler PHP, gravados como bytes no driver MySQL; leitura por ID com lock, comparação de fingerprint MD5 para evitar regravar payload inalterado. Não é hash ou criptografia dos dados; formato exato depende da configuração PHP. |

## configuracoes (3 campos)

[Contrato do módulo](../ADMINISTRACAO_OPERACOES.md) · [Fonte de implementação](../../../application/models/Mapos_model.php#L523-L545)

| Campo | Semântica observada |
|---|---|
| `idConfig` | Identidade da linha de configuração. |
| `config` | Nome da chave de configuração persistida, utilizado para leitura e upsert. |
| `valor` | Valor textual da chave; interpretação por consumidor (bool, JSON, número ou texto). Não confundir com segredos env. |

## documentos (10 campos)

[Contrato do módulo](../ARQUIVOS_ARMAZENAMENTO.md) · [Fonte de implementação](../../../application/controllers/Arquivos.php#L100-L149)

| Campo | Semântica observada |
|---|---|
| `idDocumentos` | Identidade do documento geral. |
| `documento` | Nome de exibição do documento informado no formulário. |
| `descricao` | Descrição informada do documento. |
| `file` | Nome do arquivo gravado pelo upload. |
| `path` | Caminho relativo à raiz privada incluindo arquivo, no escritor atual; legado pode usar absoluto permitido. |
| `url` | Campo legado de URL; escritor atual grava vazio. |
| `cadastro` | Data informada de cadastro, default hoje quando vazia. |
| `categoria` | PENDENTE: campo não preenchido pelo formulário atual lido; verificar leitores e escritores legados. |
| `tipo` | Extensão do arquivo gravado, derivada do upload. |
| `tamanho` | Tamanho retornado por CI_Upload::data (file_size); unidade KB conforme contrato da biblioteca, precisão ainda a confirmar no runtime. |

## email_queue (8 campos)

[Contrato do módulo](../ADMINISTRACAO_OPERACOES.md) · [Fonte de implementação](../../../application/libraries/MY_Email.php#L85-L107)

| Campo | Semântica observada |
|---|---|
| `id` | Identificador da mensagem local. |
| `to` | Destinatários separados por vírgula e espaço. |
| `cc` | Destinatários em cópia, separados por vírgula e espaço. |
| `bcc` | Destinatários em cópia oculta, separados por vírgula e espaço. |
| `message` | Corpo da mensagem persistido; pode incluir credencial temporária de recuperação de senha. |
| `status` | Estado pending/sending/sent/failed; retry devolve falhas/expirados para pending. |
| `date` | Instante de gravação ou atualização pelo worker na reserva e resultado; retry altera status sem alterar date. Não é criação imutável (ACH-015). |
| `headers` | Headers de email codificados em JSON no escritor atual; leitor aceita formato legado. |

## emitente (13 campos)

[Contrato do módulo](../ADMINISTRACAO_OPERACOES.md) · [Fonte de implementação](../../../application/helpers/configuracoes_helper.php#L351-L393)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade do cadastro de emitente selecionado pelo model. |
| `nome` | Razão social/nome do emitente. |
| `cnpj` | CPF ou CNPJ do emitente validado no formulário. |
| `ie` | Inscrição estadual opcional. |
| `rua` | Logradouro do emitente. |
| `numero` | Número do endereço. |
| `bairro` | Bairro. |
| `cidade` | Município. |
| `uf` | UF validada em maiúsculas, vem do campo estado. |
| `telefone` | Telefone do emitente. |
| `email` | Email validado do emitente, usado em comunicações. |
| `url_logo` | URL pública do logo, atualizada na troca de imagem; vazio quando novo sem logo. |
| `cep` | CEP informado. |

## login_attempts (7 campos)

[Contrato do módulo](../AUTENTICACAO_SESSOES.md) · [Fonte de implementação](../../../application/libraries/Limite_login.php#L134-L195)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade do contador persistido. |
| `escopo` | usuario/cliente/confirmacao/reset, distingue fronteira de autenticação. |
| `tipo` | email ou ip. |
| `chave` | HMAC-SHA256 de tipo e valor normalizado; fallback SHA256 simples sem segredo configurado. |
| `falhas` | Contagem de falhas na janela de inatividade ou bloqueio vigente. |
| `bloqueado_ate` | Instante até o qual bloqueio vale; NULL sem bloqueio. |
| `ultima_falha` | Instante da falha mais recente, usado para janela e limpeza. |

## logs (6 campos)

[Contrato do módulo](../ADMINISTRACAO_OPERACOES.md) · [Fonte de implementação](../../../application/models/Audit_model.php#L31-L90)

| Campo | Semântica observada |
|---|---|
| `idLogs` | Identidade do evento de auditoria geral, ordem descendente na listagem. |
| `usuario` | Nome textual do autor ou Sistema, não ID de identidade referencial. |
| `tarefa` | Descrição textual da ação auditada. |
| `data` | Data da ação registrada, usada em filtros e limpeza >30 dias. |
| `hora` | Horário da ação registrado. |
| `ip` | Endereço IP percebido pela aplicação; pode constituir dado pessoal. |

## migrations (1 campos)

[Contrato do módulo](../ADMINISTRACAO_OPERACOES.md) · [Fonte de implementação](../../../application/config/migration.php)

| Campo | Semântica observada |
|---|---|
| `version` | Versão corrente do esquema controlada pelo mecanismo de migrations, não histórico individual de todas as migrations executadas; snapshot DOC-DB-01 registrou 20261128020000. |

## resets_de_senha (5 campos)

[Contrato do módulo](../AUTENTICACAO_SESSOES.md) · [Fonte de implementação](../../../application/controllers/Mine.php#L191-L214)

| Campo | Semântica observada |
|---|---|
| `id` | Identidade da solicitação de recuperação. |
| `email` | Email do cliente a que a recuperação está associada; referência lógica por email, não ID imutável. |
| `token` | Hash do token no formato atual; registros legados invalidados pela migration podem conservar conteúdo antigo; não confundir com corpo original do email. |
| `data_expiracao` | Instante final de validade, emissão atual +3600s. |
| `token_utilizado` | Indicador de uso ou invalidação; 0 pendente, 1 utilizado/inativado. |


### Recorte 6 — driver de sessão e fontes externas pinadas

[composer.lock L150–161](../../../composer.lock#L150-L161) fixa codeigniter/framework 3.1.13 no commit bcb17eb8ba53a85de154439d0ab8ff1bed047bc9. Fonte diretamente lida: [driver database read L152–175](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Session/drivers/Session_database_driver.php#L152-L175), [write L208–262](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Session/drivers/Session_database_driver.php#L208-L262), [destroy L297–310](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Session/drivers/Session_database_driver.php#L297-L310), [gc L335–342](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Session/drivers/Session_database_driver.php#L335-L342), [updateTimestamp L356–367](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Session/drivers/Session_database_driver.php#L356-L367), [lock L404–413](https://github.com/bcit-ci/CodeIgniter/blob/bcb17eb8ba53a85de154439d0ab8ff1bed047bc9/system/libraries/Session/drivers/Session_database_driver.php#L404-L413). O driver usa GET_LOCK no MySQL com espera de até 300s, por ID (e IP se match_ip). Isso não comprova atomicidade de ações entre sessões diferentes. Configuração de referência: [config.php L404–412](../../../application/config/config.php#L404-L412), [database.php L15](../../../application/config/database.php#L15). Pacote efetivamente instalado, variáveis de ambiente e concorrência em runtime ainda a validar. Não publicar IDs ou payloads reais.

### Recorte 7 — proveniência e projeção dos campos residuais

Nova leitura focal de controllers, models, gateways, views e DDL no baseline. Sem checkout integral e sem leitura de linhas reais. Não promover metadado, projeção genérica ou nome de campo a semântica operacional comprovada.

| Campos | Evidência e limite |
|---|---|
| produtos_os.descricao | [Migration base L633–637](../../../application/database/migrations/20121031100537_create_base.php#L633-L637) VARCHAR80 nullable; [Os_model L267–274](../../../application/models/Os_model.php#L267-L274) seleciona produtos_os.* e produtos.*, ambos têm descricao; [view de itens L12–37](../../../application/views/os/partes/produtos.php#L12-L37) lê descricao sem origem qualificada. Não atribuir texto à linha histórica sem testar colisão de nomes no driver; API POST remove propriedade descricao da linha antes de incluir cadastro ([L723–729](../../../application/controllers/api/v1/OsController.php#L723-L729)). |
| servicos_os.servico | [Migration base L713–717](../../../application/database/migrations/20121031100537_create_base.php#L713-L717) VARCHAR80 nullable; [Os_model L277–284](../../../application/models/Os_model.php#L277-L284) seleciona servicos_os.* e nome/preço do catálogo. API POST remove campo servico antes de substituí-lo por objeto do catálogo ([L939–947](../../../application/controllers/api/v1/OsController.php#L939-L947)); não confundir texto legado com objeto JSON. |
| lancamentos.anexo, categorias_id, contas_id | [Migration base L245–294](../../../application/database/migrations/20121031100537_create_base.php#L245-L294) define campos e FKs de categorias/contas. Nenhuma referência literal a esses campos nos controllers Financeiro, model Financeiro, financeiro_helper e views formulario/lancamentos examinados; consultas genéricas e exportações ainda exigem verificação. Não tratar FK como prova de classificação ou saldo. |
| lancamentos.os_id | Coluna física sem FK já inventariada; nos caminhos Financeiro/financeiro_helper examinados não foi encontrada referência literal qualificada lancamentos.os_id. Não concluir ausência de escrita por array genérico ou outras migrations. |
| cobrancas.conditional_discount_date, created_at, custom_id, request_delivery_address | [Migration de cobrança L19–55](../../../application/database/migrations/20201230231550_add_controle_cobrancas.php#L19-L55) define campos; [banco.sql L394–401](../../../banco.sql#L394-L401) declara nullable. [Cobrancas_model L21–28 e L68–104](../../../application/models/Cobrancas_model.php#L68-L104) seleciona cobrancas.* nos caminhos de lista/detalhe; [GerencianetSdk L287–295](../../../application/libraries/Gateways/GerencianetSdk.php#L287-L295) envia request_delivery_address=false na configuração externa, não demonstra gravação da coluna. Não localizados leitores nomeados nos três gateways, controller/model ou views de cobrança examinados, exceto parâmetro citado. Não inferir instante de criação, prazo de desconto ou identidade externa a partir de DDL. |
| documentos.categoria | [Migration base L962–966](../../../application/database/migrations/20121031100537_create_base.php#L962-L966); [Arquivos_model L16–50](../../../application/models/Arquivos_model.php#L16-L50) lê documento inteiro, pesquisa nome/descrição/data, sem filtro categoria; controller e views de arquivo lidos não referenciam categoria literalmente. Não deduzir domínio nem autorização por categoria. |

**Oráculos residuais:** (1) produto e serviço com textos distintos no catálogo e linha sintética, ler detalhe web/API e impressão, alterar catálogo, observar qual texto retorna; (2) lançamento/documento/cobrança com campos residuais preenchidos sinteticamente, observar consumidores, exportações e persistência após edição; (3) verificar FKs e tipos em instalação/upgrade, mapear escritores genéricos e histórico antes de aprovar descarte. Campos sem significado operacional confirmado continuam PENDENTE. Não alterar contagem de cobertura sem prova suficiente.

### Recorte 8 — uso operacional de cinco campos legados nas exclusões

[trifase_cadastro_helper L25–53](../../../application/helpers/trifase_cadastro_helper.php#L25-L53) lê tabelas com nomes dinâmicos e bloqueia exclusão quando existe vínculo; [Clientes_model L130–146 e L267–289](../../../application/models/Clientes_model.php#L267-L289) revalida proteção na transação e remove vínculo antigo quando exclusão permitida. Evidência de leitura/remoção real no código, não de cadastro ativo ou linhas atuais.

| Campo | Semântica observada |
|---|---|
| equipamentos.clientes_id | Associação ao cliente: existência de linha bloqueia exclusão; tabela/coluna verificadas. |
| equipamentos_os.os_id | Associação à OS: remover dependências antigas por ID da OS antes de excluir OS no fluxo de exclusão de cliente permitido. |
| os_financeiro.os_id | Associação à OS: join com os para detectar histórico que impede exclusão do cliente. |
| os_recebimentos.os_id | Mesmo guarda de histórico, sem interpretar valor, estorno ou idempotência. |
| os_revisoes_orcamento.os_id | Mesmo guarda de histórico, sem interpretar JSON ou reconstruir versões. |

Não afirmar que fluxos criam linhas nessas tabelas hoje. Os cinco campos entram na cobertura semântica somente para o comportamento observado; demais colunas dessas tabelas continuam pendentes. [Inventário legado](../ENTIDADES_LEGADAS.md) mantém critérios de busca integral e testes.

### Recorte 9 — projeções de saída confirmadas, sem promoção semântica

[Conecte_model L80–103](../../../application/models/Conecte_model.php#L80-L103) seleciona cobrancas.* para cliente autenticado; [ClientCobrancas L21–42](../../../application/controllers/api/v1/client/ClientCobrancasController.php#L21-L42) remove somente senha e retorna lista. Os quatro campos residuais de cobrancas fazem parte da seleção genérica, mesmo sem escritor ou finalidade operacional localizada. [ClientOs L88–122](../../../application/controllers/api/v1/client/ClientOsController.php#L88-L122) retorna produtos/servicos dos models, não redefine descricao ou servico legado. [API-OUT-01](../API_SAIDAS_MENSAGENS.md) detalha os filtros e testes de saída. Não promover projeção genérica a significado, nem interpretar valor ausente como prova de inatividade. Cobertura permanece 503/574; 71 campos residuais.

### Recorte 10 — relações lógicas, exclusão e autoridade financeira

Leitura focal do baseline, sem promover campo residual por inferência.

| Relação | Evidência e limite |
|---|---|
| os.lancamento → lancamentos.idLancamentos | [Os::excluir L1242–1273](../../../application/controllers/Os.php#L1242-L1273) e [Os_model L213–238](../../../application/models/Os_model.php#L213-L238): vínculo lógico explícito de guarda de baixa/exclusão, complementado por descrições históricas. |
| lancamentos.descricao → OS | [Helper L62–72](../../../application/helpers/os_helper.php#L62-L72) lista três formatos; [API L571–573](../../../application/controllers/api/v1/OsController.php#L571-L573) apaga por um sem filtro baixa. Descrição não é identidade única no [schema](FINANCEIRO.md#lancamentos); ACH-050. |
| lancamentos.os_id → OS | Índice idx_lancamento_os sem FK; uso operacional não demonstrado nos caminhos focais. PENDENTE, não substituir os.lancamento. |
| os_financeiro/os_recebimentos/os_revisoes_orcamento → OS | FKs nos [volumes financeiro](FINANCEIRO.md) e [orçamento](ORCAMENTOS_PORTAIS.md); helper de exclusão de cliente protege existência, não valor/estorno/JSON. DELETE direto OS não enumera essas três tabelas; FK pode impedir exclusão, efeito em arquivos/DB exige lab. |
| equipamentos_os → equipamentos/OS | Duas FKs nullable não obrigam proprietário comum. removeClientOs remove por os_id sem verificar equipamentos_id nesse trecho. Não promover demais campos. |
| os_tokens_publicos.os_id → OS | Índice sem FK no [snapshot](ORCAMENTOS_PORTAIS.md#os_tokens_publicos); nos DELETE focais web/API/cliente não há remoção explícita. Não prova rota ativa, uso do token ou exposição. Verificar órfãos sintéticos e destino antes de migração/descarte. |

LEG-T06: uma dependência legada por fixture, mesmo motor/constraints, OS válida e guardas satisfeitas; comparar exclusão direta web/API e exclusão do cliente, conferir relações, arquivo sintético, baixa, estoque, HTTP e auditoria. Se DELETE final falhar por FK, DB transacional pode reverter, mas unlink do painel não participa da transação; complementar ACH-016, não novo ID. [Trifase_os_lock L11–55](../../../application/libraries/Trifase_os_lock.php#L11-L55), [Os::excluir L1257–1283](../../../application/controllers/Os.php#L1257-L1283), [Clientes_model L250–297](../../../application/models/Clientes_model.php#L250-L297). Sem busca integral ou laboratório. Cobertura permanece 503/574: nenhuma nova finalidade operacional demonstrada para os 71 campos residuais.

### Recorte 11 — projeção e fronteiras dos 11 campos residuais não legados

Leitura focal de 18 fontes (gateways Asaas/Gerencianet/MercadoPago, Cobrancas_model/Cobrancas, Arquivos_model/Arquivos e duas views, Os_model/Os/OsController/os_helper, Financeiro_model/Financeiro/Relatorios_model/Trifase_financeiro_model/Mine), complementada por BasePaymentGateway e Conecte_model/ClientCobrancasController. Sem checkout integral. Não confundir a exposição de propriedade no JSON com significado de negócio ou persistência por escritor.

| Grupo | Evidência adicional e limite |
|---|---|
| produtos_os.descricao e servicos_os.servico | [Os_model L267–284](../../../application/models/Os_model.php#L267-L284) confirma JOIN catálogo/linha. [BasePaymentGateway](../../../application/libraries/Gateways/BasePaymentGateway.php) deriva total dos models, não prova uso dos textos residuais. Manter oráculo de catálogo alterado versus retrato aprovado. |
| lancamentos.anexo/categorias_id/contas_id/os_id | Busca por nomes qualificados e categorias_id/contas_id nas fontes focais não localizou novo consumidor. Sem prova sobre SQL dinâmico/integrações. Manter FKs e vínculo lógico separados, não substituir os.lancamento ou projeção financeira. |
| cobrancas.conditional_discount_date/created_at/custom_id/request_delivery_address | [Conecte_model L80–103](../../../application/models/Conecte_model.php#L80-L103) seleciona cobrancas.* com filtro cliente; [ClientCobrancasController](../../../application/controllers/api/v1/client/ClientCobrancasController.php) remove senha e devolve linhas. [GerencianetSdk L287–325](../../../application/libraries/Gateways/GerencianetSdk.php#L287-L325) envia request_delivery_address=false no payload e não grava a coluna no array local desse caminho. Sem novo leitor nomeado. ACH-053 é destino de notificação, não finalidade dessas colunas. |
| documentos.categoria | [Arquivos_model](../../../application/models/Arquivos_model.php) lista/consulta linha inteira, filtros por nome/descrição/data, nenhum uso nominal no controller/model/views lidos. Não impor classificação ao MapOS 7 por existência da coluna. |

Sem promoção dos 11 campos. Testar projeção com sentinelas não sensíveis e inspeção HTTP, regras de persistência/edição e identidade de vínculos. [TRANS-01](../TRANSFERENCIA_MAPOS7.md) distingue o que preservar de decisões ainda abertas; não executar extração de valores reais. Não declarar busca de consumidores completa.

## Cobertura e pendências

**503/574 campos com semântica observada; 49/63 tabelas com todos os campos descritos, 10 tabelas parcialmente descritas e 4 ainda não consolidadas.** Os campos marcados PENDENTE são excluídos da contagem. A descrição reflete os caminhos examinados, não certificação de todos os consumidores.

| Tabela parcialmente descrita | Campos ainda pendentes |
|---|---|
| `produtos_os` | `descricao` |
| `servicos_os` | `servico` |
| `lancamentos` | `anexo`, `categorias_id`, `contas_id`, `os_id` |
| `cobrancas` | `conditional_discount_date`, `created_at`, `custom_id`, `request_delivery_address` |
| `documentos` | `categoria` |
| `equipamentos` | 11 campos exceto clientes_id |
| `equipamentos_os` | 5 campos exceto os_id |
| `os_financeiro` | 4 campos exceto os_id |
| `os_recebimentos` | 11 campos exceto os_id |
| `os_revisoes_orcamento` | 6 campos exceto os_id |

| Tabela ainda não consolidada semanticamente | Campos |
|---|---:|
| `categorias` | 5 |
| `contas` | 8 |
| `marcas` | 4 |
| `os_tokens_publicos` | 6 |

Os 65 campos das nove tabelas legadas foram inventariados em [Entidades legadas](../ENTIDADES_LEGADAS.md); cinco agora têm uso operacional observado, 60 permanecem pendentes. Restam 71 campos (11 do recorte anterior e 60 legados). Rastreio nominal das 70 migrations e banco.sql já concluído em MIG-001; pendem busca integral de consumidores além dos recortes, ensaio de instalação/upgrade e classificação de legado com evidência. Não declarar origem ou inatividade por inferência. Ver [achados](../ACHADOS_REVISAO.md) e [relatórios](../RELATORIOS.md).

### SEM-REV S06C — reconciliação de cobertura

Leitura integral dos recortes 1–11, com comparação de pares tabela/campo ao columns.json de DOC-DB-01: 514 linhas de campos distintas (509 nas tabelas principais e cinco legados de proteção/exclusão), nenhuma duplicada ou inexistente no snapshot; 503 observadas e 11 marcadas PENDENTE, mais 60 legadas sem descrição operacional. 49 tabelas completas no recorte, 10 parciais, 4 sem consolidação; 71 campos residuais. Corrigido título de recortes, distinção quantidade/preço de peça versus serviço, date da fila e indicação de rastreio nominal já feito. Reusar fontes qualificadas; nenhuma promoção de campo por nome, DDL, projeção genérica ou mera existência de relacionamento. Sem acesso a linhas reais ou execução. Completo quanto à revisão do documento, não quanto à semântica de todos os campos.
