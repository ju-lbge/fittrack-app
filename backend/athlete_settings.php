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

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT username, email, role, weekly_goal, coach_code FROM users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();

// Vérifier si l'athlète est lié à un coach actif
$stmtCoach = $pdo->prepare("
    SELECT u.id, u.username, u.email, u.coach_code
    FROM coach_athletes ca
    INNER JOIN users u ON u.id = ca.coach_id
    WHERE ca.athlete_id = :athlete_id
      AND ca.status = 'active'
    ORDER BY ca.created_at DESC
    LIMIT 1
");
$stmtCoach->execute(['athlete_id' => $userId]);
$coach = $stmtCoach->fetch();

echo json_encode([
    'success' => true,
    'user'    => $user,
    'coach'   => $coach ?: null,
]);