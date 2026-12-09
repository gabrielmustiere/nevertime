<?php

declare(strict_types=1);

namespace App\Backoffice\Controller;

use App\Backoffice\Service\DemoBackofficeProvider;
use App\Card\Service\CardCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/clients', host: '%app.admin_host%', name: 'admin_clients', priority: 10)]
final class CustomerController extends AbstractController
{
    public function __construct(
        private readonly DemoBackofficeProvider $backoffice,
        private readonly CardCatalog $cards,
    ) {
    }

    #[Route(path: '', name: '')]
    public function index(#[MapQueryParameter] string $q = ''): Response
    {
        return $this->render('admin/customers/index.html.twig', [
            'customers' => $this->backoffice->searchCustomers($q),
            'query' => $q,
        ]);
    }

    #[Route(path: '/{id}', name: '_show')]
    public function show(string $id): Response
    {
        $customer = $this->backoffice->customer($id) ?? throw $this->createNotFoundException();

        return $this->render('admin/customers/show.html.twig', [
            'customer' => $customer,
            'accounts' => $this->backoffice->accountsOf($customer),
            'cards' => $this->cards->cardsOf($customer->id),
        ]);
    }
}
