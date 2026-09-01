<?php

namespace App\Controllers;

use App\Clients\OpenWeatherClient;
use App\Http\Request;
use App\Http\Response;
use App\Http\Auth;
use DateTime;

class LocationController
{
    public function __construct(private OpenWeatherClient $openWeatherClient) {}

    public function search() :void
    {
        Auth::requireUser();
        $city = trim($_GET['q'] ?? '');

        if(!$city) {
            Response::json([
                'error' => "Cidade vazia"
            ], 422);
            return;
        }

        $results = $this->openWeatherClient->geocoding($city);

        $limpo = array_map(fn($item) => [
            'name' => $item['name'],
            'state' => $item['state'] ?? null,
            'country' => $item['country'],
            'lat' => $item['lat'],
            'lon' => $item['lon']
        ], $results);

        Response::json($limpo, 200);
    }
}