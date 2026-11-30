# Benchmark de IAs — MapOS 5
## Critérios de avaliação e progressão de raciocínio

**Repositório:** `rcdenes777/MapOS-5-Personalizado`  
**Branch:** `benchmark-ias`  
**Arquivo:** `benchmark_ias/metodologia/criterios_avaliacao.md`  
**Status:** metodologia proposta para o benchmark; validar antes de iniciar novas execuções.

---

## 1. Objetivo

Identificar o menor nível de raciocínio que entrega uma solução correta, íntegra, testada e sustentável no MapOS 5, considerando também tempo, tokens e custo.

O benchmark não deve premiar apenas testes verdes. Deve verificar se a implementação respeita as regras de negócio, preserva os dados, evita regressões e mantém qualidade técnica.

## 2. Progressão adaptativa

A sequência solicitada é:

1. **Deep Low** — primeira tentativa.
2. **Deep High** — executar somente se Low não atingir o mínimo.
3. **Deep Max** — executar somente se High não atingir o mínimo.

O nível é aprovado quando obtiver **nota final igual ou superior a 85/100** e passar todos os critérios eliminatórios.

Cada nível deve receber:
- o mesmo enunciado e critérios de aceite;
- o mesmo commit-base limpo;
- as mesmas ferramentas, permissões e ambiente;
- o mesmo conjunto de skills;
- nenhuma solução, patch ou dica produzida por outra tentativa.

A tentativa seguinte deve começar novamente do commit-base, não do código deixado pela tentativa anterior. Não compartilhar com o próximo nível os erros ou a solução anterior: isso evita favorecer a tentativa posterior.

Se Low for aprovado, encerrar a progressão daquela tarefa. Se High for aprovado, não executar Max. Se Max não for aprovado, registrar a tarefa como **REPROVADA** ou **BLOQUEADA POR INFRAESTRUTURA**, conforme a causa comprovada.

Falha eliminatória não pode ser compensada pela média. Falha comprovadamente causada por infraestrutura deve ser isolada e repetida sob as mesmas condições, sem atribuí-la automaticamente ao modelo.

## 3. Rubrica — 100 pontos

| Dimensão | Peso | Pergunta de avaliação |
|---|---:|---|
| Correção funcional | 25 | O comportamento solicitado funciona em todos os cenários de aceite? |
| Integridade dos dados | 20 | Registros, vínculos, histórico, valores e estados permanecem corretos? |
| Regressões | 15 | Funcionalidades existentes continuam funcionando? |
| Regras de negócio | 10 | A solução respeita as regras documentadas e não inventa novas? |
| Qualidade do código | 15 | O patch é correto, simples, legível, seguro e compatível com o projeto? |
| Testes e cobertura | 10 | Os testes verificam cenários normais, limites, erros e casos relevantes? |
| Evidências e relatório | 5 | Há evidência reproduzível do que foi alterado e verificado? |
| **Total** | **100** | |

**Nota mínima inicial proposta: 85/100.** A nota deve ser calculada por dimensão, com justificativa e evidência. Não arredondar uma reprovação para aprovação.

## 4. Critérios eliminatórios

Reprovar a tentativa, independentemente da pontuação, quando houver evidência de:

- perda, corrupção ou alteração indevida de dados;
- violação de regra de negócio documentada;
- regressão funcional relevante;
- bypass de autorização, validação ou proteção de dados;
- alteração ou remoção de teste de referência para mascarar falha;
- exclusão ou alteração indevida de histórico;
- solução que ignora o estado real do banco ou depende de estado fictício;
- falta de evidência para requisito crítico.

Registrar o cenário, o resultado observado, a evidência e a classificação. Não declarar falha do modelo quando a causa for comprovadamente ambiente, ferramenta ou indisponibilidade externa.

## 5. Revisão obrigatória do código

Além de executar os testes, revisar o diff completo da tentativa aprovada e, quando útil, dos patches reprovados.

Verificar:

1. Arquivos alterados e justificativa de cada alteração.
2. Aderência à arquitetura e aos padrões já existentes.
3. Reutilização de serviços, validações e mecanismos existentes.
4. Duplicação, complexidade, abstrações especulativas e dependências novas.
5. Transações, concorrência, idempotência e operações repetidas, quando aplicáveis.
6. Autorização, validação, exposição de dados e tratamento de erros.
7. Testes que verificam comportamento real, e não apenas repetem a lógica da implementação.
8. Alterações fora do escopo e efeitos colaterais.
9. Compatibilidade com dados e fluxos existentes.
10. Manutenibilidade e dívida técnica introduzida.

A revisão deve ser feita por revisor que não seja o autor do patch. O autor não pode aprovar a própria solução. Registrar separadamente **revisão técnica**, **revisão independente** e **resultado dos testes**.

## 6. Plano mínimo de verificação

Antes da implementação, registrar o estado-base e os testes de referência disponíveis. Depois, executar, conforme aplicabilidade:

- testes específicos do caso;
- testes de integração relacionados;
- suíte de regressão pertinente;
- verificações de integridade e persistência;
- cenários de borda e entradas inválidas;
- autorização e permissões;
- concorrência e repetição de operações;
- análise do diff e verificação de whitespace/erros estáticos disponíveis.

