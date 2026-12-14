<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\ApiTestCase;

final class HealthTest extends ApiTestCase
{
    public function testHealthReportsDatabaseAndMlService(): void
    {
        $response = $this->request('GET', '/api/health');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['status' => 'ok', 'service' => 'backend-php', 'database' => 'ok', 'ml_service' => 'ok'],
            $this->json($response)
        );
    }

    public function testUnknownRouteReturnsJson404(): void
    {
        $response = $this->request('GET', '/api/does-not-exist');

        self::assertSame(404, $response->getStatusCode());
        self::assertArrayHasKey('error', $this->json($response));
    }

    public function testCorsPreflightForAllowedOrigin(): void
    {
        $response = $this->request('OPTIONS', '/api/predictions', null, ['Origin' => 'http://localhost:4200']);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('http://localhost:4200', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertStringContainsString('Authorization', $response->getHeaderLine('Access-Control-Allow-Headers'));
    }

    public function testCorsHeadersAreNotSentToUnknownOrigins(): void
    {
        $response = $this->request('GET', '/api/health', null, ['Origin' => 'https://evil.example']);

        self::assertSame('', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }
}
