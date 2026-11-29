# MOD-API-OS — Contratos de OS por operadores

**Estado V-SRC**, baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. Os 16 handlers de OsController foram lidos. Sem execução nova. Complementa [API_V1](API_V1.md), [OS web](ORDENS_SERVICO.md), [achados](ACHADOS_REVISAO.md). As rotas abaixo são relativas a api/v1/os, id indica idOs e item indica PK da linha (não ID do catálogo).

## 1. Fronteira, flags e transação

[OsController L17–99](../../application/controllers/api/v1/OsController.php#L17-L99): logged_user, capacidades do grupo atual; valores exigem vLancamento, custo vCustoInterno. Todas as mutações deste controller recusam com 403 quando trifaseEstoqueHabilitado (TRIFASE_ESTOQUE_ENABLED); isso é uma restrição intencional de capacidade, não falta de rota nem autorização para desativar flag em produção. O controle legado control_estoque é outro mecanismo. GET permanece disponível conforme autorização. [Helper estoque](../../application/helpers/trifase_estoque_helper.php).

travarFinanceiro inicia Trifase_os_lock quando financeiro ativo ou uma das tabelas de histórico enumeradas existe. [Trifase_os_lock L11–55](../../application/libraries/Trifase_os_lock.php#L11-L55) abre transação, SELECT por PK FOR UPDATE em mysqli (SQLite sem FOR UPDATE); response() finaliza com commit somente se código <400, status não false e trans_status válido; falha no commit altera resposta para 500; destrutor reverte transação aberta. Proteção por OS não é serialização de todas as OS nem transação de filesystem/serviço externo. Quando nenhuma condição de trava está presente, não atribuir atomicidade ao caminho legado. osParaEditar não trava operações técnicas; anotação usa essa variante. Upload/delete de anexo não chamam a guarda comum (ACH-034).

[isEditable L1542–1559](../../application/controllers/api/v1/OsController.php#L1542-L1559) nega OS gerida financeiramente e exige eOs; status Faturado/Cancelado ou faturado=1 dependem de control_editos=1. A variante web [Os_model L539–555](../../application/models/Os_model.php#L539-L555) inclui negação adicional de faturado com financeiro ativo. Não assumir aplicação uniforme dessa guarda: index_put, index_delete e anexos têm caminhos próprios.

## 2. Contratos de leitura e cabeçalho

| ID | Verbo/rota | Entrada e efeito observado |
|---|---|---|
| AOS-01 | GET / | vOs; search/status/from/to (datas separadas por /), perPage default 20, page default 0; 200 result lista; datas não passam por normalizador web. |
| AOS-02 | GET /{id} | vOs; 404 ausência; 200 result OS, produtos, serviços, anexos, anotações; campos monetários/WhatsApp condicionados. |
| AOS-03 | POST / | aOs; JSON, grupo validação os; dataInicial/dataFinal, clientes_id, usuarios_id, status, garantia/termo, descrição/defeito/observações/laudo; grava faturado=0. 201 result OS; 400 validação, 409 guardas de andamento, 422 Faturado com financeiro, 500 falha. |
| AOS-04 | PUT /{id} | eOs; cinco campos requeridos por isset, datas dd/mm/aaaa, restante do cabeçalho; guarda retorno/conclusão/financeiro/cancelamento/unidade; grava faturado=0 incondicionalmente (ACH-031). 200 result OS, 400/409/500. |
| AOS-05 | DELETE /{id} | dOs; trava condicional, protege históricos enumerados; cobrança associada deve estar canceled; devolve estoque por linha salvo Cancelado, exclui itens/anexos/lançamento identificado por descrição quando faturado, depois OS; 200/400/403/409/500. |

Fontes: [GET L102–198](../../application/controllers/api/v1/OsController.php#L102-L198), [POST L200–325](../../application/controllers/api/v1/OsController.php#L200-L325), [PUT L327–486](../../application/controllers/api/v1/OsController.php#L327-L486), [DELETE L488–587](../../application/controllers/api/v1/OsController.php#L488-L587). Erros indiretos podem acrescentar códigos (ex. 404 da trava, 422 estoque). Não confundir tabela com contrato HTTP homologado.

GET sem valores: allow-list de cabeçalho, incluindo faturado, e itens somente identidade/descrição/quantidade. Com valores, remove senha recursiva e preço de compra conforme vCustoInterno; demais campos retornam do model. Totais totalProdutos/totalServicos usam preço×quantidade ou subtotal com desconto; calcTotal usa soma subtotal produto/osValorDoItem serviço e valor_desconto não zero. Divergência de fallback legado já registrada em ACH-026; acrescentar detalhe e lista API à matriz. calcTotal mistura retorno string formatada e 0 numérico. Faturado continua na allow-list sem valores, diferente da agenda web; avaliar política, não declarar violação sem contrato.

POST recusa Orçamento recusado e Cancelado (quando tabela existe), Finalizado com atendimento ativo e Faturado com financeiro ativo. PUT chama trifaseValidarMudancaDeAndamento, protege mudança para/de Cancelado com tabela, retorno/conclusão e financeiro gerido, troca de cliente de unidade identificada. Não confundir guardas pontuais com grafo completo. PUT não executa grupo os de validação nem isEditable. Com módulos desligados, cancelamento/reabertura legados acionam devolução/baixa. Comparar web [Os::editar L151–171](../../application/controllers/Os.php#L151-L171) e [salvarOs L440–529](../../application/controllers/Os.php#L440-L529).

DELETE protege cancelamentos, custos, conclusão, orçamento, equipamento, entrega, histórico financeiro. Não afirmar que todas as dependências e arquivos são removidos: exclui metadados anexos diretamente, não percorre arquivos; lançamento por descrição e não FK; verificar FKs/cascatas e ACH-016. A checagem de cobrança usa getByIdCobrancas: [Os_model L253–265](../../application/models/Os_model.php#L253-L265) seleciona os.* e cobrancas.status no mesmo SELECT, com LIMIT 1 e sem ordenação explícita; [DELETE L539–565](../../application/controllers/api/v1/OsController.php#L539-L565) usa status do objeto retornado na guarda e consulta OS separadamente para estoque. ACH-046: snapshot físico de cobrancas.os_id não UNIQUE, guarda examina uma linha e delete por os_id pode remover todas; confirmar precedência de nomes duplicados e efeito em MySQL com duas cobranças fake antes de concluir incidência. O status esperado nessa guarda é canceled (cobrança), não Cancelado (OS). Operação destrutiva exige verificação de cada dependência/rollback em lab.

## 3. Itens e desconto

| ID | Verbo/rota | Guarda/entrada | Efeito |
|---|---|---|---|
| AOS-06 | POST /{id}/desconto | eOs+vLancamento; editável; sem versão comercial; tipoDesconto default real, desconto obrigatório | calcula servidor osCalcularDesconto; grava trio; 201/400/403/500 |
| AOS-07 | POST /{id}/produtos | eOs+vLancamento; idProduto válido, preco, quantidade inteira | insere linha, baixa quando control_estoque, zera desconto geral; 201 result linha própria e produto filtrado |
| AOS-08 | PUT /{id}/produtos/{item} | mesmas capacidades, linha da OS, preço/quantidade inteira | atualiza subtotal, zera desconto individual, ajusta diferença estoque, não zera desconto geral (ACH-032); 200 result campos/id |
| AOS-09 | DELETE /{id}/produtos/{item} | eOs, linha própria, editável, desconto negociado não ativo | devolução limitada ao histórico, exclui linha, zera desconto geral; 200 |
| AOS-10 | POST /{id}/servicos | eOs+vLancamento; idServico válido, preço/quantidade | insere, zera desconto geral; result via lastRow global (ACH-033); 201 |
| AOS-11 | PUT /{id}/servicos/{item} | eOs+vLancamento; linha própria, preço/quantidade | atualiza subtotal, zera desconto individual, mantém trio global (ACH-032); 200 |
| AOS-12 | DELETE /{id}/servicos/{item} | eOs, linha própria, editável, desconto negociado não ativo | exclui e zera desconto geral; 200 |

Fontes: [desconto L589–649](../../application/controllers/api/v1/OsController.php#L589-L649), [produtos L651–874](../../application/controllers/api/v1/OsController.php#L651-L874), [serviços L876–1069](../../application/controllers/api/v1/OsController.php#L876-L1069). POST usa grupos adicionar_produto_os/adicionar_servico_os [form_validation](../../application/config/form_validation.php#L493-L537). validarValoresDoItem aceita números preço 0..99999999.99, quantidade >0..999999; produto inteiro adicional 422; serviço fracionário permitido no guarda (confirmar escala física). Não comprova limite de subtotal ou precisão compatível com schema; testar fronteiras e arredondamento, SQL strict. IDs/linha conferidos por [Os_model L625–659](../../application/models/Os_model.php#L625-L659). Item de outra OS retorna 404 nos caminhos de edição/exclusão. Desconto negociado ativo com existência de versão bloqueia mutação de item; desconto geral sem versão não bloqueia; versão sem desconto permite mudanças conforme teste. Não substituir política de versão por regra genérica de bloqueio.

[Estoque L1407–1436](../../application/controllers/api/v1/OsController.php#L1407-L1436): baixa requer razão por linha disponível se control_estoque, senão 422 antes de inserir; devolução sem razão retorna sem movimento; updateEstoque recebe tipo, origem, usuário e vínculo OS/item, DomainException 422, RuntimeException 500. PUT devolve diferença negativa antes da edição; baixa positiva após edição; sob trava, falha deve reverter. Testar com saldo inicial e histórico de baixa real, mudança de flag legado, devolução parcial e concorrência. Não confundir razão histórica com quantidade atual da linha. [osCalcularDesconto L619–652](../../application/helpers/os_helper.php#L619-L652) aceita real/porcento, zero remove, rejeita total <=0 pela convenção legado; total global armazenado é líquido, não o desconto. Não reprecificar orçamento publicado.

## 4. Anotações e arquivos

| ID | Verbo/rota | Contrato |
|---|---|---|
| AOS-13 | POST /{id}/anotacoes | eOs; anotacao obrigatória, os_id URL; guarda técnica; prefixo nome do operador, data_hora; 201 result idAnotacoes/anotacao; ID global lastRow (ACH-033). |
| AOS-14 | DELETE /{id}/anotacoes/{item} | eOs; guarda técnica e vínculo; 404 linha ausente/alheia; 200/500. |
| AOS-15 | GET /{id}/anexos/{item} | vOs, vínculo; miniatura por presença do parâmetro; arquivo via armazenamentoEnviar, 404 ausência. GET sem item não lista anexos (detail fornece lista). |
| AOS-16 | POST /{id}/anexos | eOs, existência da OS; multipart FILES, diretório privado, upload e validação, miniatura 200×125, registro; 201 retorna apenas último sucesso; 500 se algum erro ou nenhum sucesso. |
| AOS-17 | DELETE /{id}/anexos/{item} | eOs, IDs numéricos e vínculo; unlink dos caminhos resolvidos, delete DB; 200/500 (inclusive linha ausente). Não usa guarda técnica. |

Fontes: [anotações L1071–1165](../../application/controllers/api/v1/OsController.php#L1071-L1165), [anexos L1168–1336](../../application/controllers/api/v1/OsController.php#L1168-L1336), [osParaEditar L1342–1366](../../application/controllers/api/v1/OsController.php#L1342-L1366). AOS-01/02 são branches do mesmo handler; total 16 handlers. AOS-16 pode retornar erro após sucessos anteriores; não afirmar rollback do arquivo nem retry idempotente. [Armazenamento](ARQUIVOS_ARMAZENAMENTO.md) e ACH-016. AOS-17 não confundir guarda de propriedade com estado de OS. Web usa osParaAlterar(true) ([L875–905](../../application/controllers/Os.php#L875-L905), [exclusão L1788–1823](../../application/controllers/Os.php#L1788-L1823)); comparar bloqueio de cancelada/fechada e preservar evidência. Anotações com financeiro separado permitem alterações em OS não Cancelado sem mexer em valor; não impor proibição geral após faturar.

## 5. Testes e matriz de reprodução

[ApiOsSegurancaTest L179–303](../../tests/Unit/ApiOsSegurancaTest.php#L179-L303) contém oráculos para desconto negociado, versão sem desconto, item alheio 404 e preservação, item próprio alterado/excluído, baixa sem razão 422 e saldo intacto, OS fechada e control_editos. [L315–413](../../tests/Unit/ApiOsSegurancaTest.php#L315-L413) cobre desconto servidor, consulta técnica sem valores, custo omitido, técnico sem alteração monetária, validação de valores e cadastro ausente. Não estender asserts de itens ao cabeçalho/anexos; não provar locks MySQL via SQLite.

| ID | Fixture e oráculo a executar |
|---|---|
| AOS-T01 | Flags estoque on/off, financeiro on/off, módulos históricos e control_editos; matriz de capacidades aOs/eOs/dOs/vOs/vLancamento/vCustoInterno; cada negativa sem alteração e controle positivo. |
| AOS-T02 | OS legada faturada, lançamento vinculado e editos off; comparar PUT cabeçalho web/API e itens, verificar faturado/status/lançamento; ACH-031. |
| AOS-T03 | OS aberta sem versão, item 100, desconto 10%, PUT item para 200; comparar trio persistido, total canônico, GET e faturamento sintético; ACH-032. |
| AOS-T04 | Duas conexões MySQL, OS diferentes, inclusão concorrente de serviço/anotação, barreira após INSERT antes de lastRow; identidade da resposta = insert_id da conexão, dados coerentes; ACH-033. |
| AOS-T05 | OS Cancelado, faturada com edição proibida e aberta; anexo fictício, upload/exclusão por web/API, vínculo e estado preservados nas negativas; ACH-034. |
| AOS-T06 | IDs alheios, ausentes e válidos, datas inválidas e intervalos, paginação e fallback _remap; erros explícitos sem vazamento ou mutação. |
| AOS-T07 | Estoque por linha: baixa, aumento/redução, remoção, flag alterada, falha de DB entre etapas, duas OS mesmo produto; saldo+razão+linha coerentes, rollback comprovado. |
| AOS-T08 | DELETE OS com cada histórico isolado, cobrança não cancelada e cancelada, dependência FK, anexo/lançamento legado; estado e arquivos preservados na rejeição. |
| AOS-T09 | Multipart com dois arquivos válidos e um inválido, falha miniatura/DB/unlink, retry; conferir resposta vs registros/arquivos, publicação e autorização. |
| AOS-T10 | Preço/quantidade limítrofes e escala decimal, desconto zero/individual/global, bruto legado; comparar agenda, GET lista/detalhe, web, documento e caixa sem fazer pagamento. |

MapOS 7: contrato por comando e recurso, resposta identifica a própria mutação, autorização/estado revalidados sob trava, cálculo único, limites físicos explícitos, arquivos com estratégia de consistência própria. Nenhum patch autorizado.

### Complemento de respostas

[API-OUT-03](API_SAIDAS_OS.md) detalha os 16 handlers, envelopes, mensagens, projeções e fronteiras transacionais. ACH-049: upload múltiplo pode persistir parte do lote e devolver erro global. ACH-016/044 ampliados por evidência de anexos/e-mail/texto. Nenhuma execução HTTP.

AOS-05/T08: ACH-050 — API exclui fatura por descrição sem filtro baixado, divergente da guarda web. Guardas de históricos e transação condicional não substituem identidade do lançamento. Ver [achados](ACHADOS_REVISAO.md) e [plano](TESTES_MELHORIAS.md). Reprodução MySQL pendente.

### SEM-REV S03 — contratos de estado e efeito
AOS-05: preservar proteção histórica e lock condicional, mas verificar cobrança completa e fatura baixada por identidade (ACH-046/050); não confundir Cancelado da OS com canceled da cobrança. AOS-08/11 PUT não equivale ao POST/DELETE no desconto global (ACH-032); retorno de payload não prova reread persistido. AOS-13/14 técnico e AOS-16/17 arquivos têm guardas distintas, não proibir toda anotação pós-faturamento. AOS-T09 usa manifesto de arquivos/IDs, não apenas HTTP; falha global pode coexistir com efeitos parciais (ACH-049).
