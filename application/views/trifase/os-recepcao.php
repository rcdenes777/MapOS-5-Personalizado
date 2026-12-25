<?php
/**
 * Bloco 2: recepção do equipamento. Os dados e o defeito ficam no trecho "pilotorecepcao" (com a edição local); as fotografias,
 * em outro trecho, para uma edição não derrubar a outra.
 *
 * @var object $os
 */
$podeFotografar = (bool) ($pode['editar_tecnico'] ?? false);
?>
<section class="os-ref-bloco" id="os-recepcao" aria-labelledby="os-ref-recepcao">
    <h2 id="os-ref-recepcao">2. Recepção do equipamento</h2>
    <div data-os-parte="pilotorecepcao"><?php $this->load->view('trifase/os-recepcao-dados'); ?></div>
    <h3>Fotografias da recepção</h3>
    <div data-os-parte="pilotofotos"><?php $this->load->view('trifase/os-fotos'); ?></div>
    <?php if ($podeFotografar) { ?>
        <form method="post" action="<?= e(site_url('os/anexar')) ?>" enctype="multipart/form-data" novalidate hidden data-os-acao="anexo" data-os-limpar data-ref-fotos>
            <input type="hidden" name="idOs" value="<?= e((int) $os->idOs) ?>">
            <input type="file" id="os-fotos-arquivos" name="userfile[]" accept="image/*" multiple tabindex="-1" aria-label="Escolher fotografias">
        </form>
        <button type="button" class="os-ref-largo os-ref-botao" data-ref-fotografar="os-fotos-arquivos"><?= icon('camera', ['class' => 'size-4']) ?>Adicionar fotografia</button>
    <?php } ?>
</section>
