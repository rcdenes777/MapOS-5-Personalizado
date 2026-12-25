# Ambiente de homologação × produção

O laboratório executa a **aplicação completa** (mesmo código, mesmas migrations, os mesmos módulos Trifase ligados) sobre um MySQL 8.4 de teste, **sem nenhum dado real**:
clientes, equipamentos, produtos e usuários são fictícios (`@example.invalid`). Nada é enviado de verdade (e-mail, WhatsApp, cobrança online): os canais de saída não estão configurados.

Subida: `testes/tarefa-002/lab.sh` (fora do repositório, no espaço de trabalho) + `tests/homologacao/executar.sh` (no repositório). Usuários: `admin` (perfil Administrador igual ao da produção),
`restrito` (técnico: vOs, eOs, aOs, vCliente — sem financeiro) e `leitura` (só vOs); senha de teste comum.

## O que foi alinhado à produção (e antes divergia)
| Item | Produção | Laboratório antes | Laboratório agora |
| --- | --- | --- | --- |
| Perfil Administrador | 61 permissões (inclui `publicarOrcamento`, `regularizarOrcamento`, `registrarEntrega`…) | 13 permissões | as 61 da produção (só os nomes) |
| `control_estoque` | 1 (baixa na inclusão da peça) | tabela de configurações vazia (desligado) | 1 |
| `control_baixa`, `control_editos`, `control_edit_vendas`, `control_2vias`, `control_datatable` | 0, 1, 1, 0, 1 | ausentes | iguais |
| PHP `upload_max_filesize` / `post_max_size` / `memory_limit` | 200M / 210M / 256M | 2M / 8M / 128M (padrão do servidor embutido) | 200M / 210M / 256M |

## O que ainda difere (e por quê)
- **Servidor web:** produção usa nginx + php-fpm (com um servidor público separado, porta 8010/8110, que só expõe `publico/os/<token>` e `orcamento_publico/responder/<token>`); o laboratório usa o servidor embutido do PHP numa só porta. Regras de roteamento do nginx não são exercitadas.
- **Túnel/HTTPS:** a produção responde pelo Cloudflare; o laboratório, pela rede privada Tailscale.
- **Dados:** produção tem o histórico real (não reproduzido). O laboratório começa vazio e cada rodada cria os seus registros.
- **E-mail, WhatsApp, gateways de cobrança, API:** desligados no laboratório. Fluxos que dependem de entrega externa (envio efetivo) **não são aprovados por este laboratório**.
- **Armazenamento de anexos:** pasta local do contêiner (efêmera); a produção usa disco persistente com backup.
- **Banco efêmero:** reiniciar o laboratório apaga os dados de teste.

## Regras de produção observadas que afetam a interpretação dos testes
- `control_editos=1`: uma OS **cancelada ou faturada** (e não gerida pelo financeiro) ainda aceita lançar e remover peças e serviços. É uma configuração legada da produção; os testes a respeitam e a registram, sem alterá-la.
- O link público **não mostra o laudo** (por desenho: “laudos públicos seguem como etapa separada”, `LINK_PUBLICO.md`); o cliente vê o laudo na impressão e no portal.
- Trocar o cliente de uma OS com equipamento já identificado é recusado (“a troca de proprietário exige um fluxo próprio”, que não existe).
- Não há operação para substituir o equipamento vinculado a uma OS (apenas corrigir marca/modelo/selo/série do retrato da OS).
- Não há edição no lugar de quantidade ou valor de peça/serviço: corrige-se removendo e lançando de novo (o estoque acompanha).
