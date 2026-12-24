<div class="grid min-w-0 gap-5 py-4" <?= js_module('trifase/catalogo-tecnico') ?>>
    <header>
        <h1 class="text-heading-xl text-text">Nova referência técnica</h1>
        <p class="mt-2 text-body-md text-muted">Só marca e código são obrigatórios, além dos atributos que o administrador marcar como obrigatórios para o tipo escolhido. Não informe o que não souber.</p>
    </header>
    <?= component('link', ['label' => 'Voltar ao catálogo', 'href' => site_url('trifase_cadastros/catalogo')]) ?>
    <?php if ($erroNovo !== null) { ?><?= component('alert', ['variant' => 'danger', 'message' => $erroNovo]) ?><?php } ?>
    <?php if ($parecidosNovo !== []) { ?>
        <section class="rounded-card border border-border bg-surface p-4" aria-label="Referências equivalentes">
            <h2 class="text-heading-sm text-text">Referências equivalentes já cadastradas</h2>
            <ul class="mt-3 grid gap-2">
                <?php foreach ($parecidosNovo as $parecido) { ?>
                    <li><?= component('link', ['label' => '#' . (int) $parecido->id . ' · ' . $parecido->marca . ' · ' . $parecido->modelo . ($parecido->revisao !== '' ? ' · ' . $parecido->revisao : ''), 'href' => site_url('trifase_cadastros/modelo/' . (int) $parecido->id)]) ?></li>
                <?php } ?>
            </ul>
            <p class="mt-3 text-caption text-muted">Use a referência existente. Se esta for outra variante, abra "Informações técnicas complementares", descreva a diferença e a justificativa e salve de novo.</p>
        </section>
    <?php } ?>
    <form method="post" action="<?= e(site_url('trifase_cadastros/novo')) ?>" class="grid min-w-0 gap-4 rounded-card border border-border bg-surface p-4 sm:p-6" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <?= component('select', ['name' => 'tipo', 'id' => 'novo-tipo', 'label' => 'O que foi recebido', 'selected' => $valoresNovo['tipo'], 'options' => ['placa' => 'Placa eletrônica', 'celular' => 'Celular', 'outro' => 'Outro equipamento'], 'required' => true]) ?>
        <?= component('input', ['name' => 'marca', 'id' => 'novo-marca', 'label' => 'Marca', 'value' => $valoresNovo['marca'], 'required' => true, 'attrs' => ['maxlength' => 100]]) ?>
        <?= component('input', ['name' => 'modelo', 'id' => 'novo-modelo', 'label' => 'Código principal ou modelo', 'value' => $valoresNovo['modelo'], 'required' => true, 'help' => 'O código original é guardado exatamente como digitado.', 'attrs' => ['maxlength' => 160]]) ?>
        <?php $this->load->view('trifase/catalogo-campos', ['prefixoCampos' => '', 'idCampos' => 'novo', 'valoresCampos' => $valoresNovo, 'exigirCampos' => true,
            'abertoCampos' => true, 'mostrarTipoCodigo' => true]); ?>
        <?= component('button', ['label' => 'Cadastrar referência', 'type' => 'submit']) ?>
    </form>
</div>
