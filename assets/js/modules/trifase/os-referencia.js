// Visualização da OS (views/trifase/os.php, protótipo aprovado): comportamento próprio da tela.
//
// - Formulários locais: [data-ref-abrir="id"] mostra o formulário no próprio bloco (sem mudar a rolagem), [data-ref-cancelar]
//   fecha e descarta; ao concluir a gravação (evento os-acao-concluida, de os/tela), o formulário se fecha sozinho.
// - Fotografias: [data-ref-fotografar="id"] abre o seletor de arquivos e envia assim que há escolha (formulário de anexo).
// - Rolagem: formulários que recarregam a página guardam a posição (e a janela aberta) e a restauram na volta.
// - data-abrir: abre uma janela ao carregar (links antigos ?secao=).
//
// Não envia nada por conta própria: as gravações são as dos formulários data-os-acao e dos endpoints existentes.

const CHAVE = 'trifase-os-rolagem';
const VALIDADE_MS = 60_000;
const VALIDADE_RETORNO_MS = 1_800_000; // quem sai para o cadastro técnico volta à mesma posição por até 30 min

/** Posição guardada para esta OS, ou null se não existe, é de outra OS ou já venceu. */
export function lerRolagem(texto, os, agora = Date.now()) {
    try {
        const dado = JSON.parse(texto ?? 'null');
        if (!dado || String(dado.os) !== String(os) || !Number.isFinite(dado.y) || agora - dado.t > (Number.isFinite(dado.v) ? dado.v : VALIDADE_MS)) return null;

        return { y: dado.y, janela: typeof dado.janela === 'string' ? dado.janela : '' };
    } catch {
        return null;
    }
}

export const guardarRolagem = (os, y, janela, agora = Date.now(), validade = VALIDADE_MS) => JSON.stringify({ os: String(os), y: Math.max(0, Math.round(y)), janela: janela || '', t: agora, v: validade });

/**
 * Quanto rolar para que um formulário recém-aberto fique inteiro acima da barra fixa, sem levá-lo ao topo nem ao fim da página.
 * Zero quando já está visível; nunca rola a ponto de esconder o topo do formulário.
 */
export function deslocamentoParaRevelar(caixa, alturaJanela, alturaBarra, folga = 12, topoMinimo = 72) {
    const limite = alturaJanela - alturaBarra - folga;
    if (caixa.bottom <= limite) return 0;

    return Math.max(0, Math.min(caixa.bottom - limite, caixa.top - topoMinimo));
}

