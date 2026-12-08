<?php
/**
 * views/auth/logout.php
 *
 * Keluar dari akun lalu kembali ke halaman login.
 */

require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../classes/Auth.php';

$auth = new Auth();
$auth->logout();

header('Location: ' . url('views/auth/login.php'));
exit;
