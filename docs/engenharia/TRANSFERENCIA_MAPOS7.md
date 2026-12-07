# TRANS-01 — Matriz de transferência de conhecimento e dados para MapOS 7

Baseline MapOS 5 d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Estado PROPOSTA, rastreável a V-SRC/V-SCHEMA; não é schema, ADR aprovado, implementação, homologação ou autorização de migração. Fonte [índice](README.md), [A7-01–14](DECISOES_ARQUITETURA_MAPOS7.md), [fila COR-5](FILA_CORRECOES_MAPOS5.md). Separar comportamento existente, defeito condicional, regra desejada e escolha de arquitetura.

## 1. Transferir regras e invariantes, não copiar código ou schema sem revisão

| Domínio / candidato | Conhecimento a preservar | Decisão pendente e oráculo de aceite |
|---|---|---|
| OS e atendimento A7-01/12 | Identidade da OS, cliente, técnico, estados técnicos, comerciais, financeiros e retirada separados | Política de transições e visão agregada; casos positivos/negativos de finalizar, cancelar, faturar, entregar; CAN-G01/UI-G01 |
| Orçamento A7-02 | Versões, conteúdo/hash, autoria, aprovação/rejeição, regularização e histórico | Não reconstituir aprovação por status atual; conferir versão e ator, replay, alteração de catálogo e histórico; ORC-G01 |
| Estoque e custos A7-03 | Movimento efetivo, origem, linha, custo histórico e saldo reconciliável; quantidade fracionária de serviço | Não inventar baixa ausente de vínculo; política de legado e ajuste auditável; EST-G01/ACH-001/006 |
| Financeiro e vendas A7-04 | Identidade de obrigação e recebimentos, descontos, estorno/retificação; total em centavos conforme moeda | Conciliar por origem e vínculo, nunca por descrição solta; não somar projeção como nova receita; FIN-G01/ACH-050 |
| Gateway A7-04/08 | Identidade externa com provedor/conta/ambiente, status externo separado de baixa | Configuração de destino, política consulta/webhook, autenticidade/replay e reconciliação; ACH-008/009/010/053, somente fake |
| Equipamento e garantia A7-05 | Identidade física, modelo, retrato de entrada, raiz de garantia, troca e reembolso | Não fundir por serial/nome sem prova; retorno não reinicia prazo por si; RET-G01 |
| Autorização e API A7-06/07 | Capacidades, posse, estado, revogação, proteção de administração e saída por campo | Comandos de domínio comuns; definição de expiração/último admin, política por canal; AUTH-G01/ACH-005/030/044 |
| Portal A7-08 | Projeção publicada, versão, acesso limitado, mídia e revogação | Não publicar observação interna nem transportar sessão antiga; POR-G01 |
| Storage A7-09 | Identidade do arquivo, vínculo, hash, tamanho, miniatura e política de acesso | Manifesto antes/depois e recuperação idempotente; ACH-016/051, MIG-S01–05 |
| Instalação e recuperação A7-10 | Schema, índices, FKs, versão, armazenamento, backup recuperável | Comparar instalação/upgrade/restore isolados, gate de readiness não só timestamp; MIG-G01/OPS-G01/ACH-039/040/045/052 |
| Relatórios A7-11 | Definição da população, período, bruto/líquido e baixa | Métricas de caixa/vencimento explícitas, consulta/exportação comparável; REL-G01/ACH-019–026/041 |
| Qualidade A7-13 | Rastreabilidade requisito→oráculo→resultado; revisão independente | Reusar suíte útil, completar casos negativos, ambiente real seletivo; [QA-PLAN](TESTES_MELHORIAS.md) |

## 2. Disposição preliminar de dados e estruturas legadas (A7-14)

| Grupo | Preservação na origem | Destino condicionado à prova |
|---|---|---|
| marcas/equipamentos/equipamentos_os | Manter IDs, referências, atributos e históricos | Mapear catálogo/unidade/retrato só com identidade e propriedade; resolver relações de cliente/OS divergentes; não unir automaticamente |
| categorias/contas | Manter referências e saldo existente como dado legado | Classificação, conta e saldo somente após política de origem/derivação e reconciliação; ausência de consumidor não autoriza exclusão |
| os_financeiro/os_recebimentos | Manter histórico e vínculo por PK, estorno e chave | Investigar equivalência/duplicidade com família Trifase; não fabricar recebimento nem duplicar valor |
| os_revisoes_orcamento | Manter JSON/texto e autoria original, tratar como conteúdo não confiável | Validar formato/versão; distinguir revisão histórica de aprovação; não inventar hash ou decisão retroativa |
| os_tokens_publicos | Proteger como material sensível, sem consultar tokens reais | Não reativar ou transportar token antigo automaticamente; decidir revogação/reemissão após política e verificação |
| 11 campos residuais não legados | Preservar na origem e caracterizar valor/projeção em fixtures | Não promover a requisito pela nomenclatura; oráculos do [dicionário](banco/SEMANTICA.md), recortes 7/10/11 |
| Sessões, refresh, recuperação, rate limit | Separar estrutura temporária e credenciais de dados permanentes | Não transportar sessões/tokens ativos como registros normais; definir autenticação/reativação e proteção de material sensível; não impor perda de acesso sem plano |

