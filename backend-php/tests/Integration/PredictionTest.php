<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\ApiTestCase;

final class PredictionTest extends ApiTestCase
{
    public function testPredictionRequiresLogin(): void
    {
        self::assertSame(401, $this->request('POST', '/api/predictions', self::flight())->getStatusCode());
    }

    public function testPredictionIsForwardedToMlServiceAndSaved(): void
    {
        $token = $this->registerAndLogin();
        $auth = ['Authorization' => "Bearer {$token}"];

        $response = $this->request('POST', '/api/predictions', self::flight(), $auth);
        $prediction = $this->json($response)['prediction'];

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Delayed', $prediction['prediction']);
        self::assertSame(0.62, $prediction['delay_probability']);
        self::assertSame('LAX', $prediction['origin_airport']);
        self::assertSame([self::flight()['MONTH']], [$this->ml->calls[0]['MONTH']]);
        self::assertSame('AA', $this->ml->calls[0]['AIRLINE']);

        $history = $this->json($this->request('GET', '/api/predictions', null, $auth))['predictions'];
        self::assertCount(1, $history);

        $detail = $this->request('GET', '/api/predictions/' . $prediction['id'], null, $auth);
        self::assertSame(200, $detail->getStatusCode());
    }

    public function testInvalidFlightIsRejectedBeforeCallingTheModel(): void
    {
        $token = $this->registerAndLogin();
        $flight = self::flight();
        $flight['MONTH'] = 13;
        $flight['AIRLINE'] = 'ZZ';
        $flight['DESTINATION_AIRPORT'] = 'LAX';

        $response = $this->request('POST', '/api/predictions', $flight, ['Authorization' => "Bearer {$token}"]);
        $body = $this->json($response);

        self::assertSame(422, $response->getStatusCode());
        self::assertArrayHasKey('MONTH', $body['details']);
        self::assertArrayHasKey('AIRLINE', $body['details']);
        self::assertArrayHasKey('DESTINATION_AIRPORT', $body['details']);
        self::assertSame([], $this->ml->calls);
    }

    public function testUsersCannotSeeEachOthersPredictions(): void
    {
        $alice = $this->registerAndLogin('alice@example.com');
        $bob = $this->registerAndLogin('bob@example.com');

        $created = $this->json($this->request(
            'POST',
            '/api/predictions',
            self::flight(),
            ['Authorization' => "Bearer {$alice}"]
        ))['prediction'];

        $response = $this->request('GET', '/api/predictions/' . $created['id'], null, ['Authorization' => "Bearer {$bob}"]);
        self::assertSame(404, $response->getStatusCode());
        self::assertSame([], $this->json($this->request(
            'GET',
            '/api/predictions',
            null,
            ['Authorization' => "Bearer {$bob}"]
        ))['predictions']);
    }
}
