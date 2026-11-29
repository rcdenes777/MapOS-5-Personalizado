# Dicionário físico — Autenticação, administração e infraestrutura

[Índice do banco](README.md) · [Relacionamentos físicos](DER.md)

**Fonte:** [snapshot imutável DOC-DB-01](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual), MySQL 8.4.11, extraído em 2026-11-29 05:01:33 UTC. Revisão de aplicação d2f9b2e0; migration 20261128020000. Estado V-SCHEMA: metadados observados, não prova de uso por cada fluxo. Agrupamento editorial por domínio, não partição física do banco. Todos os valores abaixo foram derivados dos JSON publicados, sem registros de clientes.

**Cobertura:** 14 tabelas, 107 colunas, 23 índices, 1 FKs de saída e 16 constraints PK/UNIQUE/CHECK.

## Convenções

Tipo = COLUMN_TYPE de MySQL; Nulo = IS_NULLABLE. Default `NULL/ausente` indica metadado SQL NULL (não distingue DEFAULT NULL explícito de ausência de default); demais defaults são exibidos como strings JSON para preservar o valor informado. Chave = COLUMN_KEY (PRI/UNI/MUL ou vazio); não substitui a lista de índices. Collation ausente indica tipo sem collation de caracteres. Precisão/escala/comprimentos são metadados, não limites de negócio. Índices A/D = ascendente/descendente. A visibilidade e unicidade referem-se a cada índice inteiro. Relações sem FK não são inferidas neste dicionário.

## Navegação