export default function iniciar(marca, { doc = document, janela = window, armazenamento = janela.sessionStorage } = {}) {
    const os = marca.dataset.os;
    const abrirJanela = (id) => {
        const dialogo = id ? doc.getElementById(id) : null;
        if (dialogo?.tagName === 'DIALOG' && !dialogo.open) dialogo.showModal();
    };

    // ---- formulários locais --------------------------------------------------------------------------------------------
    const abertos = new Set();

    const abrir = (id, gatilho) => {
        const local = doc.getElementById(id);
        if (!local) return;
        local.hidden = false;
        abertos.add(id);
        (gatilho ?? doc.querySelector(`[data-ref-abrir="${id}"]`))?.setAttribute('aria-expanded', 'true');
        const primeiro = local.querySelector('input:not([type=hidden]), textarea, select');
        // O formulário abre abaixo do botão, onde a pessoa já está olhando; só rola o mínimo se a barra fixa o encobrir.
        primeiro?.focus({ preventScroll: true });
        const barra = doc.querySelector('.os-ref-barra');
        const dy = deslocamentoParaRevelar(local.getBoundingClientRect(), janela.innerHeight, barra ? barra.getBoundingClientRect().height : 0);
        if (dy > 0) janela.scrollBy({ top: dy, behavior: 'instant' });
    };

    const fechar = (id, { descartar = true, devolverFoco = false } = {}) => {
        const local = doc.getElementById(id);
        if (!local) return;
        local.hidden = true;
        abertos.delete(id);
        const gatilho = doc.querySelector(`[data-ref-abrir="${id}"]`);
        gatilho?.setAttribute('aria-expanded', 'false');
        if (descartar) {
            const form = local.matches('form') ? local : local.querySelector('form');
            form?.reset();
        }
        if (devolverFoco) gatilho?.focus({ preventScroll: true });
    };

    doc.addEventListener('click', (evento) => {
        const abrirBtn = evento.target.closest?.('[data-ref-abrir]');
        if (abrirBtn) {
            const id = abrirBtn.dataset.refAbrir;
            const local = doc.getElementById(id);
            if (local && !local.hidden) fechar(id, { descartar: false, devolverFoco: true });
            else abrir(id, abrirBtn);

            return;
        }
        const cancelar = evento.target.closest?.('[data-ref-cancelar]');
        if (cancelar) fechar(cancelar.dataset.refCancelar, { devolverFoco: true });
    });

    doc.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        const alvo = evento.target.closest?.('.os-ref-local');
        if (alvo?.id) fechar(alvo.id, { devolverFoco: true });
    });

    // Gravou: fecha o formulário que estava aberto no bloco desta ação (o trecho pode ter sido trocado e já vir fechado).
    doc.addEventListener('os-acao-concluida', (evento) => {
        const { formId, acao } = evento.detail ?? {};
        for (const id of [...abertos]) {
            const local = doc.getElementById(id);
            const form = local?.matches('form') ? local : local?.querySelector('form');
            if (!local || (formId && form?.id === formId) || (!formId && form?.dataset.osAcao === acao)) fechar(id, { descartar: false });
        }
    });

    // ---- ida ao cadastro técnico: a posição e a janela aberta voltam com "Voltar à OS de origem" -------------------------------
    doc.addEventListener('click', (evento) => {
        if (evento.target.closest?.('[data-ref-retorno]')) {
            armazenamento?.setItem(CHAVE, guardarRolagem(os, janela.scrollY, doc.querySelector('dialog[open]')?.id, Date.now(), VALIDADE_RETORNO_MS));
        }
    });

    // ---- barra fixa: a ação cuja janela está aberta fica destacada ----------------------------------------------------------
    doc.addEventListener('click', (evento) => {
        const botao = evento.target.closest?.('.os-ref-barra [data-modal-abrir]');
        if (botao) botao.setAttribute('data-ativo', '');
    });
    // O 'close' de uma confirmação interna (ex.: excluir anexo) não apaga o destaque da janela que continua aberta.
    doc.addEventListener('close', () => {
        if (!doc.querySelector('dialog[open]')) doc.querySelectorAll('.os-ref-barra [data-ativo]').forEach((x) => x.removeAttribute('data-ativo'));
    }, true);

    // ---- fotografias ---------------------------------------------------------------------------------------------------
    doc.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-ref-fotografar]');
        if (gatilho) doc.getElementById(gatilho.dataset.refFotografar)?.click();
    });
    doc.addEventListener('change', (evento) => {
        const campo = evento.target;
        if (campo?.id !== 'os-fotos-arquivos' || !campo.files?.length) return;
        campo.form?.requestSubmit();
    });

    // ---- rolagem e janela preservadas quando a página recarrega ---------------------------------------------------------------
    doc.addEventListener('submit', (evento) => {
        const form = evento.target;
        if (!(form instanceof janela.HTMLFormElement) || form.dataset.osAcao || evento.defaultPrevented) return;
        const aberta = doc.querySelector('dialog[open]');
        armazenamento?.setItem(CHAVE, guardarRolagem(os, janela.scrollY, aberta?.id));
    }, true);

    // Gravação que recarrega a OS (ex.: atualizar a identificação técnica): a posição e a janela aberta voltam junto.
    doc.addEventListener('os-vai-navegar', () => {
        armazenamento?.setItem(CHAVE, guardarRolagem(os, janela.scrollY, doc.querySelector('dialog[open]')?.id));
    });

    const guardada = lerRolagem(armazenamento?.getItem(CHAVE), os);
    if (guardada) {
        armazenamento.removeItem(CHAVE);
        janela.requestAnimationFrame(() => janela.scrollTo({ top: guardada.y, behavior: 'instant' }));
        abrirJanela(guardada.janela);
    } else if (marca.dataset.abrir) {
        abrirJanela(marca.dataset.abrir);
    }
}
