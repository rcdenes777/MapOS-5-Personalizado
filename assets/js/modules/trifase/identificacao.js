// Identificação do equipamento (views/trifase/identificacao-equipamento.php): Categoria → Tipo → como identificar → informações técnicas.
// Uma só lógica para a Nova OS, a identificação de uma OS existente e a troca em garantia.
//
// - Categoria e tipo são autocompletes (lib/autocomplete.js). O tipo só lista os da categoria; "+ Adicionar" abre o cadastro rápido
//   (só o nome) e o item criado fica escolhido, sem perder o que já foi preenchido na OS (as janelas têm formulário próprio).
// - Escolher um equipamento já cadastrado carrega as informações dele (consulta), preenche categoria e tipo e dispensa digitar marca,
//   código ou tipo de novo. Mudar a categoria ou o tipo depois revalida a escolha: um vínculo inconsistente é desfeito.
// - "Editar cadastro" corrige o cadastro geral numa janela, com aviso, motivo e histórico; a OS em preenchimento não é tocada.
// - Os campos de unidade (selo, série, IMEI, itens, estado) ficam no bloco de recepção da tela; aqui só se liga e desliga quem
//   pertence a cada escolha ([data-ident-ativo]) e se mostra o IMEI para os tipos em que ele existe ([data-ident-imei]).

import { iniciarAutocompletes } from '../../lib/autocomplete.js';
import { iniciarCodigos } from '../../lib/catalogo-referencia.js';
import { mensagemDoCampo, mostrarErroDoCampo } from '../../lib/formulario.js';
import { get as getPadrao, post as postPadrao } from '../../lib/http.js';
import { mostrarToast } from '../../lib/toast.js';

/** O que cada escolha significa para o servidor: modo (novo | existente | vazio) e origem (cadastrado | novo). */
export const ESCOLHAS = {
    cadastrado: { modo: 'novo', origem: 'cadastrado' },
    novo: { modo: 'novo', origem: 'novo' },
    unidade: { modo: 'existente', origem: 'cadastrado' },
    depois: { modo: '', origem: 'cadastrado' },
};

export const modoDaEscolha = (escolha) => ESCOLHAS[escolha] ?? ESCOLHAS.cadastrado;

/** IMEI só existe nos tipos de aparelho recebidos como celular. Sem tipo conhecido, não se pede. */
export const imeiAplicavel = (recebido) => recebido === 'celular';

const comParametros = (base, parametros) => {
    const url = new URL(base, 'http://x');
    for (const [chave, valor] of Object.entries(parametros)) {
        if (valor !== '' && valor !== null && valor !== undefined) url.searchParams.set(chave, String(valor));
        else url.searchParams.delete(chave);
    }

    return base.startsWith('http') ? url.toString() : `${url.pathname}${url.search}`;
};

/** URL da busca de equipamentos cadastrados, filtrada pelo que já foi escolhido (o tipo é mais específico que a categoria). */
export function urlDeModelos(base, { categoria = '', tipo = '' } = {}) {
    return comParametros(base, { categoria_id: tipo === '' ? categoria : '', tipo_id: tipo });
}

export const urlDeTipos = (base, categoria) => comParametros(base, { categoria_id: categoria });

export const urlDeUnidades = (base, cliente) => comParametros(base, { cliente_id: /^\d+$/.test(String(cliente)) && Number(cliente) > 0 ? String(cliente) : '' });

/** Linha-resumo de um equipamento novo, montada com o que já foi digitado. */
export function resumoDoNovo({ categoria = '', tipo = '', marca = '', linha = '', pn = '', pcb = '', modelo_placa: modeloPlaca = '', revisao = '' } = {}) {
    const partes = [categoria, tipo, marca, linha];
    if (pn) partes.push(`P/N ${pn}`);
    if (pcb) partes.push(`PCB/Chassi ${pcb}`);
    if (modeloPlaca) partes.push(`Modelo da placa ${modeloPlaca}`);
    if (revisao) partes.push(`Rev. ${revisao}`);

    return partes.map((p) => String(p).trim()).filter(Boolean).join(' · ');
}

/** Texto que vai para a descrição da OS: marca e o primeiro código informado. */
export function descricaoDoNovo({ marca = '', pn = '', pcb = '', modelo_placa: modeloPlaca = '' } = {}) {
    return [marca, pn || pcb || modeloPlaca].map((p) => String(p).trim()).filter(Boolean).join(' · ');
}

