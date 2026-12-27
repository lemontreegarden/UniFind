<?php
/** UniFind - user/my-items.php: Tin của tôi (tin đã đăng: đang đăng / đã xong). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();
$uid = (int) $user['id'];

$tabs = ['dang-dang' => 'Đang đăng', 'da-xong' => 'Đã xong'];
$tab = get_str('tab', 12);
// Liên kết cũ (dang-mo, da-tra, da-dong, nhan, gui, yeu-cau) vẫn dùng được
$legacy = ['dang-mo' => 'dang-dang', 'da-tra' => 'da-xong', 'da-dong' => 'da-xong'];
if (isset($legacy[$tab])) { $tab = $legacy[$tab]; }
if (!isset($tabs[$tab])) { $tab = 'dang-dang'; }
$qsTab = 'tab=' . $tab;

// ---------- Xử lý thao tác (POST) ----------
if (is_post()) {
    csrf_check();
    $action = post_str('action', 20);
    $back = 'user/my-items.php?' . $qsTab;

    if (in_array($action, ['returned', 'closed', 'delete', 'extend'], true)) {
        $post = q_one('SELECT id, image FROM posts WHERE id = ? AND user_id = ?', [(int) post_str('post_id', 10), $uid]);
        if ($post === null) {
            abort(404);
        }
        if ($action === 'delete') {
            delete_upload($post['image']);
            q('DELETE FROM reports WHERE post_id = ?', [$post['id']]);
            q('DELETE FROM posts WHERE id = ?', [$post['id']]);
            flash('success', 'Đã xóa tin.');
        } elseif ($action === 'extend') {
            q("UPDATE posts SET created_at = ? WHERE id = ? AND status = 'open'", [date('Y-m-d H:i:s'), $post['id']]);
            flash('success', 'Đã gia hạn thêm ' . POST_LIFETIME_DAYS . ' ngày.');
        } else {
            q("UPDATE posts SET status = ? WHERE id = ? AND status = 'open'", [$action, $post['id']]);
            flash('success', $action === 'returned' ? 'Đã đánh dấu hoàn tất.' : 'Đã đóng tin.');
        }
    }
    redirect($back);
}

// ---------- Số liệu cho tab ----------
$counts = ['dang-dang' => (int) q_val("SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = 'open'", [$uid])];

$cond = $tab === 'dang-dang' ? "p.status = 'open'" : "p.status IN ('returned', 'closed')";
$rows = q_all(
    "SELECT p.*, l.name AS location_name
     FROM posts p JOIN locations l ON l.id = p.location_id
     WHERE p.user_id = ? AND $cond ORDER BY p.created_at DESC, p.id DESC",
    [$uid]
);

function thumb(?string $img): string
{
    return '<span class="row-card__img">' . ($img ? '<img src="' . e(img_url($img)) . '" alt="" loading="lazy">' : icon('image')) . '</span>';
}

$title = 'Tin của tôi';
$active = 'mine';
require __DIR__ . '/../includes/header.php';
?>
<main class="wrap">
    <h1 class="page-title">Tin của tôi</h1>
    <p class="page-sub">Quản lý các tin bạn đã đăng. Tin tự đóng sau <?= POST_LIFETIME_DAYS ?> ngày kể từ lúc đăng.</p>
    <?= render_flashes() ?>

    <nav class="tabs" aria-label="Bộ lọc">
        <?php foreach ($tabs as $k => $label): ?>
            <a class="<?= $tab === $k ? 'is-active' : '' ?>" href="?tab=<?= e($k) ?>"><?= e($label) ?><?php if (!empty($counts[$k])): ?><span class="count"><?= (int) $counts[$k] ?></span><?php endif; ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$rows): ?>
        <div class="empty"><?= icon('list') ?><strong>Chưa có mục nào</strong>
            <a href="<?= e(url('user/post.php')) ?>">Đăng tin mới</a>
        </div>
    <?php else: ?>
        <div class="rows">
            <?php foreach ($rows as $p): ?>
                <article class="row-card">
                    <?= thumb($p['image']) ?>
                    <div>
                        <a class="row-card__title" href="<?= e(url('user/detail.php?id=' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a>
                        <div class="row-card__meta">
                            <span class="pill <?= $p['type'] === 'lost' ? 'pill--bad' : 'pill--ok' ?>"><?= $p['type'] === 'lost' ? 'Cần tìm' : 'Tìm chủ' ?></span>
                            <span><?= e($p['location_name']) ?></span><span><?= e(time_ago($p['created_at'])) ?></span>
                            <?php if ($p['status'] !== 'open'): ?><span class="pill pill--mute"><?= $p['status'] === 'closed' ? 'Đã đóng tin' : ($p['type'] === 'lost' ? 'Đã tìm thấy' : 'Đã trả đồ') ?></span><?php endif; ?>
                            <?php if ($p['status'] === 'open'): $left = post_days_left($p); ?>
                                <span class="<?= $left <= 3 ? 'pill pill--warn' : '' ?>">Tự đóng sau <?= $left ?> ngày</span>
                            <?php endif; ?>
                            <?php if ($p['visibility'] !== 'visible'): ?><span class="pill pill--warn">Đang bị ẩn</span><?php endif; ?>
                        </div>
                    </div>
                    <div class="row-card__act">
                        <?php if ($p['status'] === 'open'): ?>
                            <form class="inline-form" method="post" action="?<?= e($qsTab) ?>">
                                <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                <?php if ($left <= 3): ?><button class="btn btn--outline btn--sm" name="action" value="extend" type="submit">Gia hạn <?= POST_LIFETIME_DAYS ?> ngày</button><?php endif; ?>
                                <button class="btn btn--ok btn--sm" name="action" value="returned" type="submit"><?= $p['type'] === 'lost' ? 'Đã tìm thấy' : 'Đã trả đồ' ?></button>
                                <button class="btn btn--ghost btn--sm" name="action" value="closed" type="submit">Đóng tin</button>
                            </form>
                        <?php endif; ?>
                        <form class="inline-form" method="post" action="?<?= e($qsTab) ?>" data-confirm="Xóa hẳn tin này? Không thể khôi phục.">
                            <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                            <button class="btn btn--danger-ghost btn--sm" name="action" value="delete" type="submit"><?= icon('trash') ?>Xóa</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>