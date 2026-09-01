<?php

namespace App\Http;

class Auth
{
    public static function requireUser(): int
    {
        if (empty($_SESSION['user_id'])) { // Se não tiver logado
            Response::json(['error' => 'Não autenticado'], 401);
            exit;
        }

        return (int) $_SESSION['user_id']; // Se tiver logado
    }
}