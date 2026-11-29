# Dicionário físico — Orçamentos e portais públicos

[Índice do banco](README.md) · [Relacionamentos físicos](DER.md)

**Fonte:** [snapshot imutável DOC-DB-01](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual), MySQL 8.4.11, extraído em 2026-11-29 05:01:33 UTC. Revisão de aplicação d2f9b2e0; migration 20261128020000. Estado V-SCHEMA: metadados observados, não prova de uso por cada fluxo. Agrupamento editorial por domínio, não partição física do banco. Todos os valores abaixo foram derivados dos JSON publicados, sem registros de clientes.

**Cobertura:** 8 tabelas, 56 colunas, 22 índices, 9 FKs de saída e 12 constraints PK/UNIQUE/CHECK.

## Convenções

Tipo = COLUMN_TYPE de MySQL; Nulo = IS_NULLABLE. Default `NULL/ausente` indica metadado SQL NULL (não distingue DEFAULT NULL explícito de ausência de default); demais defaults são exibidos como strings JSON para preservar o valor informado. Chave = COLUMN_KEY (PRI/UNI/MUL ou vazio); não substitui a lista de índices. Collation ausente indica tipo sem collation de caracteres. Precisão/escala/comprimentos são metadados, não limites de negócio. Índices A/D = ascendente/descendente. A visibilidade e unicidade referem-se a cada índice inteiro. Relações sem FK não são inferidas neste dicionário.

## Navegação

- [`os_revisoes_orcamento`](#os_revisoes_orcamento)
- [`os_tokens_publicos`](#os_tokens_publicos)
- [`trifase_cliente_publico_links`](#trifase_cliente_publico_links)
- [`trifase_orcamento_estado`](#trifase_orcamento_estado)
- [`trifase_orcamento_eventos`](#trifase_orcamento_eventos)
- [`trifase_orcamento_versoes`](#trifase_orcamento_versoes)
- [`trifase_publico_anexos`](#trifase_publico_anexos)
- [`trifase_publico_links`](#trifase_publico_links)

## os_revisoes_orcamento

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (7)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `usuario_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 4 | `motivo` | `varchar(500)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=500; bytes=2000 |
| 5 | `antes_json` | `text` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 6 | `depois_json` | `text` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 7 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `idx_os_revisoes_orcamento_os` | Não | `BTREE` | Sim | `os_id` A | — |
| `idx_os_revisoes_orcamento_usuario` | Não | `BTREE` | Sim | `usuario_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_os_revisoes_orcamento_os` | `os_id` → `os.idOs` | RESTRICT | CASCADE | NONE |
| `fk_os_revisoes_orcamento_usuario` | `usuario_id` → `usuarios.idUsuarios` | RESTRICT | CASCADE | NONE |

**Referências físicas recebidas (0):** nenhuma.

## os_tokens_publicos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (6)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `token` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb4` / `utf8mb4_general_ci` | chars=64; bytes=256 |
| 4 | `data_criacao` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 5 | `data_expiracao` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 6 | `revogado` | `tinyint(1)` | Não | `"0"` | — | — | — | p=3; s=0 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `idx_os_id` | Não | `BTREE` | Sim | `os_id` A | — |
| `uq_token` | Sim | `BTREE` | Sim | `token` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `uq_token` | UNIQUE | `token` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## trifase_cliente_publico_links

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `cliente_id` · Opções de criação: — · Comentário: —.

### Colunas (5)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `cliente_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `token_hash` | `varchar(64)` | Sim | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 3 | `token_cifrado` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 4 | `expira_em` | `bigint` | Sim | NULL/ausente | — | — | — | p=19; s=0 |
| 5 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `cliente_id` A | — |
| `trifase_cliente_token_unico` | Sim | `BTREE` | Sim | `token_hash` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `cliente_id` | Sim |
| `trifase_cliente_token_unico` | UNIQUE | `token_hash` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## trifase_orcamento_estado

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (3)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `versao_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `ativo` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A | — |
| `tf_orc_est_ver` | Não | `BTREE` | Sim | `versao_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_orc_est_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_orc_est_ver` | `versao_id` → `trifase_orcamento_versoes.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_orcamento_eventos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (20)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `versao_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 4 | `tipo` | `varchar(16)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |
| 5 | `nome` | `varchar(160)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=160; bytes=480 |
| 6 | `usuario_id` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 8 | `decisao_versao` | `int` | Sim | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 9 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 10 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 11 | `canal` | `varchar(16)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |
| 12 | `comunicado_em` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 13 | `observacao` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 14 | `regularizacao_tardia` | `int` | Não | `"0"` | — | — | — | p=10; s=0 |
| 15 | `justificativa` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 16 | `entrega_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 17 | `comunicado_data` | `date` | Sim | NULL/ausente | — | — | — | — |
| 18 | `negociacao` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 19 | `ator_tipo` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=20; bytes=60 |
| 20 | `ator_cliente_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (7)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `decisao_versao` | Sim | `BTREE` | Sim | `decisao_versao` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `tf_orc_ator_cliente` | Não | `BTREE` | Sim | `ator_cliente_id` A | — |
| `tf_orc_entrega_idx` | Não | `BTREE` | Sim | `entrega_id` A | — |
| `tf_orc_evt_os` | Não | `BTREE` | Sim | `os_id` A | — |
| `tf_orc_evt_ver` | Não | `BTREE` | Sim | `versao_id` A | — |

### Constraints declaradas (3)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `decisao_versao` | UNIQUE | `decisao_versao` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (4)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_orc_ator_cliente` | `ator_cliente_id` → `clientes.idClientes` | RESTRICT | RESTRICT | NONE |
| `tf_orc_entrega` | `entrega_id` → `trifase_entregas_eventos.id` | RESTRICT | RESTRICT | NONE |
| `tf_orc_evt_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_orc_evt_ver` | `versao_id` → `trifase_orcamento_versoes.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_orcamento_versoes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (7)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `numero` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 4 | `conteudo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 5 | `conteudo_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 6 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `tf_orc_os` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_orc_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (2):** `trifase_orcamento_estado.versao_id` (`tf_orc_est_ver`); `trifase_orcamento_eventos.versao_id` (`tf_orc_evt_ver`).

## trifase_publico_anexos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id`, `anexo_id` · Opções de criação: — · Comentário: —.

### Colunas (2)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `anexo_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A, `anexo_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id`, `anexo_id` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## trifase_publico_links

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (6)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `token_hash` | `varchar(64)` | Sim | NULL/ausente | `MUL` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 3 | `expira_em` | `bigint` | Sim | NULL/ausente | — | — | — | p=19; s=0 |
| 4 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 5 | `token_cifrado` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 6 | `validade_dias` | `int` | Sim | `"30"` | — | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A | — |
| `token_hash` | Não | `BTREE` | Sim | `token_hash` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

