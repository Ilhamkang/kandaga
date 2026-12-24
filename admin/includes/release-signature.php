<?php
/** Ed25519 over format-1 manifest JSON, preserving the builder's field order. */
final class KandagaReleaseSignature
{
    private static function decode(mixed $encoded, int $length): string
    {
        $raw = is_string($encoded) ? base64_decode($encoded, true) : false;
        if ($raw === false || strlen($raw) !== $length || base64_encode($raw) !== $encoded) {
            throw new RuntimeException('Format kunci atau tanda tangan Ed25519 tidak valid.');
        }
        return $raw;
    }

    public static function keys(mixed $list): array
    {
        if (!extension_loaded('sodium')) throw new RuntimeException('Aktifkan ekstensi PHP Sodium untuk verifikasi paket.');
        if (!is_array($list) || !array_is_list($list) || !$list || count($list) > 4) {
            throw new RuntimeException('Daftar kunci publik rilis belum tersedia atau tidak valid.');
        }
        $keys = [];
        foreach ($list as $encoded) {
            $key = self::decode($encoded, SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES);
            $keys[hash('sha256', $key)] = $key;
        }
        return $keys;
    }

    public static function message(array $manifest): string
    {
        unset($manifest['signature']);
        return "KANDAGA:manifest:1\n" . json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    public static function verify(array $manifest, array $trustedKeys): string
    {
        $trusted = self::keys($trustedKeys);
        $signature = $manifest['signature'] ?? null;
        $id = $signature['key_id'] ?? null;
        if (($signature['algorithm'] ?? '') !== 'Ed25519' || !is_string($id) || !isset($trusted[$id])) {
            throw new RuntimeException('Paket memerlukan tanda tangan Ed25519 dari penerbit tepercaya.');
        }
        $bytes = self::decode($signature['value'] ?? null, SODIUM_CRYPTO_SIGN_BYTES);
        if (!sodium_crypto_sign_verify_detached($bytes, self::message($manifest), $trusted[$id])) {
            throw new RuntimeException('Tanda tangan manifest tidak valid. Pembaruan dihentikan.');
        }
        // Keys for the next update are only accepted after this one is authenticated.
        self::keys($manifest['release_keys'] ?? null);
        return $id;
    }
}
