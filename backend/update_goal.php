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

$data = json_decode(file_get_contents('php://input'), true);
$goal = (int) ($data['weekly_goal'] ?? 0);

if ($goal < 1 || $goal > 14) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Choisis un objectif entre 1 et 14 séances.']);
    exit;
}

$stmt = $pdo->prepare('UPDATE users SET weekly_goal = :goal WHERE id = :id');
$stmt->execute([
    'goal' => $goal,
    'id'   => (int) $_SESSION['user_id'],
]);

echo json_encode(['success' => true, 'weekly_goal' => $goal]);