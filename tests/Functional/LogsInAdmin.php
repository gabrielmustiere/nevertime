<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Security\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Connecte le client de test avec la fixture admin@example.com.
 */
trait LogsInAdmin
{
    private function logInAdmin(KernelBrowser $client): void
    {
        $repository = static::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $user = $repository->findOneBy(['email' => 'admin@example.com']);
        self::assertNotNull($user, 'La fixture admin@example.com doit être chargée en base de test.');
        $client->loginUser($user);
    }
}
