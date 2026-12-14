<?php

declare(strict_types=1);

namespace App\Service;

use App\HttpException;

/**
 * Validates prediction input before it reaches the ML service and converts
 * it to the feature names the model expects.
 */
final class FlightInputValidator
{
    private const INTEGER_RULES = [
        'MONTH' => [1, 12],
        'DAY' => [1, 31],
        'DAY_OF_WEEK' => [1, 7],
        'SCHEDULED_DEPARTURE_HOUR' => [0, 23],
        'SCHEDULED_TIME' => [10, 1500],
        'DISTANCE' => [10, 5500],
    ];

    public function __construct(private readonly Catalog $catalog)
    {
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, int|string>
     */
    public function validate(array $input): array
    {
        $errors = [];
        $features = [];

        foreach (self::INTEGER_RULES as $field => [$min, $max]) {
            $value = $input[$field] ?? null;
            if (!is_int($value) && !(is_string($value) && preg_match('/^-?\d+$/', $value) === 1)) {
                $errors[$field] = 'must be a whole number';
                continue;
            }
            $value = (int) $value;
            if ($value < $min || $value > $max) {
                $errors[$field] = "must be between {$min} and {$max}";
                continue;
            }
            $features[$field] = $value;
        }

        $airline = strtoupper(trim((string) ($input['AIRLINE'] ?? '')));
        if (!$this->catalog->hasAirline($airline)) {
            $errors['AIRLINE'] = 'is not a known airline code';
        }
        $features['AIRLINE'] = $airline;

        foreach (['ORIGIN_AIRPORT', 'DESTINATION_AIRPORT'] as $field) {
            $code = strtoupper(trim((string) ($input[$field] ?? '')));
            if (!$this->catalog->hasAirport($code)) {
                $errors[$field] = 'is not a known airport code';
            }
            $features[$field] = $code;
        }

        if (!isset($errors['ORIGIN_AIRPORT'], $errors['DESTINATION_AIRPORT'])
            && $features['ORIGIN_AIRPORT'] === $features['DESTINATION_AIRPORT']
        ) {
            $errors['DESTINATION_AIRPORT'] = 'must differ from the origin airport';
        }

        if ($errors !== []) {
            throw new HttpException(422, 'Invalid flight details', $errors);
        }

        return $features;
    }
}
