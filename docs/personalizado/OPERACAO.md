# Operação, atualização e recuperação

Referência: release funcional `d2f9b2e0`, documentação de instalação do projeto e recibos HGT016. Este runbook descreve o procedimento seguro, não configura o servidor automaticamente. Não contém credenciais, tokens, dumps ou caminhos privados específicos da máquina.

## 1. Preparar ambiente

- PHP 8.5 com extensões exigidas pelo instalador, Composer 2, MySQL (8.4 na implantação verificada), servidor web PHP-FPM/Nginx ou equivalente validado. Node 22+ é necessário para desenvolvimento/build de assets, não para servir assets já compilados.
- Use o repositório personalizado e a revisão aprovada da branch `v5-trifase`. A instalação automatizada e as releases oficiais do upstream não são um instalador nem um atualizador seguro deste fork.
- Em instalação nova, seguir o assistente e as proteções em [README](../../README.md), usando configuração e senhas próprias. Não copiar valores de demonstração para produção. Após instalação, bloquear/remover o instalador conforme a documentação.
- Para atualização de uma instalação existente, jamais executar o instalador ou importar `banco.sql` sobre os dados existentes.
- Verificar `application/.env`, armazenamento privado persistente, origem do painel e origem pública, limites de upload, proxy, cookies, permissões e flags. Não versionar o arquivo de ambiente. Seguir [armazenamento](../armazenamento-de-arquivos.md), [servidor web](../servidor-web.md) e [cookies](../cookies-e-sessao.md).

## 2. Configuração e segurança

| Tema | Verificação |
| --- | --- |
| Origem | `APP_BASEURL` e `TRIFASE_PUBLIC_BASEURL` correspondem às origens reais. Não inferir origem pública a partir de Host não confiável. |
| Arquivos | `STORAGE_PATH` fora da pasta pública; serviço autorizado entrega anexos. |
| Proxy | Configurar `APP_PROXY_IPS` conforme topologia; não confiar em qualquer IP encaminhado. |
| Sessão | `APP_COOKIE_SECURE=true` para HTTPS; verificar cookies na conexão real. |
| Recursos | Conferir flags e migrations da instalação, em especial `TRIFASE_PUBLICO_ENABLED`, `TRIFASE_ORCAMENTOS_ENABLED`, `API_ENABLED`; não ativar tudo automaticamente. |
| Acesso | Privilégio mínimo, senhas fortes, [2FA](../dois-fatores.md), acesso administrativo restrito. |
| Web | Bloquear `application/`, arquivos de configuração, SQL, logs e armazenamento privado. Usar [CSP/cabeçalhos](../cabecalhos-de-seguranca.md). |
| Logs | Mascarar tokens legados; não registrar bearer, fragmento, cookie ou dados pessoais em evidências. |
| Cache | Respostas privadas: `Cache-Control: private, no-store, max-age=0`; verificar ausência de cache compartilhado no proxy/CDN. |

O Nginx implantado no HGT016 possui regras adicionais verificadas fora do código versionado. O arquivo genérico em `docker/etc/nginx/default.conf` **não é substituto** da configuração efetivamente homologada. Conservar a configuração aprovada no backup seguro, comparar antes de aplicar e validar o comportamento. O link agregado usa fragmento; links individuais legados ainda carregam token no caminho. Não alegar proteção integral de logs externos ou navegadores in-app.

## 3. Checklist de release

