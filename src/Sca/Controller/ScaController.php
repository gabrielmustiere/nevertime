<?php

declare(strict_types=1);

namespace App\Sca\Controller;

use App\Sca\Exception\InvalidProofException;
use App\Sca\Model\ScaTransferPayload;
use App\Sca\Service\ScaWalletManager;
use App\Security\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * Page labo du POC SCA (story 002, ADR-0004). Les endpoints d'écriture exigent un corps JSON :
 * une page tierce ne peut pas en envoyer cross-site sans préflight CORS (protection CSRF).
 */
#[Route('/sca')]
final class ScaController extends AbstractController
{
    private const string JSON_ONLY = "request.getContentTypeFormat() === 'json'";

    private const array DEMO_TRANSFER = [
        'amount' => '125.00',
        'currency' => 'EUR',
        'beneficiary' => ['name' => 'Alice Martin', 'iban' => 'FR76 3000 6000 0112 3456 7890 189'],
        'label' => 'Remboursement week-end',
    ];

    public function __construct(
        private readonly ScaWalletManager $walletManager,
    ) {
    }

    #[Route('', name: 'app_sca', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('page/sca.html.twig', [
            'wallet' => $this->walletManager->findForUser($user),
            'transfer' => self::DEMO_TRANSFER,
        ]);
    }

    #[Route('/wallet', name: 'app_sca_wallet_create', methods: ['POST'], condition: self::JSON_ONLY)]
    public function createWallet(#[CurrentUser] User $user): JsonResponse
    {
        $wallet = $this->walletManager->createPending($user);

        return $this->json([
            'activationCode' => $wallet->getActivationCode(),
            'activationUrl' => $this->generateUrl('app_fake_treezor_activate', [], UrlGeneratorInterface::ABSOLUTE_URL),
            'expiresAt' => $wallet->getActivationCodeExpiresAt()?->format(\DATE_ATOM),
        ]);
    }

    #[Route('/wallet', name: 'app_sca_wallet_delete', methods: ['DELETE'], condition: self::JSON_ONLY)]
    public function deleteWallet(#[CurrentUser] User $user): Response
    {
        $this->walletManager->delete($user);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/transfer', name: 'app_sca_transfer', methods: ['POST'], condition: self::JSON_ONLY)]
    public function transfer(#[CurrentUser] User $user, #[MapRequestPayload] ScaTransferPayload $payload): JsonResponse
    {
        $url = $this->generateUrl('app_sca_transfer', [], UrlGeneratorInterface::ABSOLUTE_URL);

        try {
            $this->walletManager->verifyProof($user, $payload->sca, $url, $payload->body);
        } catch (InvalidProofException $exception) {
            return $this->json(['error' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json(['status' => 'accepted']);
    }
}
