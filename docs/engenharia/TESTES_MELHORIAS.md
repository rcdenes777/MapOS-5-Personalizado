# QA-PLAN — Melhorias e testes adicionais priorizados

Proposta de engenharia, não autorização de implementação ou execução. Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. [Rastreabilidade existente](TESTES_RASTREABILIDADE.md), [55 achados](ACHADOS_REVISAO.md). Não aumentar contagem por vaidade: primeiro aproveitar a suíte já disponível e fechar riscos. Nenhum caso abaixo foi executado nesta etapa; localizar eventual cobertura equivalente antes de escrever código novo. Uma família pode ser implementada como data provider, propriedade ou cenário compartilhado, não exige um arquivo por linha.

## Estado posterior e reuso (07/12/2026)

Este plano mantém as 55 famílias ACH e 12 transversais originalmente propostas; não representa lista de 67 testes pendentes nem todos executados. Consultar [reconciliação corrente](RECONCILIACAO_100.md), [QA core](TESTES_MODULOS_CRITICOS.md), [QA trace](TESTES_RASTREABILIDADE.md), [QA recuperação](TESTES_OPERACAO_RECUPERACAO.md) e [relatórios](RELATORIOS.md) para os recortes já comprovados e resíduos. Os aceites focais não extinguem famílias inteiras. Selecionar oráculos por risco, configuração e delta do candidato; não repetir matriz para documentar resultados existentes. A [fila de uso próprio](FILA_CORRECOES_MAPOS5.md) orienta a prioridade vigente sem autorização automática de execução. Não expandir 099 ou antecipar 102; preservar testes concorrentes e de escala no inventário para uso comercial/MapOS 7. Nenhuma cobertura, teste ou fechamento novo alegado.

## 1. Prioridades e níveis

P0 = primeira rodada de validação: dinheiro, perda de evidência, autorização e segurança, corrupção de histórico/estoque ou gate que pode dar falso verde. P1 = próxima rodada: consistência comercial/operacional, paridade, exportação e casos de borda. P2 = aprofundamento de usabilidade, desempenho e manutenção após fluxo crítico. Prioridade de teste não é gravidade confirmada do bug. Se a política estiver indefinida, criar primeiro caracterização e abrir decisão explícita, não cristalizar comportamento errado.

U = unitário puro/helper; D = model/controller + DB; M = MySQL real, schema e constraints; H = HTTP real com autenticação; B = navegador real; F = fake externo/contrato; O = operação isolada. Combinar níveis somente onde o risco exige. Cada teste negativo precisa de fixture válida exceto uma condição, razão/código específico e controle positivo; verificar estado completo, não só exceção/status.

## 2. Regressão dos 55 achados — uma família por achado

