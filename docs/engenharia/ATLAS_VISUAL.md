# Atlas visual de engenharia — MapOS 5 Personalizado

**Estado:** complemento documental, não homologação. Base documental fixa [4bdb021d](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia), de 07/12/2026. Os contratos históricos identificam baseline d2f9b2e0; complementos focais citam candidato d80976f8. Não extrapolar a commits locais não publicados, nem afirmar estado vivo.

## Como consultar

- [DER compacto](banco/DER.md): relações físicas e lógicas; [DER detalhado](banco/DER_DETALHADO.md): campos e tipos exatos do snapshot por domínio; [dicionário físico](banco/README.md): detalhes canônicos.
- [Arquitetura](ARQUITETURA_SEGURANCA.md), [OS](ORDENS_SERVICO.md), [orçamento](ORCAMENTO_DECISAO.md), [financeiro](FINANCEIRO_OS.md), [cancelamento](CANCELAMENTO_OS.md) e [entrega](ATENDIMENTO_ENTREGA.md) já contêm diagramas próprios. Reusar, sem substituir os contratos.
- Este atlas acrescenta vistas transversais para navegação, revisão e planejamento; não é nova autoridade. Ler o contrato vinculado antes de alterar produto. Evidência V-LAB permanece focal, V-SRC é leitura estática, PROPOSTA não é prova.

**Leitura visual:** diagramas largos são consultáveis com zoom; para celular prefira as vistas por domínio e o dicionário tabular. O Mermaid é a fonte editável, não um desenho independente.

## 1. Mapa de dependências de domínio

Síntese conceitual, não grafo de chamadas PHP. Arestas representam vínculos de dados ou efeitos descritos nos contratos, não ordem cronológica; não significam que todas as flags estão ativas. Fontes: [arquitetura](ARQUITETURA_SEGURANCA.md), [OS](ORDENS_SERVICO.md), [equipamentos](EQUIPAMENTOS_CADASTROS.md), [itens](ITENS_CATALOGO.md), [estoque](ESTOQUE_CUSTOS.md), [orçamento](ORCAMENTO_PUBLICACAO.md), [financeiro](FINANCEIRO_OS.md), [entrega](ATENDIMENTO_ENTREGA.md), [garantia](RETORNOS_GARANTIA.md), [arquivos](ARQUIVOS_ARMAZENAMENTO.md).

```mermaid
flowchart TD
 C[Cliente] --> O[OS]
 T[Técnico] --> O
 M[Modelo de equipamento] --> U[Unidade física]
 C --> U
 U --> R[Retrato de entrada]
 R --> O
 P[Catálogo de produtos] --> I[Itens da OS]
 S[Catálogo de serviços] --> I
 O --> I
 I --> E[Estoque e custos]
 I --> B[Versão do orçamento]
 B --> D[Decisão comercial]
 O --> F[Obrigação financeira]
 F --> G[Recebimentos e projeções]
 O --> A[Conclusão técnica]
 O --> H[Entrega física]
 A --> J[Referência de garantia]
 J --> K[Retorno e avaliação]
 O --> N[Metadados do anexo]
 N --> X[Storage privado]
 O --> Z[Cancelamento]
 Z --> E
 Z --> F
```

## 2. Identidade do equipamento e histórico

V-SRC derivado de [EQP-002..011/CAD](EQUIPAMENTOS_CADASTROS.md) e [DER](banco/DER.md). As setas são relações conceituais, não cardinalidades físicas adicionais. Modelo, unidade, retrato e correção não são intercambiáveis.

```mermaid
flowchart TD
 A[Modelo compartilhável] --> B[Unidade física do cliente]
 B --> C[Retrato da entrada na OS]
 D[OS] --> C
 C --> E[Correção versionada do retrato]
 B --> F[Correção cadastral da unidade]
 C --> G[Histórico original preservado]
```

## 3. Estados separados da ordem de serviço

