<?php
/**
 * Entrega e situação financeira no cupom de 80 mm.
 * Somente total, pago, saldo e situação — sem custos ou notas internas.
 *
 * @var bool        $mostrarEntrega
 * @var object|null $entregaImpressao
 * @var array|null  $financeiroImpressao
 */
$mostrarEntrega = $mostrarEntrega ?? false;
$entregaImpressao = $entregaImpressao ?? null;
$financeiroImpressao = $financeiroImpressao ?? null;
?>
<?php if ($mostrarEntrega) { ?>
    <div class="mt-1 text-xs"><b>Entrega:</b> <?= e($entregaImpressao !== null ? date('d/m/Y', strtotime($entregaImpressao->entregue_em)) : 'Não registrada') ?></div>
<?php } ?>
<?php if ($financeiroImpressao !== null) { ?>
    <?php require_once APPPATH . 'helpers/trifase_financeiro_helper.php'; ?>
    <div class="mt-1 text-xs">
        <?php foreach (trifaseFinanceiroLinhasCliente($financeiroImpressao) as $rotulo => $centavos) { ?>
            <b><?= e($rotulo === 'Saldo a pagar' ? 'Saldo:' : $rotulo . ':') ?></b> <?= e(dinheiro($centavos / 100)) ?>
        <?php } ?>
    </div>
    <div class="text-xs"><b>Situação:</b> <?= e($financeiroImpressao['situacao']) ?></div>
<?php } ?>
