# Atlas rastreável — volume C: garantia, arquivos, recuperação

[Índice da missão](ATLAS_RASTREABILIDADE_TESTES.md) · Código `d80976f8db089db48e2077cec78b3b364a0a4aab`; contratos `4bdb021d1e4e363faaed8616117d4d4aa1e4a271`. Setas são relações de rastreabilidade, não sequência de execução ou call graph. Resultado de teste não decorre da existência do método. Cores qualificam só o recorte citado; ND não é falha. IDs AT-T são âncoras locais. Resultados canônicos: [TESTES_MELHORIAS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_MELHORIAS.md) · [TESTES_MODULOS_CRITICOS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_MODULOS_CRITICOS.md) · [VALIDACAO_PENDENTE](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/VALIDACAO_PENDENTE.md) · [RECONCILIACAO_100](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/RECONCILIACAO_100.md) · [TESTES_OPERACAO_RECUPERACAO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_OPERACAO_RECUPERACAO.md).

## Retorno e garantia

Contratos: [RETORNOS_GARANTIA](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/RETORNOS_GARANTIA.md) · [FINANCEIRO_OS](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/FINANCEIRO_OS.md).

```mermaid
flowchart TD
 C11["AT-T8.1 - Criar retorno com origem"] --> C11I["RET-001–007"]
 C11I --> C11T["TrifaseRetornoTest"]
 C11T --> C11E["ND - teste localizado: Testes versionados; 088/092 não executam retorno"]
 class C11E nd
 C12["AT-T8.2 - Avaliar e registrar custo"] --> C12I["RET-008–011"]
 C12I --> C12T["TrifaseRetornoTest"]
 C12T --> C12E["ND - teste localizado: Testes versionados; execução específica ND"]
 class C12E nd
 C13["AT-T8.3 - Trocar unidade"] --> C13I["GAR-001–005/010"]
 C13I --> C13T["TrifaseGarantiaOperacoesTest"]
 C13T --> C13E["ND - teste localizado: Testes versionados; 088/092 não provam troca"]
 class C13E nd
 C14["AT-T8.4 - Reembolsar e corrigir"] --> C14I["GAR-006–010"]
 C14I --> C14T["TrifaseGarantiaOperacoesTest"]
 C14T --> C14E["ND - teste localizado: Testes versionados; 085/092 sem reembolso garantia"]
 class C14E nd
 C15["AT-T8.5 - Novo orçamento de retorno"] --> C15I["GAR-011"]
 C15I --> C15T["TrifaseGarantiaOperacoesTest"]
 C15T --> C15E["ND - teste localizado: QA-014 teste existente, negativos parciais; 098 não é retorno"]
 class C15E nd
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T8.1 — Criar retorno com origem

**Regras:** RET-001–007. **Implementação:** [Trifase_retorno_model.php L61](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_retorno_model.php#L61); [Trifase_retorno_model.php L103](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_retorno_model.php#L103); [Trifase_retorno_model.php L109](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_retorno_model.php#L109). **Tabelas relacionadas:** `os`, `trifase_garantia_retornos`, `trifase_os_equipamentos`, `trifase_atendimentos`, `trifase_financeiro_obrigacoes`.

- **Invariante / positivo:** Nova OS aberta da mesma linhagem e cliente; prazo da raiz, garantia própria zero; origem intocada.
- **Rejeição / fronteiras:** Prazo vencido não decide cobertura; referência ausente, cliente incompatível, retorno ativo, reenvio.
- **Falha / efeitos:** Reverter OS, retrato e vínculo em falha; não duplicar retorno.
- **Testes existentes:** [TrifaseRetornoTest::testNovaOsReutilizaUnidadeSemCopiarLaudoValoresOuAlterarOrigem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L57); [TrifaseRetornoTest::testNovoRetornoMantemOrigemEPrazoMesmoDepoisDeFinalizarAnterior](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L116); [TrifaseRetornoTest::testPrazoExpiradoNaoDefineCoberturaEOrigemComRetornoNaoReabre](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L228); [TrifaseRetornoTest::testFalhaDepoisDeCriarOsEVinculoReverteTudo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L212).
- **Evidência / limite:** Testes versionados; 088/092 não executam retorno. **ND - teste localizado**.
- **Lacuna / reuso:** RET-G01/CORE-J03; AT-R01/03 afetam referência consumida; confirmar premissas.

### AT-T8.2 — Avaliar e registrar custo

**Regras:** RET-008–011. **Implementação:** [Trifase_retorno_model.php L171](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_retorno_model.php#L171); [Trifase_retorno_model.php L203](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_retorno_model.php#L203); [Trifase_retorno_model.php L218](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_retorno_model.php#L218). **Tabelas relacionadas:** `trifase_garantia_eventos`, `trifase_garantia_retornos`, `os`.

- **Invariante / positivo:** Avaliação versionada não executa solução; custo/tempo interno não gera lançamento; correção preserva original.
- **Rejeição / fronteiras:** Versão antiga, zero/zero, limites 999999999c e 100000min, Cancelado, correção repetida.
- **Falha / efeitos:** Sem evento parcial ou cobrança criada por avaliação/custo.
- **Testes existentes:** [TrifaseRetornoTest::testAvaliacaoVersionadaNaoReembolsaENaoAceitaRevisaoConcorrente](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L82); [TrifaseRetornoTest::testCustosDeclaradosIdempotentesECorrecaoPreservaOriginal](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L101); [TrifaseRetornoTest::testDadosInvalidosNaoCriamOuDecidem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseRetornoTest.php#L194).
- **Evidência / limite:** Testes versionados; execução específica ND. **ND - teste localizado**.
- **Lacuna / reuso:** RET-G01/CORE-J03/04/05; reaproveitar testes, não duplicar lógica.

### AT-T8.3 — Trocar unidade

**Regras:** GAR-001–005/010. **Implementação:** [Trifase_garantia_model.php L41](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_garantia_model.php#L41); [Trifase_estoque_model.php L36](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_estoque_model.php#L36). **Tabelas relacionadas:** `trifase_garantia_trocas`, `trifase_garantia_operacoes`, `trifase_equipamentos`, `trifase_estoque_eventos`, `produtos`.

- **Invariante / positivo:** Externa sem baixa; estoque baixa exatamente uma; nova unidade, antiga e histórico preservados.
- **Rejeição / fronteiras:** Última peça/insuficiente, selo duplicado, outra OS aberta, solução já executada.
- **Falha / efeitos:** Rollback de estoque, unidade, operação e vínculo.
- **Testes existentes:** [TrifaseGarantiaOperacoesTest::testTrocaExternaPreservaEntradaPrazoEFinanceiroERetornoDaSubstituta](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L147); [TrifaseGarantiaOperacoesTest::testTrocaEstoqueBaixaUmaUnidadeECapturaCustoSemCobrar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L167); [TrifaseGarantiaOperacoesTest::testTrocaSemEstoqueReverteTudo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L176); [TrifaseGarantiaOperacoesTest::testUnidadeAntigaNaoPodeSerReutilizadaAposTroca](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L241).
- **Evidência / limite:** Testes versionados; 088/092 não provam troca. **ND - teste localizado**.
- **Lacuna / reuso:** RET-G01/EST-G01/CORE-J04; só concorrência permitida por política.

### AT-T8.4 — Reembolsar e corrigir

**Regras:** GAR-006–010; FIN-009. **Implementação:** [Trifase_garantia_model.php L120](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_garantia_model.php#L120); [Trifase_garantia_model.php L175](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_garantia_model.php#L175); [Trifase_financeiro_model.php L576](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L576); [trifase_garantia_helper.php L26](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/trifase_garantia_helper.php#L26). **Tabelas relacionadas:** `trifase_garantia_reembolsos`, `trifase_garantia_operacoes`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_projecoes`, `lancamentos`.

