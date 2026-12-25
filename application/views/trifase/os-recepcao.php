<?php
/**
 * Bloco 2: recepção do equipamento (dados da unidade e da entrada, defeito relatado pelo cliente e fotografias).
 * IMEI só aparece em aparelho recebido como celular ou quando já foi informado.
 *
 * @var object      $os
 * @var object|null $pilotoEquipamento
 */
$equipamentoRecepcao = $pilotoEquipamento ?? null;
$camposRecepcao = $equipamentoRecepcao !== null ? trifaseOsReferenciaCampos($this->db, $equipamentoRecepcao) : null;
$informado = static fn (mixed $valor): string => is_string($valor) && trim($valor) !== '' ? trim($valor) : 'Não informado';
$podeFotografar = (bool) ($pode['editar_tecnico'] ?? false);
$defeitoRecepcao = trim(strip_tags((string) $os->defeito)) !== '' ? osTextoExibicao($os->defeito) : null;
?>
<section class="os-ref-bloco" id="os-recepcao" aria-labelledby="os-ref-recepcao">
    <h2 id="os-ref-recepcao">2. Recepção do equipamento</h2>
    <?php if ($equipamentoRecepcao !== null) { ?>
        <dl class="os-ref-grade">
            <div><dt>Selo de garantia</dt><dd><?= e($informado($equipamentoRecepcao->selo)) ?></dd></div>
            <div><dt>Número de série</dt><dd><?= e($informado($equipamentoRecepcao->serie)) ?></dd></div>
            <?php if ($camposRecepcao['imei']) { ?>
                <div><dt>IMEI</dt><dd><?= e($informado($equipamentoRecepcao->imei)) ?></dd></div>
            <?php } ?>
            <div><dt>Acessórios recebidos</dt><dd class="whitespace-pre-wrap break-words"><?= e($informado($equipamentoRecepcao->itens_recebidos)) ?></dd></div>
            <div><dt>Estado na entrada</dt><dd class="whitespace-pre-wrap break-words"><?= e($informado($equipamentoRecepcao->estado_entrada)) ?></dd></div>
        </dl>
    <?php } ?>
    <div class="os-ref-destaque">
        <small>Defeito relatado pelo cliente</small>
        <strong class="<?= $defeitoRecepcao === null ? 'text-muted' : '' ?>"><?= componenteConteudo($defeitoRecepcao ?? 'Não informado') ?></strong>
    </div>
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
