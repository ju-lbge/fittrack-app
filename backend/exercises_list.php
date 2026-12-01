<?php

declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $name = trim((string) ($data['name'] ?? ''));
    $muscle = trim((string) ($data['muscle_group'] ?? 'Autre'));
    $equipment = trim((string) ($data['equipment'] ?? 'Libre'));

    if ($name === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Nom de l\'exercice requis.']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO exercises (name, muscle_group, equipment) VALUES (:name, :muscle, :equipment)');
    $stmt->execute([
        'name'      => $name,
        'muscle'    => $muscle,
        'equipment' => $equipment,
    ]);

    echo json_encode([
        'success'  => true,
        'exercise' => [
            'id'           => (int) $pdo->lastInsertId(),
            'name'         => $name,
            'muscle_group' => $muscle,
            'equipment'    => $equipment,
        ],
    ]);
    exit;
}

$stmt = $pdo->query('SELECT id, name, muscle_group, equipment FROM exercises ORDER BY muscle_group ASC, name ASC');
$exercises = $stmt->fetchAll();

echo json_encode([
    'success'   => true,
    'exercises' => $exercises,
]);