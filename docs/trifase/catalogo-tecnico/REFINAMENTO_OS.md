# Refinamento da integração com a Ordem de Serviço (24/12/2026)

Escopo: somente a abertura e a identificação na OS. O cadastro geral e a tela administrativa "Tipos e atributos" não mudaram de desenho.
Branch: `feat/tarefa-002-os-identificacao` (a partir de `v5-trifase` em `9270e0e1`). Sem migration. Sem merge nem implantação até nova autorização.

## Abertura da OS: cinco blocos, nesta ordem
1. **Cliente e responsável** — busca e cadastro rápido de cliente, técnico responsável (inalterados).
2. **Identificação do equipamento** — Categoria → Tipo de equipamento → como identificar → "Informações técnicas do equipamento".
3. **Recepção do equipamento** — selo de garantia, número de série, IMEI (só onde existe), itens recebidos, estado na entrada, defeito relatado pelo cliente.
4. **Situação e prazos** — status, datas, garantia em dias, termo de garantia (regras inalteradas).
5. **Análise técnica** — "Laudo técnico — público" e "Observações técnicas — internas", ambos opcionais.

### Identificação
- **Categoria** e **Tipo de equipamento** são campos pesquisáveis (mesmo padrão do cliente). O tipo só lista os da categoria escolhida; a pesquisa ignora acento, caixa e hífen. Trocar a categoria ou o tipo revalida a escolha: um equipamento escolhido que não combina mais é desfeito, com aviso; cadastros antigos sem tipo continuam alcançáveis nas buscas filtradas da OS.
- **"+ Adicionar categoria" / "+ Adicionar tipo de equipamento"** no fim da lista, só para quem tem `cSistema` (a mesma permissão da tela "Tipos e atributos"). Janela própria (formulário fora do `<form>` da OS: nada do que foi digitado se perde), só o nome; o tipo nasce ligado à categoria escolhida e pode ser marcado como "tem IMEI". O item criado já fica selecionado. Nome repetido é recusado (a regra de duplicidade do administrador). Atributos ficam para a tela administrativa.
- **Como identificar** (uma escolha): *Equipamento ou placa já cadastrado* (padrão), *Novo equipamento ou placa*, *Aparelho já atendido deste cliente* (unidade física) e, na Nova OS, *Identificar depois*.
  - *Cadastrado*: pesquisa filtrada por categoria/tipo em marca, linha/família, P/N, código PCB/chassi, código do modelo da placa, códigos adicionais e número do cadastro (`#id`). Ao escolher, nada é redigitado (marca, código, tipo e atributos vêm do cadastro).
  - *Novo*: usa a categoria e o tipo já escolhidos; só tipo e marca obrigatórios; código opcional; variante só aparece a pedido ou no conflito de duplicidade.
- **Informações técnicas do equipamento** (recolhível): fechado mostra a linha-resumo (categoria · tipo · marca · linha · códigos · revisão); aberto, na ordem: contexto (categoria e tipo), marca, aplicação, linha/família, códigos (P/N, PCB/Chassi, código do modelo da placa, adicionais), demais características do tipo, revisão, EEPROM/firmware, observações técnicas do cadastro. "Função da placa" não é repetida nas placas Condensadora/Evaporadora (o tipo já diz); o valor continua no cadastro.
- **Editar cadastro** (dentro do bloco, só `eOs`): janela com o aviso "Esta alteração será aplicada ao cadastro geral do equipamento e ficará disponível nos demais atendimentos vinculados.", motivo e confirmação obrigatórios. Uma única transação reaproveita as operações do cadastro geral (identificação, códigos, atributos), a guarda de duplicidade, a versão otimista e o histórico; qualquer recusa desfaz tudo. Campo de código vazio nunca remove código. Não altera a unidade física, outros dados do cliente, nem os retratos das OS anteriores.
- Removidos da tela normal: "O que foi recebido", marca repetida, "Código principal ou modelo" isolado, segundo seletor de tipo e justificativa de variante permanente. As colunas e os dados antigos continuam (relatórios, impressões, garantias, integrações).

### Recepção
Selo e série pertencem à unidade física. **IMEI** só aparece quando o tipo escolhido é de aparelho recebido como celular (`recebido = celular`, ou o tipo criado na hora com "tem IMEI"); não aparece em placa de ar-condicionado, fonte ATX etc. "Defeito" passou a **"Defeito relatado pelo cliente"**: somente o que o cliente disse na entrega.

