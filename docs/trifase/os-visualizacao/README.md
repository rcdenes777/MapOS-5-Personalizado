# Visualização da OS — refinamento definitivo

Referência obrigatória: `docs/trifase/catalogo-tecnico/prototipo-os-trifase.html` (branch `docs/catalogo-tecnico-equipamentos-placas`, commit `de009a60a367bc80ff57d2d04a007550caf539a4`, SHA-256 do arquivo `c0b927d1…cd64e`). A implementação não reinterpreta a disposição: cabeçalho, blocos na ordem do protótipo e barra de ações fixa. **Depois da homologação do proprietário, o bloco 7 (Link público) foi eliminado**: o link é gerenciado só pelo painel da ação "Link público" da barra.

## Estrutura (`application/views/trifase/os.php`)
| Peça | Arquivo |
| --- | --- |
| Cabeçalho (número, cliente, entrada, situação) | `os.php` |
| 1. Identificação (principais, complementares recolhidas, editar/histórico/nova OS) | `equipamento.php`, helper `trifaseOsReferenciaCampos()` |
| 2. Recepção (selo, série, IMEI só quando aplicável, acessórios, estado, defeito, fotografias; **Editar recepção** local) | `os-recepcao.php`, `os-recepcao-dados.php`, `os-fotos.php`, `Os::salvarRecepcao()` |
| 3. Situação e prazos (+ contato, garantia, retorno, cancelamento) | `os-situacao.php` |
| 4. Análise técnica: Laudo — Público e Observações — Internas, cada campo com seu trecho (`pilotoanaliselaudo`, `pilotoanaliseobservacoes`) | `analise.php`, `analise-campo.php`, `Os::salvarAnalise()` |
| 5. Peças e serviços | `os.php`, `itens.php` |
| 6. Orçamento e resposta do cliente | `os-orcamento-bloco.php`, `orcamento-resumo.php` (painel) |
| Link público (painel da barra, sem bloco) | `os-link-painel.php` |
| Barra fixa (seis ações) | `os-barra.php`, CSS `.os-ref-barra` |
| Painéis (Anexos, Orçamento, Link público, Entrega, Histórico, Andamento, Identificação) | `os-janelas.php` |
| Comportamento (formulários locais, foto, rolagem) | `assets/js/modules/trifase/os-referencia.js` |

## Decisões
- Painéis do protótipo = `<dialog>` nativo, com o conteúdo, formulários e endpoints que já existiam. Nada foi reconstruído.
- Cinco "adicionar" abrem no próprio bloco, sem deslocar a página. As gravações são as mesmas (anexar, adicionarProduto, adicionarServico) mais `os/salvarAnalise` (um campo por vez: `laudo` ou `observacoes`, com `eOs`, texto tratado por `osTextoParaGravar` e, com o financeiro ligado, pelo mesmo caminho transacional e com histórico de `salvarTecnico`).
- Laudo é público; observações são internas e nunca saem para o cliente (impressões, portal, e-mail, API e WhatsApp, decisão da Tarefa 002).
- Campos inaplicáveis não aparecem: atributos de outro tipo nunca; IMEI só em celular ou quando já informado.
- A barra tem sempre as seis ações; indisponível por permissão ou módulo fica desativada, com o motivo.
- Escopo: somente a tela piloto da OS. Outras páginas não mudaram.

Inventário dos controles existentes: `INVENTARIO.md`.

## Identificação efetiva
A identificação mostrada é a da OS com as correções aplicadas (marca e modelo/código efetivos). O retrato da entrada continua guardado: se uma correção mudou marca ou código, os códigos do retrato aparecem com o sufixo "(na entrada)" e a marca original em "Marca na entrada". A descrição escrita na OS aparece em "Descrição registrada na OS" quando difere do nome da identificação.

