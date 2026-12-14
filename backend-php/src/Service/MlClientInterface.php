<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Talks to the Python ML inference microservice.
 */
interface MlClientInterface
{
    /**
     * @param array<string, int|string> $features
     * @return array{prediction: string, delay_probability: float, threshold: float, model: string}
     */
    public function predict(array $features): array;

    public function isHealthy(): bool;
}
