<?php
/** Conteúdo da janela "Identificação do equipamento nesta OS" (correção versionada e histórico das correções). */
$this->load->view('trifase/equipamento-correcao', ['os' => $os, 'equipamentoDaOs' => $pilotoEquipamento ?? null, 'pilotoPodeCorrigirEquipamento' => ($pilotoPodeCorrigirEquipamento ?? false) && ($pilotoEquipamento ?? null) !== null, 'pilotoCorrecoesEquipamento' => $pilotoCorrecoesEquipamento ?? [], 'correcaoAberta' => true]);
