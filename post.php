<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: /');
    exit;
}

$db = getDB();
$stmt = $db->prepare("
    SELECT p.*, u.name AS author_name
    FROM posts p
    JOIN users u ON p.user_id = u.id
    WHERE p.id = ?
");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: /');
    exit;
}

$userId = $_SESSION['user_id'] ?? null;

// Likes
$liked = false;
if ($userId) {
    $ls = $db->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
    $ls->execute([$userId, $id]);
    $liked = (bool)$ls->fetch();
}
$lcs = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
$lcs->execute([$id]);
$likeCount = (int)$lcs->fetchColumn();

// Comments
$cStmt = $db->prepare("
    SELECT c.*, u.name AS author_name,
        (SELECT COUNT(*) FROM likes WHERE comment_id = c.id) AS like_count,
        (SELECT COUNT(*) FROM likes WHERE user_id = ? AND comment_id = c.id) AS user_liked
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.post_id = ?
    ORDER BY c.created_at DESC
");
$cStmt->execute([$userId ?? 0, $id]);
$comments = $cStmt->fetchAll();

$pageTitle = htmlspecialchars($post['title']) . ' — Блог';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
    <a href="/" class="back-link">&#8592; Назад к списку</a>

    <div class="post-full">
        <?php if ($post['image']): ?>
            <img class="post-full-img" src="<?= htmlspecialchars($post['image']) ?>" alt="">
        <?php endif; ?>
        <div class="post-full-body">
            <h1 class="post-full-title"><?= htmlspecialchars($post['title']) ?></h1>
            <div class="post-full-meta">
                <span>&#128100; <?= htmlspecialchars($post['author_name']) ?></span>
                <span>&#128197; <?= date('d.m.Y H:i', strtotime($post['created_at'])) ?></span>
            </div>
            <div class="post-full-content"><?= htmlspecialchars($post['content']) ?></div>

            <div style="margin-top: 24px;">
                <button class="like-btn <?= $liked ? 'liked' : '' ?>"
                        onclick="toggleLike('post', <?= $id ?>, this)">
                    <span class="heart">&#10084;</span>
                    <span class="like-count"><?= $likeCount ?></span>
                    &nbsp;Нравится
                </button>
            </div>
        </div>
    </div>

    <!-- Comments -->
    <div class="comments-section">
        <h3>Комментарии <span id="comment-count"><?= count($comments) ?></span></h3>
        <div id="comments-list">
            <?php if (empty($comments)): ?>
                <div id="no-comments" style="color:#aaa;padding:20px 0;">
                    Комментариев пока нет. Будьте первым!
                </div>
            <?php else: ?>
                <?php foreach ($comments as $c): ?>
                <div class="comment-item">
                    <div class="comment-header">
                        <span class="comment-author"><?= htmlspecialchars($c['author_name']) ?></span>
                        <span class="comment-date"><?= date('d.m.Y H:i', strtotime($c['created_at'])) ?></span>
                    </div>
                    <div class="comment-text"><?= htmlspecialchars($c['content']) ?></div>
                    <div class="comment-actions">
                        <button class="like-btn <?= $c['user_liked'] ? 'liked' : '' ?>"
                                onclick="toggleLike('comment', <?= $c['id'] ?>, this)">
                            <span class="heart">&#10084;</span>
                            <span class="like-count"><?= $c['like_count'] ?></span>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Comment Form -->
    <?php if ($userId): ?>
    <div class="comment-form">
        <h3>Оставить комментарий</h3>
        <form onsubmit="event.preventDefault(); submitComment(<?= $id ?>, this);">
            <textarea name="content" placeholder="Напишите ваш комментарий..." required></textarea>
            <button type="submit" class="btn btn-blue">Отправить</button>
        </form>
    </div>
    <?php else: ?>
    <div class="alert alert-info">
        Чтобы оставить комментарий, <a href="/login.php"><strong>войдите</strong></a> или
        <a href="/register.php"><strong>зарегистрируйтесь</strong></a>.
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
