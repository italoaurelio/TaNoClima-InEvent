<?php

namespace App\Clients;

use RuntimeException;

class OpenWeatherClient
{
    private const BASE_URL = 'https://api.openweathermap.org';
    private const LANG_MAP = [
        'pt-BR' => 'pt_br',
        'en'    => 'en',
    ];

    public function __construct(private string $apiKey) {}

    public function geocoding(string $cidade) :array // Primeiro a gente busca a cidade
    {
        $url = self::BASE_URL . "/geo/1.0/direct?" . http_build_query([
            'q' => $cidade,
            'limit' => 5,
            'appid' => $this->apiKey,
        ]);
        return $this->request($url);; // Vai retornar os dados da lat e lon
    }

    public function forecast (float $lat, float $lon, string $lang) :array // Depois a gente busca dados do clima
    {
        $url = self::BASE_URL . "/data/2.5/forecast?" . http_build_query([
            'lat' => $lat,
            'lon' => $lon,
            'appid' => $this->apiKey,
            'units' => 'metric', // A fim de economizar uma chamada a api, vamos pegar tudo em metric, e converter
            // Poderia ser ao contrário, poderiamos pegar em imperiais e transformar e metrico
            'lang' => self::LANG_MAP[$lang] ?? "pt_br",
        ]);
        return $this->request($url); // Vai retornar todos os dados do clima
    }

    private function request(string $url) :array // Aqui ele realiza a consulta mesmo
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // Isso que separa uma consulta normal, de uma api
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); // Se em 10 segundos não responder, mata, jaja jogaremos o erro

        $body   = curl_exec($ch); // Executa consulta
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE); // Guarda os metadados

        if ($body === false) { // Sem boby, erro
            throw new RuntimeException('Falha ao conectar na OpenWeather');
        }

        if ($status !== 200) { // Veio body mas veio algo além de 200, erro
            throw new RuntimeException("OpenWeather retornou {$status}");
        }

        return json_decode($body, true); 
    }
}