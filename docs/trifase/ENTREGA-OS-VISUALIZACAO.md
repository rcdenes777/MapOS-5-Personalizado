# Entrega: visualização da OS, P-1 e edição de itens

Implantada em produção em **25/12/2026**, pelo proprietário-autorizado, no commit de merge `ac297f12cce5c1fd9f6b9b8bd787fa72109de8bd` (PR #15, merge commit; pais `bc1f3d33` e `be936739`). Tag: `tarefa-002-os-visualizacao-implantada`. Versão anterior da produção: `bc1f3d33` (tag `tarefa-002-implantada`).

## O que foi entregue
- Visualização da OS na organização aprovada (6 blocos e barra fixa de 6 ações, tema claro e escuro), com atualização explícita da identificação técnica da OS, retorno à OS de origem, Editar recepção, link público só no painel da barra e erros de fotografia visíveis.
- **P-1:** Editar OS e os editores locais não sobrescrevem mais o que outra pessoa alterou depois (conferência por campo sob a trava da OS).
- **F04/F05:** alterar quantidade e valor da peça ou do serviço no próprio item (estoque só pela diferença, descontos, orçamento, permissões e histórico preservados; valor zero e tetos recusados).
- **Regra do proprietário:** cliente ou equipamento incorreto → cancelar a OS com justificativa e abrir outra (`DECISAO-IDENTIFICACAO-INCORRETA.md`). Não há fluxo de troca de cliente nem de equipamento, por decisão.
- Roteiro permanente de homologação funcional (168 cenários): `ROTEIRO-HOMOLOGACAO-FUNCIONAL.md`, `homologacao/` e `tests/homologacao/`.

## Verificação antes da implantação
- Roteiro no navegador em laboratório recriado: **168 de 168** aprovados. PHPUnit 2600, PHPStan, JS 239, check-escape e check-inline-script.
- Revisão independente (Sol): **CONFERE COM RESSALVAS**, sem achado importante ou bloqueante no último commit; as ressalvas foram não reexecutar a matriz de 168 e conferir o controle de estoque desligado só pelo código.
- CI do PR: PHPUnit, PHPStan e `php -l` passaram; falharam os mesmos 3 jobs que já falhavam em `v5-trifase` (npm audit de CSS, composer audit e php-cs-fixer em 2 arquivos de teste antigos), sem relação com a mudança.

## Janela de implantação
- Delta **sem migration** e sem alteração de `composer.json`/`composer.lock`. A versão em `migrations` continuou `20261225010000`.
- Entrada fechada (nginx parado) às 11:41:04 e reaberta às 11:42:56 (**1 min 52 s**, incluindo o backup). Quiescência provada antes: 0 transações abertas, 0 consultas ativas e última sessão há mais de 10 horas.
- **Backup novo** da janela: `backup/v5/mapos-v5-2026-12-25.tar.gpg` (579.388.935 bytes), SHA-256 `8af4209c3cae09a3b41e0a832e0d7d1946f48ff4ed24e7a3971d38eac0484180`, `mtime` posterior ao início, GPG abre e lista o conteúdo, cópia no segundo disco idêntica. Os pacotes diários de hoje foram **preservados** antes como `mapos-v5-2026-12-25-pre-ac297f12.tar.gpg` (local e no segundo disco).
- Troca: `app` anterior preservado em `producao/mapos-v5/app.pre-ac297f12`; novo `app` com 1099 arquivos rastreados idênticos ao commit.

## Testes pós-implantação (somente leitura; nenhum registro foi criado em produção)
- Contagens de negócio antes e depois **idênticas** (21 medidas: OS, itens, anotações, anexos, clientes, produtos e soma do estoque, equipamentos, correções, eventos de estoque, versões e eventos de orçamento, financeiro, entregas, retornos, cancelamentos, links públicos, migration).
- `php -l` nos 29 arquivos PHP alterados com o PHP de produção (8.5.13): sem erro. Auditoria do catálogo: nenhuma divergência.
- Probe CLI temporário (removido), com dados reais das 27 OS: situação, datas, garantia, técnico, cliente e termo calculados pelo servidor para campo não tocado são **idênticos** aos que o formulário envia (as únicas diferenças são de texto com formatação do editor antigo, que o P-1 propositalmente não regrava).
- HTTP: `/`=307, login=200, público=200, `app.css` novo servido, módulo `os-referencia.js`=200, `os/alterarProduto` sem login=403, link público inválido=404; nenhuma linha nova no log da aplicação.
- **Limitação declarada:** sem sessão administrativa real, as telas internas e as gravações novas não foram exercitadas em produção (não se contorna o login nem se criam registros de teste). A validação funcional completa foi feita no laboratório com o mesmo commit.

## Atenção operacional
- O CSS e os módulos JS não levam versão na URL e o nginx os serve com cache máximo. Quem já abriu o sistema deve fazer **uma recarga forçada** (Ctrl+Shift+R) em cada navegador/dispositivo para ver a barra, os formulários e o estilo novos.
- Achado já existente, sem alteração: uma aba antiga que envia um formulário comum depois de outra aba ter gravado recebe a página 403, porque o token de segurança renova a cada gravação.

## Rollback
Só do código (o schema não mudou): `SHA=ac297f12cce5c1fd9f6b9b8bd787fa72109de8bd testes/tarefa-002/implantar-os-visualizacao.sh <raiz> mapos-v5-trabalho-nginx-1 mapos-v5-trabalho-php-fpm-1 voltar` restaura `app.pre-ac297f12` (idêntico a `bc1f3d33`). Banco só como último recurso, pelo pacote da janela.

## Encerramento
Laboratório e acesso temporário encerrados: publicação da Tailscale na porta 8444 removida e contêineres `t002s-app` e `t002s-db` removidos. O laboratório pode ser recriado com `testes/tarefa-002/lab.sh`.
