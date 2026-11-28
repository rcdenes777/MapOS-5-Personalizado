<?php
/**
 * OS do cliente (#2848): substitui as telas visualizar_os e detalhes_os da
 * v4. Só leitura: status, valores em kpi-card, dados e textos da OS,
 * produtos e serviços (os/partes/*, sem as ações do painel), anexos e o PIX.
 *
 * @var object      $os
 * @var array       $totais
 * @var list<object> $produtos
 * @var list<object> $servicos
 * @var list<object> $anexos
 * @var string|null $garantia_ate
 * @var array|null  $pix
 */
$idOs = (int) $os->idOs;
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$campos = static fn (array $itens) => array_filter($itens, static fn ($valor) => $valor !== null && $valor !== '');

$dados = $campos([
    'Entrada' => dataBr($os->dataInicial),
    'Previsão de entrega' => dataBr($os->dataFinal),
    'Técnico responsável' => (string) $os->nome,
    'Garantia' => (int) $os->garantia > 0
        ? (int) $os->garantia . ' dias' . ($garantia_ate ? ($garantia_ate >= date('Y-m-d') ? ', até ' : ', venceu em ') . dataBr($garantia_ate) : ', a partir da entrega')
        : null,
]);

$textos = $campos([
    'Equipamento ou serviço' => trim(strip_tags((string) $os->descricaoProduto)) !== '' ? osTextoExibicao($os->descricaoProduto) : null,
    'Defeito informado' => trim(strip_tags((string) $os->defeito)) !== '' ? osTextoExibicao($os->defeito) : null,
    'Observações' => trim(strip_tags((string) $os->observacoes)) !== '' ? osTextoExibicao($os->observacoes) : null,
    'Laudo técnico' => trim(strip_tags((string) $os->laudoTecnico)) !== '' ? osTextoExibicao($os->laudoTecnico) : null,
]);
?>
<div class="flex flex-col gap-4">
    <div>
        <?= component('button', ['label' => 'Ordens de serviço', 'icon' => 'chevron-left', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('mine/os'), 'class' => '-ml-3']) ?>
    </div>

    <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-heading-xl text-text"><?= e('OS #' . $idOs) ?></h1>
                <?= component('pill-status', osStatusPill($os->status)) ?>
            </div>
            <p class="text-caption text-muted"><?= e('Aberta em ' . dataBr($os->dataInicial)) ?></p>
        </div>
        <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'href' => site_url('mine/imprimirOs/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
    </header>

    <?php // Uma coluna no celular: em duas, o valor em reais não cabe na linha do kpi-card.?>
    <div class="grid gap-4 sm:grid-cols-3">
        <?= component('kpi-card', ['label' => 'Produtos', 'value' => dinheiro($totais['produtos']), 'icon' => 'package']) ?>
        <?= component('kpi-card', ['label' => 'Serviços', 'value' => dinheiro($totais['servicos']), 'icon' => 'wrench']) ?>
        <?= component('kpi-card', ['label' => 'Total', 'value' => dinheiro($totais['total']), 'icon' => 'circle-dollar-sign', 'caption' => $totais['desconto'] > 0 ? 'Com ' . dinheiro($totais['desconto']) . ' de desconto' : null]) ?>
    </div>

    <?php $this->load->view('conecte/partes/financeiro', ['financeiro' => $financeiro ?? null]); ?>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="<?= e($caixa) ?>" aria-labelledby="secao-dados">
            <h2 id="secao-dados" class="text-heading-sm text-text">Dados da OS</h2>
            <dl class="mt-3 flex flex-col gap-3">
                <?php foreach ($dados as $rotulo => $valor) { ?>
                    <div>
                        <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                        <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= e($valor) ?></dd>
                    </div>
                <?php } ?>
            </dl>
        </section>
        <section class="<?= e($caixa) ?> lg:col-span-2" aria-labelledby="secao-equipamento">
            <h2 id="secao-equipamento" class="text-heading-sm text-text">Equipamento e serviço</h2>
            <?php if ($textos === []) { ?>
                <p class="mt-3 text-caption text-muted">A assistência ainda não preencheu os detalhes desta OS.</p>
            <?php } else { ?>
                <dl class="mt-3 grid gap-4 sm:grid-cols-2">
                    <?php foreach ($textos as $rotulo => $valor) { ?>
                        <div>
                            <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                            <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= componenteConteudo($valor) ?></dd>
                        </div>
                    <?php } ?>
                </dl>
            <?php } ?>
        </section>
    </div>

    <section class="flex flex-col gap-3" aria-labelledby="secao-produtos">
        <h2 id="secao-produtos" class="text-heading-sm text-text">Produtos</h2>
        <?php $this->load->view('os/partes/produtos'); ?>
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="secao-servicos">
        <h2 id="secao-servicos" class="text-heading-sm text-text">Serviços</h2>
        <?php $this->load->view('os/partes/servicos'); ?>
    </section>

    <?php
    // Orçamento publicado: só o retrato da versão vigente (nunca a OS viva) e a
    // decisão da sessão do cliente. O link individual e o nome do formulário
    // não entram nesta tela.
    $orcamentoVersao = $orcamentoPublicado ?? null;
    $orcamentoRetratoAtual = $orcamentoRetrato ?? null;
    $orcamentoDecisaoAtual = $orcamentoDecisao ?? null;
    ?>
    <section id="orcamento" class="<?= e($caixa) ?>" aria-labelledby="secao-orcamento">
        <h2 id="secao-orcamento" class="text-heading-sm text-text">Orçamento publicado</h2>
        <?php if ($orcamentoVersao === null || ! is_array($orcamentoRetratoAtual)) { ?>
            <p class="mt-3 text-caption text-muted">Nenhum orçamento publicado pela assistência até agora. Os valores acima são o andamento atual da OS.</p>
        <?php } else { ?>
            <p class="mt-1 text-caption text-muted"><?= e('Versão ' . (int) $orcamentoVersao->numero . ' · ' . trifaseOrcamentoSituacao($orcamentoDecisaoAtual)) ?></p>
            <div class="mt-4 flex flex-col gap-4">
                <?php $this->load->view('trifase/orcamento-atendimento', ['retratoOrcamento' => $orcamentoRetratoAtual]); ?>
                <div class="rounded-card border border-border bg-surface p-4">
                    <h3 class="mb-3 text-heading-sm">Itens desta versão</h3>
                    <?php $this->load->view('trifase/orcamento-itens', ['retratoOrcamento' => $orcamentoRetratoAtual]); ?>
                </div>
                <?php if ($orcamentoEntregue ?? false) { ?>
                    <p class="text-info-ink">Equipamento entregue. Este orçamento está disponível somente para consulta.</p>
                <?php } ?>
                <?php if ($orcamentoDecisaoAtual !== null) { ?>
                    <div>
                        <p class="text-heading-sm text-text"><?= e(trifaseOrcamentoSituacao($orcamentoDecisaoAtual)) ?></p>
                        <?php $this->load->view('trifase/orcamento-decisao', ['respostaOrcamento' => $orcamentoDecisaoAtual, 'respostaPrivada' => false]); ?>
                    </div>
                <?php } elseif (! ($orcamentoEntregue ?? false) && ! ($orcamentoRespostaDisponivel ?? false)) { ?>
                    <p class="text-caption text-muted">O orçamento não está disponível para resposta agora.</p>
                <?php } elseif (! ($orcamentoEntregue ?? false)) { ?>
                    <form method="post" action="<?= e(site_url('mine/responderOrcamento/' . $idOs)) ?>" class="grid gap-4" <?= js_module('formulario/padrao') ?>>
                        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                        <input type="hidden" name="versao" value="<?= e((int) $orcamentoVersao->id) ?>">
                        <input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                        <?= component('select', ['name' => 'decisao', 'id' => 'orcamento-decisao', 'label' => 'Decisão sobre esta versão', 'required' => true, 'placeholder' => 'Selecione', 'options' => ['aprovar' => 'Aprovar orçamento', 'recusar' => 'Recusar orçamento']]) ?>
                        <?= component('checkbox', ['name' => 'confirmar', 'id' => 'orcamento-confirmar', 'value' => '1', 'label' => 'Conferi os itens e o total desta versão e confirmo a decisão selecionada.', 'required' => true]) ?>
                        <?= component('button', ['label' => 'Registrar minha resposta', 'type' => 'submit']) ?>
                    </form>
                    <p class="text-caption text-muted">A resposta é registrada com os dados da sua conta. A aprovação não registra pagamento nem retirada do equipamento.</p>
                <?php } ?>
            </div>
        <?php } ?>
    </section>

    <?php $this->load->view('conecte/partes/anexos'); ?>

    <?php $this->load->view('conecte/partes/pix'); ?>
</div>
