<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Необходимо войти в аккаунт']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$type = $data['type'] ?? '';
$id   = (int)($data['id'] ?? 0);

if (!in_array($type, ['post', 'comment']) || !$id) {
    echo json_encode(['error' => 'Неверные данные']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

if ($type === 'post') {
    $check = $db->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
    $check->execute([$userId, $id]);
    $existing = $check->fetch();

    if ($existing) {
        $db->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?")->execute([$userId, $id]);
        $liked = false;
    } else {
        $db->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)")->execute([$userId, $id]);
        $liked = true;
    }

    $count = $db->prepare("SELECT COUNT(*) as c FROM likes WHERE post_id = ?");
    $count->execute([$id]);
    $total = $count->fetch()['c'];
} else {
    $check = $db->prepare("SELECT id FROM likes WHERE user_id = ? AND comment_id = ?");
    $check->execute([$userId, $id]);
    $existing = $check->fetch();

    if ($existing) {
        $db->prepare("DELETE FROM likes WHERE user_id = ? AND comment_id = ?")->execute([$userId, $id]);
        $liked = false;
    } else {
        $db->prepare("INSERT INTO likes (user_id, comment_id) VALUES (?, ?)")->execute([$userId, $id]);
        $liked = true;
    }

    $count = $db->prepare("SELECT COUNT(*) as c FROM likes WHERE comment_id = ?");
    $count->execute([$id]);
    $total = $count->fetch()['c'];
}

echo json_encode(['liked' => $liked, 'count' => $total]);
