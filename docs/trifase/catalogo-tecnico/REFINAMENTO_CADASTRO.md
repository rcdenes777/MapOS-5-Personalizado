# Cadastro de equipamentos e placas: refinamento funcional (Tarefa 002)

Refinamento autorizado pelo proprietário em 24/12/2026, depois da análise dos protótipos e das capturas. Ele reaproveita a arquitetura de atributos dinâmicos e de códigos múltiplos já implementada; só muda a organização, a obrigatoriedade e dois pontos de dados (valores múltiplos e observações). Nada foi implantado em produção.

## Nomenclatura
"Catálogo técnico" passou a **Cadastro de equipamentos e placas**; "Nova referência técnica" passou a **Novo equipamento ou placa** (menu, título, lista, botões, breadcrumb, ficha e mensagens). Tabelas, classes e rotas internas não foram renomeadas.

## Formulário em quatro blocos (ordem do raciocínio na bancada)
1. **Identificação básica:** Tipo de equipamento (obrigatório), Marca (obrigatória), Linha / Família.
2. **Códigos de identificação:** Part Number (P/N), Código PCB / Chassi, Código do modelo da placa e **+ Adicionar outro código** (cada linha extra tem classificação e código; "Não sei classificar" guarda código de natureza desconhecida). Nenhum é obrigatório; vários do mesmo tipo são permitidos; o texto original é preservado e a pesquisa ignora hífen, espaço e caixa. O código do modelo da placa não é o modelo comercial do aparelho completo (este continua disponível como classificação de código adicional).
3. **Características técnicas:** os atributos do tipo escolhido (placa de ar-condicionado: Aplicação, Função da placa, Tecnologia, Tensão, Capacidades (BTU/h) com várias opções, Ciclo) mais a Revisão. Outros tipos mostram só os próprios atributos; nada de climatização aparece fora do ar-condicionado.
4. **Informações complementares** (recolhível): EEPROM e Firmware (quando pertinentes ao tipo) e Observações.

"O que foi recebido" saiu do cadastro geral: o item recebido (placa, celular, outro) é derivado do tipo de equipamento (campo `recebido` do tipo, configurável) e continua existindo nas OS. As telas de OS só têm "Informações técnicas complementares", opcionais.

## Obrigatoriedade
Só **tipo** e **marca**. Nenhum atributo vem obrigatório (a administração continua podendo marcar atributos como obrigatórios no cadastro completo). Pode-se cadastrar sem nenhum código: o registro usa o próprio número interno estável, **não** recebe código inventado e **não** tem chave de identidade. Dois cadastros sem código nunca são considerados duplicados. Eles continuam localizáveis pela marca, linha, tipo e número do cadastro e podem ser completados depois: o primeiro código adicionado passa a ser o principal (campo legado `modelo` e espelho), com as chaves calculadas nesse momento, e é recusado se já existir cadastro equivalente.

Código principal (usado no nome e no campo legado): o primeiro entre P/N, PCB / Chassi e Código do modelo da placa; sem esses, o primeiro código informado.

## Variantes e duplicidades
As proteções continuam. No **Novo equipamento ou placa**, "Diferença desta variante" e "Justificativa da variante" só aparecem quando a guarda é acionada: tanto para o equivalente por grafia (ex.: `P-101` e `P 101`) quanto para o cadastro idêntico. Nesse caso o sistema **não reaproveita em silêncio**: mostra o cadastro existente (link) e a pessoa escolhe abri-lo ou declarar a variante com a justificativa, que cria outro cadastro mesmo com a mesma grafia. Nas telas de OS (identificação, Nova OS, troca em garantia) o reaproveitamento por seleção ou por código idêntico continua como era; o campo de variante fica num bloco recolhido ("É uma variante de um cadastro já existente?") dentro de "Informações técnicas complementares", que abre sozinho quando há conflito. Nunca há fusão automática. Na troca em garantia, que responde com texto simples a erros, a tela anterior é recuperada com o botão Voltar do navegador.

