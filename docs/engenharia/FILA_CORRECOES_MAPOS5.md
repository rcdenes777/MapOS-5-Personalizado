# COR-5 — Fila de investigação e futuras correções do MapOS 5

Baseline de código: d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Inventário documental no checkpoint 5bca09e0c8e13129e8a9eea1e9c8a62a85212f03. Destino explícito: **corrigir o MapOS 5**, se cada defeito for confirmado, com testes e revisão antes de qualquer entrega. MapOS 7 recebe requisitos preventivos e decisões aprovadas, não cópia automática de patches. Esta fila é planejamento, não autorização de implementação, alteração de produção ou despacho ao Hermes.

Fonte de verdade de evidência: [ACHADOS_REVISAO](ACHADOS_REVISAO.md). Fonte de oráculos e prioridade P0/P1: [TESTES_MELHORIAS](TESTES_MELHORIAS.md). P0 indica ordem de validação, não prova de gravidade/exploração. Os títulos e IDs abaixo espelham o registro, sem reclassificar achado condicional como bug confirmado.

## 1. Fila completa (55 de 55)

Estado inicial do inventário: **V-SRC / ABERTO / reprodução pendente**. As exceções posteriores ACH-021, ACH-036, ACH-037, ACH-038, ACH-050, ACH-046, ACH-047, as atualizações focais ACH-039, ACH-043, ACH-025, ACH-054, ACH-018 A/B, ACH-052 A/B/C, ACH-017, ACH-030 e ACH-029, as consolidações 060 de ACH-001, ACH-022, ACH-032, ACH-033, ACH-034 e ACH-035 e as consolidações 061 de ACH-020, ACH-041, ACH-027, ACH-031, ACH-048, ACH-016, ACH-011 e ACH-045 (ACH-047 já contado) e as consolidações 062 de ACH-021, ACH-036, ACH-037, ACH-038, ACH-046 e ACH-050, além da consolidação 066 de ACH-034, estão detalhadas no [registro](ACHADOS_REVISAO.md) e na [validação](VALIDACAO_PENDENTE.md); trinta linhas qualificadas históricas (29 QUALIFICADO literal + 1 ABERTO com qualificação; não significam trinta fechadas) e 25 linhas ABERTO puras; os demais achados mantêm seu estado e proveniência, sem validação global. Nenhum merge ou deploy é alegado. Ordem dos pacotes proposta por dependência/risco; executar P0 primeiro dentro de cada recorte aplicável; não bloquear investigação independente por pacote anterior, mas não realizar atualização sem recuperação verificada. Alterações de política de negócio, segurança de recuperação, arquitetura ou produção exigem decisão do proprietário.

