# DOC-AUD — Auditoria interna de consistência e preparação da revisão independente

**Checkpoint auditado:** 7478639bf708426933216b625ade617fb9d48587; baseline de código d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Branch docs/engenharia-map-os-v5. Autor da documentação realiza autoauditoria, não revisão independente. Nenhuma execução funcional, despacho ao Hermes, alteração de código, produção ou MapOS 7. Documento registra evidência do checkpoint anterior; métricas pós-commit devem ser recalculadas, não substituir retrospectivamente esta referência.

## 1. Resultado reproduzível da conferência estrutural

Método: árvore Git recursiva não truncada; ler conteúdo dos 55 blobs em cinco lotes de 11; contabilizar linhas separadas por LF, incluindo vazias internas e excluindo elemento vazio após LF terminal; extrair destinos relativos de links Markdown simples, resolver a partir da pasta de cada documento, retirar fragmento e verificar presença na árvore. Contagem de ocorrências, não destinos únicos. Não resolve URLs externas, âncoras, diagramas, links em sintaxes não contempladas nem veracidade semântica de cada referência. A primeira tentativa de lote excedeu limite de chamadas do conector; a conferência foi refeita em cinco lotes completos.

| Lote (ordem da árvore filtrada) | Arquivos | Linhas | Ocorrências de caminhos relativos | Inexistentes |
|---|---:|---:|---:|---:|
| 01–11 | 11 | 1176 | 436 | 0 |
| 12–22 | 11 | 1456 | 147 | 0 |
| 23–33 | 11 | 1171 | 640 | 0 |
| 34–44 | 11 | 961 | 416 | 0 |
| 45–55 | 11 | 4385 | 293 | 0 |
| Total | 55 | 9149 | 1932 | 0 |

A estimativa anterior de 9157 linhas era contagem acumulada; a leitura direta encontra 9149 (-8), sem evidência de perda documental. Adotar contagem direta neste checkpoint e delta Git para a revisão imediata. Não usar linhas como medida de qualidade ou de completude.

| Controle cruzado | Resultado |
|---|---|
| [Registro de achados](ACHADOS_REVISAO.md) / [fila](FILA_CORRECOES_MAPOS5.md) / [plano](TESTES_MELHORIAS.md) | 45 IDs ACH presentes nas três fontes, títulos iguais entre registro e fila, prioridades P0/P1 iguais entre fila e plano: 31 P0, 14 P1. Todos ABERTOS. |
| Famílias transversais | 12 IDs distintos: 9 P0, 2 P1, 1 P2; total 57 famílias propostas com ACH, não testes implementados. |
| Lacunas QA | 29 IDs distintos: QA-001–006 e QA-009–031. QA-007/008 são propostas de infraestrutura, não observações adicionais. |
| [Manual UI-01](MANUAL_OPERACIONAL_UI.md), [UI-02](MANUAL_OPERACOES_ESPECIALIZADAS.md), [UI-03](MANUAL_ESTOQUE_ADMIN_CLIENTE.md) | UI-001–073, 73 IDs distintos sem lacunas, entradas/ações e não número de telas ou cobertura de execução. |
| Semântica | [Dicionário](banco/SEMANTICA.md) declara 503/574; residual aritmético de 71 campos (11 anteriores + 60 legados) e 49 completas + 10 parciais + 4 não consolidadas =63 tabelas; não revalidada individualmente a interpretação dos 503 campos. |
| Rastreabilidade | 22 vínculos gerais declarados, 41 core, 30 segurança/portal, 18 operação, 28 relatórios/UI. Sobreposição possível; não somar como requisitos distintos nem calcular cobertura percentual de testes. QA-031 é observação adicional de infraestrutura. |

## 2. Correções documentais e verificações focais

