<?php

declare(strict_types=1);

namespace GM;

use RuntimeException;

final class Secret
{
    public static function encrypt(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $key = self::key();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($value, $nonce, $key);

        return 'sbox:'.base64_encode($nonce.$cipher);
    }

    public static function decrypt(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (!str_starts_with($value, 'sbox:')) {
            throw new RuntimeException('Credencial remota em formato invalido.');
        }

        $payload = base64_decode(substr($value, 5), true);
        if ($payload === false || strlen($payload) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Credencial remota corrompida.');
        }

        $nonce = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key());
        if ($plain === false) {
            throw new RuntimeException('Nao foi possivel descriptografar a credencial remota.');
        }

        return $plain;
    }

    private static function key(): string
    {
        $key = hex2bin((string) gm_config('secret_key'));
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('A chave local da aplicacao e invalida.');
        }

        return $key;
    }
}
