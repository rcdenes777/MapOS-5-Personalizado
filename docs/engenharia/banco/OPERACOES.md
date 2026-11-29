# Dicionário físico — Cancelamento, entrega, estoque, custos e garantia

[Índice do banco](README.md) · [Relacionamentos físicos](DER.md)

**Fonte:** [snapshot imutável DOC-DB-01](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual), MySQL 8.4.11, extraído em 2026-11-29 05:01:33 UTC. Revisão de aplicação d2f9b2e0; migration 20261128020000. Estado V-SCHEMA: metadados observados, não prova de uso por cada fluxo. Agrupamento editorial por domínio, não partição física do banco. Todos os valores abaixo foram derivados dos JSON publicados, sem registros de clientes.

**Cobertura:** 11 tabelas, 126 colunas, 46 índices, 26 FKs de saída e 29 constraints PK/UNIQUE/CHECK.

## Convenções

Tipo = COLUMN_TYPE de MySQL; Nulo = IS_NULLABLE. Default `NULL/ausente` indica metadado SQL NULL (não distingue DEFAULT NULL explícito de ausência de default); demais defaults são exibidos como strings JSON para preservar o valor informado. Chave = COLUMN_KEY (PRI/UNI/MUL ou vazio); não substitui a lista de índices. Collation ausente indica tipo sem collation de caracteres. Precisão/escala/comprimentos são metadados, não limites de negócio. Índices A/D = ascendente/descendente. A visibilidade e unicidade referem-se a cada índice inteiro. Relações sem FK não são inferidas neste dicionário.

## Navegação

