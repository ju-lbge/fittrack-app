<?php

declare(strict_types=1);

require __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
    exit;
}

$data     = json_decode(file_get_contents('php://input'), true);
$username = trim((string) ($data['username'] ?? ''));
$email    = trim((string) ($data['email'] ?? ''));
$password = (string) ($data['password'] ?? '');
$role     = (string) ($data['role'] ?? 'athlete');

if (!in_array($role, ['athlete', 'coach'], true)) {
    $role = 'athlete';
}

if ($username === '' || $email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
    exit;
}

if (mb_strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 6 caractères.']);
    exit;
}

// Vérifier si l'email existe déjà
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
$stmt->execute(['email' => $email]);
if ($stmt->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']);
    exit;
}

$coachCode = null;
if ($role === 'coach') {
    do {
        $coachCode = 'FIT-' . random_int(1000, 9999);
        $checkCode = $pdo->prepare('SELECT id FROM users WHERE coach_code = :code');
        $checkCode->execute(['code' => $coachCode]);
    } while ($checkCode->fetch());
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$ins = $pdo->prepare('
    INSERT INTO users (username, email, password_hash, role, coach_code)
    VALUES (:username, :email, :password_hash, :role, :coach_code)
');
$ins->execute([
    'username'      => $username,
    'email'         => $email,
    'password_hash' => $passwordHash,
    'role'          => $role,
    'coach_code'    => $coachCode,
]);

$userId = (int) $pdo->lastInsertId();

$_SESSION['user_id']    = $userId;
$_SESSION['username']   = $username;
$_SESSION['role']       = $role;
$_SESSION['coach_code'] = $coachCode;

$redirect = ($role === 'coach') ? 'coach_dashboard.php' : 'dashboard.php';

echo json_encode([
    'success'  => true,
    'role'     => $role,
    'redirect' => $redirect,
    'message'  => 'Inscription réussie !',
]);