# Tarefa 001.1 — Descontos e correções de pagamentos (especificação)

**Estado em 25/12/2026: ESPECIFICAÇÃO. A implementação não está autorizada.** Nada aqui altera produção, banco de dados ou registros financeiros reais; esta pasta contém só documentos e um protótipo com dados fictícios.

## Casos que motivam a tarefa
- **OS 39:** valor acordado R$ 50,00, recebido R$ 40,00 em dinheiro, desconto concedido R$ 10,00 depois da aprovação do orçamento e da entrega.
- **OS 24:** R$ 150,00 recebidos em 24/12, registrados como Pix e pagos em dinheiro; corrigir a forma sem devolução fictícia, sem novo recebimento e sem mudar a data.

## Arquivos
| Arquivo | Conteúdo |
|---|---|
| [REGRAS-E-IMPACTOS.md](REGRAS-E-IMPACTOS.md) | Arquitetura lida no código, regras de negócio propostas (desconto, forma de pagamento, visão do cliente, regras comuns), efeitos financeiros nos dois casos, relatórios por critério de data, impactos por área, plano de provas |
| [DECISOES-14.md](DECISOES-14.md) | As 14 decisões (assunto, regra proposta, alternativas, recomendação, consequências, situação) e os esclarecimentos A1, A2, B e C |
| [INVENTARIO.md](INVENTARIO.md) | O que existe hoje na página "Financeiro da OS" e nas visões e documentos do cliente (nada pode sumir) |
| [REVISOES.md](REVISOES.md) | Relatório das revisões do Sol e da Luna e as ressalvas que continuam |
| [prototipo/index.html](prototipo/index.html) | Protótipo navegável (arquivo único, autossuficiente) |
| [capturas/](capturas/) | Capturas do protótipo em 1280 e 390 px, tema claro e escuro, mais validações, confirmações e perfil Técnico |

## Como abrir o protótipo
O GitHub mostra HTML como código. Baixe `prototipo/index.html` e abra no navegador (funciona sem servidor e sem internet). A barra superior troca o estado: Financeiro da OS (OS 39 antes e depois do desconto, descontos sucessivos, OS 24 antes e depois da correção, reversão bloqueada, OS sem recebimento, cobrança cancelada) e documentos do cliente (portal e link público, impressão A4 e cupom, recibos). O seletor "Perfil" mostra o que o técnico enxerga; o botão de tema alterna claro e escuro.

## O que não está aqui
Backups, bancos de dados, credenciais, fotografias de clientes e dados pessoais. Os dados do protótipo são fictícios, com os valores financeiros dos dois casos.
