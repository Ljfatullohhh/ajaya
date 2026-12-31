<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('guru');
$pageTitle = 'Dashboard Guru';
$user = current_user();
$idPeminjam = (int)($user['id_peminjam'] ?? 0);

$summary = ['riwayat' => 0, 'aktif' => 0, 'terlambat' => 0, 'eksemplar' => 0];
$recentLoans = [];
if ($idPeminjam > 0) {
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT p.id_peminjaman) AS riwayat,
        COUNT(DISTINCT CASE WHEN x.sisa > 0 THEN p.id_peminjaman END) AS aktif,
        COUNT(DISTINCT CASE WHEN x.sisa > 0 AND p.tanggal_jatuh_tempo < CURDATE() THEN p.id_peminjaman END) AS terlambat,
        COALESCE(SUM(CASE WHEN x.sisa > 0 THEN x.sisa ELSE 0 END),0) AS eksemplar
        FROM peminjaman p
        LEFT JOIN (SELECT id_peminjaman, SUM(jumlah-jumlah_dikembalikan) AS sisa FROM detail_peminjaman GROUP BY id_peminjaman) x ON x.id_peminjaman=p.id_peminjaman
        WHERE p.id_peminjam=:id");
    $stmt->execute(['id' => $idPeminjam]);
    $summary = array_map('intval', $stmt->fetch() ?: $summary);

    $stmt = $pdo->prepare("SELECT p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo,
        COALESCE(SUM(dp.jumlah),0) AS total_buku,
        COALESCE(SUM(dp.jumlah-dp.jumlah_dikembalikan),0) AS belum_kembali,
        GROUP_CONCAT(b.judul ORDER BY b.judul SEPARATOR ', ') AS daftar_buku
        FROM peminjaman p
        LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman
        LEFT JOIN buku b ON b.id_buku=dp.id_buku
        WHERE p.id_peminjam=:id
        GROUP BY p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo
        ORDER BY p.created_at DESC, p.id_peminjaman DESC LIMIT 6");
    $stmt->execute(['id' => $idPeminjam]);
    $recentLoans = $stmt->fetchAll();
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<div class="welcome-panel"><div><span class="lime-kicker">AREA ANGGOTA GURU</span><h2>Halo, <?= e($user['nama_user']) ?> 👋</h2><p>Pantau peminjaman dan temukan koleksi perpustakaan sekolah.</p></div><span class="welcome-art"><i class="bi bi-person-workspace"></i></span></div>
<div class="section-heading mt-4"><div><span class="lime-kicker">RINGKASAN AKUN</span><h2>Aktivitas peminjaman Anda</h2></div><span class="date-chip"><i class="bi bi-calendar3"></i> <?= date('d/m/Y') ?></span></div>
<div class="row g-3">
  <?php $cards = [
    ['Riwayat Peminjaman', $summary['riwayat'], 'bi-clock-history', 'Total transaksi tercatat'],
    ['Peminjaman Aktif', $summary['aktif'], 'bi-journal-arrow-up', 'Transaksi belum selesai'],
    ['Buku Dipinjam', $summary['eksemplar'], 'bi-book-half', 'Eksemplar belum kembali'],
    ['Terlambat', $summary['terlambat'], 'bi-exclamation-circle', 'Transaksi melewati jatuh tempo'],
  ]; foreach ($cards as $card): ?>
  <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi <?= e($card[2]) ?>"></i></span><span class="stat-label"><?= e($card[0]) ?></span><strong><?= number_format($card[1], 0, ',', '.') ?></strong><small><?= e($card[3]) ?></small></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-3 mt-1">
  <div class="col-12 col-xl-7"><div class="panel-card h-100"><div class="panel-title"><div><span class="lime-kicker">RIWAYAT</span><h3>Peminjaman terbaru</h3></div><span class="table-count"><?= count($recentLoans) ?> data</span></div>
    <?php if (!$idPeminjam): ?><div class="empty-state"><i class="bi bi-person-exclamation"></i><p>Akun guru belum terhubung dengan data peminjam. Hubungi admin perpustakaan.</p></div>
    <?php elseif (!$recentLoans): ?><div class="empty-state"><i class="bi bi-journal-x"></i><p>Belum ada riwayat peminjaman.</p></div>
    <?php else: ?><div class="table-responsive dashboard-table-wrap"><table class="table dashboard-table align-middle"><thead><tr><th>Tanggal</th><th>Daftar buku</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recentLoans as $loan): $late = (int)$loan['belum_kembali'] > 0 && $loan['tanggal_jatuh_tempo'] < date('Y-m-d'); ?>
      <tr><td><?= date('d/m/Y', strtotime($loan['tanggal_pinjam'])) ?><small class="d-block text-muted">Jatuh tempo: <?= date('d/m/Y', strtotime($loan['tanggal_jatuh_tempo'])) ?></small></td><td><strong><?= e($loan['daftar_buku'] ?: '-') ?></strong><small class="d-block text-muted"><?= (int)$loan['total_buku'] ?> eksemplar</small></td><td><?php if ((int)$loan['belum_kembali'] === 0): ?><span class="status-badge status-done">Dikembalikan</span><?php elseif ($late): ?><span class="status-badge status-late">Terlambat</span><?php else: ?><span class="status-badge status-active">Dipinjam</span><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div></div>
  <div class="col-12 col-xl-5"><div class="panel-card h-100 catalog-callout"><span class="catalog-callout-icon"><i class="bi bi-search"></i></span><span class="lime-kicker">KATALOG PUBLIK</span><h3>Temukan buku yang Anda butuhkan</h3><p class="panel-subtitle">Cari judul, penulis, kategori, ketersediaan stok, dan lokasi rak buku melalui katalog perpustakaan.</p><a class="btn btn-lime mt-2" href="<?= url('index.php') ?>">Jelajahi katalog <i class="bi bi-arrow-right ms-2"></i></a><div class="soft-note mt-4"><i class="bi bi-info-circle"></i> Peminjaman dan pengembalian dicatat langsung oleh petugas perpustakaan.</div></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
