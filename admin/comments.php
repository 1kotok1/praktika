<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';
$db = getDB();

$message = '';

if (isset($_GET['delete']) && (int)$_GET['delete']) {
    $cid = (int)$_GET['delete'];
    $db->prepare("DELETE FROM likes WHERE comment_id = ?")->execute([$cid]);
    $db->prepare("DELETE FROM comments WHERE id = ?")->execute([$cid]);
    $message = 'Комментарий удалён';
}

$comments = $db->query("
    SELECT c.*, u.name AS author_name, p.title AS post_title, p.id AS post_id
    FROM comments c
    JOIN users u ON c.user_id = u.id
    JOIN posts p ON c.post_id = p.id
    ORDER BY c.created_at DESC
    LIMIT 100
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление комментариями</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<div class="admin-header">
    <span class="admin-title">&#9998; Админ-панель</span>
    <a href="/admin/">Главная</a>
    <a href="/admin/posts.php">Посты</a>
    <a href="/admin/comments.php" style="color:white;font-weight:600;">Комментарии</a>
    <a href="/">На сайт</a>
    <a href="/logout.php" style="margin-left:auto;color:#e74c3c;">Выйти</a>
</div>
<div class="admin-container">
    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <div class="page-header">
        <h1>Комментарии</h1>
    </div>
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Автор</th>
                <th>Пост</th>
                <th>Комментарий</th>
                <th>Дата</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($comments as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td><?= htmlspecialchars($c['author_name']) ?></td>
                <td><a href="/post.php?id=<?= $c['post_id'] ?>"><?= htmlspecialchars(mb_substr($c['post_title'], 0, 40)) ?></a></td>
                <td><?= htmlspecialchars(mb_substr($c['content'], 0, 100)) ?></td>
                <td><?= date('d.m.Y H:i', strtotime($c['created_at'])) ?></td>
                <td>
                    <a href="?delete=<?= $c['id'] ?>" class="btn btn-red" style="font-size:0.8rem;padding:5px 10px;"
                       onclick="return confirm('Удалить комментарий?')">Удалить</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($comments)): ?>
            <tr><td colspan="6" style="text-align:center;color:#aaa;padding:30px;">Комментариев нет</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
</body>
</html>
