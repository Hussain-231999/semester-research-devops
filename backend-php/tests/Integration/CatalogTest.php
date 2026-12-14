<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\Support\ApiTestCase;

final class CatalogTest extends ApiTestCase
{
    public function testListsAllFourteenAirlines(): void
    {
        $response = $this->request('GET', '/api/catalog/airlines');
        $airlines = $this->json($response)['airlines'];

        self::assertSame(200, $response->getStatusCode());
        self::assertCount(14, $airlines);
        self::assertContains('AA', array_column($airlines, 'code'));
    }

    public function testAirlineDetail(): void
    {
        $response = $this->request('GET', '/api/catalog/airlines/aa');
        $airline = $this->json($response)['airline'];

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('American Airlines', $airline['name']);
        self::assertGreaterThan(0, $airline['delay_rate']);
    }

    public function testUnknownAirlineIs404(): void
    {
        self::assertSame(404, $this->request('GET', '/api/catalog/airlines/ZZ')->getStatusCode());
    }

    public function testAirportSearchIsSortedByTraffic(): void
    {
        $response = $this->request('GET', '/api/catalog/airports?limit=3');
        $airports = $this->json($response)['airports'];

        self::assertCount(3, $airports);
        self::assertSame('ATL', $airports[0]['code']);

        $search = $this->json($this->request('GET', '/api/catalog/airports?search=jfk'))['airports'];
        self::assertSame(['JFK'], array_column($search, 'code'));
    }

    public function testAirportDetailAndOverview(): void
    {
        $airport = $this->json($this->request('GET', '/api/catalog/airports/JFK'))['airport'];
        self::assertSame('JFK', $airport['code']);

        $overview = $this->json($this->request('GET', '/api/catalog/overview'));
        self::assertSame(2015, $overview['data_year']);
        self::assertCount(12, $overview['monthly']);
    }
}
