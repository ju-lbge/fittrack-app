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

$userId     = (int) $_SESSION['user_id'];
$exerciseId = isset($_GET['exercise_id']) ? (int) $_GET['exercise_id'] : 0;

// ==========================================================================
// MODE DÉTAIL D'UN EXERCICE SPÉCIFIQUE (?exercise_id=...)
// ==========================================================================
if ($exerciseId > 0) {
    $stmtExInfo = $pdo->prepare('SELECT id, name, muscle_group, equipment FROM exercises WHERE id = :id');
    $stmtExInfo->execute(['id' => $exerciseId]);
    $exerciseInfo = $stmtExInfo->fetch();

    if (!$exerciseInfo) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Exercice introuvable.']);
        exit;
    }

    $stmtHistory = $pdo->prepare("
        SELECT 
            w.id AS workout_id,
            w.name AS workout_name,
            DATE(w.workout_date) AS session_date,
            we.sets_count,
            we.reps,
            COALESCE(we.weight_kg, 0) AS weight_kg
        FROM workout_exercises we
        INNER JOIN workouts w ON w.id = we.workout_id
        WHERE w.user_id = :user_id
          AND w.status = 'completed'
          AND we.exercise_id = :exercise_id
        ORDER BY DATE(w.workout_date) ASC, w.id ASC
    ");
    $stmtHistory->execute([
        'user_id'     => $userId,
        'exercise_id' => $exerciseId,
    ]);
    $sessions = $stmtHistory->fetchAll();

    $maxWeight   = 0.0;
    $maxReps     = 0;
    $totalSets   = 0;
    $totalVolume = 0.0;

    foreach ($sessions as &$s) {
        $w    = (float) $s['weight_kg'];
        $r    = (int) $s['reps'];
        $sets = (int) $s['sets_count'];

        $s['weight_kg']  = $w;
        $s['reps']       = $r;
        $s['sets_count'] = $sets;

        if ($w > $maxWeight) {
            $maxWeight = $w;
        }
        if ($r > $maxReps) {
            $maxReps = $r;
        }
        $totalSets   += $sets;
        $totalVolume += ($sets * $r * $w);
    }
    unset($s);

    echo json_encode([
        'success'  => true,
        'exercise' => $exerciseInfo,
        'summary'  => [
            'sessions_count' => count($sessions),
            'max_weight'     => $maxWeight,
            'max_reps'       => $maxReps,
            'total_sets'     => $totalSets,
            'total_volume'   => (int) round($totalVolume),
        ],
        'history'  => $sessions,
    ]);
    exit;
}

// ==========================================================================
// MODE GLOBAL : STATISTIQUES & LISTE DES EXERCICES EFFECTUÉS
// ==========================================================================

// 1. INDICATEURS GLOBAUX (TOUT TEMPS)
$stmtGlobal = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT w.id) AS total_sessions,
        COALESCE(SUM(w.duration_minutes), 0) AS total_minutes,
        COALESCE(SUM(we.sets_count), 0) AS total_sets,
        COALESCE(SUM(we.sets_count * CAST(we.reps AS UNSIGNED) * COALESCE(we.weight_kg, 0)), 0) AS total_volume
    FROM workouts w
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
");
$stmtGlobal->execute(['user_id' => $userId]);
$globalRow = $stmtGlobal->fetch();

// 2. NOMBRE DE SÉANCES FAITES PAR JOUR SUR LES 7 DERNIERS JOURS
$dayNamesFr = ['Dim', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'];
$dailyChart = [];

$stmtD = $pdo->prepare("
    SELECT COUNT(*) AS sessions
    FROM workouts w
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
      AND DATE(w.workout_date) = :target_date
");

for ($i = 6; $i >= 0; $i--) {
    $dayObj  = new DateTimeImmutable("today -{$i} days");
    $isoDate = $dayObj->format('Y-m-d');
    $dayIdx  = (int) $dayObj->format('w');

    $stmtD->execute([
        'user_id'     => $userId,
        'target_date' => $isoDate,
    ]);
    $rowD = $stmtD->fetch();

    $dailyChart[] = [
        'date'     => $isoDate,
        'label'    => $dayNamesFr[$dayIdx],
        'sublabel' => $dayObj->format('d/m'),
        'sessions' => (int) ($rowD['sessions'] ?? 0),
    ];
}

// 3. RÉPARTITION PAR GROUPE MUSCULAIRE (EN NOMBRE DE SÉRIES)
$stmtMuscles = $pdo->prepare("
    SELECT 
        e.muscle_group,
        COALESCE(SUM(we.sets_count), 0) AS sets_count
    FROM workout_exercises we
    INNER JOIN workouts w ON w.id = we.workout_id
    INNER JOIN exercises e ON e.id = we.exercise_id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
    GROUP BY e.muscle_group
    ORDER BY sets_count DESC
");
$stmtMuscles->execute(['user_id' => $userId]);
$muscleBreakdown = $stmtMuscles->fetchAll();

// 4. LISTE COMPLÈTE DE TOUS LES EXERCICES EFFECTUÉS
$stmtPerformed = $pdo->prepare("
    SELECT 
        e.id AS exercise_id,
        e.name AS exercise_name,
        e.muscle_group,
        COUNT(DISTINCT w.id) AS sessions_count,
        COALESCE(SUM(we.sets_count), 0) AS total_sets,
        MAX(COALESCE(we.weight_kg, 0)) AS max_weight,
        MAX(DATE(w.workout_date)) AS last_date
    FROM workout_exercises we
    INNER JOIN workouts w ON w.id = we.workout_id
    INNER JOIN exercises e ON e.id = we.exercise_id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
    GROUP BY e.id, e.name, e.muscle_group
    ORDER BY last_date DESC, e.name ASC
");
$stmtPerformed->execute(['user_id' => $userId]);
$performedExercises = $stmtPerformed->fetchAll();

echo json_encode([
    'success'             => true,
    'global'              => [
        'total_sessions' => (int) ($globalRow['total_sessions'] ?? 0),
        'total_minutes'  => (int) ($globalRow['total_minutes'] ?? 0),
        'total_sets'     => (int) ($globalRow['total_sets'] ?? 0),
        'total_volume'   => (int) round((float) ($globalRow['total_volume'] ?? 0)),
    ],
    'daily_chart'         => $dailyChart,
    'muscle_breakdown'    => $muscleBreakdown,
    'performed_exercises' => $performedExercises,
]);