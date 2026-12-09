<?php

declare(strict_types=1);

namespace App\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Card\Card;
use App\Card\CardManager;
use App\Enum\Type\CardStatus;

/**
 * Bloque ou débloque une carte via CardManager, la règle du front et du backoffice.
 * Statut cible porté par l'opération (`extraProperties.cardStatus`). Rien n'est persisté (POC).
 *
 * @implements ProcessorInterface<Card, Card>
 */
final readonly class CardStatusProcessor implements ProcessorInterface
{
    public function __construct(
        private CardManager $manager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Card
    {
        $status = $operation->getExtraProperties()['cardStatus'] ?? null;
        \assert(\is_string($status));

        return $this->manager->changeStatus($data, CardStatus::from($status));
    }
}
