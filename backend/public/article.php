<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
$slug = is_string($_GET['slug'] ?? null) ? trim($_GET['slug']) : '';
$article = preg_match('/\A[a-z0-9-]{1,200}\z/', $slug) ? one("SELECT * FROM articles WHERE slug = ? AND status = 'published'", [$slug]) : null;
if (!$article) {
    abort_page(404, 'Không tìm thấy bài viết', 'Bài viết có thể đã bị ẩn hoặc đường dẫn không hợp lệ.');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $actor = require_user();
    $content = text_input('content');
    if (mb_strlen($content) < 3 || mb_strlen($content) > 2000) {
        $errors[] = 'Bình luận cần từ 3 đến 2.000 ký tự.';
    } else {
        run("INSERT INTO comments (user_id, target_type, target_id, rating, content, status) VALUES (?, 'article', ?, 5, ?, 'pending')", [(int) $actor['id'], (int) $article['id'], $content]);
        flash('success', 'Bình luận đã gửi và đang chờ quản trị viên duyệt.');
        redirect('article.php?slug=' . rawurlencode($slug) . '#comments');
    }
}
$comments = run("SELECT c.content, c.created_at, u.display_name FROM comments c JOIN users u ON u.id = c.user_id WHERE c.target_type = 'article' AND c.target_id = ? AND c.status = 'approved' ORDER BY c.id DESC LIMIT 30", [(int) $article['id']])->fetchAll();
page_header($article['meta_title'] ?: $article['title'], $user, 'store');
?>
<article class="store-panel"><p class="eyebrow accent"><a href="<?= e(url('news.php')) ?>">Tin tức</a> / <?= e(display_date($article['published_at'])) ?></p><h1><?= e($article['title']) ?></h1><p class="muted"><?= e($article['excerpt']) ?></p><img src="<?= e(store_image_url($article['image_path'])) ?>" width="960" height="540" alt="<?= e($article['title']) ?>"><div class="store-body store-body-spaced"><?= e($article['body']) ?></div><p class="small muted">Từ khóa: <?= e($article['keywords']) ?></p></article>
<section id="comments" class="store-panel store-section-spaced"><h2>Bình luận bài viết</h2><?php errors_block($errors); ?><?php if ($user): ?><form class="store-form" method="post" action="<?= e(url('article.php?slug=' . rawurlencode($slug) . '#comments')) ?>"><?= csrf_field() ?><label>Nội dung<textarea name="content" required minlength="3" maxlength="2000"></textarea></label><button class="button button-primary" type="submit">Gửi bình luận</button></form><?php else: ?><p><a href="<?= e(url('login.php')) ?>">Đăng nhập</a> để bình luận.</p><?php endif; ?><?php foreach ($comments as $comment): ?><article class="store-panel store-item-spaced"><strong><?= e($comment['display_name']) ?></strong><p class="small muted"><?= e(display_date($comment['created_at'], true)) ?></p><p class="store-body"><?= e($comment['content']) ?></p></article><?php endforeach; ?><?php if (!$comments): ?><p class="muted">Chưa có bình luận được duyệt.</p><?php endif; ?></section>
<?php page_footer(); ?>
