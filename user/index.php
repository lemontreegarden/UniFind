<?php
/** UniFind - user/index.php: trang chủ sau khi đăng nhập (có tìm kiếm và bộ lọc tin). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();

$f = [
    'q'        => get_str('q'),
    'type'     => get_str('type', 10),
    'category' => (int) get_str('category', 10),
    'location' => (int) get_str('location', 10),
    'days'     => (int) get_str('days', 4),
    'all'      => false,   // luôn chỉ hiện tin còn đăng
];
$page = max(1, (int) get_str('page', 6));
$per = (int) cfg('per_page', 12);

$where = ["p.visibility = 'visible'"];
$args = [];
if (!$f['all'])                                { $where[] = "p.status = 'open'"; }
if (in_array($f['type'], ['lost', 'found'], true)) { $where[] = 'p.type = ?';        $args[] = $f['type']; }
if ($f['category'] > 0)                        { $where[] = 'p.category_id = ?';     $args[] = $f['category']; }
if ($f['location'] > 0)                        { $where[] = 'p.location_id = ?';     $args[] = $f['location']; }
if ($f['days'] > 0)                            { $where[] = 'p.created_at >= ?';     $args[] = date('Y-m-d H:i:s', time() - $f['days'] * 86400); }
if ($f['q'] !== '') {
    // Tìm theo TÊN tin và TÊN danh mục, khớp ở ĐẦU TỪ (điện → "Điện thoại", "Tai nghe điện tử").
    // Không tìm trong mô tả/địa điểm. Mỗi từ khóa phải dài >= 2 ký tự; mọi từ khóa đều phải khớp.
    // Bỏ dấu do collation utf8mb4_unicode_ci (dien = điện); riêng d/đ được thử cả hai dạng.
    $tokens = array_filter(preg_split('/\s+/u', $f['q']), static fn ($t) => mb_strlen($t) >= 2);
    if (!$tokens) {
        $where[] = '1 = 0';
    }
    foreach (array_slice(array_values($tokens), 0, 5) as $t) {
        $forms = [$t];
        $first = mb_substr($t, 0, 1);
        $rest  = mb_substr($t, 1);
        if (mb_strtolower($first) === 'd') { $forms[] = 'đ' . $rest; }
        if (mb_strtolower($first) === 'đ') { $forms[] = 'd' . $rest; }
        $conds = [];
        foreach ($forms as $form) {
            $esc = addcslashes($form, '%_\\');
            foreach (['p.title', 'c.name'] as $col) {
                $conds[] = "$col LIKE ?";  $args[] = $esc . '%';
                $conds[] = "$col LIKE ?";  $args[] = '% ' . $esc . '%';
            }
        }
        $where[] = '(' . implode(' OR ', $conds) . ')';
    }
}
$w = implode(' AND ', $where);
$from = 'FROM posts p JOIN locations l ON l.id = p.location_id JOIN categories c ON c.id = p.category_id';

$total = (int) q_val("SELECT COUNT(*) $from WHERE $w", $args);
$off = ($page - 1) * $per;
$posts = q_all("SELECT p.*, l.name AS location_name $from WHERE $w ORDER BY p.created_at DESC, p.id DESC LIMIT $per OFFSET $off", $args);

$categories = q_all('SELECT id, name FROM categories ORDER BY id');
$locations = q_all('SELECT id, name FROM locations ORDER BY id');

$qsArr = array_filter(['q' => $f['q'], 'type' => $f['type'], 'category' => $f['category'] ?: '', 'location' => $f['location'] ?: '', 'days' => $f['days'] ?: '', 'all' => $f['all'] ? '1' : ''], static fn ($v) => $v !== '');
$qs = http_build_query($qsArr);
$filtering = (bool) array_diff_key($qsArr, ['all' => 1]);
$qsToggle = http_build_query($f['all'] ? array_diff_key($qsArr, ['all' => 1]) : $qsArr + ['all' => '1']);

$title = 'Trang chủ';
$styles = ['trang-chu'];
$active = 'home';
$bodyClass = 'page-home';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <div class="hero__inner">
        <h1 class="hero__title">Xin chào, <?= e($user['full_name']) ?>!</h1>
        <p class="hero__sub">Cùng UniFind tìm lại đồ thất lạc và những đồ vật quan trọng nhé!</p>

        <form class="search" method="get" action="<?= e(url('user/index.php')) ?>" role="search">
            <input class="search__q" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Tìm theo tên đồ vật hoặc danh mục..." maxlength="100" aria-label="Từ khóa">
            <select class="search__sel" name="type" aria-label="Loại tin">
                <option value="">Tất cả loại</option>
                <option value="lost"<?= $f['type'] === 'lost' ? ' selected' : '' ?>>Cần tìm</option>
                <option value="found"<?= $f['type'] === 'found' ? ' selected' : '' ?>>Tìm chủ</option>
            </select>
            <select class="search__sel" name="category" aria-label="Danh mục">
                <option value="">Mọi danh mục</option>
                <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['category'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
            <select class="search__sel" name="location" aria-label="Địa điểm">
                <option value="">Toàn trường</option>
                <?php foreach ($locations as $l): ?><option value="<?= (int) $l['id'] ?>"<?= $f['location'] === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
            </select>
            <select class="search__sel" name="days" aria-label="Thời gian">
                <option value="">Mọi lúc</option>
                <?php foreach ([1 => '24 giờ qua', 7 => '7 ngày qua', 30 => '30 ngày qua'] as $d => $lb): ?><option value="<?= $d ?>"<?= $f['days'] === $d ? ' selected' : '' ?>><?= e($lb) ?></option><?php endforeach; ?>
            </select>
            <button class="search__btn" type="submit" aria-label="Tìm kiếm"><?= icon('search') ?></button>
        </form>

        <img class="hero__art" src="<?= e(asset('img/hero-art.png')) ?>" alt="" width="238" height="278">
    </div>
</section>

<main class="container">
    <?= render_flashes() ?>

    <div class="section-head">
        <h2 class="section-head__title"><?= $filtering ? 'Kết quả tìm kiếm' : 'Tin gần đây' ?></h2>
        <span class="result-info">
            <strong><?= $total ?></strong> tin
            <?php if ($filtering): ?>· <a href="<?= e(url('user/index.php')) ?>">Xóa bộ lọc</a><?php endif; ?>
        </span>
    </div>

    <?php if (!$posts): ?>
        <div class="empty"><?= icon('search') ?><strong><?= $filtering ? 'Không tìm thấy tin phù hợp' : 'Chưa có tin nào' ?></strong><?= $filtering ? 'Thử bỏ bớt bộ lọc, hoặc ' : 'Hãy là người đầu tiên ' ?><a href="<?= e(url('user/post.php')) ?>">đăng tin mới</a>.</div>
    <?php else: ?>
        <ul class="cards">
            <?php foreach ($posts as $p) { echo post_card($p); } ?>
        </ul>
        <?= pagination($total, $page, $per, $qs) ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>