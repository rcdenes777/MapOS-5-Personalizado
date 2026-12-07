# DER detalhado — campos e tipos por domínio

**Estado:** V-SCHEMA derivado, não nova extração. Snapshot DOC-DB-01 de 29/11/2026; MySQL 8.4.11; código d2f9b2e0, migration 20261128020000. Base documental [4bdb021d](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/4bdb021d1e4e363faaed8616117d4d4aa1e4a271/docs/engenharia). Não representa commits locais ou schema vivo.

Complemento visual de [DER compacto](DER.md) e [dicionário físico](README.md). Mantém as 75 relações físicas e cardinalidades do DER canônico; expande os atributos das tabelas próprias de cada volume. Tabelas externas repetem apenas os campos já presentes no DER compacto. Tipos SQL exatos e nulabilidade aparecem nos comentários dos atributos; o primeiro token é o tipo base para compatibilidade Mermaid. PK/FK vêm do DER e do dicionário; UK não é anotado para evitar inferir unicidade individual de índices compostos. Índices, defaults e constraints completos: volumes originais. Relações lógicas sem FK: seção própria de [DER.md](DER.md). Não usar o desenho para inferir efeitos de negócio, uso do legado ou dados reais.

## CADASTROS OS — 19 tabelas / 168 campos / 18 FKs de saída

Fonte: [CADASTROS_OS.md](CADASTROS_OS.md). Para navegação e contexto de negócio, prefira o DER compacto.