/** A escolha de equipamento já feita continua valendo para a nova categoria/tipo? Cadastro antigo sem tipo vale sempre. */
export function escolhaContinuaValida(referencia, { categoria = '', tipo = '' } = {}) {
    if (!referencia || referencia.tipo_id === '') return true;
    if (tipo !== '') return referencia.tipo_id === tipo;
    if (categoria !== '') return referencia.categoria_id === categoria;

    return true;
}

/**
 * Controle de respostas assíncronas fora de ordem: cada nova escolha, limpeza ou reabertura chama `nova()`; ao voltar do servidor,
 * só a resposta cuja geração ainda é a vigente pode alterar a tela ou o formulário.
 */
export function criarGeracao() {
    let atual = 0;

    return { nova: () => ++atual, vigente: (n) => n === atual, invalidar: () => { atual += 1; } };
}

const ocultar = (elemento, oculto) => {
    elemento.hidden = oculto;
    if ('disabled' in elemento) elemento.disabled = oculto;
};

export default function iniciar(raiz, { get = getPadrao, post = postPadrao, doc = document } = {}) {
    const base = raiz.dataset.idBase;
    const p = raiz.dataset.prefixo ?? '';
    const pega = (id) => doc.getElementById(`${base}-${id}`);
    const formulario = raiz.closest('form');
    const nome = (campo) => `${p}${campo}`;
    const campo = (campoNome) => formulario?.elements.namedItem(nome(campoNome)) ?? raiz.querySelector(`[name="${nome(campoNome)}"]`);

    const categoriaTexto = pega('categoria');
    const categoriaId = pega('categoria-id');
    const tipoTexto = pega('tipo');
    const tipoId = pega('tipo-id');
    const modeloId = pega('modelo-id');
    const modeloTexto = pega('modelo');
    const unidadeId = pega('unidade-id');
    const unidadeTexto = pega('unidade');
    const categoriaWrapper = raiz.querySelector('[data-ident-categoria]');
    const tipoWrapper = raiz.querySelector('[data-ident-tipo]');
    const modeloWrapper = raiz.querySelector('[data-ident-modelo]');
    const unidadeWrapper = raiz.querySelector('[data-ident-unidade]');
    const tecnico = raiz.querySelector('[data-ident-tecnico]');
    const resumo = raiz.querySelector('[data-ident-resumo]');
    const corpoLeitura = raiz.querySelector('[data-ident-corpo-leitura]');
    const corpoNovo = raiz.querySelector('[data-ident-corpo-novo]');
    const blocoEditar = raiz.querySelector('[data-ident-editar]');
    const classificacao = raiz.querySelector('[data-ident-classificacao]');
    const modoOculto = raiz.querySelector('[data-ident-modo]');
    const origemOculta = raiz.querySelector('[data-ident-origem]');
    const confirmada = raiz.querySelector('[data-ident-unidade-confirmada]');
    const escopoPagina = formulario ?? raiz;
    const cliente = escopoPagina.querySelector('[name=clientes_id]');
    const descricao = escopoPagina.querySelector('[name=descricaoProduto]');
    const blocoDescricao = escopoPagina.querySelector('[data-equipamento-descricao]');
    const podeEditar = raiz.dataset.podeEditar === '1';

    const semCatalogo = raiz.dataset.simples === '1';
    let escolha = raiz.dataset.escolhaInicial || 'cadastrado';
    let recebido = raiz.dataset.recebido ?? '';
    let referencia = modeloId?.value && escolha !== 'unidade' ? { id: modeloId.value, tipo_id: tipoId?.value ?? '', categoria_id: categoriaId?.value ?? '' } : null;
    let inicial = null;
    try {
        inicial = raiz.dataset.refInicial ? JSON.parse(raiz.dataset.refInicial) : null;
    } catch {
        inicial = null;
    }
    let referenciaDaUnidade = escolha === 'unidade' && inicial ? inicial : null;
    let versaoDoCadastro = 0;
    let rotuloAutomatico = descricao?.value ?? '';
    let descricaoManual = descricao?.value ?? '';
    let aplicandoClassificacao = false;
    const geracaoModelo = criarGeracao();
    const geracaoUnidade = criarGeracao();
    const geracaoEdicao = criarGeracao();
    // Seleção "resolvida": o id que está no campo e cuja ficha já foi carregada e mostrada. Id diferente = escolha ainda em trânsito.
    let modeloResolvido = modeloId?.value ?? '';
    let unidadeResolvida = unidadeId?.value ?? '';
    // A ficha (painel de consulta) é uma só e serve a "cadastrado" e a "aparelho já atendido". `fichaDe` diz de quem é a que está na tela
    // ('modelo:ID', 'unidade:ID' ou ''); `fichas` guarda as já carregadas para reexibi-las quando se volta a um modo.
    let fichaDe = '';
    const fichas = new Map();
    if (inicial) fichaDe = escolha === 'unidade' ? `unidade:${unidadeId?.value ?? ''}` : `modelo:${modeloId?.value ?? ''}`;
    let pendentes = 0;  // cadastros em carregamento: enquanto houver, a OS não deve ser enviada com a informação anterior

    iniciarAutocompletes(raiz, { doc });
    if (corpoNovo) iniciarCodigos(corpoNovo);

    // ---- utilidades ---------------------------------------------------------------------------------------------------

    const valorDoCampo = (campoNome) => String(campo(campoNome)?.value ?? '').trim();

    function descrever(texto) {
        if (!descricao || escolha === 'depois') return;
        descricao.value = texto;
        rotuloAutomatico = texto;
    }

    function atualizarResumoDoNovo() {
        if (escolha !== 'novo' || !resumo) return;
        const texto = resumoDoNovo({
            categoria: categoriaTexto?.value, tipo: tipoTexto?.value, marca: valorDoCampo('marca'), linha: valorDoCampo('linha'),
            pn: valorDoCampo('codigo_pn'), pcb: valorDoCampo('codigo_pcb'), modelo_placa: valorDoCampo('codigo_modelo_placa'), revisao: valorDoCampo('revisao'),
        });
        resumo.textContent = texto || 'Preencha a marca e os códigos que conhecer. Só tipo e marca são obrigatórios.';
        descrever(descricaoDoNovo({ marca: valorDoCampo('marca'), pn: valorDoCampo('codigo_pn'), pcb: valorDoCampo('codigo_pcb'), modelo_placa: valorDoCampo('codigo_modelo_placa') }));
    }

    const tipoSimples = raiz.querySelector('[data-identificacao-simples] select');
    if (tipoSimples) {
        recebido = tipoSimples.value;
        tipoSimples.addEventListener('change', () => {
            recebido = tipoSimples.value;
            atualizarImei();
        });
    }

    function atualizarImei() {
        const aplicavel = imeiAplicavel(recebido) && ['cadastrado', 'novo'].includes(escolha);
        for (const bloco of escopoPagina.querySelectorAll('[data-ident-imei]')) ocultar(bloco, !aplicavel);
    }

    function atualizarEscopoDaEscolha() {
        const clienteOk = !cliente || cliente.value !== '';
        for (const elemento of escopoPagina.querySelectorAll('[data-ident-ativo]')) {
            const lista = elemento.dataset.identAtivo.split(/\s+/);
            let ativo = lista.includes(escolha) && clienteOk;
            if (ativo && elemento.dataset.identRequer === 'unidade' && escolha === 'unidade') ativo = Boolean(unidadeId?.value);
            ocultar(elemento, !ativo);
        }
        atualizarImei();
    }

    function definirTecnicoVisivel() {
        if (!tecnico) return;
        const mostrar = escolha === 'novo' || (['cadastrado', 'unidade'].includes(escolha) && Boolean(referenciaDaUnidade ?? referencia));
        tecnico.hidden = !mostrar;
        if (corpoLeitura) corpoLeitura.hidden = escolha === 'novo';
        if (corpoNovo) ocultar(corpoNovo, escolha !== 'novo');
        if (blocoEditar) blocoEditar.hidden = !(podeEditar && escolha !== 'novo' && Boolean(referenciaDaUnidade ?? referencia));
        if (escolha === 'novo') tecnico.open = true;
    }

    // ---- escolha de como identificar ----------------------------------------------------------------------------------

    function aplicarEscolha() {
        const { modo, origem } = modoDaEscolha(escolha);
        if (modoOculto) modoOculto.value = modo;
        // Sem o módulo de cadastros técnicos não há categoria nem referência nova com atributos: a origem é "simples".
        if (origemOculta) origemOculta.value = semCatalogo && escolha === 'novo' ? 'simples' : origem;
        for (const painel of raiz.querySelectorAll('[data-ident-painel]')) ocultar(painel, painel.dataset.identPainel !== escolha);
        if (classificacao) ocultar(classificacao, ['depois', 'unidade'].includes(escolha));
        if (blocoDescricao) blocoDescricao.hidden = escolha !== 'depois';
        if (descricao && escolha === 'depois') descricao.value = descricaoManual;
        if (escolha === 'novo') atualizarResumoDoNovo();
        if (escolha === 'cadastrado' && referencia) resumoDaReferencia(referencia.resumo);
        if (escolha === 'unidade' && referenciaDaUnidade) resumoDaReferencia(referenciaDaUnidade.resumo);
        definirTecnicoVisivel();
        atualizarEscopoDaEscolha();
        atualizarTipoObrigatorio();
    }

    function resumoDaReferencia(texto) {
        if (resumo && texto) resumo.textContent = texto;
    }

    // O tipo é obrigatório só no equipamento novo.
    function atualizarTipoObrigatorio() {
        if (tipoTexto) tipoTexto.required = escolha === 'novo' && !tipoTexto.disabled;
    }

    for (const radio of raiz.querySelectorAll('[data-ident-escolha] input[type=radio]')) {
        radio.addEventListener('change', () => {
            if (!radio.checked) return;
            if (escolha === 'depois' && descricao) descricaoManual = descricao.value;
            // Respostas ainda a caminho pertencem ao painel anterior: não podem escrever no novo.
            geracaoModelo.invalidar();
            geracaoUnidade.invalidar();
            // Escolha ainda em trânsito (o id já está no campo, a ficha não chegou): é descartada em vez de ficar com id e ficha de itens diferentes.
            if (modeloId?.value && modeloId.value !== modeloResolvido) limparReferencia();
            if (unidadeId?.value && unidadeId.value !== unidadeResolvida) limparUnidade();
            escolha = radio.value;
            sincronizarFicha();
            aplicarEscolha();
        });
    }

    // ---- categoria e tipo -----------------------------------------------------------------------------------------------

    const filtros = () => ({ categoria: categoriaId?.value ?? '', tipo: tipoId?.value ?? '' });

    function atualizarUrls() {
        if (modeloWrapper) modeloWrapper.dataset.autocomplete = urlDeModelos(modeloWrapper.dataset.autocomplete.split('?')[0], filtros());
        if (tipoWrapper) tipoWrapper.dataset.autocomplete = urlDeTipos(tipoWrapper.dataset.autocomplete.split('?')[0], categoriaId?.value ?? '');
        if (tipoTexto) {
            tipoTexto.disabled = !categoriaId?.value;
            tipoTexto.placeholder = categoriaId?.value ? 'Clique para listar ou digite' : 'Escolha primeiro a categoria';
        }
        atualizarTipoObrigatorio();
    }

    /**
     * Depois de salvar o cadastro geral, toda ficha guardada ou em uso dele passa a ser a nova, e a que está na tela é redesenhada, mesmo que
     * a janela de edição já tenha sido fechada ou reaberta (a vigência da janela não é a vigência da ficha).
     */
    function atualizarFichas(alvo, resposta) {
        const dadosNovos = { tipo_id: resposta.tipo_id ?? '', categoria_id: resposta.categoria_id ?? '', resumo: resposta.resumo ?? '', marca: resposta.marca ?? '' };
        for (const [chave, guardada] of fichas) {
            if (guardada.dados.id !== String(alvo)) continue;
            const atualizada = { ...guardada, resposta, dados: { ...guardada.dados, ...dadosNovos } };
            // O rótulo do cadastro muda com a edição; o do aparelho é "marca · modelo" e é refeito pelo servidor ao gravar a OS.
            if (chave.startsWith('modelo:') && resposta.rotulo) atualizada.rotulo = resposta.rotulo;
            fichas.set(chave, atualizada);
        }
        for (const atual of [referencia, referenciaDaUnidade]) {
            if (atual && atual.id === String(alvo)) Object.assign(atual, dadosNovos);
        }
        const doModoAtual = escolha === 'cadastrado' ? referencia : escolha === 'unidade' ? referenciaDaUnidade : null;
        if (!fichas.has(fichaDe) && fichaDe !== '' && doModoAtual?.id === String(alvo)) {
            fichas.set(fichaDe, { resposta, dados: { ...doModoAtual } });  // ficha que veio pronta da página: passa a ser guardada como as demais
        }
        const ativa = fichas.get(fichaDe);
        const doModo = (escolha === 'cadastrado' && fichaDe.startsWith('modelo:')) || (escolha === 'unidade' && fichaDe.startsWith('unidade:'));
        if (ativa && doModo && ativa.dados.id === String(alvo)) {
            mostrarReferencia(ativa);
            if (modeloTexto && escolha === 'cadastrado' && ativa.rotulo) {
                modeloTexto.value = ativa.rotulo;
                descrever(ativa.rotulo);
            }
        }
    }

    function esvaziarFicha() {
        if (corpoLeitura) corpoLeitura.replaceChildren();
        if (resumo) resumo.textContent = '';
        fichaDe = '';
    }

    /** Ao entrar num modo, a ficha na tela tem de ser a da seleção desse modo: reexibe a guardada ou, sem como, descarta a seleção. */
    function sincronizarFicha() {
        const chave = escolha === 'cadastrado' ? (modeloResolvido ? `modelo:${modeloResolvido}` : '')
            : escolha === 'unidade' ? (unidadeResolvida ? `unidade:${unidadeResolvida}` : '') : null;
        if (chave === null) return;
        if (chave === '') {
            if (fichaDe !== '') esvaziarFicha();
            return;
        }
        const guardada = fichas.get(chave);
        if (fichaDe === chave) {
            if (guardada?.rotulo) descrever(guardada.rotulo);  // voltando de "novo"/"depois": a descrição é a da seleção, não a do modo anterior
            return;
        }
        if (guardada) {
            mostrarReferencia(guardada);
            fichaDe = chave;
            if (guardada.rotulo) descrever(guardada.rotulo);  // a descrição do produto acompanha a seleção reexibida
            if (escolha === 'cadastrado') referencia = guardada.dados;
            else referenciaDaUnidade = guardada.dados;
            return;
        }
        if (escolha === 'cadastrado') limparReferencia();
        else limparUnidade();
    }

    function limparReferencia(aviso = false) {
        geracaoModelo.invalidar();
        modeloResolvido = '';
        if (!referencia && !modeloId?.value) return;
        referencia = null;
        if (modeloId) modeloId.value = '';
        if (modeloTexto) {
            modeloTexto.value = '';
            modeloTexto.setCustomValidity('');
        }
        if (fichaDe.startsWith('modelo:')) esvaziarFicha();
        definirTecnicoVisivel();
        if (aviso) mostrarToast({ variante: 'info', mensagem: 'O equipamento escolhido não pertence à categoria ou ao tipo selecionado. Escolha outro ou ajuste a classificação.' });
    }

    categoriaId?.addEventListener('change', () => {
        if (aplicandoClassificacao) return;
        // Trocar a categoria invalida o tipo (que é de uma categoria só) e a escolha que não combina mais.
        if (tipoId?.value) {
            tipoId.value = '';
            if (tipoTexto) {
                tipoTexto.value = '';
                tipoTexto.setCustomValidity('');
            }
            recebido = '';
        }
        atualizarUrls();
        if (referencia && !escolhaContinuaValida(referencia, filtros())) limparReferencia(true);
        atualizarImei();
        recarregarAtributos();
        atualizarResumoDoNovo();
    });

    let tipoCriado = null;
    tipoWrapper?.addEventListener('autocomplete-escolha', (evento) => {
        const item = evento.detail?.item;
        recebido = evento.detail?.dados?.recebido ?? (tipoCriado && item && tipoCriado.id === String(item.id) ? tipoCriado.recebido : recebido);
        atualizarImei();
    });
    tipoId?.addEventListener('change', () => {
        if (aplicandoClassificacao) return;
        if (!tipoId.value) recebido = '';
        atualizarUrls();
        if (referencia && !escolhaContinuaValida(referencia, filtros())) limparReferencia(true);
        atualizarImei();
        recarregarAtributos();
        atualizarResumoDoNovo();
    });

    /** Preenche categoria e tipo a partir de um equipamento escolhido (sem disparar a revalidação). */
    function aplicarClassificacao(dados) {
        aplicandoClassificacao = true;
        if (categoriaId && categoriaTexto) {
            categoriaId.value = dados.categoria_id ?? '';
            categoriaTexto.value = dados.categoria_rotulo ?? '';
            categoriaTexto.setCustomValidity('');
        }
        if (tipoId && tipoTexto) {
            tipoId.value = dados.tipo_id ?? '';
            tipoTexto.value = dados.tipo_rotulo ?? '';
            tipoTexto.setCustomValidity('');
        }
        recebido = dados.recebido ?? '';
        aplicandoClassificacao = false;
        atualizarUrls();
        atualizarImei();
    }

    // ---- atributos do tipo (equipamento novo) --------------------------------------------------------------------------

    let pedidoAtributos = 0;
    async function recarregarAtributos() {
        if (!corpoNovo) return;
        const minha = ++pedidoAtributos;
        const url = raiz.dataset.urlCampos;
        await Promise.all([...corpoNovo.querySelectorAll('[data-catalogo-atributos]')].map(async (alvo) => {
            const parametros = new URLSearchParams({
                tipo_id: tipoId?.value ?? '', prefixo: `${p}attr`.replace(/^$/, 'attr'), id_base: `${base}-tec-attr`, exigir: '0', leitura: '0', modelo_id: '',
                grupo: alvo.dataset.grupo ?? '', somente: alvo.dataset.somente ?? '', exceto: alvo.dataset.exceto ?? '', os: alvo.dataset.os ?? '',
            });
            try {
                const resposta = await get(`${url}?${parametros}`);
                if (minha === pedidoAtributos) alvo.innerHTML = resposta.html ?? '';
            } catch {
                if (minha === pedidoAtributos) alvo.textContent = 'Não foi possível carregar as características deste tipo. Recarregue a página.';
            }
        }));
    }

    corpoNovo?.addEventListener('input', atualizarResumoDoNovo);

    // ---- equipamento já cadastrado ------------------------------------------------------------------------------------------

    async function carregarReferencia(id) {
        pendentes += 1;
        let resposta;
        try {
            resposta = await get(`${raiz.dataset.urlInformacoes}/${encodeURIComponent(id)}`);
        } finally {
            pendentes -= 1;
        }

        return { resposta, dados: { id: String(id), tipo_id: resposta.tipo_id ?? '', categoria_id: resposta.categoria_id ?? '', resumo: resposta.resumo ?? '', marca: resposta.marca ?? '' } };
    }

    /** Aplica na tela uma referência já carregada. Só é chamada se a escolha ainda for a vigente. */
    function mostrarReferencia({ resposta }) {
        if (corpoLeitura) corpoLeitura.innerHTML = resposta.html ?? '';
        if (resumo) resumo.textContent = resposta.resumo ?? '';
        versaoDoCadastro = Number(resposta.versao ?? 0);
        aplicarClassificacao(resposta);
    }

    modeloWrapper?.addEventListener('autocomplete-escolha', async (evento) => {
        const item = evento.detail?.item;
        if (!item) return;
        const minha = geracaoModelo.nova();
        try {
            const carregada = await carregarReferencia(item.id);
            if (!geracaoModelo.vigente(minha) || escolha !== 'cadastrado' || modeloId?.value !== String(item.id)) return;  // outra escolha, outro modo ou limpeza aconteceu enquanto carregava
            mostrarReferencia(carregada);
            referencia = carregada.dados;
            modeloResolvido = String(item.id);
            fichaDe = `modelo:${item.id}`;
            fichas.set(fichaDe, { ...carregada, rotulo: item.valor });
            descrever(item.valor);
            definirTecnicoVisivel();
            atualizarEscopoDaEscolha();
        } catch {
            if (!geracaoModelo.vigente(minha)) return;
            limparReferencia();
            mostrarToast({ variante: 'danger', mensagem: 'Não foi possível carregar o equipamento. Tente de novo.' });
        }
    });
    modeloId?.addEventListener('change', () => {
        geracaoModelo.invalidar();
        if (!modeloId.value && referencia) limparReferencia();
    });

    // ---- aparelho já atendido deste cliente ---------------------------------------------------------------------------------

    /** `trocou`: o cliente mudou de verdade (limpa o aparelho); na inicialização só prepara a busca e mantém o que veio da página. */
    function atualizarCliente(trocou = false) {
        if (!unidadeWrapper || !cliente) return;
        unidadeWrapper.dataset.autocomplete = urlDeUnidades(raiz.dataset.urlUnidades, cliente.value);
        if (unidadeTexto) unidadeTexto.disabled = cliente.value === '';
        if (trocou && unidadeId?.value) limparUnidade();
        atualizarEscopoDaEscolha();
    }

    function limparUnidade() {
        geracaoUnidade.invalidar();
        unidadeResolvida = '';
        referenciaDaUnidade = null;
        if (unidadeId) unidadeId.value = '';
        if (unidadeTexto) {
            unidadeTexto.value = '';
            unidadeTexto.setCustomValidity('');
        }
        if (confirmada) confirmada.textContent = 'Nenhum aparelho selecionado.';
        if (fichaDe.startsWith('unidade:')) esvaziarFicha();
        definirTecnicoVisivel();
        atualizarEscopoDaEscolha();
    }

    cliente?.addEventListener('change', () => atualizarCliente(true));
    unidadeId?.addEventListener('change', () => {
        geracaoUnidade.invalidar();
        if (!unidadeId.value) limparUnidade();
    });
    unidadeWrapper?.addEventListener('autocomplete-escolha', async (evento) => {
        const dados = evento.detail?.dados;
        const item = evento.detail?.item;
        const minha = geracaoUnidade.nova();
        if (confirmada) confirmada.textContent = item?.detalhe || `Aparelho #${unidadeId.value}`;
        referenciaDaUnidade = null;
        if (fichaDe.startsWith('unidade:')) esvaziarFicha();  // a ficha do aparelho anterior não pode ficar na tela
        if (dados?.modelo_id) {
            try {
                const carregada = await carregarReferencia(dados.modelo_id);
                if (!geracaoUnidade.vigente(minha) || escolha !== 'unidade' || unidadeId?.value !== String(item?.id)) return;  // outro aparelho, outro modo ou escolha limpa
                mostrarReferencia(carregada);
                referenciaDaUnidade = carregada.dados;
                fichaDe = `unidade:${item?.id}`;
                fichas.set(fichaDe, { ...carregada, rotulo: item?.valor ?? '' });
            } catch {
                if (!geracaoUnidade.vigente(minha)) return;
                referenciaDaUnidade = null;
            }
        }
        unidadeResolvida = String(item?.id ?? '');
        descrever(item?.valor ?? '');
        definirTecnicoVisivel();
        atualizarEscopoDaEscolha();
    });

    // ---- cadastros rápidos de categoria e tipo ---------------------------------------------------------------------------------

    function ligarCadastroRapido(tipoForm, wrapper, aoAbrir, dadosExtras) {
        const formulario2 = doc.querySelector(`[data-ident-form="${tipoForm}"]`);
        const dialogo = formulario2?.closest('dialog');
        if (!formulario2 || !dialogo || !wrapper) return;
        wrapper.addEventListener('autocomplete-novo', (evento) => {
            const campoRotulo = formulario2.elements.namedItem('rotulo');
            formulario2.reset();
            mostrarErroDoCampo(campoRotulo, '', doc);
            aoAbrir?.(formulario2);
            if (evento.detail?.texto) campoRotulo.value = evento.detail.texto;
            campoRotulo.focus();
        });
        formulario2.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            const campoRotulo = formulario2.elements.namedItem('rotulo');
            const mensagem = mensagemDoCampo(campoRotulo);
            mostrarErroDoCampo(campoRotulo, mensagem, doc);
            if (mensagem) return campoRotulo.focus();
            const extras = dadosExtras?.(formulario2);
            if (extras === false) return null;
            try {
                const resposta = await post(formulario2.action, new FormData(formulario2));
                dialogo.close();
                mostrarToast({ variante: 'success', mensagem: tipoForm === 'categoria' ? 'Categoria adicionada.' : 'Tipo de equipamento adicionado.' });
                if (tipoForm === 'tipo') tipoCriado = { id: String(resposta.item.id), recebido: resposta.item.recebido ?? '' };
                wrapper.dispatchEvent(new CustomEvent('autocomplete-novo-criado', { bubbles: true, detail: { item: resposta.item } }));
            } catch (erro) {
                mostrarErroDoCampo(campoRotulo, erro?.corpo?.message ?? 'Não foi possível cadastrar agora. Tente de novo.', doc);
                campoRotulo.focus();
            }

            return null;
        });
    }

    ligarCadastroRapido('categoria', categoriaWrapper);
    ligarCadastroRapido('tipo', tipoWrapper, (formulario2) => {
        formulario2.elements.namedItem('categoria_id').value = categoriaId?.value ?? '';
        const nomeCategoria = formulario2.closest('dialog').querySelector('[data-tipo-rapido-categoria]');
        if (nomeCategoria) nomeCategoria.textContent = categoriaTexto?.value || '(escolha a categoria antes)';
    }, (formulario2) => {
        if (!formulario2.elements.namedItem('categoria_id').value) {
            mostrarErroDoCampo(formulario2.elements.namedItem('rotulo'), 'Escolha a categoria antes de adicionar o tipo.', doc);
            return false;
        }

        return true;
    });

    // ---- editar o cadastro geral pela OS ------------------------------------------------------------------------------------------

    const formularioEditar = doc.querySelector('[data-ident-form="editar"]');
    const dialogoEditar = formularioEditar?.closest('dialog');
    const abrirEditar = raiz.querySelector('[data-ident-editar-abrir]');
    dialogoEditar?.addEventListener('close', () => geracaoEdicao.invalidar());
    abrirEditar?.addEventListener('click', async () => {
        const id = (escolha === 'unidade' ? referenciaDaUnidade?.id : referencia?.id) ?? '';
        if (!id || !formularioEditar || !dialogoEditar) return;
        const minha = geracaoEdicao.nova();
        const erro = formularioEditar.querySelector('[data-editar-erro]');
        erro.classList.add('hidden');
        formularioEditar.reset();
        formularioEditar.dataset.modelo = id;
        formularioEditar.querySelector('[data-editar-corpo]').innerHTML = '<p class="text-muted">Carregando…</p>';
        dialogoEditar.showModal?.();
        try {
            const resposta = await get(`${raiz.dataset.urlInformacoes.replace(/informacoes$/, 'informacoesParaEdicao')}/${encodeURIComponent(id)}`);
            if (!geracaoEdicao.vigente(minha) || formularioEditar.dataset.modelo !== String(id)) return;  // a janela foi reaberta para outro cadastro
            formularioEditar.querySelector('[data-editar-corpo]').innerHTML = resposta.html ?? '';
            formularioEditar.elements.namedItem('versao').value = String(resposta.versao ?? 0);
            formularioEditar.elements.namedItem('operacao').value = globalThis.crypto?.randomUUID ? globalThis.crypto.randomUUID().replaceAll('-', '') : String(Date.now()) + Math.random().toString(16).slice(2, 20);
        } catch {
            if (!geracaoEdicao.vigente(minha)) return;
            erro.textContent = 'Não foi possível carregar o cadastro para edição. Feche e tente de novo.';
            erro.classList.remove('hidden');
        }
    });
    formularioEditar?.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const erro = formularioEditar.querySelector('[data-editar-erro]');
        const invalido = [...formularioEditar.elements].find((c) => c.willValidate && !c.checkValidity());
        if (invalido) {
            mostrarErroDoCampo(invalido, mensagemDoCampo(invalido), doc);
            return invalido.focus();
        }
        erro.classList.add('hidden');
        const minhaJanela = geracaoEdicao.nova();
        try {
            const alvoEdicao = formularioEditar.dataset.modelo;
            const resposta = await post(`${raiz.dataset.urlEditar}/${encodeURIComponent(alvoEdicao)}`, new FormData(formularioEditar));
            atualizarFichas(alvoEdicao, resposta);  // o cadastro mudou no servidor: as fichas guardadas dele (em qualquer modo) acompanham, mesmo com a janela já fechada
            if (!geracaoEdicao.vigente(minhaJanela)) {
                // A janela foi fechada ou reaberta durante o envio: o cadastro foi salvo e a ficha já foi atualizada acima; a janela atual não é tocada.
                mostrarToast({ variante: 'success', mensagem: resposta.message || 'Cadastro atualizado.' });
                return null;
            }
            dialogoEditar.close();
            mostrarToast({ variante: 'success', mensagem: resposta.message || 'Cadastro atualizado.' });
        } catch (falha) {
            if (!geracaoEdicao.vigente(minhaJanela)) return null;  // erro de uma janela que já não é a atual
            erro.textContent = falha?.corpo?.message ?? 'Não foi possível salvar o cadastro agora.';
            if (falha?.corpo?.parecidos?.length) erro.textContent += ` Já existe: ${falha.corpo.parecidos.join('; ')}.`;
            erro.classList.remove('hidden');
        }

        return null;
    });

    // Não deixa enviar a OS enquanto o cadastro escolhido ainda está carregando: a tela e o envio ficariam com a informação anterior.
    formulario?.addEventListener('submit', (evento) => {
        const emTransito = pendentes > 0
            || (escolha === 'cadastrado' && Boolean(modeloId?.value) && modeloId.value !== modeloResolvido)
            || (escolha === 'unidade' && Boolean(unidadeId?.value) && unidadeId.value !== unidadeResolvida);
        if (emTransito) {
            evento.preventDefault();
            evento.stopImmediatePropagation();
            mostrarToast({ variante: 'info', mensagem: 'Aguarde o equipamento terminar de carregar e envie de novo.' });
        }
    }, true);

    // Um campo obrigatório dentro do bloco recolhido abre o bloco, para o aviso do navegador aparecer.
    formulario?.addEventListener('invalid', (evento) => {
        const detalhes = evento.target.closest?.('details');
        if (detalhes && !detalhes.open) detalhes.open = true;
    }, true);

    atualizarUrls();
    aplicarEscolha();
    if (escolha === 'novo') atualizarResumoDoNovo();
    if (cliente && unidadeWrapper) atualizarCliente(false);
}
