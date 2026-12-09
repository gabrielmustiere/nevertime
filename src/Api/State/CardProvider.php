<?php

declare(strict_types=1);

namespace App\Api\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Bank\DemoBankProvider;
use App\Card\Card;
use App\Card\CardCatalog;

/**
 * Cartes du client connecté (CardCatalog, comme le front et le backoffice).
 * La carte d'un autre client est introuvable (404) : même règle que le front (CardCatalog::cardOf).
 *
 * @implements ProviderInterface<Card>
 */
final readonly class CardProvider implements ProviderInterface
{
    public function __construct(
        private CardCatalog $cards,
        private DemoBankProvider $bank,
    ) {
    }

    /**
     * @return list<Card>|Card|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|Card|null
    {
        $customerId = $this->bank->customer()->customerNumber;

        if ($operation instanceof CollectionOperationInterface) {
            return $this->cards->cardsOf($customerId);
        }

        $id = $uriVariables['id'] ?? null;

        return \is_string($id) ? $this->cards->cardOf($customerId, $id) : null;
    }
}
