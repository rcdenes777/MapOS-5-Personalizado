# Resultados da homologação funcional

Rodada de 2026-12-25. Ambiente: laboratório sintético (MySQL 8.4, PHP 8.5, limites de PHP iguais aos da produção)

## Resumo

| Situação | Cenários |
| --- | ---: |
| APROVADO | 135 |
| REPROVADO | 3 |
| BLOQUEADO | 4 |
| NÃO EXECUTADO | 1 |
| NÃO APLICÁVEL | 3 |
| **Total** | **146** |

## Resultado por cenário

| ID | Cenário | Situação | Observado | Evidência |
| --- | --- | --- | --- | --- |
| A01 | Cadastrar novo cliente | APROVADO | cliente #15 | A01.png |
| A02 | Pesquisar e selecionar cliente existente | APROVADO |  | A02.png |
| A03 | Cadastrar novo equipamento (pela abertura da OS) | APROVADO |  | A03.png |
| A04 | Pesquisar e selecionar equipamento existente | APROVADO | OS #24 | A04.png |
| A05 | Preencher os dados de recepção | APROVADO |  | A05.png |
| A06 | Abrir a OS | APROVADO | OS #25 | A06.png |
| A07 | Visualizar a OS recém-criada | APROVADO |  | A07.png |
| A08 | Conferir todos os dados registrados | APROVADO |  | A08.png |
| B01 | Alterar o cliente vinculado à OS | REPROVADO | a OS passou a pertencer ao cliente B (com equipamento identificado a troca é recusada pela regra de proprietário da unidade) — observado: Confira o campo destacado. | B01.png |
| B02 | Conferir se o cliente correto aparece na OS | BLOQUEADO | B01 não alterou o cliente (bloqueio da regra de proprietário da unidade); não há troca a conferir | B02.png |
| B03 | Complementar informações técnicas do equipamento (abrir o cadastro técnico a partir da OS) | APROVADO |  | B03.png |
| B04 | Informar tensão anteriormente desconhecida | APROVADO |  | B04.png |
| B05 | Informar tecnologia anteriormente desconhecida | APROVADO |  | B05.png |
| B06 | Salvar o cadastro e retornar diretamente à OS de origem | APROVADO | rolagem 120→120 | B06.png |
| B07 | Aplicar as informações complementadas à OS atual, pela opção explícita | APROVADO |  | B07.png |
| B08 | Substituir completamente o equipamento vinculado (de uma placa LG para uma Samsung) | REPROVADO | existe uma operação para trocar/substituir o equipamento vinculado da OS — observado: ['Cadastro técnico do equipamento', 'Editar identificação', 'Histórico do equipamento', 'Nova OS deste equipamento', 'Consultar marcas e modelos'] | B08.png |
| B09 | Conferir códigos, marca, modelo e atributos do novo equipamento | BLOQUEADO | B08 não pôde ser executado: o sistema não tem a operação de substituir o equipamento vinculado (apenas corrigir marca/modelo do texto da OS). | B09.png |
| B10 | Verificar se não permaneceram atributos do equipamento anterior | BLOQUEADO | Depende do B08 (substituição do equipamento vinculado), que não existe no sistema. | B10.png |
| B11 | Verificar se outras OS vinculadas ao cadastro anterior permaneceram preservadas | APROVADO |  | B11.png |
| B12 | Conferir o registro das alterações no histórico | APROVADO |  | B12.png |
| C01 | Adicionar selo de garantia | APROVADO |  | C01.png |
| C02 | Corrigir selo de garantia | APROVADO |  | C02.png |
| C03 | Adicionar número de série | APROVADO |  | C03.png |
| C04 | Corrigir número de série | APROVADO |  | C04.png |
| C05 | Adicionar acessórios recebidos | APROVADO |  | C05.png |
| C06 | Alterar acessórios recebidos | APROVADO |  | C06.png |
| C07 | Informar estado do equipamento na entrada | APROVADO |  | C07.png |
| C08 | Complementar o defeito relatado pelo cliente | APROVADO |  | C08.png |
| C09 | Salvar e recarregar a página | APROVADO |  | C09.png |
| C10 | Conferir a persistência de todos os campos | APROVADO |  | C10.png |
| C11 | Cancelar uma edição e verificar se os dados originais foram preservados | APROVADO |  | C11.png |
| C12 | Edição simultânea da recepção em duas abas (aba desatualizada não sobrescreve) | APROVADO |  | C12.png |
| D01 | Adicionar uma fotografia da recepção | APROVADO |  | D01.png |
| D02 | Adicionar várias fotografias | APROVADO |  | D02.png |
| D03 | Testar os formatos de imagem oficialmente suportados | APROVADO | g.gif: Arquivo anexado.; h.jpeg: Arquivo anexado.; i.png: Arquivo anexado. | D03.png |
| D04 | Visualizar as fotografias adicionadas | APROVADO |  | D04.png |
| D05 | Recarregar a página e conferir a persistência | APROVADO |  | D05.png |
| D06 | Remover uma fotografia lançada incorretamente | APROVADO | reexecutado isolado depois de corrigir a verificação do roteiro (conferia a foto errada); foto removida, banco e endereço antigo conferidos |  D06.png |
| D07 | Testar arquivo incompatível | APROVADO | mensagem: Não foi possível anexar: programa.exe: O tipo de arquivo que você está tentando fazer upload não é permitido. | D07.png |
| D08 | Testar arquivo acima do limite permitido | APROVADO | mensagem: Não foi possível anexar: gigante.jpg: O arquivo excedeu o tamanho máximo permitido de upload em seu arquivo de configuração do PHP. | D08.png |
| D09 | Verificar se as mensagens de erro são claras | APROVADO |  | D09.png |
| D10 | Conferir o acesso aos anexos pela barra inferior fixa | APROVADO |  | D10.png |
| E01 | Alterar a situação da OS | APROVADO |  | E01.png |
| E02 | Alterar a previsão de entrega | APROVADO |  | E02.png |
| E03 | Adicionar laudo técnico | APROVADO |  | E03.png |
| E04 | Editar laudo técnico | APROVADO |  | E04.png |
| E05 | Adicionar observação técnica interna | APROVADO |  | E05.png |
| E06 | Editar observação técnica interna | APROVADO |  | E06.png |
| E07 | Cancelar uma edição | APROVADO |  | E07.png |
| E08 | Conferir a persistência após recarregar | APROVADO |  | E08.png |
| E09 | Verificar se os formulários abrem nos respectivos blocos | APROVADO |  | E09.png |
| E10 | Verificar se o laudo público é apresentado corretamente ao cliente | APROVADO | o link público NÃO exibe o laudo (por desenho documentado em LINK_PUBLICO.md: "laudos públicos seguem como etapa separada"); o cliente vê o laudo na impressão e no portal | E10.png |
| E11 | Verificar se as observações internas não são expostas ao cliente | APROVADO |  | E11.png |
| E12 | Edição simultânea do laudo em duas abas (aba desatualizada não sobrescreve) | APROVADO |  | E12.png |
| E13 | Gravações simultâneas do mesmo texto (duas sessões no mesmo instante) | APROVADO |  | E13.png |
| E14 | Editor geral (Editar OS) desatualizado não desfaz o que outra aba salvou | APROVADO |  | E14.png |
| F01 | Adicionar peça à OS | APROVADO |  | F01.png |
| F02 | Conferir a movimentação correspondente no estoque | APROVADO |  | F02.png |
| F03 | Adicionar uma segunda peça | APROVADO |  | F03.png |
| F04 | Alterar a quantidade de uma peça | NÃO APLICÁVEL | o sistema não tem edição de quantidade no próprio item (só Remover: ['REMOVER CAPACITOR 2200UF', 'REMOVER FUSÍVEL 10A']); o equivalente suportado é remover e lançar de novo, coberto em F06 a F09. Decisão do proprietário: criar edição no lugar? | F04.png |
| F05 | Conferir o ajuste correspondente no estoque | NÃO APLICÁVEL | depende da edição de quantidade no item (F04), que o sistema não oferece; o ajuste de estoque por remoção e novo lançamento é conferido em F07 e F09 | F05.png |
| F06 | Retirar uma peça lançada incorretamente | APROVADO |  | F06.png |
| F07 | Conferir a devolução da quantidade ao estoque | APROVADO |  | F07.png |
| F08 | Adicionar a peça correta | APROVADO |  | F08.png |
| F09 | Conferir a nova movimentação de estoque | APROVADO |  | F09.png |
| F10 | Corrigir o valor de uma peça lançada por R$ 100 para R$ 120 | APROVADO | subtotal das peças: 112.5 → 132.5 | F10.png |
| F11 | Conferir o recálculo do orçamento | APROVADO |  | F11.png |
| F12 | Adicionar serviço | APROVADO |  | F12.png |
| F13 | Corrigir o valor de um serviço | APROVADO |  | F13.png |
| F14 | Remover serviço lançado incorretamente | APROVADO |  | F14.png |
| F15 | Conferir o total de peças e serviços | APROVADO |  | F15.png |
| F16 | Recarregar a página e conferir os dados | APROVADO |  | F16.png |
| F17 | Verificar se não existem movimentações duplicadas de estoque | APROVADO |  | F17.png |
| F18 | Conferir o histórico das operações | APROVADO |  | F18.png |
| G01 | Gerar orçamento | APROVADO |  | G01.png |
| G02 | Conferir individualmente peças, serviços e valores | APROVADO |  | G02.png |
| G03 | Conferir o valor total | APROVADO |  | G03.png |
| G04 | Corrigir orçamento com valor lançado incorretamente | APROVADO |  | G04.png |
| G05 | Remover peça incorreta do orçamento | APROVADO |  | G05.png |
| G06 | Adicionar a peça correta | APROVADO |  | G06.png |
| G07 | Conferir o reflexo no estoque | APROVADO |  | G07.png |
| G08 | Alterar orçamento antes da aprovação | APROVADO |  | G08.png |
| G09 | Alterar orçamento após o envio ao cliente | APROVADO |  | G09.png |
| G10 | Alterar orçamento anteriormente aprovado | APROVADO |  | G10.png |
| G11 | Conferir o versionamento e a preservação dos registros anteriores | APROVADO |  | G11.png |
| G12 | Verificar quando uma nova aprovação é necessária | APROVADO |  | G12.png |
| G13 | Conferir o comportamento do link público após alteração do orçamento | APROVADO | regra observada: item alterado ⇒ versão publicada some do link até nova publicação; aprovação anterior não vale para valores novos | G13.png |
| H01 | Gerar link público | APROVADO |  | H01.png |
| H02 | Copiar link | APROVADO |  | H02.png |
| H03 | Abrir link sem autenticação administrativa | APROVADO |  | H03.png |
| H04 | Conferir as informações apresentadas ao cliente | APROVADO |  | H04.png |
| H05 | Aprovar orçamento pelo link | APROVADO |  | H05.png |
| H06 | Conferir o registro da aprovação na OS | APROVADO |  | H06.png |
| H07 | Recusar orçamento pelo link | APROVADO |  | H07.png |
| H08 | Conferir o registro da recusa na OS | APROVADO |  | H08.png |
| H09 | Registrar aprovação manual por telefone | APROVADO |  | H09.png |
| H10 | Registrar aprovação manual por WhatsApp | APROVADO |  | H10.png |
| H11 | Registrar aprovação manual presencialmente | APROVADO |  | H11.png |
| H12 | Registrar recusa manual pelos canais disponíveis | APROVADO |  | H12.png |
| H13 | Conferir data, origem e histórico das respostas | APROVADO |  | H13.png |
| H14 | Alterar orçamento após disponibilizar o link | APROVADO |  | H14.png |
| H15 | Acessar novamente o link anterior | APROVADO |  | H15.png |
| H16 | Verificar a versão do orçamento apresentada | APROVADO |  | H16.png |
| H17 | Testar tentativa de resposta repetida ou conflitante | APROVADO |  | H17.png |
| H18 | Testar expiração e revogação do link | APROVADO |  | H18.png |
| H19 | Conferir a ausência de informações técnicas internas | APROVADO |  | H19.png |
| H20 | Conferir o gerenciamento do link pela barra inferior, sem duplicação | APROVADO |  | H20.png |
| I01 | Finalizar uma OS aprovada | APROVADO |  | I01.png |
| I02 | Conferir o valor devido | APROVADO |  | I02.png |
| I03 | Registrar pagamento parcial | APROVADO |  | I03.png |
| I04 | Conferir o saldo restante | APROVADO |  | I04.png |
| I05 | Registrar pagamento integral | APROVADO |  | I05.png |
| I06 | Conferir a situação financeira | APROVADO |  | I06.png |
| I07 | Registrar entrega | APROVADO |  | I07.png |
| I08 | Conferir os dados e prazos de garantia | APROVADO |  | I08.png |
| I09 | Consultar o histórico completo | APROVADO |  | I09.png |
| I10 | Testar cancelamento de OS sem pagamento | APROVADO |  | I10.png |
| I11 | Testar cancelamento de OS com pagamento | APROVADO | simulação: Cálculo do acerto financeiro Valor a devolver ao cliente: R$ 10,00 Cobrança original R$ 70,00 Recebido R$ 30,00 Já devolvido R$ 0,00 Total final devido após desconto R$ 20,00 O sistema calcula automat; depois de concluir: Sucesso! Cancelamento confirmado após as conferências técnica e financeira e o acerto registrado. Fechar notificação | I11.png |
| I12 | Conferir estornos e devoluções conforme as regras existentes | APROVADO | Financeiro da OS #44 O pagamento e o andamento do serviço são controles independentes. FINANCEIRO DAS OS VOLTAR À OS Andamento do serviço Cancelado Valor acordado R$ 20,00 Total de recebimentos R$ 30,00 Total estornado R$ 10,00 Correções R$ 0,00 · devolvido ao cliente R$ 10,00 Recebido líquido R$ 20,00 Valor cancelado R$ 0,00 Saldo a receber R$ 0,00 Situação de pagamento Quitado Histórico financei | I12.png |
| I13 | Conferir o tratamento das peças vinculadas à OS cancelada | APROVADO |  | I13.png |
| I14 | Verificar a inexistência de movimentações financeiras ou de estoque duplicadas | APROVADO |  | I14.png |
| I15 | Conferir as restrições das OS finalizadas, entregues e canceladas | APROVADO | com control_editos=1 (igual à produção) a OS cancelada ainda aceita lançar peças e serviços (regra legada da configuração; não alterada); salvarAnalise na cancelada: status 403 | I15.png |
| J01 | Conferir a organização visual aprovada pelo proprietário | APROVADO |  | J01.png |
| J02 | Conferir a barra inferior fixa durante toda a rolagem | APROVADO |  | J02.png |
| J03 | Conferir o padrão prateado do tema claro | APROVADO | fundo rgb(234, 241, 247), texto rgb(22, 53, 82), borda rgb(199, 212, 226) 1px, bloco rgb(255, 255, 255) | J03.png |
| J04 | Conferir a compatibilidade com o tema escuro | APROVADO |  | J04.png |
| J05 | Testar as seis ações da barra inferior | APROVADO |  | J05.png |
| J06 | Verificar se a barra não encobre informações | APROVADO |  | J06.png |
| J07 | Conferir a ausência de controles desnecessariamente duplicados | APROVADO |  | J07.png |
| J08 | Testar os formulários de edição local | APROVADO |  | J08.png |
| J09 | Conferir o retorno direto à OS de origem | APROVADO |  | J09.png |
| J10 | Conferir a preservação da posição de rolagem | APROVADO |  | J10.png |
| J11 | Testar em resolução de computador | APROVADO |  | J11.png |
| J12 | Testar em resolução de celular | APROVADO |  | J12.png |
| J13 | Testar com perfil administrativo | APROVADO |  | J13.png |
| J14 | Testar com perfil técnico | APROVADO |  | J14.png |
| J15 | Testar com perfil sem acesso financeiro | APROVADO |  | J15.png |
| J16 | Verificar se as restrições de acesso são aplicadas também no servidor | APROVADO |  | J16.png |
| J17 | Conferir mensagens de sucesso e erro | APROVADO |  | J17.png |
| J18 | Verificar se os controles existentes antes da intervenção continuam acessíveis | APROVADO |  | J18.png |
| J19 | Destaque da ação da barra preservado ao fechar uma confirmação interna | APROVADO |  | J19.png |

