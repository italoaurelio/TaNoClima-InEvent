<?php

namespace App\Repositories;

use PDO;

class WeatherCacheRepository
{
    public function __construct(private PDO $pdo) {}

    public function get(string $key) :?string
    {
        $stmt = $this->pdo->prepare('
            SELECT payload FROM weather_cache
            WHERE cache_key = :key
            AND expires_at > CURRENT_TIMESTAMP
        ');

        $stmt->execute([
            'key' => $key
        ]);

        return $stmt->fetchColumn() ?: null;
    }

    public function put(string $key, string $payload, int $ttlSeconds) :void
    {
        $stmt = $this->pdo->prepare('
            INSERT OR REPLACE INTO weather_cache (cache_key, payload, expires_at)
            VALUES (:cache_key, :payload, :expires_at)
        ');

        $expires_at = gmdate('Y-m-d H:i:s', time() + $ttlSeconds); 
        // O tempo do sqlite é GMT, esse linha volta o tempo local para gmt no sqlite, para manter padrão

        $stmt->execute([
            'cache_key' => $key,
            'payload' => $payload,
            'expires_at' => $expires_at
        ]);
    }
}