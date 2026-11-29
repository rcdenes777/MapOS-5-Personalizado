# DAT-DER — Diagrama entidade-relacionamento físico

Fonte: [snapshot imutável DOC-DB-01](https://github.com/rcdenes777/MapOS-5-Personalizado/tree/7bd521943fc0483d158ab7d29c270899d9ac1710/docs/referencias/banco-atual). MySQL 8.4.11; 63 tabelas, 75 FKs. Diagramas derivados mecanicamente das constraints instaladas. Agrupamento editorial por domínio, não uma separação física ou declaração de arquitetura. Cada FK é exibida no grupo da tabela filha. Tabelas externas ao grupo são repetidas quando referenciadas, apenas com suas PKs; as FKs próprias aparecem no grupo de origem. ci_sessions e migrations não têm PK/FK e aparecem como entidades sem atributos no diagrama. Entidades sem ligação física são exibidas isoladas; isso não implica ausência de relacionamento lógico.

## Notação

Pai à esquerda e filho à direita. Pai obrigatório (exatamente 1) se todas as colunas da FK forem NOT NULL; opcional (0 ou 1) se alguma coluna aceitar NULL. Filho por pai: 0 ou 1 se a FK completa for única (ou contiver chave única não prefixada), senão 0 ou muitos. Linha contínua quando colunas da FK integram PK do filho; tracejada caso contrário. Mínimo de filhos é zero: a FK não obriga o pai a ter dependentes. Cardinalidades físicas não substituem regras de negócio. Rótulo indica coluna(s) local(is). Este snapshot não contém FK composta; o algoritmo usa metadados de índices e nulabilidade.

## Cadastros e OS — 18 FKs de saída

```mermaid
erDiagram
    clientes {
        int idClientes PK
    }
    os {
        int idOs PK
        int clientes_id FK
        int lancamento FK
        int usuarios_id FK
    }
    os_historico {
        int idHistorico PK
    }
    anotacoes_os {
        int idAnotacoes PK
    }
    anexos {
        int idAnexos PK
        int os_id FK
    }
    produtos {
        int idProdutos PK
    }
    produtos_os {
        int idProdutos_os PK
        int os_id FK
        int produtos_id FK
    }
    servicos {
        int idServicos PK
    }
    servicos_os {
        int idServicos_os PK
        int os_id FK
        int servicos_id FK
    }
    garantias {
        int idGarantias PK
        int usuarios_id FK
    }
    marcas {
        int idMarcas PK
    }
    equipamentos {
        int idEquipamentos PK
        int clientes_id FK
        int marcas_id FK
    }
    equipamentos_os {
        int idEquipamentos_os PK
        int equipamentos_id FK
        int os_id FK
    }
    trifase_equipamento_modelos {
        int id PK
    }
    trifase_equipamentos {
        int id PK
        int cliente_id FK
        int modelo_id FK
    }
    trifase_os_equipamentos {
        int os_id PK,FK
        int equipamento_id FK
    }
    trifase_equipamento_correcoes {
        int id PK
    }
    trifase_cadastros_eventos {
        int id PK
    }
    trifase_atendimentos {
        int os_id PK,FK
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

## Financeiro e vendas — 21 FKs de saída

```mermaid
erDiagram
    categorias {
        int idCategorias PK
    }
    contas {
        int idContas PK
    }
    lancamentos {
        int idLancamentos PK
        int categorias_id FK
        int clientes_id FK
        int contas_id FK
        int usuarios_id FK
    }
    cobrancas {
        int idCobranca PK
        int clientes_id FK
        int os_id FK
        int vendas_id FK
    }
    vendas {
        int idVendas PK
        int clientes_id FK
        int lancamentos_id FK
        int usuarios_id FK
    }
    itens_de_vendas {
        int idItens PK
        int produtos_id FK
        int vendas_id FK
    }
    os_financeiro {
        int os_id PK,FK
    }
    os_recebimentos {
        int id PK
        int os_id FK
    }
    trifase_financeiro_obrigacoes {
        int os_id PK,FK
        int principal_id FK
    }
    trifase_financeiro_eventos {
        int id PK
        int lancamento_id FK
        int os_id FK
        int referencia_id FK
    }
    trifase_financeiro_projecoes {
        int lancamento_id PK,FK
        int os_id FK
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

## Operações — 26 FKs de saída

```mermaid
erDiagram
    trifase_cancelamentos {
        int id PK
        int os_id FK
    }
    trifase_entregas_estado {
        int os_id PK,FK
        int evento_id FK
    }
    trifase_entregas_eventos {
        int id PK
        int os_id FK
        int referencia_id FK
    }
    trifase_estoque_eventos {
        int id PK
        int produto_id FK
    }
    trifase_garantia_eventos {
        int id PK
        int os_id FK
        int referencia_id FK
    }
    trifase_garantia_operacoes {
        int id PK
        int avaliacao_id FK
        int os_id FK
        int origem_id FK
    }
    trifase_garantia_reembolsos {
        int id PK
        int cancelado_id FK
        int despesa_id FK
        int evento_id FK
        int os_id FK
    }
    trifase_garantia_retornos {
        int os_id PK,FK
        int anterior_id FK
        int origem_id FK
        int equipamento_id FK
    }
    trifase_garantia_trocas {
        int id PK
        int antiga_id FK
        int evento_id FK
        int nova_id FK
        int os_id FK
        int produto_id FK
    }
    trifase_os_custos {
        int id PK
        int os_id FK
    }
    trifase_servico_custos {
        int id PK
        int servico_id FK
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

## Orçamentos e portais — 9 FKs de saída

```mermaid
erDiagram
    os_revisoes_orcamento {
        int id PK
        int os_id FK
        int usuario_id FK
    }
    os_tokens_publicos {
        int id PK
    }
    trifase_cliente_publico_links {
        int cliente_id PK
    }
    trifase_orcamento_estado {
        int os_id PK,FK
        int versao_id FK
    }
    trifase_orcamento_eventos {
        int id PK
        int ator_cliente_id FK
        int entrega_id FK
        int os_id FK
        int versao_id FK
    }
    trifase_orcamento_versoes {
        int id PK
        int os_id FK
    }
    trifase_publico_anexos {
        int os_id PK
        int anexo_id PK
    }
    trifase_publico_links {
        int os_id PK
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

## Infraestrutura — 1 FKs de saída

```mermaid
erDiagram
    api_rate_limit {
        char chave PK
        int janela PK
    }
    api_refresh_tokens {
        int id PK
    }
    ci_sessions
    configuracoes {
        int idConfig PK
    }
    documentos {
        int idDocumentos PK
    }
    email_queue {
        int id PK
    }
    emitente {
        int id PK
    }
    login_attempts {
        int id PK
    }
    logs {
        int idLogs PK
    }
    migrations
    permissoes {
        int idPermissao PK
    }
    resets_de_senha {
        int id PK
    }
    usuarios {
        int idUsuarios PK
        int permissoes_id FK
    }
    usuarios_codigos_recuperacao {
        int id PK
    }
    permissoes ||..o{ usuarios : "permissoes_id"
```

## Catálogo integral de relações físicas (75)

| FK | Filho | Pai | ON DELETE | ON UPDATE |
|---|---|---|---|---|
| `fk_anexos_os1` | `anexos(os_id)` | `os(idOs)` | NO ACTION | NO ACTION |
| `fk_cobrancas_clientes1` | `cobrancas(clientes_id)` | `clientes(idClientes)` | NO ACTION | NO ACTION |
| `fk_cobrancas_os1` | `cobrancas(os_id)` | `os(idOs)` | NO ACTION | NO ACTION |
| `fk_cobrancas_vendas1` | `cobrancas(vendas_id)` | `vendas(idVendas)` | NO ACTION | NO ACTION |
| `fk_equipanentos_clientes1` | `equipamentos(clientes_id)` | `clientes(idClientes)` | NO ACTION | NO ACTION |
| `fk_equipanentos_marcas1` | `equipamentos(marcas_id)` | `marcas(idMarcas)` | NO ACTION | NO ACTION |
| `fk_equipamentos_os_equipanentos1` | `equipamentos_os(equipamentos_id)` | `equipamentos(idEquipamentos)` | NO ACTION | NO ACTION |
| `fk_equipamentos_os_os1` | `equipamentos_os(os_id)` | `os(idOs)` | NO ACTION | NO ACTION |
| `fk_garantias_usuarios1` | `garantias(usuarios_id)` | `usuarios(idUsuarios)` | NO ACTION | NO ACTION |
| `fk_itens_de_vendas_produtos1` | `itens_de_vendas(produtos_id)` | `produtos(idProdutos)` | NO ACTION | NO ACTION |
| `fk_itens_de_vendas_vendas1` | `itens_de_vendas(vendas_id)` | `vendas(idVendas)` | NO ACTION | NO ACTION |
| `fk_lancamentos_categorias1` | `lancamentos(categorias_id)` | `categorias(idCategorias)` | NO ACTION | NO ACTION |
| `fk_lancamentos_clientes1` | `lancamentos(clientes_id)` | `clientes(idClientes)` | NO ACTION | NO ACTION |
| `fk_lancamentos_contas1` | `lancamentos(contas_id)` | `contas(idContas)` | NO ACTION | NO ACTION |
| `fk_lancamentos_usuarios1` | `lancamentos(usuarios_id)` | `usuarios(idUsuarios)` | NO ACTION | NO ACTION |
| `fk_os_clientes1` | `os(clientes_id)` | `clientes(idClientes)` | NO ACTION | NO ACTION |
| `fk_os_lancamentos1` | `os(lancamento)` | `lancamentos(idLancamentos)` | NO ACTION | NO ACTION |
| `fk_os_usuarios1` | `os(usuarios_id)` | `usuarios(idUsuarios)` | NO ACTION | NO ACTION |
| `fk_os_financeiro_os` | `os_financeiro(os_id)` | `os(idOs)` | NO ACTION | NO ACTION |
| `fk_recebimentos_os` | `os_recebimentos(os_id)` | `os(idOs)` | NO ACTION | NO ACTION |
| `fk_os_revisoes_orcamento_os` | `os_revisoes_orcamento(os_id)` | `os(idOs)` | RESTRICT | CASCADE |
| `fk_os_revisoes_orcamento_usuario` | `os_revisoes_orcamento(usuario_id)` | `usuarios(idUsuarios)` | RESTRICT | CASCADE |
| `fk_produtos_os_os1` | `produtos_os(os_id)` | `os(idOs)` | NO ACTION | NO ACTION |
| `fk_produtos_os_produtos1` | `produtos_os(produtos_id)` | `produtos(idProdutos)` | NO ACTION | NO ACTION |
| `fk_servicos_os_os1` | `servicos_os(os_id)` | `os(idOs)` | NO ACTION | NO ACTION |
| `fk_servicos_os_servicos1` | `servicos_os(servicos_id)` | `servicos(idServicos)` | NO ACTION | NO ACTION |
| `tf_atend_os` | `trifase_atendimentos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_cancelamento_os` | `trifase_cancelamentos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_ent_est_ev` | `trifase_entregas_estado(evento_id)` | `trifase_entregas_eventos(id)` | RESTRICT | RESTRICT |
| `tf_ent_est_os` | `trifase_entregas_estado(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_ent_os` | `trifase_entregas_eventos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_ent_ref` | `trifase_entregas_eventos(referencia_id)` | `trifase_entregas_eventos(id)` | RESTRICT | RESTRICT |
| `tf_eq_cliente` | `trifase_equipamentos(cliente_id)` | `clientes(idClientes)` | RESTRICT | RESTRICT |
| `tf_eq_modelo` | `trifase_equipamentos(modelo_id)` | `trifase_equipamento_modelos(id)` | RESTRICT | RESTRICT |
| `tf_est_prod` | `trifase_estoque_eventos(produto_id)` | `produtos(idProdutos)` | RESTRICT | RESTRICT |
| `tf_ev_lan` | `trifase_financeiro_eventos(lancamento_id)` | `lancamentos(idLancamentos)` | RESTRICT | RESTRICT |
| `tf_ev_os` | `trifase_financeiro_eventos(os_id)` | `trifase_financeiro_obrigacoes(os_id)` | RESTRICT | RESTRICT |
| `tf_ev_ref` | `trifase_financeiro_eventos(referencia_id)` | `trifase_financeiro_eventos(id)` | RESTRICT | RESTRICT |
| `tf_ob_lan` | `trifase_financeiro_obrigacoes(principal_id)` | `lancamentos(idLancamentos)` | RESTRICT | RESTRICT |
| `tf_ob_os` | `trifase_financeiro_obrigacoes(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_pr_lan` | `trifase_financeiro_projecoes(lancamento_id)` | `lancamentos(idLancamentos)` | RESTRICT | RESTRICT |
| `tf_pr_os` | `trifase_financeiro_projecoes(os_id)` | `trifase_financeiro_obrigacoes(os_id)` | RESTRICT | RESTRICT |
| `tf_ret_evt_os` | `trifase_garantia_eventos(os_id)` | `trifase_garantia_retornos(os_id)` | RESTRICT | RESTRICT |
| `tf_ret_evt_ref` | `trifase_garantia_eventos(referencia_id)` | `trifase_garantia_eventos(id)` | RESTRICT | RESTRICT |
| `tf_gop_av` | `trifase_garantia_operacoes(avaliacao_id)` | `trifase_garantia_eventos(id)` | RESTRICT | RESTRICT |
| `tf_gop_os` | `trifase_garantia_operacoes(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_gop_raiz` | `trifase_garantia_operacoes(origem_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_gr_cancel` | `trifase_garantia_reembolsos(cancelado_id)` | `trifase_garantia_operacoes(id)` | RESTRICT | RESTRICT |
| `tf_gr_despesa` | `trifase_garantia_reembolsos(despesa_id)` | `lancamentos(idLancamentos)` | RESTRICT | RESTRICT |
| `tf_gr_evento` | `trifase_garantia_reembolsos(evento_id)` | `trifase_garantia_operacoes(id)` | RESTRICT | RESTRICT |
| `tf_gr_os` | `trifase_garantia_reembolsos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_ret_anterior` | `trifase_garantia_retornos(anterior_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_ret_origem` | `trifase_garantia_retornos(origem_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_ret_os` | `trifase_garantia_retornos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_ret_unidade` | `trifase_garantia_retornos(equipamento_id)` | `trifase_equipamentos(id)` | RESTRICT | RESTRICT |
| `tf_gt_antiga` | `trifase_garantia_trocas(antiga_id)` | `trifase_equipamentos(id)` | RESTRICT | RESTRICT |
| `tf_gt_evento` | `trifase_garantia_trocas(evento_id)` | `trifase_garantia_operacoes(id)` | RESTRICT | RESTRICT |
| `tf_gt_nova` | `trifase_garantia_trocas(nova_id)` | `trifase_equipamentos(id)` | RESTRICT | RESTRICT |
| `tf_gt_os` | `trifase_garantia_trocas(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_gt_prod` | `trifase_garantia_trocas(produto_id)` | `produtos(idProdutos)` | RESTRICT | RESTRICT |
| `tf_orc_est_os` | `trifase_orcamento_estado(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_orc_est_ver` | `trifase_orcamento_estado(versao_id)` | `trifase_orcamento_versoes(id)` | RESTRICT | RESTRICT |
| `tf_orc_ator_cliente` | `trifase_orcamento_eventos(ator_cliente_id)` | `clientes(idClientes)` | RESTRICT | RESTRICT |
| `tf_orc_entrega` | `trifase_orcamento_eventos(entrega_id)` | `trifase_entregas_eventos(id)` | RESTRICT | RESTRICT |
| `tf_orc_evt_os` | `trifase_orcamento_eventos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_orc_evt_ver` | `trifase_orcamento_eventos(versao_id)` | `trifase_orcamento_versoes(id)` | RESTRICT | RESTRICT |
| `tf_orc_os` | `trifase_orcamento_versoes(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_custo_os` | `trifase_os_custos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_eq_os` | `trifase_os_equipamentos(os_id)` | `os(idOs)` | RESTRICT | RESTRICT |
| `tf_eq_unidade` | `trifase_os_equipamentos(equipamento_id)` | `trifase_equipamentos(id)` | RESTRICT | RESTRICT |
| `tf_custo_servico` | `trifase_servico_custos(servico_id)` | `servicos(idServicos)` | RESTRICT | RESTRICT |
| `fk_usuarios_permissoes1` | `usuarios(permissoes_id)` | `permissoes(idPermissao)` | NO ACTION | NO ACTION |
| `fk_vendas_clientes1` | `vendas(clientes_id)` | `clientes(idClientes)` | NO ACTION | NO ACTION |
| `fk_vendas_lancamentos1` | `vendas(lancamentos_id)` | `lancamentos(idLancamentos)` | NO ACTION | NO ACTION |
| `fk_vendas_usuarios1` | `vendas(usuarios_id)` | `usuarios(idUsuarios)` | NO ACTION | NO ACTION |

## Relações lógicas observadas no código (não são FKs)
| Origem | Destino | Evidência de código | Limite |
|---|---|---|---|
| trifase_cliente_publico_links.cliente_id | clientes.idClientes | [Trifase_cliente_publico_model::resolver, resolverSessao](../../../application/models/Trifase_cliente_publico_model.php#L94-L112) | Join explícito; sem FK declarada |
| trifase_publico_links.os_id | os.idOs | [Trifase_publico_model::resolver](../../../application/models/Trifase_publico_model.php#L112-L122) | Join explícito; sem FK |
| trifase_publico_anexos.(os_id, anexo_id) | anexos.(os_id, idAnexos) | [Trifase_publico_model::anexoPublicado](../../../application/models/Trifase_publico_model.php#L139-L150) | Associação por duas colunas; PK composta local, sem FK |
| os_historico.os_id | os.idOs | [Os_model::registrarStatus/getHistorico](../../../application/models/Os_model.php#L684-L712) | Registro/consulta por OS, sem FK |
| os_historico.usuarios_id | usuarios.idUsuarios | [Os_model::getHistorico](../../../application/models/Os_model.php#L700-L712) | LEFT JOIN, sem FK |
| trifase_equipamento_correcoes.os_id | os.idOs | [Trifase_equipamento_model::corrigir](../../../application/models/Trifase_equipamento_model.php#L66-L113) | Correção vinculada sob trava OS, sem FK |
| trifase_cadastros_eventos.(tipo,recurso_id) | clientes.idClientes / trifase_equipamento_modelos.id / trifase_equipamentos.id | [Trifase_cadastro_model::alterar](../../../application/models/Trifase_cadastro_model.php#L20-L107) | Referência polimórfica por tipo; sem FK |
| trifase_estoque_eventos.os_id | os.idOs | [Trifase_estoque_model::movimentar](../../../application/models/Trifase_estoque_model.php#L48-L78) | Vínculo de movimento de OS, sem FK |
| trifase_estoque_eventos.(os_item_id,os_id,produto_id) | produtos_os.(idProdutos_os,os_id,produtos_id) | [Trifase_estoque_model::movimentar](../../../application/models/Trifase_estoque_model.php#L63-L78) | Validação conjunta da linha; sem FK composta |
| trifase_os_custos.(tipo,item_id,os_id) | produtos_os.(idProdutos_os,os_id) / servicos_os.(idServicos_os,os_id) | [Trifase_estoque_model::capturarItem e registrarCustoItem](../../../application/models/Trifase_estoque_model.php#L106-L216) | Item polimórfico, sem FK do item |
| trifase_servico_custos.anterior | trifase_servico_custos.id | [Trifase_estoque_model::definirServico](../../../application/models/Trifase_estoque_model.php#L137-L154) | Versão anterior esperada; 0 para primeira, não FK |
| trifase_garantia_retornos.cliente_id | clientes.idClientes | [Trifase_retorno_model::referencia e criar](../../../application/models/Trifase_retorno_model.php#L61-L164) | Cliente da origem validado no model, sem FK |
| trifase_garantia_trocas.origem_id | os.idOs | [Trifase_garantia_model::trocar](../../../application/models/Trifase_garantia_model.php#L110-L116) | Raiz gravada a partir do vínculo de retorno, sem FK |
| trifase_garantia_reembolsos.origem_id | os.idOs | [Trifase_garantia_model::reembolsar](../../../application/models/Trifase_garantia_model.php#L136-L171) | Raiz da obrigação, sem FK |
| api_refresh_tokens.usuario_id | usuarios.idUsuarios | [Refresh_token::emitir](../../../application/libraries/Refresh_token.php#L64-L85), [UsuariosController::refresh_post](../../../application/controllers/api/v1/UsuariosController.php#L369-L405) | Operador associado à sessão, revalidação no refresh; sem FK |
| lancamentos.vendas_id | vendas.idVendas | [vendaFaturaDoFormulario](../../../application/helpers/vendas_helper.php#L188-L195), [Vendas_model::getById](../../../application/models/Vendas_model.php#L110-L120) | Vínculo lógico reverso; vendas.lancamentos_id possui FK física, mas lancamentos.vendas_id não |
| resets_de_senha.email | clientes.email | [Mine::senhaSalvar](../../../application/controllers/Mine.php#L63-L79), [gerarTokenResetarSenha](../../../application/controllers/Mine.php#L183-L205) | Recuperação vinculada a email, não ID imutável; sem FK; validade e consumo verificados no código |

A lista lógica é parcial, deliberadamente limitada a fontes examinadas. A ausência de FK não comprova defeito nem autoriza uma migration. Auditar criação, exclusão e limpeza de dependências antes de propor restrições novas. [Dicionário completo](README.md).

### SEM-REV S06B — confronto mecânico
Cinco diagramas, 63 entidades distintas (incluindo duas sem bloco de atributos), 75 arestas físicas. As 75 cardinalidades, tipo de linha, colunas e 75 linhas do catálogo de FKs conferem com metadados de nulabilidade, PK, unicidade e ações de DOC-DB-01; a lista lógica continua parcial. As repetições de entidades externas usam PKs, não omissão de FK do grupo principal. Renderização visual Mermaid não executada.
