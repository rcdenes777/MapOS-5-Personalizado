# Visualização da OS — refinamento definitivo

Referência obrigatória: `docs/trifase/catalogo-tecnico/prototipo-os-trifase.html` (branch `docs/catalogo-tecnico-equipamentos-placas`, commit `de009a60a367bc80ff57d2d04a007550caf539a4`, SHA-256 do arquivo `c0b927d1…cd64e`). A implementação não reinterpreta a disposição: cabeçalho, sete blocos na ordem do protótipo e barra de ações fixa.

## Estrutura (`application/views/trifase/os.php`)
| Peça | Arquivo |
| --- | --- |
| Cabeçalho (número, cliente, entrada, situação) | `os.php` |
| 1. Identificação (principais, complementares recolhidas, editar/histórico/nova OS) | `equipamento.php`, helper `trifaseOsReferenciaCampos()` |
| 2. Recepção (selo, série, IMEI só quando aplicável, acessórios, estado, defeito, fotografias) | `os-recepcao.php`, `os-fotos.php` |
| 3. Situação e prazos (+ contato, garantia, retorno, cancelamento) | `os-situacao.php` |
| 4. Análise técnica: Laudo — Público e Observações — Internas, cada campo com seu trecho (`pilotoanaliselaudo`, `pilotoanaliseobservacoes`) | `analise.php`, `analise-campo.php`, `Os::salvarAnalise()` |
| 5. Peças e serviços | `os.php`, `itens.php` |
| 6. Orçamento e resposta do cliente | `os-orcamento-bloco.php`, `orcamento-resumo.php` (painel) |
| 7. Link público | `os-link-bloco.php`, `os-link-painel.php` (painel) |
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