## Valores múltiplos (capacidades)
O atributo de lista ganhou a opção **"admite vários valores"** (`multiplo`). Cada capacidade escolhida é uma linha em `trifase_catalogo_valores`, com `chave_valor` = id da opção: a unicidade `(modelo_id, atributo_id, chave_valor)` impede a mesma capacidade duas vezes, e atributos de valor único mantêm `chave_valor = ''` (um só valor, como antes). Pesquisa e filtro encontram a referência por qualquer capacidade do conjunto; o histórico antes/depois e o retrato da OS guardam "9.000, 12.000"; opções novas podem ser criadas na tela administrativa, e opções desativadas continuam nos cadastros que já as usam. Não é possível alternar valor único/múltiplo de um atributo com valores gravados nem usar valores múltiplos fora de lista. A configuração do atributo e a gravação de valores se **serializam** (trava na linha do atributo, em MySQL): uma gravação montada antes de a configuração mudar é recusada na hora de aplicar, e uma troca administrativa espera a gravação em andamento e então enxerga os valores. Editar rótulo, ordem ou seção de um atributo em uso não toca o modo de valores. Marcar várias capacidades **não comprova compatibilidade** (aviso na tela).

## Tipo de equipamento e item recebido
Trocar o tipo de um cadastro atualiza também o item legado (`tipo`: placa, celular ou outro, vindo do campo `recebido` do tipo) e recalcula as chaves de identidade, sob a mesma transação e trava: um cadastro novo de mesma marca, código e tipo passa a ser reconhecido como o mesmo. Se a troca criaria equivalência com outro cadastro, é **recusada** sem alterar nada. Cadastros antigos sem tipo seguem a mesma regra quando o proprietário os classifica; as OS já gravadas (snapshots) não mudam.

## Busca
Cadastro sem código é localizado pela marca, linha, tipo e pelo **número do cadastro**: `#123` encontra exatamente o cadastro 123; um número puro (`123`) acha o cadastro de mesmo número e também os códigos que o contenham.

## Seções e tipos
Cada atributo pertence à seção `tecnica` ou `complementar`. Sementes (somente na migration, ainda não aplicada em produção): Placa eletrônica Condensadora / Evaporadora / Outros, Ar-condicionado completo, Notebook, Placa-mãe de computador, Fonte ATX, Inversor solar, Inversor de frequência. Os 17 modelos existentes **não** são classificados.

## Banco de dados (aditivo)
`trifase_equipamento_modelos.observacoes`; `trifase_catalogo_vocabulario.recebido`; `trifase_catalogo_atributos.grupo` e `.multiplo`; `trifase_catalogo_valores.chave_valor` (a restrição única passou a incluir `chave_valor`); `trifase_catalogo_codigos.busca` com 480 posições. A migration segue **não aplicada** em produção e foi revisada no lugar.

## Fora do escopo (permanece para a Tarefa 003)
Plataformas eletrônicas, relações entre placas, compatibilidades, modelos comerciais associados, códigos de substituição e fotos técnicas. Também fora: importação em massa, busca por IA, bancada técnica, redesenho estético geral, interface móvel simplificada, anexos, portal do cliente e os refinamentos financeiros das OS 39 e 24 (Tarefa 001.1).

## Limitações conhecidas
- Os atributos pertencem a cada tipo: ao trocar a placa de **Condensadora** para **Evaporadora**, os valores digitados no tipo anterior ficam guardados (nunca apagados) mas não aparecem no novo tipo; voltando ao tipo original, reaparecem.
- Capacidades são caixas de marcar (não pílulas); o seletor de tipo mostra só o nome do tipo (a categoria aparece apenas se dois tipos tiverem o mesmo nome).
- Valores de atributo de texto entram na pesquisa pelos primeiros 255 caracteres normalizados.
