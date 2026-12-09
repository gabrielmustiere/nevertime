<?php

declare(strict_types=1);

namespace App\Backoffice\Controller;

use App\AccountOpening\Enum\ApplicationStatus;
use App\AccountOpening\Model\AccountApplication;
use App\AccountOpening\Service\AccountApplicationCatalog;
use App\Backoffice\Model\BackofficeCustomer;
use App\Backoffice\Service\DemoBackofficeProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(host: '%app.admin_host%', name: 'admin_', priority: 10)]
final class DashboardController extends AbstractController
{
    #[Route(path: '/', name: 'dashboard')]
    public function index(DemoBackofficeProvider $backoffice, AccountApplicationCatalog $applications): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'kpis' => $backoffice->kpis(),
            'pending_applications' => array_filter(
                $applications->applications(),
                static fn (AccountApplication $a): bool => ApplicationStatus::Pending === $a->status,
            ),
            'flagged_customers' => array_filter($backoffice->customers(), static fn (BackofficeCustomer $c): bool => $c->flagged),
            'audit' => \array_slice($backoffice->auditLog(), 0, 5),
        ]);
    }
}
