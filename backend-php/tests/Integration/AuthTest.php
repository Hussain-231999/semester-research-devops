<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\ApiTestCase;

final class AuthTest extends ApiTestCase
{
    public function testRegisterReturnsTokenAndUserWithoutPassword(): void
    {
        $response = $this->request('POST', '/api/auth/register', [
            'name' => 'Saffi',
            'email' => 'Saffi@Example.com',
            'password' => 'correct-horse',
        ]);
        $body = $this->json($response);

        self::assertSame(201, $response->getStatusCode());
        self::assertIsString($body['token']);
        self::assertSame('saffi@example.com', $body['user']['email']);
        self::assertArrayNotHasKey('password_hash', $body['user']);
    }

    public function testRegisterRejectsInvalidInput(): void
    {
        $response = $this->request('POST', '/api/auth/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
        ]);
        $body = $this->json($response);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['name', 'email', 'password'], array_keys($body['details']));
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $this->registerAndLogin('dup@example.com');
        $response = $this->request('POST', '/api/auth/register', [
            'name' => 'Other',
            'email' => 'dup@example.com',
            'password' => 'another-password',
        ]);

        self::assertSame(409, $response->getStatusCode());
    }

    public function testLoginAndMe(): void
    {
        $this->registerAndLogin('me@example.com');

        $login = $this->request('POST', '/api/auth/login', ['email' => 'me@example.com', 'password' => 'correct-horse']);
        self::assertSame(200, $login->getStatusCode());
        $token = $this->json($login)['token'];

        $me = $this->request('GET', '/api/auth/me', null, ['Authorization' => "Bearer {$token}"]);
        self::assertSame(200, $me->getStatusCode());
        self::assertSame('me@example.com', $this->json($me)['user']['email']);
    }

    public function testLoginWithWrongPasswordFails(): void
    {
        $this->registerAndLogin('wrong@example.com');

        $response = $this->request('POST', '/api/auth/login', ['email' => 'wrong@example.com', 'password' => 'nope-nope']);

        self::assertSame(401, $response->getStatusCode());
    }

    public function testProtectedRouteRequiresValidToken(): void
    {
        self::assertSame(401, $this->request('GET', '/api/auth/me')->getStatusCode());
        self::assertSame(
            401,
            $this->request('GET', '/api/auth/me', null, ['Authorization' => 'Bearer not.a.token'])->getStatusCode()
        );
    }
}
