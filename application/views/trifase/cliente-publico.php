<?php
$dinheiro = static fn (int $centavos): string => 'R$ ' . number_format($centavos / 100, 2, ',', '.');
$filtros = ['' => 'Todas'];
if ($financeiroDisponivel) {
    $filtros += ['pendente' => 'A pagar', 'pago' => 'Pagas'];
}
if ($entregasDisponiveis ?? false) {
    $filtros += ['entregue' => 'Entregues', 'nao-entregue' => 'Não entregues'];
}
?>
<!DOCTYPE html>
<html lang="pt-br" data-tema="padrao" data-tema-modo="claro" data-trifase-ui="piloto">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Acompanhamento de ordens de serviço</title>
    <link rel="stylesheet" href="<?= e($basePublica . 'assets/dist/app.css') ?>">
    <?php if ($detalhe && ! empty($noncePublico)) { ?><script type="module" nonce="<?= e($noncePublico) ?>" src="<?= e($basePublica . 'assets/js/app.js') ?>"></script><?php } ?>
</head>
<body class="bg-bg text-text">
<main class="mx-auto flex max-w-7xl flex-col gap-4 p-4 sm:p-6">
    <header>
        <p class="text-caption text-muted">Acompanhamento de ordens de serviço</p>
        <h1 class="font-display text-heading-xl"><?= e($cliente->nomeCliente) ?></h1>
    </header>
    <?php if (! $detalhe) { ?>
        <section class="rounded-card border border-border bg-surface p-4" aria-label="Resumo">
            <h2 class="text-heading-sm">Resumo</h2>
            <dl class="mt-4 grid grid-cols-2 gap-4">
                <div><dt class="text-caption text-muted">Ordens de serviço</dt><dd><?= e($total) ?></dd></div>
                <?php if ($financeiro !== null) { ?>
                    <?php foreach (['original_c' => 'Valor original', 'descontos_c' => 'Descontos concedidos', 'garantia_c' => 'Abatimento de garantia', 'cancelado_c' => 'Cobrança cancelada', 'total_c' => 'Total cobrado', 'pago_c' => 'Total pago', 'saldo_c' => 'Saldo a pagar'] as $campo => $rotulo) {
                        if (isset($financeiro[$campo])) { ?>
                            <div><dt class="text-caption text-muted"><?= e($rotulo) ?></dt><dd><?= e($dinheiro($financeiro[$campo])) ?></dd></div>
                        <?php }
                        } ?>
                <?php } ?>
            </dl>
            <?php if ($financeiroDisponivel) { ?><p class="mt-3 text-caption text-muted">Valores incluem apenas cobranças formalizadas. OS sem cobrança formalizada aparecem sem valor.</p><?php } else { ?><p class="mt-3 text-caption text-muted">Informação financeira indisponível.</p><?php } ?>
            <?php if (! ($entregasDisponiveis ?? false)) { ?><p class="mt-3 text-caption text-muted">Informação indisponível sobre entregas.</p><?php } ?>
        </section>
        <nav class="flex flex-wrap gap-3" aria-label="Filtrar ordens">
            <?php foreach ($filtros as $valor => $rotulo) { ?>
                <a class="inline-flex min-h-11 items-center rounded-md px-2 underline <?= e($filtro === $valor ? 'bg-primary-tint font-semibold' : '') ?>" href="<?= e($urlPortal . ($valor === '' ? '' : '?filtro=' . rawurlencode($valor))) ?>" <?= $filtro === $valor ? 'aria-current="page"' : '' ?>><?= e($rotulo) ?></a>
            <?php } ?>
        </nav>
    <?php } else { ?>
        <a class="underline" href="<?= e($urlPortal) ?>">Voltar às ordens</a>
    <?php } ?>
    <section class="flex flex-col gap-4" aria-label="Ordens de serviço">
        <?php if (! $detalhe) { ?>
            <?php require_once APPPATH . 'helpers/conecte_helper.php'; ?>
            <?= component('data-table', [
                'columns' => conecteColunasOs(false, $financeiroDisponivel, $entregasDisponiveis ?? false, $urlOs),
                'rows' => $ordens,
                'caption' => 'Ordens de serviço',
                'cards_from' => 'lg',
                'empty' => component('empty-state', [
                        'title' => 'Nenhuma ordem encontrada',
                        'message' => 'Não há ordens de serviço para este filtro.',
                        'icon' => 'wrench',
                        'class' => 'border-0',
                ]),
            ]) ?>
        <?php } ?>
        <?php foreach ($detalhe ? $ordens : [] as $ordem) { ?>
            <article class="rounded-card border border-border bg-surface p-4">
                <h2 class="text-heading-sm"><a class="underline" href="<?= e($urlOs . (int) $ordem->idOs) ?>"><?= e('OS #' . (int) $ordem->idOs) ?></a></h2>
                <dl class="mt-3 grid grid-cols-2 gap-3">
                    <div><dt class="text-caption text-muted">Equipamento</dt><dd class="break-words"><?= e(osTextoCurto($ordem->descricaoProduto) ?: 'Não informado') ?></dd></div>
                    <div><dt class="text-caption text-muted">Situação</dt><dd><?= e($ordem->status) ?></dd></div>
                    <?php if ($detalhe && ! empty($ordem->dataInicial) && ($dataAbertura = date_create((string) $ordem->dataInicial)) !== false) { ?>
                        <div><dt class="text-caption text-muted">Aberta em</dt><dd><?= e($dataAbertura->format('d/m/Y')) ?></dd></div>
                    <?php } ?>
                    <div><dt class="text-caption text-muted">Entregue</dt><dd><?= e(($entregasDisponiveis ?? false) ? ($ordem->entregue ? 'Sim' : 'Não') : 'Informação indisponível') ?></dd></div>
                    <?php if ($detalhe && isset($ordem->financeiro)) { ?>
                        <?php require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
                        foreach (trifaseFinanceiroLinhasCliente($ordem->financeiro) as $rotulo => $centavos) {
                            if ($rotulo !== 'Saldo a pagar') { ?>
                                <div><dt class="text-caption text-muted"><?= e($rotulo === 'Pago' ? 'Total pago' : $rotulo) ?></dt><dd><?= e($dinheiro($centavos)) ?></dd></div>
                            <?php }
                            } ?>
                    <?php } ?>
                    <div><dt class="text-caption text-muted">Pagamento</dt><dd><?= e($financeiroDisponivel ? ($ordem->financeiro['situacao'] ?? 'Sem cobrança formalizada') : 'Informação financeira indisponível') ?></dd></div>
                    <?php if ($financeiroDisponivel) { ?>
                        <div><dt class="text-caption text-muted">Saldo a pagar</dt><dd><?= e(isset($ordem->financeiro) ? $dinheiro($ordem->financeiro['saldo_c']) : '—') ?></dd></div>
                    <?php } ?>
                </dl>
            </article>
        <?php } ?>
        <?php if ($detalhe && ! empty($orcamentoCliente)) { ?>
            <section class="rounded-card border border-border bg-surface p-4" aria-label="Orçamento publicado">
                <h2 class="text-heading-sm">Orçamento publicado</h2>
                <p class="mt-3"><?= e($orcamentoCliente['situacao']) ?></p>
                <dl class="mt-3 grid gap-3">
                    <?php foreach (['equipamento' => 'Equipamento', 'defeito' => 'Defeito relatado', 'diagnostico' => 'Diagnóstico', 'prazo' => 'Prazo estimado', 'garantia' => 'Garantia'] as $campo => $rotulo) { ?>
                        <?php if (! empty($orcamentoCliente['apresentacao'][$campo])) { ?>
                            <div><dt class="text-caption text-muted"><?= e($rotulo) ?></dt><dd class="whitespace-pre-wrap break-words"><?= e($orcamentoCliente['apresentacao'][$campo]) ?></dd></div>
                        <?php } ?>
                    <?php } ?>
                </dl>
                <?php if (($orcamentoCliente['subtotal_c'] ?? null) !== null && ($orcamentoCliente['desconto_c'] ?? null) !== null && ($orcamentoCliente['total_c'] ?? null) !== null) { ?>
                    <dl class="mt-3 grid grid-cols-2 gap-3">
                        <div><dt class="text-caption text-muted">Subtotal dos itens</dt><dd><?= e($dinheiro($orcamentoCliente['subtotal_c'])) ?></dd></div>
                        <div><dt class="text-caption text-muted">Desconto geral</dt><dd><?= e($dinheiro($orcamentoCliente['desconto_c'])) ?></dd></div>
                        <div><dt class="text-caption text-muted">Total do orçamento</dt><dd><?= e($dinheiro($orcamentoCliente['total_c'])) ?></dd></div>
                    </dl>
                    <p class="mt-2 text-caption text-muted">Subtotal líquido dos descontos individuais dos itens. Estes valores não são uma cobrança formalizada.</p>
                <?php } else { ?>
                    <p class="mt-3 text-muted">Valores do orçamento indisponíveis.</p>
                <?php } ?>
                <h3 class="mt-3 text-label-md"><?= e($orcamentoCliente['situacao'] === 'Aprovado' ? 'Trabalho aprovado' : 'Itens do orçamento') ?></h3>
                <ul class="mt-2 list-disc pl-5">
                    <?php foreach ($orcamentoCliente['itens'] as $item) { ?>
                        <li><?= e($item['nome'] ?? '') ?></li>
                    <?php } ?>
                </ul>
            </section>
        <?php } ?>
        <?php if ($detalhe) { ?>
            <section class="rounded-card border border-border bg-surface p-4" aria-label="Arquivos compartilhados">
                <h2 class="text-heading-sm">Arquivos compartilhados</h2>
                <?php if ($anexos === []) { ?><p class="mt-3 text-muted">Nenhum arquivo compartilhado.</p><?php } ?>
                <ul class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Anexos compartilhados">
                    <?php foreach ($anexos as $anexo) { ?>
                        <li class="flex min-w-0 flex-col overflow-hidden rounded-card border border-border bg-surface">
                            <?php $this->load->view('trifase/miniatura', ['nomeMiniatura' => $anexo['nome'], 'urlMiniatura' => $anexo['miniatura'], 'urlImagem' => $anexo['imagem'], 'urlDownload' => $anexo['url'], 'urlVideo' => $anexo['video'], 'extensaoMiniatura' => $anexo['extensao']]); ?>
                            <div class="flex flex-col gap-2 p-3">
                                <p class="text-label-md"><?= e($anexo['nome']) ?></p>
                                <a class="underline" href="<?= e($anexo['url']) ?>"><?= e('Baixar ' . $anexo['nome']) ?></a>
                            </div>
                        </li>
                    <?php } ?>
                </ul>
            </section>
        <?php } ?>
    </section>
    <p class="text-caption text-muted">Este link é privado. Compartilhe apenas com pessoas autorizadas.</p>
</main>
<?php if ($detalhe && ! empty($noncePublico)) { ?>
    <?php $this->load->view('trifase/galeria'); ?>
    <?php $this->load->view('trifase/video'); ?>
<?php } ?>
</body>
</html>
