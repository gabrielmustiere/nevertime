<?php

declare(strict_types=1);

namespace App\AccountOpening\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Native\Navigation\HistoricalLocation;
use Symfony\UX\Native\Navigation\NativeNavigator;

/**
 * Parcours d'ouverture de compte (démo vitrine, sans persistance).
 *
 * La coquille héberge le LiveComponent OnboardingFlow qui porte tout l'état.
 */
final class OnboardingController extends AbstractController
{
    #[Route(path: '/ouverture-de-compte', name: 'app_onboarding')]
    public function open(): Response
    {
        return $this->render('onboarding/index.html.twig');
    }

    /**
     * Sortie du parcours : dans l'app, ferme la modale et rafraîchit l'écran
     * du dessous ; dans un navigateur, redirige vers l'accueil.
     */
    #[Route(path: '/ouverture-de-compte/fermer', name: 'app_onboarding_close')]
    public function close(NativeNavigator $navigator): Response
    {
        return $navigator->redirectOrToRoute(HistoricalLocation::Refresh, 'app_bank_home');
    }
}
