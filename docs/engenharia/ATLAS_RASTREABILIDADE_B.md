# Atlas rastreável — volume B: financeiro, cancelamento, conclusão e entrega

[Índice da missão](ATLAS_RASTREABILIDADE_TESTES.md) · Código `d80976f8db089db48e2077cec78b3b364a0a4aab`; contratos `4bdb021d1e4e363faaed8616117d4d4aa1e4a271`. Setas são relações de rastreabilidade, não sequência de chamadas ou jornada executada. Cores valem apenas para o recorte citado; ND não é falha. Identificadores AT-T são âncoras documentais. Resultados canônicos: [TESTES_MELHORIAS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_MELHORIAS.md) · [TESTES_MODULOS_CRITICOS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_MODULOS_CRITICOS.md) · [VALIDACAO_PENDENTE](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/VALIDACAO_PENDENTE.md) · [RECONCILIACAO_100](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/RECONCILIACAO_100.md). AT-R01–04: [adjudicação pinada](https://github.com/rcdenes777/DSH-supervisor-bridge-lab/blob/afe3dea5bbf72ce0d193dea4c2b84e69f77b9168/gpt/REVISAO-ATLAS/ADJUDICACAO-20261207.md).

## Financeiro e projeções

Contratos: [FINANCEIRO_OS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/FINANCEIRO_OS.md) · [FINANCEIRO_CORRECOES](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/FINANCEIRO_CORRECOES.md).

```mermaid
flowchart TD
 N1["AT-T4.1 - Formalizar obrigação"] --> N1I["Obrigação única; total calculado"]
 N1I --> N1T["Trifase_financeiro_model L21"]
 N1T --> N1E["PARCIAL / CONDICIONADO: 086/091/092"]
 class N1E parcial
 N2["AT-T4.2 - Receber e quitar"] --> N2I["Saldo = eventos líquidos"]
 N2I --> N2T["Trifase_financeiro_model L59"]
 N2T --> N2E["PARCIAL / CONDICIONADO: 085/092"]
 class N2E parcial
 N3["AT-T4.3 - Estornar e retificar"] --> N3I["Original e correção preservados"]
 N3I --> N3T["Trifase_financeiro_model L155"]
 N3T --> N3E["PARCIAL / CONDICIONADO: 085"]
 class N3E parcial
 N4["AT-T4.4 - Conciliar legado"] --> N4I["Principal legado único"]
 N4I --> N4T["Trifase_financeiro_model L508"]
 N4T --> N4E["ND - teste localizado: Teste localizado"]
 class N4E nd
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T4.1 — Formalizar obrigação

**Regras:** FIN-001–004/012. **Implementação:** [Trifase_financeiro_model::formalizarCalculado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L21); [Trifase_financeiro_model::formalizarBloqueada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L29); [Os_model::totais](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Os_model.php#L665). **Tabelas relacionadas:** `os`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_projecoes`, `lancamentos`.

- **Invariante / positivo:** Uma obrigação e principal; bruto menos desconto = líquido; faturado/vínculo sem simular conclusão.
- **Rejeição / fronteiras:** Bruto zero/limite, desconto ≥ bruto, duplicada/cancelada, retorno sem versão aprovada vigente.
- **Falha / efeitos:** Nenhuma obrigação/projeção/lançamento parcial; sem receita duplicada.
- **Testes existentes:** [TrifaseFinanceiroLabTest::testFormalizacaoDuplicadaOuCanceladaNaoCriaReceitaExtra](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L306); [TrifaseGarantiaOperacoesTest::testOrcamentoRequerDecisaoAprovadaEDadosAindaIguais](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L271).
- **Evidência / limite:** 086 5 checks models; 091/092 percurso ordinário. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** FIN-G01/CORE-J01; não repetir composição; fronteiras e retorno QA-014.

### AT-T4.2 — Receber e quitar

**Regras:** FIN-005–010. **Implementação:** [Trifase_financeiro_model::receber](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L59); [Trifase_financeiro_model::resumo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L263); [Trifase_financeiro_model::resumos](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L282); [Trifase_financeiro_model::saldoNativo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L585). **Tabelas relacionadas:** `trifase_financeiro_obrigacoes`, `trifase_financeiro_eventos`, `trifase_financeiro_projecoes`, `lancamentos`.

- **Invariante / positivo:** Parcela real e saldo em centavos; desconto rateado sem reescrever anterior; quitação inativa principal; evento e projeção não são duas receitas.
- **Rejeição / fronteiras:** Zero, saldo+1 centavo, último centavo, reenvio, cancelada, data futura conforme decisão AT-R04.
- **Falha / efeitos:** Falha de evento/projeção reverte recebimento e saldo; preservar vizinhos.
- **Testes existentes:** [TrifaseFinanceiroLabTest::testDescontoECentavosPermanecemConciliadosAposEstorno](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L126); [TrifaseFinanceiroLabTest::testRepeticaoNaoDuplicaEConflitoNaoMudaDados](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L140); [TrifaseFinanceiroLabTest::testSaldoInsuficienteEstornoDeOutraOsEReestornoSaoNegados](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L173); [TrifaseFinanceiroLabTest::testDatasDeVencimentoEPagamentoNaoSeConfundem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L156).
- **Evidência / limite:** 085 19 checks (RC persistido ND); 092 UI 135 recebido/0 pendente. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** FIN-G01, QA-013/026; 092 sem guardas negativas e concorrência; AT-R04 dono.

### AT-T4.3 — Estornar e retificar

**Regras:** FIN-011/012; FIN-COR-001–008. **Implementação:** [Trifase_financeiro_model::estornar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L155); [Trifase_financeiro_model::corrigirRecebimento](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L168). **Tabelas relacionadas:** `trifase_financeiro_eventos`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_projecoes`, `lancamentos`.

- **Invariante / positivo:** Evento corretivo referenciado; original preservado; saldo recomposto, projeção desativada; sem transferência real.
- **Rejeição / fronteiras:** Segundo estorno, referência incompatível, antes do evento, reembolso ativo, retificação fora da janela.
- **Falha / efeitos:** Não apagar recebimento original nem deixar projeção divergente em falha.
- **Testes existentes:** [TrifaseFinanceiroLabTest::testAcertoQuitadoBloqueiaEstornoComumEAceitaRetificacaoAuditada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L340); [TrifaseFinanceiroLabTest::testValidaSaldoLegadoSemAlterarEstornoNemCriarCobranca](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L391); [TrifaseFinanceiroLabTest::testRetificacaoNaoReverteDevolucao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L441); [TrifaseFinanceiroLabTest::testFalhaDeProjecaoReverteRetificacaoERecibo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L460); [TrifaseFinanceiroLabTest::testFalhaNoMeioDaGravacaoReverteEventoELancamento](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L483).
- **Evidência / limite:** 085 estorno models focal; retificação UI ND. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** FIN-G01/CORE-J05; aproveitar oráculos existentes, só ampliar ramo material.

### AT-T4.4 — Conciliar legado

**Regras:** FIN-LEG-001–006. **Implementação:** [Trifase_financeiro_model::legado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L508); [Trifase_financeiro_model::conciliarLegado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L543). **Tabelas relacionadas:** `os`, `lancamentos`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_projecoes`, `os_historico`.

- **Invariante / positivo:** Reutilizar principal exclusivo e valores históricos; não inferir conclusão nem recriar receita.
- **Rejeição / fronteiras:** Pago, ausência de vínculo, compartilhado, cobrança, cliente incompatível.
- **Falha / efeitos:** Sem conciliação parcial; preservar IDs, vínculo, datas e valores.
- **Testes existentes:** [TrifaseFinanceiroLabTest::testLegadoPendenteReutilizaMesmoLancamentoSemAlterarDatasOuValores](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L274); [TrifaseFinanceiroLabTest::testLegadoPagoOuSemVinculoNaoEhMigradoNemInferidoPorDescricao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L294).
- **Evidência / limite:** Testes versionados; execução focal deste ramo ND. **ND - teste localizado**.
- **Lacuna / reuso:** FIN-G01; verificar uso efetivo do legado e histórico local.

## Cancelamento

Contratos: [CANCELAMENTO_OS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/CANCELAMENTO_OS.md) · [FINANCEIRO_CORRECOES](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/FINANCEIRO_CORRECOES.md).

```mermaid
flowchart TD
 N1["AT-T5.1 - Solicitar ou retirar pedido"] --> N1I["Pedido não é cancelamento"]
 N1I --> N1T["Trifase_cancelamento_model L102"]
 N1T --> N1E["ND - teste localizado: Teste localizado"]
 class N1E nd
 N2["AT-T5.2 - Conferir destino e técnica"] --> N2I["Devolver só baixa comprovada"]
 N2I --> N2T["Trifase_cancelamento_model L186"]
 N2T --> N2E["PARCIAL / CONDICIONADO: 087 + Unit"]
 class N2E parcial
 N3["AT-T5.3 - Acertar e confirmar"] --> N3I["Acerto e status atômicos"]
 N3I --> N3T["Trifase_cancelamento_model L348"]
 N3T --> N3E["ACEITE FOCAL: ACH-054 / 036"]
 class N3E aceito
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T5.1 — Solicitar ou retirar pedido

**Regras:** CAN-001/002/012/013; OS-010. **Implementação:** [Trifase_cancelamento_model::conferencia](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L102); [Trifase_cancelamento_model::solicitar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L152); [Trifase_cancelamento_model::retirar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L177). **Tabelas relacionadas:** `trifase_cancelamentos`, `os`, `os_historico`.

- **Invariante / positivo:** Pedido não cancela; retirada não desfaz movimento auditado; simulação sem gravação.
- **Rejeição / fronteiras:** Pedido retirado/duplicidade/motivo; tentativa de concluir durante pendência.
- **Falha / efeitos:** Sem baixa/receita nova na solicitação; manter histórico.
- **Testes existentes:** [TrifaseCancelamentoTest::testPedidoTecnicaEFinanceiroSeparadosSemSegundaDevolucao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L119); [TrifaseCancelamentoTest::testRetiradaEncerraPedidoMesmoAposConferenciaTecnica](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L222); [TrifaseCancelamentoTest::testPedidoBloqueiaFinalizacaoEEncerradaNaoEntraNaFila](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L203).
- **Evidência / limite:** Teste versionado; 098/092 não cancelam OS. **ND - teste localizado**.
- **Lacuna / reuso:** CAN-G01/CORE-J02; confirmar evidência existente e corrida relevante.

### AT-T5.2 — Conferir destino e técnica

**Regras:** CAN-003–007; EST-004/005. **Implementação:** [Trifase_cancelamento_model::retirarItem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L186); [Trifase_cancelamento_model::tecnicaValida](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L308); [Trifase_cancelamento_model::conferirTecnica](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L321). **Tabelas relacionadas:** `produtos_os`, `servicos_os`, `produtos`, `trifase_estoque_eventos`, `trifase_os_custos`, `trifase_cancelamentos`.

- **Invariante / positivo:** Devolver apenas baixa comprovada; perda/consumo/conciliação sem estoque artificial; conferência vigente.
- **Rejeição / fronteiras:** Parcial/integral, zero/excesso, linha vizinha, alteração de quantidade; preço isolado é controle separado.
- **Falha / efeitos:** Reverter quantidade/subtotal/razão/saldo; histórico conserva estado.
- **Testes existentes:** [TrifaseCancelamentoTest::testDevolucaoParcialMantemSaldoDaLinhaECustoEPerdaNaoVoltaAoEstoque](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L470); [TrifaseCancelamentoTest::testLinhaSemBaixaComprovadaConciliaSemUsarMovimentoDeOutraLinha](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L527); [TrifaseCancelamentoTest::testMudancaDosItensInvalidaTecnicaSemDependerDePrecos](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L186); [TrifaseCancelamentoTest::testFalhaNaDevolucaoParcialReverteMovimentoEQuantidade](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L553).
- **Evidência / limite:** 087 devolução integral fora de cancelamento; testes Unit. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** CAN-G01/CORE-J02/05; QA-011: nome do teste não prova preço isolado.

### AT-T5.3 — Acertar e confirmar

**Regras:** CAN-008–012; FIN-CAN-001–005. **Implementação:** [Trifase_cancelamento_model::calcularAcerto](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L348); [Trifase_cancelamento_model::confirmar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_cancelamento_model.php#L404); [Trifase_financeiro_model::acertarCancelamento](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L89). **Tabelas relacionadas:** `os`, `os_historico`, `trifase_cancelamentos`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_eventos`, `trifase_financeiro_projecoes`, `lancamentos`.

- **Invariante / positivo:** Conferência vigente; retido/devolvido/a receber conciliados; evento, histórico e status Cancelado sob transação.
- **Rejeição / fronteiras:** Acerto a receber/devolver/zero; devolução divergente; schema incompleto; fatos impeditivos.
- **Falha / efeitos:** Não confirmar recebível ausente; reverter acerto em falha após escrita.
- **Testes existentes:** [TrifaseCancelamentoTest::testObrigacaoComRecebimentoExigeAcertoECalculaOsTresCasosAutomaticamente](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L251); [TrifaseCancelamentoTest::testRecusaAcertoAReceberSemTabelaDeObrigacoes](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L374); [TrifaseCancelamentoTest::testAcertoComValorAReceberPermiteQuitacaoPosteriorDaTaxaDeDiagnostico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L402); [TrifaseCancelamentoTest::testFalhaNoHistoricoPreservaConferenciaTecnicaSemCancelarParcialmente](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseCancelamentoTest.php#L614).
- **Evidência / limite:** ACH-054 / 036 aceite focal schema; guarda e teste presentes. **ACEITE FOCAL**.
- **Lacuna / reuso:** Verde só 054; rollback após escrita efetiva e garantia residuais; CAN-G01/CORE-J02/05; AT-R02 preservado.

## Conclusão técnica

Contratos: [ATENDIMENTO_ENTREGA](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ATENDIMENTO_ENTREGA.md) · [FINANCEIRO_CORRECOES](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/FINANCEIRO_CORRECOES.md) · [ORDENS_SERVICO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ORDENS_SERVICO.md).

```mermaid
flowchart TD
 N1["AT-T6.1 - Concluir atendimento"] --> N1I["Conclusão real; sem cobrança"]
 N1I --> N1T["Trifase_atendimento_model L10"]
 N1T --> N1E["PARCIAL / CONDICIONADO: 088/092"]
 class N1E parcial
 N2["AT-T6.2 - Registrar referência manual"] --> N2I["Referência temporal válida"]
 N2I --> N2T["Trifase_atendimento_model L58"]
 N2T --> N2E["PARCIAL / CONDICIONADO: AT-R01 V-SRC"]
 class N2E parcial
 N3["AT-T6.3 - Reabrir preservando fatos"] --> N3I["Entrega e histórico preservados"]
 N3I --> N3T["Trifase_atendimento_model L31"]
 N3T --> N3E["PARCIAL / CONDICIONADO: AT-R02/03 V-SRC"]
 class N3E parcial
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T6.1 — Concluir atendimento

**Regras:** ATE-001/002/004/005/007/008; OS-010/012/013. **Implementação:** [Trifase_atendimento_model::alterarAndamento](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_atendimento_model.php#L10); [Trifase_atendimento_model::prepararTransicao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_atendimento_model.php#L31); [Trifase_atendimento_model::gravarConclusao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_atendimento_model.php#L82). **Tabelas relacionadas:** `os`, `os_historico`, `trifase_atendimentos`, `trifase_financeiro_obrigacoes`, `trifase_garantia_eventos`.

- **Invariante / positivo:** Data real distinta de previsão e pagamento; conclusão/histórico; retorno não concede novo prazo.
- **Rejeição / fronteiras:** Cancelamento pendente, solução não executada, prazo 0/9999, entrada futura/inválida.
- **Falha / efeitos:** Sem obrigação ou recebimento novo; rollback da conclusão/status/histórico.
- **Testes existentes:** [TrifaseAtendimentoTest::testConcluirSemObrigacaoNaoCriaFinanceiroNemUsaPrevisao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseAtendimentoTest.php#L36); [TrifaseAtendimentoTest::testReferenciaFinanceiraConhecidaPreservadaSemAlterarObrigacao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseAtendimentoTest.php#L52); [TrifaseGarantiaOperacoesTest::testNaoConcluiTrocaAindaNaoExecutada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L253).
- **Evidência / limite:** 088 models e 092 UI; trajetos separados. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Reusar positivos; negativos não cobertos em 092.

### AT-T6.2 — Registrar referência manual

**Regras:** ATE-006/007; FIN-TEC-001/005. **Implementação:** [Trifase_atendimento_model::registrarConclusao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_atendimento_model.php#L58); [Trifase_atendimento_model::gravarConclusao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_atendimento_model.php#L82); [Trifase_financeiro_model::registrarConclusao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L477). **Tabelas relacionadas:** `trifase_atendimentos`, `trifase_financeiro_obrigacoes`, `os`.

- **Invariante / positivo:** Finalizado sem referência: registrar uma vez; entrada ≤ conclusão ≤ hoje no técnico.
- **Rejeição / fronteiras:** Entrada−1, entrada, hoje, amanhã, data impossível; ramo legado AT-R01.
- **Falha / efeitos:** Sem alterar referência/prazo ou gerar financeiro em recusa.
- **Testes existentes:** [TrifaseAtendimentoTest::testConclusaoManualUmaVezEDatasInvalidasNegadas](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseAtendimentoTest.php#L60); [TrifaseAtendimentoTest::testConsultaUsaReferenciaTecnicaMesmoFuncaoDesligadaEAntecipacaoNaoMudaGarantia](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseAtendimentoTest.php#L89); [TrifaseFinanceiroLabTest::testGarantiaComecaNaConclusaoENaoMudaComPrevisaoPagamentoOuReabertura](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseFinanceiroLabTest.php#L254).
- **Evidência / limite:** AT-R01 CONFERE V-SRC condicional; 088/092 não refutam. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Adjudicação pós-099; deduplicação local, flags e Luna; sem falha runtime alegada.

### AT-T6.3 — Reabrir preservando fatos

**Regras:** ATE-003; OS-011; FIN-TEC-001/002. **Implementação:** [Trifase_atendimento_model::prepararTransicao](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_atendimento_model.php#L31); [Trifase_financeiro_model::alterarAndamento](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L405); [Os::salvarOs](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L432). **Tabelas relacionadas:** `os`, `os_historico`, `trifase_entregas_estado`, `trifase_atendimentos`, `trifase_garantia_retornos`.

- **Invariante / positivo:** Reabertura elegível mantém referência; origem com derivado/entrega bloqueia no especializado.
- **Rejeição / fronteiras:** Origem Cancelado/Faturado, entregue, conclusão desconhecida; edição da entrada mantendo status.
- **Falha / efeitos:** Sem status, histórico, estoque, saldo ou fatos alterados em recusa.
- **Testes existentes:** [TrifaseAtendimentoTest::testNaoReabreEntregueNemConclusaoDesconhecida](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseAtendimentoTest.php#L75); [TrifaseRetornoTest::testOrigemFinanceiraComRetornoPermaneceFechadaMesmoComFlagTecnicaDesligada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L259).
- **Evidência / limite:** AT-R02/03 CONFERE V-SRC condicionais. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Separar subcasos da adjudicação, não duplicar derivado já coberto pela delegação.

## Entrega física

Contratos: [ATENDIMENTO_ENTREGA](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ATENDIMENTO_ENTREGA.md).

```mermaid
flowchart TD
 N1["AT-T7.1 - Registrar retirada"] --> N1I["Evento único; saldo intacto"]
 N1I --> N1T["Trifase_entrega_model L36"]
 N1T --> N1E["PARCIAL / CONDICIONADO: 088/092"]
 class N1E parcial
 N2["AT-T7.2 - Corrigir e emitir comprovante"] --> N2I["Original de entrega preservado"]
 N2I --> N2T["Trifase_entrega_model L79"]
 N2T --> N2E["PARCIAL / CONDICIONADO: 092 (comprovante)"]
 class N2E parcial
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T7.1 — Registrar retirada

**Regras:** ENT-001–006. **Implementação:** [Trifase_entrega_model::registrar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_entrega_model.php#L36); [Trifase_entrega_model::ativa](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_entrega_model.php#L11). **Tabelas relacionadas:** `trifase_entregas_eventos`, `trifase_entregas_estado`, `os`, `trifase_os_equipamentos`, `trifase_garantia_trocas`.

- **Invariante / positivo:** Um evento e projeção ativa, recebedor/equipamento corretos; não muda status, saldo ou estoque.
- **Rejeição / fronteiras:** Terceiro sem autorização, data anterior/futura, segunda entrega, condições não confirmadas; saldo pendente não é proibição universal.
- **Falha / efeitos:** Falha de projeção reverte evento; preservar OS e financeiro.
- **Testes existentes:** [TrifaseEntregaTest::testRetiradaReenvioECorrecaoPreservamOriginalEOs](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEntregaTest.php#L42); [TrifaseEntregaTest::testSegundaEntregaAtivaEChaveReutilizadaComDadosDiferentesSaoRecusadas](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEntregaTest.php#L64); [TrifaseEntregaTest::testTerceiroExigeAutorizacaoEConfirmacaoDeCondicoes](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEntregaTest.php#L78); [TrifaseEntregaTest::testNaoCancelaEntregaDeOutraOsNemDataAnteriorAEntrada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEntregaTest.php#L109); [TrifaseEntregaTest::testFalhaNaProjecaoDesfazEventoInteiro](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEntregaTest.php#L122).
- **Evidência / limite:** 088 models e 092 UI, positivos. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Negativos e consumidores do fato, não presumir que conclusão exige entrega.

### AT-T7.2 — Corrigir e emitir comprovante

**Regras:** ENT-007/008. **Implementação:** [Trifase_entrega_model::cancelar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_entrega_model.php#L79); [Trifase_entrega_model::comprovante](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_entrega_model.php#L24). **Tabelas relacionadas:** `trifase_entregas_eventos`, `trifase_entregas_estado`.

- **Invariante / positivo:** Evento corretivo mantém original, remove projeção ativa; comprovante indica correção.
- **Rejeição / fronteiras:** Motivo 4/5/500/501; evento incorreto/inativo; reenvio; histórico não apagado.
- **Falha / efeitos:** Sem evento corretivo isolado da projeção; leitura não altera estado.
- **Testes existentes:** [TrifaseEntregaTest::testComprovanteConfereOsEOmiteInformacoesInternas](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEntregaTest.php#L92); [TrifaseEntregaTest::testRetiradaReenvioECorrecaoPreservamOriginalEOs](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseEntregaTest.php#L42).
- **Evidência / limite:** 092 comprovante aberto; correção integral ND. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** CORE-J05 e consumidores do estado corrigido; acesso conforme D109.

