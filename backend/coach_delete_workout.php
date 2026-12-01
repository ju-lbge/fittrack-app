<?php

declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'coach') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès réservé aux coachs.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$data      = json_decode(file_get_contents('php://input'), true);
$coachId   = (int) $_SESSION['user_id'];
$workoutId = (int) ($data['workout_id'] ?? 0);

if ($workoutId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID séance invalide.']);
    exit;
}

// Vérifie que la séance a bien été prescrite par ce coach à un athlète
$stmt = $pdo->prepare('
    SELECT id
    FROM workouts
    WHERE id = :id
      AND created_by = :coach_id
      AND user_id <> :coach_id_diff
');
$stmt->execute([
    'id'            => $workoutId,
    'coach_id'      => $coachId,
    'coach_id_diff' => $coachId,
]);

if (!$stmt->fetch()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Séance introuvable ou non autorisée.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Supprime la notification liée à cette séance si elle n'a pas encore été vue
    $delNotif = $pdo->prepare('DELETE FROM notifications WHERE workout_id = :workout_id');
    $delNotif->execute(['workout_id' => $workoutId]);

    // Supprime la séance (les workout_exercises sont supprimés en cascade)
    $delWorkout = $pdo->prepare('DELETE FROM workouts WHERE id = :id AND created_by = :coach_id');
    $delWorkout->execute([
        'id'       => $workoutId,
        'coach_id' => $coachId,
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Séance assignée supprimée.',
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur lors de la suppression.']);
}