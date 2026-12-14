<?php

declare(strict_types=1);

namespace App\Middleware;

use App\HttpException;
use App\Service\TokenService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Requires "Authorization: Bearer <token>" and stores the user id in the
 * request attribute "user_id".
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly TokenService $tokens)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $header = $request->getHeaderLine('Authorization');
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            throw new HttpException(401, 'Missing bearer token');
        }

        $userId = $this->tokens->verify($matches[1]);

        return $handler->handle($request->withAttribute('user_id', $userId));
    }
}