| Pacote | ID | Prioridade teste | Achado | Estado |
|---|---|---|---|---|
| REC-01 | ACH-039 | P0 | Backup exclui também a estrutura de tabelas temporárias, mas conserva versão de migrations | QUALIFICADO — aceito focal; compatibilidade legada parcial, integração pendente |
| REC-01 | ACH-051 | P0 | Migração de arquivos pode concluir com miniatura ou metadado inconsistente | ABERTO |
| REC-01 | ACH-052 | P0 | Migrations podem avançar sem confirmar índices de segurança e alterações decimais | QUALIFICADO — A/B/C aceitos focalmente; família integral permanece parcial |
| REC-01 | ACH-040 | P0 | Backup SQL não demonstra snapshot consistente entre tabelas durante gravações | ABERTO |
| REC-02 | ACH-003 | P0 | Rotação de refresh em operações distintas | ABERTO |
| REC-02 | ACH-004 | P0 | Política de senha inicial do cliente baseada em documento | ABERTO |
| REC-02 | ACH-005 | P0 | Desativação de grupo versus delegabilidade | ABERTO |
| REC-02 | ACH-012 | P0 | Consumo de token de recuperação e troca de senha não são atômicos | ABERTO |
| REC-02 | ACH-013 | P0 | Token de recuperação também está no corpo de e-mail persistido | ABERTO |
| REC-02 | ACH-014 | P0 | Incremento não atômico no limite de tentativas de autenticação | ABERTO |
| REC-02 | ACH-017 | P0 | Sessão web do cliente não possui a mesma revalidação do painel | QUALIFICADO — aceito focal 020R; sem integração |
| REC-02 | ACH-030 | P0 | Access token do operador não revalida expiração administrativa da conta | QUALIFICADO — 019R aceito focal; família parcial, sem integração |
| REC-02 | ACH-037 | P0 | Criação de operador pela API não aplica tamanho mínimo de senha | QUALIFICADO — aceite focal no POST mínimo de senha; uniformidade entre canais e integração pendentes |
| REC-02 | ACH-038 | P0 | Exclusão de usuário pela API ignora resultado da remoção | QUALIFICADO — ACEITE FOCAL 040 adjudicado pelo Supervisor; integração, engines desconhecidas e concorrência pendentes; sem produção |
| REC-02 | ACH-044 | P0 | Observações rotuladas internas são exibidas ao cliente autenticado e na impressão | ABERTO |
| REC-02 | ACH-045 | P0 | Template Nginx usado pelo Compose omite bloqueios de arquivos internos do arquivo estático | QUALIFICADO — paridade e runtime Nginx sintético; sem porta publicada, app/PHP-FPM ou produção |
| REC-02 | ACH-055 | P0 | Desafio web de 2FA não é vinculado à versão da credencial verificada | ABERTO |
| REC-03 | ACH-001 | P0 | Quantidade fracionária de serviço truncada no custo interno | QUALIFICADO — aceito focal no recorte definido e contado no técnico 28/55; modelo/schema/migração e browser provados, política de precisão/produção e integração pendentes |
| REC-03 | ACH-002 | P0 | Ordem de autorização e replay por canal de orçamento | ABERTO |
| REC-03 | ACH-006 | P0 | Estoque de venda condicionado à configuração atual, não à baixa histórica | ABERTO |
| REC-03 | ACH-007 | P0 | Venda, lançamento e cobrança podem divergir após alteração comercial | ABERTO |
| REC-03 | ACH-008 | P0 | Fronteira não atômica de cobrança externa | ABERTO |
| REC-03 | ACH-009 | P0 | Conversão de unidade de moeda na captura MercadoPago | ABERTO |
| REC-03 | ACH-053 | P0 | Destinos de notificação de pagamento fixos e não vinculados à instalação | ABERTO |
| REC-03 | ACH-010 | P0 | Pagamento externo e baixa contábil são registros separados | ABERTO |
| REC-03 | ACH-027 | P0 | PIX de compra usa o total de uma OS com o ID da venda | QUALIFICADO — aceito focal; integração/HTTP autenticado e produção pendentes |
| REC-03 | ACH-031 | P0 | PUT do cabeçalho da OS não aplica a mesma guarda de faturamento/edição | QUALIFICADO — aceito focal serial (013R); integração e validação além de SQLite/seams pendentes |
| REC-03 | ACH-032 | P0 | Edição de item pela API mantém valor líquido global calculado sobre itens antigos | QUALIFICADO — HTTP500/rollback aceitos focais; v4 opcional em 58abba0; concorrência/integração ampla e produção pendentes |
| REC-03 | ACH-033 | P0 | Resposta de inclusão de serviço/anotação consulta o último ID global | QUALIFICADO — parcial; adendo 008 inspecionado, concorrência real e integração pendentes |
| REC-03 | ACH-034 | P0 | Upload/exclusão de anexo API não passam pela guarda de estado técnico | QUALIFICADO — recorte HTTP real multipart TXT (066); imagem/miniatura, ramo 500 e concorrência/atomicidade FS+DB residuais; integração pendente |
| REC-03 | ACH-043 | P1 | Atalho de entrega após cancelamento depende da apresentação piloto sem verificar disponibilidade | QUALIFICADO — aceito focal somente navegação; execução relatada, limites de HTTP/escrita/compatibilidade pendentes |
| REC-03 | ACH-046 | P0 | Exclusão de OS verifica uma cobrança mas pode remover todas as cobranças associadas | QUALIFICADO — RED/GREEN em runtime cumulativo `a2ee901` (run `9lgMMH9hzb7c`/`49XzMbN1jyCY`); falha de consulta, concorrência/TOCTOU, suíte/PHPStan ND; produção e integração pendentes |
| REC-03 | ACH-050 | P0 | Exclusão de OS pela API não protege lançamento baixado como o painel | ABERTO — qualificação: controle HTTP 409 de fatura baixada no mesmo candidato/fixture `a2ee901`/run `49XzMbN1jyCY`; não prova integral; residual de fluxos financeiros, falhas, concorrência, produção e integração |
| REC-03 | ACH-054 | P0 | Cancelamento pode registrar saldo a receber sem criar obrigação em schema incompleto | QUALIFICADO — aceite focal limitado; rollback de escrita efetiva e cobertura de garantia pendentes |
| REC-04 | ACH-015 | P0 | Reserva concorrente de e-mails e falha durante envio | ABERTO |
| REC-04 | ACH-016 | P0 | Arquivo e metadados podem ficar dessincronizados | QUALIFICADO — matriz A/B/C/D/E com provas focais por fluxo; atomicidade FS+DB, concorrência e legado residuais |
| REC-04 | ACH-018 | P1 | Configuração administrativa sem garantia explícita de atualização integral | QUALIFICADO — A aceito focal; B bloqueado, integral parcial |
| REC-04 | ACH-049 | P1 | Upload múltiplo de anexos pode persistir parte do lote e responder erro global | ABERTO |
| REC-05 | ACH-019 | P1 | Receitas do MEI com critérios de desconto divergentes | ABERTO |
| REC-05 | ACH-020 | P1 | UNION do SKU pode eliminar linhas comerciais distintas | QUALIFICADO — UI/XLSX 071 + PDF 074 (rapid 3/300, target 2/200, control 1/100); outros formatos/vendas/concorrência pendentes |
| REC-05 | ACH-021 | P1 | Ordem de Tipo Desconto e Valor Com Desc. invertida na exportação financeira | QUALIFICADO — aceite focal XLSX em MySQL/HTTP; integração e cobertura residual pendentes |
| REC-05 | ACH-022 | P1 | Preço total SKU não utiliza subtotal líquido da linha | QUALIFICADO — parcial; métrica bruta/rótulo e PDF focal provados; requisito líquido e compatibilidade externa pendentes |
| REC-05 | ACH-023 | P0 | Política de visualização de valores diverge entre relatórios OS e SKU | ABERTO |
| REC-05 | ACH-024 | P0 | Busca rápida e completa aplicam critérios diferentes aos preços | ABERTO |
| REC-05 | ACH-025 | P1 | Dashboard API retorna contagens globais fora das guardas de módulos | QUALIFICADO — A+B aceitos tecnicamente no recorte; compatibilidade externa pendente, parcial no contador conservador |
| REC-05 | ACH-026 | P1 | Agenda e listagem de OS calculam totais legados por expressões diferentes | QUALIFICADO — aceito focal 074; integrado no candidato dd0145; concorrência/desempenho e política histórica ampla pendentes |
| REC-05 | ACH-042 | P0 | Ficha do cliente mostra dados de OS e vendas além das guardas das ações | ABERTO |
| REC-05 | ACH-041 | P1 | Relatórios reutilizam tabelas temporárias sem atualizar a população na mesma conexão | QUALIFICADO — aceito focal (skuCustom, osRapid/osCustom); integração/exportações pendentes |
| REC-06 | ACH-011 | P1 | Validação desigual de entrada parcelada e parcelas de valor zero | QUALIFICADO — A/B unitários + entrada/baixa sintética em MySQL; HTTP/browser parcial |
| REC-06 | ACH-028 | P1 | Atribuição automática de OS do cliente considera histórico, não elegibilidade atual | ABERTO |
| REC-06 | ACH-029 | P1 | Edição de cliente por API não recalcula pessoa_fisica ao alterar documento | QUALIFICADO — aceito focal; sem integração |
| REC-06 | ACH-035 | P1 | Validação de preço e estoque do catálogo API diverge do formulário web | QUALIFICADO — aceito focal; submit web, negativos via browser, concorrência e roles pendentes; codDeBarra é residual sem número, não ACH-018 (configuração administrativa) |
| REC-06 | ACH-036 | P1 | Cadastro de serviço busca o registro de resposta por expressão textual em vez do ID inserido | QUALIFICADO — aceito focal em MySQL/HTTP; readback nulo, concorrência e integração pendentes |
| REC-06 | ACH-047 | P1 | Edição de cliente, produto ou serviço inexistente pode retornar sucesso com result nulo | QUALIFICADO — focal cumulativo das três fatias (005/010/011); integração e HTTP/MySQL pendentes; ID já contado historicamente |
| REC-06 | ACH-048 | P1 | Criação de operador pela API não constrói resposta explícita quando o model retorna false | QUALIFICADO — handler SQLite/seams; HTTP autenticado, MySQL e integração pendentes |

