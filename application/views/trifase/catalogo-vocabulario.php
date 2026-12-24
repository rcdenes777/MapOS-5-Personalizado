<?php $grupos = Trifase_catalogo_model::GRUPOS; ?>
<div class="grid min-w-0 gap-5 py-4">
    <header>
        <h1 class="text-heading-xl text-text">Listas do catálogo</h1>
        <p class="mt-2 text-body-md text-muted">Acrescente categorias, tipos, tecnologias, aplicações e funções sem alterar o sistema. Desativar uma opção só a retira das novas escolhas; referências e OS que a usam não mudam.</p>
    </header>
    <?= component('link', ['label' => 'Voltar ao catálogo', 'href' => site_url('trifase_cadastros/catalogo')]) ?>
    <?php if ($erroVocabulario !== null) { ?><?= component('alert', ['variant' => 'danger', 'message' => $erroVocabulario]) ?><?php } ?>
    <form method="post" action="<?= e(site_url('trifase_cadastros/vocabulario')) ?>" class="grid items-end gap-3 rounded-card border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <?= component('select', ['name' => 'grupo', 'label' => 'Lista', 'options' => $grupos, 'required' => true]) ?>
        <?= component('input', ['name' => 'rotulo', 'label' => 'Nome da nova opção', 'required' => true, 'attrs' => ['maxlength' => 80]]) ?>
        <?= component('select', ['name' => 'categoria_chave', 'label' => 'Vale para a categoria', 'options' => ['' => 'Todas'] + $categoriasVocabulario, 'help' => 'Não se aplica à lista de categorias.']) ?>
        <?= component('button', ['label' => 'Adicionar', 'type' => 'submit']) ?>
    </form>
    <?php foreach ($grupos as $chaveGrupo => $nomeGrupo) { ?>
        <section class="rounded-card border border-border bg-surface p-4" aria-labelledby="<?= e('voc-' . $chaveGrupo) ?>">
            <h2 id="<?= e('voc-' . $chaveGrupo) ?>" class="text-heading-sm text-text"><?= e($nomeGrupo) ?></h2>
            <ul class="mt-3 grid gap-2">
                <?php foreach ($itensVocabulario as $item) {
                    if ($item->grupo !== $chaveGrupo) {
                        continue;
                    } ?>
                    <li class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2">
                        <span class="min-w-0 break-words text-body-md text-text"><?= e($item->rotulo . ($item->categoria_chave !== null ? ' · ' . ($categoriasVocabulario[$item->categoria_chave] ?? $item->categoria_chave) : '') . ((int) $item->ativo ? '' : ' (desativada)')) ?></span>
                        <form method="post" action="<?= e(site_url('trifase_cadastros/vocabulario')) ?>">
                            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                            <input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?= e((int) $item->id) ?>"><input type="hidden" name="ativo" value="<?= e((int) $item->ativo ? '0' : '1') ?>">
                            <?= component('button', ['label' => (int) $item->ativo ? 'Desativar' : 'Reativar', 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit']) ?>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>
</div>
