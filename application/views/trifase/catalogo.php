<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
$filtroSelecionado = static fn (string $campo): string => is_string($filtrosCatalogo[$campo] ?? null) ? $filtrosCatalogo[$campo] : '';
$filtroAtributo = static fn (string $grupo, int $id): string => is_string($filtrosCatalogo[$grupo][$id] ?? null) ? $filtrosCatalogo[$grupo][$id] : '';
$vazioTodos = ['' => 'Todos'];
$temFiltro = $pesquisaCatalogo !== '' || $filtrosCatalogo !== [];
?>
<div class="grid min-w-0 gap-5 py-4">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-heading-xl text-text">Cadastro de equipamentos e placas</h1>
            <p class="mt-2 text-body-md text-muted">Equipamentos e placas reutilizáveis. Alterar um cadastro não substitui a identificação histórica das OS; número de série, selo e cliente ficam na unidade recebida.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($podeCriarCatalogo) { ?><?= component('button', ['label' => 'Novo equipamento ou placa', 'icon' => 'plus', 'href' => site_url('trifase_cadastros/novo')]) ?><?php } ?>
            <?php if ($podeListasCatalogo) { ?><?= component('button', ['label' => 'Tipos e atributos', 'variant' => 'outline', 'href' => site_url('trifase_cadastros/tipos')]) ?><?php } ?>
        </div>
    </header>
    <form method="get" role="search" aria-label="Pesquisar no cadastro de equipamentos e placas" class="grid items-end gap-3 rounded-card border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-3">
        <?php if (($osOrigem ?? null) !== null) { ?><input type="hidden" name="os" value="<?= e((int) $osOrigem) ?>"><?php } ?>
        <?= component('input', ['name' => 'pesquisa', 'type' => 'search', 'label' => 'Marca, linha, P/N, PCB ou qualquer código', 'value' => $pesquisaCatalogo, 'help' => 'Com ou sem hífen, espaços e maiúsculas.', 'attrs' => ['maxlength' => 200]]) ?>
        <?= component('select', ['name' => 'marca', 'label' => 'Marca', 'selected' => $filtroSelecionado('marca'), 'options' => $vazioTodos + array_combine($marcasCatalogo, $marcasCatalogo)]) ?>
        <?= component('select', ['name' => 'categoria', 'label' => 'Categoria do equipamento', 'selected' => $filtroSelecionado('categoria'), 'options' => $vazioTodos + $categoriasCatalogo]) ?>
        <?= component('select', ['name' => 'tipo', 'label' => 'Tipo de equipamento', 'selected' => $filtroSelecionado('tipo'), 'options' => $vazioTodos + $tiposCatalogo,
            'help' => $definicoesFiltro === [] ? 'Escolha um tipo e clique em Buscar para ver os filtros específicos dele.' : null]) ?>
        <?php foreach ($definicoesFiltro as $definicaoFiltro) { ?>
            <?php $idFiltro = (int) $definicaoFiltro->id;
            $rotuloFiltro = $definicaoFiltro->rotulo . ($definicaoFiltro->unidade ? ' (' . $definicaoFiltro->unidade . ')' : ''); ?>
            <?php if ($definicaoFiltro->tipo_dado === 'numero') { ?>
                <?= component('input', ['name' => 'min[' . $idFiltro . ']', 'label' => $rotuloFiltro . ' · mínimo', 'value' => $filtroAtributo('min', $idFiltro), 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 22]]) ?>
                <?= component('input', ['name' => 'max[' . $idFiltro . ']', 'label' => $rotuloFiltro . ' · máximo', 'value' => $filtroAtributo('max', $idFiltro), 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 22]]) ?>
            <?php } elseif ($definicaoFiltro->tipo_dado === 'lista') { ?>
                <?= component('select', ['name' => 'attr[' . $idFiltro . ']', 'label' => $rotuloFiltro, 'selected' => $filtroAtributo('attr', $idFiltro),
                    'options' => $vazioTodos + array_column(array_filter($definicaoFiltro->opcoes, static fn ($o) => (int) $o->ativo === 1), 'rotulo', 'id')]) ?>
            <?php } elseif ($definicaoFiltro->tipo_dado === 'booleano') { ?>
                <?= component('select', ['name' => 'attr[' . $idFiltro . ']', 'label' => $rotuloFiltro, 'selected' => $filtroAtributo('attr', $idFiltro), 'options' => $vazioTodos + ['1' => 'Sim', '0' => 'Não']]) ?>
            <?php } else { ?>
                <?= component('input', ['name' => 'attr[' . $idFiltro . ']', 'label' => $rotuloFiltro, 'value' => $filtroAtributo('attr', $idFiltro), 'attrs' => ['maxlength' => 60]]) ?>
            <?php } ?>
        <?php } ?>
        <div class="flex gap-2"><?= component('button', ['label' => 'Buscar', 'variant' => 'outline', 'type' => 'submit']) ?><?= component('button', ['label' => 'Limpar', 'variant' => 'ghost', 'href' => site_url('trifase_cadastros/catalogo')]) ?></div>
    </form>
    <p class="text-caption text-muted" role="status"><?= e($totalCatalogo . ($totalCatalogo === 1 ? ' cadastro' : ' cadastros')) ?></p>
    <ul class="grid gap-3">
        <?php foreach ($modelosCatalogo as $m) { ?>
            <li class="min-w-0 rounded-card border border-border bg-surface p-4">
                <?= component('link', ['label' => trifaseCatalogoRotulo($m), 'href' => site_url('trifase_cadastros/modelo/' . (int) $m->id) . (($osOrigem ?? null) !== null ? '?os=' . (int) $osOrigem : '')]) ?>
                <p class="mt-2 break-words text-caption text-muted"><?= e(implode(' · ', array_filter([$m->tipo_rotulo, $m->linha, $m->variante !== '' ? 'Variante: ' . $m->variante : null])) ?: 'Sem tipo de equipamento') ?></p>
                <p class="mt-1 text-caption text-muted"><?= e((int) $m->qtd_codigos . ' códigos · ' . (int) $m->qtd_unidades . ' unidades físicas') ?></p>
            </li>
        <?php } ?>
        <?php if ($modelosCatalogo === []) { ?><li class="text-muted"><?= e($temFiltro ? 'Nenhum equipamento ou placa encontrado com estes filtros.' : 'Nenhum equipamento ou placa cadastrado. Use "Novo equipamento ou placa" ou cadastre ao identificar uma OS.') ?></li><?php } ?>
    </ul>
    <?= component('pagination', $paginacaoCatalogo) ?>
</div>
