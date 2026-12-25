<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Identificação do equipamento, em ordem: Categoria, Tipo de equipamento, como identificar (equipamento já cadastrado, novo, aparelho já
 * atendido deste cliente, identificar depois) e o bloco recolhível "Informações técnicas do equipamento".
 *
 * Uma só view, usada na Nova OS, na identificação de uma OS existente e na troca em garantia, para a lógica não divergir. Categoria e tipo
 * são campos pesquisáveis (padrão do autocomplete de clientes) com "+ Adicionar" no fim da lista para quem pode configurar tipos. Os campos
 * de unidade física (selo, série, IMEI, itens, estado) ficam no bloco de recepção de cada tela e são ligados a esta escolha pelo módulo JS.
 *
 * @var string                 $identPrefixo      prefixo dos nomes (equipamento_ na Nova OS; vazio nas demais telas)
 * @var string                 $identId           base dos ids no HTML
 * @var list<string>           $identEscolhas     cadastrado, novo, unidade, depois
 * @var string                 $identEscolha      escolha atual
 * @var array<string, mixed>   $identValores      valores digitados (nova tentativa após erro)
 * @var array|null             $identBloco        trifaseCatalogoBlocoDaReferencia() da referência escolhida
 * @var int|null               $identCliente      cliente da OS (aparelhos já atendidos); null = não oferece
 * @var object|null            $identUnidade      unidade já escolhida
 * @var bool                   $identPodeAdicionar pode cadastrar categoria e tipo na hora (cSistema)
 * @var bool                   $identPodeEditar   pode corrigir o cadastro geral (eOs)
 * @var bool                   $identAbrirVariante mostra aberto o bloco de variante
 * @var bool                   $identSimples      módulo de cadastros desligado: sem categoria, tipo configurável nem informações técnicas;
 *                                                "novo" mostra só os campos universais (identificacao-simples.php)
 * @var string                 $identSimplesId    base dos ids dos campos simples
 */