| ID | Divergência / confirmação | Tratamento |
|---|---|---|
| AUD-01 | Introdução de API_CLIENTES_CONTRATOS dizia cinco handlers protegidos; [inventário API](API_V1.md) lista quatro em ClientOs, um em ClientCompras, um em ClientCobrancas. | Ajustar para seis; não alterar total 47. |
| AUD-02 | [Api_model::searchUsuario L31–45](../../application/models/Api_model.php#L31-L45) filtra situação e nome, limita 5, label nome+telefone; não filtra expiração/grupo nem ordena explicitamente. [UsuariosController L28–73](../../application/controllers/api/v1/UsuariosController.php#L28-L73) chama busca e responde 200. | Precisar USR-API-01; não inferir violação de política pela busca isolada. |
| AUD-03 | [Mapos_model L88–112](../../application/models/Mapos_model.php#L88-L112) realmente calcula expiração na sessão web; [Os_model L523–557](../../application/models/Os_model.php#L523-L557) diferencia editabilidade técnica/legada. | Referências ACH-030/034 conferidas, não alterar conclusões condicionais. |
| AUD-04 | [ApiOsSegurancaTest L232–261](../../tests/Unit/ApiOsSegurancaTest.php#L232-L261) confirma negativas de item/anotação alheia e controle positivo próprio. | Linha focal mantida; não elevar a HTTP real. |
| AUD-05 | [Os_model L253–265](../../application/models/Os_model.php#L253-L265) seleciona colunas status duplicadas, LIMIT 1 sem ordenação; [OsController L539–565](../../application/controllers/api/v1/OsController.php#L539-L565) consulta OS novamente para estoque. | Precisar AOS-05 e registrar residual da cardinalidade/precedência; não promover a novo ACH sem verificar schema e driver. |
| AUD-06 | Contagens antigas em TESTES_RASTREABILIDADE e TESTES_SEGURANCA_PORTAL; typo privilégios no ACH-037. | Atualizar total atual/referenciar plano, corrigir grafia. |
| AUD-07 | Ausência de manifesto de auditoria e limites explícitos das contagens. | Este documento e índice/fila de validação atualizados. |

## 3. Pacotes de revisão independente (proposta, não despacho)

A revisão precisa comparar os documentos com a fonte pinada sem aceitar a redação do autor como oráculo. Separar revisão de documentação, reprodução de achados e implementação de correções. Revisão proporcional ao risco, sem reescrever material correto para produzir volume. Não requisitar acesso a dados reais.

| Pacote | Entrega / critério |
|---|---|
| REV-01 — banco | Verificar 71 campos residuais com checkout integral e busca dinâmica, relações lógicas, readers/writers, inventário físico e DER; distinguir desconhecido, legado preservado, dependência ativa. Nenhuma remoção. |
| REV-02 — domínio | Conferir invariantes de OS, orçamento, cancelamento, financeiro, estoque e garantia, estados, transações, rollback, concorrência, replay; amostra adversarial priorizada P0 e controles positivos. |
| REV-03 — segurança | Mapear todas as fronteiras e projeções web/API/cliente, sessões, mídia e servidor; ACH-042/044/045 prioritários; sem dados/segredos reais. |
| REV-04 — contratos e UI | Revisar 47 handlers e 35 aliases, rotas e permissão/verbos, payloads/respostas e consumidores, 73 entradas UI; capturas sintéticas desktop/mobile e mensagens reais quando lab autorizado. |
| REV-05 — operação | Configuração carregada, lockfiles, fresh/upgrade, backup e restore, cron nativo, anexos e storage, isolamento/limpeza; reproduzir somente em ambiente descartável previamente aprovado. |
| REV-06 — QA | Revisar oráculos, mapear lacunas a testes, distinguir sentinelas estáticas de casos executados, atestar fixtures e níveis, não multiplicar casos por quantidade; validar 45 ACH e 29 QA por evidência. |
| REV-07 — consolidação | Confrontar divergências, registrar decisões necessárias, ADRs históricos comprovados ou desconhecidos, transferir candidatos para MapOS 7 só por decisão própria. Atualizar índice e status sem esconder resíduos. |

Recibo mínimo por pacote: SHA de base/revisado, escopo lido e não lido, requisitos/IDs examinados, lista de divergências com evidência de fonte e severidade, alterações documentais propostas, oráculo e resultado se execução autorizada, pendências, decisão recomendada. Revisão independente não equivale a aprovação operacional. O protocolo de [validação](VALIDACAO_PENDENTE.md) prevalece.

## 4. Gate de encerramento

- Estrutura e consistência editorial: conferência executada no checkpoint acima; validar novamente após mudanças.
- Semântica e requisitos: não encerrados; revisar todos os resíduos e contradições materiais, registrar política não definida.
- Contratos HTTP/OpenAPI, UI e mensagens: não homologados; inventário e recortes estáticos não substituem execução.
- Testes e operação: nenhum novo PASS funcional nesta auditoria; laboratório com preflight e dados sintéticos, evidências separadas.
- Decisões do MapOS 7: [14 candidatos](DECISOES_ARQUITETURA_MAPOS7.md) e [metas RNF](REQUISITOS_NAO_FUNCIONAIS.md) não são arquitetura aprovada; revisão histórica residual.
- Correções MapOS 5: 45 achados ABERTOS; fila preservada, sem patch/deploy.

Não declarar 100% de documentação por tamanho ou ausência de caminhos quebrados. Encerramento exige critérios da fila satisfeitos ou resíduos explicitamente aceitos com impacto e responsável. Próximo recorte recomendado: fechar lacunas semânticas possíveis por fonte e aprofundar contratos de saída e mensagens, antes de solicitar revisão independente/execução autorizada.

## Complemento posterior — verificação QA-012 e contratos de saída

A revisão de [Trifase_estoque_model L36–46](../../application/models/Trifase_estoque_model.php#L36-L46) e [TrifaseEstoqueTest L129–141](../../tests/Unit/TrifaseEstoqueTest.php#L129-L141) corrige a interpretação de QA-012: origem vazia é válida, motivo Futura não é vazio. A negativa de data futura permanece válida; falta o caso sem motivo prometido pelo nome. Corrigido em [core](TESTES_MODULOS_CRITICOS.md); sem apagar observação válida nem aumentar contagem QA. [API-OUT-01](API_SAIDAS_MENSAGENS.md) amplia contratos e ACH-046; métricas acima permanecem históricas do checkpoint auditado.

## 5. Segunda autoauditoria — checkpoint 799871aed22d04f56fecb857952d9c5bcd353cf6

Baseline de código inalterado. Árvore recursiva Git não truncada; 61 arquivos sob docs/engenharia lidos em cinco lotes de dez e um de onze. Mesmo critério de contagem LF, links Markdown simples relativos resolvidos contra árvore e fragmento retirado. Não validar por extensão a âncora, linha citada, URL externa, semântica de referência ou Mermaid. Auditoria do próprio autor, sem revisão independente ou execução.

| Lote | Arquivos | Linhas | Ocorrências de caminhos relativos | Inexistentes |
|---|---:|---:|---:|---:|
| 01–10 | 10 | 1156 | 526 | 0 |
| 11–20 | 10 | 1437 | 141 | 0 |
| 21–30 | 10 | 994 | 476 | 0 |
| 31–40 | 10 | 909 | 340 | 0 |
| 41–50 | 10 | 801 | 366 | 0 |
| 51–61 | 11 | 4429 | 323 | 0 |
| Total | 61 | 9726 | 2172 | 0 |

| Controle | Resultado no checkpoint |
|---|---|
| ACH-001–053 | 53 IDs únicos nas três fontes, nenhum faltante; títulos registro/fila iguais, prioridades fila/plano iguais; 36 P0 e 17 P1; ABERTO. |
| Pacotes REC-01–06 | 4 / 12 / 16 / 4 / 10 / 7, total 53. |
| QA-PLAN | 53 regressões + 12 transversais (9 P0, 2 P1, 1 P2), total 65; não casos executados. |
| QA | 29 observações QA-001–006 e QA-009–031; QA-007/008 propostas, não somar. |
| Manual | UI-001–073, 7 + 33 + 33 linhas de ação únicas; não 73 telas homologadas. |
| API | Os três recortes declaram 6 + 25 + 16 = 47 handlers; 35 aliases catalogados; não verificação de todas as rotas, tipos ou branches. |
| Transferência | 14 candidatos A7-01–14 e seis gates T7-G01–06 presentes. |
| Banco | 63 tabelas, 574 campos físicos, 75 FKs; 503/574 semânticos declarados, 71 residuais (60 + 11). Rastreio nominal de 70 migrations: 59 nomes esperados vs 63 observados. Sem nova extração ou revalidação campo a campo. |

Correções editoriais desta rodada: índice QA-ACH ainda dizia 49; QA-TRACE dizia 45; QA-PLAN usava contagens 49/61 no encerramento e 61 em refinamento. Remover contagem redundante onde apropriado e atualizar índice. Linhas ACH do plano estavam separadas por linhas em branco após inserções sucessivas, interrompendo tabela Markdown; consolidar uma tabela de 53 linhas sem alterar oráculos ou prioridade. Preservar números históricos nas seções anteriores deste arquivo. Não gerar achado de produto para defeito editorial.

## 6. Fechamento por evidência, não por percentual

| Gate | Evidência já existente | Residual / responsável proposto | Estado |
|---|---|---|---|
| DOC-G01 — estrutura | 61/61 arquivos, referências relativas e IDs coerentes no checkpoint | Autor: revalidar delta e links alterados; revisar fragmentos/renderização em ferramenta apropriada | CONFERIDO NO RECORTE |
| DOC-G02 — semântica | Dicionário físico completo, 503 campos V-SRC | Revisor: checkout integral, consumidores e 71 campos, relações lógicas; não inventar finalidade; decisão de preservar legado se evidência insuficiente | ABERTO |
| DOC-G03 — contratos e regras | 47 handlers com recortes, 73 ações UI, módulos e 14 ADR candidatos | Revisor: invariantes, projeções, autorização e rastreabilidade por requisito, tipos/dispatch; decidir divergências de política | ABERTO |
| DOC-G04 — ambiente | Plano 65 famílias, 29 lacunas QA, oráculos de instalação/restore, UI e API | Executor/revisor após autorização: MySQL/HTTP/browser descartáveis, fake externo, evidência por SHA; não assumir execução pelo inventário | ABERTO |
| DOC-G05 — revisão e disposição | Fila COR-5 e TRANS-01, escopo de revisão REV-01–07 | Supervisor: revisão independente, reconciliar divergências e aceitar explicitamente resíduos, preservar achados abertos; sem patch/deploy | ABERTO |

Não transformar gate editorial em homologação do produto. A correção de MapOS 5 constitui fase distinta; documentação pode ser entregue com resíduos explicitamente aceitos sem exigir que cada defeito legado já esteja corrigido. O gate de migração/produção continua separado. O supervisor deve decidir escopo e autorizar eventual despacho; esta publicação não aciona Hermes. Próximo passo: concentrar revisão nos riscos P0, verificar rastreabilidade e estruturar evidências de revisão sem repetir o inventário de caminhos.

## Complemento — revisão adversarial P0

[REV-P0](REVISAO_ADVERSARIAL_P0.md): 4/36 P0 revisados no REC-01, nenhum fechado, prioridade mantida sob condições; 32 pendentes. O recorte encontrou limite de restauração sobre temporários já existentes, omissão de DDL no backup e incompatibilidade de replay por downgrade do guia histórico com migrations posteriores. Não é revisão independente; DOC-G02–05 permanecem abertos.

REV-P0 REC-02 A: seis revisados adicionais (003/004/005/012/013/014), 10/36 acumulados; contraprovas e oráculos refinados, sem reclassificação. Correção editorial de ordem das escritas de ACH-012. Sem execução ou revisão independente.

REV-P0 REC-02 B: 16/36 acumulados; seis adicionais mantidos com contraprovas, fixture de FK legada para ACH-038. Não é revisão independente.

REV-P0 concluído no escopo estático: 36/36 IDs, 36 mantidos abertos, contraprovas de autorização/replay e limites de configuração/concorrência preservados; ADV-023 corrige perfil rOs+rVenda, ADV-009 lê SDK pinado. Revisão pelo autor, não independente; DOC-G02–05 não encerrados.

SEM-REV S01: leitura integral de 16/62 documentos no checkpoint de7b617; nova dependência de cancelamento/financeiro ACH-054 com revisão adversarial focal, 54 achados/37 P0/17 P1 e 66 famílias no plano atualizado. Métricas históricas anteriores não foram reescritas. Não há execução nem revisão independente.

SEM-REV S02A: três originais adicionais (VENDAS, FINANCEIRO_NATIVO, COBRANCAS_GATEWAYS), 19/62 acumulados. ACH-007/046/050 refinados na mesma família causal; 54 achados, 37 P0/17 P1, 66 famílias, 36/36 históricos. Autorrevisão estática, sem execução, sem alterar métricas anteriores. S02B não contabilizado.

SEM-REV S02B: sete originais adicionais integralmente lidos; 26/62 acumulados, 36 pendentes. ACH-055 novo após confronto de versão de senha, estado parcial e sessão final; 55 ACH/38 P0/17 P1, 67 famílias propostas. Não altera números históricos do manifesto ADV-P0 de 36. Evidência de leitura e autoauditoria, não homologação HTTP nem revisão independente.

SEM-REV S03: oito originais integrais, 34/62 acumulados. Recontagem 223 entradas de mapa +35 aliases no catálogo, 35 atribuições de rota na fonte pinada. ACH-030 refinado sem novo ID. Nenhuma execução, nem revisão independente; métricas históricas mantidas.

SEM-REV S04: sete originais integrais, 41/62, ACH-015 refinado sem novo ID. Autorrevisão documental; não execução nem qualificação de RPO/RTO, desempenho, acessibilidade ou interface. Histórico preservado.

SEM-REV S05: seis originais integrais, 47/62; releitura integral de CI, phpunit.xml e package.json; contradição npm audit corrigida, oráculos e limites reforçados. Nenhuma execução, novo ACH/QA ou revisão independente; histórico preservado.

SEM-REV S06A: quatro originais integrais, 51/62. Verificação mecânica independente de contagem textual: 368/368 pares caminho/SHA do inventário conferem com 986 blobs da árvore; DAT-BASE agora 28/28 CREATE por texto exato (emitente omitida antes). Autorrevisão, não revisão independente; contagens anteriores históricas preservadas.

SEM-REV S06B: oito originais integrais (volumes gerados: comparação mecânica de todas as linhas, convenções revisadas), 59/62. 63/574/167/97/75 conferidos, 75 arestas e 70 linhas do catálogo migration verificadas. Autorrevisão; sem restauração, renderização ou execução nova.

SEM-REV S06C: um original integral (1000 linhas anteriores), 60/62. Comparação de 514 pares tabela/campo com snapshot, 503 observados e 71 residuais (11+60), sem duplicidade/inexistência. Autorrevisão, não evidência nova de runtime.

SEM-REV S07: 62/62 originais, 100% da autoauditoria semântica delimitada. Manifesto comparado à árvore congelada, zero ausentes/extras; 55 IDs e títulos ACH/COR, prioridades COR/QA e 12 famílias transversais conferidos; 36 ADV históricos + 2 P0 posteriores focais, não independente. Complementos reordenados e oráculos de recuperação sincronizados. 71 campos semânticos e validação real permanecem pendentes. Conferência de caminhos locais nos seis arquivos de encerramento; não repetida varredura global por limite do conector, sem afirmar anchors/renderização. Nenhuma execução, alteração funcional ou despacho.
