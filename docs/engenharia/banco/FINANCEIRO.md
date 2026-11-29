# Dicionário físico — Financeiro, cobranças e vendas

[Índice do banco](README.md) · [Relacionamentos físicos](DER.md)

**Fonte:** [snapshot imutável DOC-DB-01](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual), MySQL 8.4.11, extraído em 2026-11-29 05:01:33 UTC. Revisão de aplicação d2f9b2e0; migration 20261128020000. Estado V-SCHEMA: metadados observados, não prova de uso por cada fluxo. Agrupamento editorial por domínio, não partição física do banco. Todos os valores abaixo foram derivados dos JSON publicados, sem registros de clientes.

**Cobertura:** 11 tabelas, 117 colunas, 32 índices, 21 FKs de saída e 16 constraints PK/UNIQUE/CHECK.

## Convenções

Tipo = COLUMN_TYPE de MySQL; Nulo = IS_NULLABLE. Default `NULL/ausente` indica metadado SQL NULL (não distingue DEFAULT NULL explícito de ausência de default); demais defaults são exibidos como strings JSON para preservar o valor informado. Chave = COLUMN_KEY (PRI/UNI/MUL ou vazio); não substitui a lista de índices. Collation ausente indica tipo sem collation de caracteres. Precisão/escala/comprimentos são metadados, não limites de negócio. Índices A/D = ascendente/descendente. A visibilidade e unicidade referem-se a cada índice inteiro. Relações sem FK não são inferidas neste dicionário.

## Navegação

