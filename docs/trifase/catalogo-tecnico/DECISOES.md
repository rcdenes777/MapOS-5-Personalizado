# Catálogo técnico — registro de decisões (Tarefa 002)

Histórico em ordem cronológica. Nada aqui é apagado: uma decisão posterior só acrescenta ou substitui, e a substituição é indicada.

## 24/12/2026 — plano aprovado

Base: `95bc6df` (produção e `v5-trifase`), branch `feat/tarefa-002-catalogo-tecnico`.

1. **Modelo comercial:** código comercial tipado nesta etapa; entidade e N:N na Tarefa 003.
2. **Estado e fonte dos códigos:** opcionais, sem inferir; desconhecido nunca vira "verificado".
3. **Permissões:** reaproveitar `vOs`/`eOs`. Técnicos autorizados cadastram referências; importação em massa (Tarefa 004) só para administradores.
4. **Os 17 modelos existentes:** só uma proposta de classificação, para aprovação; nenhum é alterado, excluído, fundido ou reclassificado automaticamente. Não bloqueia a conclusão.
5. **Marca:** uma por referência; plataformas compartilhadas na Tarefa 003, sem presumir intercambialidade.

Complementos obrigatórios: identificadores internos estáveis; alerta e bloqueio de duplicidade acidental (inclusive simultânea); variante legítima com diferença explícita e justificativa; nunca fundir automaticamente; PCB e revisão iguais não provam equivalência; firmware e EEPROM detalhados fora da tarefa; pesquisa com ou sem hífen, espaço e caixa, preservando o código original, zeros e sufixos; a normalização nunca define identidade sozinha; histórico (25 vínculos, 20 unidades, 17 modelos, 8 correções) preservado e sem retratos retroativos; código principal e campo legado sincronizados na mesma transação; migration aditiva, com limitações de recuperação documentadas.

## 24/12/2026 — complemento de classificação

O catálogo é geral para assistência técnica eletrônica, não só climatização. Separar categoria, tipo de equipamento, marca, linha, tecnologia, aplicação, função da placa, códigos e revisão. Listas extensíveis sem alterar o código-fonte. Nada específico de climatização é obrigatório para outras categorias. Prioridade de alimentação: placas de ar-condicionado.

## 24/12/2026 — complemento arquitetural (suspende a execução contínua)

Cada tipo de equipamento pode ter atributos técnicos próprios, sem campos irrelevantes para os demais. Estrutura extensível sem nova coluna nem migration por atributo: texto, número, lista, booleano, unidade, obrigatoriedade configurável, ordem, ativação preservando histórico, validação no servidor, pesquisa e filtro. Avaliar a troca de tipo com atributos preenchidos e uma configuração administrativa básica. Fora do escopo: compatibilidade avançada, importação em massa, IA, bancada, portal do cliente, estética, construtor genérico de formulários.

**Efeito:** a autorização de execução contínua fica suspensa até a aprovação de [ARQUITETURA_ATRIBUTOS.md](ARQUITETURA_ATRIBUTOS.md). A substituição da classificação por colunas fixas (tecnologia, aplicação, função da placa) por atributos por tipo depende dessa aprovação.

## 24/12/2026 — arquitetura de atributos aprovada e retomada

Aprovada a arquitetura de [ARQUITETURA_ATRIBUTOS.md](ARQUITETURA_ATRIBUTOS.md), com as decisões D1 a D6 registradas no item 11 daquele documento, e autorizada a execução contínua das seis fases, sem merge nem deploy.

Cuidados de integridade exigidos e como foram atendidos: um valor por atributo e referência (índice único); valores validados no servidor conforme o tipo de dado; opção de lista precisa pertencer ao atributo; atributo de outro tipo recusado; valores de tipos anteriores preservados e fora dos filtros do tipo atual; alterações de definição não modificam retratos de OS; troca de tipo com valores exige confirmação; atributos desativados não perdem dados; números gravados e pesquisados como números.

Proposta de classificação dos 17 modelos existentes: entregue ao proprietário **fora do repositório** (contém dados reais do catálogo). Nada foi aplicado.

## 24/12/2026 — revisão independente e correções