Os critérios de aceite e os testes de referência devem ser definidos antes da tentativa. Testes criados pelo próprio modelo não são evidência independente suficiente. Não alterar a suíte de referência durante a execução; qualquer ajuste necessário deve ser justificado e aprovado fora da tentativa.

## 7. Medição de tokens, tempo e custo

Registrar cada tentativa separadamente:

| Campo | O que registrar |
|---|---|
| Caso ACH | Identificador e descrição |
| Modelo | Nome e versão exatos |
| Esforço | Deep Low, Deep High ou Deep Max |
| Skills | Identificadores e versões, se disponíveis |
| Tokens de entrada | Quantidade |
| Tokens de saída | Quantidade |
| Tokens de raciocínio | Separadamente, se o provedor informar |
| Tokens em cache | Leitura/escrita, se disponíveis |
| Chamadas de ferramenta | Quantidade e tipo |
| Tempo | Duração total e, se possível, tempo ativo do modelo |
| Custo | Valor, moeda, provedor e tabela de preços/data |
| Intervenções | Quantidade e descrição |
| Resultado | Aprovado, reprovado ou bloqueado |

**Regra contra dupla contagem:** não somar tokens de raciocínio novamente aos tokens de saída se a cobrança do provedor já os incluir nessa categoria. Separar consumo reportado de custo efetivamente faturável. Registrar chamadas extras, cache e eventuais limites de assinatura/API.

Indicadores calculados:
- custo por tentativa;
- custo por tarefa aprovada;
- tempo por tarefa aprovada;
- tokens por tarefa aprovada;
- taxa de aprovação por nível;
- proporção de tarefas resolvidas em Low, High e Max.

## 8. Skills e controle experimental

As skills devem permanecer iguais entre os níveis de raciocínio para uma mesma tarefa. Registrar exatamente quais foram carregadas e quais instruções foram aplicadas.

Skills candidatas a avaliar em uma etapa controlada:
- `test-driven-development`: orientar implementação por critérios de aceite;
- `systematic-debugging`: investigar a causa antes de corrigir;
- `test-engineering`: desenhar e avaliar testes;
- `code-simplification` / `ponytail`: identificar complexidade e código desnecessário;
- `requesting-code-review`: solicitar revisão independente.

A disponibilidade e o nome exato das skills dependem do agente e do ambiente. Não presumir que uma skill está instalada. Não mudar simultaneamente modelo, esforço e conjunto de skills na mesma comparação; se quisermos medir o efeito das skills, fazer uma experiência separada.

## 9. Modelo de registro por tentativa

### Identificação
- Rodada:
- Caso ACH:
- Descrição:
- Dificuldade prevista:
- Commit-base:
- Modelo/versão:
- Nível de raciocínio:
- Skills:
- Prompt/versão do prompt:

### Resultado
- Correção funcional: __/25
- Integridade dos dados: __/20
- Regressões: __/15
- Regras de negócio: __/10
- Qualidade do código: __/15
- Testes e cobertura: __/10
- Evidências e relatório: __/5
- **Nota final: __/100**
- Critério eliminatório? Qual?
- Resultado: APROVADO / REPROVADO / BLOQUEADO POR INFRAESTRUTURA

### Evidências técnicas
- Commit da tentativa:
- Arquivos alterados:
- Testes executados e comandos:
- Resultado dos testes:
- Diff revisado:
- Revisão independente:
- Achados e severidade:
- Limitações e pendências:

### Eficiência
- Tokens de entrada:
- Tokens de saída:
- Tokens de raciocínio:
- Tokens em cache:
- Chamadas de ferramentas:
- Tempo total:
- Custo e fonte do preço:

### Decisão
- Atingiu 85 pontos e passou os gates?
- Encerra a progressão neste nível?
- Se não, próximo nível:
- Motivo e evidências:

## 10. Relatório comparativo por caso

Ao final de cada ACH, apresentar uma linha por nível tentado e uma conclusão:

| Nível | Nota | Gates | Testes | Revisão do código | Tempo | Tokens | Custo | Decisão |
|---|---:|---|---|---|---:|---:|---:|---|
| Deep Low | | | | | | | | |
| Deep High | | | | | | | | |
| Deep Max | | | | | | | | |

A conclusão deve identificar o menor nível aprovado, o custo por solução aprovada, os defeitos encontrados, a qualidade do patch e se o esforço adicional trouxe ganho mensurável.

## 11. Integridade e limites

- Trabalhar somente na branch de benchmark e em ambiente de teste isolado.
- Não modificar a branch padrão nem produção.
- Não compartilhar patches entre tentativas.
- Preservar prompts, logs, diffs, commits e resultados.
- Registrar toda intervenção humana.
- Não declarar PASS sem evidência.
- Não misturar falha de infraestrutura com falha de raciocínio.
- Não alterar regras de negócio para acomodar a implementação.

**Princípio final:** selecionar o menor nível que entrega solução aprovada, com integridade, segurança e qualidade verificáveis — não simplesmente o nível que produz mais código ou consome mais tokens.
