<?php

declare(strict_types=1);

namespace App\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\AccountOpening\AccountApplication;
use App\AccountOpening\AccountOpeningManager;
use App\Onboarding\OnboardingData;

/**
 * Dépose un dossier via AccountOpeningManager, comme la fin du parcours d'onboarding du front.
 * L'entrée est le DTO du formulaire (OnboardingData), déjà validé avec les mêmes contraintes.
 *
 * @implements ProcessorInterface<OnboardingData, AccountApplication>
 */
final readonly class AccountApplicationProcessor implements ProcessorInterface
{
    public function __construct(
        private AccountOpeningManager $manager,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AccountApplication
    {
        return $this->manager->submit($data);
    }
}
