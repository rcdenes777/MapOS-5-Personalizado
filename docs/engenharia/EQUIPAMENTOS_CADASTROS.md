# MOD-EQP / MOD-CAD — Identidade física, catálogo e correções

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [model de equipamento](../../application/models/Trifase_equipamento_model.php), [model de cadastro](../../application/models/Trifase_cadastro_model.php) integralmente lidos; contratos de controllers parcialmente lidos. Estrutura física: [cadastros/OS](banco/CADASTROS_OS.md). Não confundir com as tabelas nativas equipamentos/marcas/equipamentos_os.

## Modelo conceitual

```mermaid
flowchart LR
 M[Catalogo tipo marca modelo] --> U[Unidade fisica]
 C[Cliente] --> U
 U --> V[Retrato de entrada por OS]
 O[OS] --> V
 V --> X[Eventos de correcao do retrato]
 M --> H[Eventos de cadastro]
 U --> H
 C --> H
```

Modelo compartilhável identifica classe de aparelho; unidade pertence a cliente; vínculo da OS captura retrato daquele atendimento. Correções do retrato e correções de cadastro são operações diferentes.

## Requisitos

| ID | Regra observada | Implementação |
|---|---|---|
| EQP-001 | Busca de modelos por marca/modelo, termo até 100 e limite 25; unidades filtradas por cliente, excluem substituídas se tabela de trocas existe. | modelos, unidades L10–26 |
| EQP-002 | Vínculo novo/existente; operador positivo, chave 16–64, whitelist de campos. Entradas de itens/estado opcionais até 10000. | vincular L122–149 |
| EQP-003 | OS já vinculada não substitui retrato; replay exato retorna ID existente. Histórico de entrega, ainda que corrigida, impede vincular depois. | vincular L150–160 |
| EQP-004 | Unidade existente deve pertencer ao cliente da OS bloqueada; não reutilizar unidade substituída. | vincular L162–173 |
| EQP-005 | Unidade nova: selo/série/IMEI até 100; selo normalizado remove espaços e uppercase antes de SHA256; vazio vira NULL; duplicado recusado. | vincular L174–181 |
| EQP-006 | Modelo escolhido não pode ser reescrito por edição manual dos textos; se marca/modelo preenchidos divergirem, buscar/criar modelo correspondente. | vincular L182–200 |
| EQP-007 | Catálogo tipos placa/celular/outro, marca obrigatória até 100, modelo até 160; chave SHA256 JSON de tipo + marca/modelo minúsculos com whitespace normalizado; upsert não altera registro existente. | obterModelo L223–245 |
| EQP-008 | Unidade e retrato são gravados sob trava OS; guardar dados da unidade atual e itens/estado específicos da entrada; falha reverte. | vincular L201–220 |
| EQP-009 | Corrigir somente marca/modelo/selo/série/IMEI/itens/estado da OS. Não alterar vínculo, tipo, cliente ou cadastro físico. Motivo obrigatório até 2000. | corrigir L66–81 |
| EQP-010 | Versão de correção = ID do último evento ou 0; replay exato retorna evento, conflito de versão ou ausência de diferença recusado. | corrigir L82–111 |
| EQP-011 | porOs retorna retrato original acrescido dos campos depois da última correção; historico consulta colunas originais do vínculo, não sobrepõe correções. | porOs L39–56, historico L115–120 |
| CAD-001 | Tipo cliente/modelo/unidade, ID e operador positivos, motivo obrigatório, chave válida. | alterar L20–26 |
| CAD-002 | Cliente: somente categoria interna e orientacoes (4000); validar categoria pelo helper; armazenar evento, não modificar a linha clientes nesse model. | alterar L27–39, L73–95 |
| CAD-003 | Modelo: tipo/marca/modelo; impedir chave de outro cadastro, atualizar chave e atualizado_em; não mesclar histórico. | alterar L40–42, L75–82 |
| CAD-004 | Unidade: selo/série/IMEI, ao menos um não vazio; impedir selo de outra unidade; não transferir dono/modelo. | alterar L43–45, L83–89 |
| CAD-005 | Travar recurso por tipo, checar replay, comparar versão (último evento), gravar antes/depois e atualização na mesma transação. | alterar L46–107 |

**Distinção importante:** a exigência de pelo menos selo/série/IMEI está em CAD-004 e troca em garantia. O ramo de criação EQP-005 lido não impõe essa mesma exigência. Não generalizar uma regra de um fluxo para o outro.

## Interfaces

[Trifase_equipamentos.php](../../application/controllers/Trifase_equipamentos.php) : modelos/unidades/visualizar leitura vOs; unidadesCliente requer também aOs; vincular/corrigir POST vOs+eOs. Campos vincular: modo, itens_recebidos, estado_entrada, equipamento_id, modelo_id, tipo, marca, modelo, selo, serie, imei, operacao. Corrigir: marca, modelo, selo, serie, imei, itens_recebidos, estado_entrada, versao>=0, motivo, operacao. Consulta de unidades em OS existente resolve cliente da OS; unidade para nova OS exige permissão de criação. Métodos de leitura usam GET/HEAD.

[Trifase_cadastros.php](../../application/controllers/Trifase_cadastros.php) : cliente/modelo/unidade usam formulário GET/HEAD/POST; catalogo somente GET/HEAD. vCliente para cliente e vOs para modelo/unidade como barreira inicial; POST exige permissão adicional resolvida por tipo, confirmar='1', versao, motivo, operacao e campos da whitelist. Ver [catálogo](CATALOGO_ROTAS.md) e helper de autorização; não inferir edição a partir de leitura.

