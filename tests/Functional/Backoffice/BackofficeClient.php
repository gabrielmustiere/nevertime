<?php

declare(strict_types=1);

namespace App\Tests\Functional\Backoffice;

use App\Backoffice\Repository\AdminRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Client de test sur l'hôte admin (`app.admin_host` = admin.localhost en test),
 * éventuellement connecté avec la fixture backoffice@example.com sur le firewall `admin`.
 */
trait BackofficeClient
{
    private const string ADMIN_HOST = 'admin.localhost';

    private function createBackofficeClient(bool $loggedIn = true): KernelBrowser
    {
        $client = static::createClient([], ['HTTP_HOST' => self::ADMIN_HOST]);

        if ($loggedIn) {
            $repository = static::getContainer()->get(AdminRepository::class);
            self::assertInstanceOf(AdminRepository::class, $repository);
            $admin = $repository->findOneBy(['email' => 'backoffice@example.com']);
            self::assertNotNull($admin, 'La fixture backoffice@example.com doit être chargée en base de test.');
            $client->loginUser($admin, 'admin');
        }

        return $client;
    }
}
