# Roteiro de homologação funcional da OS (ponta a ponta)

Documento permanente do projeto, independente do agente executor e da tarefa em andamento. É **gerado** a partir dos próprios cenários
automatizados (`tests/homologacao/`), então o roteiro e o teste nunca divergem. Não substitui os testes unitários e de integração.

## Como usar

1. Suba o laboratório (aplicação completa, MySQL de teste, usuários `admin`, `restrito`, `leitura`): `tests/homologacao/executar.sh`.
2. A suíte executa pelo **navegador**, confere a tela, recarrega a página e confere a persistência e os efeitos nos módulos relacionados.
3. O resultado de cada cenário é gravado em `resultados.json` e resumido no relatório da rodada (`docs/trifase/homologacao/`).

## Método por operação

1. Estado anterior. 2. Execução pelo navegador. 3. Resultado na interface. 4. Persistência após salvar e recarregar.
5. Efeitos nos módulos relacionados. 6. Histórico e auditoria, quando houver.
Sucesso do servidor ou clique no botão **não** aprovam um cenário: vale o resultado efetivo da operação.

## Classificação

**APROVADO** · **REPROVADO** · **BLOQUEADO** (não foi possível executar) · **NÃO EXECUTADO** · **NÃO APLICÁVEL** (com justificativa).
Cenário bloqueado ou não executado **nunca** conta como aprovado.

## Grupo A — Abertura da ordem de serviço

### A01 — Cadastrar novo cliente

- **Pré-condições:** Laboratório limpo; perfil administrador.
- **Procedimento:** Clientes > Novo cliente; preencher nome, e-mail e celular; cadastrar.
- **Resultado esperado:** Cliente criado, listado e gravado no banco com os dados informados.

### A02 — Pesquisar e selecionar cliente existente

- **Pré-condições:** Cliente do A01.
- **Procedimento:** Nova OS: pesquisar o cliente pelo nome no campo Cliente e escolher.
- **Resultado esperado:** O cliente escolhido fica selecionado (id correto no formulário).

### A03 — Cadastrar novo equipamento (pela abertura da OS)

- **Pré-condições:** Formulário do A02 aberto.
- **Procedimento:** Escolher categoria Climatização e tipo Condensadora; "Novo equipamento ou placa"; marca Samsung, linha WindFree, P/N DB92-05593L.
- **Resultado esperado:** Campos aceitos; o equipamento será cadastrado ao criar a OS.

### A04 — Pesquisar e selecionar equipamento existente

- **Pré-condições:** Modelo LG já cadastrado no cadastro de equipamentos.
- **Procedimento:** Nova OS: escolher o cliente; "Equipamento ou placa já cadastrado"; pesquisar LG e escolher; criar a OS.
- **Resultado esperado:** OS criada vinculada ao cadastro existente (sem criar outro modelo).

### A05 — Preencher os dados de recepção

- **Pré-condições:** Formulário do A03.
- **Procedimento:** Informar selo, série, acessórios, estado na entrada e defeito relatado.
- **Resultado esperado:** Campos aceitos, na ordem da recepção.

### A06 — Abrir a OS

- **Pré-condições:** Formulário preenchido (A03 e A05).
- **Procedimento:** Selecionar o técnico responsável e clicar em Criar OS.
- **Resultado esperado:** OS criada, com número, e a tela da OS é aberta.

### A07 — Visualizar a OS recém-criada

- **Pré-condições:** OS do A06.
- **Procedimento:** Abrir a OS pela listagem e pelo endereço.
- **Resultado esperado:** Cabeçalho (número, cliente, entrada, situação) e os seis blocos na ordem aprovada; barra fixa com seis ações.

### A08 — Conferir todos os dados registrados

- **Pré-condições:** OS do A06.
- **Procedimento:** Conferir na tela e no banco: cliente, equipamento, recepção, defeito, laudo e observação.
- **Resultado esperado:** Tudo o que foi informado está gravado e exibido; observação interna só no painel.

## Grupo B — Correções de cliente e equipamento

### B01 — Alterar o cliente vinculado à OS

- **Pré-condições:** OS do A06 (cliente A); cliente B cadastrado.
- **Procedimento:** Editar OS: trocar o cliente no campo Cliente e salvar.
- **Resultado esperado:** A OS passa a pertencer ao cliente B e a alteração é gravada.

### B02 — Conferir se o cliente correto aparece na OS

- **Pré-condições:** B01 concluído.
- **Procedimento:** Abrir a OS e recarregar.
- **Resultado esperado:** Cabeçalho mostra o cliente B e não mais o cliente A.

### B03 — Complementar informações técnicas do equipamento (abrir o cadastro técnico a partir da OS)

- **Pré-condições:** OS do A06.
- **Procedimento:** Na OS, bloco 1: Cadastro técnico do equipamento.
- **Resultado esperado:** Abre a ficha do equipamento com o contexto da OS de origem e o botão Voltar à OS de origem.