| ID | Prioridade / nível | Fixture, operação e oráculo |
|---|---|---|
| ACH-001 | P0 U/D/M | Fluxo real de serviço 0,5/1/1,5/2,75, custo conhecido/zero/desconhecido, fração de centavo com política, captura/correção/resumo/cancelamento/reativação; conservar snapshot, não confundir preço. |
| ACH-002 | P0 H/M | Reenvio exato versus chave/payload divergente por canal, guarda HTTP e model separadas; revogação entre resolver e lock, expiração/entrega/titular/versão; nenhuma nova decisão/efeito/dado e política de resposta aprovada. |
| ACH-003 | P0 M/H | Duas conexões rotacionam mesmo refresh; barreira, INSERT false/exceção pós-consumo, revogação concorrente; resposta e sucessor persistido coerentes, reuso conforme janela, nenhuma sessão autorizada após revogação. |
| ACH-004 | P0 H | Cadastro normal/rápido sem senha, controles senha explícita, sem documento e edição sem mudança; primeiro login e política de ativação aprovada; não cristalizar teste legado de documento como senha. |
| ACH-005 | P0 H/M | Comparar editar/desativar grupo superior não admin por operador cPermissao; controles próprio/admin/delegável/sem capacidade, CSRF válido; DB, auditoria, sessão de membro e política explícita, sem perda administrativa. |
| ACH-006 | P0 M | Configuração cSistema sintética on/off e inverso, inclusão/retirada/cancelamento/reabertura/exclusão com razão e saldo; controles fixos, múltiplas linhas, rollback e baixa comprovada. |
| ACH-007 | P0 M/H | Flag on/off, lançamento aberto/baixado e cobrança fake, editar item/desconto/cliente/status isolados; separar histórico e vigente, bloqueio ou retificação auditável, controle no-op. Faturar venda com estoque, cancelar pela ação comercial, excluir receita por dLancamento; comparar reabertura comercial e conferir débito/razão/saldo, vínculos e status. |
| ACH-008 | P0 F/M | Fake de gateway e falha INSERT false/exceção após sucesso, timeout ambíguo, concorrência, pré-existente, OS/venda ID igual; reconciliação antes de retry, identidade remota/local e nenhuma duplicação. |
| ACH-009 | P0 U/F | SDK pinado com transporte fake: payload transaction_amount para 500/1000/1001c e centavo ímpar, authorized versus approved/bolbradesco/erro; verificar alcance e unidade, sem captura real. |
| ACH-010 | P0 F/M | Fake pago e repetido/fora de ordem, lançamento aberto/baixado/ausente, valor divergente, estorno, UPDATE false/no-op; política de conciliação manual/automática e nenhum recebimento duplicado. |
| ACH-011 | P1 U/M | Parcelamento inválido e parcelas zero, soma de centavos, arredondamento e quantidade; rejeição sem linhas parciais, total igual obrigação. |
| ACH-012 | P0 M/H | Duas sessões independentes com mesmo reset e barreira; falha após troca de senha antes de marcar usado, falha da versão, emissão concorrente/invalidação; uma aplicação, senha/versão/consumo coerentes, rollback e identidade por política. |
| ACH-013 | P0 O/H | Sentinela sintética em fila/ZIP antes/depois envio fake, erro, consumo e expiração; acesso/retention/log conforme política; recibo só booleano/hash, nenhum token real. |
| ACH-014 | P0 M/H | MySQL com UNIQUE, barreira de dois workers em linha existente e primeira criação separadas; incremento exato, erro, bloqueio/Retry-After, controle serial e sucesso só zera email; isolamento de escopos. |
| ACH-015 | P0 M/F | Dois workers fake com barreira, inserção durante reserva, erro de marcação, aceitação remota antes de falha final, retry com relógio; estado/tentativa/resultado ambíguo, controle serial.  Exclusão administrativa antes/depois de leitura pelo worker com barreira e fake; falha DELETE isolada, status, date/rotulagem, tentativa de envio e histórico; não prometer cancelamento remoto. |
| ACH-016 | P0 H/O | Documento upload antes de DB e delete DB antes de unlink; anexo ordem inversa; falhas isoladas INSERT/DELETE/unlink/path/thumbnail, hashes, IDs e recuperação, controle positivo/negado. |
| ACH-017 | P0 H/B | Sessões Mine independentes: troca/reset de senha, conta removida, objeto próprio antes/depois, ação que exige senha atual, TTL e logout; política de revogação e sessão atual. Não confundir portal público assinado. |
| ACH-018 | P1 M/H | Duas atualizações configurações com falha no meio; conjunto atômico ou erro parcial explícito, sem valores híbridos silenciosos. |
| ACH-019 | P1 M | Receita 100 desconto20, rápido/custom mesma janela e fixture, incluir data/pagamento/tipo; total líquido equivalente quando mesma métrica, explicitar diferenças. |
| ACH-020 | P1 M | Duas linhas SKU idênticas comercialmente com PKs distintas, 1×100 cada; relatório 200, controles com uma linha e produtos distintos. |
| ACH-021 | P1 H | Exportar XLSX financeiro rápido/custom, ler workbook com parser independente; cabeçalhos E/F correspondem a tipo/valor e tipo de célula; não testar apenas download. |
| ACH-022 | P1 M/H | SKU bruto200 líquido180; definir métrica rotulada e testar descontos por item/global, sem confundir bruto/líquido. |
| ACH-023 | P0 H | Perfis rOs+rVenda sem vLancamento e com, cada r isolada e controle completo; SKU/OS rápido/custom, PDF/XLSX e origem, política de projeção por preço/custo, ausência de dados na negativa. |
| ACH-024 | P0 H/B | Mesmo catálogo/termo em rápida/completa/listagem, vProduto/vServico sem/com vLancamento, sem grupo, HTML/JSON/estoque/preço, política por campo e nenhum custo exposto. |
| ACH-025 | P1 H | Operador sem módulos, só estoque, completo; contagens e lista baixo estoque conforme política explícita, não acopladas a vOs sem razão. |
| ACH-026 | P1 M/H | Serviço legado preço/quantidade zero ou null e catálogo alterado, descontos; agenda/lista/relatório/API/detalhe devem usar métrica definida, sem reprecificar snapshot. |
| ACH-027 | P0 H/U | Venda e OS coincidentes com valores distintos, OS própria/alheia e ausente, desconto/zero/sem chave, venda alheia negada; decodificar QR offline por domínio, sem pagamento. |
| ACH-028 | P1 M/H | Técnico ativo zero OS, inativo com menos histórico, ativo ocupado; atribuição elegível e desempate, erro controlado se nenhum elegível. |
| ACH-029 | P1 M/H | CPF válido→CNPJ válido e inverso por web/API, manter demais campos; classificação consistente; rejeição inválida sem mutação. |
| ACH-030 | P0 H | Expiração natural/edição administrativa isoladas, web/access antes/depois e refresh em último lugar ou sessão independente; controles token expirado, conta desativada e data nula, sem alterar versão inadvertidamente.  Variar exigir_2fa em grupo ativo após emissão, operador sem fator, novo login vs access/refresh; grupo inativo em caso separado, endpoint só logged_user vs capacidade, controle de ativação e fator válido. |
| ACH-031 | P0 M/H | OS legada faturada sem históricos impeditivos, lançamento e control_editos off, PUT válido preserva status; comparar web/itens, controles aberto e flags/histórico bloqueadores; conferir faturado/vínculo/estado. |
| ACH-032 | P0 M/H | Produto/serviço sem versão impeditiva, aumento/redução abaixo/igual/acima do líquido antigo e no-op com descontos individual/geral; comparar bruto/líquido/tipo, negar versão negociada e controlar sem desconto. |
| ACH-033 | P0 M/H | Duas OS/conexões, barreira entre INSERT e lastRow, isolamento e primeira leitura/commit observados; serviço/anotação com resposta da própria PK/conteúdo, controle serial e produto insert_id. |
| ACH-034 | P0 H/O | OS cancelada/aberta/faturada técnica por política, flags e vínculo próprios/alheios, anexo publicado e privado, hashes/DB antes/depois; separar guarda de estado de falha de disco. |
| ACH-035 | P1 U/M/H | Preço/estoque zero, negativo, decimal, inválido, limites; validação POST/PUT/web, schema strict, histórico de estoque e campo ignorado explicitamente. |
| ACH-036 | P1 H | POST serviço nome/descrição comum/vazia, duplicados e concorrência; 201 retorna a PK inserida, não busca literal nem null. |
| ACH-037 | P0 H | POST operador autorizado com grupo delegável, senha 7/8 caracteres e vazia isoladas, comparar web/PUT; assert ausência de registro em rejeição e hash no controle; sem dados reais. |
| ACH-038 | P0 M/H | Model false/exceção e MySQL com revisão legada de orçamento FK RESTRICT, sem quatro referências verificadas; códigos 2FA, usuário, auditoria/resposta e transação; controle sem dependência e referência protegida. |
| ACH-039 | P0 M/H/O | ZIP real exclui DDL de temporários, importar DB vazio, preparado com temporários vazios e preparado com sentinelas antigas; schema/readiness/login/API, ausência ou invalidação efetiva conforme política, nenhum token real. |
| ACH-040 | P0 M/O | Backup durante confirmação atômica em tabelas relacionadas, barreira observável, restauro e invariantes de obrigação/eventos/projeções/saldo; controle sem concorrência; provar sobreposição/isolamento e testar SHOW CREATE false isolado, manifesto completo. |
| ACH-041 | P1 M | osRapid/osCustom/skuCustom na mesma conexão antes/depois de mutação sintética, totais e população atualizados; controle em conexão nova e filtros distintos. |
| ACH-042 | P0 H | Ficha cliente e abas via HTTP direto, vCliente só e vOs/vVenda/vLancamento isoladas, completo/sem vCliente; contagens, conteúdo, total, ação/paginação e API separadas conforme política. |
| ACH-043 | P1 H/B | Navegar cancelamento→entrega com flags piloto/entrega e capacidade registrarEntrega isoladas; destino, mensagem, formulário, 404/403 aplicável, controle positivo e histórico/financeiro preservados. |
| ACH-044 | P0 H/B/F | Sentinelas interna/pública gravadas por técnico autorizado, cliente próprio/alheio; detalhe/impressão/JSON/link/WhatsApp/email fake separadamente, política explícita e artefato real; não confundir sanitização com autorização. |
| ACH-045 | P0 H/O | Compose em bind descartável, comprovar configuração carregada e precedência, GET/HEAD sentinelas privadas e controle asset/bootstrap, estático versus emitido; camada proxy separada, sem segredos reais. |
| ACH-046 | P0 M/H | OS web/API e venda web: duas cobranças fake cancelada/ativa, inverter ordem e registrar status/affected_rows; controles única ativa/cancelada, duas canceladas/nenhuma, histórico e concorrência de criação; preservar conjunto e efeitos locais, sem gateway real. |
| ACH-047 | P1 H/M | PUT cliente/produto/serviço inexistente, existente alterado e no-op, payload válido, flags/permissões; status/result e persistência. |
| ACH-048 | P1 H/U | POST operador válido, add=false controlado, envelope/status de falha, sem novo registro, controle positivo; separar exceção e validação. |
| ACH-049 | P1 H/O | Upload múltiplo válido/inválido em ambas ordens, dois válidos, falha resize/DB e reenvio; conferir IDs, arquivos/miniaturas/metadados, contrato de lote e controle único. |
| ACH-050 | P0 M/H | OS faturada legada sem históricos/cobrança impeditiva, lançamento baixado por ID/descrição, alternativas e colisões abertas/baixadas; comparar web/API, FK e rollback, identidade/estoque/arquivo/auditoria. Venda faturada recebida, dVenda e flag off/on; financeiro nativo dLancamento, vinculado/avulso, aberto/baixado e projeção gerida (409); preservar baixa conforme política, histórico e estado; controles positivos legítimos e falha SQL. |
| ACH-051 | P0 M/O | Upgrade e rollback com anexo/documento sintéticos: conflito só da miniatura, UPDATE false/exceção após mover, origem ausente e destino não comprovado, falha isolada down e unlink, runner adjacente versus latest (não executar em produção); verificar versão, PK, caminhos, hashes, ausência de substituição, reexecução e relato. Reusar MigracaoUploadsTest; ver [contrato](MIGRACAO_INTEGRIDADE.md). |
| ACH-052 | P0 M/O | Runner real com db_debug=false e falha isolada CREATE UNIQUE INDEX/ALTER DECIMAL; versão não pode mascarar drift, validar unicidade/ordem/escala/nulabilidade, diagnóstico e retomada; controles índice equivalente/já presente, nome igual mas definição errada, coluna 2FA não conferida e upgrade normal; ler versão e schema, limites monetários e SQL_MODE. |
| ACH-053 | P0 F/H | Efí boleto/link e MercadoPago boleto com fake em dois ambientes, OS/venda; callback aprovado ou ausência deliberada com consulta, erro configuração, autenticação/replay/conciliação; não acessar destinos literais. |
| ACH-054 | P0 M/H | OS sintética elegível com devido 8000c/desconto 3000c, schema incompleto e version latest; comparar íntegro, ausência de obrigação, migrations pendentes e falha SQL, acerto zero como controle; confirmar só com recebível/saldo coerentes, preservar estado/histórico na negativa. |
| ACH-055 | P0 H/M | Desafio web de 2FA emitido após senha correta, troca autorizada de senha em contexto separado, versão confirmada e fator atual fresco; recusar desafio antigo sem criar sessão nem consumir fator; controle sem mudança e novo login com senha nova; separar conta inativa/expirada, grupo, identidade e fator redefinido, janela concorrente. |