- [`api_rate_limit`](#api_rate_limit)
- [`api_refresh_tokens`](#api_refresh_tokens)
- [`ci_sessions`](#ci_sessions)
- [`configuracoes`](#configuracoes)
- [`documentos`](#documentos)
- [`email_queue`](#email_queue)
- [`emitente`](#emitente)
- [`login_attempts`](#login_attempts)
- [`logs`](#logs)
- [`migrations`](#migrations)
- [`permissoes`](#permissoes)
- [`resets_de_senha`](#resets_de_senha)
- [`usuarios`](#usuarios)
- [`usuarios_codigos_recuperacao`](#usuarios_codigos_recuperacao)

## api_rate_limit

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `chave`, `janela` · Opções de criação: — · Comentário: —.

### Colunas (3)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `chave` | `char(64)` | Não | NULL/ausente | `PRI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 2 | `janela` | `int unsigned` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 3 | `total` | `int unsigned` | Não | `"0"` | — | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `chave` A, `janela` A | — |
| `janela` | Não | `BTREE` | Sim | `janela` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `chave`, `janela` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## api_refresh_tokens

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (10)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int unsigned` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `usuario_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `familia` | `char(32)` | Não | NULL/ausente | `MUL` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=32; bytes=96 |
| 4 | `token_hash` | `char(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 5 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 6 | `expira_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 7 | `usado_em` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 8 | `revogado_em` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 9 | `ip` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=45; bytes=135 |
| 10 | `user_agent` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=255; bytes=765 |

### Índices (4)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `api_refresh_tokens_hash` | Sim | `BTREE` | Sim | `token_hash` A | — |
| `familia` | Não | `BTREE` | Sim | `familia` A | — |
| `usuario_id` | Não | `BTREE` | Sim | `usuario_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `api_refresh_tokens_hash` | UNIQUE | `token_hash` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## ci_sessions

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_0900_ai_ci` · PK: ausente · Opções de criação: — · Comentário: —.

### Colunas (4)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `varchar(128)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_0900_ai_ci` | chars=128; bytes=512 |
| 2 | `ip_address` | `varchar(45)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_0900_ai_ci` | chars=45; bytes=180 |
| 3 | `timestamp` | `int unsigned` | Não | `"0"` | `MUL` | — | — | p=10; s=0 |
| 4 | `data` | `blob` | Não | NULL/ausente | — | — | — | chars=65535; bytes=65535 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `ci_sessions_timestamp` | Não | `BTREE` | Sim | `timestamp` A | — |

### Constraints declaradas (0)

Nenhuma PK, UNIQUE ou CHECK.

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## configuracoes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idConfig` · Opções de criação: — · Comentário: —.

### Colunas (3)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idConfig` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `config` | `varchar(20)` | Não | NULL/ausente | `UNI` | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 3 | `valor` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idConfig` A | — |
| `config` | Sim | `BTREE` | Sim | `config` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idConfig` | Sim |
| `config` | UNIQUE | `config` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## documentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idDocumentos` · Opções de criação: — · Comentário: —.

### Colunas (10)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idDocumentos` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `documento` | `varchar(70)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=70; bytes=280 |
| 3 | `descricao` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 4 | `file` | `varchar(100)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=100; bytes=400 |
| 5 | `path` | `varchar(300)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=300; bytes=1200 |
| 6 | `url` | `varchar(300)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=300; bytes=1200 |
| 7 | `cadastro` | `date` | Sim | NULL/ausente | — | — | — | — |
| 8 | `categoria` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 9 | `tipo` | `varchar(15)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=15; bytes=60 |
| 10 | `tamanho` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idDocumentos` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idDocumentos` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## email_queue

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (8)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `to` | `varchar(255)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 3 | `cc` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 4 | `bcc` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 5 | `message` | `text` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 6 | `status` | `enum('pending','sending','sent','failed')` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=7; bytes=28 |
| 7 | `date` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 8 | `headers` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## emitente

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (13)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `nome` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 3 | `cnpj` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 4 | `ie` | `varchar(50)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=50; bytes=200 |
| 5 | `rua` | `varchar(70)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=70; bytes=280 |
| 6 | `numero` | `varchar(15)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=15; bytes=60 |
| 7 | `bairro` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 8 | `cidade` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 9 | `uf` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 10 | `telefone` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 11 | `email` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 12 | `url_logo` | `varchar(225)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=225; bytes=900 |
| 13 | `cep` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## login_attempts

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (7)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int unsigned` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `escopo` | `varchar(20)` | Não | NULL/ausente | `MUL` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=20; bytes=60 |
| 3 | `tipo` | `varchar(10)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=10; bytes=30 |
| 4 | `chave` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 5 | `falhas` | `int unsigned` | Não | `"0"` | — | — | — | p=10; s=0 |
| 6 | `bloqueado_ate` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 7 | `ultima_falha` | `datetime` | Não | NULL/ausente | `MUL` | — | — | dt=0 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `login_attempts_chave` | Sim | `BTREE` | Sim | `escopo` A, `tipo` A, `chave` A | — |
| `ultima_falha` | Não | `BTREE` | Sim | `ultima_falha` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `login_attempts_chave` | UNIQUE | `escopo`, `tipo`, `chave` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## logs

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idLogs` · Opções de criação: — · Comentário: —.

### Colunas (6)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idLogs` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `usuario` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 3 | `tarefa` | `varchar(100)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=100; bytes=400 |
| 4 | `data` | `date` | Sim | NULL/ausente | — | — | — | — |
| 5 | `hora` | `time` | Sim | NULL/ausente | — | — | — | dt=0 |
| 6 | `ip` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idLogs` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idLogs` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## migrations

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_0900_ai_ci` · PK: ausente · Opções de criação: — · Comentário: —.

### Colunas (1)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `version` | `bigint` | Não | NULL/ausente | — | — | — | p=19; s=0 |

### Índices (0)

Nenhum índice no snapshot.

### Constraints declaradas (0)

Nenhuma PK, UNIQUE ou CHECK.

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## permissoes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idPermissao` · Opções de criação: — · Comentário: —.

### Colunas (6)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idPermissao` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `nome` | `varchar(80)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 3 | `permissoes` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 4 | `situacao` | `tinyint(1)` | Sim | NULL/ausente | — | — | — | p=3; s=0 |
| 5 | `data` | `date` | Sim | NULL/ausente | — | — | — | — |
| 6 | `exigir_2fa` | `tinyint(1)` | Não | `"0"` | — | — | — | p=3; s=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idPermissao` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idPermissao` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (1):** `usuarios.permissoes_id` (`fk_usuarios_permissoes1`).

## resets_de_senha

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (5)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `email` | `varchar(200)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=200; bytes=800 |
| 3 | `token` | `varchar(255)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 4 | `data_expiracao` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 5 | `token_utilizado` | `tinyint` | Não | NULL/ausente | — | — | — | p=3; s=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## usuarios

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idUsuarios` · Opções de criação: — · Comentário: —.

### Colunas (26)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idUsuarios` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `nome` | `varchar(80)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 3 | `rg` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 4 | `cpf` | `varchar(20)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 5 | `cep` | `varchar(9)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=9; bytes=36 |
| 6 | `rua` | `varchar(70)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=70; bytes=280 |
| 7 | `numero` | `varchar(15)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=15; bytes=60 |
| 8 | `bairro` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 9 | `cidade` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 10 | `estado` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 11 | `email` | `varchar(80)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 12 | `senha` | `varchar(200)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=200; bytes=800 |
| 13 | `telefone` | `varchar(20)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 14 | `celular` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 15 | `situacao` | `tinyint(1)` | Não | NULL/ausente | — | — | — | p=3; s=0 |
| 16 | `dataCadastro` | `date` | Não | NULL/ausente | — | — | — | — |
| 17 | `permissoes_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 18 | `dataExpiracao` | `date` | Sim | NULL/ausente | — | — | — | — |
| 19 | `url_image_user` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 20 | `totp_secreto` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 21 | `totp_ativado_em` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |
| 22 | `totp_ultimo_passo` | `bigint unsigned` | Sim | NULL/ausente | — | — | — | p=20; s=0 |
| 23 | `tema_modo` | `varchar(10)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=10; bytes=40 |
| 24 | `token_versao` | `int unsigned` | Sim | `"0"` | — | — | — | p=10; s=0 |
| 25 | `sessao_versao` | `int unsigned` | Sim | `"0"` | — | — | — | p=10; s=0 |
| 26 | `tema_cor` | `varchar(10)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=10; bytes=40 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idUsuarios` A | — |
| `fk_usuarios_permissoes1_idx` | Não | `BTREE` | Sim | `permissoes_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idUsuarios` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_usuarios_permissoes1` | `permissoes_id` → `permissoes.idPermissao` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (5):** `garantias.usuarios_id` (`fk_garantias_usuarios1`); `lancamentos.usuarios_id` (`fk_lancamentos_usuarios1`); `os.usuarios_id` (`fk_os_usuarios1`); `os_revisoes_orcamento.usuario_id` (`fk_os_revisoes_orcamento_usuario`); `vendas.usuarios_id` (`fk_vendas_usuarios1`).

## usuarios_codigos_recuperacao

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (5)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int unsigned` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `usuario_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `codigo_hash` | `char(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 4 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 5 | `usado_em` | `datetime` | Sim | NULL/ausente | — | — | — | dt=0 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `usuario_id` | Não | `BTREE` | Sim | `usuario_id` A | — |
| `usuarios_codigos_hash` | Sim | `BTREE` | Sim | `codigo_hash` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `usuarios_codigos_hash` | UNIQUE | `codigo_hash` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

