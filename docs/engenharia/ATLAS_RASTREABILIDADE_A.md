# Atlas rastreável — volume A: entrada, estoque, orçamento

[Índice da missão](ATLAS_RASTREABILIDADE_TESTES.md) · Fonte do código pinada `d80976f8db089db48e2077cec78b3b364a0a4aab`; contratos `4bdb021d1e4e363faaed8616117d4d4aa1e4a271`. Vistas de navegação (não sequência executada). As cores qualificam só o recorte de evidência nomeado; nenhuma etapa inteira é homologada. Teste listado = fonte existente, não execução. IDs AT-T são âncoras locais, não achados ou testes novos. V-SRC condicional ≠ falha demonstrada. Matriz canônica: [TESTES_MELHORIAS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_MELHORIAS.md) · [TESTES_MODULOS_CRITICOS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_MODULOS_CRITICOS.md) · [VALIDACAO_PENDENTE](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/VALIDACAO_PENDENTE.md) · [RECONCILIACAO_100](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/RECONCILIACAO_100.md).

## OS e equipamento

Contratos: [ORDENS_SERVICO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ORDENS_SERVICO.md) · [EQUIPAMENTOS_CADASTROS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/EQUIPAMENTOS_CADASTROS.md).

```mermaid
flowchart TD
 A11["AT-T1.1 - Entrada e cabeçalho"] --> A11I["OS-001–003/006"]
 A11I --> A11T["OsFormularioTest"]
 A11T --> A11E["PARCIAL / CONDICIONADO: 084 recorte Unit; 089 entrada parcial; 090 vínculo UI"]
 class A11E parcial
 A12["AT-T1.2 - Vincular identidade física"] --> A12I["EQP-002–008"]
 A12I --> A12T["TrifaseEquipamentoTest"]
 A12T --> A12E["PARCIAL / CONDICIONADO: 090 UI+DB positivo, charset do app ND"]
 class A12E parcial
 A13["AT-T1.3 - Corrigir retrato e cadastro"] --> A13I["EQP-009–011"]
 A13I --> A13T["TrifaseEquipamentoTest"]
 A13T --> A13E["ND - teste localizado: Testes existentes; execução focal específica ND"]
 class A13E nd
 A14["AT-T1.4 - Editar e preservar fatos"] --> A14I["OS-002/004/005/008–015"]
 A14I --> A14T["TrifaseFinanceiroLabTest"]
 A14T --> A14E["PARCIAL / CONDICIONADO: ACH-031 aceite focal anterior; AT-R03 V-SRC condicional"]
 class A14E parcial
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T1.1 — Entrada e cabeçalho

**Regras:** OS-001–003/006. **Implementação:** [Os.php L182](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L182); [os_helper.php L204](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/os_helper.php#L204). **Tabelas relacionadas:** `os`, `clientes`, `usuarios`, `os_historico`.

- **Invariante / positivo:** Cliente e técnico elegíveis; data inicial e previsão ordenadas; OS/histórico coerentes.
- **Rejeição / fronteiras:** Data inválida; previsão anterior à entrada; ID inexistente/inativo; prazo 0/9999 e fora do intervalo.
- **Falha / efeitos:** Sem OS, histórico ou vínculo parcial; não movimentar caixa/estoque só por criar cabeçalho.
- **Testes existentes:** [OsFormularioTest::testDadosDeUmPostValido](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/OsFormularioTest.php#L40); [OsFormularioTest::testDatasInvalidasEFinalAntesDaInicial](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/OsFormularioTest.php#L58); [OsFormularioTest::testIdsDosAutocompletesStatusEGarantia](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/OsFormularioTest.php#L72); [OsFormularioTest::testExisteConfereIdsEUsuarioAtivo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/OsFormularioTest.php#L297).
- **Evidência / limite:** 084 recorte Unit; 089 entrada parcial; 090 vínculo UI. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Reusar positivos; negativos isolados no canal efetivo. Não inferir 089 como corrupção de produto.

### AT-T1.2 — Vincular identidade física

**Regras:** EQP-002–008. **Implementação:** [Trifase_equipamento_model.php L146](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_equipamento_model.php#L146); [Trifase_equipamento_model.php L252](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_equipamento_model.php#L252). **Tabelas relacionadas:** `trifase_equipamentos`, `trifase_equipamento_modelos`, `trifase_os_equipamentos`, `os`.

- **Invariante / positivo:** Modelo compartilhável, unidade individual, retrato específico da OS; replay sem duplicação.
- **Rejeição / fronteiras:** Selo duplicado, cliente incompatível, campos opcionais vazios, histórico de entrega; limites EQP.
- **Falha / efeitos:** Se falha criação/vínculo, reverter unidade/modelo/OS quando sob mesma transação.
- **Testes existentes:** [TrifaseEquipamentoTest::testModeloCompartilhadoNaoConfundeDuasUnidadesEReenvioNaoDuplica](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEquipamentoTest.php#L89); [TrifaseEquipamentoTest::testNovaOsDaMesmaUnidadeExigeRegistrarEntradaNovamenteEPreservaRetratoAnterior](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEquipamentoTest.php#L104); [TrifaseEquipamentoTest::testEquipamentoDeOutroClienteNaoPodeSerVinculado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEquipamentoTest.php#L117); [TrifaseEquipamentoTest::testSeloNormalizadoDuplicadoNaoCriaUnidadeOuModeloParcial](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEquipamentoTest.php#L132).
- **Evidência / limite:** 090 UI+DB positivo, charset do app ND. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Outros canais/flags/negativos; não repetir caso 090 sem delta material.

### AT-T1.3 — Corrigir retrato e cadastro

**Regras:** EQP-009–011; CAD-001–005. **Implementação:** [Trifase_equipamento_model.php L86](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_equipamento_model.php#L86); [Trifase_cadastro_model.php L20](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cadastro_model.php#L20). **Tabelas relacionadas:** `trifase_equipamento_correcoes`, `trifase_cadastros_eventos`, `trifase_os_equipamentos`, `trifase_equipamentos`.

- **Invariante / positivo:** Correção versionada e auditada; retrato original, propriedade e outras OS preservados.
- **Rejeição / fronteiras:** Versão obsoleta, nenhum delta, selo duplicado, motivo vazio/limite.
- **Falha / efeitos:** Não alterar cadastro sem evento nem reescrever histórico original.
- **Testes existentes:** [TrifaseEquipamentoTest::testCorrecaoPreservaOriginalUnidadeEOutrasOsEImpedeConflito](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEquipamentoTest.php#L33); [TrifaseCadastroTest::testCorrecaoUnidadeNaoTransfereClienteNemAlteraModelo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCadastroTest.php#L54); [TrifaseCadastroTest::testSeloDuplicadoNaoGravaCorrecao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCadastroTest.php#L64); [TrifaseCadastroTest::testAlteracaoModeloPreservaUnidadesEGuardaAntesDepois](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCadastroTest.php#L75).
- **Evidência / limite:** Testes existentes; execução focal específica ND. **ND - teste localizado**.
- **Lacuna / reuso:** Conferir histórico executado antes de ampliar; distinguir projeção corrigida de histórico original.

### AT-T1.4 — Editar e preservar fatos

**Regras:** OS-002/004/005/008–015. **Implementação:** [Os.php L432](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L432); [Os_model.php L580](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Os_model.php#L580); [Os_model.php L596](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Os_model.php#L596). **Tabelas relacionadas:** `os`, `os_historico`, `trifase_atendimentos`, `trifase_entregas_estado`, `trifase_financeiro_obrigacoes`.

- **Invariante / positivo:** Alterar campos elegíveis sem trocar cliente/unidade, valor, prazo capturado ou fatos indevidamente.
- **Rejeição / fronteiras:** Gerida/faturada/cancelada, pedido pendente; data de entrada posterior a fato existente (AT-R03); previsão é distinta.
- **Falha / efeitos:** Status e histórico juntos, preservar fatos, estoque e saldo em rejeição.
- **Testes existentes:** [TrifaseFinanceiroLabTest::testEdicaoTecnicaNaoMudaFinanceiroERejeitaCamposFinanceiros](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L239); [ApiOsSegurancaTest::testOsFaturadaOuCanceladaNaoMudaComControleEditosDesligado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ApiOsSegurancaTest.php#L336).
- **Evidência / limite:** ACH-031 aceite focal anterior; AT-R03 V-SRC condicional. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** AT-R03 adjudicação pós-099; não duplicar ACH-031.

## Itens, estoque e custos

Contratos: [ITENS_CATALOGO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ITENS_CATALOGO.md) · [ESTOQUE_CUSTOS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ESTOQUE_CUSTOS.md).

```mermaid
flowchart TD
 A21["AT-T2.1 - Incluir item e calcular"] --> A21I["ITE-004/006–008/010"]
 A21I --> A21T["ApiOsSegurancaTest"]
 A21T --> A21E["PARCIAL / CONDICIONADO: 098 inclusão ordinária; 086 composição separada"]
 class A21E parcial
 A22["AT-T2.2 - Movimentar e devolver"] --> A22I["EST-001–008/013"]
 A22I --> A22T["TrifaseEstoqueTest"]
 A22T --> A22E["PARCIAL / CONDICIONADO: 087 7 checks modelo, devolução integral de fixture"]
 class A22E parcial
 A23["AT-T2.3 - Capturar e corrigir custo"] --> A23I["EST-009–012"]
 A23I --> A23T["TrifaseEstoqueTest"]
 A23T --> A23E["ACEITE FOCAL: ACH-001 / 059 aceite focal browser; 3 blobs preservados"]
 class A23E aceito
 A24["AT-T2.4 - Editar valor e reconciliar desconto"] --> A24I["ITE-009/010"]
 A24I --> A24T["ApiOsSegurancaTest"]
 A24T --> A24E["ACEITE FOCAL: 074 ACH-032 e ACH-026 aceites focais"]
 class A24E aceito
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T2.1 — Incluir item e calcular