## 2. Pacotes e dependências

| Pacote | Objetivo / critério de saída |
|---|---|
| REC-01 | Recuperação: backup/restauração completos em lab, schema e consistência comprovados. Primeiro gate para futura atualização; QA-020–024, ACH-039/040/051/052. |
| REC-02 | Identidade e acesso: autorização real por canal, revalidação, revogação, concorrência, credenciais e auditoria; proteção último admin. Segredos sintéticos. |
| REC-03 | Comercial: valor/custo/estoque/razão/histórico coerentes, idempotência e guardas; fake de gateway e nenhum pagamento real. |
| REC-04 | Arquivos, fila e configuração: efeito durável, rollback/reconciliação e entrega distinta de enfileiramento; cron nativo comprovado quando aplicável. |
| REC-05 | Relatórios e projeções: métricas explicitadas, fixtures em centavos, parser independente, autorização por campo, SQL em MySQL; decisões de política fiscal/visibilidade separadas. |
| REC-06 | Cadastro e integração: validar input, identidade da linha, resposta HTTP e efeito persistido; não alterar regra de atribuição/classificação sem decisão quando ambígua. |

As 29 observações de qualidade (QA-001–006, QA-009–031) ficam nos cinco documentos [geral](TESTES_RASTREABILIDADE.md), [core](TESTES_MODULOS_CRITICOS.md), [segurança/portal](TESTES_SEGURANCA_PORTAL.md), [recuperação](TESTES_OPERACAO_RECUPERACAO.md), [relatórios/interface](TESTES_RELATORIOS_INTERFACE.md). QA-007/008 são propostas adicionais, não lacunas confirmadas. Melhorar gates e oráculos junto à reprodução, sem confundir esses itens com 55 achados de produto. O plano contém 55 famílias ACH + 12 transversais, não 67 testes implementados.

