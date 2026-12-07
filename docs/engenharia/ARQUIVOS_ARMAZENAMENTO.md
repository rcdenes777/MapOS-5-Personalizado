# MOD-ARQ — Documentos, armazenamento e entrega de arquivos

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC: [Arquivos](../../application/controllers/Arquivos.php), [model](../../application/models/Arquivos_model.php), [helper de armazenamento](../../application/helpers/armazenamento_helper.php). Anexos de OS e publicação são recursos distintos dos documentos gerais; ver [link individual](LINK_INDIVIDUAL.md) e [portal](PORTAL_CLIENTE.md).

| ID | Regra observada | Fonte |
|---|---|---|
| ARQ-001 | Cadastro/edição usa nome, descrição, data (hoje se vazia); data inválida recusa. Edição altera metadados, não substitui arquivo. | Arquivos L100–149 |
| ARQ-002 | Cadastro recebe userfile; TXT/JPG/JPEG/GIF/PNG/PDF, imagens até 3000×2000; nome aleatório, extensão minúscula. | L222–253 |
| ARQ-003 | Criar pasta arquivos/d-m-Y, gravar arquivo validado e depois metadados; path relativo incluindo nome, url vazia, tamanho da biblioteca CI em KB e extensão. | L121–135 |
| ARQ-004 | Download exige vArquivo, ID existente e arquivo localizado dentro da raiz permitida; nome de download deriva do documento e extensão real. | L166–184 |
| ARQ-005 | Exclusão exige dArquivo, ID POST existente; remove linha e depois tenta unlink; resultado de unlink não verificado. | L186–212 |
| ARQ-006 | Raiz STORAGE_PATH configurável; default APPPATH/storage, caminho relativo resolvido por FCPATH. | helper L24–37 |
| ARQ-007 | Upload configurado por whitelist, limite UPLOAD_MAX_KB (default 200 MB), checagem final de bytes e MIME finfo; rejeição tenta remover arquivo. | helper L49–108, L225–295 |
| ARQ-008 | Limite de imagem em pixels UPLOAD_MAX_PIXELS, default 40 milhões; checa getimagesize antes de processamento posterior. | helper L305–324 |
| ARQ-009 | Localização de leitura resolve realpath, exige arquivo real e prefixo de raiz seguido de separador; admite raízes legadas explicitamente fornecidas. | helper L174–198 |
| ARQ-010 | Resposta fixa MIME pela extensão, nome sanitizado, nosniff, CSP default-src none; inline para tipos autorizados, attachment para outros ou download forçado. | helper L358–395 |
| ARQ-011 | Cache padrão private,max-age=3600; chamada com cacheavel=false usa private,no-store,max-age=0. Não confundir proteção contra cache compartilhado com revogação imediata de cópia no navegador. | helper L358–380 |
| ARQ-012 | A pasta tenta criar .htaccess de negação e proteção de diretórios; nginx depende de regras próprias. Logo/foto de perfil permanecem em assets com bloqueio de execução de scripts. | helper L117–147,L333–347 |

## Contratos e fronteira

| Ação | Permissão | Entrada/resultado |
|---|---|---|
| arquivos/gerenciar | vArquivo | listagem e filtros |
| arquivos/adicionar | aArquivo | formulário POST multipart, nome/descricao/data/userfile |
| arquivos/editar/{id} | eArquivo | formulário POST de metadados |
| arquivos/download/{id} | vArquivo | ID da URL; baixar presente força attachment |
| arquivos/excluir | dArquivo | POST id; flash/redirect |

Verbo efetivo e CSRF dependem da rota e configuração global. do_upload é protegido, não rota pública. O download geral não exige publicação em OS, porque documentos gerais são outro recurso. Os anexos de OS aceitam também CDR/DOCX/MP4/WEBM; não confundir formatos com autorização. Helper genérico de envio usa readfile e não implementa Range por si só; vídeo do portal utiliza caminho próprio.

## Consistência banco/disco

```mermaid
flowchart LR
 A[Upload validado] --> B[Arquivo no disco]
 B --> C[Inserir metadados]
 C --> D[Download autorizado]
 C --> E[Excluir linha]
 E --> F[Tentar remover arquivo]
```

Não há transação única entre filesystem e banco. Falha de INSERT após upload pode deixar órfão; falha de unlink depois da exclusão pode deixar bytes sem linha e sucesso na UI. Não é prova de acesso público ao órfão. Ver ACH-016. A criação de pasta rejeita segmento .., mas não confere realpath antes de criar/escrever; a leitura tem contenção realpath própria. Segurança depende também do controle da raiz e de quem pode criar links simbólicos. Não há evidência de atacante com essa capacidade.

