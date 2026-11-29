# RNF-01 — Requisitos não funcionais, limites e dependências

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b. V-SRC para configuração e dependências lidas; PROPOSTA para metas e procedimentos; PENDENTE para medições. Não inferir runtime real, capacidade, disponibilidade ou vulnerabilidade instalada a partir de arquivos no Git. Nenhuma execução, carga, auditoria atual de CVEs ou acesso a produção nesta etapa.

## 1. Contrato de plataforma e limites declarados

| ID | Fonte | Observado no código | Evidência residual |
|---|---|---|---|
| RNF-PLAT-01 | [composer.json L2–26](../../composer.json#L2-L26), [composer.lock](../../composer.lock) | PHP ^8.5, ext-curl/gd, 35 pacotes de produção e 58 dev no lock; framework CI 3.1.13. | php -v, extensões/SAPI, composer check-platform-reqs --no-dev em runtime descartável; não confundir lock com pacote carregado. |
| RNF-PLAT-02 | [package.json L6–45](../../package.json#L6-L45), [package-lock](../../package-lock.json) | Node >=22; lock v3, 108 entradas excluindo raiz, incluindo opcionais/dev; build CSS, vendor e stickers, build PDF separado. | npm ci e builds pinados, comparar arquivos emitidos, browser smoke; não inferir que todas entradas são carregadas. |
| RNF-PLAT-03 | [Dockerfile PHP](../../docker/etc/php/Dockerfile), [compose L32–39](../../docker/docker-compose.yml#L32-L39), [Dockerfile Composer](../../docker/etc/composer/Dockerfile) | PHP 8.5-fpm-bookworm, extensões adicionais, apt upgrade, imagens/tags móveis, Composer latest e install --ignore-platform-reqs --no-scripts. | Build com digest e manifestos; verificar plataforma real, vendor sem dev, nenhum requisito ignorado no aceite. |
| RNF-HTTP-01 | [Nginx template L1–8, L48–53](../../docker/etc/nginx/default.template.conf#L48-L53), [uploads.ini](../../docker/etc/php/uploads.ini) | Nginx body 210M, PHP upload 200M, post 210M, memória 128M, max_execution_time 600, FastCGI read timeout 600. | Limites de rota/arquivo, overhead multipart, PHP vs proxy, FPM workers/disco e processamento de imagem. Timeout de leitura não é SLO nem duração total garantida. |
| RNF-HTTP-02 | [MY_Security L20–29](../../application/core/MY_Security.php#L20-L29) | POST acima de post_max_size retorna 413 se alcança guarda. | Verificar proxy/PHP com body sintético, resposta controlada e nenhuma escrita. Não assumir resposta da aplicação se proxy recusar antes. |
| RNF-SEC-01 | [config L404–412](../../application/config/config.php#L404-L412), [L430–466](../../application/config/config.php#L430-L466) | Sessão database por padrão, 7200 s, regeneração 300 s e destruição antiga; HttpOnly e Lax por padrão, Secure depende de configuração/proxy, CSRF 7200 s e regeneração; exclusões api/csp. | Comprovar headers/cookies efetivos, HTTPS, revogação, isolamento, CSRF e CORS por canal; não inferir configuração real. |
| RNF-SEC-02 | [Nginx estático](../../docker/etc/nginx/default.conf), [template](../../docker/etc/nginx/default.template.conf), [compose L7–15](../../docker/docker-compose.yml#L7-L15) | Compose gera config a partir de template que omite bloqueios presentes no estático; ACH-045. | Provar configuração carregada e negação de arquivos internos sintéticos via HTTP; nenhuma leitura de segredos reais. |
| RNF-DATA-01 | [database.php L15–24](../../application/config/database.php#L15-L24) | pconnect=false, cache_on=false, db_debug depende de ENVIRONMENT, charset default utf8, collation utf8_general_ci, stricton=false. | Engine, sql_mode, charset de conexão/tabelas, timezone e constraints reais; testar Unicode, arredondamento, truncamento e falhas. Snapshot físico não prova defaults ativos. |
| RNF-OBS-01 | [config L249–260](../../application/config/config.php#L249-L260), [supervisord](../../docker/etc/php/supervisord.conf), [cron](../../docker/etc/php/cron-jobs) | log_threshold=1, log_path default, cron e FPM declarados. | Observabilidade de erros, fila, falhas externas e recuperação; evitar logs de segredos e dados pessoais. |
| RNF-DISP-01 | [compose L3–68](../../docker/docker-compose.yml#L3-L68) | Serviços únicos declarados, restart always, depends_on, banco em bind mount; não demonstra redundância ou readiness. | Health/readiness, reboot, indisponibilidade DB/disco, recuperação de fila, RTO/RPO medidos; runtime externo pode diferir. |

## 2. Dependências por responsabilidade (versões resolvidas no lock)

| Domínio | Pacote / versão | Risco / contrato a preservar |
|---|---|---|
| Framework | codeigniter/framework 3.1.13 | Bootstrap, sessão, DB, router, CSRF; divergências web/API; não copiar internals legados por hábito. |
| Configuração | vlucas/phpdotenv v5.6.3 | Segredos fora de projeções e artefatos; parse e validação coerentes. |
| Identidade | firebase/php-jwt v7.2.1; robthree/twofactorauth v3.0.3 | Claims, expiração e revogação, replay/2FA; verificar contrato do aplicativo. |
| Sanitização | ezyang/htmlpurifier v4.19.0 | HTML permitido, escaping por contexto, proteção de documentos/e-mail. |
| Documentos | mpdf/mpdf v8.2.7; mk-j/php_xlsxwriter 0.38; phpoffice/phpword 1.4.0 | Layout, fórmula, tipos, uso de memória, temporários e artefatos reais. |
| Pagamentos | mercadopago/dx-php 3.8.0; efipay/sdk-php-apis-efi 1.17.0; codephix/asaas-sdk v2.0.12; piggly/php-pix 2.0.2 | Limites externos, unidades, idempotência, conciliação; SDK instalado não prova conta configurada. |
| UI e testes | [package.json L24–45](../../package.json#L24-L45): Tailwind 4.3.3, Playwright 1.64.1, FullCalendar 6.1.21, Alpine 3.17.4, Chart.js 4.5.1, Flatpickr 4.6.13, IMask 7.6.1, Tom Select 2.6.2, Lucide Static 1.53.0, SweetAlert2 11.26.25, fontes Rubik/Space Grotesk 5.3.0. | Inventário de pacotes declarados, não de módulos realmente usados em cada página; medir peso e uso, preferir nativo quando equivalente. |

Gate de release: identificar SHA, hashes de locks, imagem e plataforma; inventariar pacote final/versões e licença, auditar Composer/npm conforme ecossistema, registrar resultado datado (não alegar ausência de CVE), checar dependências efetivamente carregadas, build reproduzível e smoke isolado. [CI](../../.github/workflows/ci.yml) executa composer audit e jobs PHP/CSS; job css prevê npm audit --audit-level=high, npm ci e build, condicionados à presença de package.json; não atribuir execução test:js, Integration MySQL/browser nem resultado de auditoria ao CI sem recibo. [release-assets](../../.github/workflows/release-assets.yml) instala vendor sem dev e anexa ZIP/SHA256; hash de artefato não prova teste funcional. Não disparar release neste trabalho.

## 3. Requisitos de qualidade e critérios de aceite propostos

As invariantes de segurança/integridade abaixo derivam dos contratos examinados; alvos quantitativos são candidatos de planejamento, NÃO metas aprovadas ou resultados medidos. Ajustar após baseline em hardware representativo e perfil de carga do negócio.

| ID | Critério proposto | Medida/oráculo |
|---|---|---|
| RNF-PERF-01 | Listas, busca e detalhe interativos sem regressão inexplicada; candidato p95 servidor <=500 ms e navegação <=2 s em cenário de referência | 100/1.000/10.000 OS sintéticas, distribuição fixada, cache frio/quente, 1/5/10 usuários concorrentes iniciais; p50/p95, erros, queries e bytes, memória e primeira interação. Não misturar tempos cliente/servidor. |
| RNF-PERF-02 | Relatórios amplos não inviabilizam atendimento; candidato p95 <=5 s para fixture de 1.000 OS e formatos suportados | geração PDF/XLSX/DOCX conforme rota, memória/CPU/disco temporário, concorrência com lista/criação OS; oráculo de valores e contagens antes de otimizar. Não prometer 10.000 OS no mesmo prazo. |
| RNF-INT-01 | Zero divergência de centavos, baixa duplicada, decisão sobre versão errada ou efeito parcial nos casos definidos | Invariantes de [core](TESTES_MODULOS_CRITICOS.md); concorrência observável, falha injetada em cada fronteira, snapshots dos recursos e controles positivos. |
| RNF-PRIV-01 | Nenhum campo/arquivo indevido nos perfis/canais ensaiados; política de texto público e interno explícita | HTML/JSON/PDF/XLSX/e-mail fake e logs, duas identidades e capacidades isoladas; ACH-042/044/045; verificar webserver carregado. |
| RNF-REC-01 | Recuperação de aplicação, banco, storage e configuração comprovada; candidatos RPO <=24h e RTO <=4h apenas para discussão | Restore isolado com manifesto/hashes e jornada, medir perda e tempo efetivos; se perda de um dia for inaceitável, propor frequência/estratégia distinta. ACH-039/040. |
| RNF-DISP-02 | Falhas de DB/worker/gateway não devem produzir falso sucesso nem duplicidade | Readiness, interrupção/restart, timeout e retry controlados; cron real e transporte fake; estado persistido verificável. Meta mensal de disponibilidade ainda PENDENTE. |
| RNF-A11Y-01 | Candidato WCAG 2.2 AA como alvo futuro; 320/390/1280 CSS px, teclado e zoom | Browser, DOM e estilos computados, foco, contraste e revisão humana; não certificar conformidade por teste de classe. |
| RNF-MAN-01 | Contratos rastreáveis, alterações pequenas, revisão e rollback proporcionais a risco | Requisito→método→oráculo→recibo, branch pinada, sem skip crítico, review independente e proteção de produção. |
| RNF-OBS-02 | Diagnóstico sem exposição de dados privados | Correlacionar ID de operação e estado, erro controlado, métricas de fila/latência; log sintético sem credencial, token, texto privado; retenção a aprovar. |

Protocolo de benchmark: registrar máquina, CPU/RAM/disco, PHP/MySQL, imagem/digest, flags e schema, seed/contagem, versão browser, scripts/commits, duração e número de amostras, estado frio/quente, concorrência, p50/p95 e falhas. Separar geração de fixture de medição; testar latência sem erro funcional; publicar resultados brutos sanitizados. Não executar carga na produção. Evitar comparação entre plataformas distintas sem ressalvas. [PERF-J01](TESTES_RELATORIOS_INTERFACE.md) e [OPS-J01–05](TESTES_OPERACAO_RECUPERACAO.md) são refinamentos já previstos, não novas famílias contadas.

## 4. Resíduo

Inventário de dependências não é SBOM atestado de artefato. Configuração no repositório não prova imagem carregada, limites efetivos ou segurança do servidor. Nenhum SLA, SLO, RPO ou RTO foi aprovado nesta rodada. [Decisões arquiteturais propostas](DECISOES_ARQUITETURA_MAPOS7.md), [fila de validação](VALIDACAO_PENDENTE.md).

### SEM-REV S04 — qualidade mensurável
Os candidatos p95/RTO/RPO/WCAG não são aceites aprovados; nenhuma medição. Gate de release: distinguir lockfile, imagem buildada, configuração carregada e execução; backup SQL não cobre storage/env nem snapshot consistente. Testes de fila precisam distinguir reserva, envio e confirmação, e exclusão local não prova cancelamento (ACH-015). Requisito de desempenho nunca substitui correção da população/centavos/privacidade. Não prometer exactly-once sem contrato externo.
