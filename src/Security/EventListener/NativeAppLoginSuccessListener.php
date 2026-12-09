<?php

declare(strict_types=1);

namespace App\Security\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Connexion réussie dans l'app Hotwire Native : ferme la modale de connexion et
 * rafraîchit l'écran du dessous, qui s'affiche alors connecté.
 *
 * Le User-Agent est lu directement : le firewall passe avant le listener de UX Native.
 */
#[AsEventListener(event: LoginSuccessEvent::class, dispatcher: 'security.event_dispatcher.main')]
final readonly class NativeAppLoginSuccessListener
{
    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        if (!str_contains((string) $event->getRequest()->headers->get('User-Agent'), 'Hotwire Native')) {
            return;
        }

        $event->setResponse(new RedirectResponse(
            $this->urlGenerator->generate('ux_native_refresh_historical_location'),
            Response::HTTP_SEE_OTHER,
        ));
    }
}
