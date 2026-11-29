(function () {
    'use strict';

    var estado = document.querySelector('[data-portal-estado]');
    var form = document.getElementById('portal-sessao');
    var painel = form ? form.getAttribute('data-painel') : null;
    var hash = window.location.hash || '';
    var token = hash.replace(/^#/, '');

    function falhar() {
        if (estado) {
            estado.textContent = 'Link inválido. Solicite um novo link à assistência técnica.';
        }
        if (form) {
            form.hidden = true;
        }
    }

    if (!form) {
        falhar();
        return;
    }

    // Sem fragmento, segue para a sessão existente por navegação limpa. Com
    // fragmento inválido, nunca reutiliza a sessão anterior: mostra o erro.
    if (hash === '' || hash === '#') {
        if (painel) {
            window.location.replace(painel);
        } else {
            falhar();
        }
        return;
    }

    if (!/^[a-f0-9]{64}$/.test(token)) {
        falhar();
        return;
    }

    // Remove o fragmento do histórico antes de qualquer navegação.
    if (window.history && window.history.replaceState) {
        window.history.replaceState(null, '', window.location.pathname + window.location.search);
    }

    var campo = form.querySelector('input[name="token"]');
    if (!campo) {
        falhar();
        return;
    }
    campo.value = token;
    form.submit();
}());
