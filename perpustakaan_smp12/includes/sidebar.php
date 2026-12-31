<?php
$role = $user['role'] ?? '';
?>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url($role === 'admin' ? 'admin/dashboard.php' : ($role === 'guru' ? 'guru/dashboard.php' : 'index.php')) ?>">
      <span class="brand-mark"><i class="bi bi-book-half"></i></span>
      <span><strong>PERPUSTAKAAN</strong><small>SMP NEGERI 12</small></span>
    </a>
    <div class="sidebar-label">MENU UTAMA</div>
    <?php if ($role === 'admin'): ?>
      <a class="side-link" href="<?= url('admin/dashboard.php') ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
      <a class="side-link" href="<?= url('index.php') ?>"><i class="bi bi-journal-bookmark"></i> Katalog Publik</a>
      <div class="sidebar-label">PENGELOLAAN</div>
      <a class="side-link" href="<?= url('admin/buku/index.php') ?>"><i class="bi bi-book"></i> Data Buku</a>
      <a class="side-link" href="<?= url('admin/kategori/index.php') ?>"><i class="bi bi-tags"></i> Data Kategori</a>
      <a class="side-link" href="<?= url('admin/rak/index.php') ?>"><i class="bi bi-bookshelf"></i> Data Rak</a>
      <a class="side-link" href="<?= url('admin/peminjam/index.php') ?>"><i class="bi bi-people"></i> Data Peminjam</a>
      <a class="side-link" href="<?= url('admin/peminjaman/index.php') ?>"><i class="bi bi-arrow-left-right"></i> Peminjaman</a>
      <a class="side-link" href="<?= url('admin/pengembalian/index.php') ?>"><i class="bi bi-arrow-return-left"></i> Pengembalian</a>
      <a class="side-link" href="<?= url('admin/penemuan/index.php') ?>"><i class="bi bi-search-heart"></i> Buku Hilang Ditemukan</a>
      <div class="sidebar-label">PEMANTAUAN</div>
      <a class="side-link" href="<?= url('admin/stok/index.php') ?>"><i class="bi bi-box-seam"></i> Monitoring Stok</a>
      <a class="side-link" href="<?= url('admin/monitoring/index.php') ?>"><i class="bi bi-calendar2-check"></i> Keterlambatan</a>
      <a class="side-link" href="<?= url('admin/laporan/index.php') ?>"><i class="bi bi-file-earmark-bar-graph"></i> Statistik & Laporan</a>
    <?php else: ?>
      <a class="side-link" href="<?= url('guru/dashboard.php') ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
      <a class="side-link" href="<?= url('index.php') ?>"><i class="bi bi-search"></i> Katalog Buku</a>
      <a class="side-link" href="<?= url('guru/riwayat.php') ?>"><i class="bi bi-clock-history"></i> Riwayat Peminjaman</a>
    <?php endif; ?>
    <div class="sidebar-bottom">
      <div class="user-mini">
        <div class="avatar"><?= e(strtoupper(substr($user['nama_user'] ?? 'U', 0, 1))) ?></div>
        <div class="user-mini-text"><strong><?= e($user['nama_user'] ?? '') ?></strong><small><?= e(ucfirst($role)) ?></small></div>
      </div>
      <a class="side-link logout-link" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-left"></i> Keluar</a>
    </div>
  </aside>
  <main class="main-content">
    <header class="topbar">
      <button class="btn btn-menu" id="menuToggle" type="button" aria-label="Buka menu"><i class="bi bi-list"></i></button>
      <div><span class="topbar-eyebrow">SISTEM INFORMASI PERPUSTAKAAN</span><h1><?= e($pageTitle) ?></h1></div>
      <div class="topbar-user"><span class="status-dot"></span><?= e($user['nama_user'] ?? '') ?></div>
    </header>
    <div class="content-wrap">
