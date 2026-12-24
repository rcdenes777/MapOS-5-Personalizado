<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Novo equipamento ou placa: quatro blocos, na ordem em que o técnico identifica o item na bancada.
 * Só o tipo de equipamento e a marca são obrigatórios (além do que o administrador configurar como obrigatório para o tipo).
 */
$v = static fn (string $campo): string => is_scalar($valoresNovo[$campo] ?? null) ? (string) $valoresNovo[$campo] : '';
$tipoNovo = $v('tipo_id') === '' ? null : (int) $v('tipo_id');
$extrasNovo = is_array($valoresNovo['extras'] ?? null) ? $valoresNovo['extras'] : [];
$atributosNovo = is_array($valoresNovo['atributos'] ?? null) ? $valoresNovo['atributos'] : [];
$escolhasNovo = ['' => 'Escolha o tipo'] + trifaseCatalogoTipos($this->db, $tipoNovo);
$abertoComplementar = $v('observacoes') !== '' || ! empty($complementarPreenchido);
?>
<div class="grid min-w-0 gap-5 py-4" data-catalogo-tecnico data-url="<?= e(site_url('trifase_cadastros/campos')) ?>" data-modelo-id="" data-prefixo="attr" data-id-base="novo-attr" data-exigir="1" <?= js_module('trifase/catalogo-tecnico') ?>>
    <header>
        <h1 class="text-heading-xl text-text">Novo equipamento ou placa</h1>
        <p class="mt-2 text-body-md text-muted">Preencha só o que souber. Tipo e marca bastam; os códigos e as características podem ser completados depois.</p>
    </header>
    <?= component('link', ['label' => 'Voltar ao cadastro de equipamentos e placas', 'href' => site_url('trifase_cadastros/catalogo')]) ?>
    <?php if ($erroNovo !== null) { ?><?= component('alert', ['variant' => 'danger', 'message' => $erroNovo]) ?><?php } ?>
    <?php if ($parecidosNovo !== []) { ?>
        <section class="rounded-card border border-border bg-surface p-4" aria-label="Cadastros equivalentes">
            <h2 class="text-heading-sm text-text">Cadastros equivalentes já existentes</h2>
            <ul class="mt-3 grid gap-2">
                <?php foreach ($parecidosNovo as $parecido) { ?>
                    <li><?= component('link', ['label' => trifaseCatalogoRotulo($parecido), 'href' => site_url('trifase_cadastros/modelo/' . (int) $parecido->id)]) ?></li>
                <?php } ?>
            </ul>
            <p class="mt-3 text-caption text-muted">Use o cadastro existente. Se este for realmente outro equipamento (por exemplo, mesmo código e revisão, mas firmware ou aplicação diferentes), descreva a diferença no campo que apareceu abaixo e salve de novo.</p>
        </section>
    <?php } ?>
    <form method="post" action="<?= e(site_url('trifase_cadastros/novo')) ?>" class="grid min-w-0 gap-6 rounded-card border border-border bg-surface p-4 sm:p-6" novalidate <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="grid min-w-0 gap-4 sm:grid-cols-2" aria-labelledby="novo-bloco-1">
            <h2 id="novo-bloco-1" class="text-heading-sm text-text sm:col-span-2">1. Identificação básica</h2>
            <div class="sm:col-span-2"><?= component('select', ['name' => 'tipo_id', 'id' => 'novo-tipo-equipamento', 'label' => 'Tipo de equipamento', 'selected' => $v('tipo_id'), 'options' => $escolhasNovo, 'required' => true, 'attrs' => ['data-catalogo-tipo' => true],
                'help' => 'As listas de tipos e atributos são configuradas em "Tipos e atributos".']) ?></div>
            <?= component('input', ['name' => 'marca', 'id' => 'novo-marca', 'label' => 'Marca', 'value' => $v('marca'), 'required' => true, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
            <?= component('input', ['name' => 'linha', 'id' => 'novo-linha', 'label' => 'Linha / Família', 'value' => $v('linha'), 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
        </section>

        <section class="grid min-w-0 gap-4 border-t border-border pt-5" aria-labelledby="novo-bloco-2">
            <h2 id="novo-bloco-2" class="text-heading-sm text-text">2. Códigos de identificação</h2>
            <?= component('input', ['name' => 'codigo_pn', 'id' => 'novo-codigo-pn', 'label' => 'Part Number (P/N)', 'value' => $v('codigo_pn'), 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
            <?= component('input', ['name' => 'codigo_pcb', 'id' => 'novo-codigo-pcb', 'label' => 'Código PCB / Chassi', 'value' => $v('codigo_pcb'), 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
            <?= component('input', ['name' => 'codigo_modelo_placa', 'id' => 'novo-codigo-modelo-placa', 'label' => 'Código do modelo da placa', 'value' => $v('codigo_modelo_placa'),
                'help' => 'Não é o modelo comercial do aparelho completo. Nenhum código é obrigatório; a pesquisa ignora hífen, espaço e maiúsculas e o texto original é guardado.', 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
            <div class="grid min-w-0 gap-3" data-codigos-extras>
                <?php foreach (array_values($extrasNovo) as $n => $extraNovo) {
                    $this->load->view('trifase/catalogo-codigo-extra', ['indiceExtra' => (string) ($n + 1), 'tipoExtra' => (string) ($extraNovo['tipo'] ?? ''), 'valorExtra' => (string) ($extraNovo['valor'] ?? '')]);
                } ?>
            </div>
            <template data-modelo-codigo><?php $this->load->view('trifase/catalogo-codigo-extra', ['indiceExtra' => '__i__', 'tipoExtra' => '', 'valorExtra' => '']); ?></template>
            <?= component('button', ['label' => 'Adicionar outro código', 'icon' => 'plus', 'variant' => 'outline', 'attrs' => ['data-adicionar-codigo' => true]]) ?>
        </section>

        <section class="grid min-w-0 gap-4 border-t border-border pt-5 sm:grid-cols-2" aria-labelledby="novo-bloco-3">
            <h2 id="novo-bloco-3" class="text-heading-sm text-text sm:col-span-2">3. Características técnicas</h2>
            <p class="text-caption text-muted sm:col-span-2">Campos apresentados conforme o tipo de equipamento.</p>
            <div class="contents" data-catalogo-atributos data-grupo="tecnica" aria-live="polite">
                <?php $this->load->view('trifase/catalogo-atributos', ['tipoAtributos' => $tipoNovo, 'valoresAtributos' => $atributosNovo, 'prefixoAtributos' => 'attr', 'idAtributos' => 'novo-attr', 'grupoAtributos' => 'tecnica', 'exigirAtributos' => true]); ?>
            </div>
            <?= component('input', ['name' => 'revisao', 'id' => 'novo-revisao', 'label' => 'Revisão', 'value' => $v('revisao'), 'help' => 'Revisões diferentes são cadastros diferentes.', 'attrs' => ['maxlength' => 40, 'autocomplete' => 'off']]) ?>
        </section>

        <?php if (! empty($mostrarVariante)) { ?>
            <section class="grid min-w-0 gap-4 rounded-card border border-border p-4 sm:grid-cols-2" aria-labelledby="novo-variante">
                <h2 id="novo-variante" class="text-heading-sm text-text sm:col-span-2">É uma variante de um cadastro existente?</h2>
                <?= component('input', ['name' => 'variante', 'id' => 'novo-variante-diferenca', 'label' => 'Diferença desta variante', 'value' => $v('variante'), 'help' => 'Ex.: firmware, EEPROM, parâmetros ou aplicação diferentes.', 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('input', ['name' => 'justificativa_variante', 'id' => 'novo-variante-justificativa', 'label' => 'Justificativa da variante', 'value' => $v('justificativa_variante'), 'attrs' => ['maxlength' => 2000]]) ?>
            </section>
        <?php } ?>

        <details class="min-w-0 border-t border-border pt-5" <?= e($abertoComplementar ? 'open' : '') ?>>
            <summary class="cursor-pointer text-heading-sm text-text">4. Informações complementares</summary>
            <div class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2">
                <div class="contents" data-catalogo-atributos data-grupo="complementar" aria-live="polite">
                    <?php $this->load->view('trifase/catalogo-atributos', ['tipoAtributos' => $tipoNovo, 'valoresAtributos' => $atributosNovo, 'prefixoAtributos' => 'attr', 'idAtributos' => 'novo-attr', 'grupoAtributos' => 'complementar', 'exigirAtributos' => true]); ?>
                </div>
                <div class="sm:col-span-2"><?= component('textarea', ['name' => 'observacoes', 'id' => 'novo-observacoes', 'label' => 'Observações', 'value' => $v('observacoes'), 'attrs' => ['maxlength' => 5000, 'rows' => 3]]) ?></div>
            </div>
        </details>

        <div class="flex flex-wrap items-center gap-3">
            <?= component('button', ['label' => 'Cadastrar equipamento ou placa', 'type' => 'submit']) ?>
            <p class="text-caption text-muted">* Campos obrigatórios. Número de série, selo de garantia e cliente pertencem à unidade recebida, na OS.</p>
        </div>
    </form>
</div>
