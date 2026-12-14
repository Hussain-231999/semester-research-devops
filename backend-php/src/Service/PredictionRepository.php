<?php

declare(strict_types=1);

namespace App\Service;

use PDO;

final class PredictionRepository
{
    private const COLUMNS = 'id, airline, origin_airport, destination_airport, month, day, day_of_week,
        scheduled_departure_hour, scheduled_time, distance, delay_probability, prediction, threshold,
        model, created_at';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, int|string> $features
     * @param array{prediction: string, delay_probability: float, threshold: float, model: string} $result
     * @return array<string, mixed>
     */
    public function save(int $userId, array $features, array $result): array
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO predictions (user_id, airline, origin_airport, destination_airport, month, day,
                day_of_week, scheduled_departure_hour, scheduled_time, distance, delay_probability,
                prediction, threshold, model, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $userId,
            $features['AIRLINE'],
            $features['ORIGIN_AIRPORT'],
            $features['DESTINATION_AIRPORT'],
            $features['MONTH'],
            $features['DAY'],
            $features['DAY_OF_WEEK'],
            $features['SCHEDULED_DEPARTURE_HOUR'],
            $features['SCHEDULED_TIME'],
            $features['DISTANCE'],
            $result['delay_probability'],
            $result['prediction'],
            $result['threshold'],
            $result['model'],
            gmdate('Y-m-d\TH:i:s\Z'),
        ]);

        $saved = $this->find($userId, (int) $this->pdo->lastInsertId());
        if ($saved === null) {
            throw new \RuntimeException('Prediction was not saved');
        }

        return $saved;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forUser(int $userId, int $limit = 50): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM predictions WHERE user_id = ? ORDER BY id DESC LIMIT ' . max(1, $limit)
        );
        $statement->execute([$userId]);

        return array_values(array_map([self::class, 'normalise'], $statement->fetchAll()));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $userId, int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM predictions WHERE user_id = ? AND id = ?');
        $statement->execute([$userId, $id]);
        $row = $statement->fetch();

        return is_array($row) ? self::normalise($row) : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function normalise(array $row): array
    {
        foreach (['id', 'month', 'day', 'day_of_week', 'scheduled_departure_hour', 'scheduled_time', 'distance'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        foreach (['delay_probability', 'threshold'] as $key) {
            $row[$key] = (float) $row[$key];
        }

        return $row;
    }
}
