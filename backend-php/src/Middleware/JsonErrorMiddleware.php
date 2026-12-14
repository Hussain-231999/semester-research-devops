<?php

declare(strict_types=1);

namespace App\Middleware;

use App\HttpException;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Exception\HttpException as SlimHttpException;

/**
 * Turns every error into a JSON body: {"error": "...", "details": {...}}.
 */
final class JsonErrorMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly ResponseFactoryInterface $responseFactory)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            return $handler->handle($request);
        } catch (HttpException $error) {
            $body = ['error' => $error->getMessage()];
            if ($error->details !== []) {
                $body['details'] = $error->details;
            }

            return $this->json($body, $error->status);
        } catch (SlimHttpException $error) {
            return $this->json(['error' => $error->getTitle()], $error->getCode());
        } catch (\Throwable $error) {
            error_log((string) $error);

            return $this->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * @param array<string, mixed> $body
     */
    private function json(array $body, int $status): ResponseInterface
    {
        $response = $this->responseFactory->createResponse($status);
        $response->getBody()->write((string) json_encode($body, JSON_UNESCAPED_SLASHES));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
