<?php

declare(strict_types=1);

namespace App\Bank\Api;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Bank\Model\Account;
use App\Bank\Service\DemoBankProvider;

/**
 * Comptes du client : même source que le front (DemoBankProvider).
 *
 * @implements ProviderInterface<Account>
 */
final readonly class AccountProvider implements ProviderInterface
{
    public function __construct(
        private DemoBankProvider $bank,
    ) {
    }

    /**
     * @return list<Account>|Account|null
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|Account|null
    {
        if ($operation instanceof CollectionOperationInterface) {
            return $this->bank->accounts();
        }

        $id = $uriVariables['id'] ?? null;

        return \is_string($id) ? $this->bank->account($id) : null;
    }
}
