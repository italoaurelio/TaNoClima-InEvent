<?php

namespace App\Services;

use App\Clients\OpenWeatherClient;
use App\Repositories\WeatherCacheRepository;
use PhpParser\Node\Stmt\ElseIf_;

class WeatherService
{
    private const CACHE_TTL = 10800;
    private const FORECAST_WINDOW_DAYS = 5;

    public function __construct(private WeatherCacheRepository $weatherRepo, private OpenWeatherClient $client) {}

    public function forEvent(array $event, string $lang = 'pt-BR') :array
    {
        $now = time();
        $eventTs = strtotime($event['starts_at']);

        // Se o evento já aconteceu
        if ($eventTs < $now) {
            return ['status' => "Encerrado"];
        }

        $daysUntil = (int) floor(($eventTs - $now) / 86400); // Quantos dias faltam (inteiros)

        if ($daysUntil > self::FORECAST_WINDOW_DAYS) { // A api pega apenas 5 dias antes, então se for mais, está fora da janela
            return [
                'status' => 'ForaDaJanela',
                'days_until' => $daysUntil,
                'available_from' => date('Y-m-d', $eventTs - (self::FORECAST_WINDOW_DAYS * 86400)
                ),
            ];
        }

        return [ // Dentro da janela, volta o resultado
            'status'   => 'Disponivel',
            'forecast' => $this->fetchForecast(
                (float) $event['lat'],
                (float) $event['lon'],
                $lang
            ),
        ];
    }

    private function fetchForecast(float $lat, float $lon, string $lang) :array
    {
        $key = $this->cacheKey($lat, $lon, $lang);
        $cached = $this->weatherRepo->get($key);

        if ($cached !== null) {
            return json_decode($cached, true);
        }
            
        $forecast = $this->client->forecast($lat, $lon, $lang);
        $this->weatherRepo->put($key, json_encode($forecast), self::CACHE_TTL);

        return $forecast;
    }

    private function cacheKey(float $lat, float $lon, string $lang) :string
    {
        $string = "forecast:" . round($lat,2) . ":" . round($lon,2) . ":" . $lang;
        return $string;
    }
}