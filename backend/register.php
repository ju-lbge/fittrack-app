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
$role     = ($data['role'] ?? 'athlete') === 'coach' ? 'coach' : 'athlete';

if ($username === '' || $email === '' || $password === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Veuillez remplir tous les champs.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Adresse e-mail invalide.']);
    exit;
}

if (strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 8 caractères.']);
    exit;
}

// Vérifier si l'adresse e-mail est déjà utilisée
$stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$stmtCheck->execute(['email' => $email]);
if ($stmtCheck->fetch()) {
    http_response_code(409);
    echo json_encode(['success' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.']);
    exit;
}

// Générer un code coach unique si le rôle est coach
$coachCode = null;
if ($role === 'coach') {
    do {
        $coachCode = 'FT-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $stmtCode  = $pdo->prepare('SELECT id FROM users WHERE coach_code = :code LIMIT 1');
        $stmtCode->execute(['code' => $coachCode]);
    } while ($stmtCode->fetch());
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmtInsert = $pdo->prepare('
    INSERT INTO users (username, email, password_hash, role, coach_code)
    VALUES (:username, :email, :password_hash, :role, :coach_code)
');
$stmtInsert->execute([
    'username'      => $username,
    'email'         => $email,
    'password_hash' => $passwordHash,
    'role'          => $role,
    'coach_code'    => $coachCode,
]);

$newUserId = (int) $pdo->lastInsertId();

$_SESSION['user_id']  = $newUserId;
$_SESSION['username'] = $username;
$_SESSION['role']     = $role;

echo json_encode([
    'success'  => true,
    'role'     => $role,
    'redirect' => 'dashboard.php',
]);