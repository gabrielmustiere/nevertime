<?php

declare(strict_types=1);

namespace App\Backoffice\Controller;

use App\AccountOpening\Enum\ApplicationStatus;
use App\AccountOpening\Exception\ApplicationAlreadyDecidedException;
use App\AccountOpening\Exception\InvalidDecisionException;
use App\AccountOpening\Exception\KycIncompleteException;
use App\AccountOpening\Service\AccountApplicationCatalog;
use App\AccountOpening\Service\AccountOpeningManager;
use App\Backoffice\Service\DemoBackofficeProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route(host: '%app.admin_host%', name: 'admin_', priority: 10)]
final class ApplicationController extends AbstractController
{
    public function __construct(
        private readonly DemoBackofficeProvider $backoffice,
        private readonly AccountApplicationCatalog $applications,
        private readonly AccountOpeningManager $manager,
    ) {
    }

    #[Route(path: '/dossiers', name: 'applications')]
    public function index(): Response
    {
        return $this->render('admin/applications/index.html.twig', [
            'applications' => $this->applications->applications(),
        ]);
    }

    /**
     * Règles partagées (AccountOpeningManager) ; rien n'est persisté (POC), seul le flash confirme.
     */
    #[Route(path: '/dossiers/{reference}/decision', name: 'applications_decision', methods: ['POST'])]
    #[IsCsrfTokenValid(new Expression('"application-" ~ args["reference"]'))]
    public function decide(string $reference, Request $request): Response
    {
        $application = $this->applications->application($reference) ?? throw $this->createNotFoundException();
        $decision = ApplicationStatus::tryFrom($request->getPayload()->getString('decision'))
            ?? throw new BadRequestHttpException('Décision inconnue.');

        try {
            $application = $this->manager->decide($application, $decision);
            $this->addFlash('success', \sprintf(
                'Dossier %s de %s %s.',
                $application->reference,
                $application->applicantName,
                ApplicationStatus::Approved === $application->status ? 'validé' : 'refusé',
            ));
        } catch (InvalidDecisionException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        } catch (ApplicationAlreadyDecidedException|KycIncompleteException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('admin_applications');
    }

    #[Route(path: '/audit', name: 'audit')]
    public function audit(): Response
    {
        return $this->render('admin/audit.html.twig', [
            'entries' => $this->backoffice->auditLog(),
        ]);
    }
}
