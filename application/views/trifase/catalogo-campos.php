<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * "Informações técnicas complementares": opcionais, expansíveis, nunca exigidas no cadastro rápido da OS.
 * Usado na Nova OS, na identificação da OS, na troca em garantia e no cadastro individual de referência.
 *
 * @var string  $prefixoCampos      '' ou equipamento_
 * @var string  $idCampos
 * @var array   $valoresCampos      revisao, linha, tipo_id, atributos (id => valor)
 * @var bool    $abertoCampos
 * @var bool    $exigirCampos       cadastro técnico completo (obrigatórios configurados passam a valer)
 */
$p = $prefixoCampos ?? '';
$i = $idCampos ?? 'cat';
$valoresCampos = $valoresCampos ?? [];
$v = static fn (string $campo): string => is_scalar($valoresCampos[$campo] ?? null) ? (string) $valoresCampos[$campo] : '';
?>
<details class="min-w-0 rounded-card border border-border p-3" data-catalogo-campos <?= e(($abertoCampos ?? false) ? 'open' : '') ?>>
    <summary class="cursor-pointer text-label-md text-text">Informações técnicas complementares</summary>
    <div class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">
        <?= component('input', ['name' => $p . 'revisao', 'id' => $i . '-revisao', 'label' => 'Revisão', 'value' => $v('revisao'), 'help' => 'Revisões diferentes são cadastros diferentes.', 'attrs' => ['maxlength' => 40]]) ?>
        <?= component('input', ['name' => $p . 'linha', 'id' => $i . '-linha', 'label' => 'Linha / Família', 'value' => $v('linha'), 'attrs' => ['maxlength' => 100]]) ?>
        <?php if (trifaseCatalogoTecnicoDisponivel($this->db ?? null)) { ?>
            <?php $this->load->view('trifase/catalogo-tecnico', ['prefixoTecnico' => $p, 'idTecnico' => $i, 'tipoTecnico' => $v('tipo_id'),
                'valoresTecnico' => is_array($valoresCampos['atributos'] ?? null) ? $valoresCampos['atributos'] : [], 'exigirTecnico' => ! empty($exigirCampos)]); ?>
        <?php } ?>
    </div>
</details>
