<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$pageTitle = 'Dashboard Admin';
$user = current_user();

$counts = [
    'buku' => (int)$pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn(),
    'stok' => (int)$pdo->query("SELECT COALESCE(SUM(stok_tersedia), 0) FROM buku")->fetchColumn(),
    'peminjam' => (int)$pdo->query("SELECT COUNT(*) FROM peminjam")->fetchColumn(),
    'aktif' => (int)$pdo->query("SELECT COUNT(DISTINCT p.id_peminjaman) FROM peminjaman p JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman WHERE dp.jumlah > dp.jumlah_dikembalikan")->fetchColumn(),
    'terlambat' => (int)$pdo->query("SELECT COUNT(DISTINCT p.id_peminjaman) FROM peminjaman p JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman WHERE dp.jumlah > dp.jumlah_dikembalikan AND p.tanggal_jatuh_tempo < CURDATE()")->fetchColumn(),
];

$monthLabels = [];
$monthValues = [];
$monthStmt = $pdo->query("SELECT DATE_FORMAT(tanggal_pinjam, '%Y-%m') AS periode, COUNT(*) AS total FROM peminjaman WHERE tanggal_pinjam >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01') AND tanggal_pinjam < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY) GROUP BY DATE_FORMAT(tanggal_pinjam, '%Y-%m')");
$monthRows = [];
foreach ($monthStmt->fetchAll() as $row) $monthRows[$row['periode']] = (int)$row['total'];
$monthNames = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
for ($i = 5; $i >= 0; $i--) {
    $date = new DateTimeImmutable('first day of this month');
    $date = $date->modify("-$i months");
    $key = $date->format('Y-m');
    $monthLabels[] = $monthNames[(int)$date->format('n')] . ' ' . $date->format('y');
    $monthValues[] = $monthRows[$key] ?? 0;
}

