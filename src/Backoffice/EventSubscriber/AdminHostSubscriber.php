<?php

declare(strict_types=1);

namespace App\Backoffice\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

/**
 * Cloisonne l'hôte admin (story 004) :
 * - l'app mobile (WebView Hotwire Native) n'y a pas accès : 403 « ordinateur uniquement » ;
 * - le front client n'y est pas servi : toute route hors `admin_*` (et outils `_*`) → 404.
 *
 * Priorité 16 : après le routeur (32), avant le firewall (8), donc avant toute redirection
 * vers la page de connexion.
 */
final readonly class AdminHostSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire('%app.admin_host%')]
        private string $adminHost,
        private Environment $twig,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onKernelRequest', 16]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->getHost() !== $this->adminHost) {
            return;
        }

        if (str_contains((string) $request->headers->get('User-Agent'), 'Hotwire Native')) {
            $event->setResponse(new Response(
                $this->twig->render('admin/mobile_blocked.html.twig'),
                Response::HTTP_FORBIDDEN,
            ));

            return;
        }

        $route = $request->attributes->get('_route');
        if (\is_string($route) && !str_starts_with($route, 'admin_') && !str_starts_with($route, '_')) {
            throw new NotFoundHttpException(\sprintf('La route "%s" n\'est pas servie sur l\'hôte admin.', $route));
        }
    }
}
