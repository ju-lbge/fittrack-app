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

// MISE À JOUR DU PROFIL (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data     = json_decode(file_get_contents('php://input'), true);
    $username = trim((string) ($data['username'] ?? ''));
    $email    = trim((string) ($data['email'] ?? ''));

    if ($username === '' || mb_strlen($username) < 2) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Le nom d\'utilisateur doit contenir au moins 2 caractères.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
        exit;
    }

    // Vérifier que l'email ou le pseudo n'est pas déjà pris par un autre compte
    $stmtCheck = $pdo->prepare('
        SELECT id FROM users
        WHERE (email = :email OR username = :username)
          AND id != :id
        LIMIT 1
    ');
    $stmtCheck->execute([
        'email'    => $email,
        'username' => $username,
        'id'       => $userId,
    ]);
    if ($stmtCheck->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Ce pseudo ou cet e-mail est déjà utilisé.']);
        exit;
    }

    $stmtUpd = $pdo->prepare('
        UPDATE users
        SET username = :username, email = :email
        WHERE id = :id
    ');
    $stmtUpd->execute([
        'username' => $username,
        'email'    => $email,
        'id'       => $userId,
    ]);

    $_SESSION['username'] = $username;

    echo json_encode([
        'success' => true,
        'message' => 'Profil mis à jour avec succès.',
    ]);
    exit;
}

// CHARGEMENT DU PROFIL (GET)
$stmtUser = $pdo->prepare('
    SELECT id, username, email, role, coach_code, weekly_goal, created_at
    FROM users
    WHERE id = :id
');
$stmtUser->execute(['id' => $userId]);
$user = $stmtUser->fetch();

if (!$user) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable.']);
    exit;
}

// Coach actif si athlète
$stmtCoach = $pdo->prepare("
    SELECT u.username, u.email, u.coach_code
    FROM coach_athletes ca
    INNER JOIN users u ON u.id = ca.coach_id
    WHERE ca.athlete_id = :athlete_id
      AND ca.status = 'active'
    LIMIT 1
");
$stmtCoach->execute(['athlete_id' => $userId]);
$coach = $stmtCoach->fetch() ?: null;

// Résumé de l'activité
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT w.id) AS total_sessions,
        COALESCE(SUM(we.sets_count), 0) AS total_sets,
        COALESCE(SUM(we.sets_count * CAST(we.reps AS UNSIGNED) * COALESCE(we.weight_kg, 0)), 0) AS total_volume
    FROM workouts w
    LEFT JOIN workout_exercises we ON we.workout_id = w.id
    WHERE w.user_id = :user_id
      AND w.status = 'completed'
");
$stmtStats->execute(['user_id' => $userId]);
$stats = $stmtStats->fetch();

echo json_encode([
    'success' => true,
    'user'    => [
        'id'          => (int) $user['id'],
        'username'    => $user['username'],
        'email'       => $user['email'],
        'role'        => $user['role'],
        'coach_code'  => $user['coach_code'],
        'weekly_goal' => (int) ($user['weekly_goal'] ?? 5),
        'created_at'  => $user['created_at'],
    ],
    'coach'   => $coach,
    'stats'   => [
        'total_sessions' => (int) ($stats['total_sessions'] ?? 0),
        'total_sets'     => (int) ($stats['total_sets'] ?? 0),
        'total_volume'   => (int) round((float) ($stats['total_volume'] ?? 0)),
    ],
]);