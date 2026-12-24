# Atributos técnicos por tipo de equipamento — proposta de arquitetura

**Status: APROVADA em 24/12/2026 e IMPLEMENTADA** (branch `feat/tarefa-002-catalogo-tecnico`). O texto abaixo é a proposta original, preservada; o item 11 registra o que foi decidido e como ficou.

## 1. Estado da implementação (suspensa em 24/12/2026)

Branch `feat/tarefa-002-catalogo-tecnico`, base `95bc6df`, três commits locais (não enviados ao GitHub). Produção intacta.

Feito e testado (SQLite, 2.482 testes, PHPStan limpo; MySQL real com concorrência 7/7; ensaio com o backup real: conteúdo antigo das 60 tabelas idêntico, migration repetível):

- Códigos múltiplos tipados (`trifase_catalogo_codigos`) com pesquisa sem hífen, espaço ou caixa, zeros e sufixos preservados, estado e fonte opcionais.
- Identidade da referência: revisão e variante; guarda de duplicidade no banco (`chave_identidade` única) e na aplicação, com variante justificada; reaproveitamento de mesma chave em disputa simultânea.
- Código principal sincronizado com o campo legado na mesma transação.
- Listas editáveis (`trifase_catalogo_vocabulario`) para categoria, tipo, tecnologia, aplicação e função da placa.
- Retrato da referência por OS (`trifase_os_equipamentos.referencia`), sem reconstrução retroativa.
- Catálogo com busca e filtros, ficha, cadastro individual, tela das listas, integração com OS, Nova OS e garantia, menu.

Aberto:

- **Defeito não resolvido:** a primeira rodada de navegador falhou ao abrir o catálogo no laboratório (`CI_Model not found` ao carregar o modelo antes do loader). Há uma correção no controlador, mas ela não foi confirmada no navegador. Reproduzir primeiro na retomada.
- Roteiro de navegador (`testes/tarefa-002/navegador.py`, 40 verificações) escrito e ainda não executado até o fim; capturas só do catálogo vazio.
- Proposta de classificação dos 17 modelos e revisão independente: pendentes.

## 2. O que muda com o complemento

Hoje `tecnologia`, `aplicacao` e `funcao_placa` são colunas fixas em `trifase_equipamento_modelos`, com listas pensadas para climatização. Pelo complemento, elas passam a ser **atributos do tipo "Placa de ar-condicionado"**, como capacidade (BTU/h), firmware, EEPROM e plataforma. Nenhuma linha foi classificada nelas (0 de 17), e a migration `20261225010000` ainda não foi aplicada em produção, então ela pode ser reescrita sem migrar dados.

## 3. Alternativas

| Opção | Vantagens | Desvantagens |
| --- | --- | --- |
| **A. Coluna por atributo** | Simples de consultar | Migration a cada atributo novo; viola o requisito. Descartada |
| **B. Definições + valores tipados (recomendada)** | Sem migration por atributo; validação, unidade, ordem, ativação e filtro por tipo de dado; integridade por chaves estrangeiras; funciona em SQLite (testes) e MySQL | Mais tabelas; filtro faz `EXISTS` por atributo |
| **C. Coluna JSON no modelo** | Armazenamento simples | Filtro numérico e de lista exige coluna gerada por atributo; sem integridade referencial; a suíte roda em SQLite. Descartada |
| **D. Tabela por tipo** | Esquema rígido por tipo | Migration por tipo e por atributo; viola o requisito. Descartada |

## 4. Estrutura recomendada

Reaproveita `trifase_catalogo_vocabulario` (grupos `categoria` e `tipo_equipamento`, tipo dentro de categoria) e `trifase_catalogo_codigos`. Acrescenta três tabelas.

```
trifase_catalogo_vocabulario   categoria  1 ─── N  tipo_equipamento
        │ id                                          │ id (estável)
        │                                              │
        │                              N ──────────────┤
trifase_equipamento_modelos ── tipo_id (FK)            │ 1
   │ id, marca, modelo (código principal),             │
   │ revisao, variante, linha, chave_identidade        ▼
   │                                       trifase_catalogo_atributos
   │ 1                                       id, tipo_id (FK), chave, rotulo,
   ├────── N  trifase_catalogo_codigos       tipo_dado (texto|numero|lista|booleano),
   │            (inalterada)                 unidade, obrigatorio, filtravel,
   │                                          ordem, ativo
   │ 1                                          │ 1                  │ 1
   └────── N  trifase_catalogo_valores ── N ────┘                    │
                 id, modelo_id (FK),                                  ▼ N
                 atributo_id (FK),                          trifase_catalogo_opcoes
                 valor_texto, valor_busca,                    id, atributo_id (FK), chave,
                 valor_numero, valor_booleano,                rotulo, ordem, ativo
                 opcao_id (FK, NULL)
                 UNIQUE (modelo_id, atributo_id)
```