V-SRC derivado de [OS-004..014](ORDENS_SERVICO.md), [ORC-DEC-010](ORCAMENTO_DECISAO.md), [FIN-001..012](FINANCEIRO_OS.md), [ATE/ENT](ATENDIMENTO_ENTREGA.md) e [CAN](CANCELAMENTO_OS.md). Visões parciais independentes; não especificam produto cartesiano permitido nem todas as guardas. As transições de andamento Aberto → Em Andamento → Finalizado foram relatadas no recorte DSH-092; comercial DSH-098 e financeiro DSH-091/092 são recortes próprios. Não fundir os ensaios.

```mermaid
stateDiagram-v2
 state "Andamento técnico - percurso observado" as Tecnico {
   state "Aberto" as TA
   state "Em Andamento" as TB
   state "Finalizado" as TC
   TA --> TB: andamento
   TB --> TC: conclusão com guardas
 }
 state "Orçamento - fluxo parcial" as Comercial {
   state "Versão ativa" as BV
   state "Decisão aprovar" as BA
   state "Decisão recusar" as BR
   BV --> BA: decisão válida
   BV --> BR: decisão válida
 }
 state "Financeiro - percurso ordinário" as Financeiro {
   state "Sem obrigação" as F0
   state "Saldo aberto" as F1
   state "Quitado" as F2
   F0 --> F1: formalizar
   F1 --> F1: receber parcial
   F1 --> F2: receber restante
   F2 --> F1: estorno elegível
 }
 state "Entrega - projeção ativa" as Entrega {
   state "Sem entrega ativa" as E0
   state "Entrega ativa" as E1
   E0 --> E1: registrar
   E1 --> E0: cancelar com motivo
 }
```

## 4. Inclusão de item e estoque: efeitos e limites

V-SRC: [ITE-004..010](ITENS_CATALOGO.md), [EST-003..009](ESTOQUE_CUSTOS.md). Diagrama de responsabilidades e efeitos, com verificação como oráculo de revisão (não nova etapa do código), não sequência exata de statements nem cobertura de todos os consumidores. Controle/razão/custo condicionados à configuração e ao ramo. DSH-087, 089 e 098 são evidências focais distintas, não uma jornada única.

```mermaid
flowchart TD
 A[Pedido de inclusão] --> B{Cadastro e quantidade válidos?}
 B -- Não --> X[Recusar]
 B -- Sim --> C{Produto ou serviço?}
 C -- Produto --> D{Estoque suficiente se controlado?}
 D -- Não --> X
 D -- Sim --> E[Persistir linha produto]
 C -- Serviço --> F[Persistir linha serviço]
 E --> G[Baixa vinculada à linha quando aplicável]
 E --> H[Capturar custo quando ativo]
 F --> H
 E --> I[Recalcular valores e limpar desconto geral conforme regra]
 F --> I
 G --> J[Saldo e evento coerentes]
 H --> K[Histórico de custo]
 I --> L[Valores da OS]
 J --> M[Conferir efeitos da mesma operação]
 K --> M
 L --> M
```

## 5. Sequência de publicação e aprovação

V-SRC derivado de [ORC-PUB-001..006](ORCAMENTO_PUBLICACAO.md) e [ORC-DEC-004..012](ORCAMENTO_DECISAO.md), canal normal autenticado; não representa todos os canais nem ordem idêntica de guardas. V-LAB focal DSH-098 relatado: uma versão e uma aprovação, sem novo movimento de estoque, obrigação, pagamento ou entrega. Não atribuir essa prova a cada ramo abaixo.

```mermaid
sequenceDiagram
 actor O as Operador
 actor C as Cliente
 participant M as Modelo de orçamento
 participant D as MySQL
 O->>M: Publicar orçamento
 M->>D: Trava OS e transação
 M->>M: Conferir operação, vigência e guardas de publicação
 alt Nova publicação válida
   M->>D: Inserir versão e evento, apontar versão ativa
   M->>D: Commit se gravações válidas
   M-->>O: Versão publicada
 else Reenvio idêntico
   M-->>O: Versão existente
 else Recusa ou falha
   M->>D: Sem commit ou rollback se iniciado
   M-->>O: Recusa ou erro
 end
 C->>M: Aprovar versão vigente
 M->>D: Trava OS e revalidar posse e vigência
 alt Decisão válida e inédita
   M->>D: Registrar autoria e decisão, andamento se elegível
   M->>D: Commit se gravações válidas
   M-->>C: Decisão registrada
 else Reenvio autorizado idêntico
   M-->>C: Resultado anterior
 else Decisão inválida ou falha
   M->>D: Sem commit ou rollback se iniciado
   M-->>C: Sem nova decisão
 end
 Note over M,D: Falha de gravação reverte a transação
```