### B04 — Informar tensão anteriormente desconhecida

- **Pré-condições:** Ficha aberta pela OS (B03).
- **Procedimento:** Escolher Tensão 220 V, informar o motivo, confirmar e salvar.
- **Resultado esperado:** Valor gravado no cadastro; a ficha continua com o contexto da OS; o histórico do cadastro registra a alteração.

### B05 — Informar tecnologia anteriormente desconhecida

- **Pré-condições:** B04 concluído.
- **Procedimento:** Escolher Tecnologia Inverter, informar o motivo e salvar.
- **Resultado esperado:** Valor gravado no cadastro.

### B06 — Salvar o cadastro e retornar diretamente à OS de origem

- **Pré-condições:** OS aberta e rolada até o fim; ficha aberta pela OS.
- **Procedimento:** Alterar as observações do cadastro e usar "Salvar e voltar à OS de origem".
- **Resultado esperado:** Volta direto à OS (sem passar pela listagem), na mesma posição de rolagem.

### B07 — Aplicar as informações complementadas à OS atual, pela opção explícita

- **Pré-condições:** OS em atendimento (Aberto); cadastro com tensão e tecnologia novas.
- **Procedimento:** Na OS, bloco 1: conferir as diferenças e usar "Atualizar identificação técnica desta OS".
- **Resultado esperado:** A OS passa a mostrar Inverter e 220 V; a diferença some; o registro anterior e a alteração ficam no histórico; só esta OS muda.

### B08 — Substituir completamente o equipamento vinculado (de uma placa LG para uma Samsung)

- **Pré-condições:** OS vinculada ao cadastro LG (A04).
- **Procedimento:** Na OS, bloco 1: procurar a operação de trocar o equipamento; usar a que existir (Editar identificação).
- **Resultado esperado:** O vínculo passa para o cadastro Samsung, com códigos, marca, modelo e atributos do novo equipamento.

### B09 — Conferir códigos, marca, modelo e atributos do novo equipamento

- **Pré-condições:** B08.
- **Procedimento:** Conferir o bloco 1 da OS depois da troca.
- **Resultado esperado:** Dados do equipamento novo, sem sobras do anterior.

### B10 — Verificar se não permaneceram atributos do equipamento anterior

- **Pré-condições:** B08.
- **Procedimento:** Conferir o bloco 1 e as informações complementares.
- **Resultado esperado:** Nenhum atributo do equipamento anterior.

### B11 — Verificar se outras OS vinculadas ao cadastro anterior permaneceram preservadas

- **Pré-condições:** Segunda OS com o mesmo cadastro Samsung (apoio) e a OS LG.
- **Procedimento:** Depois das alterações de cadastro e da atualização da OS A, conferir a segunda OS.
- **Resultado esperado:** A segunda OS mantém exatamente o retrato técnico da entrada.

### B12 — Conferir o registro das alterações no histórico

- **Pré-condições:** B04 a B07.
- **Procedimento:** Abrir o histórico da OS e o histórico do cadastro.
- **Resultado esperado:** Atualização da OS no histórico da OS; alterações técnicas no histórico do cadastro, com motivo.

## Grupo C — Recepção do equipamento

### C01 — Adicionar selo de garantia

- **Pré-condições:** OS sem selo (aberta com equipamento cadastrado).
- **Procedimento:** Bloco 2: Editar recepção; informar o selo; salvar.
- **Resultado esperado:** O selo aparece no bloco, persiste ao recarregar e fica no banco; fica no histórico das correções.

### C02 — Corrigir selo de garantia

- **Pré-condições:** C01.
- **Procedimento:** Editar recepção; trocar o selo, informando o motivo; salvar.
- **Resultado esperado:** Selo novo exibido e gravado; o anterior fica no histórico com o motivo.

### C03 — Adicionar número de série

- **Pré-condições:** OS sem série.
- **Procedimento:** Editar recepção; informar a série; salvar.
- **Resultado esperado:** Série exibida e gravada.

### C04 — Corrigir número de série

- **Pré-condições:** C03.
- **Procedimento:** Editar recepção; trocar a série; salvar.
- **Resultado esperado:** Série nova exibida e gravada; a anterior no histórico.

### C05 — Adicionar acessórios recebidos

- **Pré-condições:** OS sem acessórios.
- **Procedimento:** Editar recepção; informar acessórios; salvar.
- **Resultado esperado:** Acessórios exibidos (com quebras de linha) e gravados.

### C06 — Alterar acessórios recebidos

- **Pré-condições:** C05.
- **Procedimento:** Editar recepção; alterar a lista; salvar.
- **Resultado esperado:** Nova lista exibida e gravada.

### C07 — Informar estado do equipamento na entrada

- **Pré-condições:** OS sem estado.
- **Procedimento:** Editar recepção; informar o estado; salvar.
- **Resultado esperado:** Estado exibido e gravado.

### C08 — Complementar o defeito relatado pelo cliente

