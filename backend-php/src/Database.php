<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Creates the PDO connection and the schema. Works with MySQL in production
 * and SQLite in the test suite.
 */
final class Database
{
    public static function connect(Settings $settings): PDO
    {
        $pdo = new PDO($settings->databaseDsn, $settings->databaseUser, $settings->databasePassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return $pdo;
    }

    /**
     * Idempotent: safe to run on every container start.
     */
    public static function migrate(PDO $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $id = $driver === 'sqlite'
            ? 'INTEGER PRIMARY KEY AUTOINCREMENT'
            : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
        $fk = $driver === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
        $suffix = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS users (
                id {$id},
                name VARCHAR(100) NOT NULL,
                email VARCHAR(190) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                created_at VARCHAR(32) NOT NULL
            ){$suffix}"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS predictions (
                id {$id},
                user_id {$fk} NOT NULL,
                airline VARCHAR(3) NOT NULL,
                origin_airport VARCHAR(5) NOT NULL,
                destination_airport VARCHAR(5) NOT NULL,
                month TINYINT NOT NULL,
                day TINYINT NOT NULL,
                day_of_week TINYINT NOT NULL,
                scheduled_departure_hour TINYINT NOT NULL,
                scheduled_time SMALLINT NOT NULL,
                distance SMALLINT NOT NULL,
                delay_probability DOUBLE NOT NULL,
                prediction VARCHAR(20) NOT NULL,
                threshold DOUBLE NOT NULL,
                model VARCHAR(50) NOT NULL,
                created_at VARCHAR(32) NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ){$suffix}"
        );
    }
}
