<?php
declare(strict_types=1);

/**
 * views/auth/logout.php
 *
 * Mengakhiri session lalu kembali ke halaman masuk.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: ' . url('views/auth/login.php'));
exit;
