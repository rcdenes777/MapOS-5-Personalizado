# ACH-052 — confirmação do marcador de migração

Teste focal CLI, com migrações fictícias e persistência em memória. Usa o runner CodeIgniter real instalado pelo projeto, sem abrir conexão com banco, executar migrações do produto ou ler configuração local.

```sh
php tests/ach052-marker/regression.php
php tests/ach052-marker/regression.php application/vendor/codeigniter/framework/system cardinality
```

Controles: gravação confirmada, recusa, sucesso sem alteração persistida e tabela de versões com zero, uma ou duas linhas. O runner não deve executar o passo seguinte depois de falhar ao confirmar o marcador. Uma tabela de versões ambígua é recusada antes de executar o primeiro passo. Nenhuma linha é corrigida automaticamente.

O controle não demonstra rollback de DDL, exclusividade de escritores ou retry seguro. A falha deve ser tratada como motivo para inspecionar o schema e o marcador separadamente. Evidência complementar em MySQL isolado, incluindo downgrade com Query Builder real: [recibo focal A169](https://github.com/rcdenes777/DSH-supervisor-bridge-lab/commit/906c4a7b027d38dd8ccc8a7d5d2f0c4c100c2d53). Não é indicação de implantação.
