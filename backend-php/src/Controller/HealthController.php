<?php

declare(strict_types=1);

namespace App\Controller;

use App\Json;
use App\Service\MlClientInterface;
use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class HealthController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly MlClientInterface $ml,
    ) {
    }

    /**
     * 200 when the API and its database work; the ML service status is
     * reported but does not fail the check.
     */
    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        try {
            $this->pdo->query('SELECT 1');
            $database = 'ok';
        } catch (\Throwable) {
            $database = 'unavailable';
        }
        $mlService = $this->ml->isHealthy() ? 'ok' : 'unavailable';

        return Json::respond($response, [
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'service' => 'backend-php',
            'database' => $database,
            'ml_service' => $mlService,
        ], $database === 'ok' ? 200 : 503);
    }
}
