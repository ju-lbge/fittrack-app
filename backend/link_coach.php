<?php

declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'athlete') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé.']);
    exit;
}

$athleteId = (int) $_SESSION['user_id'];
$data      = json_decode(file_get_contents('php://input'), true);
$code      = strtoupper(trim((string) ($data['coach_code'] ?? '')));

if ($code === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Saisis le code de ton coach (ex: FIT-1234).']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, username FROM users WHERE coach_code = :code AND role = 'coach'");
$stmt->execute(['code' => $code]);
$coach = $stmt->fetch();

if (!$coach) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Code coach introuvable.']);
    exit;
}

$ins = $pdo->prepare("
    INSERT INTO coach_athletes (coach_id, athlete_id, status)
    VALUES (:coach_id, :athlete_id, 'active')
    ON DUPLICATE KEY UPDATE status = 'active'
");
$ins->execute([
    'coach_id'   => (int) $coach['id'],
    'athlete_id' => $athleteId,
]);

echo json_encode([
    'success'    => true,
    'coach_name' => $coach['username'],
    'message'    => 'Tu es maintenant suivi par ' . $coach['username'] . ' !',
]);