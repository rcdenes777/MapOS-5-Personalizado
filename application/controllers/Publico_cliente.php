<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'helpers/trifase_publico_helper.php';
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
require_once APPPATH . 'helpers/trifase_video_helper.php';
require_once APPPATH . 'helpers/trifase_portal_cliente_helper.php';
require_once APPPATH . 'helpers/trifase_entrega_helper.php';
require_once APPPATH . 'libraries/Portal_cliente_sessao.php';

/**
 * Portal de leitura autorizado por capacidade do cliente.
 *
 * O token do link agregado nunca viaja em caminho, query ou Referer: ele vai no
 * fragmento da URL, é lido pelo bootstrap e trocado por um cookie assinado,
 * HttpOnly e escopado antes de qualquer navegação autenticada.
 */
class Publico_cliente extends CI_Controller
{
    private const COOKIE = 'portal_cliente_sessao';

    public function __construct()
    {
        parent::__construct();
        foreach (trifasePublicoCabecalhos() as $nome => $valor) {
            $this->output->set_header($nome . ': ' . $valor);
            if (! headers_sent()) {
                header($nome . ': ' . $valor);
            }
        }
        if (! trifasePublicoHabilitado() || ! $this->db->table_exists('trifase_cliente_publico_links')) {
            show_404('', false);
        }
        $metodo = $this->input->method(true);
        if (! in_array($metodo, ['GET', 'HEAD', 'POST'], true)) {
            show_404('', false);
        }
        $rota = (string) $this->router->fetch_method();
        if ($metodo === 'POST' && $rota !== 'sessao') {
            show_404('', false);
        }
        if ($metodo !== 'POST' && $rota === 'sessao') {
            show_404('', false);
        }
        $this->load->model('Trifase_cliente_publico_model', 'portal_cliente');
        $this->load->helper('os');
    }

    public function index($token = null)
    {
        if ($token !== null) {
            $this->expirado();
            return;
        }
        // O fragmento não chega ao servidor: a raiz sempre entrega o bootstrap
        // para que um link novo prevaleça sobre qualquer cookie anterior.
        $this->bootstrap();
    }

