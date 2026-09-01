<?php

namespace App\Routes;

use App\Http\Response;

class Router
{
    public function __construct(private string $prefix = '') {}

    private array $routes = [];

    private function add(string $method, string $path, callable $handler): void
    {
        $this->routes[$method][$this->prefix . $path] = $handler;
    }

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable $handler): void
    {
        $this->add('PUT', $path, $handler);
    }
    
    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        foreach ($this->routes[$method] ?? [] as $route => $handler) {
            $pattern = '#^' . preg_replace('#\{[^}]+\}#', '([^/]+)', $route) . '$#'; // Aqui permite eu fazer parametro no link da API

            if (preg_match($pattern, $path, $matches)) {
                array_shift($matches);      // Descarta o match completo
                $handler(...$matches);      // Sobram só os parâmetros
                return;
            }
        }

        Response::json(['error' => 'Rota não encontrada'], 404);
    }
}