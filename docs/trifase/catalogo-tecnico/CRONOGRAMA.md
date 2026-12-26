# Cronograma atualizado — MAP OS 5 Personalizado
24/12/2026 — ordem aprovada pelo proprietário nesta conversa. Este documento complementa README.md e ESPECIFICACAO.md e prevalece quanto à ordem das tarefas. Não autoriza implementação ou implantação.
| Tarefa | Escopo | Estado |
|---|---|---|
| 001 | Cancelamento, estornos e reversões financeiras | Implantada e encerrada em 24/12/2026 |
| 001.1 | Descontos e correções de pagamentos (desconto posterior; correção da forma de pagamento) | **Especificação v4.1 ratificada** (25/12/2026): 14 decisões aprovadas e pontos P1 a P7 ratificados; regras, protótipo e evidências em `docs/trifase/tarefa-001-1/`; **implementada e homologada em laboratório (PR #17); aguarda autorização de merge e implantação** |
| 002 | Catálogo técnico, identificação e vínculo com OS | Implantada (catálogo em 24/12/2026; visualização da OS em 25/12/2026, `ac297f12`) |
| 002.1 | Revisão e enriquecimento dos cadastros técnicos existentes | **SUSPENSA** em 25/12/2026 por decisão do proprietário; levantamentos, pesquisas e evidências preservados |
| 003 | Fotografias, plataformas e compatibilidade | Planejada |
| 004 | Importação em massa de placas | **CONGELADA** temporariamente (25/12/2026) |
| 005 | Alimentação do catálogo por IAs, pesquisa e validação de fontes | **CONGELADA** temporariamente (25/12/2026) |
| 006 | Bancada técnica e anotações de reparo | Futura |
| 007 | Segurança do portal do cliente | Última prioridade |

## Tarefa 007 — proposta de autenticação visual
O proprietário decidiu deixar esta tarefa por último: atualmente o portal é hospedado no próprio PC, ligado sob demanda, e o cliente é avisado quando está disponível. Isso reduz a janela de exposição, mas não elimina o risco de vazamento de links e acesso indevido a dados pessoais e financeiros.

Proposta a validar antes de implementar:
- Preservar a experiência simples do link do cliente, adicionando uma etapa de autenticação no servidor.
- Grade de 24 figuras distintas, seis categorias com quatro figuras cada; selecionar quatro figuras em ordem, sem repetição. Embaralhar posições a cada acesso; manter identificadores estáveis e rótulos acessíveis.
- Cadastro inicial e recuperação somente após comprovação de identidade por código temporário entregue por canal separado ou procedimento administrativo seguro. Não permitir que o primeiro portador do link assuma a conta.
- Confirmar a sequência no cadastro. Armazenar somente hash seguro com salt e proteção adicional por segredo do servidor separado do banco, considerando o espaço reduzido de combinações (255.024 sequências teóricas e menos na prática).
- Limitação de tentativas no servidor por conta/link e origem, atraso/bloqueio temporário e proteção contra abuso. Não depender de JavaScript para autorização.
- Sessões seguras, expiração por inatividade, revogação de links e sessões, redefinição administrativa auditada, HTTPS e proteção contra acesso direto a OS, anexos e endpoints financeiros.
- Não registrar sequência secreta em logs. Verificar acessibilidade e alternativa de autenticação adequada.
- Avaliar mecanismo existente e riscos antes de escolher arquitetura final. Considerar autenticação por código temporário ou outro método mais robusto caso a senha visual não ofereça proteção suficiente.
- Até a implementação, restringir compartilhamento dos links, revogar links suspeitos quando possível e manter exposição mínima. Se houver incidente ou mudança relevante de exposição, reavaliar a prioridade.

## Diretriz para Farol
Concluir formalmente T001 antes de T002. Respeitar a ordem acima, sem antecipar T007 ou ampliar escopo. T005 é predominantemente pesquisa, coleta e importação validada, não desenvolvimento. Cada tarefa exige autorização própria. Esta branch permanece exclusivamente documental; não fazer merge integral sobre produção.

---

## Revisão de 24/12/2026 (arquitetura aprovada)

Fases executadas sem datas fixas: 0 aprovação da arquitetura (concluída); 1 defeito de carregamento e base de atributos (concluída); 2 catálogo dinâmico (concluída); 3 configuração administrativa "Tipos e atributos" (concluída); 4 integração com OS, Nova OS e garantia (concluída); 5 ensaios em MySQL e navegador (concluída); 6 revisão independente e relatório (em andamento). Merge e implantação aguardam autorização do proprietário. Detalhes em [ARQUITETURA_ATRIBUTOS.md](ARQUITETURA_ATRIBUTOS.md) e [IMPLANTACAO_E_RECUPERACAO.md](IMPLANTACAO_E_RECUPERACAO.md).

---

## Reorganização de 25/12/2026 (decisão do proprietário)

- **Tarefa 002.1 suspensa**, sem perder nada: backup rotulado anterior à tarefa, inventário real (27 OS, 18 modelos técnicos, 21 unidades, 68 anexos), leitura parcial das fotografias e resultados da pesquisa externa ficam em `testes/tarefa-002-1/` (fora do repositório, por conter dados reais). Nenhuma alteração foi feita em produção.
- **Tarefas 004 e 005 congeladas** temporariamente.
- **Alternativa futura registrada:** exportar os cadastros técnicos em CSV, enriquecer externamente pelo ChatGPT e importar de forma controlada pelo Farol (o CSV preserva o código original e uma coluna com a origem da informação: proprietário, fotografia ou referência externa).
- **Pesquisa externa:** o proprietário avaliará a possibilidade de conectar o navegador ao DeepSeek Harness. Até lá, sem novas tentativas de contornar a limitação atual, sem plugins novos, sem serviços contratados e sem alterar o ambiente.
- **Tarefa 001.1 iniciada** (descontos e correções de pagamentos), motivada por dois casos reais: desconto de R$ 10,00 concedido depois da entrega (acordado R$ 50,00, recebido R$ 40,00) e recebimento de R$ 150,00 registrado como Pix e pago em dinheiro. Etapa atual: especificação v4.1. O proprietário aprovou as 14 decisões em 25/12/2026 (permissões só de administradores; limite do desconto = saldo; o cliente passa a ver valor original, desconto concedido e valor final; bloqueio de correção de forma com ajuste vigente; OS 24 = recebimento de 24/12, Pix → Dinheiro; "Transferência" no filtro financeiro; vários descontos; desconto antes da entrega; cancelamento considera os descontos; OS cancelada fora desta etapa; recibo com forma efetiva e indicação de correção; reversão administrativa com auditoria) e ratificou os pontos complementares P1 a P7 e a ocultação responsiva de "Num. Garantia" na lista financeira. Documentos, protótipo e evidências: `docs/trifase/tarefa-001-1/`. Implementada em laboratório e homologada (PR #17, commit homologado `efc8fbe6`); o merge e a implantação dependem de autorização expressa do proprietário.
