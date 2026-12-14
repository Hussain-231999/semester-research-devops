<?php

declare(strict_types=1);

namespace App\Controller;

use App\HttpException;
use App\Json;
use App\Service\FlightInputValidator;
use App\Service\MlClientInterface;
use App\Service\PredictionRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class PredictionController
{
    public function __construct(
        private readonly FlightInputValidator $validator,
        private readonly MlClientInterface $ml,
        private readonly PredictionRepository $predictions,
    ) {
    }

    /**
     * Validates the flight, asks the ML service for a prediction, and stores
     * the result in the user's history.
     */
    public function create(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $features = $this->validator->validate(Json::body($request));
        $result = $this->ml->predict($features);
        $saved = $this->predictions->save($this->userId($request), $features, $result);

        return Json::respond($response, ['prediction' => $saved], 201);
    }

    public function list(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        return Json::respond($response, ['predictions' => $this->predictions->forUser($this->userId($request))]);
    }

    /**
     * @param array{id: string} $args
     */
    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $prediction = $this->predictions->find($this->userId($request), (int) $args['id']);
        if ($prediction === null) {
            throw new HttpException(404, 'Prediction not found');
        }

        return Json::respond($response, ['prediction' => $prediction]);
    }

    private function userId(ServerRequestInterface $request): int
    {
        return (int) $request->getAttribute('user_id');
    }
}