## 3. Testes transversais adicionais (não depender de haver ACH)

| Família | Prioridade / nível | Oráculo e escopo |
|---|---|---|
| ORC-G01 | P0 H/M/B | Publicar→negociar→responder→retirar/regularizar; dois clientes, canais público/agregado/autenticado/interno; token/versão/ator, replay, edição concorrente, aceite de conteúdo exato, mensagem enviada ≠ entregue, documento e hash preservados. Reusar lab e matriz existente. |
| CAN-G01 | P0 M/H/B | Solicitar→conferir peças/serviços→acerto→confirmar, interrupção e retirada da solicitação; disputa com finalizar/faturar; razão, obrigação, entrega, status e auditoria consistentes; sem dupla devolução. |
| FIN-G01 | P0 M/F/H | Formalizar, pagar parcial, quitar, estornar, creditar/devolver, retificar e conciliar legado; cada etapa soma inteira em centavos, histórico imutável, rollback, relatórios e portal coerentes. |
| EST-G01 | P0 M/H | Dois atendimentos e venda disputam estoque insuficiente, mesma chave e payload divergente, ajuste de inventário e mudança de custo; saldo inicial + movimentos = saldo final, nunca estoque negativo sem política explícita. |
| AUTH-G01 | P0 H/M | Matriz 223 regras/35 aliases inventariados (validar dispatch), autenticação ausente/errada, papel permitido/negado, recurso alheio, CSRF, verbo alternativo, _remap, privilégio alterado, último admin e 2FA. Negativa não altera DB nem vaza campos. |
| POR-G01 | P0 H/B | Links individual/agregado/cliente autenticado, renovação/revogação/expiração, cookie e fragmento, duas sessões independentes, Range/media/privado, proxy e logs, no-referrer, cliente sem JS e browser móvel. Reusar scripts de transporte. |
| RET-G01 | P0 M/H | Retorno de garantia, decisão vs execução separada, prazo origem, reembolso/troca concorrentes, identidade da unidade e cadeia original; evento único e valores/estoque coerentes. |
| MIG-G01 | P0 M/O | Instalação limpa e upgrade de versão representativa em MySQL com FKs ON; comparar tabelas/colunas/índices/FKs/constraints ao snapshot esperado, migrations interrompidas e repetidas, 503 de schema, sem inventar paridade de dados. |
| OPS-G01 | P0 O | Backup SQL + storage, restaurar em ambiente novo e verificar checksum/arquivos, login, jornada mínima e consistência de vínculos; RPO/RTO medidos, metas a aprovar. Sem credenciais reais. |
| UI-G01 | P1 B | Perfis técnico/balcão/financeiro/cliente, desktop e 390px, teclado/foco/leitores quando possível, mensagens, listas/agenda, anexos, duplo clique e falha de rede. Screenshot é evidência visual, não oráculo de dinheiro. |
| REL-G01 | P1 M/H | Uma mesma fixture com descontos e recebimentos alimenta tela, PDF/XLSX, resumo e API; usar parser independente, datas/fronteiras e campos protegidos. |
| PERF-G01 | P2 M/H | Volume sintético pequeno e ampliado, paginação, buscas, filas e relatório; p50/p95, queries, memória e tamanho de resposta; estabelecer baseline antes de metas de SLA. |

