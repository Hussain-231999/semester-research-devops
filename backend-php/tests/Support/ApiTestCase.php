<?php

declare(strict_types=1);

namespace Tests\Support;

use App\AppFactory;
use App\Database;
use App\Settings;
use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

/**
 * Boots the real application against an in-memory SQLite database.
 */
abstract class ApiTestCase extends TestCase
{
    /** @var App<ContainerInterface|null> */
    protected App $app;
    protected FakeMlClient $ml;
    protected PDO $pdo;

    protected function setUp(): void
    {
        $settings = new Settings(
            databaseDsn: 'sqlite::memory:',
            databaseUser: null,
            databasePassword: null,
            jwtSecret: str_repeat('test-secret-', 4),
            mlServiceUrl: 'http://ml.test',
            corsAllowedOrigins: ['http://localhost:4200'],
            catalogPath: dirname(__DIR__, 2) . '/data/catalog.json',
        );
        $this->pdo = Database::connect($settings);
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        Database::migrate($this->pdo);
        $this->ml = new FakeMlClient();
        $this->app = AppFactory::create($settings, $this->pdo, $this->ml);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    protected function request(string $method, string $path, ?array $body = null, array $headers = []): ResponseInterface
    {
        $request = (new ServerRequestFactory())->createServerRequest($method, $path);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($body !== null) {
            $request = $request->withHeader('Content-Type', 'application/json');
            $request->getBody()->write((string) json_encode($body));
            $request->getBody()->rewind();
        }

        return $this->app->handle($request);
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(ResponseInterface $response): array
    {
        $data = json_decode((string) $response->getBody(), true);
        self::assertIsArray($data, 'Response body is not JSON: ' . $response->getBody());

        return $data;
    }

    protected function registerAndLogin(string $email = 'saffi@example.com'): string
    {
        $response = $this->request('POST', '/api/auth/register', [
            'name' => 'Test User',
            'email' => $email,
            'password' => 'correct-horse',
        ]);
        self::assertSame(201, $response->getStatusCode());
        $token = $this->json($response)['token'];
        self::assertIsString($token);

        return $token;
    }

    /**
     * @return array<string, int|string>
     */
    protected static function flight(): array
    {
        return [
            'MONTH' => 6,
            'DAY' => 15,
            'DAY_OF_WEEK' => 1,
            'AIRLINE' => 'AA',
            'ORIGIN_AIRPORT' => 'LAX',
            'DESTINATION_AIRPORT' => 'JFK',
            'SCHEDULED_TIME' => 300,
            'DISTANCE' => 2475,
            'SCHEDULED_DEPARTURE_HOUR' => 8,
        ];
    }
}
