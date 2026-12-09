<?php

declare(strict_types=1);

namespace App\Tests\Functional\AccountOpening;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Dans l'app, le parcours s'ouvre en modale : titre et fermeture sont ceux du système.
 */
final class OnboardingNativeTest extends WebTestCase
{
    private const string HOTWIRE_NATIVE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 Hotwire Native iOS; Turbo Native iOS';

    public function testAppHidesTheWebHeaderAndUsesAShortTitle(): void
    {
        $client = static::createClient(server: ['HTTP_USER_AGENT' => self::HOTWIRE_NATIVE_UA]);
        $crawler = $client->request('GET', '/ouverture-de-compte');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('[data-test="onboarding-quit"]'));
        self::assertSame('Ouvrir un compte', $crawler->filter('title')->text());
    }
}
