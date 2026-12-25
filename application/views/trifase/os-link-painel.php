<?php
/**
 * Painel Link público: gerar, copiar, renovar e revogar (com confirmação). O link público não é bloco da página: é gerenciado só aqui, pela barra fixa.
 *
 * @var object      $os
 * @var object|null $pilotoLink
 * @var string|null $pilotoUrlPublica
 */
$idLinkOs = (int) $os->idOs;
?>
<?= component('pill-status', ['label' => ($pilotoLink ?? null) !== null ? 'Link ativo' : 'Sem link ativo', 'variant' => ($pilotoLink ?? null) !== null ? 'success' : 'neutral']) ?>
<?php if (($pilotoUrlPublica ?? null) !== null) { ?>
    <div class="trifase-os-links-itens mt-3">
        <?= component('link', ['label' => 'Abrir link', 'href' => $pilotoUrlPublica, 'attrs' => ['target' => '_blank', 'rel' => 'noopener noreferrer']]) ?>
        <?= component('link', ['label' => 'Compartilhar no WhatsApp', 'href' => 'https://wa.me/?text=' . rawurlencode('Acompanhe sua OS: ' . $pilotoUrlPublica), 'attrs' => ['target' => '_blank', 'rel' => 'noopener noreferrer']]) ?>
    </div>
<?php } ?>
<?php if (($pilotoLink ?? null) === null) { ?>
    <p class="text-muted">O link mostra ao cliente somente esta OS, os anexos que você marcar como públicos e o orçamento publicado.</p>
    <form class="mt-4" method="post" action="<?= e(site_url('trifase/gerar/' . $idLinkOs)) ?>">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="voltar" value="resumo">
        <?= component('button', ['label' => 'Gerar link público', 'type' => 'submit']) ?>
    </form>
<?php } else { ?>
    <div class="grid min-w-0 gap-3">
        <div class="grid min-w-0 gap-3">
            <p class="text-muted">Somente esta OS, anexos autorizados e orçamento publicado.</p>
            <p><?= e('Válido até ' . date('d/m/Y', (int) $pilotoLink->expira_em)) ?></p>
            <?php if (($pilotoUrlPublica ?? null) !== null) { ?>
                <label for="piloto-link-publico" class="text-label-md text-text">Endereço para o cliente</label>
                <input id="piloto-link-publico" readonly value="<?= e($pilotoUrlPublica) ?>" class="w-full min-w-0 rounded-sm border border-input bg-field p-3 text-body-md text-text">
                <div><?= component('button', ['label' => 'Copiar link', 'icon' => 'copy', 'variant' => 'outline', 'attrs' => ['data-copiar' => 'piloto-link-publico', 'data-copiar-mensagem' => 'Link copiado.']]) ?></div>
            <?php } else { ?>
                <p class="text-muted">Este link antigo não pode ser recuperado. Se você perdeu o endereço, revogue o link e gere outro.</p>
            <?php } ?>
            <div class="trifase-os-links-itens">
                <?php foreach (['renovar' => 'Renovar validade', 'revogar' => 'Revogar link'] as $acaoLink => $rotuloLink) { ?>
                    <form id="<?= e('piloto-link-' . $acaoLink) ?>" method="post" action="<?= e(site_url('trifase/' . $acaoLink . '/' . $idLinkOs)) ?>">
                        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                        <input type="hidden" name="voltar" value="resumo">
                        <?= component('button', ['label' => $rotuloLink, 'variant' => 'outline', 'type' => $acaoLink === 'revogar' ? 'button' : 'submit', 'attrs' => $acaoLink === 'revogar' ? ['data-modal-abrir' => 'piloto-revogar-link'] : []]) ?>
                    </form>
                <?php } ?>
            </div>
        </div>
    </div>
    <?= component('modal-confirm', ['id' => 'piloto-revogar-link', 'title' => 'Revogar link público?', 'message' => 'O endereço enviado ao cliente deixará de funcionar. Os anexos continuam guardados na OS.', 'confirm_label' => 'Revogar link', 'confirm_attrs' => ['form' => 'piloto-link-revogar']]) ?>
<?php } ?>
