# Cronograma atualizado — MAP OS 5 Personalizado
24/12/2026 — ordem aprovada pelo proprietário nesta conversa. Este documento complementa README.md e ESPECIFICACAO.md e prevalece quanto à ordem das tarefas. Não autoriza implementação ou implantação.
| Tarefa | Escopo | Estado |
|---|---|---|
| 001 | Cancelamento, estornos e reversões financeiras | Finalização |
| 002 | Catálogo técnico, identificação e vínculo com OS | Planejada |
| 003 | Fotografias, plataformas e compatibilidade | Planejada |
| 004 | Importação em massa de placas | Planejada |
| 005 | Alimentação do catálogo por IAs, pesquisa e validação de fontes | Futura |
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
