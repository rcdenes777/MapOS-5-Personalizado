# Cadastro de equipamentos e placas: implantação, conferência e recuperação

O refinamento de 24/12/2026 (nomenclatura, quatro blocos, códigos opcionais, capacidades múltiplas) está em [REFINAMENTO_CADASTRO.md](REFINAMENTO_CADASTRO.md).

Migration `20261225010000_trifase_catalogo_tecnico` (aditiva). Sem nova variável de ambiente: o catálogo usa a flag que já existe, `TRIFASE_CADASTROS_ENABLED`.

## Antes de implantar
1. Backup novo e verificado, conforme o procedimento de janela do projeto.
2. `TRIFASE_CADASTROS_ENABLED` decide se o módulo aparece. Com a flag desligada, as rotas respondem 404 e o item "Cadastro de equipamentos e placas" do menu **não aparece**. Ligar a flag é configuração (expõe também o histórico de cadastros) e é decisão do proprietário, separada da migration.
3. Reconferir que a migration `20261225010000` **ainda não existe** em nenhum ambiente que se queira preservar: ela foi revisada durante a tarefa e só foi aplicada em laboratórios descartáveis.

## O que a migration faz
- `trifase_equipamento_modelos`: acrescenta `revisao`, `variante`, `linha`, `observacoes`, `tipo_id` (todas opcionais) e `chave_identidade` (guarda de duplicidade, única; fica vazia em cadastro sem código).
- `trifase_os_equipamentos`: acrescenta `referencia` (retrato técnico da entrada; fica vazio nas OS antigas).
- Cria `trifase_catalogo_vocabulario` (categorias e tipos), `trifase_catalogo_codigos`, `trifase_catalogo_atributos`, `trifase_catalogo_opcoes` e `trifase_catalogo_valores`, com chaves estrangeiras `RESTRICT` e índices únicos.
- Semeia categorias, tipos e atributos iniciais **opcionais** (placas eletrônicas Condensadora, Evaporadora e Outros, ar-condicionado completo, notebook, placa-mãe, fonte ATX, inversor solar e inversor de frequência; 15 itens de vocabulário, 44 atributos e 104 opções). Nenhum atributo é obrigatório e nenhum valor é criado.
- Copia o campo legado `modelo` como **código principal** de cada referência existente. Não classifica, não funde, não altera nenhum registro existente.
- Repetir a migration é seguro: cadastro sem código (criado depois do refinamento) não recebe identidade nem código principal.
- `down()` recusa de propósito: o catálogo e o histórico são preservados.

## Conferência depois da migration (somente leitura)
```sql
SELECT MAX(version) FROM migrations;                                   -- 20261225010000
SELECT COUNT(*) FROM trifase_equipamento_modelos;                      -- igual ao de antes
SELECT COUNT(*) FROM trifase_catalogo_codigos WHERE tipo='principal';  -- igual ao de modelos
SELECT COUNT(*) FROM trifase_equipamento_modelos WHERE tipo_id IS NOT NULL OR chave_identidade IS NULL; -- 0 logo após a migration (nada classificado, toda referência com guarda). Depois do uso, cadastros criados sem código têm identidade vazia por regra.
SELECT COUNT(*) FROM trifase_catalogo_valores;                         -- 0
SELECT COUNT(*) FROM trifase_os_equipamentos WHERE referencia IS NOT NULL; -- 0
```
Contagens de OS, vínculos, unidades e correções não mudam. Um ensaio em cópia restaurada do backup de 24/12/2026 comparou o conteúdo das tabelas antigas antes e depois (idêntico) e repetiu a migration (sem efeito).

## Voltar ao código anterior: o que acontece
O código anterior **continua funcionando** com o banco migrado, porque só há colunas e tabelas novas. Mas o teste (`testes/tarefa-002/retorno.php`, executado com o código de produção `95bc6df`) mostrou que **não é inofensivo** continuar usando o código antigo depois que as novas funções foram usadas:

| Situação | Efeito |
| --- | --- |
| Código antigo cria uma referência | Fica sem código principal, sem guarda de duplicidade e sem tipo. Ela não é encontrada pela busca por código até ser regravada. |
| Código antigo edita o código de uma referência | O campo legado muda e o código principal fica desatualizado. |
| Código antigo recebe grafia equivalente (ex.: `OLD-2` e `old 2`) | Cria **outra** referência: duplicidade acidental que o código novo teria barrado. |
| OS identificadas pelo código antigo | Ficam sem retrato técnico (`referencia` vazia), como as anteriores à migration. |
| Retrato e histórico das OS já gravadas | Preservados. |

