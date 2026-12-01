<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Paris');

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];

// 1. CHARGEMENT D'UNE SÉANCE À EXÉCUTER (GET)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $workoutId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

    $stmtList = $pdo->prepare("
        SELECT id, name, status
        FROM workouts
        WHERE user_id = :user_id
          AND status IN ('template', 'planned')
        ORDER BY (status = 'planned') DESC, created_at DESC
    ");
    $stmtList->execute(['user_id' => $userId]);
    $availableWorkouts = $stmtList->fetchAll();

    if ($workoutId <= 0) {
        echo json_encode([
            'success'            => true,
            'workout'            => null,
            'exercises'          => [],
            'available_workouts' => $availableWorkouts,
        ]);
        exit;
    }

    $stmt = $pdo->prepare('
        SELECT id, name, status, notes
        FROM workouts
        WHERE id = :id AND user_id = :user_id
    ');
    $stmt->execute([
        'id'      => $workoutId,
        'user_id' => $userId,
    ]);
    $workout = $stmt->fetch();

    if (!$workout) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Séance introuvable.']);
        exit;
    }

    $stmtEx = $pdo->prepare('
        SELECT 
            we.id AS we_id,
            e.id AS exercise_id,
            e.name,
            e.muscle_group,
            we.sets_count,
            we.reps,
            we.rest_seconds,
            (
                SELECT we_prev.weight_kg
                FROM workout_exercises we_prev
                INNER JOIN workouts w_prev ON w_prev.id = we_prev.workout_id
                WHERE w_prev.user_id = :user_id
                  AND w_prev.status = "completed"
                  AND we_prev.exercise_id = e.id
                  AND we_prev.weight_kg IS NOT NULL
                  AND we_prev.weight_kg > 0
                ORDER BY w_prev.workout_date DESC, w_prev.id DESC
                LIMIT 1
            ) AS last_weight
        FROM workout_exercises we
        INNER JOIN exercises e ON e.id = we.exercise_id
        WHERE we.workout_id = :workout_id
        ORDER BY we.position ASC, we.id ASC
    ');
    $stmtEx->execute([
        'user_id'    => $userId,
        'workout_id' => $workoutId,
    ]);
    $exercises = $stmtEx->fetchAll();

    echo json_encode([
        'success'            => true,
        'workout'            => $workout,
        'exercises'          => $exercises,
        'available_workouts' => $availableWorkouts,
    ]);
    exit;
}

// 2. ENREGISTREMENT D'UNE SÉANCE TERMINÉE (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data            = json_decode(file_get_contents('php://input'), true);
    $sourceWorkoutId = isset($data['source_workout_id']) ? (int) $data['source_workout_id'] : 0;
    $name            = trim((string) ($data['name'] ?? 'Séance libre'));
    $durationMinutes = max(1, (int) ($data['duration_minutes'] ?? 1));
    $notes           = trim((string) ($data['notes'] ?? ''));
    $exercises       = $data['exercises'] ?? [];

    if ($name === '') {
        $name = 'Séance libre';
    }

    if (!is_array($exercises) || count($exercises) === 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Ajoute au moins un exercice pour terminer la séance.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $insWorkout = $pdo->prepare('
            INSERT INTO workouts (user_id, created_by, name, workout_date, duration_minutes, status, notes)
            VALUES (:user_id, :created_by, :name, :workout_date, :duration_minutes, :status, :notes)
        ');
        $insWorkout->execute([
            'user_id'          => $userId,
            'created_by'       => $userId,
            'name'             => $name,
            'workout_date'     => date('Y-m-d'),
            'duration_minutes' => $durationMinutes,
            'status'           => 'completed',
            'notes'            => $notes !== '' ? $notes : null,
        ]);
        $completedWorkoutId = (int) $pdo->lastInsertId();

        $insEx = $pdo->prepare('
            INSERT INTO workout_exercises (workout_id, exercise_id, sets_count, reps, weight_kg, rest_seconds, position)
            VALUES (:workout_id, :exercise_id, :sets_count, :reps, :weight_kg, :rest_seconds, :position)
        ');

        $position    = 1;
        $savedAnySet = false;

        foreach ($exercises as $ex) {
            $exerciseId = (int) ($ex['exercise_id'] ?? 0);
            $sets       = $ex['sets'] ?? [];
            if ($exerciseId <= 0 || !is_array($sets)) {
                continue;
            }

            // On garde toutes les séries où un nombre de répétitions (> 0) a été saisi
            $validSets = array_values(array_filter($sets, static fn($s) => ((int) ($s['reps'] ?? 0)) > 0));
            if (count($validSets) === 0) {
                continue;
            }

            $savedAnySet = true;
            $setsCount   = count($validSets);
            $maxWeight   = 0.0;
            $sumReps     = 0;

            foreach ($validSets as $s) {
                $w = max(0.0, (float) ($s['weight'] ?? 0));
                $r = max(1, (int) ($s['reps'] ?? 0));
                if ($w > $maxWeight) {
                    $maxWeight = $w;
                }
                $sumReps += $r;
            }

            $avgReps = (string) max(1, (int) round($sumReps / $setsCount));

            $insEx->execute([
                'workout_id'   => $completedWorkoutId,
                'exercise_id'  => $exerciseId,
                'sets_count'   => $setsCount,
                'reps'         => $avgReps,
                'weight_kg'    => $maxWeight,
                'rest_seconds' => (int) ($ex['rest_seconds'] ?? 90),
                'position'     => $position++,
            ]);
        }

        if (!$savedAnySet) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Entre au moins un nombre de répétitions sur une série avant de terminer.']);
            exit;
        }

        // Si la séance source était prescrite ('planned'), on la retire de la liste "à faire"
        if ($sourceWorkoutId > 0) {
            $checkSrc = $pdo->prepare('SELECT status FROM workouts WHERE id = :id AND user_id = :user_id');
            $checkSrc->execute(['id' => $sourceWorkoutId, 'user_id' => $userId]);
            $srcRow = $checkSrc->fetch();

            if ($srcRow && $srcRow['status'] === 'planned') {
                $delPlan = $pdo->prepare('DELETE FROM workouts WHERE id = :id AND user_id = :user_id');
                $delPlan->execute(['id' => $sourceWorkoutId, 'user_id' => $userId]);
            }
        }

        $pdo->commit();

        echo json_encode([
            'success'    => true,
            'workout_id' => $completedWorkoutId,
            'message'    => 'Séance enregistrée !',
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'enregistrement de la séance.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);