- **Pré-condições:** OS com defeito inicial.
- **Procedimento:** Editar recepção; acrescentar ao defeito; salvar.
- **Resultado esperado:** Defeito completo exibido no bloco e gravado na OS.

### C09 — Salvar e recarregar a página

- **Pré-condições:** C01 a C08.
- **Procedimento:** Recarregar a OS (F5) depois das edições.
- **Resultado esperado:** A tela volta idêntica, sem perder dados.

### C10 — Conferir a persistência de todos os campos

- **Pré-condições:** C01 a C08.
- **Procedimento:** Conferir no banco e na tela cada campo da recepção.
- **Resultado esperado:** Todos os valores esperados presentes.

### C11 — Cancelar uma edição e verificar se os dados originais foram preservados

- **Pré-condições:** OS do C10.
- **Procedimento:** Editar recepção; alterar campos; Cancelar; reabrir.
- **Resultado esperado:** Nada é gravado; o formulário reaberto mostra os dados originais.

## Grupo D — Fotografias e anexos

### D01 — Adicionar uma fotografia da recepção

- **Pré-condições:** OS aberta; sem fotografias.
- **Procedimento:** Bloco 2: + Adicionar fotografia; escolher um JPG.
- **Resultado esperado:** Miniatura no bloco, aviso de sucesso, registro no banco.

### D02 — Adicionar várias fotografias

- **Pré-condições:** D01.
- **Procedimento:** Escolher três imagens de uma vez.
- **Resultado esperado:** Todas aparecem e ficam gravadas.

### D03 — Testar os formatos de imagem oficialmente suportados

- **Pré-condições:** Formatos aceitos pelo sistema: JPG, JPEG, PNG, GIF (e vídeo MP4/WebM, PDF, DOCX, CDR, TXT como anexos).
- **Procedimento:** Enviar um arquivo de cada formato de imagem: JPG, PNG, GIF.
- **Resultado esperado:** Os três são aceitos e exibidos.

### D04 — Visualizar as fotografias adicionadas

- **Pré-condições:** D01 a D03.
- **Procedimento:** Clicar numa miniatura.
- **Resultado esperado:** Abre a imagem ampliada (galeria) sem sair da OS.

### D05 — Recarregar a página e conferir a persistência

- **Pré-condições:** D01 a D03.
- **Procedimento:** Recarregar a OS.
- **Resultado esperado:** As mesmas fotografias continuam.

### D06 — Remover uma fotografia lançada incorretamente

- **Pré-condições:** Perfil com permissão de edição.
- **Procedimento:** Barra: Anexos; excluir uma imagem e confirmar.
- **Resultado esperado:** A foto some da tela, do banco e deixa de ser servida.

### D07 — Testar arquivo incompatível

- **Pré-condições:** OS aberta.
- **Procedimento:** Enviar um executável (.exe) pelo botão de fotografia.
- **Resultado esperado:** Recusado, com aviso claro na tela; nada é gravado.

### D08 — Testar arquivo acima do limite permitido

- **Pré-condições:** Limite do PHP e do sistema: 200 MB por arquivo.
- **Procedimento:** Enviar um arquivo de 201 MB.
- **Resultado esperado:** Recusado com aviso claro na tela; nada é gravado.

### D09 — Verificar se as mensagens de erro são claras

- **Pré-condições:** D07 e D08.
- **Procedimento:** Ler as mensagens mostradas.
- **Resultado esperado:** Dizem qual arquivo falhou e por quê, em português.

### D10 — Conferir o acesso aos anexos pela barra inferior fixa

- **Pré-condições:** OS com anexos.
- **Procedimento:** Barra: Anexos.
- **Resultado esperado:** Abre a janela com a galeria e o envio de arquivos.

## Grupo E — Situação e análise técnica

### E01 — Alterar a situação da OS

- **Pré-condições:** OS aberta.
- **Procedimento:** Bloco 3: Atualizar andamento; escolher Em Andamento; confirmar; salvar.
- **Resultado esperado:** Situação nova no cabeçalho, no bloco 3 e no banco; persiste ao recarregar.

### E02 — Alterar a previsão de entrega

- **Pré-condições:** OS aberta.
- **Procedimento:** Editar OS: mudar a Previsão de entrega; salvar.
- **Resultado esperado:** Nova data no bloco 3 e no banco.

### E03 — Adicionar laudo técnico

- **Pré-condições:** OS sem laudo.
- **Procedimento:** Bloco 4: Adicionar laudo técnico; digitar; salvar.
- **Resultado esperado:** Laudo exibido (marcado Público) e gravado.

### E04 — Editar laudo técnico

- **Pré-condições:** E03.
- **Procedimento:** Editar laudo técnico; alterar; salvar.
- **Resultado esperado:** Texto novo exibido e gravado; o antigo substituído.

### E05 — Adicionar observação técnica interna