## 6. Transação financeira e rollback

V-SRC: [FIN-001..008](FINANCEIRO_OS.md), [FIN-COR](FINANCEIRO_CORRECOES.md). Representação do caminho ordinário de formalização e do recebimento; são transações separadas. Não implica ordem SQL exata, nem que SQL reverta efeitos externos. DSH-085/086/091/092: evidências focais relatadas conforme os documentos; falha em cada etapa, concorrência e ramos restantes não provados.

```mermaid
sequenceDiagram
 actor U as Operador
 participant M as Modelo financeiro
 participant D as MySQL
 U->>M: Formalizar OS
 M->>D: Trava e calcular totais do servidor
 alt Elegível e gravações válidas
   M->>D: Principal, obrigação, projeção e vínculo OS
   M->>D: Commit
 else Recusa ou falha transacional
   M->>D: Sem commit / rollback se iniciado
 end
 U->>M: Registrar recebimento
 M->>D: Trava, conferir obrigação e saldo
 alt Nova operação válida
   M->>D: Ratear desconto e gravar evento e lançamento
   M->>D: Atualizar projeção e saldo
   M->>D: Commit
 else Reenvio idêntico
   M-->>U: Resultado anterior sem novo evento
 else Recusa ou falha transacional
   M->>D: Sem commit / rollback se iniciado
 end
 Note over M,D: Evento e projeção não são duas receitas
```

## 7. Cancelamento: dependências e prova de atomicidade

V-SRC: [CAN-001..013](CANCELAMENTO_OS.md), [FIN-CAN](FINANCEIRO_CORRECOES.md). Solicitação não cancela imediatamente. Retirada de pedido não repõe movimentos passados. Não generalizar devolução sem comprovação de baixa.

```mermaid
flowchart TD
 A[Solicitar cancelamento] --> B{Retirar pedido?}
 B -- Sim --> C[Registrar retirada sem apagar histórico]
 B -- Não --> D[Conferir destino de peças e serviços]
 D --> E{Devolução elegível e baixa comprovada?}
 E -- Sim --> F[Devolver conforme contrato]
 E -- Não --> G[Consumo, perda ou conciliação conforme contrato]
 F --> Q{Ainda há peças restantes?}
 G --> Q
 Q -- Sim --> D
 Q -- Não --> H[Conferência técnica vigente]
 H --> I[Conferência e acerto financeiro]
 I --> J{Guardas finais e confirmação válidas?}
 J -- Não --> X[Não confirmar]
 J -- Sim --> K[Transação: acerto, evento, histórico, Cancelado]
 K --> L{Gravações bem-sucedidas?}
 L -- Sim --> M[Commit]
 L -- Não --> N[Rollback do recorte transacional]
```

## 8. Anexos: banco não equivale ao arquivo

V-SRC derivado de [ARQ-OS-01..05](ARQUIVOS_ARMAZENAMENTO.md). O vínculo físico é por os_id; nome aleatório não é hash. A tentativa de compensação em falha de metadado não comprova atomicidade integral banco/disco. Ver ACH-016/051 e 099.

```mermaid
flowchart TD
 A[OS validada] --> B[Upload validado]
 B --> C[Original no storage]
 C --> D[Miniatura se gerada]
 C --> E[Registro anexos: os_id, path e nome]
 D -. se existente .-> E
 E --> F[Leitura autorizada do registro]
 F --> G[Localizar bytes na raiz permitida]
 G --> H[Resposta]
 C -. falha de inserção do registro .-> J[Tentativa de remover original]
 J -. lacuna .-> K[Atomicidade integral ND]
```