```mermaid
erDiagram
    clientes {
        int idClientes PK "int | NOT NULL"
        varchar asaas_id "varchar(255) | NULL"
        varchar nomeCliente "varchar(255) | NOT NULL"
        varchar sexo "varchar(20) | NULL"
        tinyint pessoa_fisica "tinyint(1) | NOT NULL"
        varchar documento "varchar(20) | NOT NULL"
        varchar telefone "varchar(20) | NOT NULL"
        varchar celular "varchar(20) | NULL"
        varchar email "varchar(100) | NOT NULL"
        varchar senha "varchar(200) | NOT NULL"
        date dataCadastro "date | NULL"
        varchar rua "varchar(70) | NULL"
        varchar numero "varchar(15) | NULL"
        varchar bairro "varchar(45) | NULL"
        varchar cidade "varchar(45) | NULL"
        varchar estado "varchar(20) | NULL"
        varchar cep "varchar(20) | NULL"
        varchar contato "varchar(45) | NULL"
        varchar complemento "varchar(45) | NULL"
        tinyint fornecedor "tinyint(1) | NOT NULL"
        int token_versao "int unsigned | NULL"
    }
    os {
        int idOs PK "int | NOT NULL"
        date dataInicial "date | NULL"
        date dataFinal "date | NULL"
        varchar garantia "varchar(45) | NULL"
        text descricaoProduto "text | NULL"
        text defeito "text | NULL"
        varchar status "varchar(45) | NULL"
        text observacoes "text | NULL"
        text laudoTecnico "text | NULL"
        decimal valorTotal "decimal(10,2) | NULL"
        decimal desconto "decimal(10,2) | NULL"
        decimal valor_desconto "decimal(10,2) | NULL"
        varchar tipo_desconto "varchar(8) | NULL"
        int clientes_id FK "int | NOT NULL"
        int usuarios_id FK "int | NOT NULL"
        int lancamento FK "int | NULL"
        tinyint faturado "tinyint(1) | NOT NULL"
        int garantias_id "int | NULL"
    }
    os_historico {
        int idHistorico PK "int unsigned | NOT NULL"
        int os_id "int | NOT NULL"
        varchar status_anterior "varchar(45) | NULL"
        varchar status_novo "varchar(45) | NOT NULL"
        int usuarios_id "int | NULL"
        datetime data_hora "datetime | NOT NULL"
    }
    anotacoes_os {
        int idAnotacoes PK "int | NOT NULL"
        varchar anotacao "varchar(255) | NOT NULL"
        datetime data_hora "datetime | NOT NULL"
        int os_id "int | NOT NULL"
    }
    anexos {
        int idAnexos PK "int | NOT NULL"
        varchar anexo "varchar(45) | NULL"
        varchar thumb "varchar(45) | NULL"
        varchar url "varchar(300) | NULL"
        varchar path "varchar(300) | NULL"
        int os_id FK "int | NOT NULL"
    }
    produtos {
        int idProdutos PK "int | NOT NULL"
        varchar codDeBarra "varchar(70) | NOT NULL"
        varchar descricao "varchar(80) | NOT NULL"
        varchar unidade "varchar(10) | NULL"
        decimal precoCompra "decimal(10,2) | NULL"
        decimal precoVenda "decimal(10,2) | NOT NULL"
        int estoque "int | NOT NULL"
        int estoqueMinimo "int | NULL"
        tinyint saida "tinyint(1) | NULL"
        tinyint entrada "tinyint(1) | NULL"
    }
    produtos_os {
        int idProdutos_os PK "int | NOT NULL"
        int quantidade "int | NOT NULL"
        varchar descricao "varchar(80) | NULL"
        decimal preco "decimal(10,2) | NULL"
        int os_id FK "int | NOT NULL"
        int produtos_id FK "int | NOT NULL"
        decimal subTotal "decimal(10,2) | NULL"
        decimal desconto "decimal(10,2) | NOT NULL"
        varchar tipo_desconto "varchar(8) | NULL"
    }
    servicos {
        int idServicos PK "int | NOT NULL"
        varchar nome "varchar(45) | NOT NULL"
        varchar descricao "varchar(45) | NULL"
        decimal preco "decimal(10,2) | NOT NULL"
    }
    servicos_os {
        int idServicos_os PK "int | NOT NULL"
        varchar servico "varchar(80) | NULL"
        double quantidade "double | NULL"
        decimal preco "decimal(10,2) | NULL"
        int os_id FK "int | NOT NULL"
        int servicos_id FK "int | NOT NULL"
        decimal subTotal "decimal(10,2) | NULL"
        decimal desconto "decimal(10,2) | NOT NULL"
        varchar tipo_desconto "varchar(8) | NULL"
    }
    garantias {
        int idGarantias PK "int | NOT NULL"
        date dataGarantia "date | NULL"
        varchar refGarantia "varchar(15) | NULL"
        text textoGarantia "text | NULL"
        int usuarios_id FK "int | NULL"
    }
    marcas {
        int idMarcas PK "int | NOT NULL"
        varchar marca "varchar(100) | NULL"
        date cadastro "date | NULL"
        tinyint situacao "tinyint(1) | NULL"
    }
    equipamentos {
        int idEquipamentos PK "int | NOT NULL"
        varchar equipamento "varchar(150) | NOT NULL"
        varchar num_serie "varchar(80) | NULL"
        varchar modelo "varchar(80) | NULL"
        varchar cor "varchar(45) | NULL"
        varchar descricao "varchar(150) | NULL"
        varchar tensao "varchar(45) | NULL"
        varchar potencia "varchar(45) | NULL"
        varchar voltagem "varchar(45) | NULL"
        date data_fabricacao "date | NULL"
        int marcas_id FK "int | NULL"
        int clientes_id FK "int | NULL"
    }
    equipamentos_os {
        int idEquipamentos_os PK "int | NOT NULL"
        varchar defeito_declarado "varchar(200) | NULL"
        varchar defeito_encontrado "varchar(200) | NULL"
        varchar solucao "varchar(45) | NULL"
        int equipamentos_id FK "int | NULL"
        int os_id FK "int | NULL"
    }
    trifase_equipamento_modelos {
        int id PK "int | NOT NULL"
        varchar tipo "varchar(24) | NOT NULL"
        varchar marca "varchar(100) | NOT NULL"
        varchar modelo "varchar(160) | NOT NULL"
        char chave "char(64) | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime atualizado_em "datetime | NOT NULL"
    }
    trifase_equipamentos {
        int id PK "int | NOT NULL"
        int modelo_id FK "int | NOT NULL"
        int cliente_id FK "int | NOT NULL"
        varchar selo "varchar(100) | NOT NULL"
        char selo_chave "char(64) | NULL"
        varchar serie "varchar(100) | NOT NULL"
        varchar imei "varchar(100) | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
    }
    trifase_os_equipamentos {
        int os_id PK,FK "int | NOT NULL"
        int equipamento_id FK "int | NOT NULL"
        varchar tipo "varchar(24) | NOT NULL"
        varchar marca "varchar(100) | NOT NULL"
        varchar modelo "varchar(160) | NOT NULL"
        varchar selo "varchar(100) | NOT NULL"
        varchar serie "varchar(100) | NOT NULL"
        varchar imei "varchar(100) | NOT NULL"
        text itens_recebidos "text | NOT NULL"
        text estado_entrada "text | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime vinculado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_equipamento_correcoes {
        int id PK "int | NOT NULL"
        int os_id "int | NOT NULL"
        int usuario_id "int | NOT NULL"
        longtext antes "longtext | NOT NULL"
        longtext depois "longtext | NOT NULL"
        text motivo "text | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_cadastros_eventos {
        int id PK "int | NOT NULL"
        varchar tipo "varchar(24) | NOT NULL"
        int recurso_id "int | NOT NULL"
        text antes "text | NOT NULL"
        text depois "text | NOT NULL"
        text motivo "text | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_atendimentos {
        int os_id PK,FK "int | NOT NULL"
        date concluido_em "date | NOT NULL"
        int garantia_dias "int | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime registrado_em "datetime | NOT NULL"
    }
    usuarios {
        int idUsuarios PK
    }
    lancamentos {
        int idLancamentos PK
    }
    os ||..o{ anexos : "os_id"
    clientes |o..o{ equipamentos : "clientes_id"
    marcas |o..o{ equipamentos : "marcas_id"
    equipamentos |o..o{ equipamentos_os : "equipamentos_id"
    os |o..o{ equipamentos_os : "os_id"
    usuarios |o..o{ garantias : "usuarios_id"
    clientes ||..o{ os : "clientes_id"
    lancamentos |o..o{ os : "lancamento"
    usuarios ||..o{ os : "usuarios_id"
    os ||..o{ produtos_os : "os_id"
    produtos ||..o{ produtos_os : "produtos_id"
    os ||..o{ servicos_os : "os_id"
    servicos ||..o{ servicos_os : "servicos_id"
    os ||--o| trifase_atendimentos : "os_id"
    clientes ||..o{ trifase_equipamentos : "cliente_id"
    trifase_equipamento_modelos ||..o{ trifase_equipamentos : "modelo_id"
    os ||--o| trifase_os_equipamentos : "os_id"
    trifase_equipamentos ||..o{ trifase_os_equipamentos : "equipamento_id"
```