Mudanças nas tabelas atuais: `trifase_equipamento_modelos` ganha `tipo_id` (FK) e perde `categoria`, `tipo_equipamento`, `tecnologia`, `aplicacao` e `funcao_placa`. A categoria é derivada do tipo, sem duplicar. O retrato por OS (`referencia`, JSON) passa a incluir o tipo e os atributos **com o rótulo e a unidade da época**; renomear ou desativar um atributo nunca altera uma OS antiga.

Regras:

- **Exclusão:** todas as chaves são `RESTRICT`. Definições nunca são apagadas, só desativadas.
- **Validação no servidor:** o atributo precisa pertencer ao tipo atual; número decimal válido; opção da lista ativa e do próprio atributo; booleano 0/1; texto até 255; atributos desconhecidos são recusados.
- **Atributo em uso:** `tipo_dado` e `unidade` ficam imutáveis, para não mudar silenciosamente o significado dos valores. Opções podem ser acrescentadas e desativadas.
- **Desativar:** o atributo some das novas telas e filtros, mas os valores continuam gravados e visíveis na ficha, marcados como inativos.
- **Obrigatoriedade:** configurável, **padrão desligada**, e só vale no cadastro completo de uma referência nova. O cadastro rápido pela OS não a exige, e uma referência antiga nunca fica impedida de ser editada.
- **Troca de tipo com valores preenchidos:** exige confirmação listando o que não existe no novo tipo. Os valores **não são apagados**: ficam preservados e aparecem na ficha como "atributos de outro tipo"; se o tipo voltar, reaparecem. Não há mapeamento automático entre tipos.
- **Pesquisa:** os filtros do tipo escolhido aparecem na lista (lista, faixa numérica, sim/não, texto) e atributos de texto marcados como pesquisáveis entram na busca livre, normalizada como os códigos. Índices por `(atributo_id, valor_numero)`, `(atributo_id, opcao_id)` e `valor_busca`.
- **Histórico:** alterações de valores e de definições usam a tabela de eventos já existente (`trifase_cadastros_eventos`): antes e depois, motivo, usuário, versão e chave de operação idempotente.
- **Concorrência:** valores são gravados sob a trava da linha da referência e a versão do histórico, como já ocorre com os códigos.
- **Sem duplicação:** PCB e Part Number ficam nos códigos; marca, revisão, variante e linha ficam nos campos universais. Esses itens do exemplo do proprietário não viram atributos.

## 5. Interface e configuração

- **Cadastro e ficha:** ao escolher o tipo, a tela busca os atributos daquele tipo (um endpoint e um módulo JS) e os mostra na ordem configurada, com unidade. A mesma peça serve ao cadastro, à ficha e às telas de OS.
- **OS, Nova OS e garantia:** mantêm marca e código obrigatórios e passam a oferecer o tipo e os atributos como "Dados técnicos opcionais", sem obrigar nada. Proposta: incluir os atributos só se o custo de manutenção do JS ficar baixo; senão, apenas o tipo.
- **Configuração administrativa básica (viável na T002, permissão `cSistema`):** uma tela "Tipos e atributos" para criar categorias e tipos, e para criar, ordenar, desativar e editar atributos e opções, com histórico. Sem construtor de formulários, sem plugins, com quatro tipos de dado fixos.
- **Sementes:** categorias e tipos pré-cadastrados **sem atributos**, exceto "Placa de ar-condicionado": aplicação (lista), tecnologia (lista), função da placa (lista), capacidade em BTU/h (número), firmware (texto), EEPROM (texto) e plataforma eletrônica (texto). Os demais exemplos (placa-mãe, fonte ATX, notebook, inversores) ficam para o administrador criar pela tela; isso também valida a configuração. Os exemplos do proprietário são ilustrativos, não uma lista definitiva.

## 6. Preservação dos dados existentes

