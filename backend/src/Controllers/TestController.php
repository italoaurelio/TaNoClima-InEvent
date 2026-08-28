<?php

namespace App\Controllers;

class TestController
{
    public static function index()
    {
        echo("Fala chefe");
        return [
            'message' => 'Sucesso'
        ];
    }
}