## FINANCEIRO — 11 tabelas / 117 campos / 21 FKs de saída

Fonte: [FINANCEIRO.md](FINANCEIRO.md). Para navegação e contexto de negócio, prefira o DER compacto.

```mermaid
erDiagram
    categorias {
        int idCategorias PK "int | NOT NULL"
        varchar categoria "varchar(80) | NULL"
        date cadastro "date | NULL"
        tinyint status "tinyint(1) | NULL"
        varchar tipo "varchar(15) | NULL"
    }
    contas {
        int idContas PK "int | NOT NULL"
        varchar conta "varchar(45) | NULL"
        varchar banco "varchar(45) | NULL"
        varchar numero "varchar(45) | NULL"
        decimal saldo "decimal(10,2) | NULL"
        date cadastro "date | NULL"
        tinyint status "tinyint(1) | NULL"
        varchar tipo "varchar(80) | NULL"
    }
    lancamentos {
        int idLancamentos PK "int | NOT NULL"
        varchar descricao "varchar(255) | NULL"
        decimal valor "decimal(10,2) | NULL"
        decimal desconto "decimal(10,2) | NULL"
        decimal valor_desconto "decimal(10,2) | NULL"
        varchar tipo_desconto "varchar(8) | NULL"
        date data_vencimento "date | NOT NULL"
        date data_pagamento "date | NULL"
        tinyint baixado "tinyint(1) | NULL"
        varchar cliente_fornecedor "varchar(255) | NULL"
        varchar forma_pgto "varchar(100) | NULL"
        varchar tipo "varchar(45) | NULL"
        varchar anexo "varchar(250) | NULL"
        text observacoes "text | NULL"
        int clientes_id FK "int | NULL"
        int categorias_id FK "int | NULL"
        int contas_id FK "int | NULL"
        int vendas_id "int | NULL"
        int usuarios_id FK "int | NOT NULL"
        int os_id "int | NULL"
    }
    cobrancas {
        int idCobranca PK "int | NOT NULL"
        varchar charge_id "varchar(255) | NULL"
        date conditional_discount_date "date | NULL"
        datetime created_at "datetime | NULL"
        int custom_id "int | NULL"
        date expire_at "date | NOT NULL"
        varchar message "varchar(255) | NOT NULL"
        varchar payment_method "varchar(11) | NULL"
        varchar payment_url "varchar(255) | NULL"
        varchar request_delivery_address "varchar(64) | NULL"
        varchar status "varchar(36) | NOT NULL"
        varchar total "varchar(15) | NULL"
        varchar barcode "varchar(255) | NOT NULL"
        varchar link "varchar(255) | NOT NULL"
        varchar payment_gateway "varchar(255) | NULL"
        varchar payment "varchar(64) | NOT NULL"
        varchar pdf "varchar(255) | NULL"
        int vendas_id FK "int | NULL"
        int os_id FK "int | NULL"
        int clientes_id FK "int | NULL"
    }
    vendas {
        int idVendas PK "int | NOT NULL"
        date dataVenda "date | NULL"
        decimal valorTotal "decimal(10,2) | NULL"
        decimal desconto "decimal(10,2) | NULL"
        decimal valor_desconto "decimal(10,2) | NULL"
        varchar tipo_desconto "varchar(8) | NULL"
        tinyint faturado "tinyint(1) | NULL"
        text observacoes "text | NULL"
        text observacoes_cliente "text | NULL"
        int clientes_id FK "int | NOT NULL"
        int usuarios_id FK "int | NULL"
        int lancamentos_id FK "int | NULL"
        varchar status "varchar(45) | NULL"
        int garantia "int | NULL"
    }
    itens_de_vendas {
        int idItens PK "int | NOT NULL"
        decimal subTotal "decimal(10,2) | NULL"
        int quantidade "int | NULL"
        decimal preco "decimal(10,2) | NULL"
        int vendas_id FK "int | NOT NULL"
        int produtos_id FK "int | NOT NULL"
        decimal desconto "decimal(10,2) | NOT NULL"
        varchar tipo_desconto "varchar(8) | NULL"
    }
    os_financeiro {
        int os_id PK,FK "int | NOT NULL"
        decimal total "decimal(12,2) | NOT NULL"
        date vencimento "date | NOT NULL"
        int pendente_id "int | NULL"
        datetime criado_em "datetime | NOT NULL"
    }
    os_recebimentos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        decimal valor "decimal(12,2) | NOT NULL"
        date data_recebimento "date | NOT NULL"
        varchar forma_pgto "varchar(45) | NOT NULL"
        int lancamento_id "int | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar chave "varchar(64) | NOT NULL"
        datetime estornado_em "datetime | NULL"
        int estornado_por "int | NULL"
        varchar motivo_estorno "varchar(500) | NULL"
    }
    trifase_financeiro_obrigacoes {
        int os_id PK,FK "int | NOT NULL"
        int bruto_c "int | NOT NULL"
        int desconto_c "int | NOT NULL"
        date vencimento "date | NOT NULL"
        int principal_id FK "int | NOT NULL"
        int usuario_id "int | NOT NULL"
        date garantia_inicio "date | NULL"
        varchar origem "varchar(16) | NULL"
    }
    trifase_financeiro_eventos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        varchar tipo "varchar(16) | NOT NULL"
        int referencia_id FK "int | NULL"
        int valor_c "int | NOT NULL"
        int desconto_c "int | NOT NULL"
        date data_evento "date | NOT NULL"
        varchar forma "varchar(64) | NOT NULL"
        int lancamento_id FK "int | NULL"
        int usuario_id "int | NOT NULL"
        varchar motivo "varchar(500) | NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
        varchar retificacao_cancelamento "varchar(32) | NULL"
    }
    trifase_financeiro_projecoes {
        int lancamento_id PK,FK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int ativo "int | NOT NULL"
    }
    clientes {
        int idClientes PK
    }
    os {
        int idOs PK
    }
    produtos {
        int idProdutos PK
    }
    usuarios {
        int idUsuarios PK
    }
    clientes |o..o{ cobrancas : "clientes_id"
    os |o..o{ cobrancas : "os_id"
    vendas |o..o{ cobrancas : "vendas_id"
    produtos ||..o{ itens_de_vendas : "produtos_id"
    vendas ||..o{ itens_de_vendas : "vendas_id"
    categorias |o..o{ lancamentos : "categorias_id"
    clientes |o..o{ lancamentos : "clientes_id"
    contas |o..o{ lancamentos : "contas_id"
    usuarios ||..o{ lancamentos : "usuarios_id"
    os ||--o| os_financeiro : "os_id"
    os ||..o{ os_recebimentos : "os_id"
    lancamentos |o..o| trifase_financeiro_eventos : "lancamento_id"
    trifase_financeiro_obrigacoes ||..o{ trifase_financeiro_eventos : "os_id"
    trifase_financeiro_eventos |o..o| trifase_financeiro_eventos : "referencia_id"
    lancamentos ||..o| trifase_financeiro_obrigacoes : "principal_id"
    os ||--o| trifase_financeiro_obrigacoes : "os_id"
    lancamentos ||--o| trifase_financeiro_projecoes : "lancamento_id"
    trifase_financeiro_obrigacoes ||..o{ trifase_financeiro_projecoes : "os_id"
    clientes ||..o{ vendas : "clientes_id"
    lancamentos |o..o{ vendas : "lancamentos_id"
    usuarios |o..o{ vendas : "usuarios_id"
```