- **Pré-condições:** OS sem observação.
- **Procedimento:** Bloco 4: Adicionar observação técnica; digitar; salvar.
- **Resultado esperado:** Observação exibida (marcada Interna) e gravada.

### E06 — Editar observação técnica interna

- **Pré-condições:** E05.
- **Procedimento:** Editar observação técnica; alterar; salvar.
- **Resultado esperado:** Texto novo exibido e gravado.

### E07 — Cancelar uma edição

- **Pré-condições:** E03 a E06.
- **Procedimento:** Abrir a edição do laudo, digitar outro texto e Cancelar.
- **Resultado esperado:** Nada é gravado; ao reabrir, o texto original volta.

### E08 — Conferir a persistência após recarregar

- **Pré-condições:** E03 a E06.
- **Procedimento:** Recarregar e conferir laudo e observação.
- **Resultado esperado:** Os dois textos continuam.

### E09 — Verificar se os formulários abrem nos respectivos blocos

- **Pré-condições:** OS aberta.
- **Procedimento:** Abrir cada botão local e medir a posição do formulário.
- **Resultado esperado:** Cada formulário aparece dentro do próprio bloco, sem levar a página para o início ou o fim.

### E10 — Verificar se o laudo público é apresentado corretamente ao cliente

- **Pré-condições:** E03/E04; link público gerado.
- **Procedimento:** Abrir o link público sem login; abrir a impressão A4.
- **Resultado esperado:** O laudo aparece ao cliente.

### E11 — Verificar se as observações internas não são expostas ao cliente

- **Pré-condições:** E05/E06; link público.
- **Procedimento:** Procurar a observação em: link público, A4, térmica e respostas do servidor sem login.
- **Resultado esperado:** Nenhuma ocorrência fora do painel autenticado.

## Grupo F — Peças, serviços e estoque

### F01 — Adicionar peça à OS

- **Pré-condições:** Estoque: Capacitor 2200uF = 50.
- **Procedimento:** Bloco 5: Adicionar peça; Capacitor 2200uF, quantidade 2; Adicionar.
- **Resultado esperado:** Peça na lista, subtotal, estoque baixado de 50 para 48.

### F02 — Conferir a movimentação correspondente no estoque

- **Pré-condições:** F01.
- **Procedimento:** Conferir saldo do produto e o histórico de movimentações.
- **Resultado esperado:** Saldo 48 e um evento de saída da OS no histórico.

### F03 — Adicionar uma segunda peça

- **Pré-condições:** Fusível 10A = 30.
- **Procedimento:** Adicionar Fusível 10A, quantidade 3.
- **Resultado esperado:** Duas peças na lista; Fusível baixa para 27.

### F04 — Alterar a quantidade de uma peça

- **Pré-condições:** F03.
- **Procedimento:** Procurar, na lista de peças, um controle para editar a quantidade.
- **Resultado esperado:** A quantidade é alterada no próprio item.

### F05 — Conferir o ajuste correspondente no estoque

- **Pré-condições:** F04.
- **Procedimento:** Conferir o saldo depois da alteração de quantidade.
- **Resultado esperado:** Estoque ajustado pela diferença.

### F06 — Retirar uma peça lançada incorretamente

- **Pré-condições:** F03.
- **Procedimento:** Remover o Fusível 10A e confirmar.
- **Resultado esperado:** Peça sai da lista e do banco; o estoque volta a 30.

### F07 — Conferir a devolução da quantidade ao estoque

- **Pré-condições:** F06.
- **Procedimento:** Conferir saldo e movimentações do Fusível.
- **Resultado esperado:** Saldo 30; movimentos de saída e de devolução.

### F08 — Adicionar a peça correta

- **Pré-condições:** F06.
- **Procedimento:** Adicionar Resistor 10k, quantidade 5.
- **Resultado esperado:** Peça na lista; Resistor baixa de 100 para 95.

### F09 — Conferir a nova movimentação de estoque

- **Pré-condições:** F08.
- **Procedimento:** Conferir o evento do Resistor.
- **Resultado esperado:** Um evento de saída 100→95.

### F10 — Corrigir o valor de uma peça lançada por R$ 100 para R$ 120

- **Pré-condições:** OS aberta.
- **Procedimento:** Lançar peça a R$ 100; corrigir: remover e lançar de novo a R$ 120 (não há edição no lugar).
- **Resultado esperado:** Subtotal passa de R$ 100 para R$ 120 e o estoque fica coerente.

### F11 — Conferir o recálculo do orçamento

- **Pré-condições:** F10.
- **Procedimento:** Abrir a página de orçamento e conferir o total.
- **Resultado esperado:** O total do orçamento reflete os itens atuais.

### F12 — Adicionar serviço

- **Pré-condições:** Serviço "Troca de capacitor" R$ 80.
- **Procedimento:** Bloco 5: Adicionar serviço; Troca de capacitor; quantidade 1.
- **Resultado esperado:** Serviço listado e subtotal dos serviços R$ 80,00.

### F13 — Corrigir o valor de um serviço

