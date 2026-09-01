<?php

namespace App\Repositories;

use PDO;

class UserRepository 
{
    public function __construct(private PDO $pdo) {}

    private function normalizeEmail (string $email) :string // Apenas a fim de manter sentido, então se algo muda aqui, as normalizações continuam corretas entre si
    {
        return strtolower(trim($email));
    }

    public function create (string $name, string $email, string $passwordHash) :int
    {
        $nomeTratado = trim($name); // Retira espaços a direita e esquerda
        $emailTratado = $this->normalizeEmail($email); // Retira espaços em branco, e coloca tudo em minúsculo
        
        $stmt = $this->pdo->prepare('
            INSERT INTO users (email, password_hash, name)
            VALUES (:email, :password_hash, :name)
        ');

        $stmt->execute([
            'email' => $emailTratado,
            'password_hash' => $passwordHash,
            'name' => $nomeTratado
        ]);

        return (int) $this->pdo->lastInsertId(); // Economiza uma ida ao banco
    }

    public function findByEmail (string $email): ?array // Devolve array ou null
    {
        $emailTratado = $this->normalizeEmail($email);

        $stmt = $this->pdo->prepare('
            SELECT * FROM users
            WHERE email = :email
        ');

        $stmt->execute(['email' => $emailTratado]);

        return $stmt->fetch() ?: null; // Array ou null, caso não exista o email no banco
    }

    public function findById (int $id): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM users
            WHERE id = :id
        ');

        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }
}