## OPERACOES — 11 tabelas / 126 campos / 26 FKs de saída

Fonte: [OPERACOES.md](OPERACOES.md). Para navegação e contexto de negócio, prefira o DER compacto.

```mermaid
erDiagram
    trifase_cancelamentos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        varchar tipo "varchar(16) | NOT NULL"
        int pedido_id "int | NULL"
        varchar solicitante "varchar(160) | NOT NULL"
        text motivo "text | NOT NULL"
        text retrato "text | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_entregas_estado {
        int os_id PK,FK "int | NOT NULL"
        int evento_id FK "int | NOT NULL"
    }
    trifase_entregas_eventos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        varchar tipo "varchar(16) | NOT NULL"
        int referencia_id FK "int | NULL"
        datetime entregue_em "datetime | NULL"
        datetime registrado_em "datetime | NOT NULL"
        int usuario_id "int | NOT NULL"
        varchar recebedor "varchar(150) | NULL"
        int terceiro "int | NOT NULL"
        varchar autorizacao "varchar(500) | NULL"
        text equipamento "text | NULL"
        text itens "text | NULL"
        text observacoes "text | NULL"
        int confirmou_condicoes "int | NOT NULL"
        varchar motivo "varchar(500) | NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_estoque_eventos {
        int id PK "int | NOT NULL"
        int produto_id FK "int | NOT NULL"
        varchar tipo "varchar(32) | NOT NULL"
        varchar origem "varchar(100) | NOT NULL"
        int quantidade "int | NOT NULL"
        int saldo_antes "int | NOT NULL"
        int saldo_depois "int | NOT NULL"
        bigint custo_unitario_c "bigint | NULL"
        date data_movimento "date | NOT NULL"
        text motivo "text | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
        int os_id "int | NULL"
        int os_item_id "int | NULL"
    }
    trifase_garantia_eventos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        varchar tipo "varchar(20) | NOT NULL"
        varchar cobertura "varchar(20) | NOT NULL"
        text diagnostico "text | NOT NULL"
        varchar solucao "varchar(24) | NOT NULL"
        text motivo "text | NOT NULL"
        bigint valor_c "bigint | NOT NULL"
        int minutos "int | NOT NULL"
        int referencia_id FK "int | NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_garantia_operacoes {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int origem_id FK "int | NOT NULL"
        int avaliacao_id FK "int | NOT NULL"
        varchar tipo "varchar(32) | NOT NULL"
        text dados "text | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_garantia_reembolsos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int origem_id "int | NOT NULL"
        int evento_id FK "int | NOT NULL"
        int valor_c "int | NOT NULL"
        int credito_c "int | NOT NULL"
        varchar modo "varchar(16) | NOT NULL"
        date data_evento "date | NOT NULL"
        varchar forma "varchar(64) | NOT NULL"
        varchar referencia "varchar(300) | NOT NULL"
        text motivo "text | NOT NULL"
        int despesa_id FK "int | NOT NULL"
        int cancelado_id FK "int | NULL"
    }
    trifase_garantia_retornos {
        int os_id PK,FK "int | NOT NULL"
        int origem_id FK "int | NOT NULL"
        int anterior_id FK "int | NOT NULL"
        int equipamento_id FK "int | NOT NULL"
        int cliente_id "int | NOT NULL"
        date conclusao_origem "date | NOT NULL"
        int prazo_origem "int | NOT NULL"
        date vencimento_origem "date | NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_garantia_trocas {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int origem_id "int | NOT NULL"
        int evento_id FK "int | NOT NULL"
        int antiga_id FK "int | NOT NULL"
        int nova_id FK "int | NOT NULL"
        int produto_id FK "int | NULL"
        text identificacao "text | NOT NULL"
        varchar destino_antiga "varchar(32) | NOT NULL"
        bigint custo_c "bigint | NULL"
    }
    trifase_os_custos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int item_id "int | NOT NULL"
        varchar tipo "varchar(16) | NOT NULL"
        int quantidade "int | NOT NULL"
        bigint custo_unitario_c "bigint | NULL"
        text descricao "text | NOT NULL"
        varchar origem "varchar(100) | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    trifase_servico_custos {
        int id PK "int | NOT NULL"
        int servico_id FK "int | NOT NULL"
        bigint valor_c "bigint | NOT NULL"
        text motivo "text | NOT NULL"
        int anterior "int | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
    }
    os {
        int idOs PK
    }
    produtos {
        int idProdutos PK
    }
    lancamentos {
        int idLancamentos PK
    }
    trifase_equipamentos {
        int id PK
    }
    servicos {
        int idServicos PK
    }
    os ||..o{ trifase_cancelamentos : "os_id"
    trifase_entregas_eventos ||..o| trifase_entregas_estado : "evento_id"
    os ||--o| trifase_entregas_estado : "os_id"
    os ||..o{ trifase_entregas_eventos : "os_id"
    trifase_entregas_eventos |o..o| trifase_entregas_eventos : "referencia_id"
    produtos ||..o{ trifase_estoque_eventos : "produto_id"
    trifase_garantia_retornos ||..o{ trifase_garantia_eventos : "os_id"
    trifase_garantia_eventos |o..o| trifase_garantia_eventos : "referencia_id"
    trifase_garantia_eventos ||..o{ trifase_garantia_operacoes : "avaliacao_id"
    os ||..o{ trifase_garantia_operacoes : "os_id"
    os ||..o{ trifase_garantia_operacoes : "origem_id"
    trifase_garantia_operacoes |o..o| trifase_garantia_reembolsos : "cancelado_id"
    lancamentos ||..o| trifase_garantia_reembolsos : "despesa_id"
    trifase_garantia_operacoes ||..o| trifase_garantia_reembolsos : "evento_id"
    os ||..o{ trifase_garantia_reembolsos : "os_id"
    os ||..o{ trifase_garantia_retornos : "anterior_id"
    os ||..o{ trifase_garantia_retornos : "origem_id"
    os ||--o| trifase_garantia_retornos : "os_id"
    trifase_equipamentos ||..o{ trifase_garantia_retornos : "equipamento_id"
    trifase_equipamentos ||..o| trifase_garantia_trocas : "antiga_id"
    trifase_garantia_operacoes ||..o| trifase_garantia_trocas : "evento_id"
    trifase_equipamentos ||..o| trifase_garantia_trocas : "nova_id"
    os ||..o| trifase_garantia_trocas : "os_id"
    produtos |o..o{ trifase_garantia_trocas : "produto_id"
    os ||..o{ trifase_os_custos : "os_id"
    servicos ||..o{ trifase_servico_custos : "servico_id"
```