Critérios: validar arquivo sintético permitido/inválido, limites, acesso com/sem permissão, caminho fora da raiz e symlink controlado, negação direta pelo nginx/Apache, falha de INSERT/unlink, limpeza segura e cache após revogação. Não usar arquivos reais nem tentar acessar o servidor público. [ArmazenamentoTest](../../tests/Unit/ArmazenamentoTest.php), [ArquivosTest](../../tests/Unit/ArquivosTest.php) localizados; execução pendente.

### Complemento SEM-REV S02B — escopo de consistência e cache

Reabertos Arquivos L100–149 e L166–212: o erro de metadados após upload não chama limpeza nesse ramo; delete primeiro banco e depois unlink sem conferir resultado. Preservar as guardas de localização e MIME, não classificar byte órfão como exposição demonstrada (ACH-016). Download geral usa cache padrão; mídia agregada verifica sessão, posse, publicação e MIME antes de entregar (Publico_cliente L173–200). Não atribuir política no-store do portal a todo arquivo; revogar acesso futuro não apaga cópia já entregue.

## Complemento de engenharia — anexos de OS (07/12/2026)

V-SRC no candidato `d80976f8db089db48e2077cec78b3b364a0a4aab`, distinto do baseline original. [Os::anexar](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/controllers/Os.php#L1754-L1865), [Os_model::anexar/getAnexos](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/models/Os_model.php#L518-L534), [helper](https://github.com/rcdenes777/MapOS-5-Personalizado/blob/d80976f8db089db48e2077cec78b3b364a0a4aab/application/helpers/armazenamento_helper.php).

| ID | Regra observada no candidato |
|---|---|
| ARQ-OS-01 | O vínculo autoritativo é `anexos.os_id → os.idOs`; `idAnexos` identifica a linha. O model consulta por os_id. O nome aleatório do arquivo não codifica a identidade da OS. |
| ARQ-OS-02 | Upload pelo painel organiza a pasta relativa `anexos/MM-AAAA/OS-{idOs}`, usando ID da OS validada e mês do envio. Campos gravados: anexo (nome físico), url vazia, thumb, path (pasta relativa), os_id. A mesma OS pode receber arquivos em meses diferentes. |
| ARQ-OS-03 | A imagem pode gerar `thumbs/thumb_{nome}`; thumb vazio significa que não houve miniatura registrada. Não inventar miniatura ausente. A leitura combina path, nome ou thumbs/nome e resolve a raiz configurada; há compatibilidade de leitura com caminho absoluto legado dentro de raiz autorizada. |
| ARQ-OS-04 | O upload usa nome aleatório, não SHA-256 do conteúdo. Se a inserção da linha falhar, o controller tenta remover o original; a atomicidade integral entre banco, original e miniatura não decorre disso. |
| ARQ-OS-05 | O controller de anexo/download exige vOs e resolve o registro pelo ID antes de localizar o arquivo. A proteção de outros canais e a política de escopo continuam sujeitas aos testes próprios. |

Recuperação: preservar os registros do banco e a árvore de arquivos relativa à STORAGE_PATH, inclusive miniaturas registradas e bytes originais. Não renomear arquivos em massa nem reconstruir associação pela pasta. Verificar caminhos legados e o vínculo em vez de presumir que mover a raiz resolve todos os casos. O ZIP SQL do painel não contém os bytes. Ver [ADM](ADMINISTRACAO_OPERACOES.md#complemento-de-engenharia--recuperação-07122026) e [QA-OPS](TESTES_OPERACAO_RECUPERACAO.md). O ensaio 093 recuperou metadados, não os arquivos; a 099 prepara a prova integrada. Nenhum novo teste nesta atualização. Não converter proposta de hash/deduplicação do MapOS 7 em mudança no v5.

### Contraprova focal de ACH-016 — DSH-079 (05/12/2026)

Aceite `a98023cbe9719118d302b4295c4f90e043b76222`, base dd014512. Contraprova focal SEM PATCH, 30 PASS e PHPUnit 31/165 reportados; não confundir o ramo de falha de permissão da quarentena com causa demonstrada: UID efetivo do handler ND; probe separado root não prova identidade do processo do ensaio. ArquivosTest RC2 bootstrap base_url; stub 7/50 diagnóstico, não aprovação global. Paths externos existentes/vazios/NULL, unlink após DELETE, TOCTOU/atomicidade e produção continuam residuais conforme adjudicação. Se indispensável ao uso próprio e autorizado, verificar apenas lacuna de identidade/permissão e preservação da linha, fonte, hash e vizinhos, controle positivo, sem mudar permissões globais, sem repetir a matriz inteira. Não inventar patch nem alterar status do achado integral. ACH-051 é migração distinta, com RED material; ver [MIG](MIGRACAO_INTEGRIDADE.md).