## 3. Ciclo de cada correção futura

1. **ABERTO/V-SRC:** conferir fonte, SHA, aplicabilidade, flags, dependências, histórico e política; preparar fixture sintética com controle positivo e negativo isolado.
2. **REPRODUZIDO/V-LAB** ou **NÃO_REPRODUZIDO / INAPLICÁVEL / DECISÃO_PENDENTE:** anexar comando, versão, cenário, resposta e snapshots sanitizados. Não reproduzido não significa corrigido; decisão de encerrar exige evidência e justificativa.
3. **PATCH AUTORIZADO:** branch de correção isolada, alteração mínima, teste de regressão red→green no mesmo ambiente. Preservar contratos válidos, evitar refatoração indiscriminada e dados reais.
4. **REVISADO:** revisão independente de diff e oráculo, regressão adjacente, gates da suíte pertinentes (unitário, MySQL, HTTP/browser), nenhum skip crítico; verificar rollback/recuperação. Não chamar patch local de correção operacional.
5. **ACEITO EM LAB:** evidência de jornada, banco, estado, arquivos e efeitos externos fake; distinguir commit de artefato carregado. Atualizar somente o registro e fila após cada gate.
6. **PRODUÇÃO PENDENTE:** mudança/deploy somente com autorização específica, plano de backup restaurável e rollback, revisão do impacto, janela e verificações. Aceite operacional depende de evidência real autorizada.

