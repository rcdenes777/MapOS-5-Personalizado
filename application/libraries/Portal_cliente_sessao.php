<?php

defined('BASEPATH') or exit('No direct script access allowed');

/** Cookie de capacidade separado das sessões do aplicativo. */
final class Portal_cliente_sessao
{
    private string $chave;

    public function __construct(?string $segredo = null)
    {
        $segredo ??= (string) config_item('encryption_key');
        if (strlen($segredo) < 32 || $segredo === 'enter_encryption_key') {
            throw new RuntimeException('Configure APP_ENCRYPTION_KEY.');
        }
        $this->chave = hash_hkdf('sha256', $segredo, 32, 'mapos-portal-cliente-sessao-v1');
    }

    public function emitir(int $clienteId, string $tokenHash, int $expira, int $agora): string
    {
        if ($clienteId <= 0 || ! preg_match('/\A[a-f0-9]{64}\z/D', $tokenHash) || $expira <= $agora) {
            throw new InvalidArgumentException('Sessão inválida.');
        }
        $payload = json_encode(['cliente_id' => $clienteId, 'token_hash' => $tokenHash,
            'exp' => min($agora + 3600, $expira), 'nonce' => bin2hex(random_bytes(32))], JSON_THROW_ON_ERROR);
        $encoded = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
        return $encoded . '.' . hash_hmac('sha256', $encoded, $this->chave);
    }

    public function verificar(mixed $cookie, int $agora): ?array
    {
        if (! is_string($cookie) || strlen($cookie) > 1024 || ! preg_match('/\A([A-Za-z0-9_-]+)\.([a-f0-9]{64})\z/D', $cookie, $partes)
            || ! hash_equals(hash_hmac('sha256', $partes[1], $this->chave), $partes[2])) {
            return null;
        }
        $json = base64_decode(strtr($partes[1], '-_', '+/'), true);
        $dados = $json === false ? null : json_decode($json, true);
        if (! is_array($dados) || ! isset($dados['cliente_id'], $dados['token_hash'], $dados['exp'], $dados['nonce'])
            || ! is_int($dados['cliente_id']) || $dados['cliente_id'] <= 0 || ! is_int($dados['exp']) || $dados['exp'] <= $agora
            || ! is_string($dados['token_hash']) || ! preg_match('/\A[a-f0-9]{64}\z/D', $dados['token_hash'])
            || ! is_string($dados['nonce']) || ! preg_match('/\A[a-f0-9]{64}\z/D', $dados['nonce'])) {
            return null;
        }
        return ['cliente_id' => $dados['cliente_id'], 'token_hash' => $dados['token_hash'], 'exp' => $dados['exp']];
    }
}
