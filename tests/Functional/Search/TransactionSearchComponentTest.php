<?php

declare(strict_types=1);

namespace App\Tests\Functional\Search;

use App\Search\Service\MeilisearchClientFactory;
use App\Search\Service\TransactionIndex;
use App\Security\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/**
 * Caractérisation (story 007) : le composant Live se résout par son nom `TransactionSearch`
 * et rend l'état « recherche indisponible » quand Meilisearch est injoignable. Il est réservé
 * aux clients connectés (`ROLE_USER`).
 */
final class TransactionSearchComponentTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testComponentIsResolvedByItsNameAndRendersUnavailableState(): void
    {
        static::getContainer()->set(TransactionIndex::class, new TransactionIndex(
            (new MeilisearchClientFactory('http://127.0.0.1:1', 'unused'))->create(),
            'unused',
        ));

        $users = static::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $users);
        $user = $users->findOneBy(['email' => 'admin@example.com']);
        self::assertNotNull($user);

        $component = $this->createLiveComponent('TransactionSearch', ['accountId' => 'courant'])->actingAs($user);

        self::assertStringContainsString('La recherche est momentanément indisponible.', (string) $component->render());
    }
}