$latestBooks = $pdo->query("SELECT b.judul, b.penulis, b.stok_total, b.stok_tersedia, k.nama_kategori FROM buku b JOIN kategori k ON k.id_kategori=b.id_kategori ORDER BY b.created_at DESC, b.id_buku DESC LIMIT 5")->fetchAll();
$recentLoans = $pdo->query("SELECT p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo, pm.nama_peminjam, pm.jenis_peminjam,
    COALESCE(SUM(dp.jumlah),0) AS total_buku,
    COALESCE(SUM(dp.jumlah-dp.jumlah_dikembalikan),0) AS belum_kembali
    FROM peminjaman p JOIN peminjam pm ON pm.id_peminjam=p.id_peminjam
    LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman
    GROUP BY p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo, pm.nama_peminjam, pm.jenis_peminjam
    ORDER BY p.created_at DESC, p.id_peminjaman DESC LIMIT 6")->fetchAll();

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/sidebar.php';
?>
<div class="welcome-panel">
  <div><span class="lime-kicker">RINGKASAN PERPUSTAKAAN</span><h2>Halo, <?= e($user['nama_user']) ?> 👋</h2><p>Berikut kondisi koleksi dan aktivitas perpustakaan saat ini.</p></div>
  <span class="welcome-art"><i class="bi bi-book-half"></i></span>
</div>
<div class="section-heading mt-4"><div><span class="lime-kicker">OVERVIEW</span><h2>Statistik perpustakaan</h2></div><span class="date-chip"><i class="bi bi-calendar3"></i> <?= date('d/m/Y') ?></span></div>
<div class="row g-3">
  <?php $cards = [
    ['Total Judul Buku', $counts['buku'], 'bi-book', 'Judul koleksi terdaftar'],
    ['Stok Tersedia', $counts['stok'], 'bi-bookmark-check', 'Eksemplar siap dipinjam'],
    ['Data Peminjam', $counts['peminjam'], 'bi-people', 'Guru dan siswa terdaftar'],
    ['Peminjaman Aktif', $counts['aktif'], 'bi-arrow-left-right', 'Transaksi masih berjalan'],
  ]; foreach ($cards as $card): ?>
  <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi <?= e($card[2]) ?>"></i></span><span class="stat-label"><?= e($card[0]) ?></span><strong><?= number_format($card[1], 0, ',', '.') ?></strong><small><?= e($card[3]) ?></small></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-3 mt-1">
  <div class="col-12 col-xl-8"><div class="panel-card chart-panel"><div class="panel-title"><div><span class="lime-kicker">AKTIVITAS</span><h3>Grafik peminjaman</h3><p class="panel-subtitle">Jumlah transaksi dalam enam bulan terakhir</p></div><span class="chart-icon"><i class="bi bi-bar-chart-line"></i></span></div><div class="chart-wrap"><canvas id="loanChart" aria-label="Grafik peminjaman enam bulan terakhir"></canvas></div></div></div>
  <div class="col-12 col-xl-4"><div class="panel-card h-100"><div class="panel-title"><div><span class="lime-kicker">PERHATIAN</span><h3>Pemantauan pengembalian</h3></div><span class="alert-icon"><i class="bi bi-exclamation-circle"></i></span></div><div class="overdue-number"><?= number_format($counts['terlambat'], 0, ',', '.') ?></div><strong class="overdue-title">Transaksi terlambat</strong><p class="panel-subtitle">Peminjaman yang masih memiliki buku belum dikembalikan dan telah melewati tanggal jatuh tempo.</p><div class="soft-note"><i class="bi bi-info-circle"></i> Periksa transaksi ini secara berkala pada tahap pengelolaan peminjaman.</div></div></div>
</div>
<div class="row g-3 mt-1">
  <div class="col-12 col-xl-5"><div class="panel-card h-100"><div class="panel-title"><div><span class="lime-kicker">KOLEKSI</span><h3>Buku terbaru</h3></div><span class="table-count"><?= count($latestBooks) ?> data</span></div>
    <?php if (!$latestBooks): ?><div class="empty-state"><i class="bi bi-journal-x"></i><p>Belum ada data buku.</p></div><?php else: ?>
    <div class="mini-list"><?php foreach ($latestBooks as $book): ?><div class="mini-list-item"><span class="mini-book-icon"><i class="bi bi-book"></i></span><div class="mini-list-main"><strong><?= e($book['judul']) ?></strong><small><?= e($book['penulis']) ?> · <?= e($book['nama_kategori']) ?></small></div><span class="stock-badge"><?= (int)$book['stok_tersedia'] ?>/<?= (int)$book['stok_total'] ?></span></div><?php endforeach; ?></div>
    <?php endif; ?>
  </div></div>
  <div class="col-12 col-xl-7"><div class="panel-card h-100"><div class="panel-title"><div><span class="lime-kicker">TRANSAKSI</span><h3>Peminjaman terbaru</h3></div><span class="table-count"><?= count($recentLoans) ?> data</span></div>
    <?php if (!$recentLoans): ?><div class="empty-state"><i class="bi bi-inbox"></i><p>Belum ada transaksi peminjaman.</p></div><?php else: ?>
    <div class="table-responsive dashboard-table-wrap"><table class="table dashboard-table align-middle"><thead><tr><th>Peminjam</th><th>Tanggal</th><th>Buku</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($recentLoans as $loan): $late = (int)$loan['belum_kembali'] > 0 && $loan['tanggal_jatuh_tempo'] < date('Y-m-d'); ?>
      <tr><td><strong><?= e($loan['nama_peminjam']) ?></strong><small class="d-block text-muted"><?= e($loan['jenis_peminjam']) ?></small></td><td><?= date('d/m/Y', strtotime($loan['tanggal_pinjam'])) ?></td><td><?= (int)$loan['total_buku'] ?> eks.</td><td><?php if ((int)$loan['belum_kembali'] === 0): ?><span class="status-badge status-done">Dikembalikan</span><?php elseif ($late): ?><span class="status-badge status-late">Terlambat</span><?php else: ?><span class="status-badge status-active">Dipinjam</span><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const canvas = document.getElementById('loanChart');
  if (!canvas || typeof Chart === 'undefined') return;
  new Chart(canvas, {
    type: 'bar',
    data: { labels: <?= json_encode($monthLabels, JSON_UNESCAPED_UNICODE) ?>, datasets: [{ label: 'Transaksi', data: <?= json_encode($monthValues) ?>, backgroundColor: '#b5d04d', hoverBackgroundColor: '#91ad31', borderRadius: 7, maxBarThickness: 38 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { backgroundColor: '#090a08', padding: 11, displayColors: false } }, scales: { x: { grid: { display: false }, border: { display: false }, ticks: { color: '#858981', font: { size: 10 } } }, y: { beginAtZero: true, ticks: { precision: 0, color: '#858981', font: { size: 10 } }, grid: { color: '#edf0e8' }, border: { display: false } } } }
  });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
