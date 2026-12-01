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

$userId = (int)$_SESSION['user_id'];

// 1. OBJECTIF HEBDOMADAIRE & COACH ACTIF
$stmtUser =$pdo->prepare('SELECT weekly_goal FROM users WHERE id = :id');
$stmtUser->execute(['id' =>$userId]);
$userRow    =$stmtUser->fetch();
$weeklyGoal = max(1, (int) ($userRow['weekly_goal'] ?? 5));

$stmtCoach =$pdo->prepare("
    SELECT u.username
    FROM coach_athletes ca
    INNER JOIN users u ON u.id = ca.coach_id
    WHERE ca.athlete_id = :athlete_id
      AND ca.status = 'active'
    LIMIT 1
");
$stmtCoach->execute(['athlete_id' => $userId]);$coachRow  = $stmtCoach->fetch();$coachName = $coachRow ? $coachRow['username'] : null;

// 2. SEMAINE EN COURS (LUNDI -> DIMANCHE)
$mondayObj = new DateTimeImmutable('monday this week');$sundayObj = $mondayObj->modify('+6 days');$todayIso  = (new DateTimeImmutable('today'))->format('Y-m-d');

$mondayIso =$mondayObj->format('Y-m-d');
$sundayIso =$sundayObj->format('Y-m-d');

// Statistiques de la semaine en cours (séances, volume, séries)
$stmtWeekStats =$pdo->prepare("
    SELECT 
        COUNT(DISTINCT w.id) AS week_sessions,
        COALESCE(SUM(we.sets_count), 0) AS week_sets,
        COALESCE(SUM(we.sets_count * CAST(we.reps AS UNSIGNED) * COALESCE(we.weight_kg, 0)), 0) AS week_volume
    FROM workouts w
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
      AND DATE(w.workout_date) BETWEEN :start_date AND :end_date
");
$stmtWeekStats->execute([
    'user_id'    => $userId,
    'start_date' => $mondayIso,
    'end_date'   => $sundayIso,
]);
$weekStats =$stmtWeekStats->fetch();

// Jours de la semaine avec au moins une séance effectuée
$stmtWeekDays =$pdo->prepare("
    SELECT DISTINCT DATE(workout_date) AS d
    FROM workouts
    WHERE user_id = :user_id
      AND status = 'completed'
      AND DATE(workout_date) BETWEEN :start_date AND :end_date
");
$stmtWeekDays->execute([
    'user_id'    => $userId,
    'start_date' => $mondayIso,
    'end_date'   => $sundayIso,
]);
$completedDates = array_column($stmtWeekDays->fetchAll(), 'd');

$shortDays = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];$weekCalendar = [];
for ($i = 0; $i < 7; $i++) {$dObj = $mondayObj->modify("+{$i} days");
    $iso  = $dObj->format('Y-m-d');$weekCalendar[] = [
        'day_label' => $shortDays[$i],
        'day_num'   => $dObj->format('j'),
        'is_today'  => ($iso ===$todayIso),
        'completed' => in_array($iso,$completedDates, true),
    ];
}

// 3. PROCHAINE SÉANCE PLANIFIÉE
$stmtPlanned =$pdo->prepare("
    SELECT 
        w.id,
        w.name,
        DATE(w.workout_date) AS workout_date,
        COUNT(we.id) AS exercises_count
    FROM workouts w
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    WHERE w.user_id = :user_id
      AND w.status = 'planned'
    GROUP BY w.id, w.name, w.workout_date
    ORDER BY DATE(w.workout_date) ASC, w.id ASC
    LIMIT 1
");
$stmtPlanned->execute(['user_id' =>$userId]);
$plannedWorkout =$stmtPlanned->fetch() ?: null;

// 4. DERNIÈRE SÉANCE RÉCENTE EFFECTUÉE
$stmtRecent =$pdo->prepare("
    SELECT 
        w.id,
        w.name,
        DATE(w.workout_date) AS workout_date,
        w.duration_minutes,
        COALESCE(SUM(we.sets_count), 0) AS total_sets,
        COALESCE(SUM(we.sets_count * CAST(we.reps AS UNSIGNED) * COALESCE(we.weight_kg, 0)), 0) AS total_volume
    FROM workouts w
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
    GROUP BY w.id, w.name, w.workout_date, w.duration_minutes
    ORDER BY DATE(w.workout_date) DESC, w.id DESC
    LIMIT 1
");
$stmtRecent->execute(['user_id' =>$userId]);
$recentWorkout =$stmtRecent->fetch() ?: null;

// 5. RECORDS PERSONNELS RÉCENTS (TOP 3)
$stmtPrs =$pdo->prepare("
    SELECT 
        e.name AS exercise_name,
        e.muscle_group,
        MAX(we.weight_kg) AS max_weight,
        MAX(DATE(w.workout_date)) AS best_date
    FROM workout_exercises we
    INNER JOIN workouts w ON w.id = we.workout_id
    INNER JOIN exercises e ON e.id = we.exercise_id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
      AND we.weight_kg IS NOT NULL
      AND we.weight_kg > 0
    GROUP BY e.id, e.name, e.muscle_group
    ORDER BY best_date DESC, max_weight DESC
    LIMIT 3
");
$stmtPrs->execute(['user_id' =>$userId]);
$recentRecords =$stmtPrs->fetchAll();

echo json_encode([
    'success'          => true,
    'coach_name'       => $coachName,
    'weekly_goal'      => $weeklyGoal,
    'weekly_completed' => (int) ($weekStats['week_sessions'] ?? 0), 'weekly_volume'    => (int) round((float) ($weekStats['week_volume'] ?? 0)),
    'weekly_sets'      => (int) ($weekStats['week_sets'] ?? 0), 'week_calendar'    =>$weekCalendar,
    'planned_workout'  => $plannedWorkout,
    'recent_workout'   => $recentWorkout,
    'recent_records'   => $recentRecords,
]);