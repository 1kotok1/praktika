<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isLoggedIn = isset($_SESSION['user_id']);
$isAdmin    = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
$userName   = $isLoggedIn ? htmlspecialchars($_SESSION['user_name'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Блог') ?></title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header>
    <div class="header-inner">
        <a href="/" class="logo">&#9998; Блог</a>
        <div class="burger" id="burger">
            <span></span><span></span><span></span>
        </div>
        <nav id="main-nav">
            <a href="/">Главная</a>
            <?php if ($isAdmin): ?>
                <a href="/admin/">Админ-панель</a>
            <?php endif; ?>
            <?php if ($isLoggedIn): ?>
                <span style="color:rgba(255,255,255,0.6);font-size:0.85rem;padding:6px 4px;">
                    👤 <?= $userName ?>
                </span>
                <a href="/logout.php">Выйти</a>
            <?php else: ?>
                <a href="/login.php">Войти</a>
                <a href="/register.php" class="btn-primary">Регистрация</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<script src="/js/main.js"></script>
