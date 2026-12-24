import { preencherDados, valoresIdentidade, iniciarTecnico, CAMPOS_IDENTIDADE } from '../../lib/catalogo-referencia.js';

/** O autocomplete escolhe o catálogo; a unidade continua sendo cadastrada separadamente. */
export default function iniciar(secao) {
    const busca = secao.querySelector('[data-modelo-busca]');
    if (!busca) return;
    const form = busca.closest('form');
    const marca = form.elements.namedItem('marca');
    const modelo = form.elements.namedItem('modelo');
    const tipo = form.elements.namedItem('tipo');
    const id = form.elements.namedItem('modelo_id');
    const obter = (nome) => form.elements.namedItem(nome);
    const tecnico = iniciarTecnico(form);
    const valoresAtuais = () => [tipo.value, marca.value.trim(), modelo.value.trim(), ...valoresIdentidade(obter)].join("\u0000");
    let valoresCatalogo = id.value ? valoresAtuais() : '';
    const desanexar = () => {
        if (id.value !== '' && valoresAtuais() !== valoresCatalogo) {
            id.value = '';
            valoresCatalogo = '';
            tecnico?.liberar();
        }
    };
    busca.addEventListener('autocomplete-escolha', (evento) => {
        const dados = evento.detail?.dados;
        if (!dados) return;
        marca.value = dados.marca;
        modelo.value = dados.modelo;
        tipo.value = dados.tipo;
        preencherDados(obter, dados);
        tecnico?.escolher(dados);
        valoresCatalogo = valoresAtuais();
    });
    marca.addEventListener('input', desanexar);
    modelo.addEventListener('input', desanexar);
    tipo.addEventListener('change', desanexar);
    for (const nome of CAMPOS_IDENTIDADE) obter(nome)?.addEventListener('input', desanexar);
    form.querySelector('[data-equipamento-limpar-modelo]').addEventListener('click', () => {
        id.value = '';
        valoresCatalogo = '';
        busca.querySelector('input:not([type=hidden])').value = '';
        tecnico?.limpar();
        marca.focus();
    });
}
