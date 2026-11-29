# DAT-001 — Banco de dados efetivo do MapOS 5 Personalizado

**Estado:** V-SCHEMA — dicionário físico completo no snapshot, com metadados verificados; sem afirmar semântica de todas as colunas ou execução de todos os fluxos.  
**Fonte:** [DOC-DB-01 — referência imutável](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual).  
**Extração:** 29/11/2026 05:01:33 UTC, MySQL 8.4.11.  
**Código implantado na extração:** `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`.  
**Migration corrente:** `20261128020000`.

## 1. Cobertura física

| Volume | Tabelas | Colunas | Índices | FKs de saída | PK/UNIQUE/CHECK |
|---|---:|---:|---:|---:|---:|
| [Cadastros, equipamentos e OS](CADASTROS_OS.md) | 19 | 168 | 44 | 18 | 24 |
| [Financeiro e vendas](FINANCEIRO.md) | 11 | 117 | 32 | 21 | 16 |
| [Cancelamento, entrega, estoque e garantia](OPERACOES.md) | 11 | 126 | 46 | 26 | 29 |
| [Orçamentos e portais](ORCAMENTOS_PORTAIS.md) | 8 | 56 | 22 | 9 | 12 |
| [Autenticação, administração e infraestrutura](INFRAESTRUTURA.md) | 14 | 107 | 23 | 1 | 16 |
| **Total** | **63** | **574** | **167** | **75** | **97** |

[Diagramas entidade-relacionamento e catálogo das 75 FKs](DER.md) · [70 migrations e seus hashes](MIGRATIONS.md) · [Dicionário semântico: 503 campos; 49 tabelas completas e 10 parciais](SEMANTICA.md).

Os volumes contêm todas as colunas, tipos, nulabilidade, defaults, atributos de chave, charset/collation, dimensões, índices (ordem, prefixo, visibilidade e unicidade), constraints e FKs com ações de exclusão/atualização. Classificação dos volumes é editorial. O agrupamento não significa que uma tabela legada esteja ativa nem que seja seguro removê-la.

## 2. Integridade e propriedades observadas

- Todas as 63 tabelas usam InnoDB. Collations observadas: utf8mb4_general_ci, utf8mb4_0900_ai_ci e utf8mb3_general_ci.
- 167 índices, incluindo 175 posições de coluna; 97 índices únicos. Há 61 PKs, 36 constraints UNIQUE, 75 FKs e zero CHECKs (172 constraints totais). ci_sessions e migrations não têm PK.
- 45 FKs RESTRICT/RESTRICT, 28 NO ACTION/NO ACTION e 2 RESTRICT/CASCADE (delete/update). Sem ON DELETE CASCADE. Ações são as declaradas no metadado, não uma análise de todos os efeitos da aplicação.
- Não há views, procedures/functions, triggers ou events neste snapshot. Não há colunas geradas. Não existem comentários de tabela/coluna que forneçam significado de negócio.
- As 70 migrations estão disponíveis e a versão corrente coincide com a mais recente. CI3 não guarda histórico individual de execução.

## 3. Propriedades relevantes para manutenção

