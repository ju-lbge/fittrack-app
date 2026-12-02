<?php

declare(strict_types=1);

$host    = 'mysql-leborgnestudios.alwaysdata.net';
$dbname  = 'leborgnestudios_fittrack';
$user    = 'leborgnestudios';
$pass    = 'TON_MOT_DE_PASSE_ALWAYSDATA';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de connexion à la base de données.',
    ]);
    exit;
}