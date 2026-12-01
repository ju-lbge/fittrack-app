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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$userId    = (int) $_SESSION['user_id'];
$workoutId = (int) ($data['workout_id'] ?? 0);
$name      = trim((string) ($data['name'] ?? ''));
$notes     = trim((string) ($data['notes'] ?? ''));
$exercises = $data['exercises'] ?? [];

if ($name === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Donne un nom à ta séance (ex: Push A, Jambes...).']);
    exit;
}

if (!is_array($exercises) || count($exercises) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ajoute au moins un exercice à ta séance.']);
    exit;
}

try {
    $pdo->beginTransaction();

    if ($workoutId > 0) {
        // Mode MODIFICATION
        $check = $pdo->prepare('SELECT id FROM workouts WHERE id = :id AND user_id = :user_id');
        $check->execute(['id' => $workoutId, 'user_id' => $userId]);
        if (!$check->fetch()) {
            $pdo->rollBack();
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Séance introuvable.']);
            exit;
        }

        $upd = $pdo->prepare('
            UPDATE workouts
            SET name = :name, notes = :notes
            WHERE id = :id AND user_id = :user_id
        ');
        $upd->execute([
            'name'    => $name,
            'notes'   => $notes !== '' ? $notes : null,
            'id'      => $workoutId,
            'user_id' => $userId,
        ]);

        // On remplace la liste des exercices de la séance
        $delEx = $pdo->prepare('DELETE FROM workout_exercises WHERE workout_id = :workout_id');
        $delEx->execute(['workout_id' => $workoutId]);
    } else {
        // Mode CRÉATION
        $stmt = $pdo->prepare('
            INSERT INTO workouts (user_id, created_by, name, workout_date, status, notes)
            VALUES (:user_id, :created_by, :name, NULL, :status, :notes)
        ');
        $stmt->execute([
            'user_id'    => $userId,
            'created_by' => $userId,
            'name'       => $name,
            'status'     => 'template',
            'notes'      => $notes !== '' ? $notes : null,
        ]);
        $workoutId = (int) $pdo->lastInsertId();
    }

    $stmtEx = $pdo->prepare('
        INSERT INTO workout_exercises (workout_id, exercise_id, sets_count, reps, rest_seconds, position)
        VALUES (:workout_id, :exercise_id, :sets_count, :reps, :rest_seconds, :position)
    ');

    $position = 1;
    foreach ($exercises as $item) {
        $exerciseId  = (int) ($item['exercise_id'] ?? 0);
        $setsCount   = max(1, (int) ($item['sets_count'] ?? 3));
        $reps        = trim((string) ($item['reps'] ?? '10-12'));
        $restMinutes = max(0, (float) ($item['rest_minutes'] ?? 1.5));
        $restSeconds = (int) round($restMinutes * 60);

        if ($exerciseId <= 0) {
            continue;
        }

        if ($reps === '') {
            $reps = '10-12';
        }

        $stmtEx->execute([
            'workout_id'   => $workoutId,
            'exercise_id'  => $exerciseId,
            'sets_count'   => $setsCount,
            'reps'         => mb_substr($reps, 0, 20),
            'rest_seconds' => $restSeconds,
            'position'     => $position++,
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'success'    => true,
        'workout_id' => $workoutId,
        'message'    => 'Séance enregistrée avec succès !',
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur lors de l\'enregistrement.']);
}