- **Pré-condições:** F12.
- **Procedimento:** Remover o serviço e lançar de novo com valor R$ 95 (não há edição no lugar).
- **Resultado esperado:** O serviço fica com o valor corrigido.

### F14 — Remover serviço lançado incorretamente

- **Pré-condições:** F13.
- **Procedimento:** Remover o serviço.
- **Resultado esperado:** Serviço sai da lista e do banco.

### F15 — Conferir o total de peças e serviços

- **Pré-condições:** F01 a F14.
- **Procedimento:** Comparar subtotais da tela com a soma dos itens no banco.
- **Resultado esperado:** Iguais.

### F16 — Recarregar a página e conferir os dados

- **Pré-condições:** F15.
- **Procedimento:** Recarregar.
- **Resultado esperado:** Mesmos itens e subtotais.

### F17 — Verificar se não existem movimentações duplicadas de estoque

- **Pré-condições:** F01 a F16.
- **Procedimento:** Conferir saldos e eventos de cada produto.
- **Resultado esperado:** Saldo = inicial − saídas + devoluções, sem eventos repetidos.

### F18 — Conferir o histórico das operações

- **Pré-condições:** F01 a F16.
- **Procedimento:** Abrir "Consultar custos internos do reparo".
- **Resultado esperado:** Lista as peças, serviços e os custos registrados.

## Grupo G — Orçamento

### G01 — Gerar orçamento

- **Pré-condições:** OS com peças e serviço lançados (uma peça com valor errado, R$ 100).
- **Procedimento:** Lançar itens; abrir a página de orçamento da OS.
- **Resultado esperado:** A prévia lista todos os itens atuais, com valores.

### G02 — Conferir individualmente peças, serviços e valores

- **Pré-condições:** G01.
- **Procedimento:** Comparar cada linha da prévia com os itens da OS.
- **Resultado esperado:** Mesmos itens, quantidades e valores.

### G03 — Conferir o valor total

- **Pré-condições:** G01.
- **Procedimento:** Ler o total da prévia.
- **Resultado esperado:** Total = soma dos subtotais (R$ 10 + R$ 80 + R$ 100 = R$ 190).

### G04 — Corrigir orçamento com valor lançado incorretamente

- **Pré-condições:** G03 (Fusível a R$ 100 por engano; o certo é R$ 10).
- **Procedimento:** Remover o Fusível e lançar de novo a R$ 10.
- **Resultado esperado:** A prévia passa a R$ 100 no total.

### G05 — Remover peça incorreta do orçamento

- **Pré-condições:** G04.
- **Procedimento:** Lançar o Resistor 10k por engano e remover.
- **Resultado esperado:** A peça some da prévia e do banco.

### G06 — Adicionar a peça correta

- **Pré-condições:** G05.
- **Procedimento:** Lançar o Resistor 10k, quantidade 4.
- **Resultado esperado:** Peça correta na prévia; total R$ 102,00 (4 × R$ 0,50 + R$ 100).

### G07 — Conferir o reflexo no estoque

- **Pré-condições:** G01 a G06.
- **Procedimento:** Conferir saldo e movimentos dos produtos usados.
- **Resultado esperado:** Saldos coerentes com o que está na OS; sem eventos duplicados.

### G08 — Alterar orçamento antes da aprovação

- **Pré-condições:** Versão 1 publicada, sem resposta.
- **Procedimento:** Publicar v1; alterar um item; publicar a nova versão.
- **Resultado esperado:** Nova versão (v2); a v1 permanece registrada.

### G09 — Alterar orçamento após o envio ao cliente

- **Pré-condições:** Versão 2 publicada e link público ativo.
- **Procedimento:** Abrir o link; alterar um item da OS; abrir o link de novo.
- **Resultado esperado:** Depois da alteração o link deixa de mostrar o orçamento antigo (regra existente: versão indisponível); o endereço do link não muda.

### G10 — Alterar orçamento anteriormente aprovado

- **Pré-condições:** Nova versão (v3) aprovada pelo cliente no link.
- **Procedimento:** Publicar v3; o cliente aprova; alterar um item.
- **Resultado esperado:** A aprovação continua registrada na v3, mas a OS avisa que é de versão alterada; não vale para os valores novos.

### G11 — Conferir o versionamento e a preservação dos registros anteriores

- **Pré-condições:** G08 a G10.
- **Procedimento:** Conferir as versões e as respostas no banco.
- **Resultado esperado:** v1, v2 e v3 preservadas; a decisão da v3 mantida.

### G12 — Verificar quando uma nova aprovação é necessária

- **Pré-condições:** G10.
- **Procedimento:** Publicar a v4 depois da alteração; conferir a resposta exibida.
- **Resultado esperado:** A v4 aguarda resposta; a aprovação da v3 não é aplicada a ela.

### G13 — Conferir o comportamento do link público após alteração do orçamento

