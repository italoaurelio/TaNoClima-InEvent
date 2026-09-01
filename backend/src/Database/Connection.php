<?php

namespace App\Database;

use PDO;
use RuntimeException;

class Connection
{
    private static ?PDO $instance = null;

    public static function create(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;   // já criei, devolve a mesma
        }
        $path = $_ENV['DATABASE_PATH'] ?? throw new RuntimeException('DATABASE_PATH não definido no .env'); // Pega o local do banco

        $pdo = new PDO(
            'sqlite:' . dirname(__DIR__, 2) . '/' . $path // Volta na raiz e vai pro path que ta no env
        );

        $pdo->setAttribute(
            PDO::ATTR_ERRMODE, // Garante que o PDO volte um erro, e não só um false, caso algo de errado
            PDO::ERRMODE_EXCEPTION
        );

        $pdo->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE, // Melhora as repostas do banco, limpando coisas como valores duplicados
            PDO::FETCH_ASSOC              // em caso de um select id por exemplo
        );

        $pdo->exec('PRAGMA foreign_keys = ON'); // O Sqlite não ative por padrão as foreignkeys

        return self::$instance = $pdo;
    }
}