**Regras:** ITE-004/006–008/010; EST-003/004/008. **Implementação:** [Os.php L1487](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L1487); [Os_model.php L553](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Os_model.php#L553); [Produtos_model.php L156](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Produtos_model.php#L156). **Tabelas relacionadas:** `produtos_os`, `servicos_os`, `produtos`, `os`, `trifase_estoque_eventos`, `trifase_os_custos`.

- **Invariante / positivo:** Quantidade válida, preço/subtotal coerentes; produto baixa quando aplicável, serviço não baixa peças.
- **Rejeição / fronteiras:** Produto inteiro 1/0/fração, insuficiente, serviço fracionário; desconto por item até bruto, global não zera total.
- **Falha / efeitos:** Item, saldo, razão, custo e desconto devem reverter juntos no recorte transacional.
- **Testes existentes:** [ApiOsSegurancaTest::testValoresDoItemSaoValidados](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ApiOsSegurancaTest.php#L436); [ApiOsSegurancaTest::testBaixaSemRazaoPorLinhaERecusadaAntesDeGravarItem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ApiOsSegurancaTest.php#L315); [CobrancaValorTest::testDescontoPorItemEDescontoGeralComoATela](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/CobrancaValorTest.php#L140).
- **Evidência / limite:** 098 inclusão ordinária; 086 composição separada. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** CORE-J02/05, ACH-032; fronteiras e remoção residuais; não fundir 086/098.

### AT-T2.2 — Movimentar e devolver

**Regras:** EST-001–008/013. **Implementação:** [Trifase_estoque_model.php L23](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L23); [Trifase_estoque_model.php L36](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L36); [Produtos_model.php L156](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Produtos_model.php#L156). **Tabelas relacionadas:** `produtos`, `trifase_estoque_eventos`, `produtos_os`.

- **Invariante / positivo:** Saldo anterior + movimentos = saldo final; devolução só da baixa daquela linha.
- **Rejeição / fronteiras:** Zero só contagem/inicial; insuficiente; máximo 2147483647; saldo esperado diferente; linha sem baixa.
- **Falha / efeitos:** Saldo e evento juntos, sem devolução fictícia; restaurar razão e saldo em falha.
- **Testes existentes:** [TrifaseEstoqueTest::testEntradaAtualizaReferenciaPreservaVendaEReenvioNaoDuplica](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L45); [TrifaseEstoqueTest::testSaidaInsuficienteNaoAlteraSaldoOuHistorico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L59); [TrifaseEstoqueTest::testContagemExigeSaldoEsperadoEAceitaZerar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L69); [TrifaseEstoqueTest::testRollbackExternoReverteItemSaldoECusto](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L150).
- **Evidência / limite:** 087 7 checks modelo, devolução integral de fixture. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** EST-G01/CORE-J02/05; QA-012; venda ACH-006 conhecida; não reabrir ciclo integral já provado.

### AT-T2.3 — Capturar e corrigir custo

**Regras:** EST-009–012; ITE-008. **Implementação:** [Trifase_estoque_model.php L106](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L106); [Trifase_estoque_model.php L156](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L156); [Trifase_estoque_model.php L225](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L225); [Trifase_estoque_model.php L245](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L245). **Tabelas relacionadas:** `trifase_os_custos`, `trifase_servico_custos`, `servicos_os`, `produtos_os`.

- **Invariante / positivo:** Custo histórico e descrição preservados; serviço fracionário arredonda por linha, desconhecido ≠ zero.
- **Rejeição / fronteiras:** 0, 0.001, 2.751; custo nulo/zero; versão conflitante; overflow; cancelada.
- **Falha / efeitos:** Não alterar preço; manter histórico/linha vizinha; rollback de gravações relacionadas.
- **Testes existentes:** [TrifaseEstoqueTest::testServicoFracionarioArredondaPorLinhaEPreservaQuantidade](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L92); [TrifaseEstoqueTest::testCapturaECorrecaoPreservamFracaoEHistorico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L107); [TrifaseEstoqueTest::testCustoExplicitoLegadoIdempotentePreservaVersoesERecusaItemOutraOs](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L132); [TrifaseEstoqueTest::testCanceladaNaoSomaCustosEReativacaoPreservaReferencia](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEstoqueTest.php#L142).
- **Evidência / limite:** ACH-001 / 059 aceite focal browser; 3 blobs preservados. **ACEITE FOCAL**.
- **Lacuna / reuso:** Verde só ACH-001. EST-012 e DER histórico necessitam delta documental, não repetir 059; política de precisão residual.

### AT-T2.4 — Editar valor e reconciliar desconto

**Regras:** ITE-009/010; OS-015. **Implementação:** [Os_model.php L665](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Os_model.php#L665); [os_helper.php L500](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/os_helper.php#L500); [os_helper.php L627](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/os_helper.php#L627). **Tabelas relacionadas:** `os`, `produtos_os`, `servicos_os`, `trifase_orcamento_versoes`.

- **Invariante / positivo:** Mudança de total invalida trio; no-op preserva; arredondar por linha e manter política histórica.
- **Rejeição / fronteiras:** Aumento/redução/igual, subtotal igual, desconto individual/global, fallback nulo/zero.
- **Falha / efeitos:** Reverter item, trio, razão/saldo em falha posterior; preservar vizinho.
- **Testes existentes:** [ApiOsSegurancaTest::testPutDeItemInvalidaDescontoGlobalQuandoTotalMuda](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ApiOsSegurancaTest.php#L449); [ApiOsSegurancaTest::testPutNoOpPreservaDescontoGlobal](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ApiOsSegurancaTest.php#L481); [ApiOsSegurancaTest::testFalhaAoLimparDescontoReverteItemETrioNoPutDeProduto](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ApiOsSegurancaTest.php#L513); [ApiOsSegurancaTest::testFalhaPosteriorAoMovimentoRealReverteItemSaldoEventosETrio](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ApiOsSegurancaTest.php#L662).
- **Evidência / limite:** 074 ACH-032 e ACH-026 aceites focais. **ACEITE FOCAL**.
- **Lacuna / reuso:** Não repetir aceites; política histórica e consumidores adicionais residuais.

## Orçamento e decisão

Contratos: [ORCAMENTO_PUBLICACAO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ORCAMENTO_PUBLICACAO.md) · [ORCAMENTO_DECISAO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ORCAMENTO_DECISAO.md).

```mermaid
flowchart TD
 A31["AT-T3.1 - Compor retrato e publicar"] --> A31I["ORC-PUB-001–008"]
 A31I --> A31T["TrifaseOrcamentoTest"]
 A31T --> A31E["ACEITE FOCAL: 098 jornada ordinária, aceite focal conforme registro"]
 class A31E aceito
 A32["AT-T3.2 - Negociar e substituir"] --> A32I["ORC-NEG-001–006"]
 A32I --> A32T["TrifaseNegociacaoAtomicaTest"]
 A32T --> A32E["ND - teste localizado: Testes existentes; 098 não percorre negociação"]
 class A32E nd
 A33["AT-T3.3 - Registrar resposta"] --> A33I["ORC-DEC-003–005/008–010/012"]
 A33I --> A33T["TrifaseOrcamentoTest"]
 A33T --> A33E["ACEITE FOCAL: 098 aprovação ordinária; 080 ACH-002 integração focal"]
 class A33E aceito
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T3.1 — Compor retrato e publicar

**Regras:** ORC-PUB-001–008. **Implementação:** [Trifase_orcamento_model.php L14](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_orcamento_model.php#L14); [Trifase_orcamento_model.php L72](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_orcamento_model.php#L72). **Tabelas relacionadas:** `os`, `produtos_os`, `servicos_os`, `trifase_orcamento_versoes`, `trifase_orcamento_eventos`, `trifase_orcamento_estado`.

- **Invariante / positivo:** Retrato e valores congelados, versão/evento únicos, sem obrigação ou baixa adicional.
- **Rejeição / fronteiras:** Quantidade zero/não finita, hash antigo, JSON >60000 bytes, no-op, estado impeditivo.
- **Falha / efeitos:** Rollback de versão/evento/estado/histórico; sem efeitos colaterais.
- **Testes existentes:** [TrifaseOrcamentoTest::testVersaoExplicitaImutavelECentavosNaoExpondoCusto](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L898); [TrifaseOrcamentoTest::testApresentacaoPublicadaCongelaTextosSemVazarDadosInternos](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L743); [TrifaseOrcamentoTest::testPreviaAntigaEConfirmacaoInvalidaNaoGravam](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L983); [TrifaseOrcamentoTest::testFalhaAoPublicarReverteVersaoEEvento](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L1001).
- **Evidência / limite:** 098 jornada ordinária, aceite focal conforme registro. **ACEITE FOCAL**.
- **Lacuna / reuso:** ORC-G01/CORE-J01: demais versões, retirada e negociação. Engenharia defensiva por D109.

### AT-T3.2 — Negociar e substituir

**Regras:** ORC-NEG-001–006. **Implementação:** [Trifase_orcamento_model.php L84](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_orcamento_model.php#L84); [Trifase_orcamento_model.php L14](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_orcamento_model.php#L14). **Tabelas relacionadas:** `os`, `trifase_orcamento_versoes`, `trifase_orcamento_eventos`, `trifase_orcamento_estado`, `trifase_financeiro_obrigacoes`.

- **Invariante / positivo:** Prévia sem escrita; nova versão preserva anterior; desconto e publicação atômicos.
- **Rejeição / fronteiras:** Sem alteração, prévia obsoleta, obrigação/entrega/pedido ativo, prazo 600s pelo contrato.
- **Falha / efeitos:** Falha entre desconto e publicação não deixa total sem versão.
- **Testes existentes:** [TrifaseNegociacaoAtomicaTest::testNegociacaoSetentaParaSessentaPreservaStatusVersaoELink](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseNegociacaoAtomicaTest.php#L15); [TrifaseNegociacaoAtomicaTest::testNegociacaoExigeEstadoFinanceiroEEntregaDisponiveisSemAlterarOs](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseNegociacaoAtomicaTest.php#L89); [TrifaseNegociacaoAtomicaTest::testNegociacaoBloqueiaObrigacaoPagamentoCancelamentoPendenteELiberaPedidoRetirado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseNegociacaoAtomicaTest.php#L108).
- **Evidência / limite:** Testes existentes; 098 não percorre negociação. **ND - teste localizado**.
- **Lacuna / reuso:** CORE-J01/ORC-G01. Localizar execução existente antes de ampliar; método indicado é ponto relacionado, não call graph.

### AT-T3.3 — Registrar resposta

**Regras:** ORC-DEC-003–005/008–010/012; ORC-COM-004/005/007. **Implementação:** [Trifase_orcamento_model.php L383](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_orcamento_model.php#L383); [Trifase_orcamento_model.php L301](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_orcamento_model.php#L301). **Tabelas relacionadas:** `trifase_orcamento_versoes`, `trifase_orcamento_eventos`, `trifase_orcamento_estado`, `os`, `os_historico`.

- **Invariante / positivo:** Uma decisão por versão e autoria; andamento muda somente elegível; estoque/financeiro/entrega intactos.
- **Rejeição / fronteiras:** Versão obsoleta, segunda decisão, fase avançada, dados inválidos, regularização e data conforme contrato.
- **Falha / efeitos:** Falha reverte decisão e andamento/histórico.
- **Testes existentes:** [TrifaseOrcamentoTest::testDecisaoIdempotenteNaoFaturaNemMudaAndamentoERecusaOutraResposta](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L913); [TrifaseOrcamentoTest::testAprovacaoAtualizaEtapasDeOrcamentoSemVoltarOsEmExecucao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L800); [TrifaseOrcamentoTest::testPrecoMudadoImpedeDecidirVersaoAntigaENovaMantemHistorico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L931); [TrifaseOrcamentoTest::testFalhaNoHistoricoReverteTambemAResposta](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseOrcamentoTest.php#L880).
- **Evidência / limite:** 098 aprovação ordinária; 080 ACH-002 integração focal. **ACEITE FOCAL**.
- **Lacuna / reuso:** Verde apenas jornada 098 e recorte 080 documentado; demais canais D109, QA-009/010 e ORC-G01, sem auditoria defensiva nova.

