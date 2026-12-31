<?php
declare(strict_types=1);
function post_string(string $key, int $max = 255): string {
    $value = trim((string)($_POST[$key] ?? ''));
    return mb_substr($value, 0, $max);
}
function master_page_start(string $title, string $active): void {
    global $pageTitle, $user;
    $pageTitle = $title;
    $user = current_user();
    require __DIR__ . '/header.php';
    require __DIR__ . '/sidebar.php';
    echo '<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><span class="lime-kicker">PENGELOLAAN DATA</span><h2 class="module-heading">' . e($title) . '</h2><p class="module-desc">Kelola informasi perpustakaan SMP Negeri 12 Way Khilau.</p></div></div>';
}
function master_page_end(): void { require __DIR__ . '/footer.php'; }
function post_only(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak diizinkan.'); } verify_csrf(); }
function flash_redirect(string $type, string $message, string $path): never { set_flash($type, $message); redirect($path); }
function valid_int(string $key, int $min = 0): int {
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < $min) throw new RuntimeException('Nilai angka tidak valid.');
    return $value;
}
