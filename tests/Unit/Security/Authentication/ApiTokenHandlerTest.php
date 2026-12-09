<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security\Authentication;

use App\Security\Authentication\ApiTokenHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

final class ApiTokenHandlerTest extends TestCase
{
    public function testConfiguredTokenAuthenticatesTheDemoUser(): void
    {
        $badge = (new ApiTokenHandler('secret', 'admin@example.com'))->getUserBadgeFrom('secret');

        self::assertSame('admin@example.com', $badge->getUserIdentifier());
    }

    public function testWrongTokenIsRefused(): void
    {
        $this->expectException(BadCredentialsException::class);

        (new ApiTokenHandler('secret', 'admin@example.com'))->getUserBadgeFrom('autre');
    }

    public function testApiIsClosedWhenNoTokenIsConfigured(): void
    {
        $this->expectException(BadCredentialsException::class);

        (new ApiTokenHandler('', 'admin@example.com'))->getUserBadgeFrom('');
    }
}