## ORCAMENTOS PORTAIS — 8 tabelas / 56 campos / 9 FKs de saída

Fonte: [ORCAMENTOS_PORTAIS.md](ORCAMENTOS_PORTAIS.md). Para navegação e contexto de negócio, prefira o DER compacto.

```mermaid
erDiagram
    os_revisoes_orcamento {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int usuario_id FK "int | NOT NULL"
        varchar motivo "varchar(500) | NOT NULL"
        text antes_json "text | NOT NULL"
        text depois_json "text | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
    }
    os_tokens_publicos {
        int id PK "int | NOT NULL"
        int os_id "int | NOT NULL"
        varchar token "varchar(64) | NOT NULL"
        datetime data_criacao "datetime | NOT NULL"
        datetime data_expiracao "datetime | NOT NULL"
        tinyint revogado "tinyint(1) | NOT NULL"
    }
    trifase_cliente_publico_links {
        int cliente_id PK "int | NOT NULL"
        varchar token_hash "varchar(64) | NULL"
        text token_cifrado "text | NULL"
        bigint expira_em "bigint | NULL"
        int usuario_id "int | NOT NULL"
    }
    trifase_orcamento_estado {
        int os_id PK,FK "int | NOT NULL"
        int versao_id FK "int | NOT NULL"
        int ativo "int | NOT NULL"
    }
    trifase_orcamento_eventos {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int versao_id FK "int | NOT NULL"
        varchar tipo "varchar(16) | NOT NULL"
        varchar nome "varchar(160) | NOT NULL"
        int usuario_id "int | NULL"
        datetime criado_em "datetime | NOT NULL"
        int decisao_versao "int | NULL"
        varchar operacao "varchar(64) | NOT NULL"
        char payload_hash "char(64) | NOT NULL"
        varchar canal "varchar(16) | NULL"
        datetime comunicado_em "datetime | NULL"
        text observacao "text | NULL"
        int regularizacao_tardia "int | NOT NULL"
        text justificativa "text | NULL"
        int entrega_id FK "int | NULL"
        date comunicado_data "date | NULL"
        text negociacao "text | NULL"
        varchar ator_tipo "varchar(20) | NULL"
        int ator_cliente_id FK "int | NULL"
    }
    trifase_orcamento_versoes {
        int id PK "int | NOT NULL"
        int os_id FK "int | NOT NULL"
        int numero "int | NOT NULL"
        text conteudo "text | NOT NULL"
        char conteudo_hash "char(64) | NOT NULL"
        int usuario_id "int | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
    }
    trifase_publico_anexos {
        int os_id PK "int | NOT NULL"
        int anexo_id PK "int | NOT NULL"
    }
    trifase_publico_links {
        int os_id PK "int | NOT NULL"
        varchar token_hash "varchar(64) | NULL"
        bigint expira_em "bigint | NULL"
        int usuario_id "int | NOT NULL"
        text token_cifrado "text | NULL"
        int validade_dias "int | NULL"
    }
    os {
        int idOs PK
    }
    usuarios {
        int idUsuarios PK
    }
    clientes {
        int idClientes PK
    }
    trifase_entregas_eventos {
        int id PK
    }
    os ||..o{ os_revisoes_orcamento : "os_id"
    usuarios ||..o{ os_revisoes_orcamento : "usuario_id"
    os ||--o| trifase_orcamento_estado : "os_id"
    trifase_orcamento_versoes ||..o{ trifase_orcamento_estado : "versao_id"
    clientes |o..o{ trifase_orcamento_eventos : "ator_cliente_id"
    trifase_entregas_eventos |o..o{ trifase_orcamento_eventos : "entrega_id"
    os ||..o{ trifase_orcamento_eventos : "os_id"
    trifase_orcamento_versoes ||..o{ trifase_orcamento_eventos : "versao_id"
    os ||..o{ trifase_orcamento_versoes : "os_id"
```

