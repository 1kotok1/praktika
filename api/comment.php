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
$postId  = (int)($data['post_id'] ?? 0);
$content = trim($data['content'] ?? '');

if (!$postId || !$content) {
    echo json_encode(['error' => 'Неверные данные']);
    exit;
}

$db = getDB();
$post = $db->prepare("SELECT id FROM posts WHERE id = ?");
$post->execute([$postId]);
if (!$post->fetch()) {
    echo json_encode(['error' => 'Пост не найден']);
    exit;
}

$stmt = $db->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
$stmt->execute([$postId, $_SESSION['user_id'], $content]);
$commentId = $db->lastInsertId();

echo json_encode([
    'id'      => $commentId,
    'content' => $content,
    'author'  => $_SESSION['user_name'] ?? 'Пользователь',
]);