Cada mudança de estado deve registrar ID, SHA antes/depois, fixture e oráculo, ambiente/flags, resultado, responsável/revisor, links de evidência e decisão. Não excluir IDs antigos, não trocar achado por contagem de testes. A documentação de engenharia permanece referência pinada; correções futuras geram revisão versionada e registro de divergências entre baseline e código novo.

## 4. Regra para MapOS 7

Extrair invariantes e contratos do MapOS 5, incluindo falhas evitadas; toda mudança deliberada de regra deve ter decisão explícita. Não aguardar correção de cada bug legado para projetar um contrato já compreendido; não tratar comportamento defeituoso como requisito. Priorizar comandos de negócio compartilhados, autorização por recurso, integridade de dinheiro/estoque, versões e evidência auditável, backup testado.

Nenhum comando de correção executado na publicação documental original. Posteriormente, ACH-021 foi reproduzido no controller com stubs e recebeu candidato em branch isolada; continua aberto para integração e implantação, conforme [registro](ACHADOS_REVISAO.md#ach-021--ordem-de-tipo-desconto-e-valor-com-desc-invertida-na-exportação-financeira) e [validação](VALIDACAO_PENDENTE.md#atualização-focal--ach-021). ACH-036 também foi reproduzido com fronteira HTTP stubada e recebeu candidato em branch isolada; segue aberto para integração ao baseline e implantação, conforme [registro](ACHADOS_REVISAO.md#ach-036--cadastro-de-serviço-busca-o-registro-de-resposta-por-expressão-textual-em-vez-do-id-inserido) e [validação](VALIDACAO_PENDENTE.md#atualização-focal--ach-036). ACH-038 também foi reproduzido no handler com dependências controladas e recebeu candidato em branch isolada; segue aberto para integração ao baseline e implantação, conforme [registro](ACHADOS_REVISAO.md#ach-038--exclusão-de-usuário-pela-api-ignora-resultado-da-remoção) e [validação](VALIDACAO_PENDENTE.md#atualização-focal--ach-038). ACH-037 teve reprodução focal do mínimo de senha e candidato publicado em ref isolado; segue aberto para integração e implantação, conforme [registro](ACHADOS_REVISAO.md#ach-037--criação-de-operador-pela-api-não-aplica-tamanho-mínimo-de-senha) e [validação](VALIDACAO_PENDENTE.md#atualização-focal--ach-037). ACH-050 também tem reprodução focal e candidato em ref isolado; segue aberto para integração e implantação, conforme [registro](ACHADOS_REVISAO.md#ach-050--exclusão-de-os-pela-api-não-protege-lançamento-baixado-como-o-painel) e [validação](VALIDACAO_PENDENTE.md#atualização-focal--ach-050). ACH-046 também tem reprodução focal e candidato em ref isolado; segue aberto para integração e implantação, conforme [registro](ACHADOS_REVISAO.md#ach-046--exclusão-de-os-verifica-uma-cobrança-mas-pode-remover-todas-as-cobranças-associadas) e [validação](VALIDACAO_PENDENTE.md#atualização-focal--ach-046). ACH-046 e ACH-050 alteram o mesmo hunk de `index_delete`: integrar preservando ambas as guardas antes de qualquer mutação; nenhum merge foi feito. A fila documental permanece aberta.

### Refinamento REC-03 — SEM-REV S02A

ACH-007 inclui reabertura indireta de venda cancelada pelo financeiro nativo, sem débito de estoque; ACH-046 inclui venda, além de OS web/API; ACH-050 inclui exclusão de fatura de venda e exclusão nativa por dLancamento, além de OS API. Os três ficam ABERTOS P0 (ACH-046 e ACH-050 com qualificações focais posteriores); preservar famílias e critérios originais, adicionar variantes específicas em QA-PLAN. Não há novos IDs, autorização de patch nem política de retenção aprovada.

### Refinamento REC-02 — SEM-REV S03
ACH-030 incorpora variantes de mudança de exigir_2fa e grupo inativo em principal API existente, login/refresh e endpoints sem guarda de capacidade. Mesmo eixo de revalidação administrativa por canal, não novo ID; separar oráculos e preservar Permission. ACH-055 continua distinto (desafio web antes de emissão).

### Refinamento da fila — SEM-REV S04
ACH-015 inclui remoção administrativa concorrente com worker já carregado, retorno de delete ignorado e rótulo de data mutável. Manter prioridade/família original, validar transporte fake e política de cancelamento, sem alegar envio real. ACH-018/019/024/025/026/041 e readiness permanecem abertos; nenhum novo ID.

## Sequência operacional de uso próprio — 07/12/2026
Esta seção orienta prioridade, não altera P0/P1 históricos nem autoriza execução. A [reconciliação atual](RECONCILIACAO_100.md) confirma 076/078/080 presentes por identidade de bytes no candidato d80976f8; não reaplicar os três patches. 075/ACH-051 parcial com RED material, 079/ACH-016 contraprova focal sem patch. Contador conservador de 100: 28/55, divergência 074 explícita; nenhum fechamento novo.

| Ordem | Recorte | Critério mínimo e fronteira |
|---|---|---|
| 1 | DSH-099 recuperação ordinária | Concluir preparação offline e revisão antes de runtime autorizado; SQL + storage, destino vazio independente, nova sessão, hash/download, origem preservada. Sem nova infraestrutura. |
| 2 | ACH-016/051/052, instalação/upgrade/arquivos | Reusar 079/075/078; verificar aplicabilidade da migração ao candidato e instalação pretendida; preservar fontes e rollback. Se a atualização exige migration não segura, bloqueio focal. Não reexecutar migration já aplicada em produção por curiosidade. |
| 3 | ACH-002/044/014/055, identidade e canais em uso | Confirmar configuração efetiva e guardas aplicáveis; proteger dados internos, sessão, autenticação e valores. Reusar evidência 080 no recorte aceito. Sem reabrir operações restritas ou ampliar canais não usados. |
| 4 | OS integrada: cancelamento/devolução/garantia/financeiro | Reusar provas ordinárias 085–092/098; testar somente riscos materiais residuais e interações ainda não provadas. Não confundir aprovação, pagamento, entrega e garantia. |
| 5 | Homologação de candidato exato | Instalação/reinício, smoke, backup local e externo protegido, recuperação e rollback demonstráveis, escopo de uso explícito; autorização do proprietário antes de produção. |

Vendas avulsas/102, API/gateways/portal não usados e escala avançada podem ser adiados somente quando indisponibilidade/desativação efetiva e ausência de dependência nos fluxos usados forem verificadas. Não retirar requisito crítico de segurança por baixo volume. Lista ampla histórica preservada para MapOS 7. Execução, revisão e autorização em mandatos próprios; nenhum start, deploy, dados reais, compra ou merge por esta publicação.
