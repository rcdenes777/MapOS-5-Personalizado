# DAT-SEM-01 — Dicionário semântico verificado (primeiro recorte)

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

## Cobertura e pendências

**17/63 tabelas; 179/574 campos descritos neste recorte.** As demais tabelas têm dicionário físico completo, mas não são declaradas semanticamente verificadas nesta matriz. Outros contratos de módulo podem conter descrições parciais; não somar como cobertura desta matriz.

| Tabela ainda não consolidada semanticamente | Campos |
|---|---:|
| `anexos` | 6 |
| `anotacoes_os` | 4 |
| `api_rate_limit` | 3 |
| `categorias` | 5 |
| `ci_sessions` | 4 |
| `clientes` | 21 |
| `cobrancas` | 20 |
| `configuracoes` | 3 |
| `contas` | 8 |
| `documentos` | 10 |
| `email_queue` | 8 |
| `emitente` | 13 |
| `equipamentos` | 12 |
| `equipamentos_os` | 6 |
| `garantias` | 5 |
| `itens_de_vendas` | 8 |
| `lancamentos` | 20 |
| `login_attempts` | 7 |
| `logs` | 6 |
| `marcas` | 4 |
| `migrations` | 1 |
| `os` | 18 |
| `os_financeiro` | 5 |
| `os_historico` | 6 |
| `os_recebimentos` | 12 |
| `os_revisoes_orcamento` | 7 |
| `os_tokens_publicos` | 6 |
| `permissoes` | 6 |
| `produtos` | 10 |
| `produtos_os` | 9 |
| `resets_de_senha` | 5 |
| `servicos` | 4 |
| `servicos_os` | 9 |
| `trifase_cancelamentos` | 11 |
| `trifase_cliente_publico_links` | 5 |
| `trifase_financeiro_eventos` | 14 |
| `trifase_financeiro_obrigacoes` | 8 |
| `trifase_financeiro_projecoes` | 3 |
| `trifase_orcamento_estado` | 3 |
| `trifase_orcamento_eventos` | 20 |
| `trifase_orcamento_versoes` | 7 |
| `trifase_publico_anexos` | 2 |
| `trifase_publico_links` | 6 |
| `usuarios` | 26 |
| `usuarios_codigos_recuperacao` | 5 |
| `vendas` | 14 |

Próximo recorte: orçamento, financeiro, cancelamento, portais, OS e entidades nativas. Registrar leitores/escritores alternativos e classificação de visibilidade dos campos após verificar os consumidores. Revisão de cada significado por evidência, não por nome de coluna.
