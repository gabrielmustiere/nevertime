<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Jeton CSRF valide dans la session du client (pour atteindre le contrôleur avec un identifiant forgé).
 */
trait GeneratesCsrfToken
{
    private function csrfToken(KernelBrowser $client, string $id): string
    {
        $request = $client->getRequest();
        $requestStack = static::getContainer()->get(RequestStack::class);
        $tokenManager = static::getContainer()->get(CsrfTokenManagerInterface::class);
        self::assertInstanceOf(RequestStack::class, $requestStack);
        self::assertInstanceOf(CsrfTokenManagerInterface::class, $tokenManager);

        $requestStack->push($request);
        try {
            $token = $tokenManager->getToken($id)->getValue();
            $request->getSession()->save();
        } finally {
            $requestStack->pop();
        }

        return $token;
    }
}