- **Invariante / positivo:** Crédito e dinheiro devolvido distintos; preservar obrigação/eventos originais; despesa e projeção coerentes; correção não transfere dinheiro.
- **Rejeição / fronteiras:** Excesso, total exige recebido líquido, parcial zero, total zero em dinheiro com crédito, futuro, prévia antiga.
- **Falha / efeitos:** Rollback origem e retorno; não gerar despesa isolada ou saldo negativo.
- **Testes existentes:** [TrifaseGarantiaOperacoesTest::testParcialETotalPreservamOriginalECaixaEAbatemSemNovaDivida](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L83); [TrifaseGarantiaOperacoesTest::testFinanceiroMudouRecusaFormularioAntigoSemSaidaDeCaixa](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L196); [TrifaseGarantiaOperacoesTest::testEncerramentoSemDinheiroADevolverCancelaSaldoSemDespesaAtiva](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L215); [TrifaseGarantiaOperacoesTest::testCorrecoesDeParcialETotalRecompoemFinanceiroSemApagarHistorico](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L227).
- **Evidência / limite:** Testes versionados; 085/092 sem reembolso garantia. **ND - teste localizado**.
- **Lacuna / reuso:** RET-G01/FIN-G01/CORE-J04/05; pagamento e correção concorrentes conforme política.