- A migration da T002 não foi aplicada em produção e será reescrita, não acrescentada. Nenhuma linha existente muda: os 17 modelos, as 20 unidades, os 25 vínculos e as 8 correções ficam idênticos, e os 17 códigos principais são criados a partir do texto atual.
- Os 17 modelos continuam sem tipo e sem atributos. Só recebem classificação depois de uma proposta aprovada pelo proprietário.
- Mantém-se o ensaio da migration em cópia restaurada de backup, comparando o conteúdo das tabelas antigas antes e depois, e repetindo a migration.
- Recuperação: o código anterior continua funcionando com o banco migrado, pois só há colunas e tabelas novas. Duplicidades criadas pelo código antigo depois de usar as novas funções não são consideradas inofensivas e seriam conferidas.

## 7. Impacto no que já foi feito

| Área | Reaproveita | Altera |
| --- | --- | --- |
| Migration | Códigos, índices, vocabulário, retrato por OS, chaves de identidade | Remove as 5 colunas fixas, acrescenta `tipo_id`, atributos, opções e valores |
| Modelos | Códigos, identidade, duplicidade, sincronização do principal, busca | `classificar()` encolhe para tipo e linha; novos métodos de atributos, validação, filtros e retrato |
| Controlador | Catálogo, novo, código, permissões, menu | Endpoint de atributos; ações de configuração; troca de tipo com confirmação |
| Views e JS | Lista, ficha, novo, campos opcionais | Campos dinâmicos por tipo; filtros dinâmicos; tela "Tipos e atributos"; módulo de atributos |
| Testes | Cerca de 80% dos 16 testes do catálogo, as provas de concorrência e o ensaio com backup | Reescrever os testes de classificação; acrescentar testes de atributos, troca de tipo e configuração |

## 8. Esforço e cronograma

Volume atual da T002: 39 arquivos, cerca de 1.600 linhas (1.100 de aplicação, 400 de teste). Complemento estimado: **+700 linhas de aplicação e +550 de teste**, ou seja, cerca de **40% a mais**. É estimativa, não compromisso.

| Fase | Conteúdo | Observação |
| --- | --- | --- |
| 0 | Aprovação desta arquitetura e das decisões do item 9 | Aguarda o proprietário |
| 1 | Reproduzir e corrigir o defeito aberto; reescrever a migration; modelo de atributos, validação e testes | Base de tudo |
| 2 | Catálogo: cadastro e ficha dinâmicos, filtros por atributo, troca de tipo com confirmação | |
| 3 | Configuração administrativa "Tipos e atributos" | Pode ser entregue por último sem bloquear a fase 2 |
| 4 | Integração com OS, Nova OS e garantia; retrato com atributos | |
| 5 | Ensaios em MySQL (concorrência e backup real) e navegador (claro, escuro e celular) | |
| 6 | Revisão independente do Sol, proposta dos 17 modelos e relatório | Aguarda aprovação para merge e implantação |

## 9. Riscos e decisões pendentes

Riscos técnicos:

- Filtros dinâmicos aumentam as consultas com `EXISTS`; o volume do catálogo é pequeno e há índices, mas haverá medição.
- O formulário dinâmico exige JS novo e testes de navegador. É o ponto de maior risco de regressão visual.
- A tela de configuração concentra regras de imutabilidade e deve ter testes de recusa.
- A reescrita da migration só é segura porque ela nunca foi aplicada em produção; isso será reconferido antes de implantar.

Decisões de negócio que dependem do proprietário:

1. **Obrigatoriedade:** confirmar o padrão desligado e a regra de que só vale no cadastro completo de referência nova, nunca no cadastro rápido da OS.
2. **Atributos nas telas de OS:** mostrar o tipo e os atributos como opcionais nas três telas, ou só o tipo.
3. **Tipo legado:** manter "O que foi recebido" (placa, celular, outro) como está, ao lado do novo "Tipo de equipamento".
4. **Plataforma eletrônica, firmware e EEPROM:** ficam como atributos de texto livre na T002, sem gestão detalhada, e a plataforma vira entidade relacionada na Tarefa 003.
5. **Tensões e faixas:** guardar mínimo e máximo como atributos numéricos separados (como "tensão de entrada mín. e máx.") ou como texto; nesta etapa, sem tipo de dado "faixa".
6. **Sementes:** só "Placa de ar-condicionado" com atributos, os demais tipos sem atributos até o administrador criá-los.

## 10. Ponto exato de retomada

**Suspensa em 24/12/2026. Só retomar com autorização do proprietário.** Base `95bc6df` (produção e `v5-trifase`); a branch não foi mesclada e nada foi implantado.