59 nomes esperados estaticamente pela instalação versus 63 no snapshot. Quatro tabelas excedentes sem origem nominal no conjunto de 70 migrations. LEG-T01/02 permanecem abertos. Os 71 campos residuais não são removidos nem declarados inativos.

## 3. Gates de aceitação da transferência (proposta)

1. **T7-G01 — Identidade:** manifesto por entidade, chave origem→destino, cardinalidade, decisão preservar/transformar/quarentena/não transportar, justificativa e versão de regra; 100% de registros do recorte autorizado classificados, inclusive recusas; não ler produção nesta etapa.
2. **T7-G02 — Reconciliação:** totais independentes em centavos por obrigação, pagamento/estorno e período; saldo por produto/razão; referências, proprietário, retratos e arquivos por hash. Diferença não explicada bloqueia corte, não criar ajuste artificial para zerar divergência.
3. **T7-G03 — Integridade:** instalação/upgrade/restore em MySQL descartável conforme [MIG-001](MIGRACAO_INTEGRIDADE.md); constraints, nulabilidade, charset/escala e versão comparadas; órfãos sintéticos e estados inválidos entram em diagnóstico, não exclusão automática.
4. **T7-G04 — Segurança:** nenhum segredo ou token ativo em manifesto/exportação/log; dados mínimos por perfil; teste de destino externo com fake; definir reemissão de credenciais e acesso antes do corte.
5. **T7-G05 — Retomada:** repetir lote, interromper após escrita e antes de checkpoint, refazer com identidade idempotente; comparar bytes e estado, simular rollback/restauração; preservar origem até aceite e autorização.
6. **T7-G06 — Revisão:** aprovar política do negócio, ADR de destino e resultado de ensaio com revisão independente; registrar divergências MapOS 5 em COR-5, não transportar defeito como requisito; nenhuma implantação por aceite documental isolado.

Nenhum teste executado. Não há mapeamento coluna a coluna de destino porque o schema MapOS 7 não foi aprovado nesta rodada. Gate proposto não equivale a requisito aceito; evitar complexidade antes de avaliar necessidade e custo.

## 4. Complemento de transferência — aprendizado das jornadas e recuperação (07/12/2026)

Preservar A7-01–14 e gates anteriores; não é ADR aprovado, autorização para iniciar o MapOS 7 ou nova obrigação de implementar tudo na V1. Referências: [ARQ](ARQUIVOS_ARMAZENAMENTO.md), [ADM](ADMINISTRACAO_OPERACOES.md), [QA-OPS](TESTES_OPERACAO_RECUPERACAO.md), [ORC](ORCAMENTO_PUBLICACAO.md), [FIN](FINANCEIRO_OS.md), [ACHADOS](ACHADOS_REVISAO.md). O planejamento vigente do MapOS 7 já prevê arquivo privado, checksum, restauração, concorrência real, idempotência e vínculos com ciclos independentes; especificar detalhes no G0, sem antecipar infraestrutura.

| Candidato | Aprendizado transferível / proposta técnica revisável |
|---|---|
| A7-09 | Separar identidade do registro, vínculo autorizado, nome original, localização e integridade dos bytes. Avaliar SHA-256 em fluxo de upload/restore como checksum persistido; não usar hash como credencial ou autorização. Deduplicação física é opcional, condicionada a benefício e isolamento; remover vínculo não apaga outro legítimo. Não deduzir nome original de nome aleatório legado. |
| A7-10/13 | Backup completo é conjunto coerente banco + storage + configuração/material de recuperação protegidos. Manifesto de versão/schema e arquivos com tamanho/checksum, restore em destino independente, nova sessão e acesso aos bytes originais. SQL e formato estrutural nativo para recuperação, CSV/JSON para intercâmbio se necessário. Provar recuperação ordinária primeiro; ampliar automação e falhas segundo risco. Não transportar permissividade de datas zero como política nova sem migração explícita. |
| A7-01/02/03/04 | Aprovação de versão não gera recebimento ou entrega nem duplica baixa de estoque (098 focal); pagamento parcial/total, projeção reconciliada, finalização, previsão, garantia e entrega são fatos distintos (092 focal). Não combinar as duas fixtures como uma prova ponta a ponta. |
| A7-01/04/06/13 | Projetar controle de edição concorrente (avaliar versão de registro e conflito explícito), transações e restrições para dinheiro/estoque, idempotência para reenvios; não introduzir mecanismo distribuído sem requisito. Casos com duas conexões no motor alvo; política de resolução de conflito a definir. |

A 093 demonstra portabilidade condicionada do dump e não prova restauração física; 099 em preparação, resultado ND. As propostas não alteram o MapOS 5 nem a contagem conservadora 28/55. Reutilizar oráculos qualificados sob premissas válidas e revisar deltas materiais; não copiar todo o laboratório nem reexecutar evidência somente para gerar documentação.
