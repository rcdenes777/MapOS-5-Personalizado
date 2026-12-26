# Recuperação total do MapOS 5 Personalizado

Roteiro para recolocar o sistema no ar **a partir de um ambiente vazio**, usando só o backup validado e os recursos de recuperação preservados. Ensaiado em 26/12/2026 em ambiente isolado (projeto Compose, rede, volume e portas próprios), **sem interferência na produção**. Este documento não autoriza nada por si: restaurar em produção exige autorização expressa do proprietário.

## 1. Resultado do ensaio (26/12/2026)

| Item | Resultado |
|---|---|
| Pacote | `mapos-v5-2026-12-26-pos-a4ffca6d.tar.gpg`, 579,9 MB, SHA-256 `6bee9242720eb62556bc4ef489bd5046b1e5b7ee4d10620c102bd699c6fd323e`, código `a4ffca6d` |
| Tempo de recuperação (pacote → login 200) | **16 a 18 s** em cinco execuções do zero (uma intermediária com **28 a 29 s**, em disco mais carregado). Imagens já presentes. |
| Tempo da verificação completa | 8 a 13 s |
| Verificações | **53/53 OK** na execução limpa (inclui a prova de ausência de saída de rede) |
| Prova negativa | com 1 miniatura adulterada (+1 byte) e 1 lançamento alterado (+R$ 1,00), a verificação reprovou 4 itens (49/53), exatamente os adulterados |
| Reconstrução da imagem PHP (se a imagem salva faltar) | 74 s, idêntica em versão do PHP, módulos, usuário e `.ini` |
| Modo real (`--producao-real`) | **não ensaiado de ponta a ponta** (nenhum container real foi iniciado). Provado até a montagem do kit operacional (`RECUPERACAO_SO_ATE_KIT=1`): chave instalada com modo 600, `ATIVO`, `OPERACAO/`, ferramentas sem sobrescrever o pacote, unidades systemd geradas para o diretório novo com `--automatic`, portas iguais às do pacote; e as recusas (sem confirmação, dois modos, porta diferente da do pacote, destino não vazio, nome ou volume já existente) |

O que foi conferido no ambiente recuperado: identidade do código (pacote × marcadores × manifesto × árvore), migrations, 68 tabelas, dump idêntico ao do pacote linha a linha (exceto sessões e uma reescrita conhecida do MySQL 8.4), 27 OS, 5 clientes, 35 lançamentos, 17 obrigações e 21 eventos financeiros com hashes de conteúdo iguais aos da fotografia da implantação, garantias, grupo de permissões com 63 chaves, 16 configurações, 207 arquivos com SHA-256 igual ao do pacote, 68 anexos e 63 miniaturas abertos por HTTP autenticado, login administrativo, 12 telas do painel, bloqueio da atualização oficial, geração real de um link público e as portas públicas (login e financeiro bloqueados).

## 2. Pré-requisitos e dependências

**Ferramentas no servidor:** Docker com Compose, `gpg`, `tar`, `python3`, `curl`, `ss`.

**O que o pacote contém:** banco (`banco.sql`), código (`app.tar`, com o `.env` da aplicação), anexos e arquivos (`arquivos.tar`), `config/` (compose, nginx, php.ini, `mysql.env`, `.env` de portas, `release-git.txt`), a pasta `OPERACAO/` e o `MANIFESTO-CODIGO.txt`.

**O que o pacote NÃO contém** (precisa existir fora dele):

| Recurso | Onde está hoje | Observação |
|---|---|---|
| **Chave de decifragem** (`chave-recuperacao.txt`) | `producao/mapos-v5/backup/` e uma cópia em `Documentos/Rodrigo_Arquivos_gerais/MapOS 5 Personalizado/` | **As duas cópias estão no mesmo disco (`/home`)**. Sem cópia externa (gerenciador de senhas ou papel), a perda do `/home` torna todos os pacotes ilegíveis. A chave **não** é guardada junto dos pacotes de propósito. |
| Pacotes de backup | `backup/v5/` e segundo disco `Backup-MapOS/` | O segundo disco é outro dispositivo físico. |
| Imagens Docker (`mapos5-preview-php:8.5.13`, `mysql:8.4`, `nginx` por digest) | Docker local; arquivos `.tar` em `backup/imagens-docker/` e no segundo disco `Backup-MapOS/recuperacao-total/imagens-docker/` | A imagem PHP é construída localmente e **não existe em registro**: a cópia `.tar` é a via preferida; a receita (`scripts/recuperacao/php-imagem/`) é a segunda via. |
| Ferramentas de recuperação | Este repositório (`scripts/recuperacao/`), `producao/mapos-v5/` e o segundo disco (`Backup-MapOS/recuperacao-total/ferramentas/`) | Três lugares independentes. |
| Agendador do backup (systemd) | `scripts/recuperacao/systemd/` (cópia) | Recriar depois da recuperação real. |
| Túnel público (Cloudflare) e seu token | Projeto `tunel-publico` (`compose.yaml`) e `~/.local/share/mapos-trabalho/tunnel-token` | **Fora do pacote.** Reconfigurar à parte. |