### AT-T8.5 — Novo orçamento de retorno

**Regras:** GAR-011; FIN-003. **Implementação:** [Trifase_garantia_model.php L34](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_garantia_model.php#L34); [Trifase_financeiro_model.php L29](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Trifase_financeiro_model.php#L29). **Tabelas relacionadas:** `trifase_garantia_eventos`, `trifase_orcamento_versoes`, `trifase_financeiro_obrigacoes`, `os`.

- **Invariante / positivo:** Avaliação novo_orcamento precede publicação, decisão vigente e formalização; origem intocada.
- **Rejeição / fronteiras:** Versão sem aprovação, itens alterados, solução anterior, entrega do retorno; origem entregue não equivale a bloqueio do retorno.
- **Falha / efeitos:** Sem obrigação/evento parcial em recusa; manter raiz/prazo.
- **Testes existentes:** [TrifaseGarantiaOperacoesTest::testOrcamentoRequerDecisaoAprovadaEDadosAindaIguais](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/TrifaseGarantiaOperacoesTest.php#L271).
- **Evidência / limite:** QA-014 teste existente, negativos parciais; 098 não é retorno. **ND - teste localizado**.
- **Lacuna / reuso:** CORE-J03/QA-014; melhorar assert específico antes de expandir, consultar histórico.

## Anexos e documentos

Contratos: [ARQUIVOS_ARMAZENAMENTO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ARQUIVOS_ARMAZENAMENTO.md).

```mermaid
flowchart TD
 C21["AT-T9.1 - Cadastrar e anexar"] --> C21I["ARQ-002/003/007/008"]
 C21I --> C21T["ArquivosTest"]
 C21T --> C21E["ACEITE FOCAL: ACH-016 A–E recortes prévios; 066 ACH-034 TXT multipart aceito focal"]
 class C21E aceito
 C22["AT-T9.2 - Ler e conferir identidade"] --> C22I["ARQ-004/009–011"]
 C22I --> C22T["MineAnexosViewTest"]
 C22T --> C22E["PARCIAL / CONDICIONADO: 066 GET TXT focal; arquivo físico pós-restore ND"]
 class C22E parcial
 C23["AT-T9.3 - Excluir com consistência"] --> C23I["ARQ-005"]
 C23I --> C23T["ArquivosTest"]
 C23T --> C23E["PARCIAL / CONDICIONADO: ACH-016 A–E, 066 DELETE TXT; 079 sem patch"]
 class C23E parcial
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T9.1 — Cadastrar e anexar

**Regras:** ARQ-002/003/007/008; ARQ-OS-01–04. **Implementação:** [Os.php L1754](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L1754); [Arquivos.php L68](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Arquivos.php#L68). **Tabelas relacionadas:** `anexos`, `documentos`, `os`.

- **Invariante / positivo:** Arquivo validado e metadado do mesmo recurso; nome aleatório não é hash; miniatura opcional.
- **Rejeição / fronteiras:** Tipo/tamanho/pixels, estado impeditivo, arquivo inválido, falha de INSERT, lote misto.
- **Falha / efeitos:** Compensação explícita quando aplicável; não prometer atomicidade DB/FS.
- **Testes existentes:** [ArquivosTest::testModelNaoReportaSucessoQuandoInsertFalha](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ArquivosTest.php#L54); [ArquivosTest::testFormularioDeEnvioTemMultipartEOErroNoCampoDoArquivo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ArquivosTest.php#L156).
- **Evidência / limite:** ACH-016 A–E recortes prévios; 066 ACH-034 TXT multipart aceito focal. **ACEITE FOCAL**.
- **Lacuna / reuso:** Verde só 066 TXT/guardas; imagem/miniatura/lote ACH-049/falhas residuais; não repetir TXT.

### AT-T9.2 — Ler e conferir identidade

**Regras:** ARQ-004/009–011; ARQ-OS-01/03/05. **Implementação:** [Arquivos.php L245](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Arquivos.php#L245); [Os_model.php L706](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Os_model.php#L706). **Tabelas relacionadas:** `anexos`, `documentos`, `os`.

- **Invariante / positivo:** Resolver metadado para arquivo correspondente; original íntegro; miniatura ausente não implica ausência do original.
- **Rejeição / fronteiras:** Arquivo/miniatura ausente, metadado incoerente, vizinho preservado.
- **Falha / efeitos:** Erro controlado sem substituir bytes ou alterar vínculo.
- **Testes existentes:** [MineAnexosViewTest::testImagemSemMiniaturaAbrePreviaComDownloadSeparado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MineAnexosViewTest.php#L143); [MineAnexosViewTest::testImagemAbrePreviaComDownloadSeparado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MineAnexosViewTest.php#L178); [MineAnexosViewTest::testVideoAbrePlayerComDownloadSeparado](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MineAnexosViewTest.php#L108).
- **Evidência / limite:** 066 GET TXT focal; arquivo físico pós-restore ND. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** ACH-016/034/OPS-G01; autorização e exposição somente pela rota D109.

### AT-T9.3 — Excluir com consistência

**Regras:** ARQ-005; ARQ-OS-04. **Implementação:** [Os.php L1872](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L1872); [Arquivos.php L265](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Arquivos.php#L265). **Tabelas relacionadas:** `anexos`, `documentos`, `os`.

- **Invariante / positivo:** Remover somente recurso pretendido, preservar vizinho e histórico aplicável.
- **Rejeição / fronteiras:** Falha DB/unlink, estado impeditivo, arquivo compartilhado/ausente.
- **Falha / efeitos:** Preservar ou reconciliar bytes e linha; erro explícito, sem limpeza real.
- **Testes existentes:** [ArquivosTest::testControllerSegueOsPadroes](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/ArquivosTest.php#L68).
- **Evidência / limite:** ACH-016 A–E, 066 DELETE TXT; 079 sem patch. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Reutilizar provas; 075/051 migração e 079 residual; matriz ampla ND.

## Backup, recuperação e schema

Contratos: [ADMINISTRACAO_OPERACOES](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/ADMINISTRACAO_OPERACOES.md) · [MIGRACAO_INTEGRIDADE](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/MIGRACAO_INTEGRIDADE.md) · [TESTES_OPERACAO_RECUPERACAO](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia/TESTES_OPERACAO_RECUPERACAO.md).

```mermaid
flowchart TD
 C31["AT-T10.1 - Exportar SQL consistente"] --> C31I["ADM-001/002/004"]
 C31I --> C31T["BackupSqlTest"]
 C31T --> C31E["ACEITE FOCAL: 076 ACH-040 correção focal integrada; 093 ZIP SQL condicionado"]
 class C31E aceito
 C32["AT-T10.2 - Importar em destino independente"] --> C32I["OPS-G01"]
 C32I --> C32T["BackupSqlTest"]
 C32T --> C32E["PARCIAL / CONDICIONADO: 093 PASS condicionado; strict RC1 ERROR1292"]
 class C32E parcial
 C33["AT-T10.3 - Recuperar arquivo e sessão nova"] --> C33I["OPS-G01"]
 C33I --> C33T["MigracaoUploadsTest"]
 C33T --> C33E["ND - teste localizado: 099 em curso; 093 não abriu app nem recuperou arquivo"]
 class C33E nd
 C34["AT-T10.4 - Migrar e aferir schema"] --> C34I["MIG-G01"]
 C34I --> C34T["InstalacaoCompletaTest"]
 C34T --> C34E["PARCIAL / CONDICIONADO: 078-D integrado; ACH-052 focal; 075/051 parcial não publicado"]
 class C34E parcial
 classDef aceito fill:#d8f3dc,stroke:#238636,color:#12351e
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

### AT-T10.1 — Exportar SQL consistente

**Regras:** ADM-001/002/004; OPS-G01; ACH-039/040. **Implementação:** [Mapos.php L450](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Mapos.php#L450); [backup_helper.php L6](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/backup_helper.php#L6); [backup_helper.php L195](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/backup_helper.php#L195); [backup_helper.php L225](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/backup_helper.php#L225). **Tabelas relacionadas:** `os`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_eventos`, `trifase_financeiro_projecoes`, `anexos`, `ci_sessions`, `login_attempts`, `api_refresh_tokens`, `api_rate_limit`, `resets_de_senha`.

- **Invariante / positivo:** ZIP SQL, DDL-only das cinco transitórias; persistentes coerentes; verificar snapshot/motores.
- **Rejeição / fronteiras:** Tabela ausente, DDL omitida, transação prévia, rollback falho, concorrência residual.
- **Falha / efeitos:** Não entregar SQL de sucesso se snapshot/limpeza falha; preservar origem.
- **Testes existentes:** [BackupSqlTest::testSeparaEstruturasSemPedirDadosTemporarios](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/BackupSqlTest.php#L136); [BackupSqlTest::testFalhaSeEstruturaFaltarAntesDeExportar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/BackupSqlTest.php#L162); [BackupSqlTest::testRecusaTabelaPersistenteForaDoInnoDB](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/BackupSqlTest.php#L295); [BackupSqlTest::testRecusaDdlOmitidaDeTabelaPersistente](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/BackupSqlTest.php#L308); [BackupSqlTest::testNaoDevolveSqlQuandoRollbackFalha](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/BackupSqlTest.php#L253).
- **Evidência / limite:** 076 ACH-040 correção focal integrada; 093 ZIP SQL condicionado. **ACEITE FOCAL**.
- **Lacuna / reuso:** Verde só 076 recorte; ACH-039/040 e QA-021; não homologar SQL+storage.

### AT-T10.2 — Importar em destino independente

**Regras:** OPS-G01; OPS-J03; MIG-G01; QA-021/022. **Implementação:** [backup_helper.php L6](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/backup_helper.php#L6). **Tabelas relacionadas:** `os`, `anexos`, `trifase_financeiro_obrigacoes`, `trifase_financeiro_eventos`, `trifase_financeiro_projecoes`.

- **Invariante / positivo:** Destino independente vazio, modo de sessão do produto, vínculos/valores/temporárias conferidos.
- **Rejeição / fronteiras:** Destino errado/não vazio, versão correta com drift, modo estrito padrão falhou no 093.
- **Falha / efeitos:** Bloquear aceitação se import falha; não alterar origem/SQL para obter PASS.
- **Testes existentes:** [BackupSqlTest::testSeparaEstruturasSemPedirDadosTemporarios](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/BackupSqlTest.php#L136); [InstalacaoCompletaTest::testMigracoesPendentesSaoAsMaioresQueAAplicada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/InstalacaoCompletaTest.php#L296); [InstalacaoCompletaTest::testBancoSemTabelaDeMigrationsTemTudoPendente](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/InstalacaoCompletaTest.php#L308).
- **Evidência / limite:** 093 PASS condicionado; strict RC1 ERROR1292. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** Não repetir strict sem mudança; DDL integral/app restaurada ND. Testes listados não são prova de import; 093 é evidência própria.

### AT-T10.3 — Recuperar arquivo e sessão nova

**Regras:** OPS-G01; OPS-J03/04; ARQ-OS-01/03/04; ACH-016/051. **Implementação:** [Os.php L1754](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L1754); [Os.php L1872](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L1872). **Tabelas relacionadas:** `anexos`, `os`, `documentos`.

- **Invariante / positivo:** SQL e storage da mesma janela autorizada; nova sessão e bytes/hash; detectar arquivo ausente.
- **Rejeição / fronteiras:** Cópia incompleta, hash diferente, miniatura conflitante, raiz incorreta, janela sem escritores ND.
- **Falha / efeitos:** Preservar evidência e bloquear; cleanup por identidade conforme 099/A71.
- **Testes existentes:** [MigracaoUploadsTest::testMoveOsArquivosParaOArmazenamentoEGravaCaminhoRelativo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MigracaoUploadsTest.php#L148); [MigracaoUploadsTest::testRegistroSemArquivoNoDiscoNaoImpedeAMigration](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MigracaoUploadsTest.php#L228); [MigracaoUploadsTest::testRollbackDevolveOsArquivosEGravaCaminhoAbsolutoDaPastaDaVersaoAtual](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MigracaoUploadsTest.php#L282).
- **Evidência / limite:** 099 em curso; 093 não abriu app nem recuperou arquivo. **ND - teste localizado**.
- **Lacuna / reuso:** Testes de migration não provam restore integrado; não criar missão paralela; referenciar 099/OPS-J03/04.

### AT-T10.4 — Migrar e aferir schema

**Regras:** MIG-G01; QA-020/022/023; ACH-052. **Implementação:** [20261204010000_trifase_custo_quantidade.php L7](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/database/migrations/20261204010000_trifase_custo_quantidade.php#L7); [20261009020000_fix_decimal_scale_of_prices.php L7](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/database/migrations/20261009020000_fix_decimal_scale_of_prices.php#L7). **Tabelas relacionadas:** `trifase_os_custos`, `produtos`, `servicos`.

- **Invariante / positivo:** Schema efetivo, tipos, índices e versão concordam; preservar dados e IDs; reexecução segura.
- **Rejeição / fronteiras:** Falha DDL/UPDATE/arquivo, versão latest com drift, tipo inesperado, migração incompleta.
- **Falha / efeitos:** Não declarar schema pronto por versão apenas; recuperação coordenada.
- **Testes existentes:** [InstalacaoCompletaTest::testInstaladorExecutaOComandoDeMigrationsEDevolveAFalha](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/InstalacaoCompletaTest.php#L254); [InstalacaoCompletaTest::testMigracoesPendentesSaoAsMaioresQueAAplicada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/InstalacaoCompletaTest.php#L296); [MigracaoUploadsTest::testRodarDeNovoDepoisDeConcluirNaoFazNada](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MigracaoUploadsTest.php#L167); [MigracaoUploadsTest::testArquivoQueNaoSeMoveFazAMigrationFalharMasOsDemaisSeMovem](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/tests/Unit/MigracaoUploadsTest.php#L240).
- **Evidência / limite:** 078-D integrado; ACH-052 focal; 075/051 parcial não publicado. **PARCIAL / CONDICIONADO**.
- **Lacuna / reuso:** MIG-G01; manter DER histórico e delta candidato; schema vivo ND.

## Limite de recuperação (evidências distintas)

```mermaid
flowchart TD
 A["DSH-093 - ZIP SQL"] --> B["Sessão não estrita do produto"]
 B --> C["CONDICIONADO - import RC0"]
 A --> D["Modo estrito padrão"]
 D --> E["FALHA DEMONSTRADA - RC1 / 1292"]
 C --> F["ND no 093 - sessão nova e arquivo físico"]
 F -. prova reservada .-> G["DSH-099 - mandato vigente"]
 class C parcial
 class E falha
 class F,G nd
 classDef parcial fill:#fff0b3,stroke:#a16207,color:#442c00
 classDef falha fill:#fee2e2,stroke:#b91c1c,color:#450a0a
 classDef nd fill:#e5e7eb,stroke:#64748b,color:#1f2937
```

O vermelho vale exclusivamente para a tentativa strict de 093 registrada no recibo, não para o backup inteiro. 099 mantém sua autoridade, isolamento e gates; nenhum comando, teste ou nova missão propostos aqui.
