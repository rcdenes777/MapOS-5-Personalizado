# Catálogo Técnico de Equipamentos e Placas — B15 simplificado
Planejamento de 24/12/2026. Responsável pela decisão: proprietário. Referência para Farol/Opus e revisores.
**Somente documentação. Não iniciar implementação até encerrar Tarefa 001 e receber autorização.** A base desta branch é v5-trifase; não representa necessariamente produção atual. Não fazer merge desta branch inteira sobre produção. Transportar apenas os documentos para a base de implementação validada.
## Escopo aprovado
- Tarefa 002: identificação comercial e técnica, códigos múltiplos, pesquisa, vínculo com unidade física e OS.
- Tarefa 003: fotos com miniatura e ampliação, modelos compatíveis, plataformas e variantes relacionadas.
- Tarefa 004: importação em lote com prévia, validação, deduplicação e fontes.
- Futuro: firmware, EEPROM detalhada, manuais, esquemas, datasheets, medições, bancada técnica e estatísticas. Não bloquear cadastro por ausência desses dados.
## Leitura

> Refinamento da integração com a OS (identificação por categoria e tipo, informações técnicas, edição do cadastro e Análise técnica): [REFINAMENTO_OS.md](REFINAMENTO_OS.md).
1. ESPECIFICACAO.md
2. PROTOTIPO.html (abrir localmente no navegador; exemplos fictícios/ilustrativos).
## Diretrizes
Investigar tabelas, cadastros, anexos e pesquisa existentes antes de propor mudanças. Reutilizar o máximo possível. Não modificar produção, OS antigas, financeiro ou garantia. Trabalhar em tarefas pequenas, uma por vez, com testes e revisão independente proporcional ao risco. Não criar branches por agente. A pesquisa e importação de dados são independentes da programação.

## Andamento
O cadastro foi refinado em 24/12/2026 (quatro blocos, só tipo e marca obrigatórios, códigos opcionais e capacidades múltiplas): ver [REFINAMENTO_CADASTRO.md](REFINAMENTO_CADASTRO.md), que prevalece sobre as descrições anteriores de tela.

Tarefa 002 implementada e verificada em laboratório; aguarda revisão independente e autorização do proprietário para merge e implantação. Ver [DECISOES.md](DECISOES.md), [ARQUITETURA_ATRIBUTOS.md](ARQUITETURA_ATRIBUTOS.md) e [IMPLANTACAO_E_RECUPERACAO.md](IMPLANTACAO_E_RECUPERACAO.md).
