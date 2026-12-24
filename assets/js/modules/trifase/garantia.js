import { iniciarAutocomplete } from '../../lib/autocomplete.js';

/** Troca em garantia: liga os autocompletes da tela (produto do estoque). Os da identificação do substituto são do módulo trifase/identificacao. */
export default function iniciar(secao) {
    for (const wrapper of secao.querySelectorAll('[data-autocomplete]')) {
        if (!wrapper.closest('[data-identificacao]')) iniciarAutocomplete(wrapper);
    }
}