- [`trifase_cancelamentos`](#trifase_cancelamentos)
- [`trifase_entregas_estado`](#trifase_entregas_estado)
- [`trifase_entregas_eventos`](#trifase_entregas_eventos)
- [`trifase_estoque_eventos`](#trifase_estoque_eventos)
- [`trifase_garantia_eventos`](#trifase_garantia_eventos)
- [`trifase_garantia_operacoes`](#trifase_garantia_operacoes)
- [`trifase_garantia_reembolsos`](#trifase_garantia_reembolsos)
- [`trifase_garantia_retornos`](#trifase_garantia_retornos)
- [`trifase_garantia_trocas`](#trifase_garantia_trocas)
- [`trifase_os_custos`](#trifase_os_custos)
- [`trifase_servico_custos`](#trifase_servico_custos)

## trifase_cancelamentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (11)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `tipo` | `varchar(16)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |
| 4 | `pedido_id` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 5 | `solicitante` | `varchar(160)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=160; bytes=480 |
| 6 | `motivo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 7 | `retrato` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 8 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 9 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 10 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 11 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `os_id` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_cancelamento_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_entregas_estado

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (2)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `evento_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A | — |
| `evento_id` | Sim | `BTREE` | Sim | `evento_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id` | Sim |
| `evento_id` | UNIQUE | `evento_id` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_ent_est_ev` | `evento_id` → `trifase_entregas_eventos.id` | RESTRICT | RESTRICT | NONE |
| `tf_ent_est_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_entregas_eventos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (17)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `tipo` | `varchar(16)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |
| 4 | `referencia_id` | `int` | Sim | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 5 | `entregue_em` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 6 | `registrado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 7 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 8 | `recebedor` | `varchar(150)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=150; bytes=450 |
| 9 | `terceiro` | `int` | Não | `"0"` | — | — | — | p=10; s=0 |
| 10 | `autorizacao` | `varchar(500)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=500; bytes=1500 |
| 11 | `equipamento` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 12 | `itens` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 13 | `observacoes` | `text` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 14 | `confirmou_condicoes` | `int` | Não | `"0"` | — | — | — | p=10; s=0 |
| 15 | `motivo` | `varchar(500)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=500; bytes=1500 |
| 16 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 17 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (4)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `referencia_id` | Sim | `BTREE` | Sim | `referencia_id` A | — |
| `tf_ent_os` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (3)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |
| `referencia_id` | UNIQUE | `referencia_id` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_ent_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_ent_ref` | `referencia_id` → `trifase_entregas_eventos.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (3):** `trifase_entregas_estado.evento_id` (`tf_ent_est_ev`); `trifase_entregas_eventos.referencia_id` (`tf_ent_ref`); `trifase_orcamento_eventos.entrega_id` (`tf_orc_entrega`).

## trifase_estoque_eventos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (16)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `produto_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `tipo` | `varchar(32)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=32; bytes=96 |
| 4 | `origem` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 5 | `quantidade` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `saldo_antes` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `saldo_depois` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 8 | `custo_unitario_c` | `bigint` | Sim | NULL/ausente | — | — | — | p=19; s=0 |
| 9 | `data_movimento` | `date` | Não | NULL/ausente | — | — | — | — |
| 10 | `motivo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 11 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 12 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 13 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 14 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 15 | `os_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 16 | `os_item_id` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |

### Índices (4)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `tf_est_linha_os` | Não | `BTREE` | Sim | `os_id` A, `os_item_id` A, `produto_id` A, `tipo` A | — |
| `tf_est_prod` | Não | `BTREE` | Sim | `produto_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_est_prod` | `produto_id` → `produtos.idProdutos` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_garantia_eventos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (14)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `tipo` | `varchar(20)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=20; bytes=60 |
| 4 | `cobertura` | `varchar(20)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=20; bytes=60 |
| 5 | `diagnostico` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 6 | `solucao` | `varchar(24)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=24; bytes=72 |
| 7 | `motivo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 8 | `valor_c` | `bigint` | Não | `"0"` | — | — | — | p=19; s=0 |
| 9 | `minutos` | `int` | Não | `"0"` | — | — | — | p=10; s=0 |
| 10 | `referencia_id` | `int` | Sim | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 11 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 12 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 13 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 14 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (4)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `referencia_id` | Sim | `BTREE` | Sim | `referencia_id` A | — |
| `tf_ret_evt_os` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (3)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |
| `referencia_id` | UNIQUE | `referencia_id` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_ret_evt_os` | `os_id` → `trifase_garantia_retornos.os_id` | RESTRICT | RESTRICT | NONE |
| `tf_ret_evt_ref` | `referencia_id` → `trifase_garantia_eventos.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (2):** `trifase_garantia_eventos.referencia_id` (`tf_ret_evt_ref`); `trifase_garantia_operacoes.avaliacao_id` (`tf_gop_av`).

## trifase_garantia_operacoes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (10)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `origem_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 4 | `avaliacao_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 5 | `tipo` | `varchar(32)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=32; bytes=96 |
| 6 | `dados` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 7 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 8 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 9 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 10 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (5)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `origem_id` | Não | `BTREE` | Sim | `origem_id` A | — |
| `os_id` | Não | `BTREE` | Sim | `os_id` A | — |
| `tf_gop_av` | Não | `BTREE` | Sim | `avaliacao_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (3)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_gop_av` | `avaliacao_id` → `trifase_garantia_eventos.id` | RESTRICT | RESTRICT | NONE |
| `tf_gop_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_gop_raiz` | `origem_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (3):** `trifase_garantia_reembolsos.cancelado_id` (`tf_gr_cancel`); `trifase_garantia_reembolsos.evento_id` (`tf_gr_evento`); `trifase_garantia_trocas.evento_id` (`tf_gt_evento`).

## trifase_garantia_reembolsos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (13)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `origem_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 4 | `evento_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 5 | `valor_c` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `credito_c` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `modo` | `varchar(16)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |
| 8 | `data_evento` | `date` | Não | NULL/ausente | — | — | — | — |
| 9 | `forma` | `varchar(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 10 | `referencia` | `varchar(300)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=300; bytes=900 |
| 11 | `motivo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 12 | `despesa_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 13 | `cancelado_id` | `int` | Sim | NULL/ausente | `UNI` | — | — | p=10; s=0 |

### Índices (6)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `cancelado_id` | Sim | `BTREE` | Sim | `cancelado_id` A | — |
| `despesa_id` | Sim | `BTREE` | Sim | `despesa_id` A | — |
| `evento_id` | Sim | `BTREE` | Sim | `evento_id` A | — |
| `origem_id` | Não | `BTREE` | Sim | `origem_id` A | — |
| `os_id` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (4)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `cancelado_id` | UNIQUE | `cancelado_id` | Sim |
| `despesa_id` | UNIQUE | `despesa_id` | Sim |
| `evento_id` | UNIQUE | `evento_id` | Sim |

### Chaves estrangeiras de saída (4)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_gr_cancel` | `cancelado_id` → `trifase_garantia_operacoes.id` | RESTRICT | RESTRICT | NONE |
| `tf_gr_despesa` | `despesa_id` → `lancamentos.idLancamentos` | RESTRICT | RESTRICT | NONE |
| `tf_gr_evento` | `evento_id` → `trifase_garantia_operacoes.id` | RESTRICT | RESTRICT | NONE |
| `tf_gr_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_garantia_retornos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (12)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `origem_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `anterior_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 4 | `equipamento_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 5 | `cliente_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `conclusao_origem` | `date` | Não | NULL/ausente | — | — | — | — |
| 7 | `prazo_origem` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 8 | `vencimento_origem` | `date` | Sim | NULL/ausente | — | — | — | — |
| 9 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 10 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 11 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 12 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (5)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `tf_ret_anterior` | Não | `BTREE` | Sim | `anterior_id` A | — |
| `tf_ret_origem` | Não | `BTREE` | Sim | `origem_id` A | — |
| `tf_ret_unidade` | Não | `BTREE` | Sim | `equipamento_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (4)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_ret_anterior` | `anterior_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_ret_origem` | `origem_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_ret_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_ret_unidade` | `equipamento_id` → `trifase_equipamentos.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (1):** `trifase_garantia_eventos.os_id` (`tf_ret_evt_os`).

## trifase_garantia_trocas

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (10)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 3 | `origem_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 4 | `evento_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 5 | `antiga_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 6 | `nova_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 7 | `produto_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 8 | `identificacao` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 9 | `destino_antiga` | `varchar(32)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=32; bytes=96 |
| 10 | `custo_c` | `bigint` | Sim | NULL/ausente | — | — | — | p=19; s=0 |

### Índices (7)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `antiga_id` | Sim | `BTREE` | Sim | `antiga_id` A | — |
| `evento_id` | Sim | `BTREE` | Sim | `evento_id` A | — |
| `nova_id` | Sim | `BTREE` | Sim | `nova_id` A | — |
| `origem_id` | Não | `BTREE` | Sim | `origem_id` A | — |
| `os_id` | Sim | `BTREE` | Sim | `os_id` A | — |
| `tf_gt_prod` | Não | `BTREE` | Sim | `produto_id` A | — |

### Constraints declaradas (5)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `antiga_id` | UNIQUE | `antiga_id` | Sim |
| `evento_id` | UNIQUE | `evento_id` | Sim |
| `nova_id` | UNIQUE | `nova_id` | Sim |
| `os_id` | UNIQUE | `os_id` | Sim |

### Chaves estrangeiras de saída (5)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_gt_antiga` | `antiga_id` → `trifase_equipamentos.id` | RESTRICT | RESTRICT | NONE |
| `tf_gt_evento` | `evento_id` → `trifase_garantia_operacoes.id` | RESTRICT | RESTRICT | NONE |
| `tf_gt_nova` | `nova_id` → `trifase_equipamentos.id` | RESTRICT | RESTRICT | NONE |
| `tf_gt_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_gt_prod` | `produto_id` → `produtos.idProdutos` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_os_custos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (12)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `item_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 4 | `tipo` | `varchar(16)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |
| 5 | `quantidade` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `custo_unitario_c` | `bigint` | Sim | NULL/ausente | — | — | — | p=19; s=0 |
| 7 | `descricao` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 8 | `origem` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 9 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 10 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 11 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 12 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `tf_custo_os` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_custo_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_servico_custos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (9)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `servico_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `valor_c` | `bigint` | Não | NULL/ausente | — | — | — | p=19; s=0 |
| 4 | `motivo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 5 | `anterior` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 8 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 9 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `tf_custo_servico` | Não | `BTREE` | Sim | `servico_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_custo_servico` | `servico_id` → `servicos.idServicos` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

