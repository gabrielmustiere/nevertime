<?php

declare(strict_types=1);

namespace App\Backoffice\Controller;

use App\Card\Enum\CardStatus;
use App\Card\Exception\CardStatusUnchangedException;
use App\Card\Service\CardCatalog;
use App\Card\Service\CardManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route(path: '/cartes', host: '%app.admin_host%', name: 'admin_cards', priority: 10)]
final class CardController extends AbstractController
{
    public function __construct(
        private readonly CardCatalog $cards,
        private readonly CardManager $manager,
    ) {
    }

    #[Route(path: '', name: '')]
    public function index(): Response
    {
        return $this->render('admin/cards/index.html.twig', [
            'cards' => $this->cards->cards(),
        ]);
    }

    /**
     * Règle partagée (CardManager) ; rien n'est persisté (POC), seul le flash confirme.
     */
    #[Route(path: '/{id}/statut', name: '_status', methods: ['POST'])]
    #[IsCsrfTokenValid(new Expression('"card-" ~ args["id"]'))]
    public function status(string $id, Request $request): Response
    {
        $card = $this->cards->card($id) ?? throw $this->createNotFoundException();
        $status = CardStatus::tryFrom($request->getPayload()->getString('status'))
            ?? throw new BadRequestHttpException('Statut de carte inconnu.');

        try {
            $card = $this->manager->changeStatus($card, $status);
            $this->addFlash('success', \sprintf(
                'Carte %s de %s %s.',
                $card->maskedNumber(),
                $card->customerName,
                CardStatus::Blocked === $card->status ? 'bloquée' : 'débloquée',
            ));
        } catch (CardStatusUnchangedException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return 'customer' === $request->getPayload()->getString('from')
            ? $this->redirectToRoute('admin_clients_show', ['id' => $card->customerId])
            : $this->redirectToRoute('admin_cards');
    }
}
