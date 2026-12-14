<?php

declare(strict_types=1);

namespace App;

/**
 * Runtime configuration, read from environment variables (see .env.example).
 */
final class Settings
{
    /**
     * @param list<string> $corsAllowedOrigins
     */
    public function __construct(
        public readonly string $databaseDsn,
        public readonly ?string $databaseUser,
        public readonly ?string $databasePassword,
        public readonly string $jwtSecret,
        public readonly string $mlServiceUrl,
        public readonly array $corsAllowedOrigins,
        public readonly string $catalogPath,
        public readonly int $tokenTtlSeconds = 86400,
    ) {
        if (strlen($jwtSecret) < 32) {
            throw new \InvalidArgumentException('JWT_SECRET must be at least 32 characters long');
        }
    }

    public static function fromEnvironment(): self
    {
        $host = self::env('DB_HOST', 'mysql');
        $port = self::env('DB_PORT', '3306');
        $name = self::env('MYSQL_DATABASE', 'flightdelay');

        $origins = array_values(array_filter(array_map(
            'trim',
            explode(',', self::env('CORS_ALLOWED_ORIGINS', 'http://localhost'))
        )));

        return new self(
            databaseDsn: self::env('DATABASE_DSN', "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4"),
            databaseUser: self::env('MYSQL_USER', 'flightdelay'),
            databasePassword: self::env('MYSQL_PASSWORD', ''),
            jwtSecret: self::env('JWT_SECRET', ''),
            mlServiceUrl: rtrim(self::env('ML_SERVICE_URL', 'http://ml-service:5000'), '/'),
            corsAllowedOrigins: $origins,
            catalogPath: self::env('CATALOG_PATH', dirname(__DIR__) . '/data/catalog.json'),
        );
    }

    private static function env(string $key, string $default): string
    {
        $value = getenv($key);

        return $value === false || $value === '' ? $default : $value;
    }
}
