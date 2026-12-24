<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Conteúdo do bloco "Informações técnicas do equipamento", na ordem: contexto (categoria e tipo), marca, aplicação, linha/família,
 * códigos, demais características, revisão, EEPROM/firmware e observações técnicas. Uma só view para os três modos:
 *
 *  - leitura: referência já cadastrada, só consulta (a OS mostra isto ao selecionar um equipamento);
 *  - novo:    campos do cadastro de um equipamento novo, gravados junto com a OS;
 *  - edicao:  corrigir ou complementar o cadastro geral (vai num modal, fora do formulário da OS).
 *
 * @var string                   $modoTecnico      leitura | novo | edicao
 * @var string                   $prefixoTecnico   prefixo dos nomes dos campos (equipamento_, edit_)
 * @var string                   $idTecnico        base dos ids no HTML
 * @var int|null                 $tipoTecnico      id do tipo de equipamento
 * @var object|null              $refTecnica       linha de trifase_equipamento_modelos (leitura/edicao)
 * @var list<object>             $codigosTecnico   códigos da referência (leitura/edicao)
 * @var array<string, mixed>     $valoresTecnico   o que foi digitado (novo/edicao): marca, linha, revisao, codigo_*, extras, atributos, observacoes_tecnicas, variante...
 * @var bool                     $abrirVariante    mostra aberto o bloco de variante (conflito de duplicidade)
 */
$modo = in_array($modoTecnico ?? 'leitura', ['leitura', 'novo', 'edicao'], true) ? $modoTecnico : 'leitura';
$p = $prefixoTecnico ?? 'equipamento_';
$i = $idTecnico ?? 'tec';
$ref = $refTecnica ?? null;
$entrada = is_array($valoresTecnico ?? null) ? $valoresTecnico : [];
$catalogoAtributos = trifaseCatalogoAtributos($this->db);
$tipoId = isset($tipoTecnico) && $tipoTecnico ? (int) $tipoTecnico : ($ref !== null && $ref->tipo_id !== null ? (int) $ref->tipo_id : null);
$tipo = $tipoId === null ? null : $catalogoAtributos->tipo($tipoId);
$categoria = $tipo === null ? null : ($this->db->where(['grupo' => 'categoria', 'chave' => $tipo->categoria_chave])->get('trifase_catalogo_vocabulario', 1)->row() ?: null);
$tiposCodigo = trifaseCatalogoTiposCodigo();
$redundantes = trifaseCatalogoChavesRedundantesNaOs($tipo->chave ?? null);
$valorDe = static fn (string $campo, string $padrao = ''): string => is_scalar($entrada[$campo] ?? null) ? (string) $entrada[$campo] : $padrao;
$marca = $modo === 'leitura' || ! array_key_exists('marca', $entrada) ? (string) ($ref->marca ?? '') : $valorDe('marca');
$linha = array_key_exists('linha', $entrada) ? $valorDe('linha') : (string) ($ref->linha ?? '');
$revisao = array_key_exists('revisao', $entrada) ? $valorDe('revisao') : (string) ($ref->revisao ?? '');
$observacoes = array_key_exists('observacoes_tecnicas', $entrada) ? $valorDe('observacoes_tecnicas') : (string) ($ref->observacoes ?? '');
$codigosPorTipo = [];
$principalSemClasse = '';
foreach ($codigosTecnico ?? [] as $codigo) {
    $codigosPorTipo[$codigo->tipo][] = $codigo;
}
if ($ref !== null && trim((string) $ref->modelo) !== '') {
    $espelhado = false;
    foreach ($codigosPorTipo as $tipoCodigo => $lista) {
        foreach ($lista as $codigo) {
            $espelhado = $espelhado || ($tipoCodigo !== 'principal' && $codigo->busca === trifaseCatalogoBusca($ref->modelo));
        }
    }
    $principalSemClasse = $espelhado ? '' : (string) $ref->modelo;
}
$valorCodigo = static function (string $tipoCodigo) use ($entrada, $codigosPorTipo): string {
    $campo = 'codigo_' . $tipoCodigo;
    if (array_key_exists($campo, $entrada)) {
        return is_scalar($entrada[$campo]) ? (string) $entrada[$campo] : '';
    }

    return isset($codigosPorTipo[$tipoCodigo][0]) ? (string) $codigosPorTipo[$tipoCodigo][0]->valor : '';
};
$valoresAtributos = [];
$mapaGravado = $ref !== null ? $catalogoAtributos->valoresDoModelo((int) $ref->id) : [];
if (is_array($entrada['atributos'] ?? null)) {
    $valoresAtributos = $entrada['atributos'];
} elseif ($ref !== null && $tipoId !== null) {
    $valoresAtributos = $catalogoAtributos->valoresParaFormulario((int) $ref->id, $tipoId);
}
$aplicacaoDefinicao = null;
$demais = [];
$complementares = [];
if ($tipoId !== null) {
    foreach ($catalogoAtributos->definicoes($tipoId, true) as $definicao) {
        if ($definicao->chave === 'aplicacao') {
            $aplicacaoDefinicao = $definicao;
        } elseif (in_array($definicao->chave, $redundantes, true)) {
            continue;
        } elseif ($definicao->grupo === 'complementar') {
            $complementares[] = $definicao;
        } else {
            $demais[] = $definicao;
        }
    }
}
$formatado = static function (object $definicao) use ($mapaGravado, $catalogoAtributos): string {
    $gravado = $mapaGravado[(int) $definicao->id] ?? null;

    return $gravado === null ? '' : $catalogoAtributos->formatar($gravado);
};
$atributosCampos = static fn (array $somente, array $exceto, ?string $grupo) => ['tipoAtributos' => $tipoId, 'valoresAtributos' => $valoresAtributos, 'prefixoAtributos' => '__PREFIXO__',
    'idAtributos' => '__ID__', 'grupoAtributos' => $grupo, 'somenteChavesAtributos' => $somente === [] ? null : $somente, 'excetoChavesAtributos' => $exceto];