## 4. Melhorias na infraestrutura de teste e gates

- **QA-001:** ativar npm run test:js em job separado após npm ci. Não aceitar build como teste JS.
- **QA-002:** adicionar gates MySQL e HTTP/e2e nos PRs que alteram domínio/segurança; suíte completa no release e execução agendada conforme custo. Reusar harness orçamento e lab já existentes, não criar subsistema paralelo. Confirmar imagens/versões pinadas e runner disponível; se não houver, BLOCKED e release não homologado.
- **QA-003:** financeiro MySQL requer guardas CLI/DB/ambiente descartável e novo recorte com FKs ON. Manter fixture parcial só quando propósito isolado for declarado; usar schema derivado de migrations para testes de integridade, sem dump de dados reais.
- **QA-004:** generalizar barreira observável de lock do harness orçamento para os demais domínios, IDs de conexão, timeout e coleta de estado; corrida sem sobreposição comprovada continua teste de resultado, não prova de concorrência.
- **QA-005:** priorizar substituir falso conforto de asserts textuais por oráculos comportamentais complementares. Para autorização, testar sucesso autorizado e negação com apenas uma condição inválida; assert código/razão e estado. Para cálculos, comparar resultado independente em centavos, não chamar a mesma função do SUT como expectativa.
- **QA-006:** isolar relógio, flags e dados; restaurar env em finally, não depender de ordem de execução. Rodar flags off/on e combinações de histórico por risco; usar data providers sem explosão cartesiana. Rodar subset com seed/ordem alternativa.
- **QA-007 proposto:** testes de mutação focais, sem introduzir framework obrigatório: em checkout descartável, retirar guardas ou trocar operação aritmética para provar que os testes relevantes falham; descartar mutante e confirmar baseline. Uma mutação por vez, nunca publicar código mutante em produção.
- **QA-008 proposto:** recibos de execução com SHA código, lockfiles, engine/versão, schema, flags sanitizadas, comando, exit code, casos/asserts, PASS/FAIL/SKIP/BLOCKED, tempo, hashes e cleanup. Falta de caso esperado, placeholder, skip crítico ou runner abortado não é PASS. Usar runner orçamento L64 como exemplo de verificação conjunta de código e resumo.

