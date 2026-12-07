<?php

declare(strict_types=1);

namespace App\Tests\Unit\Sca;

/**
 * Produit des JWS ES256 au même format que le faux SDK natif (signature brute r‖s).
 */
final class JwsSigner
{
    private \OpenSSLAsymmetricKey $privateKey;

    public function __construct()
    {
        $key = openssl_pkey_new(['private_key_type' => \OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if (false === $key) {
            throw new \RuntimeException('Génération de clé EC impossible.');
        }
        $this->privateKey = $key;
    }

    public function publicKeyPem(): string
    {
        $details = openssl_pkey_get_details($this->privateKey);
        if (false === $details || !\is_string($details['key'] ?? null)) {
            throw new \RuntimeException('Clé publique illisible.');
        }

        return $details['key'];
    }

    /** @param array<mixed> $body */
    public function sign(string $url, array $body): string
    {
        $header = self::encode((string) json_encode(['alg' => 'ES256', 'typ' => 'JWT']));
        $payload = self::encode((string) json_encode(['url' => $url, 'body' => $body]));

        openssl_sign($header . '.' . $payload, $der, $this->privateKey, \OPENSSL_ALGO_SHA256);
        if (!\is_string($der)) {
            throw new \RuntimeException('Signature impossible.');
        }

        return $header . '.' . $payload . '.' . self::encode(self::derToRaw($der));
    }

    public static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function derToRaw(string $der): string
    {
        $offset = 2; // SEQUENCE + longueur
        $raw = '';
        for ($i = 0; $i < 2; ++$i) {
            $length = \ord($der[$offset + 1]);
            $integer = substr($der, $offset + 2, $length);
            $raw .= str_pad(ltrim($integer, "\x00"), 32, "\x00", \STR_PAD_LEFT);
            $offset += 2 + $length;
        }

        return $raw;
    }
}
