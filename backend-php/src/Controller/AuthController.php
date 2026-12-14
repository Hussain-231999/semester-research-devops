<?php

declare(strict_types=1);

namespace App\Controller;

use App\HttpException;
use App\Json;
use App\Service\TokenService;
use App\Service\UserRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AuthController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TokenService $tokens,
    ) {
    }

    public function register(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = Json::body($request);
        $name = trim((string) ($body['name'] ?? ''));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'is required (up to 100 characters)';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'must be a valid email address';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'must be at least 8 characters';
        }
        if ($errors !== []) {
            throw new HttpException(422, 'Invalid registration details', $errors);
        }
        if ($this->users->emailExists($email)) {
            throw new HttpException(409, 'An account with this email already exists');
        }

        $user = $this->users->create($name, $email, $password);

        return Json::respond($response, [
            'token' => $this->tokens->issue($user['id'], $user['email']),
            'user' => $user,
        ], 201);
    }

    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $body = Json::body($request);
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            throw new HttpException(401, 'Incorrect email or password');
        }
        unset($user['password_hash']);

        return Json::respond($response, [
            'token' => $this->tokens->issue($user['id'], $user['email']),
            'user' => $user,
        ]);
    }

    public function me(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $user = $this->users->findById((int) $request->getAttribute('user_id'));
        if ($user === null) {
            throw new HttpException(401, 'Account no longer exists');
        }

        return Json::respond($response, ['user' => $user]);
    }
}