O Sol revisou `b288d0ea` (NÃO CONFERE: 1 bloqueante, 7 importantes, 1 menor). As correções constam no item 11 de [ARQUITETURA_ATRIBUTOS.md](ARQUITETURA_ATRIBUTOS.md) e os limites remanescentes em [IMPLANTACAO_E_RECUPERACAO.md](IMPLANTACAO_E_RECUPERACAO.md). O delta é submetido a nova revisão antes de qualquer aceite.

### Parecer final do Sol sobre `3bf2d553` (24/12/2026): CONFERE COM RESSALVAS

Sem bloqueante nem importante remanescente após quatro rodadas. Ressalvas aceitas, sem mudança de isolamento:
- Disputa de primeira criação da mesma referência por duas OS: pode terminar em aviso limpo de reenvio (REPEATABLE READ), sem resíduo. A barreira em MySQL foi demonstrada no vínculo da OS; a Nova OS e a troca em garantia foram verificadas por leitura do código e, na troca, por teste de unidade (sem baixa de estoque nem resíduo), não por barreira HTTP.
- A troca em garantia usa o mesmo componente de tipo e atributos, mas não foi exercitada de ponta a ponta no navegador.
- Se um retorno ao código anterior for inevitável: manter bloqueadas as escritas de catálogo, identificação, Nova OS e troca; auditar com `php index.php tools catalogoAuditar` antes de reabrir. Preferir corrigir para a frente.
- A busca por atributo de texto considera os primeiros 255 caracteres normalizados (não participa da identidade).
O parecer técnico não é autorização de merge nem de implantação.

## Refinamento funcional de 24/12/2026 (autorizado pelo proprietário)
- Nomenclatura "Cadastro de equipamentos e placas" / "Novo equipamento ou placa"; formulário em quatro blocos; só tipo e marca obrigatórios; cadastro sem código permitido (sem código inventado, sem chave de identidade, nunca duplicado com outro sem código); variante só quando a guarda de duplicidade é acionada; capacidades como atributo de lista com valores múltiplos (uma linha por opção); "O que foi recebido" derivado do tipo (`recebido`) no cadastro geral. Detalhes e limites em [REFINAMENTO_CADASTRO.md](REFINAMENTO_CADASTRO.md). Não antecipa a Tarefa 003.

### Parecer do Sol sobre o refinamento, em `c1956472` (24/12/2026): CONFERE COM RESSALVAS
Sem bloqueante nem importante aberto depois de quatro rodadas. Corrigido nas rodadas: tipo legado e chaves acompanham a troca de tipo; configuração de atributo e gravação de valores serializadas por trava e revalidadas (modo único/múltiplo, tipo de dado, unidade, opções novas, obrigatoriedade e atributo desativado); variante alcançável; reuso explícito no cadastro direto; busca por `#número`; vínculo com cadastro sem código; migration sem identidade para cadastro sem código.
Ressalvas aceitas: valores técnicos pertencem ao tipo de origem (Condensadora→Evaporadora não leva os valores, que ficam guardados); na troca em garantia os erros seguem como texto simples (Voltar do navegador); primeira criação simultânea sob REPEATABLE READ pode exigir reenvio limpo; capacidades são caixas de marcar, não pílulas. Parecer técnico não autoriza merge nem implantação.

## Refinamento da OS (24/12/2026, autorizado pelo proprietário; detalhes em REFINAMENTO_OS.md)
- Abertura da OS em cinco blocos; Categoria e Tipo são os primeiros campos da identificação, com cadastro rápido por quem já administra tipos (`cSistema`), sem migration e sem mexer na tela "Tipos e atributos".
- O bloco "Equipamento e serviço" foi substituído por "Análise técnica" (laudo público e observações internas). `os.observacoes` passa a ser **interno**: removido de portal, e-mail, impressões ao cliente e API do cliente, no servidor. Dados e colunas preservados.
- Edição do cadastro geral pela OS reaproveita as operações e proteções do cadastro geral numa transação única, com motivo e histórico; os retratos das OS anteriores não mudam.
- IMEI condicionado ao tipo (`recebido = celular`); nenhum atributo ou dado foi apagado (a "função da placa" só deixa de ser repetida na OS).
- Uma única implementação de identificação para Nova OS, OS existente e troca em garantia; fallback simples sem rotas do catálogo quando o módulo está desligado.
