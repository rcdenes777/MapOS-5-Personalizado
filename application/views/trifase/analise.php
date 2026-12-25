<?php
/**
 * Bloco 4: análise técnica. Dois campos independentes, cada um com seu controle de adicionar/editar, que abre no próprio
 * bloco e grava só aquele campo (Os::salvarAnalise):
 *
 *  - Laudo técnico — Público (os.laudoTecnico): pode ser mostrado ao cliente;
 *  - Observações técnicas — Internas (os.observacoes): nunca sai da assistência (o servidor remove o campo de toda
 *    resposta ao cliente; ver osSemCamposInternos()).
 *
 * Trecho [data-os-parte="pilotoanalise"], renderizado de novo depois de salvar.
 *
 * @var object $os
 * @var array  $pode
 */
$podeEditarAnalise = (bool) ($pode['editar_tecnico'] ?? false);
$camposAnalise = [
    'laudo' => ['Laudo técnico', 'Público', 'info', 'laudo técnico', $os->laudoTecnico, 'O texto do laudo pode ser mostrado ao cliente.'],
    'observacoes' => ['Observações técnicas', 'Internas', 'warning', 'observação técnica', $os->observacoes, 'Somente a assistência vê: medições, suspeitas, componentes e procedimentos. Nunca é enviado ao cliente.'],
];
foreach ($camposAnalise as $chaveAnalise => [$tituloAnalise, $visibilidadeAnalise, $varianteAnalise, $nomeAnalise, $valorAnalise, $ajudaAnalise]) {
    $temTexto = trim(strip_tags((string) $valorAnalise)) !== '';
    $idForm = 'analise-' . $chaveAnalise; ?>
    <div class="os-ref-sub" id="<?= e('os-' . $idForm) ?>">
        <h3>
            <?= e($tituloAnalise) ?>
            <?= component('pill-status', ['label' => $visibilidadeAnalise, 'variant' => $varianteAnalise, 'class' => 'ml-2 align-middle']) ?>
        </h3>
        <div class="os-ref-texto"><?= $temTexto ? componenteConteudo(osTextoExibicao($valorAnalise)) : e('Nenhum registro.') ?></div>
        <?php if ($podeEditarAnalise) { ?>
            <button type="button" class="os-ref-largo os-ref-botao" data-ref-abrir="<?= e($idForm) ?>" aria-expanded="false" aria-controls="<?= e($idForm) ?>"><?= icon($temTexto ? 'pencil' : 'plus', ['class' => 'size-4']) ?><?= e(($temTexto ? 'Editar ' : 'Adicionar ') . $nomeAnalise) ?></button>
            <form id="<?= e($idForm) ?>" class="os-ref-local" method="post" action="<?= e(site_url('os/salvarAnalise')) ?>" novalidate hidden data-os-acao="analise">
                <input type="hidden" name="idOs" value="<?= e((int) $os->idOs) ?>">
                <input type="hidden" name="campo" value="<?= e($chaveAnalise) ?>">
                <?= component('textarea', ['name' => 'texto', 'id' => $idForm . '-texto', 'label' => $tituloAnalise . ' — ' . $visibilidadeAnalise, 'value' => $temTexto ? osTextoParaEdicao((string) $valorAnalise) : '', 'rows' => 5, 'help' => $ajudaAnalise, 'attrs' => ['maxlength' => 20000]]) ?>
                <div class="os-ref-acoes">
                    <button type="button" class="os-ref-botao" data-ref-cancelar="<?= e($idForm) ?>">Cancelar</button>
                    <?= component('button', ['label' => 'Salvar', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
                </div>
            </form>
        <?php } ?>
    </div>
<?php } ?>
