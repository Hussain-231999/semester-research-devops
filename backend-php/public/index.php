<?php

declare(strict_types=1);

use App\AppFactory;
use App\Database;
use App\Service\HttpMlClient;
use App\Settings;

require dirname(__DIR__) . '/vendor/autoload.php';

$settings = Settings::fromEnvironment();

AppFactory::create(
    $settings,
    Database::connect($settings),
    new HttpMlClient($settings->mlServiceUrl),
)->run();
