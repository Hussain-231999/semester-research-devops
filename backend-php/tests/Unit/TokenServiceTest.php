<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\HttpException;
use App\Service\TokenService;
use PHPUnit\Framework\TestCase;

final class TokenServiceTest extends TestCase
{
    private const SECRET = 'a-test-secret-that-is-long-enough-for-hs256';

    public function testIssuedTokenVerifiesToTheSameUser(): void
    {
        $tokens = new TokenService(self::SECRET, 3600);

        self::assertSame(42, $tokens->verify($tokens->issue(42, 'a@example.com')));
    }

    public function testTokenSignedWithAnotherSecretIsRejected(): void
    {
        $token = (new TokenService('another-secret-that-is-also-long-enough!!', 3600))->issue(1, 'a@example.com');

        $this->expectException(HttpException::class);
        (new TokenService(self::SECRET, 3600))->verify($token);
    }

    public function testExpiredTokenIsRejected(): void
    {
        $tokens = new TokenService(self::SECRET, -120);

        $this->expectException(HttpException::class);
        $tokens->verify($tokens->issue(1, 'a@example.com'));
    }
}
