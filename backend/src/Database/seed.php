<?php

// Esse arquivo popula o banco com dados de demonstração
// Diferente do migrate, ele pode rodar quantas vezes quiser: sempre limpa antes de inserir
// As datas sao relativas a hoje, entao o seed nunca vence

require_once dirname(__DIR__, 2) . '/bootstrap.php';

use App\Database\Connection;
use App\Repositories\UserRepository;
use App\Repositories\EventRepository;

$pdo = Connection::create();

$userRepository = new UserRepository($pdo);
$eventRepository = new EventRepository($pdo);

$email = 'inevent@tanoclima.com';
$senha = 'SenhaDescartavel123';

// Cada evento tem um deslocamento em dias a partir de hoje
// Isso cobre os tres estados que o app sabe mostrar:
// dentro da janela de 5 dias, fora dela, e ja encerrado
$eventos = [
    ['Festival de Verão',    'Recife, Pernambuco, BR',            -8.05,  -34.88, '+2 days',  '19:00'],
    ['Congresso InEvent',    'São Paulo, São Paulo, BR',         -23.55,  -46.63, '+4 days',  '09:00'],
    ['Workshop de Produto',  'Curitiba, Paraná, BR',             -25.43,  -49.27, '+5 days',  '14:00'],
    ['Feira de Tecnologia',  'Belo Horizonte, Minas Gerais, BR', -19.92,  -43.94, '+25 days', '20:00'],
    ['Meetup de Agosto',     'Porto Alegre, Rio Grande do Sul, BR', -30.03, -51.23, '-6 days', '18:00'],
];

$pdo->beginTransaction();

try {
    // Limpa o que o seed criou antes, pra poder rodar de novo sem duplicar
    // Nao preciso apagar os eventos: o ON DELETE CASCADE da tabela leva eles junto
    $stmt = $pdo->prepare('DELETE FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);

    if ($stmt->rowCount() > 0) {
        echo "Usuário demo anterior removido\n";
    }

    $userId = $userRepository->create(
        'Conta Teste InEvent',
        $email,
        password_hash($senha, PASSWORD_DEFAULT)
    );

    echo "Usuário demo criado (id {$userId})\n";

    foreach ($eventos as [$nome, $local, $lat, $lon, $quando, $hora]) {
        // O DateTime entende texto relativo tipo "+2 days", entao a data
        // é sempre calculada a partir do dia em que o seed rodou
        $data = (new DateTime($quando))->format('Y-m-d') . ' ' . $hora;

        $eventRepository->create($userId, $nome, $local, $lat, $lon, $data);

        echo "  {$data}  {$nome}\n";
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    echo "Falhou ao popular o banco: {$e->getMessage()}\n";
    exit(1);
}

echo "\nPronto. Entre no app com:\n";
echo "  e-mail: {$email}\n";
echo "  senha:  {$senha}\n";