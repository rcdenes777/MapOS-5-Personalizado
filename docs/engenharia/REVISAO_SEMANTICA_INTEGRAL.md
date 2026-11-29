# SEM-REV — Revisão semântica integral em lotes

Checkpoint de entrada de7b6173e1c6a83d38285aaa9a8527cb3a2a65ee; baseline de código d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Autoauditoria do autor, não revisão independente. Objetivo: ler cada documento inteiro, linha por linha no sentido de conteúdo visível integral, cruzar regras e distinguir estado observado, invariante pretendida, política pendente e simplificação candidata. Reabrir fonte focal quando necessário; não afirmar leitura de cada arquivo de código nem execução. Não confundir com autoauditoria estrutural prévia.

## 1. Manifesto de leitura — S01

16 documentos do conjunto congelado de 62 lidos integralmente neste lote: README.md, AUDITORIA_DOCUMENTAL.md, ORDENS_SERVICO.md, CANCELAMENTO_OS.md, ATENDIMENTO_ENTREGA.md, FINANCEIRO_OS.md, FINANCEIRO_CORRECOES.md, RETORNOS_GARANTIA.md, ORCAMENTO_DECISAO.md, ORCAMENTO_PUBLICACAO.md, ESTOQUE_CUSTOS.md, EQUIPAMENTOS_CADASTROS.md, TRANSFERENCIA_MAPOS7.md, DECISOES_ARQUITETURA_MAPOS7.md, FILA_CORRECOES_MAPOS5.md, VALIDACAO_PENDENTE.md. ACHADOS_REVISAO, TESTES_MELHORIAS, TESTES_MODULOS_CRITICOS, TESTES_RASTREABILIDADE, MIGRACAO_INTEGRIDADE e TESTES_OPERACAO_RECUPERACAO consultados focalmente, **não contam como leitura integral**. Nenhum outro documento promovido. Novos artefatos da rodada não alteram denominador; revisar deltas depois.

## 2. Cruzamentos e disposição

| ID | Contratos | Resultado da confrontação |
|---|---|---|
| SEM-01 | CAN-009/011, FIN-CAN-005, readiness | ACH-054 novo. Falha condicional de fechamento sem obrigação; conferir schema atual nominal versus estrutura efetiva. Contraprova: MY_Controller bloqueia migrations pendentes; ausência isolada da obrigação em schema drift é condição, não configuração observada. Teste positivo já existe em SQLite com quatro tabelas; falta negativo de readiness. |
| SEM-02 | CAN-002/003–005, EST-004/005 | Retirada do pedido não restaura itens/estoque; retirada de item é ato durável anterior à confirmação. Fonte cancelar retirar L177–183 e pedido L465–472. Corrigir contrato de retomada: nova inclusão só por ato explícito, não rollback implícito de pedido retirado. |
| SEM-03 | ENT-001–007, OS-010, CAN-001/008 | Entrega física pode ocorrer com status aberto, saldo e pedido pendente; model e controller não exigem finalização. Entrega ativa bloqueia confirmar cancelamento (conferencia L142–144), mas retirar pedido não exige bloqueios vazios. Registrar fato físico verdadeiro pode ser válido; não classificar como defeito nem remover guarda sem política. Ensaiar ordem pedido→entrega→tentativa de confirmar→retirar pedido, controle cancelamento→entrega; não cancelar entrega verdadeira para liberar financeiro. |
| SEM-04 | EST-009/012, CAN-003/004, ORC-PUB-001/002 | Serviço fracionário comercial válido; retirada integral preserva 0,5 no retrato e motivo (TrifaseCancelamentoTest L550–561); custo converte para int (ACH-001). Não corrigir o fluxo de retirada que já preserva quantidade. |
| SEM-05 | FIN-009, FIN-CAN-003, GAR-007/008 | Definir vocabulário: bruto/desc atuais da obrigação, líquido antes de créditos, recebido após estornos, retido após devoluções/reembolso, saldo. resumo L263–279 soma devolver a reembolsado_c; helper trifaseGarantiaResumo usa total_original_c para total antes do abatimento de garantia na chamada atual, não histórico original imutável da formalização. Não somar lançamento projetado com evento nem chamar recebido_original_c de entrada bruta sem ressalva. Teste: parcial→estorno→cancelamento ou crédito em jornadas elegíveis separadas; reconciliar centavos e versões. |
| SEM-06 | ORC-DEC-005/006/011, ORC-PUB-003/004, A7-02 | Replay exato após entrega é aceito em canais legados conforme testes; autenticado exige vigente/sem entrega. Hash comercial não cobre todos bytes da apresentação; versão imutável e hash de conteúdo completo são candidatos de destino, não descrição do legado. Controller público resolve token antes e pagina pode retornar 404 quando já não resolve versão/token; não prometer 422 em toda DomainException. Vincular ADV-002. |
| SEM-07 | EQP-003/005/009, CAD-004, GAR-002/005 | Identidade física, retrato, correção e troca são dimensões distintas; entrada nova permite identificadores vazios, correção e troca exigem ao menos um. Não uniformizar por conveniência sem política; preservação da linhagem e dono antes de normalização. |
| SEM-08 | ATE-003/005/007, RET-001–003/006, FIN-TEC-002/005 | Conclusão técnica, previsão, data física de entrega e data de fato financeiro têm significados e datas diferentes; retorno não reinicia garantia; ramo legado tem fallback de data; não deduzir um único timestamp de encerramento. ATE-005 não cria obrigação. |
| SEM-09 | A7-01/03/04/06, TRANS-01 | Candidatos coerentes com limites de autoridade. Preferir um comando de domínio por efeito, políticas explícitas por operação e capacidade, projeções derivadas e poucas fronteiras externas; não propor event sourcing global, saga distribuída ou motor genérico de workflow sem necessidade. |
| SEM-10 | README, FIN-OS, CAN, DOC-AUD | Documentos de recortes iniciais conservavam pendência de FIN-COR e retirada mesmo após complementação. Atualizados escopo e referências concretas, preservando as pendências de execução e histórico de checkpoints. |

