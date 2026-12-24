<?php
/** Histórico das alterações de um cadastro. Valores podem ser listas (atributos): vira "rótulo: valor" por linha. */
$textoHistorico = static fn (mixed $valor): string => is_array($valor)
    ? implode("\n", array_map(static fn ($chave, $item) => is_int($chave) ? (string) $item : $chave . ': ' . (is_array($item) ? implode(', ', $item) : (string) $item), array_keys($valor), $valor)) ?: '(nenhum)'
    : (string) $valor;
?>
    <details class="min-w-0 rounded-card border border-border bg-surface p-4 sm:p-6">
    <summary class="text-heading-sm text-text">Histórico das alterações</summary>
        <ol class="mt-4 grid min-w-0 gap-4">
            <?php foreach ($historicoCadastro as $eventoCadastro) { ?>
                <li class="min-w-0 border-b border-border pb-4">
                    <p class="text-caption text-muted"><?= e($eventoCadastro->criado_em . ' · Operador #' . (int) $eventoCadastro->usuario_id) ?></p>
                    <?php foreach (['antes' => 'Antes', 'depois' => 'Depois'] as $ladoCadastro => $nomeLadoCadastro) { ?>
                        <h3 class="mt-2 text-label-md text-text"><?= e($nomeLadoCadastro) ?></h3>
                        <?php foreach (json_decode($eventoCadastro->$ladoCadastro, true) as $campoCadastro => $valorCadastro) { ?>
                            <p class="whitespace-pre-wrap break-words text-body-md text-text"><?= e(($campoCadastro === 'categoria' && is_string($valorCadastro) ? 'Categoria: ' . (trifaseCategoriasClientes()[$valorCadastro] ?? $valorCadastro) : ucfirst((string) $campoCadastro) . ': ' . $textoHistorico($valorCadastro))) ?></p>
                        <?php } ?>
                    <?php } ?>
                    <p class="mt-2 whitespace-pre-wrap break-words text-body-md text-muted"><?= e('Motivo: ' . $eventoCadastro->motivo) ?></p>
                </li>
            <?php } ?>
            <?php if ($historicoCadastro === []) { ?><li class="text-muted">Nenhuma alteração registrada.</li><?php } ?>
        </ol>
    </details>