## 9. Recuperação: gate documental da missão 099

PROPOSTA / preparação, não resultado: [QA-OPS](TESTES_OPERACAO_RECUPERACAO.md), [ARQ](ARQUIVOS_ARMAZENAMENTO.md), [fila](FILA_CORRECOES_MAPOS5.md). Fluxo conceitual de aceitação ordinária com gravações suspensas, não comando, runner, política de cleanup ou novo mandato. A71 e o mandato vigente prevalecem. 093 tem prova focal SQL; 099 recuperação integrada ainda ND nesta base.

```mermaid
flowchart TD
 A[Origem preservada e janela sem escritores] --> B[ZIP SQL]
 A --> C[Cópia separada do storage]
 B --> D[Destino vazio e independente]
 C --> D
 D --> E[Restaurar banco e árvore de arquivos]
 E --> F{Schema, relações, valores e arquivos conferem?}
 F -- Não --> X[Preservar evidência e bloquear]
 F -- Sim --> G[Verificar acesso por nova sessão, UI e bytes]
 G --> H{Oráculos e controle de arquivo ausente válidos?}
 H -- Não --> X
 H -- Sim --> I[Submeter prova ao aceite autorizado]
 I --> J[Não equivale a liberação geral do produto]
```

## 10. Mapa de classes e responsabilidades

V-SRC parcial: métodos identificados nos contratos [OS](ORDENS_SERVICO.md), [itens](ITENS_CATALOGO.md), [estoque](ESTOQUE_CUSTOS.md), [orçamento](ORCAMENTO_PUBLICACAO.md), [decisão](ORCAMENTO_DECISAO.md), [financeiro](FINANCEIRO_OS.md), [atendimento](ATENDIMENTO_ENTREGA.md). Não representa herança, visibilidade PHP, tipos de argumentos/retorno, composição OO ou grafo completo de chamadas. Agrupamento por responsabilidade; métodos sem visibilidade anotada intencionalmente.

```mermaid
classDiagram
 class Os {
   adicionar()
   editar()
   adicionarItem()
   itemComercialBloqueado()
 }
 class Os_model {
   isEditable()
   isEditableTecnico()
   totais()
 }
 class Trifase_estoque_model {
   movimentar()
   saldoBaixaDaLinha()
   capturarItem()
 }
 class Trifase_orcamento_model {
   retrato()
   publicar()
   registrarResposta()
 }
 class Trifase_financeiro_model {
   formalizarCalculado()
   receber()
   estornar()
 }
 class Trifase_atendimento_model {
   alterarAndamento()
   prepararTransicao()
 }
 Os ..> Os_model : responsabilidades de OS
 Os ..> Trifase_atendimento_model : transição técnica
 note for Trifase_estoque_model "Saldo e razão por linha"
 note for Trifase_orcamento_model "Versão e decisão comercial"
 note for Trifase_financeiro_model "Obrigação e recebimentos"
```

## 11. Transferência para MapOS 7

PROPOSTA, não arquitetura aprovada: [TRANSFERENCIA_MAPOS7](TRANSFERENCIA_MAPOS7.md) e [candidatos](DECISOES_ARQUITETURA_MAPOS7.md). Preservar significado, identidade, história e oráculos. Esquema destino, transformação, cutover e política de tokens ND. Não migrar segredos/sessões nem fundir registros pela aparência.

```mermaid
flowchart TD
 A[MapOS 5: fontes e dados] --> B[Contratos e invariantes]
 A --> C[Inventário físico e identidade]
 A --> D[Provas e oráculos]
 B --> E[Mapeamento semântico por domínio]
 C --> E
 D --> F[Critérios de reconciliação]
 E --> F
 F --> G{Políticas e destino aprovados?}
 G -- Não --> X[Manter proposta]
 G -- Sim --> H[Ensaios isolados de migração]
 H --> I[Reconciliação e aceite separado]
 I --> J[Decisão humana de cutover]
```