## 3. Cenários

- **A. Perda dos containers, do volume do banco ou da pasta `app/`** (o `/home` e o Docker sobrevivem): vá direto ao §4, ensaiando antes com `--isolado`.
- **B. Perda do disco do sistema (`/`, onde fica o Docker):** reinstale o Docker e carregue as imagens (§4, passo 2) antes do restante.
- **C. Perda do `/home` (código, pacotes locais, chave):** use o pacote do segundo disco, a **cópia externa da chave**, as ferramentas do repositório GitHub ou do segundo disco e as imagens do segundo disco.

## 4. Procedimento

1. **Reunir.** Copie para a máquina nova: o pacote (`.tar.gpg`), a chave, as ferramentas (`scripts/recuperacao/`) e a pasta `imagens-docker/`. Não restaure nada sobre dados existentes.
2. **Imagens.** Para cada arquivo em `imagens-docker/`: `sha256sum -c SHA256SUMS` e `docker load -i <arquivo>.tar`. Se a imagem PHP faltar: `docker build -t mapos5-preview-php:8.5.13 scripts/recuperacao/php-imagem` (com `DOCKER_BUILDKIT=0` se o buildx não estiver instalado; a base é fixada por digest).
3. **Ensaio isolado (sempre antes).** O script recusa se já existir container, volume ou rede do projeto; prova o isolamento do Compose **antes** de subir (`isolamento.py estatico`: só 3 serviços, imagens e redes por serviço **exatas** (isolado: MySQL só em `banco`; PHP só em `interna`+`banco`; nginx em `web`+`interna`), portas presas a `127.0.0.1`, montagens apenas sob o destino, volume e redes do próprio projeto sem `driver_opts`, rede do banco interna) e confere o estado **efetivo** dos containers criados (`isolamento.py posterior`: um container por papel e em execução, MySQL com o volume `<projeto>_banco` em `/var/lib/mysql` e nenhum outro volume, redes efetivas exatas por papel, publicações exigidas só em `127.0.0.1` e só no nginx, rótulos, binds e ausência de privilégio) **logo depois de subir o banco e antes de importar qualquer dado**, e de novo ao final. O verificador só roda em ambiente com `ISOLADO.txt` coerente (projeto, destino, portas, containers) e recusa a produção e recuperações reais:
   ```
   bash recuperar-total.sh --pacote <pacote>.tar.gpg --chave <chave> --destino <pasta nova e vazia> \
        --projeto mapos-recuperacao-ensaio --porta-painel 18242 --porta-publico 18243 \
        --imagens <pasta imagens-docker> --isolado
   python3 verificar-recuperacao.py --ambiente <pasta> --projeto mapos-recuperacao-ensaio \
        --porta-painel 18242 --porta-publico 18243 --pacote-extraido <pasta>/.pacote
   ```
   O modo isolado neutraliza e-mail (SMTP), URL pública e cookie `secure` **apenas naquele ambiente**. A verificação define uma senha temporária aleatória para o usuário 1 e gera um link público; nada disso existe no pacote nem na produção.
4. **Recuperação real** (somente com autorização expressa, destino vazio, sem containers do projeto no ar):
   ```
   CONFIRMO_RECUPERACAO_REAL=1 bash recuperar-total.sh --pacote … --chave … --destino <pasta vazia> \
        --projeto mapos-v5-trabalho --porta-painel 8100 --porta-publico 8110 --imagens … --producao-real
   ```
   Exige `--projeto mapos-v5-trabalho` (o kit gerado e o `backup-v5.sh` usam os nomes de container dessa produção; o script também recusa se já houver containers com esse nome, ou seja, não substitui uma produção viva), mantém as credenciais originais do `.env`, exige que as portas sejam as do pacote e **monta o kit operacional** no destino: ferramentas, `OPERACAO/`, `backup/` com a chave (modo 600), `ATIVO` e `systemd/` (unidades geradas para o diretório novo, com `--automatic`). O pacote decifrado é apagado ao fim. Pendente de ação humana (registrado em `KIT-OPERACIONAL.txt`): copiar `systemd/*` para `~/.config/systemd/user/` e `systemctl --user enable --now mapos-v5-backup.timer`; conferir a constante `externo=` do `backup-v5.sh` (ponto de montagem do segundo disco); reconfigurar o túnel; conferir o `APP_BASEURL`. **Não use `verificar-recuperacao.py` depois de uma recuperação real**: ele altera a senha do usuário 1 e gera um link público; para o ambiente real use as verificações somente leitura do `restaurar-v5.sh --so-verificar` e uma conferência manual.
5. **Verificar** o resultado (§1) e comparar a versão exibida com a esperada. Qualquer falha interrompe a entrega do ambiente.
6. **Registrar** o tempo, o pacote usado (SHA-256), o que foi verificado e o que falhou.

## 5. Limitações

