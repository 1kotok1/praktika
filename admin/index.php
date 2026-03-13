<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';
$db = getDB();

$postsCount    = (int)$db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$commentsCount = (int)$db->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$usersCount    = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();

$pageTitle = 'Админ-панель';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<div class="admin-header">
    <span class="admin-title">&#9998; Админ-панель</span>
    <a href="/">&#8592; На сайт</a>
    <a href="/admin/posts.php">Посты</a>
    <a href="/admin/comments.php">Комментарии</a>
    <a href="/logout.php" style="margin-left:auto;color:#e74c3c;">Выйти</a>
</div>
<div class="admin-container">
    <div class="page-header">
        <h1>Панель управления</h1>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:30px;">
        <div style="background:white;border-radius:12px;padding:24px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
            <div style="font-size:2.5rem;color:#3498db;">&#128215;</div>
            <div style="font-size:2rem;font-weight:700;margin:8px 0;"><?= $postsCount ?></div>
            <div style="color:#888;">Постов</div>
        </div>
        <div style="background:white;border-radius:12px;padding:24px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
            <div style="font-size:2.5rem;color:#27ae60;">&#128172;</div>
            <div style="font-size:2rem;font-weight:700;margin:8px 0;"><?= $commentsCount ?></div>
            <div style="color:#888;">Комментариев</div>
        </div>
        <div style="background:white;border-radius:12px;padding:24px;text-align:center;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
            <div style="font-size:2.5rem;color:#e74c3c;">&#128100;</div>
            <div style="font-size:2rem;font-weight:700;margin:8px 0;"><?= $usersCount ?></div>
            <div style="color:#888;">Пользователей</div>
        </div>
    </div>

    <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <a href="/admin/posts.php" class="btn btn-blue">Управление постами</a>
        <a href="/admin/comments.php" class="btn btn-gray">Управление комментариями</a>
        <a href="/admin/posts.php?action=add" class="btn btn-green">&#43; Добавить пост</a>
    </div>
</div>
</body>
</html>
