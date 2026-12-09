<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use ApiPlatform\Test\Client;

/**
 * Client de test sur l'hôte API (`app.api_host` = api.localhost en test), avec le jeton de démo par défaut.
 */
trait CallsClientApi
{
    private const string TOKEN = 'nevertime-demo-token';

    private function api(?string $token = self::TOKEN): Client
    {
        $headers = ['Accept' => 'application/ld+json'];
        if (null !== $token) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        return static::createClient([], ['base_uri' => 'http://api.localhost', 'headers' => $headers]);
    }
}