Fontes primárias reabertas: [atendimento](../../application/models/Trifase_atendimento_model.php), [entrega](../../application/models/Trifase_entrega_model.php), [controller de entrega](../../application/controllers/Trifase_entregas.php), [cancelamento](../../application/models/Trifase_cancelamento_model.php), [controller cancelamento](../../application/controllers/Trifase_cancelamentos.php), [financeiro](../../application/models/Trifase_financeiro_model.php), [helper de garantia](../../application/helpers/trifase_garantia_helper.php), [helper atendimento](../../application/helpers/trifase_atendimento_helper.php), [helper manutenção](../../application/helpers/manutencao_helper.php), [MY_Controller](../../application/core/MY_Controller.php), [orçamento](../../application/models/Trifase_orcamento_model.php), [teste cancelamento](../../tests/Unit/TrifaseCancelamentoTest.php). Reabertura focal dos métodos e asserts indicados; não todos os caminhos.

## 3. Oráculos e limites

ACH-054 entra em COR-5 e QA-PLAN; não contar SEM-02–10 como nove defeitos adicionais nem alterar o manifesto histórico de 36 P0. Candidatos de domínio entram nos ensaios existentes CAN-G01/FIN-G01/ORC-G01/RET-G01/EST-G01, sem duplicação artificial. Nenhuma execução, teste implementado, deploy, produção ou MapOS 7 alterados. 16/62 documentos lidos; 46 pendentes, sem alegar fechamento integral. Próximo lote: cadastros/nativo/segurança/portais e API, depois operação/relatórios/UI/QA/banco, respeitando limites de leitura e auditoria.

## 4. S02A — retomada e fechamento parcial publicado

