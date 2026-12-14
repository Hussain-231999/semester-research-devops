<?php

declare(strict_types=1);

namespace App\Service;

use App\HttpException;

/**
 * Calls the Flask ML service over the internal Docker network.
 */
final class HttpMlClient implements MlClientInterface
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds = 10,
    ) {
    }

    public function predict(array $features): array
    {
        [$status, $body] = $this->request('POST', '/predict', $features);
        $data = json_decode($body, true);

        if ($status === 400 && is_array($data) && isset($data['error'])) {
            throw new HttpException(422, 'The model rejected the input: ' . (string) $data['error']);
        }
        if ($status !== 200 || !is_array($data) || !isset($data['prediction'], $data['delay_probability'])) {
            throw new HttpException(502, 'The ML service returned an unexpected response');
        }

        return [
            'prediction' => (string) $data['prediction'],
            'delay_probability' => (float) $data['delay_probability'],
            'threshold' => (float) ($data['threshold'] ?? 0.5),
            'model' => (string) ($data['model'] ?? 'XGBoost'),
        ];
    }

    public function isHealthy(): bool
    {
        try {
            [$status] = $this->request('GET', '/health');

            return $status === 200;
        } catch (HttpException) {
            return false;
        }
    }

    /**
     * @param 'GET'|'POST' $method
     * @param array<string, int|string>|null $payload
     * @return array{0: int, 1: string}
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        $handle = curl_init($this->baseUrl . $path);
        if ($handle === false) {
            throw new HttpException(502, 'Could not reach the ML service');
        }

        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        ];
        if ($payload !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
        }
        curl_setopt_array($handle, $options);

        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if (!is_string($body)) {
            throw new HttpException(502, 'Could not reach the ML service');
        }

        return [$status, $body];
    }
}
