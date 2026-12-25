<?php
/**
 * Bloco 4: análise técnica. Dois campos independentes, cada um com seu próprio trecho [data-os-parte] e seu controle de
 * adicionar/editar, que abre no próprio bloco e grava só aquele campo (Os::salvarAnalise):
 *
 *  - Laudo técnico — Público (os.laudoTecnico): pode ser mostrado ao cliente;
 *  - Observações técnicas — Internas (os.observacoes): nunca sai da assistência (o servidor remove o campo de toda
 *    resposta ao cliente).
 * Salvar um não troca o outro: um rascunho aberto no segundo campo continua intacto.
 *
 * @var object $os
 * @var array  $pode
 */
foreach (['laudo', 'observacoes'] as $chaveAnalise) { ?>
    <div data-os-parte="<?= e('pilotoanalise' . $chaveAnalise) ?>"><?php $this->load->view('trifase/analise-campo', ['chaveAnalise' => $chaveAnalise]); ?></div>
<?php }
