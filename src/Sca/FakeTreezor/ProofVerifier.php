<?php

declare(strict_types=1);

namespace App\Sca\FakeTreezor;

use App\Sca\Entity\ScaWallet;
use App\Sca\Enum\ScaWalletStatus;
use App\Sca\Exception\InvalidProofException;

/**
 * Joue le rôle de l'API Treezor qui vérifie une preuve SCA (POC story 002).
 * À supprimer au passage au vrai SDK : c'est alors Treezor qui vérifie.
 *
 * La preuve est un JWS compact ES256 dont le payload est {"url": ..., "body": {...}}.
 */
final class ProofVerifier
{
    /**
     * @param array<mixed> $expectedBody
     *
     * @throws InvalidProofException
     */
    public function verify(ScaWallet $wallet, string $jws, string $expectedUrl, array $expectedBody): void
    {
        $publicKey = $wallet->getPublicKey();
        if (ScaWalletStatus::Active !== $wallet->getStatus() || null === $publicKey) {
            throw new InvalidProofException('Aucun wallet SCA actif.');
        }

        $parts = explode('.', $jws);
        if (3 !== \count($parts)) {
            throw new InvalidProofException('JWS malformé.');
        }
        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = $this->decodeJson($encodedHeader);
        if ('ES256' !== ($header['alg'] ?? null)) {
            throw new InvalidProofException('Algorithme non supporté.');
        }

        $signature = $this->base64UrlDecode($encodedSignature);
        if (64 !== \strlen($signature)) {
            throw new InvalidProofException('Signature ES256 de taille invalide.');
        }

        $verified = openssl_verify(
            $encodedHeader . '.' . $encodedPayload,
            $this->rawSignatureToDer($signature),
            $publicKey,
            \OPENSSL_ALGO_SHA256,
        );
        if (1 !== $verified) {
            throw new InvalidProofException('Signature invalide.');
        }

        $payload = $this->decodeJson($encodedPayload);
        if (($payload['url'] ?? null) !== $expectedUrl) {
            throw new InvalidProofException('La preuve ne porte pas sur cette URL.');
        }
        if (!\is_array($payload['body'] ?? null) || $this->canonical($payload['body']) !== $this->canonical($expectedBody)) {
            throw new InvalidProofException('La preuve ne porte pas sur cette opération.');
        }
    }

    /** @return array<mixed> */
    private function decodeJson(string $encoded): array
    {
        try {
            $decoded = json_decode($this->base64UrlDecode($encoded), true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new InvalidProofException('JWS malformé.');
        }

        if (!\is_array($decoded)) {
            throw new InvalidProofException('JWS malformé.');
        }

        return $decoded;
    }

    private function base64UrlDecode(string $value): string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        if (false === $decoded) {
            throw new InvalidProofException('JWS malformé.');
        }

        return $decoded;
    }

    /** JWS porte r‖s (2 × 32 octets) ; openssl attend une SEQUENCE DER de deux INTEGER. */
    private function rawSignatureToDer(string $signature): string
    {
        $integers = '';
        foreach (str_split($signature, 32) as $component) {
            $component = ltrim($component, "\x00");
            if ('' === $component || \ord($component[0]) > 0x7F) {
                $component = "\x00" . $component;
            }
            $integers .= "\x02" . pack('C', \strlen($component)) . $component;
        }

        return "\x30" . pack('C', \strlen($integers)) . $integers;
    }

    /**
     * L'ordre des clés n'est pas garanti par le JSON produit côté natif.
     *
     * @param array<mixed> $value
     *
     * @return array<mixed>
     */
    private function canonical(array $value): array
    {
        ksort($value);

        return array_map(fn (mixed $item): mixed => \is_array($item) ? $this->canonical($item) : $item, $value);
    }
}