- O modo `--producao-real` **não foi ensaiado de ponta a ponta**: o caminho até o kit foi provado sem subir containers. O modo isolado cobre o mesmo caminho de recuperação, exceto a neutralização, os nomes e as portas de produção.
- **Alcance (ressalva da revisão independente):** o ensaio isolado **não** autoriza, por si só, o uso de dados reais, e não sustenta uma promessa absoluta de "dados reais sem saída". Ele demonstra ausência de saída **direta** do PHP e do MySQL; o nginx continua na rede `web`, e a inspeção não atesta a configuração do nginx nem quem é o cliente local que recebe os dados. Com dados reais, exigir antes um **firewall de saída para todo o stack, nginx incluído, e um cliente local controlado**; do contrário, restringir o ensaio a dados sintéticos. O ensaio de 26/12/2026 com cópia de dados reais foi feito por autorização expressa do proprietário e removido em seguida.
- **Saída de rede no ensaio isolado:** o PHP (que tem cópia de dados reais) e o MySQL ficam **somente em redes internas** (`interna` e `banco`, sem rota para fora); só o nginx tem a rede `web` e faz a ponte. É **estrutural e demonstrado**: o verificador conecta a `1.1.1.1:443` a partir do PHP e do MySQL (BLOQUEADO), prova que não há resolução de nomes externos e exige um **controle positivo** (a mesma sonda abre numa rede comum; sem ele a prova seria inconclusiva). Além disso, o SMTP é zerado e a URL pública é local. O nginx não faz chamadas de saída. No **modo real** a rede é a original do pacote (com saída), porque o sistema precisa de e-mail e pagamentos.
- **Cenário C (perda do `/home`) NÃO está garantido:** a chave existe em duas cópias, ambas no `/home`; **a existência de uma cópia externa não foi comprovada** (só o proprietário pode confirmar). Sem ela, os pacotes do segundo disco não podem ser lidos. Isto é um bloqueio conhecido para esse cenário.
- O ensaio usou imagens já presentes. O carregamento das imagens a partir dos `.tar` foi provado (IDs preservados), mas não numa máquina sem nenhuma imagem; a reconstrução da imagem PHP também foi provada à parte.
- O verificador comprova que o ambiente recuperado **corresponde ao pacote**. O SHA do commit é declarado no manifesto: a prova de que o pacote veio de um commit específico vem do hash Git externo e do hash dos arquivos aplicados na janela, não do verificador.
- Tempo real de uma perda total depende de rede, disco e do tempo para obter a chave e o segundo disco; os 16 a 18 s medem só a recuperação com tudo à mão.
- Um pacote **histórico** (sem `MANIFESTO-CODIGO.txt`) é restaurado com aviso de identidade não verificável. As restrições da restauração legada (`restaurar-v5.sh`, só o pacote do upgrade 4.55→v5, modo explícito) continuam valendo e **não** foram ampliadas.

## 6. Segurança

- Nunca restaurar sobre produção em funcionamento sem autorização e sem um backup novo conferido.
- O ambiente de ensaio contém **cópia de dados reais** (clientes, OS, anexos): apagar a pasta e o projeto Compose assim que a verificação terminar; não publicar logs com dados pessoais.
- A chave e o `.env` nunca vão para o Git, para logs ou para relatórios. O `.env` da aplicação tem credenciais de e-mail: por isso o modo isolado as zera.
- Nenhum comando genérico de limpeza destrutiva (`docker system prune -a --volumes`): remover cada recurso nominalmente, depois de conferir montagens, dono e referências.

## 7. Diferença entre as contagens de anexos dos relatórios

Os números dos relatórios medem coisas diferentes; todos reconciliam:

| Número | O que conta | Onde aparece |
|---|---|---|
| **68** | **registros** da tabela `anexos` (63 imagens + 5 vídeos), em 22 OS | verificação desta recuperação; `testar-restauracao-backup.sh` ("27 68 21" = OS, anexos, eventos financeiros) |
| **63** | registros com miniatura (os 5 vídeos não têm) | "63 miniaturas abertas por HTTP" |
| **179** | **arquivos físicos** em `storage/anexos` = 68 originais + 63 miniaturas + **48 `index.html`** (proteção de listagem, um por pasta: 3 meses, 22 pastas de OS, 22 `thumbs/` e a raiz) | `arquivos-antes.sha` da Tarefa 001 |
| **207** | **todos os arquivos** guardados: 179 + 11 de `data/anexos` (caminho público legado: 2 vídeos sem registro no banco, datados de 17/10/2026 (data de modificação do arquivo), e 9 de proteção) + 7 `uploads` + 5 `os/editor` + 2 `arquivos` + 1 `userImage` + 2 da raiz do `storage` | "207 anexos iguais" no registro da Tarefa 001 |
| **59** | anexos **publicados ao cliente** (`trifase_publico_anexos`) | agrupamento do portal do cliente |
| **22** | OS que têm anexos (agrupamento por pasta) | |
| **23** (e 66 arquivos) | estado de **30/11/2026** (10 OS), antes das tarefas 001 a 002 | `OPERACAO/2026-11-30-*` |

Registros (banco), arquivos físicos e agrupamentos são, portanto, contagens distintas; nenhuma indica perda. Os 2 vídeos de `data/anexos` não têm linha no banco, mas estão no backup (`assets/anexos` faz parte do `arquivos.tar`) e foram restaurados.
