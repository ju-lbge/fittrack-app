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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data   = json_decode(file_get_contents('php://input'), true);
    $action = (string) ($data['action'] ?? 'mark_all_read');

    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'delete') {
        $notifId = (int) ($data['notification_id'] ?? 0);
        if ($notifId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID notification invalide.']);
            exit;
        }

        $stmt = $pdo->prepare('DELETE FROM notifications WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id'      => $notifId,
            'user_id' => $userId,
        ]);

        echo json_encode(['success' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Action invalide.']);
    exit;
}

$stmt = $pdo->prepare('
    SELECT id, title, message, workout_id, is_read, created_at
    FROM notifications
    WHERE user_id = :user_id
    ORDER BY created_at DESC
    LIMIT 20
');
$stmt->execute(['user_id' => $userId]);
$notifications = $stmt->fetchAll();

$unreadCount = 0;
foreach ($notifications as $n) {
    if ((int) $n['is_read'] === 0) {
        $unreadCount++;
    }
}

echo json_encode([
    'success'       => true,
    'unread_count'  => $unreadCount,
    'notifications' => $notifications,
]);