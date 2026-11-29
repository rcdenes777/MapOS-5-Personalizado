# Dicionário físico — Cadastros, equipamentos e ordens de serviço

[Índice do banco](README.md) · [Relacionamentos físicos](DER.md)

**Fonte:** [snapshot imutável DOC-DB-01](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual), MySQL 8.4.11, extraído em 2026-11-29 05:01:33 UTC. Revisão de aplicação d2f9b2e0; migration 20261128020000. Estado V-SCHEMA: metadados observados, não prova de uso por cada fluxo. Agrupamento editorial por domínio, não partição física do banco. Todos os valores abaixo foram derivados dos JSON publicados, sem registros de clientes.

**Cobertura:** 19 tabelas, 168 colunas, 44 índices, 18 FKs de saída e 24 constraints PK/UNIQUE/CHECK.

## Convenções

Tipo = COLUMN_TYPE de MySQL; Nulo = IS_NULLABLE. Default `NULL/ausente` indica metadado SQL NULL (não distingue DEFAULT NULL explícito de ausência de default); demais defaults são exibidos como strings JSON para preservar o valor informado. Chave = COLUMN_KEY (PRI/UNI/MUL ou vazio); não substitui a lista de índices. Collation ausente indica tipo sem collation de caracteres. Precisão/escala/comprimentos são metadados, não limites de negócio. Índices A/D = ascendente/descendente. A visibilidade e unicidade referem-se a cada índice inteiro. Relações sem FK não são inferidas neste dicionário.

## Navegação

