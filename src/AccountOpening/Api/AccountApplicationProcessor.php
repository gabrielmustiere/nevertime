<?php

declare(strict_types=1);

namespace App\AccountOpening\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\AccountOpening\Model\AccountApplication;
use App\AccountOpening\Model\OnboardingData;
use App\AccountOpening\Service\AccountOpeningManager;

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
