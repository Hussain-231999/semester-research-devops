<?php

declare(strict_types=1);

namespace App;

use App\Controller\AuthController;
use App\Controller\CatalogController;
use App\Controller\HealthController;
use App\Controller\PredictionController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;
use App\Middleware\JsonErrorMiddleware;
use App\Service\Catalog;
use App\Service\FlightInputValidator;
use App\Service\MlClientInterface;
use App\Service\PredictionRepository;
use App\Service\TokenService;
use App\Service\UserRepository;
use PDO;
use Psr\Container\ContainerInterface;
use Slim\App;
use Slim\Factory\AppFactory as SlimAppFactory;
use Slim\Routing\RouteCollectorProxy;

/**
 * Builds the Slim application. Dependencies are passed in so the test suite
 * can use SQLite and a fake ML client.
 */
final class AppFactory
{
    /**
     * @return App<ContainerInterface|null>
     */
    public static function create(Settings $settings, PDO $pdo, MlClientInterface $ml): App
    {
        $app = SlimAppFactory::create();
        $responseFactory = $app->getResponseFactory();

        $catalog = new Catalog($settings->catalogPath);
        $tokens = new TokenService($settings->jwtSecret, $settings->tokenTtlSeconds);
        $health = new HealthController($pdo, $ml);
        $auth = new AuthController(new UserRepository($pdo), $tokens);
        $catalogController = new CatalogController($catalog);
        $predictions = new PredictionController(
            new FlightInputValidator($catalog),
            $ml,
            new PredictionRepository($pdo),
        );
        $requireAuth = new AuthMiddleware($tokens);

        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();
        $app->add(new JsonErrorMiddleware($responseFactory));
        // Added last so it runs first: it answers CORS preflight (OPTIONS)
        // requests before routing.
        $app->add(new CorsMiddleware($settings->corsAllowedOrigins, $responseFactory));

        $app->group('/api', function (RouteCollectorProxy $api) use (
            $health,
            $auth,
            $catalogController,
            $predictions,
            $requireAuth
        ): void {
            $api->get('/health', $health);

            $api->post('/auth/register', [$auth, 'register']);
            $api->post('/auth/login', [$auth, 'login']);
            $api->get('/auth/me', [$auth, 'me'])->add($requireAuth);

            $api->get('/catalog/overview', [$catalogController, 'overview']);
            $api->get('/catalog/airlines', [$catalogController, 'airlines']);
            $api->get('/catalog/airlines/{code:[A-Za-z0-9]{2}}', [$catalogController, 'airline']);
            $api->get('/catalog/airports', [$catalogController, 'airports']);
            $api->get('/catalog/airports/{code:[A-Za-z]{3}}', [$catalogController, 'airport']);

            $api->group('/predictions', function (RouteCollectorProxy $group) use ($predictions): void {
                $group->post('', [$predictions, 'create']);
                $group->get('', [$predictions, 'list']);
                $group->get('/{id:[0-9]+}', [$predictions, 'show']);
            })->add($requireAuth);
        });

        return $app;
    }
}
