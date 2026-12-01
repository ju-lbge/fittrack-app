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
$coachName = (string) ($_SESSION['username'] ?? 'Ton coach');
$athleteId = (int) ($data['athlete_id'] ?? 0);

if ($athleteId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Athlète invalide.']);
    exit;
}

// Vérifie que l'athlète est bien rattaché à ce coach
$stmt = $pdo->prepare("
    SELECT id
    FROM coach_athletes
    WHERE coach_id = :coach_id
      AND athlete_id = :athlete_id
      AND status = 'active'
");
$stmt->execute([
    'coach_id'   => $coachId,
    'athlete_id' => $athleteId,
]);

if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Athlète introuvable dans tes suivis.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Passe la relation en inactive (conserve l'historique des séances déjà réalisées)
    $upd = $pdo->prepare("
        UPDATE coach_athletes
        SET status = 'inactive'
        WHERE coach_id = :coach_id
          AND athlete_id = :athlete_id
    ");
    $upd->execute([
        'coach_id'   => $coachId,
        'athlete_id' => $athleteId,
    ]);

    // Informe l'athlète via une notification
    $notif = $pdo->prepare('
        INSERT INTO notifications (user_id, title, message, workout_id)
        VALUES (:user_id, :title, :message, NULL)
    ');
    $notif->execute([
        'user_id' => $athleteId,
        'title'   => 'SUIVI COACHING TERMINÉ',
        'message' => "Coach {$coachName} a mis fin à ton suivi.",
    ]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Athlète retiré de tes suivis.',
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur lors du retrait.']);
}