# DAT-LEG — Entidades nativas/legadas e lacunas semânticas

**Baseline:** d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Estado V-SCHEMA/INV. Cobre estruturalmente 65 campos em nove tabelas legadas; cinco campos têm uso operacional V-SRC de proteção/exclusão, 60 permanecem pendentes. Fonte física: [DOC-DB-01](banco/README.md). Nenhuma leitura de linhas reais.

## 1. Equipamentos e marcas nativos (22 campos)

[Migration base L982–1140](../../application/database/migrations/20121031100537_create_base.php#L982-L1140) cria as três tabelas, ainda presentes no snapshot. [Trifase_equipamento_model](../../application/models/Trifase_equipamento_model.php) usa a família especializada descrita em [EQUIPAMENTOS_CADASTROS](EQUIPAMENTOS_CADASTROS.md). Inspeção textual dos models Os e Trifase_equipamento não localizou referências literais às três tabelas nativas. Não é busca exaustiva de SQL dinâmico, controllers, integrações ou todo o repo.

| Tabela | Campos e evidência estrutural | Limite semântico |
|---|---|---|
| [marcas](banco/CADASTROS_OS.md#marcas) (4) | idMarcas PK; marca, cadastro, situacao nullable | Domínio de situacao, duplicidade, uso efetivo não comprovados |
| [equipamentos](banco/CADASTROS_OS.md#equipamentos) (12) | idEquipamentos PK; equipamento obrigatório; num_serie, modelo, cor, descricao, tensao, potencia, voltagem, data_fabricacao opcionais; marcas_id → marcas.idMarcas, clientes_id → clientes.idClientes | tensao e voltagem coexistem; significado/unidade não comprovados; ausência de UNIQUE serial não define regra de negócio |
| [equipamentos_os](banco/CADASTROS_OS.md#equipamentos_os) (6) | idEquipamentos_os PK; defeito_declarado, defeito_encontrado, solucao; equipamentos_id → equipamentos.idEquipamentos, os_id → os.idOs; relações nullable | Admite múltiplas linhas; não comprova propriedade, snapshot ou retorno |

Não mapear automaticamente equipamentos para trifase_equipamentos, marcas para trifase_equipamento_modelos, equipamentos_os para trifase_os_equipamentos. Confrontar identidade física, serial, proprietário, vínculo temporal, retrato e textos antes de qualquer migração.

## 2. Categorias e contas (13 campos)

[Migration base L119–196](../../application/database/migrations/20121031100537_create_base.php#L119-L196), [FKs L255–294](../../application/database/migrations/20121031100537_create_base.php#L255-L294). Models [Financeiro](../../application/models/Financeiro_model.php), [Trifase_financeiro](../../application/models/Trifase_financeiro_model.php) e [Relatorios](../../application/models/Relatorios_model.php) examinados não contêm referência literal às duas tabelas ou a categorias_id/contas_id. Não concluir inatividade total.

| Tabela | Campos | Limite |
|---|---|---|
| [categorias](banco/FINANCEIRO.md#categorias) (5) | idCategorias PK; categoria, cadastro, status, tipo nullable | Domínios de tipo/status não comprovados; FK de lancamentos não demonstra classificação atual |
| [contas](banco/FINANCEIRO.md#contas) (8) | idContas PK; conta, banco, numero, saldo decimal(10,2), cadastro, status, tipo nullable | Não assumir saldo bancário real, conciliado ou derivado do ledger; regra de atualização desconhecida |

Investigar API, controllers, modelos genéricos, importação e relatórios alternativos. No MapOS 7, não copiar saldo sem conhecer origem e reconciliação.

## 3. Família legada de financeiro/orçamento/tokens (30 campos)

Tabelas abaixo existem no snapshot, mas não foram localizadas literalmente na migration base ou banco.sql examinados nem nos models Os, Financeiro, Trifase_financeiro e Trifase_publico examinados. [Migration Trifase financeiro](../../application/database/migrations/20261031120000_trifase_financeiro_lab.php#L3-L26) é aditiva e não converte registros existentes; [migration pública](../../application/database/migrations/20261031000000_create_trifase_publico.php#L3-L30) cria família própria. Não atribuir origem histórica não demonstrada.

| Tabela | Campos físicos | Contraste / risco |
|---|---|---|
| [os_financeiro](banco/FINANCEIRO.md#os_financeiro) (5) | os_id PK/FK; total decimal(12,2), vencimento, pendente_id nullable, criado_em | pendente_id sem FK; não confundir com obrigação especializada em centavos |
| [os_recebimentos](banco/FINANCEIRO.md#os_recebimentos) (12) | id PK, os_id FK, valor decimal(12,2), data_recebimento, forma_pgto, lancamento_id, usuario_id, criado_em, chave UNIQUE, estornado_em, estornado_por, motivo_estorno (últimos três nullable) | chave única não comprova replay seguro; vínculos lancamento_id/usuario_id/estornado_por sem FK física; não somar automaticamente a eventos Trifase |
| [os_revisoes_orcamento](banco/ORCAMENTOS_PORTAIS.md#os_revisoes_orcamento) (7) | id PK, os_id e usuario_id FKs, motivo, antes_json TEXT, depois_json TEXT, criado_em | TEXT não garante JSON válido nem formato/versão; não confundir com retrato/evento Trifase |
| [os_tokens_publicos](banco/ORCAMENTOS_PORTAIS.md#os_tokens_publicos) (6) | id PK, os_id indexado sem FK, token varchar(64) UNIQUE, data_criacao, data_expiracao, revogado default 0 | Não inferir token bruto/hash, algoritmo, validade efetiva ou rota ativa. Tratar como sensível, não consultar/publicar valores reais |

## 4. Consumidores de exclusão confirmados

[trifase_cadastro_helper L25–53](../../application/helpers/trifase_cadastro_helper.php#L25-L53) usa equipamentos.clientes_id e join por os_id em os_financeiro, os_recebimentos e os_revisoes_orcamento para proteger cliente com histórico, mesmo sem flag habilitada. [Clientes_model L267–289](../../application/models/Clientes_model.php#L267-L289) revalida e apaga equipamentos_os por os_id se exclusão permitida. O alias equipamentos_os em Os.php aponta para Trifase_equipamento_model, não para tabela legada; não contar como uso SQL. A busca anterior restrita aos models não identificava esse helper dinâmico. Não tratar nenhuma dessas cinco tabelas como inativa; nem concluir que os demais campos são escritos no fluxo atual.

Teste LEG-T04: criar em MySQL descartável cliente/OS válidos, uma linha por tabela protetora por vez, comparar exclusão web/API com controle sem vínculo; conferir cliente, OS, dependências e nenhuma escrita na negativa. Para equipamentos_os, fixture sem outros vínculos bloqueadores e confirmar remoção somente da relação alvo na transação; caso de vínculo com outro cliente requer política de propriedade. Nenhuma exclusão real.

## 5. Critérios de resolução

| ID | Prova esperada |
|---|---|
| LEG-T01 | Busca no checkout pinado completo por leitores/escritores literais e genéricos: PHP, views, SQL, migrations, API, scripts, testes. Registrar escopo, exclusões e referências. |
| LEG-T02 | Fresh install e upgrade em MySQL descartável; confrontar criação das nove tabelas, constraints e diferenças com DOC-DB-01; identificar origem de tabelas sem migration correspondente. |
| LEG-T03 | Somente com autorização específica, inventário agregado sanitizado de presença/contagem de linhas e órfãos; não ler tokens, dados pessoais, JSON ou números de conta. |
| LEG-T04 | Verificar FKs que podem impedir exclusão de cliente/OS/usuário e efeitos de desativação, com linha legada sintética. |
| LEG-T05 | Consumidor ativo: regra por campo/caminho e oráculo. Sem consumidor localizado: classificar ausência somente no escopo demonstrado; preservar histórico e decidir disposição explicitamente. |

O [recorte 7 semântico](banco/SEMANTICA.md) acrescenta evidência sobre campos parcialmente descritos, inclusive projeções genéricas; não prova uso operacional das nove tabelas. Cinco campos agora têm semântica de proteção/exclusão documentada; 60 permanecem no residual V-SRC. Não declarar seguro excluir tabelas ou migrar linhas a partir do presente recorte. Esta separação evita transformar nomes de campos em requisitos do MapOS 7.

## 6. Exclusão direta versus exclusão por cliente

[Recorte 10 semântico](banco/SEMANTICA.md) contrasta FKs legadas com caminhos de exclusão direta; os_tokens_publicos.os_id não tem FK e não aparece nos DELETE focais. LEG-T06 caracteriza dependências isoladas, rollback de banco versus storage e possíveis órfãos sintéticos. ACH-050: lançamento baixado tem guarda web não equivalente na API. Nenhum dado real lido; 60 campos legados continuam pendentes.

## 7. Origem — rastreio nominal concluído

[Recorte 2 MIG-001](MIGRACAO_INTEGRIDADE.md) examinou 70/70 arquivos de migration e banco.sql: 28 tabelas iniciais + 31 adições = 59 nomes esperados estaticamente; quatro adicionais no snapshot (os_financeiro, os_recebimentos, os_revisoes_orcamento, os_tokens_publicos) sem ocorrência nominal no conjunto de migrations ou SQL inicial. O índice idx_lancamento_os também não foi localizado nominalmente. A origem histórica permanece desconhecida. contas.saldo é alvo de [migration de escala](../../application/database/migrations/20261009020000_fix_decimal_scale_of_prices.php#L17-L40); prova manutenção estrutural, não regra de saldo/uso operacional. Sem novos campos promovidos, sem inferência de inatividade. LEG-T01 permanece aberto para consumidores fora das migrations e LEG-T02 para execução.

A [matriz TRANS-01](TRANSFERENCIA_MAPOS7.md) mantém as nove tabelas em quarentena de decisão: estrutura preservada na origem, destino condicionado a identidade, vínculo, finalidade demonstrada e reconciliação. O recorte 11 não resolveu consumidores das 60 colunas legadas; LEG-T01/02 continuam abertos. Nenhum campo promovido.

### SEM-REV S06A — conservação da incerteza
Os cinco campos com uso de proteção/exclusão não qualificam toda a tabela. 60 de 65 campos legados continuam sem uso operacional demonstrado; 11 nativos adicionais perfazem residual de 71. As quatro tabelas excedentes não têm origem nominal demonstrada; isso não permite inferir abandono, ausência de linhas nem descarte. LEG-T01/02/04/06 e reconciliação de identidade continuam necessários.