Leitura integral nesta retomada: VENDAS.md, FINANCEIRO_NATIVO.md, COBRANCAS_GATEWAYS.md (três originais novos, total acumulado 19/62). Reabertura focal das fontes citadas abaixo. O lote S02 completo ainda não está fechado; os sete restantes do manifesto pré-interrupção não são contados por memória.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-11 | VEN-003/004/009/010, FNA-010/011, EST | Venda faturada pode ser cancelada com flag e devolver estoque; exclusão de receita vinculada por dLancamento força Finalizado sem executar débito de reabertura. Estender ACH-007. Contraprova/controle: a reabertura comercial debita quando estoque ligado; SQL rollback é proteção real, mas não impede sucesso lógico indevido. |
| SEM-12 | VEN-011, COB-005/006 | Seleção única LIMIT 1 sem ORDER e DELETE por vendas_id pode apagar cobrança ativa junto de cancelada; estender ACH-046, mesma causa da OS; driver, cardinalidade e alcance pendentes. |
| SEM-13 | VEN-003/011, FNA-009/010, ACH-050 | Venda faturada já recebida é admitida por teste de faturamento; exclusão de fatura de venda e financeiro nativo não filtram baixado. Guardas de projeção e rollback são reais; política de retenção/retificação e execução pendentes. Estender ACH-050, não generalizar para toda exclusão nativa. |