1. Identificar a instalação alvo real, árvore de arquivos, revisão, banco, volumes, config efetiva, writers e versão de migrations. Distinguir laboratório, produção e outras branches.
2. Congelar candidato e conferir [homologação](HOMOLOGACAO.md), inclusive os seis jobs do CI no SHA a implantar. Resolver diferenças de ambiente explicitamente.
3. Escolher janela controlada de escrita; conferir links ativos quando o contrato de transporte for alterado. Não revogar links reais sem decisão específica.
4. Fazer backup consistente e testar restauração isolada antes da primeira mutação. Preservar configurações e anexos.
5. Integrar somente o candidato autorizado; evitar force push e mudanças não revisadas. Preparar arquivos completos e dependências de acordo com lockfiles.
6. Aplicar migration normal conforme plano de compatibilidade e ordem autorizada. Para esta release o schema aditivo precedeu a troca de código. O comando normal, a partir da raiz da aplicação instalada, é `php index.php tools migrate`. Em Docker, executá-lo no serviço PHP correto, não no host apontando para outro banco.
7. Sincronizar revisão exata e preservar env, storage, logs e flags; conferir conteúdo, não confiar apenas em `codigo.txt`.
8. Se houver mudança de Nginx, validar `nginx -t` no ambiente correto e recarregar apenas quando autorizado; conservar configuração anterior.
9. Executar smokes proporcionais com dados sintéticos autorizados, incluindo proxy HTTPS real se o acesso é público. Registrar evidência e limites. Não usar credenciais de usuário sem autorização.
10. Registrar commit, versão de migration, backup, resultado do CI, smokes, decisão e plano de rollback em recibo. Não chamar de aprovado o teste não executado.

A atualização pelo painel **Consultar versão oficial** é apenas informativa para este fork; **Atualizar banco de dados** aplica migrations do código instalado. Ver [atualização](../atualizacao.md).

## 4. Backup e restauração

Backup coerente: dump transacional quando suportado pelo motor/tabelas, árvore da aplicação, armazenamento privado, arquivos enviados persistentes, env, configuração do servidor/proxy e compose/dependências necessários à reconstrução. A janela de escrita deve garantir coerência entre banco e arquivos. Proteja cópias com acesso restrito, criptografia conforme política local e checksums. Mantenha cópias fora do webroot e do Git; defina retenção e local alternativo de acordo com necessidade operacional.

Validação: restaurar em instância isolada do mesmo motor/versão compatível; conferir schema, migrations, integridade e conteúdo das tabelas, recuperar amostra de anexos e verificar a inicialização sem acessar clientes reais. O backup HGT016 foi restaurado e comparado tabela a tabela. A mera existência do dump não comprova recuperabilidade.

## 5. Rollback

Parar diante de regressão de segurança, isolamento entre clientes, dados incorretos ou falhas graves. Conter a exposição primeiro. Recuperar os arquivos/configuração da revisão anterior quando compatível, manter schema aditivo e preservar fatos/auditoria posteriores ao backup. Não reativar um link revogado nem restaurar dump em produção por automatismo.

Rollback de formatação: restaurar somente os arquivos afetados e o identificador de revisão anterior, se necessário. Rollback funcional: preservar o banco e revisar compatibilidade de schema; não executar down destrutivo. Restauração integral em produção é último recurso, exige decisão específica, análise de perda de dados e tratamento de tokens e alterações posteriores. Testar novamente após a recuperação.

## 6. Diagnóstico rápido

| Sintoma | Conferir antes de intervir |
| --- | --- |
| Erro 500 | PHP/logs redigidos, versão PHP, dependências, migrations e configuração. |
| Link agregado não abre | Forma com fragmento, validade/rotação/revogação, JS/cookies, origem pública e HTTPS. Um caminho agregado legado responde 410. |
| Vídeo não toca | Publicação do anexo, tipo MIME, autorização, Range/206, proxy e navegador. |
| Tela sem ação esperada | Permissões, flags, vínculo, versão publicada e bloqueios do domínio. |
| CI vermelho | Job exato, SHA e diferença do ambiente; não contornar regra, baseline ou teste. |
| Dados financeiros divergentes | Histórico, projeção e obrigação; não editar diretamente banco ou repetir recebimento. |

Se houver migração para outro servidor, revalidar todos os controles de rede, TLS, armazenamento e recuperação; o resultado do HGT016 não certifica uma instalação futura. Consultar [RELEASES.md](RELEASES.md) e [HOMOLOGACAO.md](HOMOLOGACAO.md).
