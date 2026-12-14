<?php

declare(strict_types=1);

namespace App\Service;

use App\HttpException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Issues and verifies HS256 JSON Web Tokens for stateless sessions.
 */
final class TokenService
{
    public function __construct(
        private readonly string $secret,
        private readonly int $ttlSeconds,
    ) {
    }

    public function issue(int $userId, string $email): string
    {
        $now = time();

        return JWT::encode([
            'iss' => 'flight-delay-backend',
            'sub' => (string) $userId,
            'email' => $email,
            'iat' => $now,
            'exp' => $now + $this->ttlSeconds,
        ], $this->secret, 'HS256');
    }

    /**
     * @return int the user id stored in the token
     */
    public function verify(string $token): int
    {
        try {
            $claims = JWT::decode($token, new Key($this->secret, 'HS256'));
        } catch (\Throwable) {
            throw new HttpException(401, 'Invalid or expired token');
        }

        $subject = $claims->sub ?? null;
        if (!is_string($subject) || !ctype_digit($subject)) {
            throw new HttpException(401, 'Invalid or expired token');
        }

        return (int) $subject;
    }
}