$p = $identPrefixo ?? '';
$i = $identId ?? 'ident';
$escolhas = $identEscolhas ?? ['cadastrado', 'novo'];
$valores = is_array($identValores ?? null) ? $identValores : [];
$escolha = in_array($identEscolha ?? '', $escolhas, true) ? $identEscolha : $escolhas[0];
$simples = ! empty($identSimples);
$bloco = $identBloco ?? null;
$unidade = $identUnidade ?? null;
$texto = static fn (string $campo): string => is_scalar($valores[$campo] ?? null) ? (string) $valores[$campo] : '';
$nomeUnidade = $p === '' ? 'equipamento_id' : $p . 'id';
$categoriaId = $texto('categoria_id');
$tipoId = $texto('tipo_id');
if ($bloco !== null && $categoriaId === '' && $tipoId === '') {
    $categoriaId = $bloco['categoria'] === null ? '' : (string) $bloco['categoria']->id;
    $tipoId = $bloco['tipo'] === null ? '' : (string) $bloco['tipo']->id;
}
$rotuloDe = fn (string $id): string => $id === '' ? '' : (string) ($this->db->select('rotulo')->where('id', (int) $id)->get('trifase_catalogo_vocabulario', 1)->row()->rotulo ?? '');
$categoriaTexto = $rotuloDe($categoriaId);
$tipoTexto = $rotuloDe($tipoId);
$tipoRegistro = $tipoId === '' ? null : trifaseCatalogoAtributos($this->db)->tipo((int) $tipoId);
$modeloId = $texto('modelo_id');
if ($bloco !== null) {
    $modeloId = (string) $bloco['ref']->id;
}
$modeloTexto = $bloco !== null ? trifaseCatalogoRotulo($bloco['ref']) : $texto('modelo_texto');
$unidadeTexto = $unidade !== null ? trifaseEquipamentoNome((string) $unidade->marca, (string) $unidade->modelo) : '';
$abrirNovo = $escolha === 'novo';
$painelVisivel = ! $simples && ($abrirNovo || $bloco !== null);
$refInicial = $bloco === null ? '' : json_encode(['id' => (string) $bloco['ref']->id, 'tipo_id' => $bloco['tipo'] === null ? '' : (string) $bloco['tipo']->id,
    'categoria_id' => $bloco['categoria'] === null ? '' : (string) $bloco['categoria']->id, 'resumo' => $bloco['resumo'], 'marca' => (string) $bloco['ref']->marca], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
$modoPainel = $abrirNovo ? 'novo' : 'leitura';
$dadosNovo = $valores + ['marca' => '', 'extras' => [], 'atributos' => is_array($valores['atributos'] ?? null) ? $valores['atributos'] : []];
$acNovo = static fn (string $modal, string $rotulo): array => $modal === '' ? [] : ['data-autocomplete-novo-modal' => $modal, 'data-autocomplete-novo-rotulo' => $rotulo];
$wrapper = static fn (string $url, string $oculto, array $extras = []): array => ['class' => 'relative min-w-0', 'data-autocomplete' => $url, 'data-autocomplete-alvo' => $oculto] + $extras;
$rotulosEscolha = ['cadastrado' => 'Equipamento ou placa já cadastrado', 'novo' => $simples ? 'Informar o equipamento' : 'Novo equipamento ou placa', 'unidade' => 'Aparelho já atendido deste cliente', 'depois' => 'Identificar depois'];
?>
<div class="grid min-w-0 gap-4" data-identificacao data-prefixo="<?= e($p) ?>" data-id-base="<?= e($i) ?>" data-escolha-inicial="<?= e($escolha) ?>"
     data-url-categorias="<?= e(site_url('trifase_cadastros/categorias')) ?>" data-url-tipos="<?= e(site_url('trifase_cadastros/tiposDaCategoria')) ?>"
     data-url-modelos="<?= e(site_url('trifase_equipamentos/modelos')) ?>" data-url-informacoes="<?= e(site_url('trifase_cadastros/informacoes')) ?>"
     data-url-campos="<?= e(site_url('trifase_cadastros/campos')) ?>" data-url-editar="<?= e(site_url('trifase_cadastros/editarPelaOs')) ?>"
     data-url-unidades="<?= e(site_url('trifase_equipamentos/unidadesCliente')) ?>" data-recebido="<?= e($tipoRegistro->recebido ?? ($bloco['ref']->tipo ?? '')) ?>"
     data-pode-editar="<?= e(! empty($identPodeEditar) ? '1' : '0') ?>" data-simples="<?= e($simples ? '1' : '0') ?>" data-ref-inicial="<?= e($refInicial) ?>" <?= js_module('trifase/identificacao') ?>>
    <?php if (! $simples) { ?>
    <div class="grid min-w-0 gap-4 sm:grid-cols-2" data-ident-classificacao <?= e($escolha === 'depois' ? 'hidden' : '') ?>>
        <div<?= componenteAtributos($wrapper(site_url('trifase_cadastros/categorias'), $i . '-categoria-id', ['data-ident-categoria' => ''] + (! empty($identPodeAdicionar) ? $acNovo('categoria-rapida', 'Adicionar categoria') : []))) ?>>
            <?= component('input', ['name' => $p . 'categoria_texto', 'id' => $i . '-categoria', 'label' => 'Categoria', 'value' => $categoriaTexto, 'autocomplete' => 'off',
                'placeholder' => 'Clique para listar ou digite', 'attrs' => ['data-msg-invalido' => 'Escolha uma categoria da lista.']]) ?>
            <input type="hidden" id="<?= e($i . '-categoria-id') ?>" name="<?= e($p . 'categoria_id') ?>" value="<?= e($categoriaId) ?>">
        </div>
        <div<?= componenteAtributos($wrapper(site_url('trifase_cadastros/tiposDaCategoria') . '?categoria_id=' . urlencode($categoriaId), $i . '-tipo-id', ['data-ident-tipo' => ''] + (! empty($identPodeAdicionar) ? $acNovo('tipo-rapido', 'Adicionar tipo de equipamento') : []))) ?>>
            <?= component('input', ['name' => $p . 'tipo_texto', 'id' => $i . '-tipo', 'label' => 'Tipo de equipamento', 'value' => $tipoTexto, 'autocomplete' => 'off', 'disabled' => $categoriaId === '',
                'placeholder' => $categoriaId === '' ? 'Escolha primeiro a categoria' : 'Clique para listar ou digite', 'attrs' => ['data-msg-invalido' => 'Escolha um tipo da lista.']]) ?>
            <input type="hidden" id="<?= e($i . '-tipo-id') ?>" name="<?= e($p . 'tipo_id') ?>" value="<?= e($tipoId) ?>">
        </div>
    </div>
    <?php } ?>

    <fieldset class="min-w-0" data-ident-escolha>
        <legend class="text-label-md text-text">Como identificar o equipamento?</legend>
        <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2">
            <?php foreach ($escolhas as $opcao) { ?>
                <?= component('radio', ['name' => $p . 'escolha', 'id' => $i . '-escolha-' . $opcao, 'value' => $opcao, 'label' => $rotulosEscolha[$opcao], 'checked' => $escolha === $opcao]) ?>
            <?php } ?>
        </div>
        <input type="hidden" name="<?= e($p . 'modo') ?>" value="<?= e(in_array($escolha, ['cadastrado', 'novo'], true) ? 'novo' : ($escolha === 'unidade' ? 'existente' : '')) ?>" data-ident-modo>
        <input type="hidden" name="<?= e($p . 'origem_cadastro') ?>" value="<?= e($escolha === 'novo' ? ($simples ? 'simples' : 'novo') : 'cadastrado') ?>" data-ident-origem>
    </fieldset>

    <?php if ($simples) { ?>
    <fieldset class="min-w-0 border-0 p-0" data-ident-painel="novo" <?= e($escolha === 'novo' ? '' : 'hidden disabled') ?>>
        <legend class="sr-only">Dados do equipamento</legend>
        <?php $this->load->view('trifase/identificacao-simples', ['simplesPrefixo' => $p, 'simplesId' => $identSimplesId ?? ($i . '-simples'), 'simplesValores' => $valores, 'simplesAbrirVariante' => ! empty($identAbrirVariante), 'simplesEmbutido' => true]); ?>
    </fieldset>
    <?php } else { ?>
    <fieldset class="min-w-0" data-ident-painel="cadastrado" <?= e($escolha === 'cadastrado' ? '' : 'hidden disabled') ?>>
        <legend class="sr-only">Equipamento ou placa já cadastrado</legend>
        <div<?= componenteAtributos($wrapper(site_url('trifase_equipamentos/modelos'), $i . '-modelo-id', ['data-ident-modelo' => '', 'data-autocomplete-listar' => ''])) ?>>
            <?= component('input', ['name' => $p . 'modelo_texto', 'id' => $i . '-modelo', 'label' => 'Equipamento ou placa cadastrado', 'value' => $modeloTexto, 'autocomplete' => 'off',
                'placeholder' => 'Clique para listar ou digite marca, linha, P/N, PCB, código ou número do cadastro',
                'help' => 'A lista respeita a categoria e o tipo escolhidos. Cadastros antigos ainda sem classificação também aparecem.', 'attrs' => ['data-msg-invalido' => 'Escolha um equipamento da lista ou use "Novo equipamento ou placa".']]) ?>
            <input type="hidden" id="<?= e($i . '-modelo-id') ?>" name="<?= e($p . 'modelo_id') ?>" value="<?= e($modeloId) ?>">
        </div>
    </fieldset>
    <?php } ?>

    <?php if (in_array('unidade', $escolhas, true)) { ?>
        <fieldset class="min-w-0" data-ident-painel="unidade" <?= e($escolha === 'unidade' ? '' : 'hidden disabled') ?>>
            <legend class="sr-only">Aparelho já atendido deste cliente</legend>
            <div<?= componenteAtributos($wrapper(site_url('trifase_equipamentos/unidadesCliente') . '?cliente_id=' . (int) ($identCliente ?? 0), $i . '-unidade-id', ['data-ident-unidade' => '', 'data-autocomplete-listar' => ''])) ?>>
                <?= component('input', ['name' => $p . 'unidade_texto', 'id' => $i . '-unidade', 'label' => 'Aparelho deste cliente (selo, série, IMEI ou modelo)', 'value' => $unidadeTexto, 'autocomplete' => 'off', 'disabled' => empty($identCliente),
                    'placeholder' => 'Escolha o cliente e clique para listar', 'help' => 'Equipamentos físicos já atendidos para o cliente selecionado. Os atendimentos anteriores ficam preservados.']) ?>
                <input type="hidden" id="<?= e($i . '-unidade-id') ?>" name="<?= e($nomeUnidade) ?>" value="<?= e($unidade !== null ? (string) (int) $unidade->id : '') ?>">
            </div>
            <p class="mt-2 text-caption text-muted" data-ident-unidade-confirmada role="status"><?= e($unidade !== null ? 'Aparelho #' . (int) $unidade->id . ($unidade->selo !== '' ? ' · Selo ' . $unidade->selo : '') : 'Nenhum aparelho selecionado.') ?></p>
        </fieldset>
    <?php } ?>

    <?php if (! $simples) { ?>
    <details class="min-w-0 rounded-card border border-border" data-ident-tecnico <?= e($painelVisivel ? ($abrirNovo ? 'open' : '') : 'hidden') ?>>
        <summary class="cursor-pointer p-3 text-label-md text-text">
            Informações técnicas do equipamento
            <span class="block text-caption font-normal text-muted" data-ident-resumo><?= e($bloco !== null ? $bloco['resumo'] : 'Preencha a marca e os códigos que conhecer. Só tipo e marca são obrigatórios.') ?></span>
        </summary>
        <div class="min-w-0 border-t border-border p-3" data-ident-corpo>
            <div class="min-w-0" data-ident-corpo-leitura <?= e($abrirNovo ? 'hidden' : '') ?>>
                <?php if ($bloco !== null && ! $abrirNovo) {
                    $this->load->view('trifase/equipamento-tecnico', ['modoTecnico' => 'leitura', 'prefixoTecnico' => $p, 'idTecnico' => $i . '-ref', 'tipoTecnico' => $tipoId === '' ? null : (int) $tipoId,
                        'refTecnica' => $bloco['ref'], 'codigosTecnico' => $bloco['codigos'], 'valoresTecnico' => []]);
                } ?>
            </div>
            <fieldset class="min-w-0 border-0 p-0" data-ident-corpo-novo <?= e($abrirNovo ? '' : 'hidden disabled') ?>>
                <legend class="sr-only">Dados do novo equipamento ou placa</legend>
                <?php $this->load->view('trifase/equipamento-tecnico', ['modoTecnico' => 'novo', 'prefixoTecnico' => $p, 'idTecnico' => $i . '-tec', 'tipoTecnico' => $tipoId === '' ? null : (int) $tipoId,
                    'refTecnica' => null, 'codigosTecnico' => [], 'valoresTecnico' => $dadosNovo, 'abrirVariante' => ! empty($identAbrirVariante)]); ?>
            </fieldset>
        </div>
        <?php if (! empty($identPodeEditar)) { ?>
            <div class="border-t border-border p-3" data-ident-editar <?= e($bloco !== null && ! $abrirNovo ? '' : 'hidden') ?>>
                <?= component('button', ['label' => 'Editar cadastro', 'icon' => 'pencil', 'variant' => 'outline', 'attrs' => ['data-ident-editar-abrir' => '']]) ?>
                <p class="mt-2 text-caption text-muted">Corrige ou complementa o cadastro geral deste equipamento. As OS anteriores guardam os dados da época e não mudam.</p>
            </div>
        <?php } ?>
    </details>
    <?php } ?>
</div>
