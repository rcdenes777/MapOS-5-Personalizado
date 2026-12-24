import { iniciarCodigos, iniciarTecnico } from '../../lib/catalogo-referencia.js';

/** Cadastro de equipamento ou placa e ficha: o tipo escolhido define os atributos exibidos; códigos adicionais sob demanda. */
export default function iniciar(secao) {
    iniciarTecnico(secao);
    iniciarCodigos(secao);
}
