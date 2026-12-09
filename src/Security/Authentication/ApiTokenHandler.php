<?php

declare(strict_types=1);

namespace App\Security\Authentication;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/**
 * Firewall `api` (story 006) : un unique jeton Bearer de démo authentifie un utilisateur client.
 * Sans jeton configuré (API_DEMO_TOKEN vide, cas par défaut hors dev et test), l'API est fermée.
 * Pas d'émission ni de révocation de jetons : hors scope du POC.
 */
final readonly class ApiTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        #[Autowire('%env(API_DEMO_TOKEN)%')]
        private string $token,
        #[Autowire('%env(API_DEMO_USER)%')]
        private string $userIdentifier,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        if ('' === $this->token || !hash_equals($this->token, $accessToken)) {
            throw new BadCredentialsException('Jeton d\'API invalide.');
        }

        return new UserBadge($this->userIdentifier);
    }
}
