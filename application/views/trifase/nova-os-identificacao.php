<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Bloco 2 da abertura da OS: Identificação do equipamento (categoria, tipo, equipamento cadastrado ou novo, informações técnicas).
 * Incluído por views/os/formulario.php (compartilha as variáveis da tela: $caixa, $valores...).
 */
$unidadeNovaOs = $equipamentoNovaOs ?? null;
$entradaNovaOs = $entradaEquipamentoNovaOs ?? [];
$modoNovaOs = $modoEquipamentoNovaOs ?? 'novo';
$origemNovaOs = is_string($entradaNovaOs['origem_cadastro'] ?? null) ? $entradaNovaOs['origem_cadastro'] : '';
$escolhaNovaOs = match (true) {
    $modoNovaOs === 'existente' => 'unidade',
    $modoNovaOs === '' => 'depois',
    $origemNovaOs === 'novo' => 'novo',
    default => 'cadastrado',
};
$valoresIdent = [
    'categoria_id' => $entradaNovaOs['categoria_id'] ?? '', 'tipo_id' => $entradaNovaOs['tipo_id'] ?? '', 'modelo_id' => $entradaNovaOs['modelo_id'] ?? '', 'marca' => $entradaNovaOs['marca'] ?? '',
    'linha' => $entradaNovaOs['linha'] ?? '', 'revisao' => $entradaNovaOs['revisao'] ?? '', 'codigo_pn' => $entradaNovaOs['codigo_pn'] ?? '', 'codigo_pcb' => $entradaNovaOs['codigo_pcb'] ?? '',
    'codigo_modelo_placa' => $entradaNovaOs['codigo_modelo_placa'] ?? '', 'observacoes_tecnicas' => $entradaNovaOs['observacoes_tecnicas'] ?? '', 'variante' => $entradaNovaOs['variante'] ?? '',
    'justificativa_variante' => $entradaNovaOs['justificativa_variante'] ?? '', 'atributos' => $entradaNovaOs['atributos'] ?? [],
    'extras' => is_string($entradaNovaOs['codigos_extra'] ?? null) && $entradaNovaOs['codigos_extra'] !== '' ? (json_decode($entradaNovaOs['codigos_extra'], true) ?: []) : [],
    'modelo_texto' => '',
];
$errosIdent = (string) ($erros['_geral'] ?? '');
$catalogoCompleto = trifaseCatalogoTecnicoDisponivel($this->db ?? null);
?>
<section class="<?= e($caixa) ?>" aria-labelledby="secao-identificacao">
    <h2 id="secao-identificacao" class="text-heading-sm text-text">Identificação do equipamento</h2>
    <p class="mt-2 text-caption text-muted">Escolha a categoria e o tipo, e depois selecione um equipamento já cadastrado ou cadastre um novo. O que já existe no sistema não precisa ser digitado de novo.</p>
    <?php if (! $catalogoCompleto) { ?>
        <?php // Módulo de cadastros desligado: identificação simples (marca, código opcional e tipo do item), sem categoria nem informações técnicas. ?>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <input type="hidden" name="equipamento_modo" value="novo"><input type="hidden" name="equipamento_origem_cadastro" value="simples">
            <?= component('input', ['name' => 'equipamento_marca', 'id' => 'simples-marca', 'label' => 'Marca', 'value' => (string) ($entradaNovaOs['marca'] ?? ''), 'required' => true, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
            <?= component('input', ['name' => 'equipamento_modelo', 'id' => 'simples-modelo', 'label' => 'Código ou modelo', 'value' => (string) ($entradaNovaOs['modelo'] ?? ''), 'help' => 'Opcional.', 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
            <?= component('select', ['name' => 'equipamento_tipo', 'id' => 'simples-tipo', 'label' => 'Tipo de item', 'selected' => (string) ($entradaNovaOs['tipo'] ?? 'placa') ?: 'placa', 'options' => ['placa' => 'Placa eletrônica', 'celular' => 'Celular', 'outro' => 'Outro equipamento']]) ?>
        </div>
    <?php } else { ?>
    <div class="mt-4">
        <?php $this->load->view('trifase/identificacao-equipamento', [
            'identPrefixo' => 'equipamento_', 'identId' => 'nova-os', 'identEscolhas' => ['cadastrado', 'novo', 'unidade', 'depois'], 'identEscolha' => $escolhaNovaOs, 'identValores' => $valoresIdent,
            'identBloco' => $blocoReferenciaNovaOs ?? null, 'identCliente' => $valores['clientes_id'] !== '' ? (int) $valores['clientes_id'] : null, 'identUnidade' => $unidadeNovaOs,
            'identPodeAdicionar' => $pode['configurar_tipos'] ?? false, 'identPodeEditar' => $pode['editar_cadastro'] ?? false, 'identAbrirVariante' => stripos($errosIdent, 'equivalente') !== false || stripos($errosIdent, 'variante') !== false,
        ]); ?>
    </div>
    <?php } ?>
    <div class="mt-4" data-equipamento-descricao <?= e($escolhaNovaOs === 'depois' ? '' : 'hidden') ?>>
        <?= component('textarea', $texto('descricaoProduto', 'Descrição do produto ou serviço', 'Descreva o equipamento recebido. Ao selecionar ou cadastrar um equipamento acima, a descrição é preenchida sozinha.')) ?>
    </div>
</section>
