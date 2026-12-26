<?php
$id = (int) $osFinanceira->idOs;
$csrfNome = $this->security->get_csrf_token_name();
$csrfValor = $this->security->get_csrf_hash();
$permite = fn ($p) => $this->permission->checkPermission($this->session->userdata('permissao'), $p);
$disponiveis = $financeiroDisponiveis ?? [];
$cobrancaOperacoes ??= false;
$reversoes = $financeiroReversoes ?? [];
$reversiveis = $permite('reverterFinanceiro') ? ($financeiroReversiveis ?? []) : [];
if (! ($administracaoFinanceira ?? false)) {
    // Reverter desconto ou correção da forma é exclusivo da administração (D01/D14).
    $reversiveis = array_diff_key($reversiveis, array_flip(array_map(fn ($e) => (int) $e->id, array_filter($financeiroEventos, fn ($e) => in_array($e->tipo, ['desconto', 'forma'], true)))));
}
$tipos = array_column($financeiroEventos, 'tipo', 'id');
$formaAntes = [];
$formaVigente = [];
$recebimentoDaForma = [];
foreach ($financeiroEventos as $e) {
    // Reprodução cronológica: cada reversão só vale a partir do momento em que aparece.
    if ($e->tipo === 'receber') {
        $formaVigente[(int) $e->id] = (string) $e->forma;
    } elseif ($e->tipo === 'forma') {
        $formaAntes[(int) $e->id] = $formaVigente[(int) $e->recebimento_id] ?? '';
        $recebimentoDaForma[(int) $e->id] = (int) $e->recebimento_id;
        $formaVigente[(int) $e->recebimento_id] = (string) $e->forma;
    } elseif ($e->tipo === 'reverter' && isset($formaAntes[(int) $e->referencia_id])) {
        $formaVigente[$recebimentoDaForma[(int) $e->referencia_id]] = $formaAntes[(int) $e->referencia_id];
    }
}
$textosReversao = [
    'cancelar' => ['Reativar cobrança', 'Reativação da cobrança', 'O saldo volta a ser devido pelo cliente, considerando recebimentos e estornos já registrados. Nenhum dinheiro entra ou sai.'],
    'devolver' => ['Reverter lançamento de estorno', 'Reversão do estorno', 'Use somente se o dinheiro não foi devolvido ao cliente. Não é um novo recebimento: a saída lançada por engano deixa o caixa e o recebimento original volta a valer.'],
    'desconto' => ['Reverter desconto', 'Reversão do desconto', 'O desconto deixa de valer. Nenhum dinheiro entra ou sai.'],
    'forma' => ['Reverter correção da forma', 'Reversão da forma de pagamento', 'Volta a valer a forma anterior deste recebimento. Valor, data e saldo não mudam.'],
    'estornar' => ['Reverter correção', 'Reversão da correção de recebimento', 'O recebimento corrigido por engano volta a valer, com a data original. Não registra outro pagamento.'],
];
$cancelado = $financeiroComposicao['cancelado_c'] ?? 0;
$opcoes = [];
$estornosAnteriores = [];
$retificacoes = [
    'lancamento_incorreto' => 'Recebimento lançado incorretamente',
    'nao_compensado' => 'Pagamento não compensado',
    'validar_saldo_anterior' => 'Saldo anterior validado',
];
foreach ($financeiroEventos as $e) {
    if ($e->tipo === 'receber' && isset($disponiveis[(int) $e->id])) {
        $restante = $disponiveis[(int) $e->id];
        $opcoes[(string) $e->id] = '#' . $e->id . ' · ' . ($restante < (int) $e->valor_c ? 'resta ' . dinheiro($restante / 100) . ' de ' : '')
            . dinheiro($e->valor_c / 100) . ' · ' . dataBr($e->data_evento);
    }
    if ($e->tipo === 'estornar' && empty($e->retificacao_cancelamento) && ! isset($reversoes[(int) $e->id])) {
        $estornosAnteriores = [(string) $e->id => '#' . $e->id . ' · Estorno do recebimento #' . ($e->referencia_id ?? $e->recebimento_id) . ' · ' . dataBr($e->data_evento)];
    }
}
$cancelada = $osFinanceira->status === 'Cancelado';
$temDevolucao = ($financeiroResumo['reembolsado_c'] ?? 0) > 0
    || array_filter($financeiroEventos, fn ($e) => $e->tipo === 'devolver' && ! isset($reversoes[(int) $e->id])) !== [];