- **Pré-condições:** G09, G10 e G12.
- **Procedimento:** Resumir o que o cliente vê em cada situação.
- **Resultado esperado:** Regra documentada: o link mantém o mesmo endereço; mostra o orçamento só enquanto a versão publicada confere com os itens da OS.

## Grupo H — Link público e resposta do cliente

### H01 — Gerar link público

- **Pré-condições:** OS com orçamento publicado.
- **Procedimento:** Barra: Link público; Gerar link público.
- **Resultado esperado:** Link ativo, com endereço, válido por prazo definido.

### H02 — Copiar link

- **Pré-condições:** H01.
- **Procedimento:** Painel do link: Copiar link.
- **Resultado esperado:** Aviso "Link copiado." (ou seleção para copiar à mão se o navegador bloquear).

### H03 — Abrir link sem autenticação administrativa

- **Pré-condições:** H01.
- **Procedimento:** Abrir o endereço num navegador sem login.
- **Resultado esperado:** Página pública abre (200) sem pedir login.

### H04 — Conferir as informações apresentadas ao cliente

- **Pré-condições:** H03.
- **Procedimento:** Ler a página pública.
- **Resultado esperado:** Mostra número, andamento, entrada, previsão, equipamento e orçamento publicado.

### H05 — Aprovar orçamento pelo link

- **Pré-condições:** H01 (versão 1 aguardando).
- **Procedimento:** No link: nome, "Aprovou", confirmar.
- **Resultado esperado:** Resposta registrada; a página mostra Aprovado.

### H06 — Conferir o registro da aprovação na OS

- **Pré-condições:** H05.
- **Procedimento:** Abrir a OS.
- **Resultado esperado:** Bloco 6: "Aprovado pelo cliente em <data>"; situação Aprovado.

### H07 — Recusar orçamento pelo link

- **Pré-condições:** OS com orçamento publicado e link.
- **Procedimento:** No link: "Recusou".
- **Resultado esperado:** Recusa registrada.

### H08 — Conferir o registro da recusa na OS

- **Pré-condições:** H07.
- **Procedimento:** Abrir a OS.
- **Resultado esperado:** Bloco 6: "Recusado pelo cliente".

### H09 — Registrar aprovação manual por telefone

- **Pré-condições:** OS com orçamento publicado (sem resposta).
- **Procedimento:** Bloco 6: Registrar aprovação ou recusa; Aprovou, Telefone; confirmar.
- **Resultado esperado:** Registrado com canal telefone.

### H10 — Registrar aprovação manual por WhatsApp

- **Pré-condições:** Outra OS com orçamento.
- **Procedimento:** Idem, canal WhatsApp.
- **Resultado esperado:** Registrado com canal whatsapp.

### H11 — Registrar aprovação manual presencialmente

- **Pré-condições:** Outra OS com orçamento.
- **Procedimento:** Idem, canal Presencial.
- **Resultado esperado:** Registrado com canal presencial.

### H12 — Registrar recusa manual pelos canais disponíveis

- **Pré-condições:** Três OS com orçamento.
- **Procedimento:** Recusa por telefone, WhatsApp e presencial, uma em cada OS.
- **Resultado esperado:** Três recusas, cada uma com seu canal.

### H13 — Conferir data, origem e histórico das respostas

- **Pré-condições:** H05 a H12.
- **Procedimento:** Abrir "Consultar orçamento e versões" de uma OS com resposta manual.
- **Resultado esperado:** Data informada, canal, quem registrou e observação visíveis.

### H14 — Alterar orçamento após disponibilizar o link

- **Pré-condições:** OS H1 (versão 1 aprovada, link ativo).
- **Procedimento:** Lançar um item novo na OS.
- **Resultado esperado:** A versão antiga deixa de aparecer no link.

### H15 — Acessar novamente o link anterior

- **Pré-condições:** H14.
- **Procedimento:** Abrir o mesmo endereço.
- **Resultado esperado:** Continua abrindo (mesmo link) e mostra só o andamento até nova publicação.

### H16 — Verificar a versão do orçamento apresentada

- **Pré-condições:** H14.
- **Procedimento:** Publicar a nova versão; abrir o link.
- **Resultado esperado:** O link mostra a versão 2, com os itens novos, e pede nova resposta.

### H17 — Testar tentativa de resposta repetida ou conflitante

- **Pré-condições:** H05: v1 da OS H1 já aprovada; OS H2 já recusada.
- **Procedimento:** Reenviar a resposta pelo mesmo link com outra decisão (POST direto).
- **Resultado esperado:** Recusada; nada é regravado.

### H18 — Testar expiração e revogação do link

- **Pré-condições:** Link ativo.
- **Procedimento:** Revogar pelo painel; expirar outro por data.
- **Resultado esperado:** Link revogado e link expirado deixam de abrir.

### H19 — Conferir a ausência de informações técnicas internas

- **Pré-condições:** Link ativo de uma OS com observação interna, laudo, técnico e telefone do cliente.
- **Procedimento:** Procurar no HTML público.
- **Resultado esperado:** Nenhuma observação interna, técnico, telefone ou e-mail do cliente.