- [`categorias`](#categorias)
- [`contas`](#contas)
- [`lancamentos`](#lancamentos)
- [`cobrancas`](#cobrancas)
- [`vendas`](#vendas)
- [`itens_de_vendas`](#itens_de_vendas)
- [`os_financeiro`](#os_financeiro)
- [`os_recebimentos`](#os_recebimentos)
- [`trifase_financeiro_obrigacoes`](#trifase_financeiro_obrigacoes)
- [`trifase_financeiro_eventos`](#trifase_financeiro_eventos)
- [`trifase_financeiro_projecoes`](#trifase_financeiro_projecoes)

## categorias

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idCategorias` · Opções de criação: — · Comentário: —.

### Colunas (5)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idCategorias` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `categoria` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 3 | `cadastro` | `date` | Sim | NULL/ausente | — | — | — | — |
| 4 | `status` | `tinyint(1)` | Sim | NULL/ausente | — | — | — | p=3; s=0 |
| 5 | `tipo` | `varchar(15)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=15; bytes=60 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idCategorias` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idCategorias` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (1):** `lancamentos.categorias_id` (`fk_lancamentos_categorias1`).

## contas

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idContas` · Opções de criação: — · Comentário: —.

### Colunas (8)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idContas` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `conta` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 3 | `banco` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 4 | `numero` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 5 | `saldo` | `decimal(10,2)` | Sim | NULL/ausente | — | — | — | p=10; s=2 |
| 6 | `cadastro` | `date` | Sim | NULL/ausente | — | — | — | — |
| 7 | `status` | `tinyint(1)` | Sim | NULL/ausente | — | — | — | p=3; s=0 |
| 8 | `tipo` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idContas` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idContas` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (1):** `lancamentos.contas_id` (`fk_lancamentos_contas1`).

## lancamentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idLancamentos` · Opções de criação: — · Comentário: —.

### Colunas (20)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idLancamentos` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `descricao` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 3 | `valor` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 4 | `desconto` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 5 | `valor_desconto` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 6 | `tipo_desconto` | `varchar(8)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=8; bytes=32 |
| 7 | `data_vencimento` | `date` | Não | NULL/ausente | — | — | — | — |
| 8 | `data_pagamento` | `date` | Sim | NULL/ausente | — | — | — | — |
| 9 | `baixado` | `tinyint(1)` | Sim | `"0"` | — | — | — | p=3; s=0 |
| 10 | `cliente_fornecedor` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 11 | `forma_pgto` | `varchar(100)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=100; bytes=400 |
| 12 | `tipo` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 13 | `anexo` | `varchar(250)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=250; bytes=1000 |
| 14 | `observacoes` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 15 | `clientes_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 16 | `categorias_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 17 | `contas_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 18 | `vendas_id` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 19 | `usuarios_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 20 | `os_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (6)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idLancamentos` A | — |
| `fk_lancamentos_categorias1_idx` | Não | `BTREE` | Sim | `categorias_id` A | — |
| `fk_lancamentos_clientes1` | Não | `BTREE` | Sim | `clientes_id` A | — |
| `fk_lancamentos_contas1_idx` | Não | `BTREE` | Sim | `contas_id` A | — |
| `fk_lancamentos_usuarios1` | Não | `BTREE` | Sim | `usuarios_id` A | — |
| `idx_lancamento_os` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idLancamentos` | Sim |

### Chaves estrangeiras de saída (4)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_lancamentos_categorias1` | `categorias_id` → `categorias.idCategorias` | NO ACTION | NO ACTION | NONE |
| `fk_lancamentos_clientes1` | `clientes_id` → `clientes.idClientes` | NO ACTION | NO ACTION | NONE |
| `fk_lancamentos_contas1` | `contas_id` → `contas.idContas` | NO ACTION | NO ACTION | NONE |
| `fk_lancamentos_usuarios1` | `usuarios_id` → `usuarios.idUsuarios` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (6):** `os.lancamento` (`fk_os_lancamentos1`); `trifase_financeiro_eventos.lancamento_id` (`tf_ev_lan`); `trifase_financeiro_obrigacoes.principal_id` (`tf_ob_lan`); `trifase_financeiro_projecoes.lancamento_id` (`tf_pr_lan`); `trifase_garantia_reembolsos.despesa_id` (`tf_gr_despesa`); `vendas.lancamentos_id` (`fk_vendas_lancamentos1`).

## cobrancas

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idCobranca` · Opções de criação: — · Comentário: —.

### Colunas (20)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idCobranca` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `charge_id` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 3 | `conditional_discount_date` | `date` | Sim | NULL/ausente | — | — | — | — |
| 4 | `created_at` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 5 | `custom_id` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `expire_at` | `date` | Não | NULL/ausente | — | — | — | — |
| 7 | `message` | `varchar(255)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 8 | `payment_method` | `varchar(11)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=11; bytes=44 |
| 9 | `payment_url` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 10 | `request_delivery_address` | `varchar(64)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=64; bytes=256 |
| 11 | `status` | `varchar(36)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=36; bytes=144 |
| 12 | `total` | `varchar(15)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=15; bytes=60 |
| 13 | `barcode` | `varchar(255)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 14 | `link` | `varchar(255)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 15 | `payment_gateway` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 16 | `payment` | `varchar(64)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=64; bytes=256 |
| 17 | `pdf` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 18 | `vendas_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 19 | `os_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 20 | `clientes_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (4)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idCobranca` A | — |
| `fk_cobrancas_clientes1` | Não | `BTREE` | Sim | `clientes_id` A | — |
| `fk_cobrancas_os1` | Não | `BTREE` | Sim | `os_id` A | — |
| `fk_cobrancas_vendas1` | Não | `BTREE` | Sim | `vendas_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idCobranca` | Sim |

### Chaves estrangeiras de saída (3)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_cobrancas_clientes1` | `clientes_id` → `clientes.idClientes` | NO ACTION | NO ACTION | NONE |
| `fk_cobrancas_os1` | `os_id` → `os.idOs` | NO ACTION | NO ACTION | NONE |
| `fk_cobrancas_vendas1` | `vendas_id` → `vendas.idVendas` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## vendas

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idVendas` · Opções de criação: — · Comentário: —.

### Colunas (14)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idVendas` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `dataVenda` | `date` | Sim | NULL/ausente | — | — | — | — |
| 3 | `valorTotal` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 4 | `desconto` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 5 | `valor_desconto` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 6 | `tipo_desconto` | `varchar(8)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=8; bytes=32 |
| 7 | `faturado` | `tinyint(1)` | Sim | NULL/ausente | — | — | — | p=3; s=0 |
| 8 | `observacoes` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 9 | `observacoes_cliente` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 10 | `clientes_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 11 | `usuarios_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 12 | `lancamentos_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 13 | `status` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 14 | `garantia` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |

### Índices (4)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idVendas` A | — |
| `fk_vendas_clientes1` | Não | `BTREE` | Sim | `clientes_id` A | — |
| `fk_vendas_lancamentos1` | Não | `BTREE` | Sim | `lancamentos_id` A | — |
| `fk_vendas_usuarios1` | Não | `BTREE` | Sim | `usuarios_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idVendas` | Sim |

### Chaves estrangeiras de saída (3)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_vendas_clientes1` | `clientes_id` → `clientes.idClientes` | NO ACTION | NO ACTION | NONE |
| `fk_vendas_lancamentos1` | `lancamentos_id` → `lancamentos.idLancamentos` | NO ACTION | NO ACTION | NONE |
| `fk_vendas_usuarios1` | `usuarios_id` → `usuarios.idUsuarios` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (2):** `cobrancas.vendas_id` (`fk_cobrancas_vendas1`); `itens_de_vendas.vendas_id` (`fk_itens_de_vendas_vendas1`).

## itens_de_vendas

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idItens` · Opções de criação: — · Comentário: —.

### Colunas (8)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idItens` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `subTotal` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 3 | `quantidade` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 4 | `preco` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 5 | `vendas_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 6 | `produtos_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 7 | `desconto` | `decimal(10,2)` | Não | `"0.00"` | — | — | — | p=10; s=2 |
| 8 | `tipo_desconto` | `varchar(8)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=8; bytes=32 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idItens` A | — |
| `fk_itens_de_vendas_produtos1` | Não | `BTREE` | Sim | `produtos_id` A | — |
| `fk_itens_de_vendas_vendas1` | Não | `BTREE` | Sim | `vendas_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idItens` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_itens_de_vendas_produtos1` | `produtos_id` → `produtos.idProdutos` | NO ACTION | NO ACTION | NONE |
| `fk_itens_de_vendas_vendas1` | `vendas_id` → `vendas.idVendas` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## os_financeiro

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_0900_ai_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (5)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `total` | `decimal(12,2)` | Não | NULL/ausente | — | — | — | p=12; s=2 |
| 3 | `vencimento` | `date` | Não | NULL/ausente | — | — | — | — |
| 4 | `pendente_id` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 5 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_os_financeiro_os` | `os_id` → `os.idOs` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## os_recebimentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_0900_ai_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (12)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `valor` | `decimal(12,2)` | Não | NULL/ausente | — | — | — | p=12; s=2 |
| 4 | `data_recebimento` | `date` | Não | NULL/ausente | — | — | — | — |
| 5 | `forma_pgto` | `varchar(45)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_0900_ai_ci` | chars=45; bytes=180 |
| 6 | `lancamento_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 8 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 9 | `chave` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb4` / `utf8mb4_0900_ai_ci` | chars=64; bytes=256 |
| 10 | `estornado_em` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 11 | `estornado_por` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 12 | `motivo_estorno` | `varchar(500)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_0900_ai_ci` | chars=500; bytes=2000 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `idx_recebimento_os` | Não | `BTREE` | Sim | `os_id` A | — |
| `uq_recebimento_chave` | Sim | `BTREE` | Sim | `chave` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `uq_recebimento_chave` | UNIQUE | `chave` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_recebimentos_os` | `os_id` → `os.idOs` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_financeiro_obrigacoes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (8)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `bruto_c` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 3 | `desconto_c` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 4 | `vencimento` | `date` | Não | NULL/ausente | — | — | — | — |
| 5 | `principal_id` | `int` | Não | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 6 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `garantia_inicio` | `date` | Sim | NULL/ausente | — | — | — | — |
| 8 | `origem` | `varchar(16)` | Sim | `"novo"` | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A | — |
| `principal_id` | Sim | `BTREE` | Sim | `principal_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id` | Sim |
| `principal_id` | UNIQUE | `principal_id` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_ob_lan` | `principal_id` → `lancamentos.idLancamentos` | RESTRICT | RESTRICT | NONE |
| `tf_ob_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (2):** `trifase_financeiro_eventos.os_id` (`tf_ev_os`); `trifase_financeiro_projecoes.os_id` (`tf_pr_os`).

## trifase_financeiro_eventos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (14)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `tipo` | `varchar(16)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=16; bytes=48 |
| 4 | `referencia_id` | `int` | Sim | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 5 | `valor_c` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `desconto_c` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `data_evento` | `date` | Não | NULL/ausente | — | — | — | — |
| 8 | `forma` | `varchar(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 9 | `lancamento_id` | `int` | Sim | NULL/ausente | `UNI` | — | — | p=10; s=0 |
| 10 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 11 | `motivo` | `varchar(500)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=500; bytes=1500 |
| 12 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 13 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 14 | `retificacao_cancelamento` | `varchar(32)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=32; bytes=96 |

### Índices (5)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `lancamento_id` | Sim | `BTREE` | Sim | `lancamento_id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `referencia_id` | Sim | `BTREE` | Sim | `referencia_id` A | — |
| `tf_ev_os` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (4)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `lancamento_id` | UNIQUE | `lancamento_id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |
| `referencia_id` | UNIQUE | `referencia_id` | Sim |

### Chaves estrangeiras de saída (3)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_ev_lan` | `lancamento_id` → `lancamentos.idLancamentos` | RESTRICT | RESTRICT | NONE |
| `tf_ev_os` | `os_id` → `trifase_financeiro_obrigacoes.os_id` | RESTRICT | RESTRICT | NONE |
| `tf_ev_ref` | `referencia_id` → `trifase_financeiro_eventos.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (1):** `trifase_financeiro_eventos.referencia_id` (`tf_ev_ref`).

## trifase_financeiro_projecoes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `lancamento_id` · Opções de criação: — · Comentário: —.

### Colunas (3)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `lancamento_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `ativo` | `int` | Não | `"1"` | — | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `lancamento_id` A | — |
| `tf_pr_os` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `lancamento_id` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_pr_lan` | `lancamento_id` → `lancamentos.idLancamentos` | RESTRICT | RESTRICT | NONE |
| `tf_pr_os` | `os_id` → `trifase_financeiro_obrigacoes.os_id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

