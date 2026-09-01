<?php

namespace App\Http;

class Request
{
    public static function body(): array
    {
        return json_decode(file_get_contents('php://input'), true) ?? []; // Serve para ler o que o usuário enviou
    }
}