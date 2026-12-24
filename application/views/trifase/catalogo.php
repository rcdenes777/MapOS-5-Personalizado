<?php
$filtroSelecionado = static fn (string $campo): string => $filtrosCatalogo[$campo] ?? '';
$vazioTodos = ['' => 'Todos'];
$rotuloOpcao = static fn (string $grupo, ?string $chave): string => $chave === null ? '' : (preg_replace('/ · .*/u', '', $opcoesCatalogo[$grupo][$chave] ?? $chave));
?>
<div class="grid min-w-0 gap-5 py-4">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-heading-xl text-text">Catálogo técnico</h1>
            <p class="mt-2 text-body-md text-muted">Referências reutilizáveis de equipamentos e placas. Alterar uma referência não substitui a identificação histórica das OS.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($podeCriarCatalogo) { ?><?= component('button', ['label' => 'Nova referência', 'icon' => 'plus', 'href' => site_url('trifase_cadastros/novo')]) ?><?php } ?>
            <?php if ($podeListasCatalogo) { ?><?= component('button', ['label' => 'Listas do catálogo', 'variant' => 'outline', 'href' => site_url('trifase_cadastros/vocabulario')]) ?><?php } ?>
        </div>
    </header>
    <form method="get" role="search" aria-label="Pesquisar no catálogo" class="grid items-end gap-3 rounded-card border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-3">
        <?= component('input', ['name' => 'pesquisa', 'type' => 'search', 'label' => 'Marca, modelo, PCB, P/N ou qualquer código', 'value' => $pesquisaCatalogo, 'help' => 'Com ou sem hífen, espaços e maiúsculas.', 'attrs' => ['maxlength' => 100]]) ?>
        <?= component('select', ['name' => 'marca', 'label' => 'Marca', 'selected' => $filtroSelecionado('marca'), 'options' => $vazioTodos + array_combine($marcasCatalogo, $marcasCatalogo)]) ?>
        <?php foreach (['categoria' => 'Categoria', 'tipo_equipamento' => 'Tipo de equipamento', 'tecnologia' => 'Tecnologia', 'aplicacao' => 'Aplicação', 'funcao_placa' => 'Função da placa'] as $campoFiltro => $rotuloFiltro) { ?>
            <?= component('select', ['name' => $campoFiltro, 'label' => $rotuloFiltro, 'selected' => $filtroSelecionado($campoFiltro), 'options' => $vazioTodos + $opcoesCatalogo[$campoFiltro]]) ?>
        <?php } ?>
        <div class="flex gap-2"><?= component('button', ['label' => 'Buscar', 'variant' => 'outline', 'type' => 'submit']) ?><?= component('button', ['label' => 'Limpar', 'variant' => 'ghost', 'href' => site_url('trifase_cadastros/catalogo')]) ?></div>
    </form>
    <p class="text-caption text-muted" role="status"><?= e($totalCatalogo . ($totalCatalogo === 1 ? ' referência' : ' referências')) ?></p>
    <ul class="grid gap-3">
        <?php foreach ($modelosCatalogo as $m) { ?>
            <li class="min-w-0 rounded-card border border-border bg-surface p-4">
                <?= component('link', ['label' => $m->marca . ' · ' . $m->modelo . ($m->revisao !== '' ? ' · ' . $m->revisao : ''), 'href' => site_url('trifase_cadastros/modelo/' . (int) $m->id)]) ?>
                <p class="mt-2 break-words text-caption text-muted"><?= e(implode(' · ', array_filter([
                    $rotuloOpcao('categoria', $m->categoria), $rotuloOpcao('tipo_equipamento', $m->tipo_equipamento), $rotuloOpcao('aplicacao', $m->aplicacao), $rotuloOpcao('funcao_placa', $m->funcao_placa), $rotuloOpcao('tecnologia', $m->tecnologia),
                    $m->variante !== '' ? 'Variante: ' . $m->variante : null,
                ]) ?: ['Sem classificação'])) ?></p>
                <p class="mt-1 text-caption text-muted"><?= e((int) $m->qtd_codigos . ' códigos · ' . (int) $m->qtd_unidades . ' unidades físicas') ?></p>
            </li>
        <?php } ?>
        <?php if ($modelosCatalogo === []) { ?><li class="text-muted"><?= e($pesquisaCatalogo !== '' || $filtrosCatalogo !== [] ? 'Nenhuma referência encontrada com estes filtros.' : 'Nenhuma referência cadastrada. Cadastre uma ao identificar uma OS ou use Nova referência.') ?></li><?php } ?>
    </ul>
    <?= component('pagination', $paginacaoCatalogo) ?>
</div>
