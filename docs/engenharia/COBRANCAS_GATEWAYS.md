# MOD-COB — Cobranças externas e fronteira de integração

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [controller](../../application/controllers/Cobrancas.php), [model](../../application/models/Cobrancas_model.php), [base](../../application/libraries/Gateways/BasePaymentGateway.php), [Asaas](../../application/libraries/Gateways/Asaas.php), [MercadoPago](../../application/libraries/Gateways/MercadoPago.php), [GerencianetSdk](../../application/libraries/Gateways/GerencianetSdk.php). Referência da implementação pinada, não documentação atual de provedores nem prova de configuração/credenciais ativas.

| ID | Regra observada | Fonte |
|---|---|---|
| COB-001 | Criar exige aCobranca; OS com financeiro especializado ativo ou gerido recusa 409. Form validation, consulta cobrança existente recusa 400, gateway deve estar na whitelist configurada. | controller L25–84 |
| COB-002 | Base seleciona OS/venda e boleto/link; tipo inválido recusa. Valor calculado pelos models::totais, sem recalcular itens no gateway. | Base L22–69 |
| COB-003 | Boleto Asaas/MercadoPago/Gerencianet; link Asaas/Gerencianet; MercadoPago lança exceção para link. Verificar disponibilidade efetiva por config. | gateways |
| COB-004 | Criar no provedor antes de persistir cobrança local; total armazenado como centavos via getMoneyAsCents. Associar cliente e OS ou venda. | Asaas L169–241; MercadoPago L187–267; Gerencianet L147–250 |
| COB-005 | Não há garantia de operação atômica entre provedor remoto e banco local. A checagem de duplicidade antecede chamada externa; snapshot não tem UNIQUE de charge_id/os_id/vendas_id. | controller L54–79; schema; ACH-008 |
| COB-006 | Atualizar, confirmar e cancelar exigem eCobranca, POST e ID existente; delegam ao gateway persistido (validado contra config). Excluir exige dCobranca, tenta cancelar remoto antes de apagar local. | controller L182–280; model L149–225 |
| COB-007 | Asaas atualiza/confirma somente boleto; confirmação envia data de hoje e total/100. Gerencianet confirmação chama settleCharge. MercadoPago consulta pagamento, aprovado/boleto apenas atualiza status, autorizado pode chamar capture. | gateways respectivos |
| COB-008 | Status da cobrança é representação do provedor, não baixa financeira local. Asaas e Gerencianet têm TODO explícito para baixa; MercadoPago atualiza só status. | ACH-010 |
| COB-009 | Email é colocado na fila pelo gateway, não comprova entrega ao destinatário. | enviarPorEmail nos gateways |
| COB-010 | Status visual normaliza caixa e mapeia Paga/Gerada/Aguardando/Vencida/Cancelada/Estornada/Em disputa; desconhecido preservado. URL só http(s); isso não prova destino confiável. | financeiro_helper L476–538 |

## Mapa de unidades monetárias

Valor de OS/venda e valor enviado na criação: reais. cobrancas.total é VARCHAR no MySQL, mas writers examinados guardam centavos. Asaas confirmação divide por 100; MercadoPago confirmação autorizada usa heurística >1000, que não representa contrato de unidade estável. O caminho de criação MercadoPago gera boleto e o caminho de captura ignora boleto identificado como bolbradesco; alcance do ramo de captura precisa de teste com fixture legítima. Ver ACH-009.

## Estados e reconciliação

```mermaid
flowchart LR
 A[OS ou venda] --> B[Total calculado]
 B --> C[Provedor externo]
 C --> D[Registro local cobrancas]
 C --> E[Consulta status remoto]
 E --> D
 A --> F[Lancamento financeiro]
 D -. reconciliacao nao implementada nos metodos lidos .-> F
```

Não confundir cobrança Paga, fatura criada e baixa contábil. A rotina de atualização lida não baixa lançamento. O estado externo pode divergir se houver falha local depois da chamada externa. Não introduzir integração financeira automática sem contrato de idempotência, reconciliação e correções.

## Contratos de ação

Criar: POST id,tipo,forma_pagamento,gateway_de_pagamento; resposta JSON 200 com dados do gateway/registro, 403/400/409 ou erro de integração. Listar/visualizar vCobranca. Atualizar/{id} POST (ID da URL), confirmarPagamento/cancelar/excluir POST id; ações retornam flash/redirect. Email exige eCobranca conforme [mapa](../../application/config/permissions_map.php#L149-L159). Não inferir webhooks operacionais: MercadoPago contém notification_url placeholder no payload; investigar callbacks e configuração real antes de qualquer implantação.

## Testes e riscos

[CobrancaValorTest L104–109](../../tests/Unit/CobrancaValorTest.php#L104-L109) assert explícito de 1,5×150=225; reforça ACH-001: a parte fracionária é válida comercialmente. [L181–205](../../tests/Unit/CobrancaValorTest.php#L181-L205) data provider verifica conversão para centavos. [CobrancasTest](../../tests/Unit/CobrancasTest.php) cobre status, URL, whitelist, renderização, filtros e padrões de controller; não equivale a teste remoto. Validar exclusivamente com gateway fake/stub, nenhum envio real: falha depois de criação externa, retry, concorrência, confirmação por unidade, baixa local, status devolvido/estornado e permissões. Não usar dados, tokens ou credenciais reais. Ver [achados](ACHADOS_REVISAO.md).

### Complemento — destino externo e campos residuais

[GerencianetSdk L207–218 e L283–300](../../application/libraries/Gateways/GerencianetSdk.php#L283-L300) envia notification_url fixo nos caminhos boleto/link; MercadoPago L211–215 também. ACH-053 exige validar destino por ambiente ou ausência explícita conforme política de consulta; nenhum callback operacional comprovado. request_delivery_address=false é configuração do payload de link Efí (L287–298); array persistido L306–325 não inclui esse campo. Quatro colunas residuais são selecionadas por cobrancas.* na API cliente, mas isso não comprova semântica, origem ou uso operacional. Não transportar URLs de notificação/credenciais como valores de negócio. Ver [TRANS-01](TRANSFERENCIA_MAPOS7.md).

### Complemento SEM-REV S02A — cardinalidade na exclusão indireta

COB-005 também é premissa de ACH-046 para vendas: getByIdCobrancas seleciona uma linha, mas Vendas::excluir pode apagar todas por vendas_id. O risco é desaparecimento de referência local, não evidência de cancelamento remoto. Usar fake, validar todos os estados e identidades, preservar histórico/estoque/receita na negativa; não resolver com exclusão cega de registros ou chamadas reais.
