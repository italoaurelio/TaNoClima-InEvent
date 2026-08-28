<?php

// Esse arquivo serve para manter o banco sempre atualizado e de certa forma "versionado"

require_once __DIR__ . "/../vendor/autoload.php";

use App\Database\Connection;

// Conexão de banco
$pdo = Connection::create();

// Cria a tabela de migrations caso não exista
$pdo->exec("
    CREATE TABLE IF NOT EXISTS migrations(
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        migration TEXT NOT NULL UNIQUE,
        executed_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

// Onde ficam as migrations
$migrationsPath = __DIR__ . "/migrations";

// Busca as migrations, ainda trazendo as rodadas
$files = glob($migrationsPath . '/*.sql');

// Ordena
sort($files);

// Traz o nome das migrations rodadas
$runned = $pdo->query("
    SELECT migration FROM migrations
");

$executed = $runned->fetchAll(PDO::FETCH_COLUMN);

// Executa as migrations, excluindo as rodadas
foreach ($files as $file) {
    $migration = basename($file);

    // Pula executadas
    if (in_array($migration, $executed, true)) {
        continue; // Se o nome tiver na lista, não faz cadastro!
    }

    echo "Executando: {$migration}\n"; // Experiência de usuário e tudo mais

    // Lê o conteúdo do arquivo
    $sql = file_get_contents($file);

    // Executa o mesmo
    $pdo->exec($sql);

    // Bota o nome da lista dos executados
    $stmt = $pdo->prepare("
        INSERT INTO migrations (migration)
        VALUES (:migration)
    ");

    $stmt->execute([
        'migration' => $migration
    ]);

    echo "Migration {$migration} concluída!\n"; // Experiência de usuário parte 2
}

echo "Todas as migration foram concluídas!"; // Preciso falar? Parte 3
