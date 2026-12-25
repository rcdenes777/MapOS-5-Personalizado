# Decisão do proprietário: cliente ou equipamento identificado incorretamente

Data: 25/12/2026. Origem: homologação da interface da OS (commit `53c3f431`).

**Regra de negócio.** Quando o cliente ou o equipamento de uma OS foi identificado de forma incorreta, **a OS é cancelada com a devida justificativa e uma nova OS é aberta corretamente**. Não existe, e não será criado, fluxo para trocar o cliente de uma OS que já identifica um equipamento, nem para substituir o equipamento vinculado.

Consequências para o sistema e para os testes:
- Editar OS recusa a troca de cliente de uma OS com equipamento identificado e a mensagem diz o caminho: *"Esta OS já identifica um equipamento do cliente atual. Para corrigir o cliente, cancele esta OS com a justificativa e abra uma nova OS com o cliente correto."*
- Para o equipamento, "Editar identificação" continua corrigindo apenas os dados desta OS (marca, modelo, selo, série, IMEI, acessórios, estado), com histórico; a correção de **qual** equipamento é feita cancelando e abrindo outra OS.
- A OS cancelada permanece no histórico como foi registrada (cliente, equipamento, peças devolvidas ao estoque, financeiro acertado); a nova OS nasce limpa.
- No roteiro de homologação (`ROTEIRO-HOMOLOGACAO-FUNCIONAL.md`) os cenários B01, B02, B08, B09 e B10 verificam esta regra de ponta a ponta (cancelar com justificativa e abrir nova OS). **Não são funcionalidades pendentes.**
