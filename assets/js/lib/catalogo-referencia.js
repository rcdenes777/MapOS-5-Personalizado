import { get } from './http.js';

/** Campos universais da referência escolhida no catálogo; revisão e variante fazem parte da identidade. */
export const CAMPOS_DADOS = ['revisao', 'variante', 'linha'];
export const CAMPOS_IDENTIDADE = ['revisao', 'variante'];

/** @param {(nome: string) => ({value: string}|null)} obter */
export function preencherDados(obter, dados) {
    for (const nome of CAMPOS_DADOS) {
        const campo = obter(nome);
        if (campo) campo.value = dados[nome] ?? '';
    }
}

export function valoresIdentidade(obter) {
    return CAMPOS_IDENTIDADE.map((nome) => obter(nome)?.value.trim() ?? '');
}

/**
 * Bloco "tipo de equipamento + atributos do tipo". Ao trocar o tipo, o servidor devolve os campos daquele tipo
 * (validação e rótulos ficam no servidor). Ao escolher uma referência existente, mostra os dados dela sem permitir
 * editar: a OS nunca altera em silêncio o cadastro usado por outros clientes.
 */
export function iniciarTecnico(escopo) {
    const raiz = escopo.querySelector('[data-catalogo-tecnico]');
    if (!raiz) return null;
    const tipo = raiz.querySelector('select');
    const alvo = raiz.querySelector('[data-catalogo-atributos]');
    let chamada = 0;
    let referencia = '';
    // Na ficha, a referência já existe: trocar o tipo traz de volta os valores guardados daquele tipo, em vez de campos vazios que apagariam tudo ao salvar.
    const base = raiz.dataset.modeloId ?? '';

    async function carregar({ modeloId = '', leitura = false } = {}) {
        const minha = ++chamada;
        const parametros = new URLSearchParams({
            tipo_id: tipo.value, prefixo: raiz.dataset.prefixo ?? 'attr', id_base: raiz.dataset.idBase ?? 'attr',
            exigir: raiz.dataset.exigir ?? '0', leitura: leitura ? '1' : '0', modelo_id: modeloId,
        });
        try {
            const resposta = await get(`${raiz.dataset.url}?${parametros}`);
            if (minha === chamada) alvo.innerHTML = resposta.html ?? '';
        } catch {
            if (minha === chamada) alvo.textContent = 'Não foi possível carregar os atributos deste tipo. Recarregue a página.';
        }
    }

    tipo.addEventListener('change', () => carregar({ modeloId: base }));
    // O módulo liga depois do carregamento da página: se um tipo já foi escolhido antes disso, o evento se perdeu e os campos ficariam vazios.
    if (!tipo.disabled && tipo.value !== '' && alvo.childElementCount === 0) carregar({ modeloId: base });
    raiz.dataset.pronto = '1';

    return {
        carregar,
        /** Referência do catálogo escolhida: tipo e atributos dela, somente leitura. */
        escolher(dados) {
            referencia = String(dados.id ?? '');
            tipo.value = String(dados.tipo_id ?? '');
            tipo.disabled = true;
            return carregar({ modeloId: referencia, leitura: true });
        },
        /** O código foi alterado: passa a ser outra referência. Mantém o que estava na tela, agora editável. */
        liberar() {
            if (!tipo.disabled) return null;
            tipo.disabled = false;
            return carregar({ modeloId: referencia, leitura: false });
        },
        limpar() {
            referencia = '';
            tipo.disabled = false;
            tipo.value = '';
            return carregar({ modeloId: base });
        },
    };
}
