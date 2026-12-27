<?php
/**
 * UniFind - header.php: đầu trang + thanh menu cho các trang sau đăng nhập.
 * Trang cần đặt trước: $user (người đăng nhập), $title, $styles, $active (home|post|mine|none).
 */
$active = $active ?? 'none';
$bodyClass = 'page-app ' . ($bodyClass ?? '');
$styles = array_merge(['app'], $styles ?? []);
$scripts = array_merge(['app'], $scripts ?? []);
require __DIR__ . '/header_plain.php';
$nav = ['home' => ['index.php', 'Trang chủ'], 'post' => ['post.php', 'Đăng tin'], 'mine' => ['my-items.php', 'Tin của tôi']];
?>
<header class="topbar">
    <div class="topbar__inner">
        <a class="brand" href="<?= e(url('user/index.php')) ?>" aria-label="UniFind - Trang chủ">
            <?= icon('cap', 'brand__icon') ?>
            <span class="brand__name">UniFind</span>
        </a>

        <nav class="nav" aria-label="Điều hướng chính">
            <?php foreach ($nav as $key => [$file, $label]): ?>
                <a class="nav__link<?= $active === $key ? ' is-active' : '' ?>" href="<?= e(url('user/' . $file)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="topbar__right">
            <details class="user-menu">
                <summary class="user-menu__btn" aria-label="Tài khoản của <?= e($user['full_name']) ?>">
                    <span class="avatar"><?= icon('user') ?></span>
                    <?= icon('chevron', 'user-menu__caret') ?>
                </summary>
                <div class="user-menu__panel">
                    <p class="user-menu__name"><?= e($user['full_name']) ?></p>
                    <?php if ($user['role'] !== 'admin'): ?><a href="<?= e(url('user/profile.php')) ?>">Hồ sơ cá nhân</a><?php endif; ?>
                    <?php if ($user['role'] === 'admin'): ?>
                        <a href="<?= e(url('admin/index.php')) ?>">Trang quản trị</a>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit">Đăng xuất</button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
