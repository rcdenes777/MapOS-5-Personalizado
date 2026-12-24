<?php
/**
 * Janelas da identificação do equipamento: cadastro rápido de categoria e de tipo (só o nome) e edição do cadastro geral pela OS.
 * Ficam DEPOIS do <form> da tela: os formulários das janelas são próprios, então nada do que estiver digitado na OS é enviado ou perdido
 * (o mesmo cuidado do cadastro rápido de cliente). O módulo trifase/identificacao liga tudo.
 *
 * @var bool $identPodeAdicionar pode criar categoria e tipo na hora
 * @var bool $identPodeEditar    pode corrigir o cadastro geral
 */
$campo = static fn (string $nome, array $props) => $props + ['name' => $nome];
?>
<?php if (! empty($identPodeAdicionar)) { ?>
    <?= component('modal', [
        'id' => 'categoria-rapida',
        'title' => 'Nova categoria de equipamento',
        'body' => [
            new HtmlSeguro('<form method="post" action="' . e(site_url('trifase_cadastros/categoriaRapida')) . '" class="grid gap-4" novalidate data-ident-form="categoria">'),
            component('input', $campo('rotulo', ['id' => 'categoria-rapida-rotulo', 'label' => 'Nome da categoria', 'required' => true, 'attrs' => ['maxlength' => 80, 'autocomplete' => 'off', 'data-msg-vazio' => 'Informe o nome da categoria.']])),
            new HtmlSeguro('<p class="text-caption text-muted">A categoria agrupa tipos de equipamento. Os atributos técnicos podem ser configurados depois, em Tipos e atributos.</p>'),
            new HtmlSeguro('<div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">'),
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Adicionar categoria', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]),
            new HtmlSeguro('</div></form>'),
        ],
    ]) ?>
    <?= component('modal', [
        'id' => 'tipo-rapido',
        'title' => 'Novo tipo de equipamento',
        'body' => [
            new HtmlSeguro('<form method="post" action="' . e(site_url('trifase_cadastros/tipoRapido')) . '" class="grid gap-4" novalidate data-ident-form="tipo"><input type="hidden" name="categoria_id" value="">'),
            new HtmlSeguro('<p class="text-body-md text-text">Categoria: <strong data-tipo-rapido-categoria></strong></p>'),
            component('input', $campo('rotulo', ['id' => 'tipo-rapido-rotulo', 'label' => 'Nome do tipo de equipamento', 'required' => true, 'attrs' => ['maxlength' => 80, 'autocomplete' => 'off', 'data-msg-vazio' => 'Informe o nome do tipo.']])),
            component('checkbox', ['name' => 'usa_imei', 'id' => 'tipo-rapido-imei', 'value' => '1', 'label' => 'Este tipo tem IMEI (ex.: celular)', 'help' => 'O campo IMEI só aparece na recepção dos tipos marcados.']),
            new HtmlSeguro('<p class="text-caption text-muted">O tipo fica disponível nos próximos atendimentos. Os atributos técnicos podem ser configurados depois, em Tipos e atributos.</p>'),
            new HtmlSeguro('<div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">'),
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Adicionar tipo', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]),
            new HtmlSeguro('</div></form>'),
        ],
    ]) ?>
<?php } ?>
<?php if (! empty($identPodeEditar)) { ?>
    <?= component('modal', [
        'id' => 'editar-cadastro',
        'title' => 'Editar cadastro do equipamento',
        'size' => 'xl',
        'body' => [
            new HtmlSeguro('<form method="post" class="grid min-w-0 gap-4" novalidate data-ident-form="editar"><input type="hidden" name="versao" value=""><input type="hidden" name="operacao" value="">'),
            component('alert', ['variant' => 'warning', 'message' => 'Esta alteração será aplicada ao cadastro geral do equipamento e ficará disponível nos demais atendimentos vinculados.']),
            new HtmlSeguro('<p class="hidden text-body-md text-danger-ink" role="alert" data-editar-erro></p>'),
            new HtmlSeguro('<div class="grid min-w-0 gap-4" data-editar-corpo><p class="text-muted">Carregando…</p></div>'),
            component('textarea', $campo('motivo', ['id' => 'editar-cadastro-motivo', 'label' => 'Motivo da alteração', 'required' => true, 'help' => 'Fica no histórico do cadastro.', 'attrs' => ['maxlength' => 2000, 'rows' => 2, 'data-msg-vazio' => 'Informe o motivo da alteração.']])),
            component('checkbox', ['name' => 'confirmar', 'id' => 'editar-cadastro-confirmar', 'value' => '1', 'label' => 'Entendo que a alteração vale para o cadastro geral e para os demais atendimentos vinculados.', 'required' => true, 'attrs' => ['data-msg-vazio' => 'Confirme para salvar.']]),
            new HtmlSeguro('<div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">'),
            component('button', ['label' => 'Cancelar edição', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Salvar no cadastro geral', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]),
            new HtmlSeguro('</div></form>'),
        ],
    ]) ?>
<?php } ?>
