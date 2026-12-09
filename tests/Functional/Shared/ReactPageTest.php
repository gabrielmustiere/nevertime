<?php

declare(strict_types=1);

namespace App\Tests\Functional\Shared;

use App\Tests\Functional\LogsInAdmin;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class ReactPageTest extends WebTestCase
{
    use LogsInAdmin;

    public function testPageMountsReactComponentWithApiEndpoint(): void
    {
        $client = static::createClient();
        $this->logInAdmin($client);

        $crawler = $client->request('GET', '/react');

        self::assertResponseIsSuccessful();
        $island = $crawler->filter('[data-test="react-island"] [data-controller="symfony--ux-react--react"]');
        self::assertCount(1, $island);
        self::assertSame('AccountTransactions', $island->attr('data-symfony--ux-react--react-component-value'));
        self::assertSame(
            ['endpoint' => '/api/comptes/courant/transactions'],
            json_decode((string) $island->attr('data-symfony--ux-react--react-props-value'), true),
        );
    }
}