    /** Troca única: token no corpo do POST por cookie assinado; nunca redireciona com token. */
    public function sessao()
    {
        if ($this->input->method(true) !== 'POST') {
            show_404('', false);
        }
        if (! filter_var(config_item('csrf_protection'), FILTER_VALIDATE_BOOLEAN)) {
            show_error('Não foi possível abrir este link.', 403);
        }
        if (! $this->origemPermitida()) {
            show_error('Não foi possível abrir este link.', 403);
        }
        $token = (string) $this->input->post('token', true);
        $cliente = trifasePublicoTokenValido($token) ? $this->portal_cliente->resolver($token) : null;
        if (! $cliente || empty($cliente->expira_em)) {
            $this->expirado();
            return;
        }
        $assinador = new Portal_cliente_sessao();
        $valor = $assinador->emitir((int) $cliente->idClientes, hash('sha256', $token), (int) $cliente->expira_em, time());
        $dados = $assinador->verificar($valor, time());
        if ($dados === null) {
            $this->expirado();
            return;
        }
        $seguro = (bool) config_item('cookie_secure');
        setcookie(self::COOKIE, $valor, [
            'expires' => (int) $dados['exp'],
            'path' => $this->caminhoCookie(),
            'secure' => $seguro,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $valor;
        redirect($this->urlPublica('publico_cliente/painel'), 'auto', 303);
    }

    public function painel()
    {
        $cliente = $this->clienteSessao();
        if ($cliente === null) {
            $this->expirado();
            return;
        }
        $os = $this->portal_cliente->ordens((int) $cliente->idClientes);
        $financeiro = $this->financeiro($os);
        $filtro = (string) $this->input->get('filtro');
        if (! in_array($filtro, ['', 'pago', 'pendente', 'entregue', 'nao-entregue'], true)
            || ($financeiro === null && in_array($filtro, ['pago', 'pendente'], true))
            || (! $this->entregasDisponiveis() && in_array($filtro, ['entregue', 'nao-entregue'], true))) {
            $filtro = '';
        }
        $filtradas = trifasePortalFiltrar($os, $filtro);
        $this->renderizar($cliente, $filtradas, $financeiro, count($os), $filtro);
    }

    public function os($id = null, $extra = null)
    {
        $cliente = $this->clienteSessao();
        if ($cliente === null || $extra !== null) {
            $this->expirado();
            return;
        }
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ordem = $id !== false ? $this->portal_cliente->ordem((int) $cliente->idClientes, $id) : null;
        if (! $ordem) {
            show_404('', false);
        }
        $this->financeiro([$ordem]);
        $this->load->model('Trifase_publico_model', 'anexos_cliente_publico');
        $base = trifasePublicoBase(base_url());
        $prefixo = $base . (config_item('index_page') ? trim((string) config_item('index_page'), '/') . '/' : '');
        $anexos = [];
        foreach ($this->anexos_cliente_publico->anexos((int) $ordem->idOs, true) as $anexo) {
            $sufixo = (int) $ordem->idOs . '/' . (int) $anexo->idAnexos;
            // Cada sonda resolve o mesmo anexo no disco; calcular uma vez evita repetir a leitura.
            $miniatura = trifasePublicoMiniatura($anexo);
            $imagem = trifasePublicoMiniatura($anexo, false);
            $video = trifaseVideoArquivo($anexo);
            $anexos[] = [
                'nome' => 'Anexo #' . (int) $anexo->idAnexos,
                'url' => $prefixo . 'publico_cliente/anexo/' . $sufixo,
                'miniatura' => $miniatura !== null ? $prefixo . 'publico_cliente/miniatura/' . $sufixo : null,
                'imagem' => $imagem !== null ? $prefixo . 'publico_cliente/imagem/' . $sufixo : null,
                'video' => $video !== null ? $prefixo . 'publico_cliente/video/' . $sufixo : null,
                'extensao' => strtoupper(pathinfo((string) $anexo->anexo, PATHINFO_EXTENSION)),
            ];
        }
        $orcamento = $this->orcamentoCliente((int) $ordem->idOs, (int) $cliente->idClientes);
        $this->renderizar($cliente, [$ordem], null, 1, '', true, $anexos, $orcamento);
    }

    public function anexo($id = null, $anexoId = null)
    {
        $this->entregar($id, $anexoId, 'arquivo');
    }

    public function miniatura($id = null, $anexoId = null)
    {
        $this->entregar($id, $anexoId, 'miniatura');
    }

    public function imagem($id = null, $anexoId = null)
    {
        $this->entregar($id, $anexoId, 'imagem');
    }

    public function video($id = null, $anexoId = null)
    {
        $this->entregar($id, $anexoId, 'video');
    }

    private function entregar($id, $anexoId, string $modo): void
    {
        $cliente = $this->clienteSessao();
        if ($cliente === null) {
            $this->expirado();
            return;
        }
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $anexoId = filter_var($anexoId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $ordem = $id !== false ? $this->portal_cliente->ordem((int) $cliente->idClientes, $id) : null;
        $this->load->model('Trifase_publico_model', 'anexos_cliente_publico');
        $anexo = $ordem && $anexoId !== false ? $this->anexos_cliente_publico->anexoPublicado((int) $ordem->idOs, $anexoId) : null;
        $arquivo = $anexo ? match ($modo) {
            'arquivo' => trifasePublicoArquivo($anexo),
            'video' => trifaseVideoArquivo($anexo),
            default => trifasePublicoMiniatura($anexo, $modo === 'miniatura'),
        } : null;
        $extensao = $arquivo ? strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)) : '';
        if (! $arquivo || ! armazenamentoMimePermitido($arquivo, $extensao)) {
            show_404('', false);
        }
        if ($modo === 'video') {
            $range = $this->input->get_request_header('If-Range') ? null : $this->input->get_request_header('Range');
            trifaseVideoEnviar($arquivo, $anexoId, $this->input->method(true) === 'HEAD', $range);
        } else {
            trifasePublicoEnviarArquivo($arquivo, $anexoId, $modo !== 'arquivo', $this->input->method(true) === 'HEAD');
        }
    }

    private function bootstrap(): void
    {
        $base = trifasePublicoBase(base_url());
        $prefixo = $base . (config_item('index_page') ? trim((string) config_item('index_page'), '/') . '/' : '');
        $this->output->set_header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self'; img-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
        if (! headers_sent()) {
            header_remove('Content-Security-Policy');
            header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; font-src 'self'; connect-src 'self'; img-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'", true);
        }
        $this->output->set_header('Cache-Control: private, no-store, max-age=0');
        $this->load->view('trifase/cliente-publico-bootstrap', [
            'basePublica' => $base,
            'urlSessao' => $prefixo . 'publico_cliente/sessao',
            'urlPainel' => $this->urlPublica('publico_cliente/painel'),
            'urlScript' => $base . 'assets/js/modules/trifase/portal-cliente-bootstrap.js',
            'csrfNome' => $this->security->get_csrf_token_name(),
            'csrfValor' => $this->security->get_csrf_hash(),
        ]);
    }

    private function expirado(): void
    {
        $this->output->set_status_header(410);
        $this->output->set_header('Cache-Control: private, no-store, max-age=0');
        $this->load->view('trifase/cliente-publico-expirado', ['basePublica' => trifasePublicoBase(base_url())]);
    }

    private function clienteSessao(): ?object
    {
        $cookie = $_COOKIE[self::COOKIE] ?? null;
        $assinador = new Portal_cliente_sessao();
        $dados = $assinador->verificar($cookie, time());
        if ($dados === null) {
            return null;
        }
        return $this->portal_cliente->resolverSessao((int) $dados['cliente_id'], (string) $dados['token_hash']);
    }

    private function caminhoCookie(): string
    {
        $caminhoBase = rtrim((string) parse_url(trifasePublicoBase(base_url()), PHP_URL_PATH), '/');
        $indice = trim((string) config_item('index_page'), '/');
        return ($caminhoBase === '' ? '' : $caminhoBase) . '/' . ($indice !== '' ? $indice . '/' : '') . 'publico_cliente';
    }

    private function urlPublica(string $caminho): string
    {
        $base = trifasePublicoBase(base_url());
        $prefixo = $base . (config_item('index_page') ? trim((string) config_item('index_page'), '/') . '/' : '');
        return $prefixo . ltrim($caminho, '/');
    }

    private function origemPermitida(): bool
    {
        $host = parse_url(trifasePublicoBase(base_url()), PHP_URL_HOST);
        if (! is_string($host) || $host === '') {
            return false;
        }
        $fetchSite = strtolower((string) $this->input->get_request_header('Sec-Fetch-Site'));
        if ($fetchSite !== '' && ! in_array($fetchSite, ['same-origin', 'none'], true)) {
            return false;
        }
        $origem = (string) $this->input->get_request_header('Origin');
        $referer = (string) $this->input->get_request_header('Referer');
        foreach ([$origem, $referer] as $cabecalho) {
            if ($cabecalho === '' || strtolower($cabecalho) === 'null') {
                continue;
            }
            return hash_equals($host, (string) parse_url($cabecalho, PHP_URL_HOST));
        }
        // CSRF já é exigido; origem opaca ou removida por privacidade não permite
        // comparar host, mas um POST cross-site traz um Origin concreto e é barrado.
        return true;
    }

    private function financeiro(array $ordens): ?array
    {
        if (! trifaseFinanceiroClienteDisponivel($this->db)) {
            return null;
        }
        $this->load->model('Trifase_financeiro_model', 'financeiro_cliente_publico');
        $ids = array_map(static fn ($os) => (int) $os->idOs, $ordens);
        $mapa = $this->financeiro_cliente_publico->resumosCliente($ids);
        $totais = ['total_c' => 0, 'pago_c' => 0, 'saldo_c' => 0];
        foreach ($ordens as $ordem) {
            $ordem->financeiro = $mapa[(int) $ordem->idOs] ?? null;
            if ($ordem->financeiro !== null) {
                foreach (array_keys($totais) as $campo) {
                    $totais[$campo] += $ordem->financeiro[$campo];
                }
            }
        }
        return $totais;
    }

    private function entregasDisponiveis(): bool
    {
        return trifaseEntregasDisponiveis($this->db);
    }

    private function orcamentoCliente(int $idOs, int $idCliente): ?array
    {
        require_once APPPATH . 'helpers/trifase_orcamento_helper.php';
        if (! trifaseOrcamentoHabilitado()) {
            return null;
        }
        foreach (['trifase_orcamento_estado', 'trifase_orcamento_versoes', 'trifase_orcamento_eventos'] as $tabela) {
            if (! $this->db->table_exists($tabela)) {
                return null;
            }
        }
        $this->load->model('Trifase_orcamento_model', 'orcamento_cliente_publico');
        $versao = $this->orcamento_cliente_publico->publicadoParaCliente($idOs, $idCliente);
        if ($versao === null) {
            return null;
        }
        $retrato = json_decode($versao->conteudo, true);
        if (! is_array($retrato)) {
            return null;
        }
        // Valores comerciais vêm somente do retrato publicado, nunca da OS viva.
        // Retratos legados incompletos ou inválidos não representam zero.
        $valoresValidos = true;
        foreach (['pecas_c', 'servicos_c', 'desconto_c', 'total_c'] as $campo) {
            if (! isset($retrato[$campo]) || ! is_int($retrato[$campo]) || $retrato[$campo] < 0 || $retrato[$campo] > 100000000000) {
                $valoresValidos = false;
                break;
            }
        }
        if ($valoresValidos && ($retrato['desconto_c'] > $retrato['pecas_c'] + $retrato['servicos_c']
            || $retrato['total_c'] > $retrato['pecas_c'] + $retrato['servicos_c']
            || abs($retrato['pecas_c'] + $retrato['servicos_c'] - $retrato['desconto_c'] - $retrato['total_c']) > 1)) {
            $valoresValidos = false;
        }
        return ['situacao' => trifaseOrcamentoSituacao($this->orcamento_cliente_publico->decisao((int) $versao->id)),
            'apresentacao' => $retrato['apresentacao'] ?? [], 'itens' => $retrato['itens'] ?? [],
            'subtotal_c' => $valoresValidos ? $retrato['pecas_c'] + $retrato['servicos_c'] : null,
            'desconto_c' => $valoresValidos ? $retrato['desconto_c'] : null,
            'total_c' => $valoresValidos ? $retrato['total_c'] : null];
    }

    private function renderizar(object $cliente, array $ordens, ?array $financeiro, int $total, string $filtro, bool $detalhe = false, array $anexos = [], ?array $orcamento = null): void
    {
        $base = trifasePublicoBase(base_url());
        $prefixo = $base . (config_item('index_page') ? trim((string) config_item('index_page'), '/') . '/' : '');
        $nonce = null;
        if ($detalhe) {
            $nonce = base64_encode(random_bytes(18));
            foreach (trifasePublicoCabecalhos($nonce) as $nome => $valor) {
                $this->output->set_header($nome . ': ' . $valor);
                if (! headers_sent()) {
                    header($nome . ': ' . $valor);
                }
            }
        }
        $this->load->view('trifase/cliente-publico', ['cliente' => $cliente, 'ordens' => $ordens, 'financeiro' => $financeiro, 'noncePublico' => $nonce,
            'total' => $total, 'filtro' => $filtro, 'detalhe' => $detalhe, 'basePublica' => $base,
            'financeiroDisponivel' => trifaseFinanceiroClienteDisponivel($this->db),
            'entregasDisponiveis' => $this->entregasDisponiveis(),
            'urlPortal' => $prefixo . 'publico_cliente/painel', 'urlOs' => $prefixo . 'publico_cliente/os/',
            'anexos' => $anexos, 'orcamentoCliente' => $orcamento]);
    }
}
