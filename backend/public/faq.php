<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
$user = current_user();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $category_id = positive_id($_POST['category_id'] ?? null);
    $question = text_input('question');
    $category = $category_id ? one('SELECT id FROM faq_categories WHERE id = ?', [$category_id]) : null;
    if (!$category || mb_strlen($question) < 8 || mb_strlen($question) > 255) {
        $errors[] = 'Chọn danh mục hợp lệ và nhập câu hỏi từ 8 đến 255 ký tự.';
    } else {
        run("INSERT INTO faqs (category_id, question, answer, status) VALUES (?, ?, '', 'draft')", [$category_id, $question]);
        flash('success', 'Câu hỏi đã được gửi đến quản trị viên.');
        redirect('faq.php#ask');
    }
}
$categories = run('SELECT * FROM faq_categories ORDER BY sort_order, name')->fetchAll();
$faqs = run("SELECT f.question, f.answer, c.name AS category FROM faqs f JOIN faq_categories c ON c.id = f.category_id WHERE f.status = 'published' ORDER BY c.sort_order, f.sort_order, f.id")->fetchAll();
page_header('Hỏi đáp', $user, 'store');
?>
<section class="page-heading"><p class="eyebrow accent">GEARBYTE / HỖ TRỢ</p><h1>Câu hỏi thường gặp</h1><p>Thông tin về đặt hàng, giao hàng và bảo hành.</p></section>
<div class="store-panel"><?php if (!$faqs): ?><p>Chưa có câu hỏi được đăng.</p><?php else: ?><?php foreach ($faqs as $faq): ?><details class="store-faq-item"><summary><strong><?= e($faq['question']) ?></strong><span class="small muted"> · <?= e($faq['category']) ?></span></summary><p class="store-body store-faq-answer"><?= e($faq['answer']) ?></p></details><?php endforeach; ?><?php endif; ?></div>
<section id="ask" class="store-panel store-section-spaced"><h2>Gửi câu hỏi cho chúng tôi</h2><?php errors_block($errors); ?><form class="store-form" method="post" action="<?= e(url('faq.php#ask')) ?>"><?= csrf_field() ?><label>Danh mục<select name="category_id" required><option value="">Chọn danh mục</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>"><?= e($category['name']) ?></option><?php endforeach; ?></select></label><label>Câu hỏi<textarea name="question" required minlength="8" maxlength="255"></textarea></label><button class="button button-primary" type="submit">Gửi câu hỏi</button></form></section>
<?php page_footer(); ?>
