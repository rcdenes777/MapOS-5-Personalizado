# Documentação do MapOS 5 Personalizado

Portal de referência do fork `v5-trifase`. Base funcional verificada: release `d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`, HGT016, 28–29/11/2026. A documentação não altera a implantação. Para saber o estado atual de uma instalação, confira a revisão, migrations e flags reais.

## Comece aqui

| Público | Documento | Para que serve |
| --- | --- | --- |
| Equipe e administrador | [Manual operacional](MANUAL_OPERACIONAL.md) | Jornada da OS, orçamento, recebimento, retirada, garantia e portal. |
| Equipe, desenvolvedor e revisor | [Regras de negócio](REGRAS_DE_NEGOCIO.md) | Invariantes, estados independentes, autorizações e auditoria. |
| Desenvolvedor | [Arquitetura e dados](ARQUITETURA_E_DADOS.md) | Módulos, código, tabelas, migrations e fronteiras de acesso. |
| Administrador técnico | [Operação e manutenção](OPERACAO.md) | Instalação, configuração, segurança, atualização, backup e rollback. |
| Desenvolvedor e homologador | [Testes e homologação](HOMOLOGACAO.md) | CI, testes funcionais, segurança, validação visual e pendências manuais. |
| Responsável por release | [Registro de releases](RELEASES.md) | Revisões implantadas, evidências, decisões e limites. |

## Referências funcionais existentes

Os documentos abaixo preservam os recortes de implementação e evidências de laboratório. Não inferir implantação ou ativação atual a partir de uma etapa histórica. A existência de um módulo no código não comprova sua flag ativa.

| Tema | Referências |
| --- | --- |
| Painel e navegação | [Painel operacional](../trifase/PAINEL_OPERACIONAL.md), [painel de assistência](../trifase/PAINEL_ASSISTENCIA_LAB.md), [interface piloto](../trifase/INTERFACE_PILOTO.md), [buscas](../trifase/BUSCAS_PROGRESSIVAS.md), [detalhe por perfil](../trifase/DETALHE_OS_PERFIS_LAB.md) |
| Cadastros e equipamento | [Cadastros](../trifase/CADASTROS_LAB.md), [equipamento](../trifase/EQUIPAMENTOS_LAB.md), [nova OS/unidade](../trifase/NOVA_OS_UNIDADE_NOVA_LAB.md), [correção](../trifase/CORRECAO_IDENTIFICACAO_LAB.md) |
| Orçamento | [Orçamentos](../trifase/ORCAMENTOS_LAB.md), [condições](../trifase/CONDICOES_ORCAMENTO.md), [orçamento integrado](../trifase/ORCAMENTO_PUBLICO_INTEGRADO.md), [comunicação](../trifase-orcamento-comunicacao.md) |
| Financeiro | [Financeiro](../trifase/FINANCEIRO_LAB.md), [separação OS/financeiro](../trifase/SEPARACAO_OS_FINANCEIRO_LAB.md), [filtros](../trifase/FILTROS_FINANCEIROS_LAB.md), [filtros da OS](../trifase/FILTROS_FINANCEIRO_OS.md), [navegação](../trifase/NAVEGACAO_FINANCEIRA.md) |
| Estoque e custos | [Movimentações e custos](../trifase/ESTOQUE_CUSTOS_LAB.md) |
| Conclusão, retirada e cancelamento | [Atendimento](../trifase/ATENDIMENTOS_LAB.md), [entregas](../trifase/ENTREGAS_LAB.md), [entrega nas listas](../trifase/ENTREGA_NAS_LISTAS.md), [cancelamento](../trifase/CANCELAMENTO_OS.md) |
| Garantia | [Retornos](../trifase/RETORNOS_LAB.md), [operações de garantia](../trifase/GARANTIA_OPERACOES_LAB.md) |
| Portal | [Link individual](../trifase/LINK_PUBLICO.md), [agregado histórico](../trifase/PORTAL_CLIENTE_PUBLICO.md), [aceite HGT016](../trifase/ACEITE_HGT016_9783F4DD.md), [transporte atual](../trifase/ACEITE_HGT016_TRANSPORTE.md) |
| Evidências e planejamento | [Roteiro histórico](../trifase/ROTEIRO_HOMOLOGACAO.md), [plano histórico](../trifase/PLANO.md), [evidências de orçamento](../evidencias-orcamento-comunicacao.md), [revisão corretiva](../revisao-corretiva-pr4.md), [demais registros Trifase](../trifase/) |

## Referências técnicas

- [AGENTS.md](../../AGENTS.md): regras para alterações de código e testes.
- [DESIGN.md](../../DESIGN.md): sistema de design.
- [CONTRIBUTING.md](../../CONTRIBUTING.md): preparação e padrões de contribuição.
- [API e autenticação](../api-autenticacao.md), [2FA](../dois-fatores.md), [cookies e sessão](../cookies-e-sessao.md), [cabeçalhos](../cabecalhos-de-seguranca.md).
- [Servidor web](../servidor-web.md), [armazenamento de arquivos](../armazenamento-de-arquivos.md), [atualização](../atualizacao.md), [migração 4.x → 5](../migracao-4x-para-5.md).
- [Histórico do projeto](../../CHANGELOG.md), [política de segurança do projeto de origem](../../SECURITY.md).

As orientações upstream são úteis, mas o fork tem regras próprias. Não instalar releases oficiais ou executar os scripts de atualização automática do upstream sobre esta instalação.

## Como manter a documentação

1. Mudança de regra: atualizar manual, invariantes e teste correspondente.
2. Mudança estrutural: atualizar arquitetura, referências às migrations e impactos de compatibilidade.
3. Mudança operacional: atualizar runbook, requisitos e rollback.
4. Release: registrar SHA implantado, CI, evidências e limites; não confundir aceitação condicional com deploy.
5. Preservar documentos de laboratório e seus estados históricos; apontar para o registro atual em vez de reescrevê-los.
6. Nunca incluir credenciais, tokens, dados pessoais ou dumps. Use exemplos fictícios e links relativos ao código.

Quando houver divergência, conferir o código da revisão instalada e os recibos de implantação. Relatar a divergência explicitamente e corrigir o guia com evidência; não deduzir uma regra nova a partir de um texto antigo.