Fontes primárias: [Vendas L223–277](../../application/controllers/Vendas.php#L223-L277), [L528–580](../../application/controllers/Vendas.php#L528-L580), [L830–893](../../application/controllers/Vendas.php#L830-L893), [Vendas_model L101–154](../../application/models/Vendas_model.php#L101-L154), [L199–205](../../application/models/Vendas_model.php#L199-L205), [Financeiro L392–420](../../application/controllers/Financeiro.php#L392-L420), [Financeiro_model L321–390](../../application/models/Financeiro_model.php#L321-L390), [helper L12–15](../../application/helpers/trifase_financeiro_helper.php#L12-L15), [VendasTelaTest L780–875](../../tests/Unit/VendasTelaTest.php#L780-L875). Reutilizada evidência física COB-005; revalidar no ensaio MySQL. Nenhuma execução, patch ou revisão independente. 54 ACH (37 P0/17 P1), 66 famílias propostas, 36/36 P0 originais históricos inalterados.

Próximo S02B: CLIENTES_USUARIOS_PERMISSOES.md, ITENS_CATALOGO.md, AUTENTICACAO_SESSOES.md, ARQUIVOS_ARMAZENAMENTO.md, ARQUITETURA_SEGURANCA.md, LINK_INDIVIDUAL.md, PORTAL_CLIENTE.md. Ler integralmente e cruzar fontes focais; somente então promover até 26/62. 43 originais ainda pendentes.

## 5. S02B — cadastros, catálogo, autenticação, storage e portais

Manifesto de leitura integral: CLIENTES_USUARIOS_PERMISSOES.md, ITENS_CATALOGO.md, AUTENTICACAO_SESSOES.md, ARQUIVOS_ARMAZENAMENTO.md, ARQUITETURA_SEGURANCA.md, LINK_INDIVIDUAL.md, PORTAL_CLIENTE.md. Sete originais adicionais, total 26/62 (S01 16 + S02A 3 + S02B 7). ACH/QA-TRACE-SEC/API-V1 e controles editoriais consultados focalmente nesta rodada, não promover como leitura integral nova.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-14 | AUTH-002/003/004, USR-006, SEG-002 | ACH-055 novo P0. Desafio pendente não ligado à versão de senha verificada; troca de senha antes do segundo fator pode criar sessão na versão atual. TOTP e estado atual continuam exigidos; não afirmar bypass de segundo fator. Teste existente textual e incremento de versão isolado não provam jornada. |
| SEM-15 | AUTH-005/007/008, RESET-005, CLI-006, POR-007, LNK-006, API-AUTH | Identidades distintas: operador web revalida sessao_versao, Mine não captura versão, API compara token_versao, agregado compara capacidade vigente, individual resolve token por OS. Troca/reset de senha não prova revogação de todas as capacidades; testar política por canal. ACH-017/012/030 permanecem; não duplicar. |
| SEM-16 | LNK-002/003/007–009, POR-011, ARQ-011 | Renovar individual mantém token, revogar preserva seleção; agregado reutiliza publicação, não requer o link individual. Despublicar mídia distinto de revogar capacidade; verificar negativas e cópia previamente entregue. Preservar posse, seleção e MIME; não inferir exposição de outro cliente. |
| SEM-17 | POR-005/006/007/014/016, SEG-009/010 | CSRF obrigatório e Sec-Fetch-Site/host no exchange, cookie assinado (não cifrado) com expiração limitada; não vender host como origem completa nem default Secure como recibo runtime. Testar proxy e browsers no POR-G01. |
| SEM-18 | ARQ-003/005/009/011, ACH-016/045 | Upload antes de INSERT, delete antes de unlink; sucesso de banco não prova limpeza de bytes, orphan não prova acesso público. Contenção e MIME preservados, cache geral distinto de no-store do portal. |
| SEM-19 | ITE-004/005/006/008, EST-004, CLI-004, USR-003/004 | Serviço decimal e brinde individual preservados; preço de catálogo obrigatório sem permissão, flags de custo e estoque diferentes. Cadastro com senha baseada em documento é legado, ID 1 não prova regra geral de último administrador. ACH-001/004/005/006/035 mantidos; não importar defeitos nem generalizar proteções. |
| SEM-20 | SEG-004, POR-001, FNA-009, MIG-001 | Marker de migrations e existência isolada de tabelas não provam readiness físico; cada canal deve demonstrar guardas e schema efetivo. Preservar bloqueios reais e testes de drift ACH-039/052/054; sem nova duplicação. |

Reabertura focal: [Login L34–205](../../application/controllers/Login.php#L34-L205), [Usuarios_model L170–196](../../application/models/Usuarios_model.php#L170-L196), [Totp L109–123](../../application/libraries/Totp.php#L109-L123), [Mapos_model L88–113](../../application/models/Mapos_model.php#L88-L113), [L508–515](../../application/models/Mapos_model.php#L508-L515), [Mine L63–102](../../application/controllers/Mine.php#L63-L102), [L337–371](../../application/controllers/Mine.php#L337-L371), [L862–911](../../application/controllers/Mine.php#L862-L911), [Conecte_model L174–190](../../application/models/Conecte_model.php#L174-L190), [MY_Controller L21–113](../../application/core/MY_Controller.php#L21-L113), [os_helper L363–453](../../application/helpers/os_helper.php#L363-L453), [Os L1403–1483](../../application/controllers/Os.php#L1403-L1483), [Arquivos L100–149](../../application/controllers/Arquivos.php#L100-L149), [L166–212](../../application/controllers/Arquivos.php#L166-L212), [Publico_cliente L62–96](../../application/controllers/Publico_cliente.php#L62-L96), [L173–200](../../application/controllers/Publico_cliente.php#L173-L200), [L254–275](../../application/controllers/Publico_cliente.php#L254-L275), [Trifase_publico_model L89–197](../../application/models/Trifase_publico_model.php#L89-L197), [Trifase_cliente_publico_model L94–112](../../application/models/Trifase_cliente_publico_model.php#L94-L112), [Portal_cliente_sessao L19–45](../../application/libraries/Portal_cliente_sessao.php#L19-L45), [DoisFatoresTest L207–234](../../tests/Unit/DoisFatoresTest.php#L207-L234), [SessaoELimiteTest L400–410](../../tests/Unit/SessaoELimiteTest.php#L400-L410). Reutilizadas conclusões qualificadas de ADV e QA sem reexecutar. 55 ACH (38 P0/17 P1), 67 famílias propostas; manifesto histórico de 36 P0 não ampliado. Nenhuma execução, revisão independente, produção ou MapOS7.

Próximo S03: API_V1, API_CLIENTES_CONTRATOS, API_CATALOGO_USUARIOS_CONTRATOS, API_OS_CONTRATOS, API_SAIDAS_MENSAGENS, API_SAIDAS_OPERADORES, API_SAIDAS_OS, CATALOGO_ROTAS (se todos originais confirmados na árvore congelada). 36 originais pendentes. Separar inventário/contrato estático de dispatch e resposta HTTP efetiva.

## 6. S03 — API e rotas

Manifesto integral (oito originais): API_V1.md, API_CLIENTES_CONTRATOS.md, API_CATALOGO_USUARIOS_CONTRATOS.md, API_OS_CONTRATOS.md, API_SAIDAS_MENSAGENS.md, API_SAIDAS_OPERADORES.md, API_SAIDAS_OS.md, CATALOGO_ROTAS.md. Total acumulado 34/62; 28 pendentes. Recortes de código focal, não releitura integral de todos controllers.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-21 | API-AUTH-01/02/05, USR-API-05/06/08, SEG-002/005 | ACH-030 ampliado: mudança de exigir_2fa/grupo em família vigente, login/refresh/access não revalidam mesmas condições. Permission grupo ativo protege capacidades, não todos endpoints autenticados; distinguir política de revogação, grupo inativo e exigência nova. ACH-055 é outro mecanismo. |
| SEM-22 | CAT-ROT, API_V1, API-OUT | 223 entradas internas e 35 aliases documentados; 35 atribuições na fonte. 47 handlers e 6+25+16 envelopes por recorte, não cobertura de verbos/branches. _remap pode alcançar index_VERBO com nome original como argumento. Testar matriz e estado, não presumir 405. |
| SEM-23 | ACI-01–08, ACO-02, API-OUT-01 | Branches não são handlers adicionais; vazio e compras sem OS, paginação/offset, QR e projeções amplas: manter oráculos ACI/ACO/ACH-027/042/044, sem duplicar. Posse não define autorização por campo. |
| SEM-24 | CAT-API-01–08, USR-API-02/04, API-OUT-02 | Distinguir no-op legítimo, alvo ausente, campo preservado por histórico e falha SQL. Guardas de custo, razão, delegação permanecem; respostas e tipos exigem HTTP real (ACH-035/036/037/038/047/048). |
| SEM-25 | AOS-03–17, API-OUT-03, EST/FIN | Guardas de cabeçalho, comercial, técnico e arquivo não são equivalentes; desconto PUT, identidade de lastRow, baixa e cobranças, efeitos parciais de mídia têm oráculos distintos. Não impor bloqueio geral pós-fatura. ACH-031–034/046/049/050 e anteriores mantidos. |
| SEM-26 | API-OUT-01/02/03, AUTH-G01/POR-G01 | Contrato construído no handler != resposta HTTP real; status do corpo != HTTP; payload de escrita != reread DB; 500 != rollback do filesystem; composição != envio. Caracterizar consumidores/formatos/erros e tipos antes de OpenAPI, preservar compatibilidade aprovada. |

Fontes focais reabertas: [REST_Controller L754–866](../../application/libraries/REST_Controller.php#L754-L866), [L2278–2397](../../application/libraries/REST_Controller.php#L2278-L2397), [UsuariosController L249–430](../../application/controllers/api/v1/UsuariosController.php#L249-L430), [Permissoes L90–105](../../application/controllers/Permissoes.php#L90-L105), [Permissoes_model L64–74](../../application/models/Permissoes_model.php#L64-L74), [Mapos_model L438–449](../../application/models/Mapos_model.php#L438-L449), [routes_api](../../application/config/routes_api.php), [permissions_map](../../application/config/permissions_map.php). Demais cadeias estáticas qualificadas em recortes e ADV reutilizadas. 55 ACH, 38 P0/17 P1, 67 famílias; sem novo ID, execução, revisão independente ou produção. Próximo S04: ADMINISTRACAO_OPERACOES, PAINEL_OPERACIONAL, RELATORIOS, três manuais UI e REQUISITOS_NAO_FUNCIONAIS.

## 7. S04 — operações, relatórios, interface e requisitos não funcionais

Manifesto integral (sete originais): ADMINISTRACAO_OPERACOES.md, PAINEL_OPERACIONAL.md, RELATORIOS.md, MANUAL_OPERACIONAL_UI.md, MANUAL_OPERACOES_ESPECIALIZADAS.md, MANUAL_ESTOQUE_ADMIN_CLIENTE.md, REQUISITOS_NAO_FUNCIONAIS.md. Total 41/62, 21 pendentes.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-27 | ADM fila, UI-059, ACH-015 | Modal promete não envio após exclusão, mas worker envia lista já lida; delete por cEmail ignora retorno e não exige estado. date não é criação imutável; retry muda status, não date. Extensão ACH-015, teste concorrente fake/erro DB; sem novo ID. |
| SEM-28 | ADM config/backup, RNF-REC/DISP | Env antes de DB, retorno por chave ignorado; configuração não é migração nem runtime carregado. Backup não inclui filesystem/env e ignora DDL temporário, sem snapshot explícito. Preservar ACH-018/039/040/052; correção textual de start_process (sem nohup). |
| SEM-29 | PAI-007/008/009, REL-004/006 | Fila retirada/consulta têm readiness diferentes; status/filas sobrepostas não somam OS únicas. Agenda inclusive no servidor, cliente periodo.end precisa de ensaio real; previsão distinta de entrega. Valor comercial, caixa e saldo separados. ACH-026 e PAI-T03/04/05 mantidos. |
| SEM-30 | REL-001–008, QA-UI | MEI divergência líquido/bruto já ACH-019. PDF financeiro fallback difere helper; confirmar registros historicamente admitidos, não novo achado por fixture artificial. SKU, XLSX e temporários exigem artefato real, população e métrica coerentes (ACH-020–023/041). |
| SEM-31 | UI-001–073, POR/LNK, CAN/GAR | Ação/rota/view não é tela distinta nem autoridade. UI-071 chama gerar ao renovar agregado (rotação); individual mantém token. Não falsificar entrega, retirada, pagamento ou devolução; separar fato de correção. ACH-042/043/044 e SEM-02/03/16 mantidos. |
| SEM-32 | RNF-01, ARC, ADM, QA-OPS/UI | Lockfile != runtime, build != release aceito, contagem de testes != prova, metas quantitativas candidatas não aprovadas; verificar qualidade antes de otimizar. Nenhuma certificação de segurança, acessibilidade, disponibilidade ou RPO/RTO. |

Fontes focais reabertas: [MY_Email L100–189](../../application/libraries/MY_Email.php#L100-L189), [Email_model](../../application/models/Email_model.php), [Mapos L653–698](../../application/controllers/Mapos.php#L653-L698), [view fila](../../application/views/emails/emails.php), [Mapos L717–752](../../application/controllers/Mapos.php#L717-L752), [Mapos_model L523–545](../../application/models/Mapos_model.php#L523-L545), [Trifase_os_fila L11–69](../../application/libraries/Trifase_os_fila.php#L11-L69), [entrega helper L1–42](../../application/helpers/trifase_entrega_helper.php#L1-L42), [agenda JS L133–212](../../assets/js/modules/painel/painel.js#L133-L212), [Mapos L832–868](../../application/controllers/Mapos.php#L832-L868), [Mapos_model L309–334](../../application/models/Mapos_model.php#L309-L334), [MEI L484–594](../../application/models/Relatorios_model.php#L484-L594), [PDF financeiro](../../application/views/relatorios/imprimir/imprimirFinanceiro.php), [financeiro_helper L90–112](../../application/helpers/financeiro_helper.php#L90-L112), [cliente-gerenciar](../../application/views/trifase/cliente-gerenciar.php). Evidência anterior reutilizada sem reexecutar. 55 ACH/38 P0/17 P1, 67 famílias propostas, sem execução. Próximo S05: seis documentos TESTES_* (plano, rastreabilidade geral, módulos críticos, segurança/portal, recuperação, relatórios/interface).

## 8. S05 — plano e rastreabilidade de testes

Manifesto integral (seis originais): TESTES_MELHORIAS.md, TESTES_RASTREABILIDADE.md, TESTES_MODULOS_CRITICOS.md, TESTES_SEGURANCA_PORTAL.md, TESTES_OPERACAO_RECUPERACAO.md, TESTES_RELATORIOS_INTERFACE.md. Total 47/62, 15 pendentes.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-33 | QA geral/RNF | CI padrão prevê npm audit no job css; corrigida contradição RNF. Unit apenas, flag orçamento forçada, sem test:js, MySQL Integration ou e2e. Guarda de presença, build e auditoria configurada não comprovam execução; exigir recibo. |
| SEM-34 | QA-009/010/011/012 | Origem vazia é válida; data futura é negativa isolada. Motivo vazio e origem >100 separados. Replay legítimo, versão válida da segunda OS, tentativa de escrita e hash independente de preço precisam oráculos próprios. |
| SEM-35 | QA-SEC/ACH-030/055 | Política de grupo durante sessão, mudança de credencial com desafio pendente, identidade, versão, família, sessão e cookie não equivalentes. ID 1 não é garantia de último admin. |
| SEM-36 | QA-OPS/ACH-015/039/040/051/052/054 | Instalação, migration, backup, storage, cron, worker e transporte têm recibos diferentes. Fake e barreiras para fila, ZIP/restauro descartável para backup, não downgrade latest. |
| SEM-37 | QA-UI/REL/RNF | Artefato efetivo e população/valor/tempo corretos; ação de UI não comprova autorização, classe não comprova acessibilidade. Meta de desempenho candidata, não medida. |
| SEM-38 | QA-PLAN/COR/ACH | 55 ACH/38 P0/17 P1 + 12 transversais = 67 famílias propostas; 29 QA observações, duas propostas QA-007/008 à parte. Níveis T e links sobrepostos não somáveis como execução. Negativa com condição única e controle positivo; sem novo ACH/QA. |

Fontes relidas integralmente: [ci.yml](../../.github/workflows/ci.yml), [phpunit.xml](../../phpunit.xml), [package.json](../../package.json). Evidências focais anteriores reutilizadas (QA-012, ADV, SEM-21/27). Corrigido ainda rótulo de data em complemento ACH-015: retry altera status, não date. Nenhuma suíte executada. Próximo S06A: INVENTARIO, DDL_BASE, ENTIDADES_LEGADAS e MIGRACAO_INTEGRIDADE; S06B/C: nove documentos banco/; S07: ACHADOS_REVISAO e REVISAO_ADVERSARIAL_P0.

## 9. S06A — inventário, DDL inicial, legado e migração

Manifesto integral (quatro originais): INVENTARIO.md, DDL_BASE.md, ENTIDADES_LEGADAS.md, MIGRACAO_INTEGRIDADE.md. Total 51/62, 11 pendentes.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-39 | INV-001 | Árvore pinada: 986 blobs, não truncada. 368/368 linhas caminho/SHA distintas conferem com a árvore; identidade não comprova comportamento. |
| SEM-40 | DAT-BASE/MIG-001 | Regex tolerante a espaços: banco.sql tem 28 CREATE; 27 blocos antigos idênticos, faltava emitente por declaração com espaços duplicados. Adicionado bloco exato, 28/28 conferidos. Sem alterar SQL. |
| SEM-41 | DAT-LEG/TRANS | Cinco campos legados com uso de proteção/exclusão; residual 60 + 11 nativos = 71. Quatro tabelas excedentes com origem não localizada nominalmente; não concluir inatividade nem descarte. |
| SEM-42 | MIG-001/ACH-051/052/054 | 28 + 31 = 59 nomes esperados estaticamente, 63 físicos. Versão, DDL, integridade dos bytes e pós-condição de negócio não equivalentes; manter guardas de down e não simular restore por downgrade. |

Fontes: árvore Git do baseline, [banco.sql](../../banco.sql) (somente blocos CREATE extraídos), evidência focal anterior de 70 migrations/ADV. Sem novo ACH, execução ou acesso a linhas reais. Próximo S06B/C: nove documentos banco/; S07 ACH e ADV.

## 10. S06B — banco físico, DER e catálogo de migrations

Manifesto integral (oito originais): banco/README.md, banco/CADASTROS_OS.md, banco/FINANCEIRO.md, banco/INFRAESTRUTURA.md, banco/OPERACOES.md, banco/ORCAMENTOS_PORTAIS.md, banco/DER.md, banco/MIGRATIONS.md. Total 59/62, três pendentes. Nos cinco volumes gerados, leitura integral estruturada por algoritmo de confronto de todas as linhas com JSON (não amostragem manual), mais revisão do texto de convenções e limites.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-43 | DAT-001 | 63 tabelas, 574 colunas, 167 índices, 97 constraints não-FK e 75 FKs: todas as linhas esperadas coincidem com JSON, contagem sem excedente. Metadado não é regra de negócio; NULL/ausente não distingue DEFAULT NULL. |
| SEM-44 | DAT-DER | Cinco diagramas, 63 entidades incluindo ci_sessions/migrations sem atributos; 75 arestas e catálogo conferidos com nulabilidade/PK/unicidade/ações. Esclarecida repetição de entidades externas com PK apenas; lista lógica parcial e formatação contínua. Não comprovada renderização. |
| SEM-45 | DAT-MIG | 70 linhas versão/arquivo/classe/hash conferidas com migrations.json, versão latest e zero pendentes no snapshot. Não recalculados hashes de cada migration nesta etapa, nem execução de runner; manter ACH-051/052/054. |

Fonte imutável DOC-DB-01 (7bd521943fc0483d158ab7d29c270899d9ac1710), sem banco ao vivo, dados reais ou nova restauração. Próximo S06C banco/SEMANTICA, depois S07 ACH/ADV. 55 ACH, 67 famílias e 71 campos semânticos residuais preservados.

## 11. S06C — dicionário semântico

Manifesto integral (um original): banco/SEMANTICA.md, 1000 linhas antes da revisão, lidas em cinco partes de 200. Total 60/62, dois pendentes.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-46 | DAT-SEM-01/DAT-001 | 514 pares tabela/campo distintos, todos existentes no snapshot; 503 observados, 11 marcados pendentes + 60 legados não descritos = 71 residuais. 49 completas, 10 parciais, 4 não consolidadas. Não confundir cobertura documental com semântica integral. |
| SEM-47 | DAT-SEM/EST/FIN/ADM/LEG | Corrigido título recortes 1–11, quantidade inteira da peça versus decimal do serviço, preço de peça sem regra de fallback de serviço, date reserva/resultado versus retry, status do rastreio nominal. Preservar ACH-001/015/050 e vínculo textual não unívoco, sem promover campo residual. |

Fontes: dicionário semântico integral, JSON columns do snapshot, evidências anteriores MIG-001, SEM-27 e contratos de itens. Próximo S07: ACHADOS_REVISAO.md e REVISAO_ADVERSARIAL_P0.md; conferir deltas e fechamento. Sem execução, 55 ACH/67 famílias mantidos.

## 12. S07 — registro de achados e revisão adversarial; encerramento da etapa

Manifesto integral (dois originais): ACHADOS_REVISAO.md, REVISAO_ADVERSARIAL_P0.md. Total 62/62, zero documentos originais pendentes nesta autoauditoria. Releitura integral de ambos, confronto dos complementos SEM-REV com ADV e oráculos vigentes.

| ID | Contratos | Disposição |
|---|---|---|
| SEM-48 | ACH/ADV/QA-PLAN/COR-5 | Correspondência exata de 55 IDs únicos em cada registro e 55 títulos ACH/COR; prioridades COR/QA coincidem (38 P0, 17 P1); 12 famílias transversais, total 67 propostas. ADV 36 IDs distintos, todos P0 atuais, diferença exata ACH-054/055 focalmente revisados. QA-001–006 e QA-009–031: 29 observações distintas; QA-007/008 propostas, não somar. |
| SEM-49 | ACH-016/026/032/044/039/040/051 | Reposicionados complementos de evidência sob os achados pertinentes; oráculos principais de recuperação alinhados ao ADV/QA (três destinos, omissão de DDL e unlink residual). Sem novos IDs, execução ou mudança de prioridade. |
| SEM-50 | Manifesto e escopo | Comparação mecânica dos manifestos S01–S07 com árvore congelada de7b617: 62 nomes únicos, exatamente os 62 originais, zero ausentes/extras; 63 documentos atuais incluindo este registro novo. Árvores não truncadas, mudanças restritas a docs/engenharia. Tabelas físicas por confronto integral estruturado, prosa por leitura; deltas editoriais produzidos e conferidos em cada lote. |

**Resultado: 100% da revisão semântica estática dos 62 documentos originais; etapa concluída, não homologação do produto.** Permanecem 55 achados abertos, 67 famílias propostas, 71 campos semânticos residuais, validação HTTP/dispatch/tipos/OpenAPI, instalação/upgrade/restore MySQL, navegador/artefatos, execução e revisão independente REV-01–07, além das decisões de política aplicáveis. Não afirmar leitura integral de todo código, validação de anchors/renderização ou teste executado. Checagem local de caminhos nos seis arquivos de encerramento; varredura global nova de links não concluída por limite de chamadas do conector (conferência estrutural prévia preservada). Não executar correções, despachar Hermes ou alterar MapOS 7 por este fechamento.
