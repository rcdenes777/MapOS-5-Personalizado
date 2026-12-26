// Confirmação por digitação de operações sensíveis (modal-confirm com a prop
// "digitar"). O <dialog> mostra a operação, pede a justificativa e só libera o
// botão com a frase digitada. O servidor valida a frase de novo.
//
// Os campos do diálogo pertencem ao formulário (atributo form) e ficam
// desativados enquanto ele está fechado, para não travar a validação da tela.

export const FRASE = 'SIM, CONFIRMO';

export function fraseConfere(texto) {
    return String(texto ?? '').trim().toUpperCase() === FRASE;
}

/** Mesmo formato aceito por valorDecimal() (status_helper.php). */
export function valorEmReais(texto) {
    let valor = String(texto ?? '').replace(/R\$|[\s\u00a0]/g, '');
    if (valor.includes(',')) {
        valor = valor.replaceAll('.', '').replace(',', '.');
    }
    return /^\d+(\.\d{1,2})?$/.test(valor)
        ? 'R$ ' + Number(valor).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        : null;
}

/** Valor digitado; em branco, todo o disponível do registro escolhido. */
export function valorEnvolvido(formulario, disponiveis = {}) {
    const digitado = formulario.elements.valor?.value ?? '';
    return digitado.trim() !== '' ? valorEmReais(digitado) ?? 'Valor inválido' : disponiveis[formulario.elements.evento_id?.value] ?? '—';
}

/** Escolhas já feitas na tela, para conferência antes de confirmar. */
export function escolhas(formulario, dialogo) {
    return [...formulario.elements]
        .filter((campo) => ['INPUT', 'SELECT', 'TEXTAREA'].includes(campo.tagName)
            && !['hidden', 'submit', 'button', 'checkbox'].includes(campo.type) && campo.name !== 'valor'
            && !dialogo.contains(campo) && campo.labels?.length && campo.value !== '')
        .map((campo) => [
            campo.labels[0].textContent.replace('*', '').trim(),
            campo.tagName === 'SELECT' ? campo.selectedOptions[0]?.textContent.trim() ?? ''
                : (campo.type === 'date' ? campo.value.split('-').reverse().join('/') : campo.value),
        ]);
}

export default function iniciar(area, raiz = document) {
    const dialogo = area.closest('dialog');
    const formulario = raiz.getElementById(area.dataset.formulario);
    const botao = dialogo?.querySelector('[data-confirmacao-enviar]');
    if (!dialogo || !formulario || !botao) {
        return;
    }
    const campos = [...area.querySelectorAll('input, textarea')];
    const frase = area.querySelector('[name="confirmacao"]');
    const motivo = area.querySelector('[name="motivo"]');
    const valor = area.querySelector('[data-confirmacao-valor]');
    const lista = area.querySelector('[data-confirmacao-escolhas]');
    const rotulo = botao.textContent;
    let enviado = false;
    let dadosConferidos = null;
    const dadosDaOperacao = () => JSON.stringify([...formulario.elements]
        .filter((campo) => ['INPUT', 'SELECT', 'TEXTAREA'].includes(campo.tagName) && !dialogo.contains(campo))
        .map((campo) => [campo.name, campo.value, campo.checked, campo.disabled]));

    const atualizar = () => {
        botao.disabled = enviado || !dialogo.open || dadosConferidos !== dadosDaOperacao()
            || !fraseConfere(frase.value) || motivo.value.trim() === '';
    };
    const alternar = () => {
        for (const campo of campos) {
            campo.disabled = !dialogo.open;
        }
        frase.value = '';
        motivo.value = '';
        dadosConferidos = dialogo.open ? dadosDaOperacao() : null;
        if (dialogo.open) {
            if (valor) {
                valor.textContent = valorEnvolvido(formulario, JSON.parse(area.dataset.disponiveis || '{}'));
            }
            lista?.replaceChildren(...escolhas(formulario, dialogo).map(([nome, texto]) => {
                const linha = raiz.createElement('p');
                linha.textContent = `${nome}: ${texto}`;
                return linha;
            }));
            motivo.focus();
        }
        atualizar();
    };

    dialogo.addEventListener('modal-aberto', alternar);
    dialogo.addEventListener('close', alternar);
    area.addEventListener('input', atualizar);
    const invalidarAoEditar = (evento) => {
        if (dialogo.open && !dialogo.contains(evento.target)) {
            alternar();
        }
    };
    formulario.addEventListener('input', invalidarAoEditar);
    formulario.addEventListener('change', invalidarAoEditar);
    formulario.addEventListener('submit', (evento) => {
        atualizar();
        if (enviado || botao.disabled) {
            evento.preventDefault();
            return;
        }
        enviado = true;
        botao.disabled = true;
        botao.textContent = 'Enviando…';
    });
    // Voltar do navegador restaura a página congelada no meio do envio.
    raiz.defaultView?.addEventListener('pageshow', (evento) => {
        if (evento.persisted) {
            enviado = false;
            botao.textContent = rotulo;
            alternar();
        }
    });
    alternar();
}
