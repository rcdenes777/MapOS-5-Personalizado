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
 * Bloco "tipo de equipamento + atributos do tipo". Ao trocar o tipo, o servidor devolve os campos daquele tipo (validação e rótulos ficam
 * no servidor), um pedido por contêiner [data-catalogo-atributos] e só da seção dele (data-grupo: tecnica, complementar ou vazio = todos).
 * Ao escolher uma referência existente, mostra os dados dela sem permitir editar: a OS nunca altera em silêncio o cadastro de outros clientes.
 *
 * @param {Element} escopo elemento que é, ou contém, o [data-catalogo-tecnico]
 */
export function iniciarTecnico(escopo) {
    const raiz = escopo.matches?.('[data-catalogo-tecnico]') ? escopo : escopo.querySelector('[data-catalogo-tecnico]');
    if (!raiz) return null;
    const tipo = raiz.querySelector('[data-catalogo-tipo]');
    const alvos = [...raiz.querySelectorAll('[data-catalogo-atributos]')];
    if (!tipo || alvos.length === 0) return null;
    let chamada = 0;
    let referencia = '';
    // Na ficha, a referência já existe: trocar o tipo traz de volta os valores guardados daquele tipo, em vez de campos vazios que apagariam tudo ao salvar.
    const base = raiz.dataset.modeloId ?? '';

    async function carregar({ modeloId = '', leitura = false } = {}) {
        const minha = ++chamada;
        await Promise.all(alvos.map(async (alvo) => {
            const parametros = new URLSearchParams({
                tipo_id: tipo.value, prefixo: raiz.dataset.prefixo ?? 'attr', id_base: raiz.dataset.idBase ?? 'attr',
                exigir: raiz.dataset.exigir ?? '0', leitura: leitura ? '1' : '0', modelo_id: modeloId, grupo: alvo.dataset.grupo ?? '',
            });
            try {
                const resposta = await get(`${raiz.dataset.url}?${parametros}`);
                if (minha === chamada) alvo.innerHTML = resposta.html ?? '';
            } catch {
                if (minha === chamada) alvo.textContent = 'Não foi possível carregar os atributos deste tipo. Recarregue a página.';
            }
        }));
    }

    tipo.addEventListener('change', () => carregar({ modeloId: base }));
    // O módulo liga depois do carregamento da página: se um tipo já foi escolhido antes disso, o evento se perdeu e os campos ficariam vazios.
    if (!tipo.disabled && tipo.value !== '' && alvos.every((alvo) => alvo.childElementCount === 0)) carregar({ modeloId: base });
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

/** Troca o marcador de índice de uma linha-modelo por um número único (ids, for, nomes e ajudas não se repetem na tela). */
export function numerarLinha(html, numero) {
    return String(html).replaceAll('__i__', String(numero));
}

/**
 * "+ Adicionar outro código": acrescenta linhas a partir de um <template>. Cada linha tem classificação e código; o servidor
 * ignora as vazias. As linhas já enviadas (e devolvidas após um erro) vêm renderizadas pelo servidor.
 */
export function iniciarCodigos(escopo) {
    const lista = escopo.querySelector('[data-codigos-extras]');
    const modelo = escopo.querySelector('template[data-modelo-codigo]');
    const botao = escopo.querySelector('[data-adicionar-codigo]');
    if (!lista || !modelo || !botao) return null;
    let numero = lista.querySelectorAll('[data-codigo-extra]').length;
    botao.addEventListener('click', () => {
        numero += 1;
        const molde = escopo.ownerDocument.createElement('div');
        molde.innerHTML = numerarLinha(modelo.innerHTML, numero);
        const linha = molde.firstElementChild;
        lista.append(linha);
        linha.querySelector('input')?.focus();
    });
    lista.addEventListener('click', (evento) => {
        const remover = evento.target.closest?.('[data-remover-codigo]');
        if (remover) remover.closest('[data-codigo-extra]')?.remove();
    });

    return { total: () => lista.querySelectorAll('[data-codigo-extra]').length };
}
