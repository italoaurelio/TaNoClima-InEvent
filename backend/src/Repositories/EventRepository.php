<?php

namespace App\Repositories;

use PDO;

class EventRepository
{
    public function __construct(private PDO $pdo) {}

    public function create (
        int $userId,
        string $name,
        string $locationName,
        float $lat,
        float $lon,
        string $startsAt) :int
    {
        $stmt = $this->pdo->prepare('
            INSERT INTO events (user_id, name, location_name, lat, lon, starts_at)
            VALUES (:user_id, :name, :location_name, :lat, :lon, :starts_at)
        ');

        $stmt->execute([
            'user_id' => $userId,
            'name' => $name,
            'location_name' => $locationName,
            'lat' => $lat,
            'lon' => $lon,
            'starts_at' => $startsAt
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findAllByUser (int $userId) : array // Retorna todos os eventos de um usuário
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM events
            WHERE user_id = :user_id
            ORDER BY starts_at
        ');

        $stmt->execute([
            'user_id' => $userId
        ]);

        return $stmt->fetchAll();
    }

    public function findByIdForUser (int $id, int $userId) : ?array // Retorna um único evento de um usuário
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM events
            WHERE user_id = :user_id
            AND id = :id
        ');

        $stmt->execute([
            'user_id' => $userId,
            'id' => $id
        ]);

        return $stmt->fetch() ?: null;
    }

    public function update (
        int $id,
        int $userId,
        string $name,
        string $locationName,
        float $lat,
        float $lon,
        string $startsAt) :bool
    {
        $stmt = $this->pdo->prepare('
            UPDATE events 
            SET
                name = :name,
                location_name = :location_name,
                lat = :lat,
                lon = :lon,
                starts_at = :starts_at,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
            AND user_id = :user_id
        ');

        $stmt->execute([
            'name' => $name,
            'location_name' => $locationName,
            'lat' => $lat,
            'lon' => $lon,
            'starts_at' => $startsAt,
            'id' => $id,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete (int $id, int $userId) :bool
    {
        $stmt = $this->pdo->prepare('
            DELETE FROM events
            WHERE id = :id
            AND user_id = :user_id
        ');

        $stmt->execute([
            'id' => $id,
            'user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }
}