### Análise técnica e anotações internas
- **Laudo técnico — público** (`os.laudoTecnico`): pode aparecer ao cliente.
- **Observações técnicas — internas** (`os.observacoes`): nunca saem para o cliente. A coluna e os dados foram preservados; só a regra mudou. Antes, o campo "Observações" era impresso na impressão do cliente, no e-mail, no portal e na API do cliente.
- Garantia **no servidor**, não só na tela: `osSemCamposInternos()` retira o campo da linha antes de ela chegar a qualquer resposta ao cliente (portal `Mine`, `Conecte_model`, API `/client/os`, e-mail, impressões A4 e térmica do cliente). As views do cliente também deixaram de ter o campo (defesa em profundidade). A mensagem de **WhatsApp** (botão da OS e API) montada a partir do modelo `notifica_whats` também não leva o campo: o marcador `{OBS_OS}` de modelos já gravados continua aceito, mas é sempre substituído por vazio, e deixou de ser oferecido na ajuda de configuração (use `{LAUDO_OS}` para texto público). O e-mail da API também recebe a linha sem o campo. O link público e o orçamento público já selecionavam colunas fixas, sem o campo (conferido por teste). A impressão técnica interna (para quem não vê valores) continua com as anotações.
- Portal: a observação que o cliente digita ao abrir uma OS agora vai para a assistência; o campo foi renomeado "Observações para a assistência" e avisa que só a assistência vê.

## Uma implementação para todas as telas
`trifase/identificacao-equipamento.php` + `trifase/equipamento-tecnico.php` + módulo `trifase/identificacao.js` servem a Nova OS, a identificação de uma OS existente e a troca em garantia. Com `TRIFASE_CADASTROS_ENABLED` desligada, `trifase/identificacao-simples.php` oferece só os campos universais (marca, código opcional, tipo do item, linha, revisão, variante em conflito) e nenhuma rota do catálogo é chamada. No servidor, o vínculo e a troca aceitam os mesmos campos (`Trifase_equipamento_model::CAMPOS_REFERENCIA`), conferem se o tipo pertence à categoria e distinguem a origem (`cadastrado`, `novo`, `simples`).

## Garantias de consistência
- Respostas assíncronas fora de ordem: cada escolha, limpeza, troca de modo (cadastrado/unidade/novo) e reabertura da janela de edição abre uma nova "geração"; só a resposta da geração vigente e do painel ainda ativo altera a tela, o id enviado ou o formulário de edição; o retorno do POST da janela de edição também é conferido. Enquanto um cadastro escolhido ainda carrega, o envio da OS é bloqueado com aviso. A ficha de consulta é única e serve a "cadastrado" e a "aparelho já atendido": o módulo guarda de quem é a ficha exibida e as já carregadas; ao voltar a um modo, reexibe a ficha da seleção daquele modo (ou descarta a seleção que não tem como ser reexibida), de modo que id enviado, ficha e classificação nunca são de itens diferentes; uma escolha em trânsito ao trocar de modo é descartada.
- Link antigo `?equipamento_id=`: a unidade e o cadastro vêm da página e só são limpos quando o cliente muda de verdade; também voltam preenchidos após erro de servidor.
- Edição pela OS: um **recibo raiz** único por identificador de operação (registro de tipo `operacao_os`, fora do histórico do cadastro) guarda a impressão de cadastro, autor, versão, motivo e conteúdo. O mesmo identificador só pode ser reenviado idêntico (confirma sem repetir); qualquer divergência, com a versão atual ou antiga, é recusada com "Identificador já utilizado com outros dados" antes da validação de versão, como nas demais mutações do cadastro.
- Módulo de cadastros desligado: a mesma tela oferece "Informar o equipamento" (campos universais), "Aparelho já atendido" e "Identificar depois", sem chamar rotas do catálogo.

## Rotas novas (`Trifase_cadastros`)
`categorias`, `tiposDaCategoria`, `informacoes/{id}` (vOs); `informacoesParaEdicao/{id}`, `editarPelaOs/{id}` (vOs + eOs); `categoriaRapida`, `tipoRapido` (vOs + cSistema). Todas em `permissions_map.php`, com teste de aderência.

## Provas (laboratório sintético, dados fictícios)
- PHPUnit 2572, PHPStan limpo, JS 234, escape e script inline sem novidades.
- MySQL real 24/24 em duas rodadas (incluídos C13: criação rápida simultânea de categoria e tipo; C14: edição simultânea pela OS).
- Navegador: identificação na OS 158, cadastros antigos 9, cadastro geral (regressão) 148, troca em garantia 9, matriz de flag 16 (desligada, ligada, falha de histórico), anotações internas (portal real, impressões, WhatsApp por teste de unidade) 11. Mutação confirmada: sem a checagem de geração e com a limpeza de unidade na inicialização, as provas de corrida e do link antigo falham.
- Capturas (claro, escuro, 1280 e 390 px) em `testes/tarefa-002/evidencias/`: 01 abertura completa; 02 categoria; 03 tipo; 04 placa selecionada (recolhido); 05 informações expandidas; 06 editar cadastro; 07 categoria rápida; 08 tipo rápido; 09 equipamento novo; 10 recepção; 11 situação e prazos; 12 recepção com IMEI; 13 outra categoria (fonte ATX).

## Ressalvas
- Quem não tem `cSistema` não vê "+ Adicionar"; escolhe só o que já existe.
- O resumo e o painel de consulta mostram o cadastro **atual**; o retrato da época continua na OS (visualização da OS).
- A edição pela OS não remove códigos (remoção continua na ficha do cadastro).
- A observação digitada pelo cliente no portal não é mais exibida a ele depois de enviada.