### H20 — Conferir o gerenciamento do link pela barra inferior, sem duplicação

- **Pré-condições:** OS com link.
- **Procedimento:** Procurar controles do link fora do painel.
- **Resultado esperado:** Só existe o painel da barra: nenhum bloco 7 nem segundo botão de gerar.

## Grupo I — Financeiro, finalização e entrega

### I01 — Finalizar uma OS aprovada

- **Pré-condições:** OS com orçamento aprovado (apoio).
- **Procedimento:** Bloco 3: Atualizar andamento; Finalizado; confirmar.
- **Resultado esperado:** Situação Finalizado; conclusão técnica registrada hoje; garantia a partir dela.

### I02 — Conferir o valor devido

- **Pré-condições:** I01.
- **Procedimento:** Financeiro da OS: Registrar cobrança com vencimento; conferir o valor acordado.
- **Resultado esperado:** Valor acordado = peças + serviços (R$ 70,00); saldo R$ 70,00; pendente.

### I03 — Registrar pagamento parcial

- **Pré-condições:** I02.
- **Procedimento:** Registrar recebimento de R$ 30 em Pix.
- **Resultado esperado:** Recebido R$ 30; situação Parcialmente pago.

### I04 — Conferir o saldo restante

- **Pré-condições:** I03.
- **Procedimento:** Ler o saldo.
- **Resultado esperado:** Saldo R$ 40,00.

### I05 — Registrar pagamento integral

- **Pré-condições:** I04.
- **Procedimento:** Registrar o saldo de R$ 40 em Dinheiro.
- **Resultado esperado:** Saldo zero; Quitado.

### I06 — Conferir a situação financeira

- **Pré-condições:** I05.
- **Procedimento:** Abrir o histórico financeiro e a lista de OS.
- **Resultado esperado:** Dois recebimentos listados; situação Quitado; andamento do serviço independente.

### I07 — Registrar entrega

- **Pré-condições:** OS finalizada e quitada.
- **Procedimento:** Barra: Entrega; preencher e confirmar.
- **Resultado esperado:** Entrega registrada; pill Entregue no cabeçalho; comprovante disponível.

### I08 — Conferir os dados e prazos de garantia

- **Pré-condições:** I07.
- **Procedimento:** Ler o bloco 3 e o banco.
- **Resultado esperado:** Garantia de 90 dias contada da conclusão técnica.

### I09 — Consultar o histórico completo

- **Pré-condições:** I01 a I07.
- **Procedimento:** Histórico da OS e do financeiro.
- **Resultado esperado:** Mudanças de situação, recebimentos e entrega registrados.

### I10 — Testar cancelamento de OS sem pagamento

- **Pré-condições:** OS com peças e serviço, sem cobrança nem pagamento.
- **Procedimento:** Solicitar o cancelamento; devolver as peças; retirar o serviço; conferência técnica; acerto financeiro sem valor devido; confirmar.
- **Resultado esperado:** OS cancelada; peças devolvidas ao estoque; nenhum lançamento financeiro.

### I11 — Testar cancelamento de OS com pagamento

- **Pré-condições:** OS com cobrança de R$ 70 e recebimento de R$ 30.
- **Procedimento:** Mesmo fluxo; valor devido pelo trabalho R$ 20; confirmar o acerto.
- **Resultado esperado:** Acerto calculado conforme a regra (recebido R$ 30, devido R$ 20 ⇒ R$ 10 a devolver) e OS cancelada.

### I12 — Conferir estornos e devoluções conforme as regras existentes

- **Pré-condições:** I11.
- **Procedimento:** Abrir o financeiro da OS cancelada com pagamento.
- **Resultado esperado:** Os recebimentos, a devolução/estorno e o valor cancelado aparecem de forma coerente (recebido − devolvido = devido).

### I13 — Conferir o tratamento das peças vinculadas à OS cancelada

- **Pré-condições:** I10 e I11.
- **Procedimento:** Conferir estoque e itens da OS cancelada.
- **Resultado esperado:** Peças voltaram ao estoque; a OS guarda os itens para histórico.

### I14 — Verificar a inexistência de movimentações financeiras ou de estoque duplicadas

- **Pré-condições:** I01 a I13.
- **Procedimento:** Conferir a cadeia de saldos do estoque e os eventos financeiros.
- **Resultado esperado:** Cadeia íntegra e nenhum evento repetido.

### I15 — Conferir as restrições das OS finalizadas, entregues e canceladas

- **Pré-condições:** OS entregue (I07) e OS cancelada (I10).
- **Procedimento:** Abrir as duas OS e procurar os controles de edição.
- **Resultado esperado:** Entregue/faturada: itens travados, textos técnicos editáveis. Cancelada: nada editável, e o servidor recusa.

## Grupo J — Interface, navegação e permissões

### J01 — Conferir a organização visual aprovada pelo proprietário

