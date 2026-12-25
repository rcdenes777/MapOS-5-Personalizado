# Visualização da OS — inventário de controles (antes da reorganização)

Base: `v5-trifase` em `bc1f3d33`, tela piloto `trifase/os.php` (produção, `TRIFASE_UI_PILOTO_ENABLED`). Referência visual obrigatória: `prototipo-os-trifase.html` (Sol, commit `de009a60`). A tela clássica (`os/visualizar.php`, `?apresentacao=classica` e piloto desligado) não faz parte desta intervenção.

| # | Controle existente | Condição | Destino na nova tela |
| --- | --- | --- | --- |
| 1 | Voltar às ordens de serviço | sempre | Cabeçalho |
| 2 | Imprimir OS (A4) | sempre | Cabeçalho |
| 3 | Número, cliente, entrada, status (pill), pill "Entregue", pill "Cancelamento solicitado" | sempre | Cabeçalho |
| 4 | Resposta do cliente ao orçamento (aprovado/recusado, data, aviso de versão alterada) | resposta registrada | Bloco 6 |
| 5 | Previsão de entrega, técnico responsável | sempre | Bloco 3 |
| 6 | Atualizar andamento (atendimento técnico ou financeiro), conclusão técnica registrada, "Registrar conclusão real" | `eOs` + módulos | Bloco 3 (janela) |
| 7 | Dados do atendimento: cliente (link), contato, garantia concedida/até, prazo da OS de origem | sempre | Cabeçalho e Bloco 3 |
| 8 | Cancelamento da OS: situação e "Pedido e histórico" / "Continuar cancelamento" | tabela de cancelamentos | Bloco 3 |
| 9 | Retorno em garantia: avaliação/histórico ou "Registrar retorno em garantia" | módulo de retorno | Bloco 3 |
| 10 | Identificação do equipamento (marca, modelo, selo, série, IMEI, itens, estado) + retrato técnico (categoria, tipo, linha, revisão, variante, atributos, códigos) | unidade vinculada | Blocos 1 e 2 |
| 11 | Histórico deste equipamento; Nova OS deste equipamento | unidade vinculada; `aOs` | Bloco 1 |
| 12 | Editar identificação (correção da OS) e histórico das correções | `eOs`; correções existentes | Bloco 1 (janela) |
| 13 | Identificar equipamento (formulário compartilhado) | sem unidade; `eOs` | Bloco 1 (no próprio bloco) |
| 14 | Identificação indisponível (alerta; correções preservadas) | estado indisponível | Bloco 1 |
| 15 | Defeito relatado, equipamento, observações internas, laudo técnico + "Editar relato e laudo" (formulário técnico) | `eOs`/edição técnica | Blocos 2 e 4 |
| 16 | Peças da OS e Serviços da OS (lista, subtotal, remover com confirmação, adicionar) | `editar`; valores só com `vLancamento` | Bloco 5 |
| 17 | Fotos, vídeos e documentos (galeria, abrir, baixar, excluir, publicar no link, enviar arquivos) + imagens da OS de origem | `editar_tecnico`; link público | Bloco 2 (fotografias) e janela Anexos |
| 18 | Orçamento: versão/situação, decisão registrada, registrar resposta (WhatsApp, telefone, presencial…), regularização tardia, consultar versões | `vLancamento` + módulo | Bloco 6 e janela Orçamento |
| 19 | Link público: estado, abrir, WhatsApp, gerar, copiar, renovar, revogar (confirmação) | módulo público + `eOs` | Bloco 7 e janela Link público |
| 20 | Entrega: registrar, comprovante, corrigir, histórico de entregas | módulo de entrega | Janela Entrega |
| 21 | Anotações internas (adicionar, listar, excluir) e histórico de status | sempre; `editar_tecnico` | Janela Histórico |
| 22 | Custos internos do reparo | estoque + `vCustoInterno` | Bloco 5 |
| 23 | Financeiro da OS (pagamentos, saldo, controles) | `vLancamento` + módulo | Bloco 5 (atalho) |
| 24 | Exclusões com confirmação (peça, serviço, anotação, anexo) | `editar`/`editar_tecnico` | Mantidas (formulários e janelas de confirmação) |

Permissões, regras de negócio, endpoints e módulos não mudam. Itens 1–3, 5, 7–9 e 22–23 não aparecem no protótipo; foram alocados no bloco mais próximo do assunto, sem criar bloco novo.
