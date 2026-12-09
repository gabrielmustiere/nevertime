<?php

declare(strict_types=1);

namespace App\Shared\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Cloisonne l'hôte API (story 006), sur le modèle d'AdminHostSubscriber : seules les routes
 * d'API Platform (`_api_*` et ses routes de documentation) et les outils (`_*`) y sont servies.
 * Le front client, dont les routes n'ont pas de contrainte d'hôte, y répond 404.
 *
 * Priorité 16 : après le routeur (32), avant le firewall (8).
 */
final readonly class ApiHostSubscriber implements EventSubscriberInterface
{
    private const array API_PLATFORM_ROUTES = ['api_doc', 'api_entrypoint', 'api_genid', 'api_jsonld_context', 'api_validation_errors'];

    public function __construct(
        #[Autowire('%app.api_host%')]
        private string $apiHost,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onKernelRequest', 16]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || $request->getHost() !== $this->apiHost) {
            return;
        }

        $route = $request->attributes->get('_route');
        if (\is_string($route) && !str_starts_with($route, '_') && !\in_array($route, self::API_PLATFORM_ROUTES, true)) {
            throw new NotFoundHttpException(\sprintf('La route "%s" n\'est pas servie sur l\'hôte API.', $route));
        }
    }
}
