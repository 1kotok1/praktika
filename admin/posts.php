<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: /login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';
$db = getDB();

$action  = $_GET['action'] ?? 'list';
$editId  = (int)($_GET['id'] ?? 0);
$message = '';
$errors  = [];

// DELETE
if ($action === 'delete' && $editId) {
    $post = $db->prepare("SELECT image FROM posts WHERE id = ?");
    $post->execute([$editId]);
    $row = $post->fetch();
    if ($row && $row['image'] && file_exists(__DIR__ . '/../' . $row['image'])) {
        unlink(__DIR__ . '/../' . $row['image']);
    }
    $db->prepare("DELETE FROM comments WHERE post_id = ?")->execute([$editId]);
    $db->prepare("DELETE FROM likes WHERE post_id = ?")->execute([$editId]);
    $db->prepare("DELETE FROM posts WHERE id = ?")->execute([$editId]);
    $message = 'Пост удалён';
    $action = 'list';
}

// SAVE (add or edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['add', 'edit'])) {
    $title   = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if (!$title)   $errors[] = 'Введите заголовок';
    if (!$content) $errors[] = 'Введите текст';

    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $errors[] = 'Допустимые форматы: jpg, png, gif, webp';
        } else {
            $filename  = uniqid('img_') . '.' . $ext;
            $dest      = __DIR__ . '/../uploads/' . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $imagePath = 'uploads/' . $filename;
            } else {
                $errors[] = 'Ошибка загрузки файла';
            }
        }
    }

    if (!$errors) {
        if ($action === 'add') {
            $stmt = $db->prepare("INSERT INTO posts (user_id, title, content, image) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $title, $content, $imagePath]);
            $message = 'Пост добавлен';
        } else {
            if ($imagePath) {
                $old = $db->prepare("SELECT image FROM posts WHERE id = ?");
                $old->execute([$editId]);
                $oldRow = $old->fetch();
                if ($oldRow['image'] && file_exists(__DIR__ . '/../' . $oldRow['image'])) {
                    unlink(__DIR__ . '/../' . $oldRow['image']);
                }
                $db->prepare("UPDATE posts SET title=?, content=?, image=? WHERE id=?")->execute([$title, $content, $imagePath, $editId]);
            } else {
                $db->prepare("UPDATE posts SET title=?, content=? WHERE id=?")->execute([$title, $content, $editId]);
            }
            $message = 'Пост обновлён';
        }
        $action = 'list';
    }
}

// Fetch edit post
$editPost = null;
if ($action === 'edit' && $editId) {
    $ep = $db->prepare("SELECT * FROM posts WHERE id = ?");
    $ep->execute([$editId]);
    $editPost = $ep->fetch();
    if (!$editPost) $action = 'list';
}

// List posts
$posts = [];
if ($action === 'list') {
    $posts = $db->query("
        SELECT p.*, u.name AS author_name,
            (SELECT COUNT(*) FROM comments WHERE post_id = p.id) AS comment_count
        FROM posts p JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
    ")->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление постами</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<div class="admin-header">
    <span class="admin-title">&#9998; Админ-панель</span>
    <a href="/admin/">Главная</a>
    <a href="/admin/posts.php" style="color:white;font-weight:600;">Посты</a>
    <a href="/admin/comments.php">Комментарии</a>
    <a href="/">На сайт</a>
    <a href="/logout.php" style="margin-left:auto;color:#e74c3c;">Выйти</a>
</div>
<div class="admin-container">
    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php foreach ($errors as $e): ?>
        <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
    <?php endforeach; ?>

    <?php if ($action === 'list'): ?>
        <div class="page-header">
            <h1>Управление постами</h1>
            <a href="?action=add" class="btn btn-green">&#43; Добавить пост</a>
        </div>
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Заголовок</th>
                    <th>Автор</th>
                    <th>Дата</th>
                    <th>Комм.</th>
                    <th>Картинка</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($posts as $p): ?>
                <tr>
                    <td><?= $p['id'] ?></td>
                    <td><a href="/post.php?id=<?= $p['id'] ?>"><?= htmlspecialchars(mb_substr($p['title'], 0, 50)) ?></a></td>
                    <td><?= htmlspecialchars($p['author_name']) ?></td>
                    <td><?= date('d.m.Y', strtotime($p['created_at'])) ?></td>
                    <td><?= $p['comment_count'] ?></td>
                    <td><?= $p['image'] ? '<img src="/'.$p['image'].'" style="height:40px;border-radius:4px;">' : '—' ?></td>
                    <td>
                        <div class="td-actions">
                            <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-blue" style="font-size:0.8rem;padding:5px 10px;">Изменить</a>
                            <a href="?action=delete&id=<?= $p['id'] ?>" class="btn btn-red" style="font-size:0.8rem;padding:5px 10px;"
                               onclick="return confirm('Удалить этот пост?')">Удалить</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($posts)): ?>
                <tr><td colspan="7" style="text-align:center;color:#aaa;padding:30px;">Постов нет</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

    <?php else: ?>
        <div class="page-header">
            <h1><?= $action === 'add' ? 'Добавить пост' : 'Редактировать пост' ?></h1>
            <a href="?action=list" class="btn btn-gray">&#8592; К списку</a>
        </div>
        <div style="background:white;border-radius:12px;padding:30px;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Заголовок</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($editPost['title'] ?? $_POST['title'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Текст статьи</label>
                    <textarea name="content" rows="12" required><?= htmlspecialchars($editPost['content'] ?? $_POST['content'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Картинка <?= ($editPost && $editPost['image']) ? '(оставьте пустым, чтобы сохранить текущую)' : '' ?></label>
                    <?php if ($editPost && $editPost['image']): ?>
                        <div style="margin-bottom:10px;">
                            <img src="/<?= htmlspecialchars($editPost['image']) ?>" style="height:80px;border-radius:8px;">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="image" accept="image/*">
                </div>
                <button type="submit" class="btn btn-blue"><?= $action === 'add' ? 'Добавить' : 'Сохранить' ?></button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
