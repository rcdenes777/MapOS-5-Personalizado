# MOD-LNK — Capacidade de consulta individual e publicação de anexos

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC do [Trifase_publico_model](../../application/models/Trifase_publico_model.php). Distinto do [portal agregado](PORTAL_CLIENTE.md) e da [decisão de orçamento](ORCAMENTO_DECISAO.md). Escopo model; autorização completa dos controllers, entrega de arquivo e proxy ainda requerem auditoria.

| ID | Regra observada | Fonte |
|---|---|---|
| LNK-001 | Um slot por OS; gerar 32 bytes aleatórios hex, hash SHA256 e cópia cifrada vinculada ao ID, validade em dias, prazo epoch, operador. Substitui slot anterior. | gerar L69–86 |
| LNK-002 | Renovar somente link ativo; redefine prazo a partir de hoje e validade_dias/operador, mantendo token e anexos. **Diferente de gerar novamente.** | renovar L89–101 |
| LNK-003 | Revogar limpa hash/cifra/prazo; preserva linha, validade_dias, usuario_id e seleção de anexos. | revogar L103–110 |
| LNK-004 | Recuperação administrativa do token exige prazo vigente, hash/cifra, decifragem bem-sucedida e hash coincidente. Falha retorna null. | tokenAtivo L23–36 |
| LNK-005 | Guardar token legado conhecido sem alterar URL só se formato válido e hash coincidente no slot ativo; gravar cifra. | guardarTokenExistente L39–56 |
| LNK-006 | Resolver token valida formato, hash e expiração, join com OS existente; seleção mínima idOs,status,dataInicial,dataFinal,descricaoProduto. | resolver L112–121 |
| LNK-007 | Publicação de anexos é explícita: validar todos IDs pertencentes à OS; até 1000 entradas, IDs positivos, deduplicar; só depois substituir seleção. | publicarAnexos L150–174 |
| LNK-008 | Alteração unitária verifica vínculo e compara estado anterior. Se atual difere do anterior e do desejado, retorna conflito com atual; se já desejado, sucesso sem gravar. | alterarAnexo L177–197 |
| LNK-009 | Consulta de anexo publicado exige igualdade de OS e ID de anexo na publicação; tabela ausente retorna null/[] para consulta pública. | anexos/anexoPublicado L124–147 |
| LNK-010 | Gerar, renovar, revogar e alterar publicação usam transação com trava da OS (mysqli FOR UPDATE; sqlite sem cláusula); falha reverte. | transacao L200–225 |

## Comparação dos canais

| Operação | Individual | Agregado |
|---|---|---|
| Vínculo | uma OS | cliente |
| Emitir novamente | novo token | novo token |
| Renovar mantendo token | método renovar próprio | não existe método equivalente no model agregado |
| Revogar | limpar hash/cifra/prazo | limpar hash/cifra/prazo |
| Autoria da revogação | usuario_id preservado, não reatribuído | usuario_id preservado, não reatribuído |
| Mídia | seleção explícita por OS | mesma publicação conferida por OS do cliente |
| Decisão de orçamento | canal individual separado | não |
| Transporte atual | caminho legado | fragmento/exchange/cookie |

O schema atual de trifase_publico_links possui PK os_id mas não UNIQUE físico de token_hash; não atribuir garantia de unicidade ao índice inexistente. A estrutura de trifase_publico_anexos tem PK composta os_id/anexo_id e nenhuma FK física. Consulta filtra ambos; limpeza por exclusão precisa de auditoria dos demais writers. Não inserir tokens em exemplos, logs ou capturas.

## Critérios de teste

Gerar/renovar/revogar, token expirado/inválido, recuperação de token conhecido, seleção com ID alheio preserva seleção anterior, alteração unitária idempotente e conflito, publicação retirada nega mídia, corrida revogação/resposta de orçamento, falha transacional. Testar verbos e permissões nos controllers, cache e armazenamento privado. Não alegar que a mitigação de token no path do agregado foi aplicada ao individual.

Referências: [dicionário físico](banco/ORCAMENTOS_PORTAIS.md), [portal agregado](PORTAL_CLIENTE.md), [testes inventariados](INVENTARIO.md).

### Complemento SEM-REV S02B — guarda compartilhada, credencial distinta

Reabertos model L89–147 e L150–197: renovar preserva token, revogar preserva publicação, anexoPublicado exige ambos IDs e recusa tabela ausente, seleção inválida não substitui anterior. O agregado reutiliza a publicação por OS, não o token individual; revogar o link individual não equivale a despublicar a mídia no agregado. Confirmar ambos canais independentemente, sem afirmar revogação de sessão Mine ou apagar cópia já entregue.
