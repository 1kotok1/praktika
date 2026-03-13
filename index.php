<?php
require_once __DIR__ . '/config/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$db = getDB();

$perPage = 5;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$total = (int)$db->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$pages = (int)ceil($total / $perPage);

$stmt = $db->prepare("
    SELECT p.*, u.name AS author_name
    FROM posts p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$posts = $stmt->fetchAll();

$userId = $_SESSION['user_id'] ?? null;
$likedPosts = [];
if ($userId) {
    $ls = $db->prepare("SELECT post_id FROM likes WHERE user_id = ? AND post_id IS NOT NULL");
    $ls->execute([$userId]);
    $likedPosts = array_column($ls->fetchAll(), 'post_id');
}

$pageTitle = 'Главная — Блог';
require_once __DIR__ . '/includes/header.php';
?>
<div class="container">
    <?php if (empty($posts)): ?>
        <div class="empty-state">
            <div class="icon">&#128215;</div>
            <p>Статей пока нет. Загляните позже!</p>
        </div>
    <?php else: ?>
        <div class="posts-grid">
            <?php foreach ($posts as $post):
                $postId   = $post['id'];
                $excerpt  = mb_substr(strip_tags($post['content']), 0, 200);
                if (mb_strlen(strip_tags($post['content'])) > 200) $excerpt .= '…';
                $liked    = in_array($postId, $likedPosts);
                $likeCount = (int)$db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?")->execute([$postId]) ?: 0;
                $lcs = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
                $lcs->execute([$postId]);
                $likeCount = (int)$lcs->fetchColumn();
                $ccs = $db->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ?");
                $ccs->execute([$postId]);
                $commentCount = (int)$ccs->fetchColumn();
            ?>
            <div class="post-card">
                <?php if ($post['image']): ?>
                    <img class="post-card-img" src="<?= htmlspecialchars($post['image']) ?>" alt="">
                <?php endif; ?>
                <div class="post-card-body">
                    <h2 class="post-card-title">
                        <a href="/post.php?id=<?= $postId ?>"><?= htmlspecialchars($post['title']) ?></a>
                    </h2>
                    <div class="post-card-meta">
                        <span>&#128100; <?= htmlspecialchars($post['author_name']) ?></span>
                        <span>&#128197; <?= date('d.m.Y', strtotime($post['created_at'])) ?></span>
                        <span>&#128172; <?= $commentCount ?></span>
                    </div>
                    <p class="post-card-excerpt"><?= htmlspecialchars($excerpt) ?></p>
                    <div class="post-card-footer">
                        <a href="/post.php?id=<?= $postId ?>" class="btn btn-blue">Читать далее</a>
                        <button class="like-btn <?= $liked ? 'liked' : '' ?>"
                                onclick="toggleLike('post', <?= $postId ?>, this)">
                            <span class="heart">&#10084;</span>
                            <span class="like-count"><?= $likeCount ?></span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>">&laquo; Предыдущая</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <?php if ($i === $page): ?>
                    <span class="active"><?= $i ?></span>
                <?php else: ?>
                    <a href="?page=<?= $i ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $pages): ?>
                <a href="?page=<?= $page + 1 ?>">Следующая &raquo;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
