# MapOS 5 Personalizado — documentação de engenharia

**Estado editorial: em elaboração, com seções verificadas estaticamente. Não homologada integralmente.**  
**Baseline de código:** [`d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`](https://github.com/rcdenes777/MapOS-5-Personalizado/commit/d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b), branch v5-trifase.  
**Método:** engenharia reversa de fontes primárias no Git, referências a classes, métodos, migrations e testes; nenhum documento histórico usado como autoridade. O material anterior não é sobrescrito. Nenhum código ou dados de produção alterados.

## Estado corrente — 07/12/2026

Este índice preserva o baseline histórico d2f9b2e0; os complementos V-LAB/V-SRC posteriores são explicitamente associados ao candidato d80976f8. Para continuidade operacional, ler primeiro [RECONCILIACAO_100.md](RECONCILIACAO_100.md), seção de consolidação GPT, e [FILA_CORRECOES_MAPOS5.md](FILA_CORRECOES_MAPOS5.md), sequência de uso próprio. As tabelas históricas abaixo não significam que todos os testes ainda estejam pendentes: os complementos de domínio e QA registram evidências focais de 084–098, limites de 075–080 e resultados anteriores.

- Integração de 076/078/080 confirmada por igualdade dos cinco blobs no candidato; não reaplicar patches por causa de fila histórica.
- 55 IDs preservados; contagem conservadora da 100 é 28/55, divergência da 074 registrada, não percentual do produto pronto.
- 099 em preparação offline (sem recuperação integrada provada), 102 estacionada.
- [Transferência MapOS 7](TRANSFERENCIA_MAPOS7.md) consolida invariantes e propostas, sem autorização de desenvolvimento.
- Documentação GPT em branch separada, preservar trabalho local da Luna-docs e reconciliar somente o delta comprovável. Nenhuma homologação integral ou alteração de produção.

## Navegação visual complementar

[Atlas visual de engenharia](ATLAS_VISUAL.md) — dependências entre domínios, identidade física, estados separados da OS, estoque, sequências de orçamento/financeiro, transações, cancelamento, anexos, recuperação, classes e transferência MapOS 7. [DER detalhado](banco/DER_DETALHADO.md) — cinco diagramas com os 574 campos e tipos SQL do snapshot, preservando as 75 relações físicas do DER compacto. Vistas derivadas, não novas provas; consultar contratos e fonte pinada, atualizar somente recortes afetados por mudanças verificadas.

## 1. Controle documental

O código observado descreve a implementação existente, não necessariamente a intenção original ou todos os requisitos do negócio. Uma divergência é um achado a revisar, não autorização para alterar o software. IDs de requisitos servem para rastreabilidade e não representam novas funcionalidades aprovadas.

| Status | Significado |
| --- | --- |
| V-SRC | Fonte examinada diretamente no baseline; sem prova de execução |
| INV | Arquivo, caminho ou método localizado; sem validação integral de comportamento |
| V-SCHEMA | Metadados físicos do banco efetivo, extração pinada e verificada; não demonstra semântica ou execução de fluxo |
| PENDENTE | Fonte, ambiente, intenção ou teste necessário ainda não verificado |
| V-LAB / V-PROD | Evidência de execução em laboratório/produção, associada ao SHA e ambiente; não atribuída sem recibo |

Cada especificação deve conter escopo e atores, requisitos numerados, entradas e saídas, condições e exceções, controles de acesso, transações e persistência, fonte por método, testes e cobertura pendente. Cada cenário de teste deve apontar para o requisito que verifica; o nome de um teste não substitui seus asserts. Não inventar códigos HTTP, tabelas, estados, metas ou garantias.

## 2. Artefatos técnicos

| ID | Documento | Estado e limite |
| --- | --- | --- |
| INV-001 | [Inventário de fontes, migrations e testes](INVENTARIO.md) | INV; árvore Git completa nos padrões declarados |
| ARC-001 | [Arquitetura e segurança transversal](ARQUITETURA_SEGURANCA.md) | V-SRC: bootstrap, acesso interno, configuração básica e CSRF; controles restantes pendentes |
| CAT-ROT | [Catálogo de rotas e permissões](CATALOGO_ROTAS.md) | V-SRC: 223 regras do mapa e 35 aliases API; contratos HTTP completos ainda não cobertos |
| DAT-BASE | [DDL inicial extraído do código](DDL_BASE.md) | V-SRC: 28 CREATE TABLE; referência histórica, não é schema final |
| DAT-001 | [Dicionário físico do banco efetivo](banco/README.md) | V-SCHEMA: 63 tabelas, 574 colunas, 167 índices, 75 FKs e 97 constraints PK/UNIQUE/CHECK; cinco volumes, DER e catálogo de migrations |
| EVID-REST | [Evidência de backup, restauração e storage (2026-11-30)](EVIDENCIA_RESTAURACAO_20261130.md) | V-LAB + V-PROD: pacotes v5 e 4.55.2 restaurados em MySQL descartável e migração de caminho executada; cenários MIG-S/MIG-D e upgrade de versão pendentes |
| MOD-OS | [Criação, edição e transição de OS](ORDENS_SERVICO.md) | V-SRC: formulário, transições principais; ações de item/API/exclusão pendentes |
| MOD-LNK | [Link individual e anexos](LINK_INDIVIDUAL.md) | V-SRC: emissão, renovação, revogação, publicação de anexos; controllers, HTTP e storage ainda a completar |
| MOD-POR | [Portal agregado](PORTAL_CLIENTE.md) | V-SRC: emissão, sessão, autorização, projeções e mídia; HTTP/proxy e UI pendentes |
| MOD-ORC | [Decisão de orçamento e autoria](ORCAMENTO_DECISAO.md) · [Publicação, negociação e comunicação](ORCAMENTO_PUBLICACAO.md) | V-SRC: retrato, condições, publicação, negociação, retirada, canais de decisão, replay e regularização; testes e consumidores pendentes |
| MOD-FIN | [Obrigação e recebimento](FINANCEIRO_OS.md) · [Correções, acerto e legado](FINANCEIRO_CORRECOES.md) | V-SRC: formalização, recebimento, projeções, correções, acerto e conciliação; asserts/execução pendentes |
| MOD-CAN | [Cancelamento e acerto](CANCELAMENTO_OS.md) | V-SRC: solicitação, retirada parcial, técnica, confirmação; dependências e testes a conferir |
| MOD-ATE / ENT | [Atendimento e entrega](ATENDIMENTO_ENTREGA.md) | V-SRC: conclusão, referência técnica, entrega e correção, campos e acessos |
| MOD-EQP / CAD | [Equipamentos e cadastros](EQUIPAMENTOS_CADASTROS.md) | V-SRC: identidade física, catálogo, snapshot e alterações versionadas |
| MOD-EST | [Estoque e custos](ESTOQUE_CUSTOS.md) | V-SRC: razão por linha, saldo, movimentos, snapshots e correções |
| MOD-RET / GAR | [Retornos e garantia](RETORNOS_GARANTIA.md) | V-SRC: cadeia de retorno, avaliação, troca, devolução e custo |
| API-V1 | [API v1 e autenticação](API_V1.md) | V-SRC/INV: 10 controllers, 47 handlers, 35 aliases e contratos de autenticação; payloads restantes não homologados |
| DAT-SEM-01 | [Dicionário semântico](banco/SEMANTICA.md) | V-SRC: 503 de 574 campos, 49 tabelas completas e 10 parciais nos caminhos examinados |
| MOD-CLI / USR / PER | [Clientes, usuários e permissões](CLIENTES_USUARIOS_PERMISSOES.md) | V-SRC: cadastros, delegação, exclusão protegida, sessões e persistência 2FA |
| MOD-ITE | [Itens e catálogo](ITENS_CATALOGO.md) | V-SRC: preços, estoque, quantidades, descontos e custos |
| MOD-VEN | [Vendas](VENDAS.md) | V-SRC: itens, desconto, estoque, faturamento e vínculos; cenários críticos registrados |
| MOD-FIN-N | [Financeiro nativo](FINANCEIRO_NATIVO.md) | V-SRC: lançamentos, parcelas, baixa e proteção de projeções |
| MOD-COB | [Cobranças e gateways](COBRANCAS_GATEWAYS.md) | V-SRC: criação, atualização, unidades monetárias e fronteira externa; teste com fake pendente |
| MOD-ARQ | [Arquivos e armazenamento](ARQUIVOS_ARMAZENAMENTO.md) | V-SRC: upload, contenção, MIME, autorização e consistência banco/disco |
| SEC-AUTH | [Autenticação e sessões](AUTENTICACAO_SESSOES.md) | V-SRC: login, revogação, limite, 2FA e recuperação; concorrência pendente |
| TRANS-01 | [Matriz de transferência de conhecimento e dados para MapOS 7](TRANSFERENCIA_MAPOS7.md) | Proposta rastreável; decisões, invariantes e gates, sem aprovar arquitetura de destino |
| MIG-001 | [Integridade de instalação, upgrade e storage](MIGRACAO_INTEGRIDADE.md) | V-SRC parcial: 70/70 migrations rastreadas por nomes, diferença 59/63 tabelas, guardas, ACH-051/052 e oráculos; sem instalação executada |
| MOD-ADM | [Administração e operações](ADMINISTRACAO_OPERACOES.md) | V-SRC: configuração, emitente, backup, migrations, fila e auditoria |
| MOD-REL | [Relatórios, exportações e critérios de cálculo](RELATORIOS.md) | V-SRC: oito famílias, permissões, fórmulas, exportação e asserts examinados; execução pendente |
| DAT-LEG | [Entidades nativas/legadas](ENTIDADES_LEGADAS.md) | V-SCHEMA/INV: nove tabelas/65 campos físicos, cinco campos com uso operacional confirmado na fonte |
| MOD-PAI | [Painel operacional, agenda, busca e API](PAINEL_OPERACIONAL.md) | V-SRC: início comum, piloto, filas, agenda, busca global e dashboard API; execução pendente |
| MOD-API-CLI | [API de clientes, cadastro e validade do principal](API_CLIENTES_CONTRATOS.md) | V-SRC: contratos por operação, posse, PIX, atribuição, cadastro e expiração; execução pendente |
| MOD-API-OS | [API de OS por operadores](API_OS_CONTRATOS.md) | V-SRC: 16 handlers, guardas de estado/estoque e operações comerciais/técnicas; execução pendente |
| MOD-API-CAT | [API de catálogo, operadores e endpoints comuns](API_CATALOGO_USUARIOS_CONTRATOS.md) | V-SRC: recorte restante, validação/custo/privilégios; execução pendente |
| QA-TRACE | [Rastreabilidade e qualidade dos testes](TESTES_RASTREABILIDADE.md) | V-SRC: 22 vínculos focais, inventário e seis lacunas QA; execução e trace integral pendentes |
| QA-TRACE-CORE | [Rastreabilidade dos módulos críticos](TESTES_MODULOS_CRITICOS.md) | V-SRC: 41 vínculos focais adicionais e 3 linhas de lacunas, seis observações QA específicas e cinco jornadas integradas refinadas; sem execução |
| QA-TRACE-SEC | [Rastreabilidade de segurança, identidade e portal](TESTES_SEGURANCA_PORTAL.md) | V-SRC: 30 vínculos focais, cinco observações QA e quatro refinamentos P0; execução pendente |
| QA-TRACE-OPS | [Testes de instalação, backup e recuperação](TESTES_OPERACAO_RECUPERACAO.md) | V-SRC: 18 vínculos focais, cinco lacunas QA, cinco ensaios propostos e ACH-039/040 |
| QA-TRACE-UI | [Testes de relatórios, interface e desempenho](TESTES_RELATORIOS_INTERFACE.md) | V-SRC: 28 vínculos focais, seis lacunas QA, cinco jornadas refinadas e ACH-041 |
| API-OUT-01 | [Saídas, projeções e mensagens da API](API_SAIDAS_MENSAGENS.md) | V-SRC: 17 condições de resposta cliente, oito projeções, cinco oráculos; complementado por API-OUT-02/03; OpenAPI pendente |
| API-OUT-02 | [Respostas de operadores, autenticação e catálogo](API_SAIDAS_OPERADORES.md) | V-SRC: 25 handlers de operadores e autenticação; ACH-047/048; complemento OS em API-OUT-03 |
| API-OUT-03 | [Respostas de OS, itens e anexos](API_SAIDAS_OS.md) | V-SRC: 16 handlers; ACH-049; 47/47 handlers com recortes de saída, HTTP/OpenAPI pendentes |
| QA-PLAN | [Melhorias e testes adicionais](TESTES_MELHORIAS.md) | Proposta: 55 famílias de regressão + 12 transversais; gates e oráculos, sem execução |
| UI-01 | [Manual operacional: navegação, cadastros e OS](MANUAL_OPERACIONAL_UI.md) | V-SRC/INV: 197 arquivos de views, perfis, sete telas e duas apresentações; capturas/execução pendentes |
| UI-02 | [Manual de operações especializadas](MANUAL_OPERACOES_ESPECIALIZADAS.md) | V-SRC/INV: UI-008–040, seis cenários, ACH-043; execução pendente |
| UI-03 | [Manual de estoque, administração e cliente](MANUAL_ESTOQUE_ADMIN_CLIENTE.md) | V-SRC/INV: UI-041–073, sete cenários, ACH-044; execução pendente |
| RNF-01 | [Requisitos não funcionais e dependências](REQUISITOS_NAO_FUNCIONAIS.md) | V-SRC: limites/locks/config; nove critérios propostos, metas e medições pendentes |
| ADR-CAND | [Candidatos arquiteturais MapOS 7](DECISOES_ARQUITETURA_MAPOS7.md) | 14 propostas derivadas da fonte, não ADRs aprovados |
| COR-5 | [Fila de investigação e futuras correções do MapOS 5](FILA_CORRECOES_MAPOS5.md) | 55 achados ABERTOS; 38 P0 e 17 P1, seis pacotes, nenhum patch autorizado |
| QA-ACH | [Achados de revisão](ACHADOS_REVISAO.md) | 55 achados com evidências, impacto e critérios de reprodução; nenhuma correção autorizada |
| REV-P0 | [Revisão adversarial P0](REVISAO_ADVERSARIAL_P0.md) | V-SRC: 36/36 do manifesto original revisados estaticamente; ACH-054/055 posteriores revisados focalmente em SEM-REV; não independente |
| SEM-REV | [Revisão semântica integral em lotes](REVISAO_SEMANTICA_INTEGRAL.md) | V-SRC/consistência: 62/62 (100%) documentos do checkpoint de entrada revisados integralmente (tabelas físicas por confronto mecânico de todas as linhas); etapa estática concluída, 503/574 campos semânticos observados; revisão independente e execução pendentes |
| DOC-AUD | [Auditoria de consistência e critérios de revisão](AUDITORIA_DOCUMENTAL.md) | V-SRC/INV: autoauditoria de 61 arquivos no checkpoint 799871a, 2.172 caminhos relativos existentes, IDs/contagens consistentes; revisão independente e execução pendentes |
| DOC-PLAN | [Fila de complementação e validação](VALIDACAO_PENDENTE.md) | PENDENTE: requisitos e condições para completar o trabalho |

## 3. Cobertura do produto

| Área | Estado |
| --- | --- |
| Núcleo OS | Especificação parcial V-SRC |
| Orçamento | Publicação, negociação, comunicação e decisão V-SRC; execução e consumidores pendentes |
| Financeiro | Formalização, recebimento, correções, acerto e legado V-SRC; execução pendente |
| Cancelamento | Fluxos principais V-SRC |
| Portal agregado | Especificação estática detalhada |
| Cliente autenticado / link individual | Decisão, emissão/renovação/revogação individual e publicação de anexos V-SRC; demais controllers e HTTP pendentes |
| Estoque, equipamento, cadastro, entrega, retorno, garantia | Contratos principais V-SRC com regras, semântica e testes localizados; consumidores, views e execução pendentes |
| Clientes, usuários, produtos, serviços, vendas, lançamentos e cobranças | Contratos principais V-SRC; consumidores alternativos e execução pendentes |
| Arquivos, autenticação, email, configuração e administração | Contratos principais V-SRC; runtime e concorrência pendentes |
| Relatórios, painel, equipamentos nativos e legado | Relatórios e painel V-SRC; entidades legadas V-SCHEMA/INV; leitores/escritores restantes e execução pendentes |
| API | 47 handlers catalogados; dez controllers examinados por fonte; OpenAPI, dispatch e comportamento HTTP pendentes |
| Banco final e DER | V-SCHEMA: dicionário físico completo do snapshot, 75 FKs e diagramas por domínio; 503/574 campos com semântica consolidada; relações lógicas ampliadas, ainda não integrais |
| Manual operacional de cada tela e perfil | [Navegação/cadastros/OS](MANUAL_OPERACIONAL_UI.md) e [operações especializadas](MANUAL_OPERACOES_ESPECIALIZADAS.md) e [estoque/administração/cliente](MANUAL_ESTOQUE_ADMIN_CLIENTE.md) V-SRC; mensagens, capturas e validação pendentes |
| Operação, implantação e recuperação | Pendente de evidência sanitizada reproduzível |
| Testes e aceite | Inventário, 22 vínculos gerais, 41 focais nos módulos críticos e 30 de segurança/portal e 18 de operação e 28 de relatórios/interface (podem sobrepor), plano de 67 famílias; trace integral e execução pendentes |
| Desempenho, acessibilidade, disponibilidade, ADR | [RNF-01](REQUISITOS_NAO_FUNCIONAIS.md) V-SRC/propostas; [ADR-CAND](DECISOES_ARQUITETURA_MAPOS7.md) candidatos, metas e validações pendentes |

## 4. Regras de manutenção

- Registrar SHA, fonte e natureza da evidência ao alterar requisito.
- Manter um catálogo de IDs estáveis; dividir requisitos quando houver condições realmente diferentes.
- Não inferir schema final do SQL inicial. Registrar relações físicas e lógicas separadamente.
- Não incluir tokens, senhas, dados pessoais, linhas de banco real ou valores de configuração privados.
- Não usar esta documentação em elaboração como autorização de implantação, correção de código ou migração para outro projeto.
- O Supervisor Hermes forneceu o snapshot DOC-DB-01 por extração de metadados, sem alteração de produção. O dicionário foi gerado pelo GPT e verificado contra essa referência. A revisão técnica dos módulos e outras lacunas segue a [fila de validação](VALIDACAO_PENDENTE.md); não foi iniciada automaticamente.

A documentação será considerada completa somente com os critérios de cobertura e validação da fila satisfeitos ou resíduos explicitamente aceitos.