| Propriedade | Evidência física e interpretação limitada |
|---|---|
| Decisão única do orçamento | trifase_orcamento_eventos.decisao_versao tem UNIQUE e aceita NULL; permite múltiplos eventos não decisórios com NULL, restringe valor não nulo. operacao também UNIQUE. O fluxo completo depende de aplicação/transação. |
| Autoria | ator_tipo VARCHAR(20) NULL; ator_cliente_id INT NULL FK para clientes RESTRICT/RESTRICT; entrega_id também FK para trifase_entregas_eventos. |
| Obrigação por OS | trifase_financeiro_obrigacoes.os_id é PK/FK; principal_id UNIQUE e FK para lancamentos. Inclui garantia_inicio e origem além da definição inicial. |
| Eventos financeiros | operacao, referencia_id e lancamento_id possuem índices únicos (últimos dois aceitam NULL). FK os_id referencia a obrigação, não diretamente os. retificacao_cancelamento existe no esquema. |
| Projeção financeira | lancamento_id PK/FK e os_id FK para obrigação. Não somar projeções e eventos como receitas distintas; consultar [contrato](../FINANCEIRO_OS.md). |
| Cancelamento | operacao UNIQUE; FK os_id protege a referência à OS. pedido_id não tem FK física no snapshot. |
| Link agregado | cliente_id PK, token_hash UNIQUE nullable; não há FK de cliente. O vínculo é revalidado por consulta no código. |
| Link individual | trifase_publico_links.os_id PK; token_hash não tem índice UNIQUE físico; não afirmar unicidade imposta pelo banco. A geração e resolução devem ser auditadas no model. |
| Publicação de anexos | trifase_publico_anexos PK composta os_id/anexo_id, sem FK. A associação por duas colunas é checada no código. |
| Legado | os_financeiro, os_recebimentos, os_revisoes_orcamento e os_tokens_publicos coexistem com as tabelas Trifase. Existência física não prova utilização atual. |

A lista acima é uma leitura das propriedades físicas, com referências a módulos já examinados. Não é autorização para alterar colunas, índices, flags ou remover legado. Relações lógicas confirmadas estão separadas no [DER](DER.md); o inventário semântico integral ainda depende de leitura dos caminhos de escrita/leitura restantes. As nove tabelas legadas (65 campos, cinco com uso operacional de exclusão observado) foram caracterizadas estruturalmente em [Entidades legadas](../ENTIDADES_LEGADAS.md); nenhuma foi declarada inativa por inferência.

## 4. Verificação e limites da evidência

O manifesto do Hermes registra comparação com INFORMATION_SCHEMA e restauração em MySQL descartável, reproduzindo as contagens. Nesta etapa GPT releu os oito arquivos do commit, recalculou independentemente os SHA-256 dos sete arquivos cobertos pelo manifesto (7/7 coincidem), verificou contagens e referências de colunas nos índices, FKs e constraints. Não executou restauração novamente nem acessou o banco ao vivo. Não confundir snapshot com monitoramento contínuo.

O dump é estrutural, sem linhas de negócio, e remove contadores AUTO_INCREMENT. Defaults representados como NULL/ausente nos volumes não distinguem ausência de default de DEFAULT NULL explícito; consulte [DDL completo](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual/schema.sql) quando essa distinção importar. A restauração documentada comprova reprodução estrutural, não instalação completa do aplicativo nem funcionamento de todos os fluxos. Os diagramas Mermaid foram gerados por metadados; renderização visual não verificada aqui.

## 5. Atualização controlada

Após mudar schema, extrair novamente somente metadados autorizados; preservar fonte imutável, SHA do código, versão do motor e migration, comparar contagens e diferenças por objeto, atualizar os volumes e os contratos afetados. Não copiar dados de clientes ou segredos para Git. O [DDL inicial](../DDL_BASE.md) é referência histórica de instalação e não substitui este dicionário. Para documentação geral, voltar ao [índice de engenharia](../README.md).

### SEM-REV S06B — conferência integral dos volumes
Confronto mecânico de todas as linhas estruturadas dos cinco volumes com os JSON imutáveis: 63/63 tabelas, 574/574 colunas (posição, tipo, null, default, chave, extra, charset/collation, dimensões), 167/167 índices (colunas/ordem/visibilidade/unicidade), 97/97 constraints não-FK, 75/75 FKs e referências recebidas. Contagens de linhas sem excedentes; ausência de PK em ci_sessions/migrations é rótulo equivalente, não divergência. 75/75 relações no DER e 70/70 linhas de migrations coincidem com o catálogo publicado. Leitura das convenções e limites complementa o confronto; não reexecutada restauração, não aferida renderização, não provada semântica por esta conferência.
