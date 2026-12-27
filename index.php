<?php
/** UniFind - index.php: trang đầu tiên của website. Đã đăng nhập -> trang chủ, chưa -> trang đăng nhập. */
declare(strict_types=1);
require __DIR__ . '/includes/init.php';

$me = current_user();
redirect($me ? ($me['role'] === 'admin' ? 'admin/index.php' : 'user/index.php') : 'auth/login.php');
