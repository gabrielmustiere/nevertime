<?php

declare(strict_types=1);

namespace App\Bank\Controller;

use App\Bank\Service\DemoBankProvider;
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

final class BankController extends AbstractController
{
    public function __construct(
        private readonly DemoBankProvider $bank,
        private readonly CardCatalog $cards,
        private readonly CardManager $cardManager,
    ) {
    }

    #[Route(path: '/', name: 'app_bank_home')]
    public function home(): Response
    {
        return $this->render('bank/home.html.twig', [
            'customer' => $this->bank->customer(),
            'accounts' => $this->bank->accounts(),
            'total' => $this->bank->totalBalanceCents(),
        ]);
    }

    #[Route(path: '/comptes/{id}', name: 'app_bank_account')]
    public function account(string $id): Response
    {
        $account = $this->bank->account($id);
        if (null === $account) {
            throw $this->createNotFoundException('Compte introuvable.');
        }

        return $this->render('bank/account.html.twig', [
            'account' => $account,
        ]);
    }

    #[Route(path: '/cartes', name: 'app_bank_cards')]
    public function cards(): Response
    {
        $customer = $this->bank->customer();

        return $this->render('bank/cards.html.twig', [
            'customer' => $customer,
            'card' => $this->cards->cardsOf($customer->customerNumber)[0] ?? throw $this->createNotFoundException(),
        ]);
    }

    /**
     * Verrouiller / déverrouiller sa carte : même règle que le backoffice et l'API (CardManager).
     * Rien n'est persisté (POC), seul le flash confirme.
     */
    #[Route(path: '/cartes/{id}/statut', name: 'app_bank_card_status', methods: ['POST'])]
    #[IsCsrfTokenValid(new Expression('"card-" ~ args["id"]'))]
    public function cardStatus(string $id, Request $request): Response
    {
        $card = $this->cards->cardOf($this->bank->customer()->customerNumber, $id)
            ?? throw $this->createNotFoundException('Carte introuvable.');
        $status = CardStatus::tryFrom($request->getPayload()->getString('status'))
            ?? throw new BadRequestHttpException('Statut de carte inconnu.');

        try {
            $card = $this->cardManager->changeStatus($card, $status);
            $this->addFlash('success', CardStatus::Blocked === $card->status ? 'Votre carte est verrouillée.' : 'Votre carte est déverrouillée.');
        } catch (CardStatusUnchangedException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_bank_cards');
    }

    #[Route(path: '/profil', name: 'app_bank_profile')]
    public function profile(): Response
    {
        return $this->render('bank/profile.html.twig', [
            'customer' => $this->bank->customer(),
        ]);
    }
}
