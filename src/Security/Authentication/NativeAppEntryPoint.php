<?php

declare(strict_types=1);

namespace App\Security\Authentication;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Accès non authentifié : 401 pour l'app Hotwire Native, redirection vers la connexion sinon.
 *
 * Une redirection suivie au démarrage d'un onglet afficherait la connexion dans l'onglet,
 * barre d'onglets visible. Sur 401, l'app ouvre la connexion en modale par-dessus
 * (`SceneDelegate` iOS, `AppWebFragment` Android).
 *
 * Le User-Agent est lu directement : le firewall passe avant le listener de UX Native.
 */
final readonly class NativeAppEntryPoint implements AuthenticationEntryPointInterface
{
    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if (str_contains((string) $request->headers->get('User-Agent'), 'Hotwire Native')) {
            return new Response('', Response::HTTP_UNAUTHORIZED);
        }

        return new RedirectResponse($this->urlGenerator->generate('app_login'));
    }
}