- **Pré-condições:** OS aberta.
- **Procedimento:** Abrir a OS.
- **Resultado esperado:** Cabeçalho (número, cliente, entrada, situação), seis blocos na ordem aprovada e barra fixa com seis ações.

### J02 — Conferir a barra inferior fixa durante toda a rolagem

- **Pré-condições:** OS comprida.
- **Procedimento:** Rolar do topo ao fim em computador e celular.
- **Resultado esperado:** A barra fica colada na base da janela em todas as posições.

### J03 — Conferir o padrão prateado do tema claro

- **Pré-condições:** Tema claro.
- **Procedimento:** Medir a cor da barra e comparar com as superfícies do sistema.
- **Resultado esperado:** Fundo cinza-claro do tema (mesma superfície secundária do sistema), borda superior discreta, texto na cor do tema; sem o roxo/azul-escuro anterior.

### J04 — Conferir a compatibilidade com o tema escuro

- **Pré-condições:** Tema escuro.
- **Procedimento:** Alternar o tema; medir barra e página.
- **Resultado esperado:** Barra e página inteira mudam para o escuro, com contraste mínimo 4,5:1.

### J05 — Testar as seis ações da barra inferior

- **Pré-condições:** OS com módulos ligados.
- **Procedimento:** Clicar em cada ação.
- **Resultado esperado:** Editar OS abre a edição; as outras cinco abrem o painel correspondente e destacam a ação selecionada.

### J06 — Verificar se a barra não encobre informações

- **Pré-condições:** OS comprida.
- **Procedimento:** Rolar até o fim em computador e celular.
- **Resultado esperado:** O último bloco termina acima da barra.

### J07 — Conferir a ausência de controles desnecessariamente duplicados

- **Pré-condições:** OS aberta.
- **Procedimento:** Procurar ids repetidos e controles repetidos.
- **Resultado esperado:** Nenhum id duplicado; um só controle para gerar o link.

### J08 — Testar os formulários de edição local

- **Pré-condições:** OS aberta.
- **Procedimento:** Abrir e cancelar cada formulário local.
- **Resultado esperado:** Abrem no bloco e cancelam sem gravar (coberto em C11 e E07/E09).

### J09 — Conferir o retorno direto à OS de origem

- **Pré-condições:** Ficha aberta pela OS.
- **Procedimento:** Voltar à OS de origem pelo botão da ficha.
- **Resultado esperado:** Volta à OS (não à listagem).

### J10 — Conferir a preservação da posição de rolagem

- **Pré-condições:** OS comprida.
- **Procedimento:** Salvar a análise e a recepção; ir e voltar do cadastro.
- **Resultado esperado:** A posição da página não muda.

### J11 — Testar em resolução de computador

- **Pré-condições:** 1280 × 900.
- **Procedimento:** Abrir a OS.
- **Resultado esperado:** Sem rolagem horizontal; seis blocos.

### J12 — Testar em resolução de celular

- **Pré-condições:** 390 × 844.
- **Procedimento:** Abrir a OS.
- **Resultado esperado:** Sem rolagem horizontal; barra com seis ações legíveis e alvos de pelo menos 44 px de altura.

### J13 — Testar com perfil administrativo

- **Pré-condições:** Perfil admin (todas as permissões da produção).
- **Procedimento:** Abrir a OS.
- **Resultado esperado:** Todos os controles disponíveis.

### J14 — Testar com perfil técnico

- **Pré-condições:** Perfil "restrito": vOs, eOs, aOs, vCliente (sem financeiro).
- **Procedimento:** Entrar como técnico e abrir a OS.
- **Resultado esperado:** Edita recepção, análise, anexos e itens; não vê valores; ações financeiras desativadas.

### J15 — Testar com perfil sem acesso financeiro

- **Pré-condições:** Perfil sem vLancamento.
- **Procedimento:** Procurar valores, financeiro e orçamento.
- **Resultado esperado:** Sem R$, sem links de financeiro/custos; a mensagem do bloco 6 explica.

### J16 — Verificar se as restrições de acesso são aplicadas também no servidor

- **Pré-condições:** Perfil de leitura (só vOs) e perfil técnico.
- **Procedimento:** Enviar POST direto das ações de gravação.
- **Resultado esperado:** Todas recusadas (403/redirecionamento) e nada gravado.

### J17 — Conferir mensagens de sucesso e erro

- **Pré-condições:** OS aberta.
- **Procedimento:** Provocar um sucesso (salvar laudo) e um erro (arquivo inválido).
- **Resultado esperado:** Aviso claro em português nos dois casos.

### J18 — Verificar se os controles existentes antes da intervenção continuam acessíveis

- **Pré-condições:** OS entregue com tudo.
- **Procedimento:** Conferir cada controle do inventário.
- **Resultado esperado:** Todos os 24 itens do inventário (docs/trifase/os-visualizacao/INVENTARIO.md) estão acessíveis.

