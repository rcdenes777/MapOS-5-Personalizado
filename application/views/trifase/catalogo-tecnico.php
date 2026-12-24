<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Tipo de equipamento + atributos do tipo (carregados sem recarregar a página quando o tipo muda). Usado nas telas de OS,
 * onde os atributos ficam todos juntos num só contêiner.
 *
 * @var string              $prefixoTecnico  '' ou equipamento_
 * @var string              $idTecnico
 * @var int|string|null     $tipoTecnico
 * @var array<int, mixed>   $valoresTecnico
 * @var bool                $leituraTecnico
 * @var bool                $exigirTecnico
 * @var int|string|null     $modeloTecnico   referência já gravada: ao trocar de tipo, os valores guardados daquele tipo voltam aos campos
 */
$prefixoTecnico = $prefixoTecnico ?? '';
$idTecnico = $idTecnico ?? 'tec';
$tipoEscolhido = isset($tipoTecnico) && $tipoTecnico !== '' && $tipoTecnico !== null ? (int) $tipoTecnico : null;
$tiposTecnico = trifaseCatalogoTipos($this->db ?? null, $tipoEscolhido);
?>
<div class="grid min-w-0 gap-3 sm:col-span-2" data-catalogo-tecnico data-url="<?= e(site_url('trifase_cadastros/campos')) ?>" data-modelo-id="<?= e((string) ($modeloTecnico ?? '')) ?>"
     data-prefixo="<?= e($prefixoTecnico . 'attr') ?>" data-id-base="<?= e($idTecnico . '-attr') ?>" data-exigir="<?= e(! empty($exigirTecnico) ? '1' : '0') ?>">
    <?= component('select', ['name' => $prefixoTecnico . 'tipo_id', 'id' => $idTecnico . '-tipo-equipamento', 'label' => 'Tipo de equipamento', 'selected' => $tipoEscolhido === null ? '' : (string) $tipoEscolhido,
        'options' => ['' => 'Não informado'] + $tiposTecnico, 'disabled' => ! empty($leituraTecnico), 'attrs' => ['data-catalogo-tipo' => true],
        'help' => 'Opcional. Define quais atributos técnicos aparecem abaixo.']) ?>
    <div class="grid min-w-0 gap-3 sm:grid-cols-2" data-catalogo-atributos data-grupo="" aria-live="polite">
        <?php $this->load->view('trifase/catalogo-atributos', ['tipoAtributos' => $tipoEscolhido, 'valoresAtributos' => $valoresTecnico ?? [], 'prefixoAtributos' => $prefixoTecnico . 'attr',
            'idAtributos' => $idTecnico . '-attr', 'leituraAtributos' => ! empty($leituraTecnico), 'exigirAtributos' => ! empty($exigirTecnico)]); ?>
    </div>
</div>