- [`clientes`](#clientes)
- [`os`](#os)
- [`os_historico`](#os_historico)
- [`anotacoes_os`](#anotacoes_os)
- [`anexos`](#anexos)
- [`produtos`](#produtos)
- [`produtos_os`](#produtos_os)
- [`servicos`](#servicos)
- [`servicos_os`](#servicos_os)
- [`garantias`](#garantias)
- [`marcas`](#marcas)
- [`equipamentos`](#equipamentos)
- [`equipamentos_os`](#equipamentos_os)
- [`trifase_equipamento_modelos`](#trifase_equipamento_modelos)
- [`trifase_equipamentos`](#trifase_equipamentos)
- [`trifase_os_equipamentos`](#trifase_os_equipamentos)
- [`trifase_equipamento_correcoes`](#trifase_equipamento_correcoes)
- [`trifase_cadastros_eventos`](#trifase_cadastros_eventos)
- [`trifase_atendimentos`](#trifase_atendimentos)

## clientes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idClientes` · Opções de criação: — · Comentário: —.

### Colunas (21)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idClientes` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `asaas_id` | `varchar(255)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 3 | `nomeCliente` | `varchar(255)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 4 | `sexo` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 5 | `pessoa_fisica` | `tinyint(1)` | Não | `"1"` | — | — | — | p=3; s=0 |
| 6 | `documento` | `varchar(20)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 7 | `telefone` | `varchar(20)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 8 | `celular` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 9 | `email` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=100; bytes=400 |
| 10 | `senha` | `varchar(200)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=200; bytes=800 |
| 11 | `dataCadastro` | `date` | Sim | NULL/ausente | — | — | — | — |
| 12 | `rua` | `varchar(70)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=70; bytes=280 |
| 13 | `numero` | `varchar(15)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=15; bytes=60 |
| 14 | `bairro` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 15 | `cidade` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 16 | `estado` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 17 | `cep` | `varchar(20)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=20; bytes=80 |
| 18 | `contato` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 19 | `complemento` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 20 | `fornecedor` | `tinyint(1)` | Não | `"0"` | — | — | — | p=3; s=0 |
| 21 | `token_versao` | `int unsigned` | Sim | `"0"` | — | — | — | p=10; s=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idClientes` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idClientes` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (7):** `cobrancas.clientes_id` (`fk_cobrancas_clientes1`); `equipamentos.clientes_id` (`fk_equipanentos_clientes1`); `lancamentos.clientes_id` (`fk_lancamentos_clientes1`); `os.clientes_id` (`fk_os_clientes1`); `trifase_equipamentos.cliente_id` (`tf_eq_cliente`); `trifase_orcamento_eventos.ator_cliente_id` (`tf_orc_ator_cliente`); `vendas.clientes_id` (`fk_vendas_clientes1`).

## os

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idOs` · Opções de criação: — · Comentário: —.

### Colunas (18)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idOs` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `dataInicial` | `date` | Sim | NULL/ausente | — | — | — | — |
| 3 | `dataFinal` | `date` | Sim | NULL/ausente | — | — | — | — |
| 4 | `garantia` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 5 | `descricaoProduto` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 6 | `defeito` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 7 | `status` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 8 | `observacoes` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 9 | `laudoTecnico` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 10 | `valorTotal` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 11 | `desconto` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 12 | `valor_desconto` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 13 | `tipo_desconto` | `varchar(8)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=8; bytes=32 |
| 14 | `clientes_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 15 | `usuarios_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 16 | `lancamento` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 17 | `faturado` | `tinyint(1)` | Não | NULL/ausente | — | — | — | p=3; s=0 |
| 18 | `garantias_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (5)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idOs` A | — |
| `fk_os_clientes1` | Não | `BTREE` | Sim | `clientes_id` A | — |
| `fk_os_garantias1` | Não | `BTREE` | Sim | `garantias_id` A | — |
| `fk_os_lancamentos1` | Não | `BTREE` | Sim | `lancamento` A | — |
| `fk_os_usuarios1` | Não | `BTREE` | Sim | `usuarios_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idOs` | Sim |

### Chaves estrangeiras de saída (3)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_os_clientes1` | `clientes_id` → `clientes.idClientes` | NO ACTION | NO ACTION | NONE |
| `fk_os_lancamentos1` | `lancamento` → `lancamentos.idLancamentos` | NO ACTION | NO ACTION | NONE |
| `fk_os_usuarios1` | `usuarios_id` → `usuarios.idUsuarios` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (25):** `anexos.os_id` (`fk_anexos_os1`); `cobrancas.os_id` (`fk_cobrancas_os1`); `equipamentos_os.os_id` (`fk_equipamentos_os_os1`); `os_financeiro.os_id` (`fk_os_financeiro_os`); `os_recebimentos.os_id` (`fk_recebimentos_os`); `os_revisoes_orcamento.os_id` (`fk_os_revisoes_orcamento_os`); `produtos_os.os_id` (`fk_produtos_os_os1`); `servicos_os.os_id` (`fk_servicos_os_os1`); `trifase_atendimentos.os_id` (`tf_atend_os`); `trifase_cancelamentos.os_id` (`tf_cancelamento_os`); `trifase_entregas_estado.os_id` (`tf_ent_est_os`); `trifase_entregas_eventos.os_id` (`tf_ent_os`); `trifase_financeiro_obrigacoes.os_id` (`tf_ob_os`); `trifase_garantia_operacoes.os_id` (`tf_gop_os`); `trifase_garantia_operacoes.origem_id` (`tf_gop_raiz`); `trifase_garantia_reembolsos.os_id` (`tf_gr_os`); `trifase_garantia_retornos.anterior_id` (`tf_ret_anterior`); `trifase_garantia_retornos.origem_id` (`tf_ret_origem`); `trifase_garantia_retornos.os_id` (`tf_ret_os`); `trifase_garantia_trocas.os_id` (`tf_gt_os`); `trifase_orcamento_estado.os_id` (`tf_orc_est_os`); `trifase_orcamento_eventos.os_id` (`tf_orc_evt_os`); `trifase_orcamento_versoes.os_id` (`tf_orc_os`); `trifase_os_custos.os_id` (`tf_custo_os`); `trifase_os_equipamentos.os_id` (`tf_eq_os`).

## os_historico

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `idHistorico` · Opções de criação: — · Comentário: —.

### Colunas (6)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idHistorico` | `int unsigned` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `status_anterior` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=45; bytes=135 |
| 4 | `status_novo` | `varchar(45)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=45; bytes=135 |
| 5 | `usuarios_id` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 6 | `data_hora` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idHistorico` A | — |
| `os_id` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idHistorico` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## anotacoes_os

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idAnotacoes` · Opções de criação: — · Comentário: —.

### Colunas (4)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idAnotacoes` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `anotacao` | `varchar(255)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=255; bytes=1020 |
| 3 | `data_hora` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 4 | `os_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idAnotacoes` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idAnotacoes` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## anexos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idAnexos` · Opções de criação: — · Comentário: —.

### Colunas (6)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idAnexos` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `anexo` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 3 | `thumb` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 4 | `url` | `varchar(300)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=300; bytes=1200 |
| 5 | `path` | `varchar(300)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=300; bytes=1200 |
| 6 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idAnexos` A | — |
| `fk_anexos_os1` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idAnexos` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_anexos_os1` | `os_id` → `os.idOs` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## produtos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idProdutos` · Opções de criação: — · Comentário: —.

### Colunas (10)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idProdutos` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `codDeBarra` | `varchar(70)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=70; bytes=280 |
| 3 | `descricao` | `varchar(80)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 4 | `unidade` | `varchar(10)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=10; bytes=40 |
| 5 | `precoCompra` | `decimal(10,2)` | Sim | NULL/ausente | — | — | — | p=10; s=2 |
| 6 | `precoVenda` | `decimal(10,2)` | Não | NULL/ausente | — | — | — | p=10; s=2 |
| 7 | `estoque` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 8 | `estoqueMinimo` | `int` | Sim | NULL/ausente | — | — | — | p=10; s=0 |
| 9 | `saida` | `tinyint(1)` | Sim | NULL/ausente | — | — | — | p=3; s=0 |
| 10 | `entrada` | `tinyint(1)` | Sim | NULL/ausente | — | — | — | p=3; s=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idProdutos` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idProdutos` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (4):** `itens_de_vendas.produtos_id` (`fk_itens_de_vendas_produtos1`); `produtos_os.produtos_id` (`fk_produtos_os_produtos1`); `trifase_estoque_eventos.produto_id` (`tf_est_prod`); `trifase_garantia_trocas.produto_id` (`tf_gt_prod`).

## produtos_os

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idProdutos_os` · Opções de criação: — · Comentário: —.

### Colunas (9)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idProdutos_os` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `quantidade` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 3 | `descricao` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 4 | `preco` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 5 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 6 | `produtos_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 7 | `subTotal` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 8 | `desconto` | `decimal(10,2)` | Não | `"0.00"` | — | — | — | p=10; s=2 |
| 9 | `tipo_desconto` | `varchar(8)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=8; bytes=32 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idProdutos_os` A | — |
| `fk_produtos_os_os1` | Não | `BTREE` | Sim | `os_id` A | — |
| `fk_produtos_os_produtos1` | Não | `BTREE` | Sim | `produtos_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idProdutos_os` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_produtos_os_os1` | `os_id` → `os.idOs` | NO ACTION | NO ACTION | NONE |
| `fk_produtos_os_produtos1` | `produtos_id` → `produtos.idProdutos` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## servicos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idServicos` · Opções de criação: — · Comentário: —.

### Colunas (4)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idServicos` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `nome` | `varchar(45)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 3 | `descricao` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 4 | `preco` | `decimal(10,2)` | Não | NULL/ausente | — | — | — | p=10; s=2 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idServicos` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idServicos` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (2):** `servicos_os.servicos_id` (`fk_servicos_os_servicos1`); `trifase_servico_custos.servico_id` (`tf_custo_servico`).

## servicos_os

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idServicos_os` · Opções de criação: — · Comentário: —.

### Colunas (9)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idServicos_os` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `servico` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 3 | `quantidade` | `double` | Sim | NULL/ausente | — | — | — | p=22 |
| 4 | `preco` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 5 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 6 | `servicos_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 7 | `subTotal` | `decimal(10,2)` | Sim | `"0.00"` | — | — | — | p=10; s=2 |
| 8 | `desconto` | `decimal(10,2)` | Não | `"0.00"` | — | — | — | p=10; s=2 |
| 9 | `tipo_desconto` | `varchar(8)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=8; bytes=32 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idServicos_os` A | — |
| `fk_servicos_os_os1` | Não | `BTREE` | Sim | `os_id` A | — |
| `fk_servicos_os_servicos1` | Não | `BTREE` | Sim | `servicos_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idServicos_os` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_servicos_os_os1` | `os_id` → `os.idOs` | NO ACTION | NO ACTION | NONE |
| `fk_servicos_os_servicos1` | `servicos_id` → `servicos.idServicos` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## garantias

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idGarantias` · Opções de criação: — · Comentário: —.

### Colunas (5)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idGarantias` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `dataGarantia` | `date` | Sim | NULL/ausente | — | — | — | — |
| 3 | `refGarantia` | `varchar(15)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=15; bytes=60 |
| 4 | `textoGarantia` | `text` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=65535; bytes=65535 |
| 5 | `usuarios_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idGarantias` A | — |
| `fk_garantias_usuarios1` | Não | `BTREE` | Sim | `usuarios_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idGarantias` | Sim |

### Chaves estrangeiras de saída (1)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_garantias_usuarios1` | `usuarios_id` → `usuarios.idUsuarios` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## marcas

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idMarcas` · Opções de criação: — · Comentário: —.

### Colunas (4)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idMarcas` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `marca` | `varchar(100)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=100; bytes=400 |
| 3 | `cadastro` | `date` | Sim | NULL/ausente | — | — | — | — |
| 4 | `situacao` | `tinyint(1)` | Sim | NULL/ausente | — | — | — | p=3; s=0 |

### Índices (1)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idMarcas` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idMarcas` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (1):** `equipamentos.marcas_id` (`fk_equipanentos_marcas1`).

## equipamentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idEquipamentos` · Opções de criação: — · Comentário: —.

### Colunas (12)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idEquipamentos` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `equipamento` | `varchar(150)` | Não | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=150; bytes=600 |
| 3 | `num_serie` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 4 | `modelo` | `varchar(80)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=80; bytes=320 |
| 5 | `cor` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 6 | `descricao` | `varchar(150)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=150; bytes=600 |
| 7 | `tensao` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 8 | `potencia` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 9 | `voltagem` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 10 | `data_fabricacao` | `date` | Sim | NULL/ausente | — | — | — | — |
| 11 | `marcas_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 12 | `clientes_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idEquipamentos` A | — |
| `fk_equipanentos_clientes1_idx` | Não | `BTREE` | Sim | `clientes_id` A | — |
| `fk_equipanentos_marcas1_idx` | Não | `BTREE` | Sim | `marcas_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idEquipamentos` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_equipanentos_clientes1` | `clientes_id` → `clientes.idClientes` | NO ACTION | NO ACTION | NONE |
| `fk_equipanentos_marcas1` | `marcas_id` → `marcas.idMarcas` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (1):** `equipamentos_os.equipamentos_id` (`fk_equipamentos_os_equipanentos1`).

## equipamentos_os

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb4_general_ci` · PK: `idEquipamentos_os` · Opções de criação: — · Comentário: —.

### Colunas (6)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `idEquipamentos_os` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `defeito_declarado` | `varchar(200)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=200; bytes=800 |
| 3 | `defeito_encontrado` | `varchar(200)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=200; bytes=800 |
| 4 | `solucao` | `varchar(45)` | Sim | NULL/ausente | — | — | `utf8mb4` / `utf8mb4_general_ci` | chars=45; bytes=180 |
| 5 | `equipamentos_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 6 | `os_id` | `int` | Sim | NULL/ausente | `MUL` | — | — | p=10; s=0 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `idEquipamentos_os` A | — |
| `fk_equipamentos_os_equipanentos1_idx` | Não | `BTREE` | Sim | `equipamentos_id` A | — |
| `fk_equipamentos_os_os1_idx` | Não | `BTREE` | Sim | `os_id` A | — |

### Constraints declaradas (1)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `idEquipamentos_os` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `fk_equipamentos_os_equipanentos1` | `equipamentos_id` → `equipamentos.idEquipamentos` | NO ACTION | NO ACTION | NONE |
| `fk_equipamentos_os_os1` | `os_id` → `os.idOs` | NO ACTION | NO ACTION | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_equipamento_modelos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (7)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `tipo` | `varchar(24)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=24; bytes=72 |
| 3 | `marca` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 4 | `modelo` | `varchar(160)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=160; bytes=480 |
| 5 | `chave` | `char(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 6 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 7 | `atualizado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |

### Índices (2)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `chave` | Sim | `BTREE` | Sim | `chave` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `chave` | UNIQUE | `chave` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (1):** `trifase_equipamentos.modelo_id` (`tf_eq_modelo`).

## trifase_equipamentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (9)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `modelo_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `cliente_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 4 | `selo` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 5 | `selo_chave` | `char(64)` | Sim | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 6 | `serie` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 7 | `imei` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 8 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 9 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |

### Índices (4)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `selo_chave` | Sim | `BTREE` | Sim | `selo_chave` A | — |
| `tf_eq_cliente` | Não | `BTREE` | Sim | `cliente_id` A | — |
| `tf_eq_modelo` | Não | `BTREE` | Sim | `modelo_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `selo_chave` | UNIQUE | `selo_chave` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_eq_cliente` | `cliente_id` → `clientes.idClientes` | RESTRICT | RESTRICT | NONE |
| `tf_eq_modelo` | `modelo_id` → `trifase_equipamento_modelos.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (4):** `trifase_garantia_retornos.equipamento_id` (`tf_ret_unidade`); `trifase_garantia_trocas.antiga_id` (`tf_gt_antiga`); `trifase_garantia_trocas.nova_id` (`tf_gt_nova`); `trifase_os_equipamentos.equipamento_id` (`tf_eq_unidade`).

## trifase_os_equipamentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (14)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `equipamento_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `tipo` | `varchar(24)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=24; bytes=72 |
| 4 | `marca` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 5 | `modelo` | `varchar(160)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=160; bytes=480 |
| 6 | `selo` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 7 | `serie` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 8 | `imei` | `varchar(100)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=100; bytes=300 |
| 9 | `itens_recebidos` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 10 | `estado_entrada` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 11 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 12 | `vinculado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 13 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 14 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `os_id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `tf_eq_unidade` | Não | `BTREE` | Sim | `equipamento_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `os_id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (2)

| Constraint | Colunas locais → destino | ON DELETE | ON UPDATE | MATCH |
|---|---|---|---|---|
| `tf_eq_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |
| `tf_eq_unidade` | `equipamento_id` → `trifase_equipamentos.id` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

## trifase_equipamento_correcoes

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (9)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `os_id` | `int` | Não | NULL/ausente | `MUL` | — | — | p=10; s=0 |
| 3 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 4 | `antes` | `longtext` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=4294967295; bytes=4294967295 |
| 5 | `depois` | `longtext` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=4294967295; bytes=4294967295 |
| 6 | `motivo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 7 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 8 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 9 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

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

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## trifase_cadastros_eventos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `id` · Opções de criação: — · Comentário: —.

### Colunas (10)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `id` | `int` | Não | NULL/ausente | `PRI` | `auto_increment` | — | p=10; s=0 |
| 2 | `tipo` | `varchar(24)` | Não | NULL/ausente | `MUL` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=24; bytes=72 |
| 3 | `recurso_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 4 | `antes` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 5 | `depois` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 6 | `motivo` | `text` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=65535; bytes=65535 |
| 7 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 8 | `criado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |
| 9 | `operacao` | `varchar(64)` | Não | NULL/ausente | `UNI` | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |
| 10 | `payload_hash` | `char(64)` | Não | NULL/ausente | — | — | `utf8mb3` / `utf8mb3_general_ci` | chars=64; bytes=192 |

### Índices (3)

| Índice | Único | Tipo | Visível | Colunas / expressões em ordem | Comentário |
|---|:---:|---|:---:|---|---|
| `PRIMARY` | Sim | `BTREE` | Sim | `id` A | — |
| `operacao` | Sim | `BTREE` | Sim | `operacao` A | — |
| `tipo_recurso_id` | Não | `BTREE` | Sim | `tipo` A, `recurso_id` A | — |

### Constraints declaradas (2)

| Nome | Tipo | Colunas / expressão | Enforced |
|---|---|---|:---:|
| `PRIMARY` | PRIMARY KEY | `id` | Sim |
| `operacao` | UNIQUE | `operacao` | Sim |

### Chaves estrangeiras de saída (0)

Nenhuma FK física de saída. Isso não exclui vínculos mantidos pelo código.

**Referências físicas recebidas (0):** nenhuma.

## trifase_atendimentos

Motor: `InnoDB` · Tipo: `BASE TABLE` · Collation: `utf8mb3_general_ci` · PK: `os_id` · Opções de criação: — · Comentário: —.

### Colunas (5)

| # | Coluna | Tipo SQL | Nulo | Default | Chave | Extra | Charset / collation | Comprimento / precisão |
|---:|---|---|:---:|---|---|---|---|---|
| 1 | `os_id` | `int` | Não | NULL/ausente | `PRI` | — | — | p=10; s=0 |
| 2 | `concluido_em` | `date` | Não | NULL/ausente | — | — | — | — |
| 3 | `garantia_dias` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 4 | `usuario_id` | `int` | Não | NULL/ausente | — | — | — | p=10; s=0 |
| 5 | `registrado_em` | `datetime` | Não | NULL/ausente | — | — | — | dt=0 |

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
| `tf_atend_os` | `os_id` → `os.idOs` | RESTRICT | RESTRICT | NONE |

**Referências físicas recebidas (0):** nenhuma.

