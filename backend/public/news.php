<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
$keyword = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$conditions = ["status = 'published'"];
$params = [];
if ($keyword !== '') {
    $like = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $conditions[] = "(title LIKE ? ESCAPE '!' OR excerpt LIKE ? ESCAPE '!' OR keywords LIKE ? ESCAPE '!')";
    $params = [$like, $like, $like];
}
$where = implode(' AND ', $conditions);
$total = (int) one('SELECT COUNT(*) AS total FROM articles WHERE ' . $where, $params)['total'];
$pages = max(1, (int) ceil($total / 8));
$page = min(safe_page_number($_GET['page'] ?? 1), $pages);
$query = db()->prepare('SELECT id, title, slug, excerpt, image_path, published_at FROM articles WHERE ' . $where . ' ORDER BY published_at DESC, id DESC LIMIT 8 OFFSET ?');
foreach ($params as $index => $value) {
    $query->bindValue($index + 1, $value, PDO::PARAM_STR);
}
$query->bindValue(count($params) + 1, ($page - 1) * 8, PDO::PARAM_INT);
$query->execute();
$articles = $query->fetchAll();
page_header('Tin tức', $user, 'store');
?>
<section class="page-heading"><p class="eyebrow accent">GEARBYTE / TIN TỨC</p><h1>Câu chuyện và gợi ý setup</h1><p>Tin tức, hướng dẫn và thông tin sản phẩm.</p></section>
<form class="store-toolbar" action="<?= e(url('news.php')) ?>" method="get" role="search"><label class="sr-only" for="news-query">Tìm bài viết</label><input id="news-query" type="search" name="q" maxlength="100" value="<?= e($keyword) ?>" placeholder="Tìm tiêu đề, từ khóa"><button class="button button-primary" type="submit">Tìm bài viết</button></form>
<?php if (!$articles): ?><div class="store-panel">Chưa có bài viết phù hợp.</div><?php else: ?><div class="store-grid"><?php foreach ($articles as $article): ?><article class="store-card"><a href="<?= e(url('article.php?slug=' . rawurlencode($article['slug']))) ?>"><img src="<?= e(store_image_url($article['image_path'])) ?>" width="480" height="300" alt="<?= e($article['title']) ?>" loading="lazy"></a><p class="eyebrow muted"><?= e(display_date($article['published_at'])) ?></p><h2><a href="<?= e(url('article.php?slug=' . rawurlencode($article['slug']))) ?>"><?= e($article['title']) ?></a></h2><p><?= e($article['excerpt']) ?></p><a class="button button-small" href="<?= e(url('article.php?slug=' . rawurlencode($article['slug']))) ?>">Đọc bài viết</a></article><?php endforeach; ?></div><?php endif; ?>
<?= pagination_links('news.php', $page, $pages, ['q' => $keyword]) ?>
<?php page_footer(); ?>