$podeRetificar = $cancelada && $permite('retificarFinanceiroCancelado') && ! $temDevolucao
    && ($financeiroResumo['abatimento_garantia_c'] ?? 0) === 0
    && ($financeiroResumo['total_c'] ?? 0) > 0
    && $financeiroResumo['total_c'] === ($totalConfirmadoCancelamento ?? null);
$saldoAnterior = $cancelada && ($financeiroResumo['saldo_c'] ?? 0) > 0 && ! ($acertoCancelamentoReceber ?? false);
?>
<div class="flex flex-col gap-4 py-4">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-heading-xl text-text"><?= e('Financeiro da OS #' . $id) ?></h1><p class="mt-2 text-body-md text-muted">O pagamento e o andamento do serviço são controles independentes.</p></div>
        <?php if (function_exists('trifaseInterfacePiloto') && trifaseInterfacePiloto()) { ?>
            <?= component('button', ['label' => 'Financeiro das OS', 'variant' => 'outline', 'href' => site_url('financeiro/ordens')]) ?>
        <?php } ?>
        <?= component('button', ['label' => 'Voltar à OS', 'variant' => 'outline', 'href' => site_url('os/visualizar/' . $id)]) ?>
    </header>
    <div class="flex flex-wrap items-center gap-3">
        <span class="text-body-md text-muted">Andamento do serviço</span><?= component('pill-status', osStatusPill($osFinanceira->status)) ?>
        <?php if ($cancelamentoPendenteFinanceiro ?? false) { ?>
            <?= component('pill-status', ['label' => 'Cancelamento solicitado — aguardando análise financeira', 'variant' => 'warning', 'class' => 'max-w-full whitespace-normal']) ?>
            <?= component('button', ['label' => 'Analisar cancelamento', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('trifase_cancelamentos/visualizar/' . $id)]) ?>
        <?php } ?>
    </div>
    <?php if ($financeiroErro) { ?><?= component('alert', ['variant' => 'danger', 'message' => $financeiroErro]) ?><?php } ?>
    <?php if ($financeiroResumo === null) { ?>
        <section class="rounded-card border border-border bg-surface p-4">
            <h2 class="text-heading-sm text-text">Cobrança ainda não registrada neste módulo</h2>
            <p class="my-3 text-body-md text-muted">O valor vem dos produtos, serviços e descontos da OS. Registrar a cobrança não finaliza o serviço.</p>
            <?php if ((int) $osFinanceira->faturado === 1) { ?>
                <?= component('alert', ['variant' => 'warning', 'message' => 'Esta OS já possui faturamento anterior. A conversão exige conciliação; não será criada outra cobrança.']) ?>
            <?php if ($permite('eOs') && $permite('eLancamento')) { ?>
                    <div class="mt-3"><?= component('button', ['label' => 'Conferir faturamento antigo', 'variant' => 'outline', 'href' => site_url('trifase_financeiro/conciliar/' . $id)]) ?></div>
                <?php } ?>
            <?php } elseif ($permite('eOs') && $permite('aLancamento')) { ?>
                <form method="post" action="<?= e(site_url('trifase_financeiro/formalizar/' . $id)) ?>" class="flex flex-col gap-3" novalidate <?= js_module('formulario/padrao') ?>>
                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>">
                    <?= component('input', ['name' => 'vencimento', 'label' => 'Vencimento', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
                    <div><?= component('button', ['label' => 'Registrar cobrança', 'type' => 'submit']) ?></div>
                </form>
            <?php } ?>
        </section>
    <?php } else { ?>
        <?php if (($financeiroResumo['abatimento_garantia_c'] ?? 0) > 0) { ?>
            <section class="rounded-card border border-border bg-surface p-4">
                <h2 class="text-heading-sm text-text">Ajustes por garantia</h2>
                <p class="mt-2 text-body-md text-text"><?= e('Total original: ' . dinheiro($financeiroResumo['total_original_c'] / 100) . ' · recebimentos originais líquidos de correções: ' . dinheiro($financeiroResumo['recebido_original_c'] / 100)) ?></p>
                <p class="mt-2 text-body-md text-text"><?= e('Dinheiro devolvido: ' . dinheiro($financeiroResumo['reembolsado_c'] / 100) . ' · abatimento da cobrança: ' . dinheiro($financeiroResumo['abatimento_garantia_c'] / 100)) ?></p>
                <p class="mt-2 text-caption text-muted">Os totais abaixo já consideram esses ajustes. Recebimentos e comprovantes anteriores permanecem no histórico.</p>
            </section>
        <?php } ?>
        <div class="grid gap-3 sm:grid-cols-3">
            <?php foreach (['acordado_c' => 'Valor acordado', 'descontos_c' => 'Desconto concedido', 'recebimentos_c' => 'Total de recebimentos', 'estornado_c' => 'Total estornado', 'recebido_c' => 'Recebido líquido', 'cancelado_c' => 'Valor cancelado', 'saldo_c' => 'Saldo a receber'] as $campo => $rotulo) { ?>
                <?php if ($campo === 'descontos_c' && (int) $financeiroComposicao[$campo] === 0) {
                    continue;
                } ?>
                <section class="rounded-card border border-border bg-surface p-4"><h2 class="text-caption text-muted"><?= e($rotulo) ?></h2><p class="mt-2 text-heading-lg text-text"><?= e(dinheiro($financeiroComposicao[$campo] / 100)) ?></p>
                    <?php if ($campo === 'estornado_c' && $financeiroComposicao[$campo] > 0) { ?><p class="mt-1 text-caption text-muted"><?= e('Correções ' . dinheiro($financeiroComposicao['corrigido_c'] / 100) . ' · devolvido ao cliente ' . dinheiro($financeiroComposicao['devolvido_c'] / 100)) ?></p><?php } ?>
                </section>
            <?php } ?>
        </div>
        <div class="flex flex-wrap items-center gap-3"><span class="text-body-md text-muted">Situação de pagamento</span><?= component('pill-status', ['label' => $financeiroResumo['situacao'], 'variant' => $financeiroResumo['saldo_c'] !== 0 ? 'warning' : ($cancelado > 0 ? 'neutral' : 'success')]) ?></div>
        <?php if ($permite('aLancamento') && $financeiroResumo['saldo_c'] > 0 && ($osFinanceira->status !== 'Cancelado' || ($acertoCancelamentoReceber ?? false))) { ?>
            <section class="rounded-card border border-border bg-surface p-4">
                <h2 class="mb-3 text-heading-sm text-text">Registrar recebimento</h2>
                <?php $this->load->view('trifase/formulario-recebimento', ['recebimentoIntegrado' => false]); ?>
            </section>
        <?php } ?>
        <?php require APPPATH . 'views/trifase/ajustes-pagamento.php'; ?>
        <?php if ($saldoAnterior) { ?>
            <?= component('alert', ['variant' => 'warning', 'message' => 'Este saldo exige validação financeira antes de registrar recebimentos.']) ?>
        <?php } ?>
        <?php if ($permite('estornarRecebimento') && $opcoes !== [] && ! ($devolucaoSemVinculo ?? $temDevolucao)
            && (! $cancelada || ($acertoCancelamentoOriginalReceber ?? false))) { ?>
            <section class="rounded-card border border-border bg-surface p-4">
                <h2 class="mb-3 text-heading-sm text-text">Corrigir recebimento</h2>
                <p class="mb-3 text-caption text-muted">Use quando o recebimento foi lançado incorretamente. O estorno corrige o registro e recompõe o saldo. Não devolve dinheiro ao cliente.</p>
                <form id="trifase-estorno" method="post" action="<?= e(site_url('trifase_financeiro/estornar/' . $id)) ?>" class="grid gap-3 sm:grid-cols-2">
                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                    <input type="hidden" name="historico_conferido" value="<?= e($historicoRevisao ?? 0) ?>">
                    <?= component('select', ['name' => 'evento_id', 'label' => 'Recebimento a estornar', 'options' => $opcoes, 'required' => true]) ?>
                    <?= component('input', ['name' => 'data', 'id' => 'trifase-estorno-data', 'label' => 'Data da correção', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
                    <?php if ($cobrancaOperacoes) { ?><?= component('input', ['name' => 'valor', 'id' => 'trifase-estorno-valor', 'label' => 'Valor a corrigir (R$)', 'help' => 'Deixe em branco para corrigir todo o valor disponível.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?><?php } ?>
                    <div><?= component('button', ['label' => 'Corrigir recebimento', 'variant' => 'outline', 'type' => 'submit', 'disabled' => true, 'attrs' => ['data-modal-abrir' => 'confirmar-trifase-estorno', 'data-modal-validar-formulario' => 'trifase-estorno']]) ?></div>
                </form>
                <?= component('modal-confirm', ['id' => 'confirmar-trifase-estorno', 'title' => 'Estornar este registro?', 'message' => 'O valor corrigido deixará de compor o recebido e voltará ao saldo pendente. O histórico será preservado. Nenhum dinheiro será transferido.', 'confirm_label' => 'Confirmar Estorno', 'digitar' => ['formulario' => 'trifase-estorno', 'os' => $id, 'operacao' => 'Correção de recebimento', 'disponiveis' => array_map(fn ($v) => dinheiro($v / 100), $disponiveis)]]) ?>
            </section>
        <?php } ?>
        <?php if ($cobrancaOperacoes && $permite('estornarRecebimento') && $permite('aLancamento') && $opcoes !== [] && ! ($devolucaoSemVinculo ?? false)) { ?>
            <section class="rounded-card border border-border bg-surface p-4">
                <h2 class="mb-3 text-heading-sm text-text">Estornar recebimento (dinheiro devolvido)</h2>
                <p class="mb-3 text-caption text-muted">Registre somente uma devolução já feita ao cliente. O MapOS não executa Pix nem transferência.</p>
                <form id="trifase-devolucao" method="post" action="<?= e(site_url('trifase_financeiro/devolver/' . $id)) ?>" class="grid gap-3 sm:grid-cols-2">
                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                    <input type="hidden" name="historico_conferido" value="<?= e($historicoRevisao ?? 0) ?>">
                    <?= component('select', ['name' => 'evento_id', 'id' => 'trifase-devolucao-evento', 'label' => 'Recebimento devolvido', 'options' => $opcoes, 'required' => true]) ?>
                    <?= component('input', ['name' => 'valor', 'id' => 'trifase-devolucao-valor', 'label' => 'Valor devolvido (R$)', 'required' => true, 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
                    <?= component('input', ['name' => 'data', 'id' => 'trifase-devolucao-data', 'label' => 'Data da devolução', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
                    <?= component('select', ['name' => 'forma', 'id' => 'trifase-devolucao-forma', 'label' => 'Forma da devolução', 'options' => ['Pix' => 'Pix', 'Dinheiro' => 'Dinheiro', 'Cartão de Crédito' => 'Cartão de Crédito', 'Cartão de Débito' => 'Cartão de Débito', 'Transferência' => 'Transferência'], 'required' => true]) ?>
                    <?= component('select', ['name' => 'destino', 'id' => 'trifase-devolucao-destino', 'label' => 'O que fazer com a cobrança', 'placeholder' => 'Escolha uma opção', 'options' => ['manter' => 'Manter a cobrança: o cliente volta a dever o valor'] + ($permite('cancelarCobranca') ? ['cancelar' => 'Cancelar a cobrança: encerrar a dívida de ' . dinheiro($financeiroResumo['total_c'] / 100) . ' após devolver todo o valor recebido'] : []), 'required' => true]) ?>
                    <div><?= component('button', ['label' => 'Estornar recebimento', 'variant' => 'outline', 'type' => 'submit', 'disabled' => true, 'attrs' => ['data-modal-abrir' => 'confirmar-trifase-devolucao', 'data-modal-validar-formulario' => 'trifase-devolucao']]) ?></div>
                </form>
                <?= component('modal-confirm', ['id' => 'confirmar-trifase-devolucao', 'title' => 'Registrar a devolução ao cliente?', 'message' => 'Confirme que o dinheiro já foi devolvido. A saída entra no caixa e o recebimento original é preservado. A cobrança será mantida ou cancelada conforme a opção escolhida no formulário.', 'confirm_label' => 'Confirmar devolução', 'digitar' => ['formulario' => 'trifase-devolucao', 'os' => $id, 'operacao' => 'Estorno de recebimento', 'disponiveis' => array_map(fn ($v) => dinheiro($v / 100), $disponiveis)]]) ?>
            </section>
        <?php } ?>
        <?php if ($cobrancaOperacoes && $permite('cancelarCobranca') && $financeiroResumo['recebido_c'] === 0 && $financeiroResumo['saldo_c'] > 0) { ?>
            <section class="rounded-card border border-border bg-surface p-4">
                <h2 class="mb-3 text-heading-sm text-text">Cancelar cobrança</h2>
                <p class="mb-3 text-caption text-muted">Encerra o saldo sem registrar pagamento. O valor acordado, o histórico e o andamento do serviço são preservados.</p>
                <form id="trifase-cancelar-cobranca" method="post" action="<?= e(site_url('trifase_financeiro/cancelar_cobranca/' . $id)) ?>" class="grid gap-3 sm:grid-cols-2">
                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                    <input type="hidden" name="historico_conferido" value="<?= e($historicoRevisao ?? 0) ?>">
                    <input type="hidden" name="saldo_conferido" value="<?= e($financeiroResumo['saldo_c']) ?>">
                    <div class="self-end"><?= component('button', ['label' => 'Cancelar cobrança', 'variant' => 'outline', 'type' => 'submit', 'disabled' => true, 'attrs' => ['data-modal-abrir' => 'confirmar-trifase-cancelar', 'data-modal-validar-formulario' => 'trifase-cancelar-cobranca']]) ?></div>
                </form>
                <?= component('modal-confirm', ['id' => 'confirmar-trifase-cancelar', 'title' => 'Cancelar a cobrança de ' . dinheiro($financeiroResumo['saldo_c'] / 100) . '?', 'message' => 'O saldo a receber ficará zerado e a situação será Cobrança cancelada, não paga. O valor acordado permanece no histórico. Um administrador pode reativar a cobrança.', 'confirm_label' => 'Confirmar cancelamento', 'cancel_label' => 'Voltar', 'digitar' => ['formulario' => 'trifase-cancelar-cobranca', 'os' => $id, 'operacao' => 'Cancelamento de cobrança', 'valor' => dinheiro($financeiroResumo['saldo_c'] / 100)]]) ?>
            </section>
        <?php } ?>
        <?php if ($podeRetificar && ($saldoAnterior ? $estornosAnteriores !== [] : $opcoes !== [])) { ?>
            <section class="rounded-card border border-border bg-surface p-4">
                <h2 class="mb-3 text-heading-sm text-text"><?= $saldoAnterior ? 'Validar saldo anterior' : 'Retificar acerto do cancelamento' ?></h2>
                <p class="mb-3 text-caption text-muted"><?= $saldoAnterior
                    ? 'Confira o saldo total, o histórico e o último estorno antes de liberar o saldo existente para recebimento.'
                    : 'Use para corrigir um recebimento lançado incorretamente ou um pagamento que não foi compensado. O valor devido no acerto é preservado.' ?></p>
                <form id="trifase-retificacao" method="post" action="<?= e(site_url('trifase_financeiro/retificar/' . $id)) ?>" class="grid gap-3 sm:grid-cols-2">
                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                    <?php if ($saldoAnterior) { ?>
                        <input type="hidden" name="tipo_retificacao" value="validar_saldo_anterior">
                    <?php } else { ?>
                        <?= component('select', ['name' => 'tipo_retificacao', 'label' => 'Tipo de retificação', 'options' => ['' => 'Selecione', 'lancamento_incorreto' => $retificacoes['lancamento_incorreto'], 'nao_compensado' => $retificacoes['nao_compensado']], 'required' => true]) ?>
                    <?php } ?>
                    <?= component('select', ['name' => 'evento_id', 'label' => $saldoAnterior ? 'Último estorno registrado' : 'Recebimento a corrigir', 'options' => ['' => 'Selecione'] + ($saldoAnterior ? $estornosAnteriores : $opcoes), 'required' => true]) ?>
                    <?= component('input', ['name' => 'data', 'id' => 'trifase-retificacao-data', 'label' => 'Data da retificação', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true]) ?>
                    <div><?= component('button', ['label' => 'Revisar retificação', 'variant' => 'outline', 'type' => 'submit', 'disabled' => true, 'attrs' => ['data-modal-abrir' => 'confirmar-trifase-retificacao', 'data-modal-validar-formulario' => 'trifase-retificacao']]) ?></div>
                </form>
                <?= component('modal-confirm', ['id' => 'confirmar-trifase-retificacao', 'title' => 'Registrar retificação financeira?', 'message' => 'A OS continuará cancelada. A retificação será registrada no histórico e o saldo devido ficará disponível para recebimento. Nenhum dinheiro será devolvido.', 'confirm_label' => 'Confirmar retificação', 'digitar' => ['formulario' => 'trifase-retificacao', 'os' => $id, 'operacao' => $saldoAnterior ? 'Validação do saldo anterior' : 'Retificação do acerto do cancelamento'] + ($saldoAnterior ? ['valor' => dinheiro($financeiroResumo['saldo_c'] / 100)] : ['disponiveis' => array_map(fn ($v) => dinheiro($v / 100), $disponiveis)])]) ?>
            </section>
        <?php } ?>
        <section class="rounded-card border border-border bg-surface p-4">
            <h2 class="mb-3 text-heading-sm text-text">Histórico financeiro</h2>
            <?php if ($financeiroEventos === []) { ?><p class="text-body-md text-muted">Nenhuma movimentação registrada.</p><?php } ?>
            <ul class="flex flex-col gap-3">
                <?php foreach ($financeiroEventos as $e) { ?>
                    <li class="border-b border-border pb-3 text-body-md text-text">
                        <?php
                        $rotulo = match ($e->tipo) {
                            'receber' => 'Recebimento',
                            'desconto' => 'Desconto concedido',
                            'forma' => 'Correção da forma de pagamento · recebimento #' . $e->recebimento_id,
                            'devolver' => empty($e->recebimento_id) ? 'Devolução por cancelamento' : 'Devolução ao cliente · recebimento #' . $e->recebimento_id,
                            'cancelar' => 'Cancelamento de cobrança',
                            'reverter' => $textosReversao[$tipos[$e->referencia_id]][1] . ' · registro #' . $e->referencia_id . ' (sem movimento de dinheiro)',
                            'regularizar' => 'Validação do saldo anterior · estorno de referência #' . $e->referencia_id,
                            default => empty($e->recebimento_id) ? 'Estorno do registro #' . $e->referencia_id : 'Correção parcial do recebimento #' . $e->recebimento_id,
                        };
                    if ($e->tipo === 'estornar' && isset($retificacoes[$e->retificacao_cancelamento ?? ''])) {
                        $rotulo .= ' · Retificação: ' . $retificacoes[$e->retificacao_cancelamento];
                    }
                    $valor = $e->tipo === 'regularizar' ? '' : ($e->tipo === 'forma'
                        ? ' · ' . ($formaAntes[(int) $e->id] ?? '') . ' → ' . $e->forma
                        : ' · ' . dinheiro($e->valor_c / 100) . ($e->forma === '' ? '' : ' · ' . $e->forma));
                    ?>
                        <?= e('#' . $e->id . ' · ' . $rotulo . $valor . ' · ' . dataBr($e->data_evento) . ' · Operador #' . $e->usuario_id . (empty($e->criado_em) ? '' : ' · registrado em ' . date('d/m/Y H:i', strtotime($e->criado_em)))) ?>
                        <?php if ($e->tipo === 'receber') { ?>
                            <div class="mt-2"><?= component('link', ['label' => ! isset($disponiveis[(int) $e->id]) ? 'Consultar registro estornado' : 'Abrir recibo deste recebimento', 'href' => site_url('trifase_financeiro/recibo/' . $id . '/' . (int) $e->id), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?></div>
                        <?php } ?>
                        <?php if ($e->motivo) { ?><p class="mt-1 text-caption text-muted"><?= e($e->motivo) ?></p><?php } ?>
                        <?php if ($e->tipo === 'receber' && ! isset($disponiveis[(int) $e->id])) { ?><p class="mt-1 text-caption text-muted">Registro estornado; preservado para consulta.</p><?php } ?>
                        <?php if (isset($reversoes[(int) $e->id])) { ?><p class="mt-1 text-caption text-muted"><?= e('Sem efeito: revertido pelo registro #' . $reversoes[(int) $e->id] . '.') ?></p><?php } ?>
                        <?php if (array_key_exists((int) $e->id, $reversiveis)) { ?>
                            <?php [$acaoReversao, $operacaoReversao, $efeitoReversao] = $textosReversao[$e->tipo]; ?>
                            <?php if ($reversiveis[(int) $e->id] !== null) { ?>
                                <p class="mt-1 text-caption text-muted"><?= e($acaoReversao . ' indisponível: ' . $reversiveis[(int) $e->id]) ?></p>
                            <?php } else { ?>
                                <form id="<?= e('trifase-reverter-' . (int) $e->id) ?>" method="post" action="<?= e(site_url('trifase_financeiro/reverter/' . $id)) ?>" class="mt-2">
                                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                                    <input type="hidden" name="historico_conferido" value="<?= e($historicoRevisao ?? 0) ?>"><input type="hidden" name="evento_id" value="<?= e((int) $e->id) ?>">
                                    <?= component('button', ['label' => $acaoReversao, 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'disabled' => true, 'attrs' => ['data-modal-abrir' => 'confirmar-trifase-reverter-' . (int) $e->id, 'data-modal-validar-formulario' => 'trifase-reverter-' . (int) $e->id]]) ?>
                                </form>
                                <?= component('modal-confirm', ['id' => 'confirmar-trifase-reverter-' . (int) $e->id, 'title' => $acaoReversao . '?', 'message' => $efeitoReversao, 'confirm_label' => 'Confirmar reversão', 'cancel_label' => 'Voltar', 'icon' => 'history',
                                    'digitar' => ['formulario' => 'trifase-reverter-' . (int) $e->id, 'os' => $id, 'operacao' => $operacaoReversao . ' · registro #' . (int) $e->id, 'valor' => dinheiro($e->valor_c / 100)]]) ?>
                            <?php } ?>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>
</div>
