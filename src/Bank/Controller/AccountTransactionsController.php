<?php

declare(strict_types=1);

namespace App\Bank\Controller;

use App\Bank\Service\DemoBankProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API JSON consommée par le composant React du POC (story 003). Protégée par la session, même origine.
 */
final class AccountTransactionsController extends AbstractController
{
    public function __construct(
        private readonly DemoBankProvider $bank,
    ) {
    }

    #[Route('/api/comptes/{id}/transactions', name: 'api_account_transactions', methods: ['GET'])]
    public function __invoke(string $id): JsonResponse
    {
        $account = $this->bank->account($id);
        if (null === $account) {
            throw $this->createNotFoundException('Compte introuvable.');
        }

        return $this->json($account->transactions);
    }
}