## Manutenção incremental

Ao publicar delta de produto/documentação, verificar se mudou schema, transição, efeito, dependência ou contrato representado. Atualizar apenas a vista afetada a partir da fonte canônica, registrar identidade/escopo e separar evidência de hipótese; não obrigar alteração visual se o comportamento não mudou. Em alteração física, regenerar DER detalhado do dicionário atualizado e preservar cardinalidade e tipos exatos. Revisar conteúdo e renderização, sem criar outro workflow, agente ou fonte de autoridade. Não duplicar critérios de aceite do mandato, status dos achados ou resultados de testes. Nenhum novo ensaio foi executado. A integração de alterações locais futuras dependerá de publicação e confronto com os documentos; não inferir seu conteúdo. Este atlas não autoriza trabalho operacional, merge, deploy ou mudanças de produto.

## Validação documental e visual — 07/12/2026

**Escopo:** os 11 diagramas deste atlas e os cinco do DER detalhado, na revisão [cec0ad84](https://github.com/rcdenes777/MapOS-5-Personalizado/commit/cec0ad84f159bac0d41da2706358cf081673562c). Não é homologação do MapOS nem revisão independente por outro agente.

| Verificação | Resultado |
|---|---|
| Sintaxe e renderização em Chromium 144.0.7559.96 / Mermaid 11.12.2, instalação local | 16/16 diagramas em tema claro e 16/16 em escuro, 32/32 parse + SVG + captura após correção |
| Conferência visual das montagens dos dois temas | 16/16 presentes; DERs extensos precisam de zoom; não se certifica legibilidade de todos os rótulos no celular |
| DER confrontado diretamente com JSONs físicos originais DOC-DB-01 (7bd52194), por rotina de verificação separada da geração | 63/63 tabelas, 574/574 colunas em ordem, tipos SQL/base, nulabilidade, PK/FK; 75/75 relações com cardinalidades derivadas de nulabilidade e índices únicos; 15/15 referências externas reduzidas; zero divergências |
| Links relativos de documentos no atlas | 20/20 caminhos localizados no commit |
| Revisão semântica do autor dos 11 diagramas contra contratos de domínio | 11/11 examinados, cinco diagramas ajustados; escopo parcial/conceitual e propostas mantidos explícitos |
| Revisão por outro agente ou pessoa e renderização no serviço GitHub | ND; não realizadas nesta sessão |

**Correções:** a sequência de orçamento falhava no parser por ponto e vírgula na nota; foi corrigida e explicitadas as guardas, reenvios e fronteiras transacionais. Cancelamento: distingue devolução elegível, consumo/perda/conciliação e conferência de peças restantes. Anexos: miniatura condicional e compensação tentativa, não atomicidade banco/disco. Equipamentos, anexos e transferência: orientação vertical para leitura menos larga. As vistas de estados são parciais, não máquina universal; a de classes identifica responsabilidades, não grafo completo; 099 e MapOS 7 permanecem planejamento/condicionais.

**Método de renderização:** blocos Mermaid reconstruídos localmente e conferidos por impressões FNV-1a de 32 bits contra o conteúdo do Git (verificação de transporte, não hash criptográfico); execução offline do Mermaid disponível no ambiente, com adaptação apenas do carregamento de módulos e desativação de preload opcional do empacotador. Não houve execução do MapOS, acesso a banco vivo, CI, alteração de código ou despacho ao Farol. A primeira renderização evidenciou o erro de sintaxe; após ajuste, todos os blocos finais renderizaram. O GitHub pode empregar outra versão/tema; validar no navegador autenticado antes de declarar aceite visual específico do GitHub. Usar zoom nos DERs (larguras locais ~3.858–7.190 px) ou o dicionário por tabela.

**Manutenção:** nova publicação de código não invalida automaticamente todos os diagramas. Conferir deltas e regenerar/revisar somente as vistas afetadas. Commits exclusivamente locais e resultados de missões posteriores não foram consultados. Nenhum status de achado foi promovido.

