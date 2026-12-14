<?php

declare(strict_types=1);

/*
 * Creates the database tables. Run on container start; retries while MySQL
 * is still starting up.
 */

use App\Database;
use App\Settings;

require dirname(__DIR__) . '/vendor/autoload.php';

$settings = Settings::fromEnvironment();
$attempts = 30;

for ($attempt = 1; $attempt <= $attempts; $attempt++) {
    try {
        Database::migrate(Database::connect($settings));
        fwrite(STDOUT, "Database schema is up to date\n");
        exit(0);
    } catch (PDOException $error) {
        fwrite(STDERR, "Waiting for database ({$attempt}/{$attempts}): {$error->getMessage()}\n");
        sleep(2);
    }
}

fwrite(STDERR, "Database is not reachable, giving up\n");
exit(1);