## Dicionário semântico focal

| Tabela / campos | Significado comprovado |
|---|---|
| trifase_equipamento_modelos.id | identidade do catálogo |
| tipo/marca/modelo | classificação e descrição do catálogo |
| chave | hash normalizado de identidade do modelo |
| usuario_id/atualizado_em | operador de criação e timestamp de criação/alteração do modelo; alteração não atualiza usuario_id neste model |
| trifase_equipamentos.id/modelo_id/cliente_id | unidade física, catálogo e dono |
| selo/selo_chave/serie/imei | identificadores declarados; chave do selo normalizada, NULL quando vazio |
| usuario_id/criado_em | autoria e instante de criação |
| trifase_os_equipamentos.os_id/equipamento_id | OS e unidade vinculada |
| tipo/marca/modelo/selo/serie/imei | retrato da unidade no vínculo, não consulta dinâmica ao cadastro |
| itens_recebidos/estado_entrada | informações desta entrada |
| usuario_id/vinculado_em | operador e instante de vinculação |
| operacao/payload_hash | chave e hash do vínculo |
| trifase_equipamento_correcoes.id/os_id | evento de correção e OS; vínculo lógico sem FK no snapshot |
| antes/depois | JSON de campos corrigíveis, sem substituir original |
| motivo/usuario_id/criado_em/operacao/payload_hash | justificativa, auditoria e replay |
| trifase_cadastros_eventos.tipo/recurso_id | referência polimórfica cliente→clientes.idClientes, modelo→trifase_equipamento_modelos.id, unidade→trifase_equipamentos.id; sem FK |
| antes/depois | JSON da versão anterior e nova; cliente usa evento anterior como fonte, demais usam cadastro |
| id/motivo/usuario_id/criado_em/operacao/payload_hash | identidade/versão, justificativa, autor, horário e idempotência |

Relações físicas de unidade e retrato verificadas no [DER](banco/DER.md). Relações lógicas acima derivadas de queries e inserts dos métodos indicados; não significam que excluir recursos seja permitido.

## Testes localizados

- EQP-003/008/010: [TrifaseEquipamentoTest::testModeloCompartilhadoNaoConfundeDuasUnidadesEReenvioNaoDuplica](../../tests/Unit/TrifaseEquipamentoTest.php#L89), [testNovaOsDaMesmaUnidadeExigeRegistrarEntradaNovamenteEPreservaRetratoAnterior](../../tests/Unit/TrifaseEquipamentoTest.php#L104), [testHistoricoDeEntregaImpedeIdentificacaoPosterior](../../tests/Unit/TrifaseEquipamentoTest.php#L196).
- EQP-004/005/006: [testEquipamentoDeOutroClienteNaoPodeSerVinculado](../../tests/Unit/TrifaseEquipamentoTest.php#L117), [testSeloNormalizadoDuplicadoNaoCriaUnidadeOuModeloParcial](../../tests/Unit/TrifaseEquipamentoTest.php#L132), [testEdicaoManualAposCatalogoNaoAlteraOModeloOriginal](../../tests/Unit/TrifaseEquipamentoTest.php#L157).
- EQP-009/010: [testCorrecaoPreservaOriginalUnidadeEOutrasOsEImpedeConflito](../../tests/Unit/TrifaseEquipamentoTest.php#L33).
- CAD-001–005: [TrifaseCadastroTest](../../tests/Unit/TrifaseCadastroTest.php#L30-L95), métodos testClassificacaoPrivadaIdempotenteComHistoricoEConflito, testCategoriaInvalidaEMotivoVazioNaoGravam, testCorrecaoUnidadeNaoTransfereClienteNemAlteraModelo, testSeloDuplicadoNaoGravaCorrecao, testAlteracaoModeloPreservaUnidadesEGuardaAntesDepois.

Vínculos por nome de teste, não confirmação de execução. Pendente: ler asserts, helper de categorias/permissões, fluxo de exclusão/proteção de legado, views e concorrência MySQL.

## Evidência focal de identidade física e Unicode — DSH-090 (06/12/2026)

Candidato `d80976f8db089db48e2077cec78b3b364a0a4aab`; recibo `dsh/MAPOS-DSH-090/RECIBO-EQUIPAMENTO-ENCODING.md`. Pelo menu Ordens de Serviço → Nova OS, o cenário criou OS Aberto e vínculos físicos cliente→unidade→modelo e OS→retrato→unidade. Selo, série e IMEI vazios, aceitos no caso executado; descrição canônica com separador U+00B7, estado de entrada manual. Não equivale a teste de unicidade, troca de titularidade ou todas as flags/permissões.

O caractere de substituição visto na missão 089 não deve ser classificado como corrupção comprovada: em 090, DOM/POST, HEX da coluna utf8mb4 e HTML/DOM final da descrição mostram C2 B7; o cliente de consulta do runner negociava latin1 e entregou B7, depois decodificado como UTF-8. A primeira alteração de bytes observada está nesse canal de evidência. Causa retrospectiva de 089 é inferência apoiada, não prova; charset efetivo da conexão da app, valores individuais de flags e DOM final do estado manual ND. Em 091 o cliente do runner explicitamente UTF-8 produziu C2B7. Não alterar charset de produto com base nesse falso diagnóstico; verificar bytes e configuração do cliente de evidência. RC0 e manifesto 9/9 reportados, revisão limitada. A evidência amplia o entendimento da entrada 089, sem substituir testes negativos.
