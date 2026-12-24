<?php
$csrfNome = $this->security->get_csrf_token_name();
$csrfValor = $this->security->get_csrf_hash();
$acaoTipos = site_url('trifase_cadastros/tipos' . ($tipoEscolhido ? '?tipo=' . (int) $tipoEscolhido : ''));
$ocultos = static function (string $acao, array $extra = []) use ($csrfNome, $csrfValor): void {
    foreach ([$csrfNome => $csrfValor, 'acao' => $acao] + $extra as $nome => $valor) {
        echo '<input type="hidden" name="', e((string) $nome), '" value="', e((string) $valor), '">';
    }
};
$tiposDeDado = Trifase_catalogo_atributo_model::TIPOS_DADO;
$secoes = ['tecnica' => 'Características técnicas', 'complementar' => 'Informações complementares'];
$recebidos = ['outro' => 'Outro equipamento', 'placa' => 'Placa eletrônica', 'celular' => 'Celular'];
?>
<div class="grid min-w-0 gap-5 py-4">
    <header>
        <h1 class="text-heading-xl text-text">Tipos e atributos</h1>
        <p class="mt-2 text-body-md text-muted">Cadastre categorias, tipos de equipamento e os atributos técnicos de cada tipo, sem alterar o sistema. Desativar só retira da escolha: referências e OS que já usam não mudam.</p>
    </header>
    <?= component('link', ['label' => 'Voltar ao catálogo', 'href' => site_url('trifase_cadastros/catalogo')]) ?>
    <?php if ($erroTipos !== null) { ?><?= component('alert', ['variant' => 'danger', 'message' => $erroTipos]) ?><?php } ?>

    <section class="rounded-card border border-border bg-surface p-4" aria-labelledby="cfg-categorias">
        <h2 id="cfg-categorias" class="text-heading-sm text-text">Categorias e tipos de equipamento</h2>
        <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?> class="mt-3 grid items-end gap-3 sm:grid-cols-[1fr_auto]">
            <?php $ocultos('categoria'); ?>
            <?= component('input', ['name' => 'rotulo', 'id' => 'cfg-categoria-nome', 'label' => 'Nova categoria', 'required' => true, 'attrs' => ['maxlength' => 80]]) ?>
            <?= component('button', ['label' => 'Adicionar categoria', 'type' => 'submit', 'variant' => 'outline']) ?>
        </form>
        <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?> class="mt-3 grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
            <?php $ocultos('tipo'); ?>
            <?= component('input', ['name' => 'rotulo', 'id' => 'cfg-tipo-nome', 'label' => 'Novo tipo de equipamento', 'required' => true, 'attrs' => ['maxlength' => 80]]) ?>
            <?= component('select', ['name' => 'recebido', 'id' => 'cfg-tipo-recebido', 'label' => 'Costuma ser recebido como', 'options' => $recebidos, 'help' => 'Só classifica o item físico na OS (placa, celular ou outro).']) ?>
            <?= component('select', ['name' => 'categoria_chave', 'id' => 'cfg-tipo-categoria', 'label' => 'Categoria', 'required' => true, 'options' => ['' => 'Escolha'] + array_column(array_filter($linhasCategorias, static fn ($c) => (int) $c->ativo === 1), 'rotulo', 'chave')]) ?>
            <?= component('button', ['label' => 'Adicionar tipo', 'type' => 'submit', 'variant' => 'outline']) ?>
        </form>
        <ul class="mt-4 grid gap-2">
            <?php foreach ($tiposConfig as $tipoConfig) { ?>
                <li class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-2">
                    <span class="min-w-0 break-words text-body-md text-text"><?= e(($tipoConfig->categoria_rotulo ?? '') . ' · ' . $tipoConfig->rotulo . ((int) $tipoConfig->ativo ? '' : ' (desativado)')) ?></span>
                    <span class="flex flex-wrap gap-2">
                        <?= component('button', ['label' => 'Atributos', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('trifase_cadastros/tipos?tipo=' . (int) $tipoConfig->id)]) ?>
                        <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?>>
                            <?php $ocultos('vocabulo_alternar', ['id' => (int) $tipoConfig->id, 'ativo' => (int) $tipoConfig->ativo ? '0' : '1']); ?>
                            <?= component('button', ['label' => (int) $tipoConfig->ativo ? 'Desativar' : 'Reativar', 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit']) ?>
                        </form>
                    </span>
                </li>
            <?php } ?>
        </ul>
    </section>

    <?php if ($tipoEscolhido !== null) { ?>
        <?php $tipoAtualConfig = array_values(array_filter($tiposConfig, static fn ($t) => (int) $t->id === $tipoEscolhido))[0]; ?>
        <section class="rounded-card border border-border bg-surface p-4" aria-labelledby="cfg-atributos">
            <h2 id="cfg-atributos" class="text-heading-sm text-text">Atributos de <?= e($tipoAtualConfig->rotulo) ?></h2>
            <p class="mt-1 text-caption text-muted">Todos são opcionais, a menos que você marque "obrigatório" (vale no cadastro técnico completo, nunca no cadastro rápido da OS). Código PCB, Part Number, marca e revisão já têm campos próprios: não repita aqui.</p>
            <ul class="mt-4 grid gap-3">
                <?php foreach ($definicoesConfig as $definicaoConfig) { ?>
                    <?php $idConfig = (int) $definicaoConfig->id;
                    $emUso = (int) ($usoAtributos[$idConfig] ?? 0) > 0; ?>
                    <li class="min-w-0 rounded-card border border-border p-3">
                        <p class="break-words text-body-md text-text"><?= e($definicaoConfig->rotulo . ' · ' . ($tiposDeDado[$definicaoConfig->tipo_dado] ?? $definicaoConfig->tipo_dado) . ($definicaoConfig->unidade ? ' (' . $definicaoConfig->unidade . ')' : '') . ((int) $definicaoConfig->ativo ? '' : ' · desativado')) ?></p>
                        <p class="text-caption text-muted"><?= e(implode(' · ', array_filter([$secoes[$definicaoConfig->grupo] ?? $definicaoConfig->grupo, (int) $definicaoConfig->multiplo ? 'admite vários valores' : null, (int) $definicaoConfig->obrigatorio ? 'obrigatório' : 'opcional', (int) $definicaoConfig->filtravel ? 'aparece nos filtros' : null, $emUso ? $usoAtributos[$idConfig] . ' valores gravados' : 'sem valores']))) ?></p>
                        <details class="mt-2"><summary class="cursor-pointer text-label-md text-text">Editar</summary>
                            <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?> class="mt-2 grid min-w-0 gap-3 sm:grid-cols-2">
                                <?php $ocultos('atributo_editar', ['id' => $idConfig]); ?>
                                <?= component('input', ['name' => 'rotulo', 'id' => 'cfg-atr-nome-' . $idConfig, 'label' => 'Nome', 'value' => $definicaoConfig->rotulo, 'required' => true, 'attrs' => ['maxlength' => 80]]) ?>
                                <?= component('input', ['name' => 'ordem', 'id' => 'cfg-atr-ordem-' . $idConfig, 'label' => 'Ordem de apresentação', 'value' => (string) $definicaoConfig->ordem, 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 7]]) ?>
                                <?= component('select', ['name' => 'grupo', 'id' => 'cfg-atr-grupo-' . $idConfig, 'label' => 'Seção do formulário', 'selected' => $definicaoConfig->grupo, 'options' => $secoes]) ?>
                                <?php if (! $emUso) { ?>
                                    <?= component('select', ['name' => 'tipo_dado', 'id' => 'cfg-atr-dado-' . $idConfig, 'label' => 'Tipo de dado', 'selected' => $definicaoConfig->tipo_dado, 'options' => $tiposDeDado]) ?>
                                    <?= component('input', ['name' => 'unidade', 'id' => 'cfg-atr-unidade-' . $idConfig, 'label' => 'Unidade (só para número)', 'value' => (string) $definicaoConfig->unidade, 'attrs' => ['maxlength' => 20]]) ?>
                                    <input type="hidden" name="multiplo_presente" value="1">
                                    <?= component('checkbox', ['name' => 'multiplo', 'id' => 'cfg-atr-multiplo-' . $idConfig, 'label' => 'Admite vários valores (só listas)', 'checked' => (bool) $definicaoConfig->multiplo]) ?>
                                <?php } else { ?>
                                    <p class="text-caption text-muted sm:col-span-2">Tipo de dado e unidade não mudam enquanto há valores gravados. Para outro formato, crie um atributo novo e desative este.</p>
                                <?php } ?>
                                <?= component('checkbox', ['name' => 'obrigatorio', 'id' => 'cfg-atr-obr-' . $idConfig, 'label' => 'Obrigatório no cadastro técnico completo', 'checked' => (bool) $definicaoConfig->obrigatorio]) ?>
                                <?= component('checkbox', ['name' => 'filtravel', 'id' => 'cfg-atr-fil-' . $idConfig, 'label' => 'Aparece nos filtros do catálogo', 'checked' => (bool) $definicaoConfig->filtravel]) ?>
                                <div class="sm:col-span-2"><?= component('button', ['label' => 'Salvar atributo', 'type' => 'submit', 'variant' => 'outline']) ?></div>
                            </form>
                        </details>
                        <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?> class="mt-2">
                            <?php $ocultos('atributo_alternar', ['id' => $idConfig, 'ativo' => (int) $definicaoConfig->ativo ? '0' : '1']); ?>
                            <?= component('button', ['label' => (int) $definicaoConfig->ativo ? 'Desativar atributo' : 'Reativar atributo', 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit']) ?>
                        </form>
                        <?php if ($definicaoConfig->tipo_dado === 'lista') { ?>
                            <ul class="mt-3 grid gap-2">
                                <?php foreach ($definicaoConfig->opcoes as $opcaoConfig) { ?>
                                    <li class="flex flex-wrap items-center justify-between gap-2 border-t border-border pt-2">
                                        <span class="min-w-0 break-words text-body-md text-text"><?= e($opcaoConfig->rotulo . ((int) $opcaoConfig->ativo ? '' : ' (desativada)')) ?></span>
                                        <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?>>
                                            <?php $ocultos('opcao_alternar', ['id' => (int) $opcaoConfig->id, 'ativo' => (int) $opcaoConfig->ativo ? '0' : '1']); ?>
                                            <?= component('button', ['label' => (int) $opcaoConfig->ativo ? 'Desativar' : 'Reativar', 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit']) ?>
                                        </form>
                                    </li>
                                <?php } ?>
                            </ul>
                            <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?> class="mt-2 grid items-end gap-3 sm:grid-cols-[1fr_auto]">
                                <?php $ocultos('opcao', ['atributo_id' => $idConfig]); ?>
                                <?= component('input', ['name' => 'rotulo', 'id' => 'cfg-opc-nome-' . $idConfig, 'label' => 'Nova opção', 'required' => true, 'attrs' => ['maxlength' => 80]]) ?>
                                <?= component('button', ['label' => 'Adicionar opção', 'type' => 'submit', 'variant' => 'outline']) ?>
                            </form>
                        <?php } ?>
                    </li>
                <?php } ?>
                <?php if ($definicoesConfig === []) { ?><li class="text-muted">Este tipo ainda não tem atributos.</li><?php } ?>
            </ul>
            <form method="post" action="<?= e($acaoTipos) ?>" <?= js_module('formulario/padrao') ?> class="mt-4 grid min-w-0 items-end gap-3 sm:grid-cols-2">
                <?php $ocultos('atributo', ['tipo_id' => $tipoEscolhido]); ?>
                <?= component('input', ['name' => 'rotulo', 'id' => 'cfg-novo-nome', 'label' => 'Novo atributo', 'required' => true, 'attrs' => ['maxlength' => 80]]) ?>
                <?= component('select', ['name' => 'tipo_dado', 'id' => 'cfg-novo-dado', 'label' => 'Tipo de dado', 'options' => $tiposDeDado]) ?>
                <?= component('select', ['name' => 'grupo', 'id' => 'cfg-novo-grupo', 'label' => 'Seção do formulário', 'options' => $secoes]) ?>
                <?= component('input', ['name' => 'unidade', 'id' => 'cfg-novo-unidade', 'label' => 'Unidade de medida (só para número)', 'help' => 'Ex.: V, kW, BTU/h.', 'attrs' => ['maxlength' => 20]]) ?>
                <div class="grid gap-2">
                    <input type="hidden" name="multiplo_presente" value="1">
                    <?= component('checkbox', ['name' => 'multiplo', 'id' => 'cfg-novo-multiplo', 'label' => 'Admite vários valores (só listas)']) ?>
                    <?= component('checkbox', ['name' => 'obrigatorio', 'id' => 'cfg-novo-obr', 'label' => 'Obrigatório no cadastro técnico completo']) ?>
                    <?= component('checkbox', ['name' => 'filtravel', 'id' => 'cfg-novo-fil', 'label' => 'Aparece nos filtros do catálogo']) ?>
                </div>
                <div class="sm:col-span-2"><?= component('button', ['label' => 'Adicionar atributo', 'type' => 'submit']) ?></div>
            </form>
        </section>
    <?php } ?>
</div>
