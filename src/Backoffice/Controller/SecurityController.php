<?php

declare(strict_types=1);

namespace App\Backoffice\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * Connexion du backoffice (firewall `admin`). Priorité positive : `/login`
 * existe aussi côté client sans contrainte d'hôte.
 */
#[Route(host: '%app.admin_host%', name: 'admin_', priority: 10)]
final class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        return $this->render('admin/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route(path: '/logout', name: 'logout')]
    public function logout(): never
    {
        throw new \LogicException('Intercepté par la clé logout du firewall admin.');
    }
}
