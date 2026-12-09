<?php

declare(strict_types=1);

namespace App\AccountOpening\Service;

use App\AccountOpening\Enum\ApplicationStatus;
use App\AccountOpening\Exception\ApplicationAlreadyDecidedException;
use App\AccountOpening\Exception\InvalidDecisionException;
use App\AccountOpening\Exception\KycIncompleteException;
use App\AccountOpening\Exception\UnknownOfferException;
use App\AccountOpening\Model\AccountApplication;
use App\AccountOpening\Model\OnboardingData;
use Psr\Clock\ClockInterface;

/**
 * Règles des dossiers d'ouverture, appelées à l'identique par les trois entrants :
 * dépôt (parcours d'onboarding du front, API) et décision (backoffice).
 *
 * Tout est en mémoire (POC) : le dossier renvoyé n'est pas conservé.
 */
final readonly class AccountOpeningManager
{
    public function __construct(
        private AccountApplicationCatalog $applications,
        private OfferCatalog $offers,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Dépose un dossier à partir de données déjà validées (contraintes d'OnboardingData, groupes `etape1` à `etape4`).
     */
    public function submit(OnboardingData $data): AccountApplication
    {
        $offer = $this->offers->offer((string) $data->offer) ?? throw new UnknownOfferException((string) $data->offer);
        $now = $this->clock->now();

        return new AccountApplication(
            reference: $this->applications->nextReference(),
            applicantName: trim($data->firstName . ' ' . $data->lastName),
            offerName: $offer->name,
            submittedAt: $now,
            status: ApplicationStatus::Pending,
            riskScore: $this->riskScore($data, $offer->slug, $now),
            kycComplete: $data->documentProvided,
        );
    }

    public function decide(AccountApplication $application, ApplicationStatus $decision): AccountApplication
    {
        if (ApplicationStatus::Pending === $decision) {
            throw new InvalidDecisionException($decision);
        }
        if (ApplicationStatus::Pending !== $application->status) {
            throw new ApplicationAlreadyDecidedException($application);
        }
        if (ApplicationStatus::Approved === $decision && !$application->kycComplete) {
            throw new KycIncompleteException($application);
        }

        return $application->withStatus($decision);
    }

    /**
     * Score factice et déterministe (démo) : base 10, +30 avant 25 ans, +15 pour l'offre Premium.
     */
    private function riskScore(OnboardingData $data, string $offerSlug, \DateTimeImmutable $now): int
    {
        $age = null !== $data->birthDate ? $data->birthDate->diff($now)->y : 0;

        return 10 + ($age < 25 ? 30 : 0) + ('premium' === $offerSlug ? 15 : 0);
    }
}
