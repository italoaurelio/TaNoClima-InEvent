<?php

require_once __DIR__ . '/../vendor/autoload.php'; // Isso carrega a vendor antes de tudo

// Carregando arquivos para uso posterior
use App\Routes\Router;
use Dotenv\Dotenv;

$router = new Router(); // Iniciando o roteamento do app
$dotenv = Dotenv::createImmutable( // Iniciando o .env do app
    dirname(__DIR__)
);

$dotenv->load(); // Carregando o .env

require_once __DIR__ . '/../src/Routes/api.php'; // Isso aqui que carrega as rotas

$router->dispatch();