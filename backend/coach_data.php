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

$coachId = (int) $_SESSION['user_id'];

// Récupération du code coach
$stmtCoach = $pdo->prepare('SELECT coach_code FROM users WHERE id = :id');
$stmtCoach->execute(['id' => $coachId]);
$coachRow = $stmtCoach->fetch();

$monday = (new DateTimeImmutable('monday this week'))->format('Y-m-d');
$sunday = (new DateTimeImmutable('sunday this week'))->format('Y-m-d');

$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.username,
        u.email,
        u.weekly_goal,
        (
            SELECT COUNT(*)
            FROM workouts w
            WHERE w.user_id = u.id
              AND w.status = 'completed'
              AND w.workout_date BETWEEN :monday AND :sunday
        ) AS completed_week
    FROM coach_athletes ca
    INNER JOIN users u ON u.id = ca.athlete_id
    WHERE ca.coach_id = :coach_id
      AND ca.status = 'active'
    ORDER BY u.username ASC
");
$stmt->execute([
    'coach_id' => $coachId,
    'monday'   => $monday,
    'sunday'   => $sunday,
]);
$athletes = $stmt->fetchAll();

// Pour chaque athlète, on récupère les séances actuellement assignées par ce coach
$stmtAssigned = $pdo->prepare("
    SELECT 
        w.id,
        w.name,
        w.workout_date,
        COUNT(we.id) AS exercises_count
    FROM workouts w
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    WHERE w.user_id = :athlete_id
      AND w.created_by = :coach_id
      AND w.status IN ('planned', 'template')
    GROUP BY w.id, w.name, w.workout_date
    ORDER BY w.workout_date ASC, w.id DESC
");

foreach ($athletes as &$athlete) {
    $stmtAssigned->execute([
        'athlete_id' => (int) $athlete['id'],
        'coach_id'   => $coachId,
    ]);
    $assignedList = $stmtAssigned->fetchAll();
    $athlete['assigned_list']     = $assignedList;
    $athlete['assigned_workouts'] = count($assignedList);
}
unset($athlete);

echo json_encode([
    'success'    => true,
    'coach_code' => $coachRow['coach_code'] ?? '',
    'athletes'   => $athletes,
]);