<?php
/** UniFind - admin/post.php: xem chi tiết một tin ngay trong trang quản trị (ẩn / hiện / xóa). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$admin = require_admin();
$id = (int) get_str('id', 10);

$post = q_one(
    'SELECT p.*, c.name AS category_name, l.name AS location_name, u.full_name, u.username
     FROM posts p JOIN categories c ON c.id = p.category_id JOIN locations l ON l.id = p.location_id JOIN users u ON u.id = p.user_id
     WHERE p.id = ?', [$id]
);
if ($post === null) {
    abort(404);
}

if (is_post()) {
    csrf_check();
    $action = post_str('action', 10);
    if ($action === 'delete') {
        delete_upload($post['image']);
        q('DELETE FROM reports WHERE post_id = ?', [$post['id']]);
        q('DELETE FROM posts WHERE id = ?', [$post['id']]);
        flash('success', 'Đã xóa tin.');
        redirect('admin/posts.php');
    }
    if (in_array($action, ['hide', 'show'], true)) {
        q('UPDATE posts SET visibility = ? WHERE id = ?', [$action === 'hide' ? 'hidden' : 'visible', $post['id']]);
        flash('success', $action === 'hide' ? 'Đã ẩn tin.' : 'Đã hiện lại tin.');
    }
    redirect('admin/post.php?id=' . $id);
}

$reports = q_all(
    'SELECT r.*, u.full_name FROM reports r JOIN users u ON u.id = r.user_id WHERE r.post_id = ? ORDER BY r.created_at DESC, r.id DESC',
    [$id]
);

$user = $admin;
$title = $post['title'];
$active = 'posts';
$lost = $post['type'] === 'lost';
require __DIR__ . '/../includes/admin_header.php';
?>
<a class="back-link" href="<?= e(url('admin/posts.php')) ?>"><?= icon('back') ?>Quay lại danh sách tin</a>

<div class="detail">
    <div class="detail__photo">
        <?php if ($post['image']): ?>
            <img src="<?= e(img_url($post['image'])) ?>" alt="<?= e($post['title']) ?>">
        <?php else: ?>
            <span class="item__ph"><?= icon('image') ?></span>
        <?php endif; ?>
    </div>
    <div class="detail__side">
        <div class="detail__head">
            <span class="pill <?= $lost ? 'pill--bad' : 'pill--ok' ?>"><?= $lost ? 'Cần tìm' : 'Tìm chủ' ?></span>
            <?= $post['visibility'] === 'hidden' ? '<span class="pill pill--warn">Đang ẩn</span>' : '<span class="pill pill--ok">Đang hiện</span>' ?>
            <?php if ($post['status'] !== 'open'): ?><span class="pill pill--mute"><?= $post['status'] === 'returned' ? 'Đã hoàn tất' : 'Đã đóng' ?></span><?php endif; ?>
        </div>
        <h1 class="detail__title"><?= e($post['title']) ?></h1>
        <div class="detail__meta">
            <div><?= icon('list') ?>Danh mục: <strong><?= e($post['category_name']) ?></strong></div>
            <div><?= icon('pin') ?><?= $lost ? 'Mất tại' : 'Nhặt tại' ?>: <strong><?= e($post['location_name']) ?></strong></div>
            <div><?= icon('clock') ?><?= $lost ? 'Ngày mất' : 'Ngày nhặt' ?>: <strong><?= e(fmt_date($post['event_date'])) ?></strong> · đăng <?= e(time_ago($post['created_at'])) ?></div>
            <div><?= icon('user') ?>Đăng bởi: <strong><?= e($post['full_name']) ?></strong> (@<?= e($post['username']) ?>)</div>
            <div><?= icon('phone') ?>Liên hệ: <strong><?= ($post['contact'] ?? '') !== '' ? e($post['contact']) : 'Chưa có' ?></strong></div>
        </div>
        <p class="detail__desc"><?= e($post['description']) ?></p>

        <div class="actions">
            <form class="inline-form" method="post" action="post.php?id=<?= $id ?>">
                <?= csrf_field() ?>
                <button class="btn btn--ghost" name="action" value="<?= $post['visibility'] === 'hidden' ? 'show' : 'hide' ?>" type="submit"><?= $post['visibility'] === 'hidden' ? 'Hiện lại tin' : 'Ẩn tin' ?></button>
            </form>
            <form class="inline-form" method="post" action="post.php?id=<?= $id ?>" data-confirm="Xóa hẳn tin này? Không thể khôi phục.">
                <?= csrf_field() ?>
                <button class="btn btn--danger-ghost" name="action" value="delete" type="submit"><?= icon('trash') ?>Xóa tin</button>
            </form>
        </div>

        <?php if ($reports): ?>
            <h2 class="panel__title">Báo cáo về tin này (<?= count($reports) ?>)</h2>
            <?php foreach ($reports as $r): ?>
                <div class="panel">
                    <strong><?= e($r['reason']) ?></strong> · <?= e($r['full_name']) ?> · <?= e(time_ago($r['created_at'])) ?>
                    <p><?= e($r['detail']) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
