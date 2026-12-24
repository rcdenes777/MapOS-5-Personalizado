/** Dados técnicos opcionais da referência escolhida no catálogo; a revisão e a variante fazem parte da identidade. */
export const CAMPOS_DADOS = ['revisao', 'variante', 'linha', 'categoria', 'tipo_equipamento', 'tecnologia', 'aplicacao', 'funcao_placa'];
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
