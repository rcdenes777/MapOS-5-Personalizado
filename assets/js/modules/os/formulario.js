// Formulário de OS (views/os/formulario.php, #2842): liga os autocompletes de
// cliente, técnico e termo de garantia (lib/autocomplete.js). A validação, o
// carregamento do botão e o envio ficam com o módulo formulario/padrao, no
// <form>.

import { iniciarAutocomplete } from '../../lib/autocomplete.js';

function iniciarOpcoesMoveis(elemento) {
    const detalhe = elemento.querySelector('[data-os-opcoes-moveis]');
    if (!detalhe) return;

    const destino = detalhe.querySelector('[data-os-opcoes-campos]');
    const grupos = [...elemento.querySelectorAll('[data-os-opcao-movel]')].map((grupo) => {
        const origem = document.createComment('Posição dos campos no desktop');
        grupo.before(origem);
        return { grupo, origem };
    });
    const celular = window.matchMedia('(width < 40rem)');
    const ajustar = () => {
        const foco = document.activeElement;
        const campoEmFoco = grupos.some(({ grupo }) => grupo.contains(foco));
        if (celular.matches) {
            destino.append(...grupos.map(({ grupo }) => grupo));
            detalhe.hidden = false;
            if (campoEmFoco || destino.querySelector('[aria-invalid="true"]')) detalhe.open = true;
        } else {
            for (const { grupo, origem } of grupos) origem.after(grupo);
            detalhe.hidden = true;
        }
        if (campoEmFoco) foco.focus({ preventScroll: true });
    };

    ajustar();
    celular.addEventListener('change', ajustar);
}

export default function iniciar(elemento) {
    iniciarOpcoesMoveis(elemento);
    // Os autocompletes da identificação do equipamento são ligados por trifase/identificacao.
    for (const wrapper of elemento.querySelectorAll('[data-autocomplete]')) {
        if (!wrapper.closest('[data-identificacao]')) iniciarAutocomplete(wrapper);
    }
    const novoCliente = elemento.querySelector('[data-nova-os-cliente]');
    novoCliente?.addEventListener('click', () => {
        const origem = novoCliente.closest('[data-autocomplete-novo-modal]');
        const modal = document.getElementById(origem?.dataset.autocompleteNovoModal);
        if (!origem || !modal) return;
        const selecionado = elemento.querySelector('[name=clientes_id]')?.value;
        const texto = selecionado ? '' : origem.querySelector('input:not([type=hidden])').value.trim();
        origem.dispatchEvent(new CustomEvent('autocomplete-novo', { bubbles: true, detail: { texto } }));
        modal.showModal();
    });
}
