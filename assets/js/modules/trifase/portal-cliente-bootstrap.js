(function () {
    'use strict';

    var estado = document.querySelector('[data-portal-estado]');
    var form = document.getElementById('portal-sessao');
    var token = (window.location.hash || '').replace(/^#/, '');

    function falhar() {
        if (estado) {
            estado.textContent = 'Link inválido. Solicite um novo link à assistência técnica.';
        }
        if (form) {
            form.hidden = true;
        }
    }

    if (!form || !/^[a-f0-9]{64}$/.test(token)) {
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