## 5. Refinamento dos oráculos críticos

[QA-TRACE-CORE](TESTES_MODULOS_CRITICOS.md) detalha QA-009–014 e cinco jornadas integradas CORE-J01–05, refinamentos das famílias já propostas. Não somar esses refinamentos às famílias da matriz como casos independentes. Priorizar negativas isoladas, motivo específico e snapshots de todos os recursos envolvidos antes de ampliar a suíte.

[QA-TRACE-SEC](TESTES_SEGURANCA_PORTAL.md) detalha QA-015–019 e quatro refinamentos SEC-J01–04. Atualizar contrato de teste de mídia agregado e preflight descartável antes de rodar E2E; não atribuir PASS ao portal atual com roteiro antigo.

[QA-TRACE-OPS](TESTES_OPERACAO_RECUPERACAO.md) detalha QA-020–024 e cinco ensaios OPS-J01–05, refinamentos de MIG-G01 e OPS-G01. ACH-039/040 acrescentam duas famílias de regressão específicas; não executar restore fora de ambiente descartável.

[QA-TRACE-UI](TESTES_RELATORIOS_INTERFACE.md) detalha QA-025–030 e cinco refinamentos de REL-G01/UI-G01/PERF-G01, além da nova família ACH-041. Não alegar responsividade/acessibilidade por classes CSS ou correção do arquivo por download bem-sucedido; validar DOM e artefatos reais.

