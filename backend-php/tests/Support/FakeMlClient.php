<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Service\MlClientInterface;

/**
 * Stands in for the Python ML service in unit and integration tests.
 */
final class FakeMlClient implements MlClientInterface
{
    /** @var list<array<string, int|string>> */
    public array $calls = [];

    public function __construct(
        private readonly float $probability = 0.62,
        private readonly bool $healthy = true,
    ) {
    }

    public function predict(array $features): array
    {
        $this->calls[] = $features;
        $threshold = 0.54;

        return [
            'prediction' => $this->probability >= $threshold ? 'Delayed' : 'Not delayed',
            'delay_probability' => $this->probability,
            'threshold' => $threshold,
            'model' => 'XGBoost',
        ];
    }

    public function isHealthy(): bool
    {
        return $this->healthy;
    }
}
