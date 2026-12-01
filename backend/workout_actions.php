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

// GET : récupérer le détail d'une séance pour pré-remplir le formulaire d'édition
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $workoutId = (int) ($_GET['id'] ?? 0);
    if ($workoutId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID séance invalide.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, name, notes FROM workouts WHERE id = :id AND user_id = :user_id');
    $stmt->execute(['id' => $workoutId, 'user_id' => $userId]);
    $workout = $stmt->fetch();

    if (!$workout) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Séance introuvable.']);
        exit;
    }

    $stmtEx = $pdo->prepare('
        SELECT 
            we.exercise_id AS id,
            e.name,
            e.muscle_group,
            we.sets_count,
            we.reps,
            ROUND(we.rest_seconds / 60, 1) AS rest_minutes
        FROM workout_exercises we
        INNER JOIN exercises e ON e.id = we.exercise_id
        WHERE we.workout_id = :workout_id
        ORDER BY we.position ASC
    ');
    $stmtEx->execute(['workout_id' => $workoutId]);
    $exercises = $stmtEx->fetchAll();

    echo json_encode([
        'success'   => true,
        'workout'   => $workout,
        'exercises' => $exercises,
    ]);
    exit;
}

// POST : dupliquer ou supprimer une séance
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data      = json_decode(file_get_contents('php://input'), true);
    $action    = (string) ($data['action'] ?? '');
    $workoutId = (int) ($data['workout_id'] ?? 0);

    if ($workoutId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID séance invalide.']);
        exit;
    }

    // Vérifier que la séance appartient bien à l'utilisateur
    $stmt = $pdo->prepare('SELECT id, name, notes, status FROM workouts WHERE id = :id AND user_id = :user_id');
    $stmt->execute(['id' => $workoutId, 'user_id' => $userId]);
    $workout = $stmt->fetch();

    if (!$workout) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Séance introuvable.']);
        exit;
    }

    if ($action === 'delete') {
        $del = $pdo->prepare('DELETE FROM workouts WHERE id = :id AND user_id = :user_id');
        $del->execute(['id' => $workoutId, 'user_id' => $userId]);

        echo json_encode(['success' => true, 'message' => 'Séance supprimée.']);
        exit;
    }

    if ($action === 'duplicate') {
        try {
            $pdo->beginTransaction();

            $copyName = $workout['name'] . ' (copie)';
            $ins = $pdo->prepare('
                INSERT INTO workouts (user_id, name, workout_date, status, notes)
                VALUES (:user_id, :name, NULL, :status, :notes)
            ');
            $ins->execute([
                'user_id' => $userId,
                'name'    => $copyName,
                'status'  => 'template',
                'notes'   => $workout['notes'],
            ]);
            $newWorkoutId = (int) $pdo->lastInsertId();

            $copyEx = $pdo->prepare('
                INSERT INTO workout_exercises (workout_id, exercise_id, sets_count, reps, rest_seconds, position)
                SELECT :new_id, exercise_id, sets_count, reps, rest_seconds, position
                FROM workout_exercises
                WHERE workout_id = :old_id
                ORDER BY position ASC
            ');
            $copyEx->execute([
                'new_id' => $newWorkoutId,
                'old_id' => $workoutId,
            ]);

            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'Séance dupliquée !']);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur lors de la duplication.']);
            exit;
        }
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action inconnue.']);
}