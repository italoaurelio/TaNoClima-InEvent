<?php

require_once dirname(__DIR__) . '/bootstrap.php'; // Carrega vendor e o env

// Carregando arquivos para uso posterior
use App\Routes\Router;
use App\Database\Connection;
use App\Repositories\UserRepository;
use App\Repositories\EventRepository;
use App\Repositories\WeatherCacheRepository;
use App\Controllers\EventController;
use App\Controllers\AuthController;
use App\Controllers\LocationController;
use App\Services\WeatherService;
use App\Clients\OpenWeatherClient;
use App\Http\Response;

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());

    Response::json(['error' => 'Erro interno do servidor'], 500); // Aqui mata erro não catalogado
});

session_start(); // Começa uma sessão vazia de usuário

$pdo = Connection::create(); // Cria uma instância única do PDO
$userRepository = new UserRepository($pdo); // Envia o pdo para os repositórios
$eventRepository = new EventRepository($pdo);

$client = new OpenWeatherClient($_ENV['OPEN_WEATHER_KEY']);
$weatherRepo = new WeatherCacheRepository($pdo);
$weatherService = new WeatherService($weatherRepo, $client);

$authController = new AuthController($userRepository); // Envia o repositório para os controllers
$eventController = new EventController($eventRepository, $weatherService);
$locationController = new LocationController($client);

$router = new Router('/api'); // Prefixo global de todas as rotas

require_once __DIR__ . '/../src/Routes/api.php'; // Isso aqui que carrega as rotas

$router->dispatch();