## INFRAESTRUTURA — 14 tabelas / 107 campos / 1 FKs de saída

Fonte: [INFRAESTRUTURA.md](INFRAESTRUTURA.md). Para navegação e contexto de negócio, prefira o DER compacto.

```mermaid
erDiagram
    api_rate_limit {
        char chave PK "char(64) | NOT NULL"
        int janela PK "int unsigned | NOT NULL"
        int total "int unsigned | NOT NULL"
    }
    api_refresh_tokens {
        int id PK "int unsigned | NOT NULL"
        int usuario_id "int | NOT NULL"
        char familia "char(32) | NOT NULL"
        char token_hash "char(64) | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        datetime expira_em "datetime | NOT NULL"
        datetime usado_em "datetime | NULL"
        datetime revogado_em "datetime | NULL"
        varchar ip "varchar(45) | NULL"
        varchar user_agent "varchar(255) | NULL"
    }
    ci_sessions {
        varchar id "varchar(128) | NOT NULL"
        varchar ip_address "varchar(45) | NOT NULL"
        int timestamp "int unsigned | NOT NULL"
        blob data "blob | NOT NULL"
    }
    configuracoes {
        int idConfig PK "int | NOT NULL"
        varchar config "varchar(20) | NOT NULL"
        text valor "text | NULL"
    }
    documentos {
        int idDocumentos PK "int | NOT NULL"
        varchar documento "varchar(70) | NULL"
        text descricao "text | NULL"
        varchar file "varchar(100) | NULL"
        varchar path "varchar(300) | NULL"
        varchar url "varchar(300) | NULL"
        date cadastro "date | NULL"
        varchar categoria "varchar(80) | NULL"
        varchar tipo "varchar(15) | NULL"
        varchar tamanho "varchar(45) | NULL"
    }
    email_queue {
        int id PK "int | NOT NULL"
        varchar to "varchar(255) | NOT NULL"
        varchar cc "varchar(255) | NULL"
        varchar bcc "varchar(255) | NULL"
        text message "text | NOT NULL"
        enum status "enum('pending','sending','sent','failed') | NULL"
        datetime date "datetime | NULL"
        text headers "text | NULL"
    }
    emitente {
        int id PK "int | NOT NULL"
        varchar nome "varchar(255) | NULL"
        varchar cnpj "varchar(45) | NULL"
        varchar ie "varchar(50) | NULL"
        varchar rua "varchar(70) | NULL"
        varchar numero "varchar(15) | NULL"
        varchar bairro "varchar(45) | NULL"
        varchar cidade "varchar(45) | NULL"
        varchar uf "varchar(20) | NULL"
        varchar telefone "varchar(20) | NULL"
        varchar email "varchar(255) | NULL"
        varchar url_logo "varchar(225) | NULL"
        varchar cep "varchar(20) | NULL"
    }
    login_attempts {
        int id PK "int unsigned | NOT NULL"
        varchar escopo "varchar(20) | NOT NULL"
        varchar tipo "varchar(10) | NOT NULL"
        char chave "char(64) | NOT NULL"
        int falhas "int unsigned | NOT NULL"
        datetime bloqueado_ate "datetime | NULL"
        datetime ultima_falha "datetime | NOT NULL"
    }
    logs {
        int idLogs PK "int | NOT NULL"
        varchar usuario "varchar(80) | NULL"
        varchar tarefa "varchar(100) | NULL"
        date data "date | NULL"
        time hora "time | NULL"
        varchar ip "varchar(45) | NULL"
    }
    migrations {
        bigint version "bigint | NOT NULL"
    }
    permissoes {
        int idPermissao PK "int | NOT NULL"
        varchar nome "varchar(80) | NOT NULL"
        text permissoes "text | NULL"
        tinyint situacao "tinyint(1) | NULL"
        date data "date | NULL"
        tinyint exigir_2fa "tinyint(1) | NOT NULL"
    }
    resets_de_senha {
        int id PK "int | NOT NULL"
        varchar email "varchar(200) | NOT NULL"
        varchar token "varchar(255) | NOT NULL"
        datetime data_expiracao "datetime | NOT NULL"
        tinyint token_utilizado "tinyint | NOT NULL"
    }
    usuarios {
        int idUsuarios PK "int | NOT NULL"
        varchar nome "varchar(80) | NOT NULL"
        varchar rg "varchar(20) | NULL"
        varchar cpf "varchar(20) | NOT NULL"
        varchar cep "varchar(9) | NOT NULL"
        varchar rua "varchar(70) | NULL"
        varchar numero "varchar(15) | NULL"
        varchar bairro "varchar(45) | NULL"
        varchar cidade "varchar(45) | NULL"
        varchar estado "varchar(20) | NULL"
        varchar email "varchar(80) | NOT NULL"
        varchar senha "varchar(200) | NOT NULL"
        varchar telefone "varchar(20) | NOT NULL"
        varchar celular "varchar(20) | NULL"
        tinyint situacao "tinyint(1) | NOT NULL"
        date dataCadastro "date | NOT NULL"
        int permissoes_id FK "int | NOT NULL"
        date dataExpiracao "date | NULL"
        varchar url_image_user "varchar(255) | NULL"
        text totp_secreto "text | NULL"
        datetime totp_ativado_em "datetime | NULL"
        bigint totp_ultimo_passo "bigint unsigned | NULL"
        varchar tema_modo "varchar(10) | NULL"
        int token_versao "int unsigned | NULL"
        int sessao_versao "int unsigned | NULL"
        varchar tema_cor "varchar(10) | NULL"
    }
    usuarios_codigos_recuperacao {
        int id PK "int unsigned | NOT NULL"
        int usuario_id "int | NOT NULL"
        char codigo_hash "char(64) | NOT NULL"
        datetime criado_em "datetime | NOT NULL"
        datetime usado_em "datetime | NULL"
    }
    permissoes ||..o{ usuarios : "permissoes_id"
```

## Conferência e atualização

Derivação mecânica a partir dos cinco volumes e dos cinco blocos Mermaid existentes: 63 tabelas próprias, 574 atributos próprios e 75 linhas de relacionamento mantidas, contagem por volume verificada. Nenhuma leitura de linhas de negócio; nenhuma nova prova runtime. Renderização local posterior concluída nos temas claro e escuro; confronto adicional direto com o snapshot físico e limites registrados no [atlas visual](../ATLAS_VISUAL.md#validação-documental-e-visual--07122026). A renderização no serviço GitHub não foi aferida. Atualizar somente quando a fonte física pinada mudar; conferir os campos e a cardinalidade contra os metadados, não editar independentemente o desenho. O DER compacto permanece disponível para leitura com menor contexto.