$linhaTexto = static function (string $rotulo, string $valor) {
    if ($valor === '') {
        return;
    } ?>
    <div class="min-w-0"><dt class="text-caption text-muted"><?= e($rotulo) ?></dt><dd class="break-words text-body-md text-text"><?= e($valor) ?></dd></div>
<?php };
?>
<div class="grid min-w-0 gap-4" data-painel-tecnico data-modo="<?= e($modo) ?>">
    <p class="text-body-md text-text" data-contexto-tecnico>
        <span class="text-caption text-muted">Categoria e tipo:</span>
        <?= e($tipo === null ? 'Sem classificação (cadastro anterior ainda não classificado)' : ($categoria->rotulo ?? '') . ' · ' . $tipo->rotulo) ?>
    </p>

    <?php if ($modo === 'leitura') { ?>
        <dl class="grid min-w-0 gap-3 sm:grid-cols-2">
            <?php $linhaTexto('Marca', $marca); ?>
            <?php if ($aplicacaoDefinicao !== null) {
                $linhaTexto($aplicacaoDefinicao->rotulo, $formatado($aplicacaoDefinicao));
            } ?>
            <?php $linhaTexto('Linha / Família', $linha); ?>
            <div class="min-w-0 sm:col-span-2">
                <dt class="text-caption text-muted">Códigos de identificação</dt>
                <dd class="mt-1 grid min-w-0 gap-2 sm:grid-cols-3">
                    <?php $mostrados = 0;
        foreach (trifaseCatalogoCodigosFixos() as $tipoCodigo) {
            foreach ($codigosPorTipo[$tipoCodigo] ?? [] as $codigo) {
                ++$mostrados; ?>
                        <div class="min-w-0"><span class="text-caption text-muted"><?= e($tiposCodigo[$tipoCodigo]) ?></span><p class="break-words text-body-md text-text"><?= e($codigo->valor) ?></p></div>
                    <?php }
            } ?>
                    <?php foreach ($codigosPorTipo as $tipoCodigo => $lista) {
                        if (in_array($tipoCodigo, ['principal', ...trifaseCatalogoCodigosFixos()], true)) {
                            continue;
                        } foreach ($lista as $codigo) {
                            ++$mostrados; ?>
                        <div class="min-w-0"><span class="text-caption text-muted"><?= e($tiposCodigo[$tipoCodigo] ?? $tipoCodigo) ?></span><p class="break-words text-body-md text-text"><?= e($codigo->valor) ?></p></div>
                    <?php }
                        } ?>
                    <?php if ($principalSemClasse !== '') {
                        ++$mostrados; ?>
                        <div class="min-w-0"><span class="text-caption text-muted">Código principal</span><p class="break-words text-body-md text-text"><?= e($principalSemClasse) ?></p></div>
                    <?php } ?>
                    <?php if ($mostrados === 0) { ?><p class="text-body-md text-muted sm:col-span-3">Nenhum código cadastrado. Use "Editar cadastro" para acrescentar.</p><?php } ?>
                </dd>
            </div>
            <?php foreach ($demais as $definicao) {
                $linhaTexto($definicao->rotulo . ($definicao->unidade ? ' (' . $definicao->unidade . ')' : ''), $formatado($definicao));
            } ?>
            <?php $linhaTexto('Revisão', $revisao); ?>
            <?php foreach ($complementares as $definicao) {
                $linhaTexto($definicao->rotulo, $formatado($definicao));
            } ?>
            <?php $linhaTexto('Observações técnicas do cadastro', $observacoes); ?>
        </dl>
    <?php } else { ?>
        <div class="grid min-w-0 gap-4 sm:grid-cols-2">
            <?= component('input', ['name' => $p . 'marca', 'id' => $i . '-marca', 'label' => 'Marca', 'value' => $marca, 'required' => true, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off', 'data-resumo-campo' => 'marca']]) ?>
            <div class="contents" data-catalogo-atributos data-grupo="" data-somente="aplicacao" aria-live="polite">
                <?php if ($aplicacaoDefinicao !== null) {
                    $this->load->view('trifase/catalogo-atributos', array_replace($atributosCampos(['aplicacao'], [], null), ['prefixoAtributos' => $p . 'attr', 'idAtributos' => $i . '-attr']));
                } ?>
            </div>
            <?= component('input', ['name' => $p . 'linha', 'id' => $i . '-linha', 'label' => 'Linha / Família', 'value' => $linha, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off', 'data-resumo-campo' => 'linha']]) ?>
            <fieldset class="min-w-0 sm:col-span-2" data-codigos-tecnicos>
                <legend class="text-label-md text-text">Códigos de identificação</legend>
                <div class="mt-2 grid min-w-0 gap-3 sm:grid-cols-3">
                    <?= component('input', ['name' => $p . 'codigo_pn', 'id' => $i . '-codigo-pn', 'label' => 'Part Number (P/N)', 'value' => $valorCodigo('pn'), 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off', 'data-resumo-campo' => 'pn']]) ?>
                    <?= component('input', ['name' => $p . 'codigo_pcb', 'id' => $i . '-codigo-pcb', 'label' => 'Código PCB / Chassi', 'value' => $valorCodigo('pcb'), 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off', 'data-resumo-campo' => 'pcb']]) ?>
                    <?= component('input', ['name' => $p . 'codigo_modelo_placa', 'id' => $i . '-codigo-modelo-placa', 'label' => 'Código do modelo da placa', 'value' => $valorCodigo('modelo_placa'), 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off', 'data-resumo-campo' => 'modelo_placa']]) ?>
                </div>
                <?php if ($modo === 'edicao' && $principalSemClasse !== '') { ?>
                    <div class="mt-3"><?= component('input', ['name' => $p . 'principal', 'id' => $i . '-principal', 'label' => 'Código principal (cadastro anterior, sem classificação)', 'value' => array_key_exists('principal', $entrada) ? $valorDe('principal') : $principalSemClasse, 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?></div>
                <?php } ?>
                <p class="mt-2 text-caption text-muted">Nenhum código é obrigatório. A pesquisa ignora hífen, espaço e maiúsculas. O código do modelo da placa não é o modelo comercial do aparelho.<?= e($modo === 'edicao' ? ' Para corrigir, digite o código certo no mesmo campo; para remover um código, use o cadastro geral.' : '') ?></p>
                <?php if ($modo === 'novo') { ?>
                    <div class="mt-3 grid min-w-0 gap-3" data-codigos-extras>
                        <?php foreach (array_values(is_array($entrada['extras'] ?? null) ? $entrada['extras'] : []) as $n => $extra) {
                            $this->load->view('trifase/catalogo-codigo-extra', ['indiceExtra' => (string) ($n + 1), 'tipoExtra' => (string) ($extra['tipo'] ?? ''), 'valorExtra' => (string) ($extra['valor'] ?? ''), 'prefixoExtra' => $p, 'idExtra' => $i]);
                        } ?>
                    </div>
                    <template data-modelo-codigo><?php $this->load->view('trifase/catalogo-codigo-extra', ['indiceExtra' => '__i__', 'tipoExtra' => '', 'valorExtra' => '', 'prefixoExtra' => $p, 'idExtra' => $i]); ?></template>
                    <div class="mt-3"><?= component('button', ['label' => 'Adicionar outro código', 'icon' => 'plus', 'variant' => 'outline', 'attrs' => ['data-adicionar-codigo' => true]]) ?></div>
                <?php } elseif ($modo === 'edicao') {
                    $outros = [];
                    foreach ($codigosPorTipo as $tipoCodigo => $lista) {
                        if (! in_array($tipoCodigo, ['principal', ...trifaseCatalogoCodigosFixos()], true)) {
                            foreach ($lista as $codigo) {
                                $outros[] = ($tiposCodigo[$tipoCodigo] ?? $tipoCodigo) . ': ' . $codigo->valor;
                            }
                        }
                    } ?>
                    <?php if ($outros !== []) { ?><p class="mt-2 text-caption text-muted"><?= e('Outros códigos já cadastrados: ' . implode(' · ', $outros)) ?></p><?php } ?>
                <?php } ?>
            </fieldset>
            <div class="contents" data-catalogo-atributos data-grupo="tecnica" data-exceto="aplicacao" data-os="1" aria-live="polite">
                <?php $this->load->view('trifase/catalogo-atributos', array_replace($atributosCampos([], ['aplicacao', ...$redundantes], 'tecnica'), ['prefixoAtributos' => $p . 'attr', 'idAtributos' => $i . '-attr'])); ?>
            </div>
            <?= component('input', ['name' => $p . 'revisao', 'id' => $i . '-revisao', 'label' => 'Revisão', 'value' => $revisao, 'help' => 'Revisões diferentes são cadastros diferentes.', 'attrs' => ['maxlength' => 40, 'autocomplete' => 'off', 'data-resumo-campo' => 'revisao']]) ?>
            <div class="contents" data-catalogo-atributos data-grupo="complementar" data-os="1" aria-live="polite">
                <?php $this->load->view('trifase/catalogo-atributos', array_replace($atributosCampos([], $redundantes, 'complementar'), ['prefixoAtributos' => $p . 'attr', 'idAtributos' => $i . '-attr'])); ?>
            </div>
            <div class="sm:col-span-2"><?= component('textarea', ['name' => $p . 'observacoes_tecnicas', 'id' => $i . '-observacoes-tecnicas', 'label' => 'Observações técnicas do cadastro', 'value' => $observacoes,
                'help' => 'Sobre o modelo (não sobre este atendimento). As observações internas do atendimento ficam na Análise técnica.', 'attrs' => ['maxlength' => 5000, 'rows' => 2]]) ?></div>
        </div>
        <?php if ($modo === 'novo') { ?>
            <details class="min-w-0 rounded-card border border-border p-3" <?= e(! empty($abrirVariante) ? 'open' : '') ?>>
                <summary class="cursor-pointer text-label-md text-text">É uma variante de um cadastro já existente?</summary>
                <div class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">
                    <p class="text-caption text-muted sm:col-span-2">Só preencha se o mesmo P/N e revisão existirem com outro firmware, EEPROM, parâmetros ou aplicação. Sem isso, o cadastro existente deve ser reaproveitado.</p>
                    <?= component('input', ['name' => $p . 'variante', 'id' => $i . '-variante', 'label' => 'Diferença desta variante', 'value' => $valorDe('variante'), 'attrs' => ['maxlength' => 100]]) ?>
                    <?= component('input', ['name' => $p . 'justificativa_variante', 'id' => $i . '-justificativa', 'label' => 'Justificativa da variante', 'value' => $valorDe('justificativa_variante'), 'attrs' => ['maxlength' => 2000]]) ?>
                </div>
            </details>
        <?php } ?>
    <?php } ?>
</div>