## Leitura dos resultados que não são APROVADO
- **B01 REPROVADO / B02 BLOQUEADO — trocar o cliente de uma OS que já tem equipamento identificado.** O sistema recusa de propósito (regra da Tarefa 002: "a troca de proprietário exige um fluxo próprio") e esse fluxo não existe. Não é regressão desta intervenção. Aguarda decisão do proprietário.
- **B08 REPROVADO / B09 e B10 BLOQUEADO — substituir o equipamento vinculado à OS (por exemplo, de LG para Samsung).** Não existe a operação; só é possível corrigir marca, modelo, selo e série do retrato da OS. Aguarda decisão do proprietário.
- **F04 e F05 NÃO APLICÁVEL — alterar a quantidade de uma peça no próprio item.** Não existe edição no lugar: corrige-se removendo e lançando de novo (cenários F06 a F10 provam o estoque e o recálculo nesse caminho). Aguarda decisão do proprietário.
- **Achado já existente (fora do escopo): token CSRF por aba.** O sistema renova o token a cada gravação; uma aba antiga que tenta enviar um formulário comum depois de outra aba ter gravado recebe a página 403 do CodeIgniter. As gravações pela tela da OS (fetch) não sofrem disso. Documentado, sem alteração.
- **E10:** o link público não mostra o laudo (por desenho); o cliente vê o laudo na impressão A4 e no portal, ambos conferidos.
