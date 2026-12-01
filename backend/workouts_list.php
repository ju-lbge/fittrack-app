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

// 1. Modèles de séances & séances prescrites par le coach (Mes séances)
$stmt = $pdo->prepare("
    SELECT 
        w.id,
        w.name,
        w.workout_date,
        w.created_by,
        u.username AS coach_name,
        COUNT(we.id) AS exercises_count,
        COALESCE(SUM(we.sets_count), 0) AS total_sets,
        GROUP_CONCAT(DISTINCT e.muscle_group SEPARATOR ' • ') AS muscles
    FROM workouts w
    LEFT JOIN users u ON u.id = w.created_by AND w.created_by <> w.user_id
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    LEFT JOIN exercises e ON e.id = we.exercise_id
    WHERE w.user_id = :user_id
      AND w.status IN ('template', 'planned')
    GROUP BY w.id, w.name, w.workout_date, w.created_by, u.username
    ORDER BY (w.created_by IS NOT NULL AND w.created_by <> w.user_id) DESC, w.created_at DESC
");
$stmt->execute(['user_id' => $userId]);
$templates = $stmt->fetchAll();

// 2. Historique des séances terminées
$stmt = $pdo->prepare("
    SELECT 
        w.id,
        w.name,
        w.workout_date,
        w.duration_minutes,
        COUNT(we.id) AS exercises_count,
        COALESCE(SUM(we.sets_count), 0) AS total_sets,
        COALESCE(SUM(we.sets_count * CAST(we.reps AS UNSIGNED) * COALESCE(we.weight_kg, 0)), 0) AS total_volume
    FROM workouts w
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
    GROUP BY w.id, w.name, w.workout_date, w.duration_minutes
    ORDER BY w.workout_date DESC, w.id DESC
");
$stmt->execute(['user_id' => $userId]);
$history = $stmt->fetchAll();

echo json_encode([
    'success'   => true,
    'templates' => $templates,
    'history'   => $history,
]);