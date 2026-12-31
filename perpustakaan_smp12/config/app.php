<?php
declare(strict_types=1);

define('APP_NAME', 'Perpustakaan SMP Negeri 12 Way Khilau');
define('BASE_URL', '/perpustakaan_smp12');
define('APP_ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_name('PERPUS_SMP12_SESSION');
    session_start();
}