Conferência depois de um período com o código antigo (somente leitura):
```sql
-- referências sem código principal
SELECT m.id, m.modelo FROM trifase_equipamento_modelos m
 WHERE NOT EXISTS (SELECT 1 FROM trifase_catalogo_codigos c WHERE c.modelo_id=m.id AND c.tipo='principal');
-- códigos principais desatualizados
SELECT m.id, m.modelo, c.valor FROM trifase_equipamento_modelos m JOIN trifase_catalogo_codigos c ON c.modelo_id=m.id AND c.tipo='principal' WHERE c.valor <> m.modelo;
-- possíveis duplicidades por grafia (decisão manual, nunca automática)
SELECT marca, REGEXP_REPLACE(UPPER(modelo),'[^A-Z0-9]','') k, COUNT(*) n, GROUP_CONCAT(id) ids FROM trifase_equipamento_modelos GROUP BY marca, k HAVING n > 1;
```
Outro efeito, observado no teste: o código antigo, ao editar uma referência **com revisão ou variante**, recalcula a chave sem esses campos (as colunas permanecem). O código novo, ao receber um pedido cuja chave coincide mas cuja revisão/variante gravadas não conferem, **recusa** com a mensagem "tem a mesma chave, mas outra revisão ou variante" em vez de reatribuir a referência. Isso protege, mas indica que o catálogo precisa de conferência.

Recomendação: **não voltar ao código anterior depois que as novas funções foram usadas**; corrigir para a frente. Se for inevitável:
1. Durante o período com o código anterior, **bloqueie tudo que cria ou edita referências**: o catálogo (cadastro, ficha, códigos), a identificação da OS, a Nova OS e a troca em garantia (as três criam referências).
   Cadastros criados sem código (código vazio) ficam sem código principal e sem identidade **por regra**; o código anterior exige código e não sabe tratá-los, mais um motivo para não voltar a ele depois do uso.
2. Antes de reabrir com o código novo, rode a auditoria somente leitura, que usa o mesmo normalizador do sistema (as consultas SQL acima não conseguem recalcular as chaves): `php index.php tools catalogoAuditar`. Ela lista, por id, referências sem código principal ou com **mais de um** (exige decisão manual: o sistema nunca remove), código principal diferente do campo legado (comparado byte a byte, inclusive a coluna de busca), chave e identidade divergentes ou ausentes, e grupos de referências equivalentes. Sai com código 1 se houver qualquer divergência e **não altera nada**.
3. Corrija cada referência listada salvando de novo a identificação na ficha (com motivo): isso recalcula o código principal e as duas chaves, sem fundir nada. Equivalentes são decisão do proprietário.
4. Repita a auditoria até sair limpa e só então reabra a gravação.

Correção: salvar de novo a identificação da referência na ficha (com motivo) recria o código principal e a guarda. Duplicidades confirmadas exigem decisão do proprietário: o sistema **nunca funde** referências sozinho, e unidades e OS continuam apontando para a referência em que foram gravadas.

## Limitações conhecidas
- A guarda de duplicidade vale para referências criadas ou editadas pelo código novo. Referências existentes antes da migration recebem a guarda na migration, **exceto** se já houvesse duas equivalentes (nesse caso a segunda fica sem guarda e é apenas listada pela consulta acima).
- Códigos têm até **160 caracteres** (o mesmo limite do campo legado `modelo`); nada é cortado antes disso, nem na cópia do código principal nem na normalização de pesquisa. A migration já copia assim, inclusive para referências legadas no limite.
- Valores numéricos aceitam até 14 dígitos inteiros e 6 casas, são exibidos e devolvidos ao formulário com **vírgula** (`0,125`) e aceitam vírgula ou ponto decimal. Entradas no formato brasileiro de milhar (`12.000`, `1.234,5`) são **recusadas** com orientação, para não serem lidas como 12 ou 1,234. `0.125` é aceito (não é milhar).
- **Primeira criação simultânea:** se duas OS cadastram a mesma referência nova no mesmo instante, a que perde a disputa pode receber o aviso "Outra operação cadastrou esta mesma referência neste instante. Salve novamente". Nada é gravado pela tentativa (sem resíduo, sem baixa de estoque na troca em garantia); a Nova OS devolve o formulário com os dados e, na identificação e na troca, a orientação é voltar, conferir e enviar de novo (a troca em garantia responde com texto simples, então use o botão Voltar do navegador). Reenviar reaproveita a referência. Isso decorre do isolamento REPEATABLE READ das transações de OS e já existia, como erro bruto, no código anterior. Verificado em MySQL com barreira.
- **Flag desligada:** com `TRIFASE_CADASTROS_ENABLED` desligada, as telas de OS (identificação, Nova OS e troca em garantia) não mostram tipo nem atributos técnicos e **não chamam a rota de atributos do catálogo**; revisão, linha e variante continuam, e o autocomplete de modelos da OS (rota própria do módulo de equipamentos) segue funcionando. Verificado nas duas posições da flag para a identificação da OS e a Nova OS; a troca em garantia usa o mesmo componente, mas não foi exercitada de ponta a ponta no navegador.
- Trocar o tipo de uma referência **não apaga** valores: os do tipo anterior ficam guardados e visíveis na ficha. Não há mapeamento automático entre tipos.
- Atributo desativado sai das novas entradas e dos filtros; os valores continuam gravados.
- A obrigatoriedade de um atributo vale só no cadastro técnico completo e impede esvaziar um valor já preenchido; nunca invalida registros antigos nem o cadastro rápido da OS.
