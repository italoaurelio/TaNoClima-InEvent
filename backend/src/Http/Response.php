<?php

namespace App\Http;

class Response
{
    public static function json(mixed $data, int $status = 200): void
    {
        http_response_code($status); // Define o status da resposta
        header('Content-Type: application/json'); // Avisa que o corpo é JSON
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // Transforma o array em json, e ainda traz acentos no terminal
    }
}