1. Aprovação da arquitetura acima e das seis decisões do item 9. Sem ela, nenhuma linha do complemento deve ser escrita.
2. Reproduzir o defeito aberto: abrir `trifase_cadastros/catalogo` no laboratório (erro `CI_Model not found`; correção tentada em `Trifase_cadastros::__construct`, não confirmada). Em seguida, executar o roteiro de navegador até o fim.
3. Reescrever a migration `20261225010000` (ela nunca foi aplicada em produção; reconferir isso antes) conforme o item 4.
4. Seguir as fases do item 8.

Material local fora do repositório, em `testes/tarefa-002/`: `lab.sh` (laboratório MySQL com dados fictícios), `mysql.php` (provas de concorrência e leitura do backup restaurado), `navegador.py`, `ensaio.sh` e `catalogo-foto.php` (ensaio da migration em cópia do backup, sem rede), `run.sh` (PHP offline em contêiner) e um pacote de segurança da branch. O ensaio com backup exige restaurar o backup criptografado de produção em uma cópia temporária e apagá-la depois. Nenhum backup, banco ou credencial está no repositório.

Estado verificado antes de suspender: 2.482 testes sem falhas, PHPStan limpo, escape sem novos itens, MySQL 7/7. Pendências: defeito acima, 40 verificações de navegador a executar, proposta de classificação dos 17 modelos e revisão independente do Sol.

## 11. Aprovação e implementação (24/12/2026)

Aprovada a arquitetura de definições, opções e valores em três tabelas adicionais, reaproveitando vocabulário e códigos. Decisões do proprietário sobre os itens do 9:

1. **Obrigatoriedade:** configurável, desligada por padrão, só no cadastro técnico completo; nunca no cadastro rápido da OS e nunca retroativa.
2. **Atributos nas telas de OS:** opcionais nas três telas (OS, Nova OS e troca em garantia), em seção expansível "Informações técnicas complementares". Ao escolher uma referência existente, os dados aparecem sem repetir o preenchimento e **não são editáveis na OS**, para não alterar o cadastro usado por outros clientes.
3. **"O que foi recebido":** mantido, separado do tipo de equipamento.
4. **Plataforma, firmware e EEPROM:** atributos de texto; a plataforma vira entidade na Tarefa 003.
5. **Tensões e faixas:** atributos numéricos com unidade; faixas pesquisáveis como mínimo e máximo separados. Sem tipo de dado de faixa.
6. **Sementes:** ar-condicionado, placa-mãe, placa de notebook, fonte ATX, inversor solar e inversor de frequência; atributos opcionais e configuráveis; sem equipamentos fictícios e sem classificar os 17 modelos existentes.

Implementado: modelos `Trifase_catalogo_atributo_model` (tipos, definições, opções, valores, validação e filtros) e `Trifase_catalogo_model` (referências, códigos, identidade, busca, dados técnicos com troca de tipo); telas do catálogo, cadastro, ficha, "Tipos e atributos" (permissão `cSistema`) e o endpoint `campos`. Estrutura final e verificações em [IMPLANTACAO_E_RECUPERACAO.md](IMPLANTACAO_E_RECUPERACAO.md).

Defeitos encontrados e corrigidos durante a verificação (rastreabilidade):
- `require_once` de modelo no topo de um controller causava `CI_Model not found` em execução real (mascarado pelo PHPUnit). Corrigido; há teste-guarda contra a classe de defeito.
- Item de menu aparecia mesmo com a flag desligada (link para 404). Passou a respeitar a flag.
- Ids de HTML duplicados no seletor de tipo. Corrigido.
- Trocar de tipo na ficha carregava campos vazios e **apagaria** valores guardados ao salvar. Corrigido: a ficha pré-preenche os valores já gravados do tipo escolhido.
- O módulo de validação do front, aplicado a um `div`, bloqueava os envios da tela "Tipos e atributos". Aplicado a cada `form`.

Revisão independente (Sol, 24/12/2026) sobre `b288d0ea`: NÃO CONFERE, com 1 bloqueante, 7 importantes e 1 menor, todos tratados na sequência. Correções: (bloqueante) código principal e busca com 100/120 caracteres contra 160 do campo legado, agora 160 em todo o fluxo; (importantes) bytes do replay de OS e de troca preservados quando não há dado técnico novo; edição de atributo numérico em uso preserva a unidade; decimais voltam ao formulário com vírgula e `0,125` é aceito; criação simultânea não invalida a transação da OS (upsert que não gera erro de chave) e o caso de instantâneo antigo termina em aviso limpo; matriz de flag alinhada nas telas de OS; reatribuição de referência de outra revisão após retorno ao código antigo recusada; configuração e histórico na mesma transação; (menor) busca literal com apóstrofo.