## Correções da homologação (24-25/12/2026)
1. **Atualizar a identificação técnica da OS** (só desta OS, em atendimento, por ação explícita): o bloco 1 compara o retrato gravado na OS com o cadastro atual e oferece "Atualizar identificação técnica desta OS". O retrato anterior vai para `trifase_cadastros_eventos` (`tipo=ref_os`) e o resumo para o histórico da OS. OS finalizadas, entregues, faturadas ou canceladas nunca são alteradas.
2. **Retorno à OS de origem:** a ficha do cadastro técnico aberta pela OS leva `?os=N`, mostra "Voltar à OS de origem" e "Salvar e voltar à OS de origem" (botão com `formaction`, porque o módulo de formulário desabilita o botão ao enviar); a posição de rolagem volta por até 30 minutos.
3. **Editar recepção** no bloco 2 (selo, série, IMEI quando aplicável, acessórios, estado e defeito), no padrão da análise técnica; a identificação passa pela correção versionada com histórico.
4. **Orçamento:** o painel abre com a resposta do cliente à vista, avisa quando falta permissão e leva a "Gerar orçamento" quando não há versão.
5. **Fotografias:** o erro do servidor (tipo, tamanho, megapixels) agora aparece na tela mesmo vindo do seletor escondido.
6. **Link público:** sem bloco 7; tudo no painel da barra.
9. **Barra:** fundo `surface-subtle`, borda `border`, texto `text` (tokens do tema; mudam sozinhos no escuro), ação aberta destacada.

## Edição simultânea e edição de itens (25/12/2026)
- **P-1 — Editar OS não sobrescreve mais o que outra pessoa mudou.** O formulário leva a impressão (hash) de cada campo exatamente como o mostrou (situação, datas, garantia, técnico, cliente, termo de garantia e os quatro textos). No servidor, sob a trava da OS, o que a pessoa **não tocou** não é regravado (fica o valor do momento); o que ela **mudou** e que outra pessoa já tinha mudado é **recusado no campo**, com aviso, sem gravar nada. Nenhuma regra de negócio mudou: transições de situação, garantia, cancelamento, faturamento e cliente continuam validadas como antes. As gravações locais (laudo, observações, recepção) conferem a base e gravam sob a mesma trava.
- **Alterar quantidade e valor no próprio item.** Cada peça e serviço do bloco 5 tem o botão **Alterar** (formulário local, no padrão do bloco 4).
  - *Peça:* o estoque muda **só pela diferença** de quantidade, em um único movimento ligado à linha da OS (devolução se diminuir, baixa se aumentar); estoque insuficiente recusa a alteração inteira. Mudar só o valor não mexe no estoque.
  - *Valor:* só quem vê valores edita o valor; o técnico sem acesso financeiro altera a quantidade e o valor se mantém (e um valor enviado por fora é recusado).
  - *Descontos:* o desconto do item acompanha o novo valor e a alteração é recusada se ele deixar de caber; o desconto geral da OS cai porque o total mudou (como em adicionar e remover); desconto negociado do orçamento continua bloqueando alterações de itens.
  - *Orçamento e aprovação:* a prévia recalcula pelos itens atuais, a versão publicada sai do link e a aprovação anterior não vale para os valores novos (precisa de nova versão), como já era ao adicionar ou remover.
  - *Histórico:* cada alteração registra uma anotação na OS com antes e depois. Alteração sobre um item que outra pessoa já mudou é recusada.
  - *Bloqueios:* OS cancelada, faturada ou finalizada com cobrança continuam sem aceitar alteração de itens.
- **Cliente ou equipamento incorreto:** cancelar a OS com justificativa e abrir outra (`DECISAO-IDENTIFICACAO-INCORRETA.md`); a recusa explica o caminho no próprio campo (o autocomplete deixou de apagar a mensagem do servidor).


## Entrega
Implantada em produção em 25/12/2026 (commit `ac297f12`). Registro da janela, verificações, backup e rollback: [`../ENTREGA-OS-VISUALIZACAO.md`](../ENTREGA-OS-VISUALIZACAO.md).