[RNF-01](REQUISITOS_NAO_FUNCIONAIS.md) propõe critérios mensuráveis sem aprovar metas. QA-031 em [operação](TESTES_OPERACAO_RECUPERACAO.md) complementa ACH-045; conferir webserver realmente carregado.

## 6. Sequência de trabalho recomendada

1. Sem alterar aplicação: auditar inventário por requisito; rodar suítes existentes em lab autorizado e pinado; capturar baseline real e motivos de falha.
2. Melhorar gates QA-001–006 e segurança dos harnesses antes de novos testes destrutivos; revisão independente de oráculos P0.
3. Reproduzir famílias P0 dos ACH, com testes inicialmente falhando quando defeito confirmado; registrar divergência de política sem escolher regra material sozinho. Não corrigir produção por esta documentação.
4. Rodar jornadas cruzadas P0 e cobertura de migração/restore; depois P1 e P2. Paralelizar somente laboratórios isolados que não compartilham banco/portas/fixtures.
5. Se correção autorizada posteriormente, reproduzir red→green e regressão adjacente, revisar diff e emitir aceite no nível comprovado. Não exigir teste que valida implementação privada em vez de comportamento estável.
6. Transferir invariantes e cenários aprovados para MapOS 7; não copiar mecanicamente os 118 arquivos nem fazer a nova arquitetura reproduzir bugs legados. Casos de caracterização de divergência não são requisitos a preservar.

Critério de saída proposto: cada requisito crítico possui ao menos oráculo positivo, negativo e de persistência/efeitos laterais no nível pertinente; toda regressão P0 reproduzida tem decisão, teste e evidência do resultado; skip/blocked crítico é explícito e impede homologação correspondente. Nenhum número mágico de testes substitui essa condição. Esta matriz tem 55 famílias ACH + 12 transversais propostas, não 67 testes implementados.

### SEM-REV S05 — critério de execução futura
55 ACH (38 P0/17 P1) + 12 famílias transversais = 67 famílias propostas; não são 67 testes executados. 29 observações QA distintas (QA-007/008 são propostas, não observações confirmadas). P0/P1 expressam prioridade de validação, não gravidade comprovada. Manter teste negativo com fixture positiva demonstrada, uma condição alterada, mensagem/estado/efeitos colaterais e controle de outra entidade. Teste de texto/estrutura não substitui comportamento. Não iniciar execução de risco em produção; T3/T4/T5 requerem isolamento e revisão independente dos oráculos. Gate futuro: recibo de baseline, casos, skip justificado, artefatos e cobertura dos riscos, sem transformar contagem em meta.

### Nota 074 — ACH-026/032/020

- ACH-026: foco 59/59; lab `zyPKAafySgto` RC0/mismatches=[]; suíte 2411 com 8 erros/4 falhas/1 skip preexistentes; JUnit final ND.
- ACH-032: HTTP500 produção-like JSON; v4 opcional com suíte 2411 sem regressões novas; concorrência/posicionamento pós-cleanup ND.
- ACH-020: PDF rapid/custom com checker posicional (10 campos, multiset, 12 negativos) PASS; parser de uma página; outros formatos ND.
