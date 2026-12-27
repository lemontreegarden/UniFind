<?php
/** UniFind - user/detail.php: chi tiết một tin (kèm cách liên hệ), báo cáo tin vi phạm. */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();
$id = (int) get_str('id', 10);

$post = q_one(
    'SELECT p.*, c.name AS category_name, l.name AS location_name, u.full_name AS owner_name
     FROM posts p JOIN categories c ON c.id = p.category_id JOIN locations l ON l.id = p.location_id JOIN users u ON u.id = p.user_id
     WHERE p.id = ?', [$id]
);
$isOwner = $post && (int) $post['user_id'] === (int) $user['id'];
$isAdmin = $user['role'] === 'admin';
// Tin bị ẩn chỉ chủ tin và quản trị xem được; tin không tồn tại cũng trả 404 giống nhau
if ($post === null || ($post['visibility'] !== 'visible' && !$isOwner && !$isAdmin)) {
    abort(404);
}

$hasPendingReport = (int) q_val("SELECT COUNT(*) FROM reports WHERE post_id = ? AND user_id = ? AND status = 'pending'", [$id, $user['id']]) > 0;
$errors = [];

if (is_post() && !$isOwner) {
    csrf_check();
    $action = post_str('action', 20);

    if ($action === 'report') {
        $reason = post_str('reason', 60);
        $detail = post_str('detail', 1000);
        if (!in_array($reason, ['Lừa đảo', 'Nội dung không phù hợp', 'Thông tin sai sự thật', 'Spam', 'Khác'], true)) {
            $errors['report'] = 'Vui lòng chọn lý do báo cáo.';
        } elseif (mb_strlen($detail) < 10) {
            $errors['report'] = 'Hãy mô tả chi tiết (ít nhất 10 ký tự).';
        } elseif ($hasPendingReport) {
            $errors['report'] = 'Bạn đã báo cáo tin này, quản trị viên đang xem xét.';
        } else {
            q('INSERT INTO reports (post_id, user_id, reason, detail, status, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$id, $user['id'], $reason, $detail, 'pending', date('Y-m-d H:i:s')]);
            flash('success', 'Cảm ơn bạn, báo cáo đã được gửi tới quản trị viên.');
            redirect('user/detail.php?id=' . $id);
        }
    }
}

$lost = $post['type'] === 'lost';

$title = $post['title'];
$styles = [];
require __DIR__ . '/../includes/header.php';
?>
<main class="wrap">
    <a class="back-link" href="<?= e(url('user/index.php')) ?>"><?= icon('back') ?>Quay lại danh sách</a>
    <?= render_flashes() ?>
    <?php if ($post['visibility'] !== 'visible'): ?>
        <div class="alert alert--warning" role="status"><?= icon('alert') ?><span>Tin này đang bị ẩn bởi quản trị viên, người khác không nhìn thấy.</span></div>
    <?php endif; ?>

    <div class="detail">
        <div class="detail__photo">
            <?php if ($post['image']): ?>
                <img src="<?= e(img_url($post['image'])) ?>" alt="<?= e($post['title']) ?>">
            <?php else: ?>
                <span class="item__ph"><?= icon('image') ?></span>
            <?php endif; ?>
        </div>

        <div class="detail__side">
            <div>
                <div class="detail__head">
                    <span class="pill <?= $lost ? 'pill--bad' : 'pill--ok' ?>"><?= $lost ? 'Cần tìm' : 'Tìm chủ' ?></span>
                    <?php if ($post['status'] === 'returned'): ?><span class="pill pill--mute">Đã hoàn tất</span>
                    <?php elseif ($post['status'] === 'closed'): ?><span class="pill pill--mute">Đã đóng</span><?php endif; ?>
                </div>
                <h1 class="detail__title"><?= e($post['title']) ?></h1>
                <div class="detail__meta">
                    <div><?= icon('list') ?>Danh mục: <strong><?= e($post['category_name']) ?></strong></div>
                    <div><?= icon('pin') ?><?= $lost ? 'Mất tại' : 'Nhặt tại' ?>: <strong><?= e($post['location_name']) ?></strong></div>
                    <div><?= icon('clock') ?><?= $lost ? 'Ngày mất' : 'Ngày nhặt' ?>: <strong><?= e(fmt_date($post['event_date'])) ?></strong> · đăng <?= e(time_ago($post['created_at'])) ?></div>
                    <div><?= icon('user') ?>Đăng bởi: <strong><?= e($post['owner_name']) ?></strong></div>
                </div>
                <p class="detail__desc"><?= e($post['description']) ?></p>
            </div>

            <?php if ($post['status'] === 'open'): ?>
                <div class="contact-box">
                    <strong><?= $isOwner ? 'Cách liên hệ bạn đã ghi:' : 'Liên hệ ' . e($post['owner_name']) . ':' ?></strong>
                    <span><?= icon('phone') ?> <?= ($post['contact'] ?? '') !== '' ? e($post['contact']) : 'Chưa có thông tin liên hệ' ?></span>
                </div>
            <?php endif; ?>

            <?php if (!$isOwner): ?>
                <details class="fold"<?= isset($errors['report']) ? ' open' : '' ?>>
                    <summary><?= icon('flag') ?>Báo cáo tin này</summary>
                    <form class="panel" method="post" action="detail.php?id=<?= $id ?>" novalidate>
                        <?= csrf_field() ?><input type="hidden" name="action" value="report">
                        <div class="group">
                            <label class="group__label" for="reason">Lý do</label>
                            <select class="select" id="reason" name="reason">
                                <option value="">-- Chọn lý do --</option>
                                <?php foreach (['Lừa đảo', 'Nội dung không phù hợp', 'Thông tin sai sự thật', 'Spam', 'Khác'] as $r): ?>
                                    <option<?= post_str('reason', 60) === $r ? ' selected' : '' ?>><?= e($r) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="group">
                            <label class="group__label" for="detail">Mô tả chi tiết</label>
                            <textarea class="textarea" id="detail" name="detail" maxlength="1000"><?= e(post_str('detail', 1000)) ?></textarea>
                            <?php if (isset($errors['report'])): ?><p class="field-error" role="alert"><?= e($errors['report']) ?></p><?php endif; ?>
                        </div>
                        <div class="form__actions"><button class="btn btn--danger-ghost" type="submit">Gửi báo cáo</button></div>
                    </form>
                </details>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>