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

$data        = json_decode(file_get_contents('php://input'), true);
$coachId     = (int) $_SESSION['user_id'];
$coachName   = (string) ($_SESSION['username'] ?? 'Ton coach');
$athleteId   = (int) ($data['athlete_id'] ?? 0);
$name        = trim((string) ($data['name'] ?? ''));
$workoutDate = trim((string) ($data['workout_date'] ?? ''));
$notes       = trim((string) ($data['notes'] ?? ''));
$exercises   = $data['exercises'] ?? [];

if ($athleteId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Athlète invalide.']);
    exit;
}

if ($name === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Donne un nom à la séance prescrite.']);
    exit;
}

if (!is_array($exercises) || count($exercises) === 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ajoute au moins un exercice à la séance.']);
    exit;
}

// Vérifier que l'athlète est bien rattaché à ce coach
$checkLink = $pdo->prepare("SELECT id FROM coach_athletes WHERE coach_id = :cid AND athlete_id = :aid AND status = 'active'");
$checkLink->execute(['cid' => $coachId, 'aid' => $athleteId]);
if (!$checkLink->fetch()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Cet athlète n\'est pas rattaché à ton compte.']);
    exit;
}

// Si pas de date précise fournie, on planifie à aujourd'hui pour qu'elle apparaisse immédiatement dans "PROCHAINE SÉANCE" du dashboard
$dbDate = ($workoutDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $workoutDate))
    ? $workoutDate
    : date('Y-m-d');

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('
        INSERT INTO workouts (user_id, created_by, name, workout_date, status, notes)
        VALUES (:user_id, :created_by, :name, :workout_date, :status, :notes)
    ');
    $stmt->execute([
        'user_id'      => $athleteId,
        'created_by'   => $coachId,
        'name'         => $name,
        'workout_date' => $dbDate,
        'status'       => 'planned',
        'notes'        => $notes !== '' ? $notes : null,
    ]);

    $workoutId = (int) $pdo->lastInsertId();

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

    // Création de la notification pour l'athlète
    $notifStmt = $pdo->prepare('
        INSERT INTO notifications (user_id, title, message, workout_id)
        VALUES (:user_id, :title, :message, :workout_id)
    ');
    $notifStmt->execute([
        'user_id'    => $athleteId,
        'title'      => 'NOUVELLE SÉANCE PRESCRITE',
        'message'    => "Coach {$coachName} t'a prescrit la séance « {$name} ».",
        'workout_id' => $workoutId,
    ]);

    $pdo->commit();

    echo json_encode([
        'success'    => true,
        'workout_id' => $workoutId,
        'message'    => 'Séance prescrite et notification envoyée !',
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur lors de la prescription.']);
}