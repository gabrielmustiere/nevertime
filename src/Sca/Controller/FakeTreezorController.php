<?php

declare(strict_types=1);

namespace App\Sca\Controller;

use App\Sca\Exception\InvalidActivationCodeException;
use App\Sca\FakeTreezor\ActivationPayload;
use App\Sca\Service\ScaWalletManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Imite l'endpoint Treezor appelé par le SDK natif pour provisionner un wallet (POC story 002).
 * Public : le code d'activation (aléatoire, usage unique, 20 min) tient lieu de credential.
 * À supprimer au passage au vrai SDK.
 */
final class FakeTreezorController extends AbstractController
{
    #[Route('/fake-treezor/sca/activate', name: 'app_fake_treezor_activate', methods: ['POST'], condition: "request.getContentTypeFormat() === 'json'")]
    public function activate(#[MapRequestPayload] ActivationPayload $payload, ScaWalletManager $walletManager): Response
    {
        try {
            $walletManager->activate($payload->activationCode, $payload->publicKey);
        } catch (InvalidActivationCodeException) {
            return new JsonResponse(['error' => 498], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
