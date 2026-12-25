<?php
/**
 * Bloco 7: link público, em resumo (como no protótipo): estado e um botão largo para gerar ou gerenciar. A operação completa
 * (gerar, copiar, renovar, revogar) fica no painel "Link público" (os-link-painel.php).
 *
 * @var object      $os
 * @var object|null $pilotoLink
 * @var string|null $pilotoUrlPublica
 */
$linkAtivo = ($pilotoLink ?? null) !== null;
?>
<p><?= component('pill-status', ['label' => $linkAtivo ? 'Link ativo' : 'Sem link ativo', 'variant' => $linkAtivo ? 'success' : 'neutral']) ?><?php if ($linkAtivo) { ?> <span class="text-muted"><?= e('Válido até ' . date('d/m/Y', (int) $pilotoLink->expira_em)) ?></span><?php } ?></p>
<?php if (($pilotoUrlPublica ?? null) !== null) { ?>
    <div class="os-ref-acoes">
        <?= component('link', ['label' => 'Abrir link', 'href' => $pilotoUrlPublica, 'attrs' => ['target' => '_blank', 'rel' => 'noopener noreferrer']]) ?>
        <?= component('link', ['label' => 'Compartilhar no WhatsApp', 'href' => 'https://wa.me/?text=' . rawurlencode('Acompanhe sua OS: ' . $pilotoUrlPublica), 'attrs' => ['target' => '_blank', 'rel' => 'noopener noreferrer']]) ?>
    </div>
<?php } ?>
<button type="button" class="os-ref-largo os-ref-botao" data-modal-abrir="os-dlg-link">Gerar / gerenciar link público</button>
