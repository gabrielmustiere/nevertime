<?php

declare(strict_types=1);

namespace App\Tests\Unit\AccountOpening\Service;

use App\AccountOpening\Enum\ApplicationStatus;
use App\AccountOpening\Exception\ApplicationAlreadyDecidedException;
use App\AccountOpening\Exception\InvalidDecisionException;
use App\AccountOpening\Exception\KycIncompleteException;
use App\AccountOpening\Exception\UnknownOfferException;
use App\AccountOpening\Model\AccountApplication;
use App\AccountOpening\Service\AccountApplicationCatalog;
use App\AccountOpening\Service\AccountOpeningManager;
use App\AccountOpening\Service\OfferCatalog;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class AccountOpeningManagerTest extends TestCase
{
    private AccountOpeningManager $manager;

    protected function setUp(): void
    {
        $this->manager = new AccountOpeningManager(new AccountApplicationCatalog(), new OfferCatalog(), new MockClock('2026-12-09 10:00'));
    }

    public function testSubmitCreatesAPendingApplication(): void
    {
        $application = $this->manager->submit((new OfferCatalog())->exampleData());

        self::assertSame('OUV-2026-0419', $application->reference);
        self::assertSame('Juliette Lecomte', $application->applicantName);
        self::assertSame('Compte Confort', $application->offerName);
        self::assertSame(ApplicationStatus::Pending, $application->status);
        self::assertTrue($application->kycComplete);
        self::assertSame(10, $application->riskScore);
        self::assertSame('2026-12-09 10:00', $application->submittedAt->format('Y-m-d H:i'));
    }

    public function testRiskScoreRisesForYoungApplicantsAndPremiumOffer(): void
    {
        $data = (new OfferCatalog())->exampleData();
        $data->birthDate = new \DateTimeImmutable('2005-01-01');
        $data->offer = 'premium';

        self::assertSame(55, $this->manager->submit($data)->riskScore);
    }

    public function testSubmitRefusesAnUnknownOffer(): void
    {
        $data = (new OfferCatalog())->exampleData();
        $data->offer = 'platine';

        $this->expectException(UnknownOfferException::class);

        $this->manager->submit($data);
    }

    public function testDecideApprovesOrRejectsAPendingApplication(): void
    {
        self::assertSame(ApplicationStatus::Approved, $this->manager->decide($this->application('OUV-2026-0418'), ApplicationStatus::Approved)->status);
        self::assertSame(ApplicationStatus::Rejected, $this->manager->decide($this->application('OUV-2026-0418'), ApplicationStatus::Rejected)->status);
    }

    public function testPendingIsNotADecision(): void
    {
        $this->expectException(InvalidDecisionException::class);

        $this->manager->decide($this->application('OUV-2026-0418'), ApplicationStatus::Pending);
    }

    public function testAnAlreadyDecidedApplicationCannotBeDecidedAgain(): void
    {
        $this->expectException(ApplicationAlreadyDecidedException::class);
        $this->expectExceptionMessage('Le dossier OUV-2026-0414 est déjà validé.');

        $this->manager->decide($this->application('OUV-2026-0414'), ApplicationStatus::Rejected);
    }

    public function testApplicationWithIncompleteKycCannotBeApproved(): void
    {
        $this->expectException(KycIncompleteException::class);

        $this->manager->decide($this->application('OUV-2026-0416'), ApplicationStatus::Approved);
    }

    public function testApplicationWithIncompleteKycCanBeRejected(): void
    {
        self::assertSame(ApplicationStatus::Rejected, $this->manager->decide($this->application('OUV-2026-0416'), ApplicationStatus::Rejected)->status);
    }

    private function application(string $reference): AccountApplication
    {
        $application = (new AccountApplicationCatalog())->application($reference);
        self::assertNotNull($application);

        return $application;
    }
}
