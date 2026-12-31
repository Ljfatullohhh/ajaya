<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$pageTitle = 'Statistik & Laporan';
$user = current_user();

$jenis = $_GET['jenis'] ?? 'peminjaman';
$jenisValid = ['buku', 'peminjaman', 'pengembalian', 'terlambat', 'penemuan'];
if (!in_array($jenis, $jenisValid, true)) $jenis = 'peminjaman';
$mulai = trim((string)($_GET['mulai'] ?? date('Y-m-01')));
$sampai = trim((string)($_GET['sampai'] ?? date('Y-m-d')));
foreach (['mulai' => $mulai, 'sampai' => $sampai] as $key => $date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        if ($key === 'mulai') $mulai = date('Y-m-01'); else $sampai = date('Y-m-d');
    }
}
if ($mulai > $sampai) { [$mulai, $sampai] = [$sampai, $mulai]; }

$stats = [
    'judul' => (int)$pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn(),
    'eksemplar' => (int)$pdo->query("SELECT COALESCE(SUM(stok_total),0) FROM buku")->fetchColumn(),
    'tersedia' => (int)$pdo->query("SELECT COALESCE(SUM(stok_tersedia),0) FROM buku")->fetchColumn(),
    'aktif' => (int)$pdo->query("SELECT COUNT(DISTINCT p.id_peminjaman) FROM peminjaman p JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman WHERE dp.jumlah > dp.jumlah_dikembalikan")->fetchColumn(),
    'terlambat' => (int)$pdo->query("SELECT COUNT(DISTINCT p.id_peminjaman) FROM peminjaman p JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman WHERE dp.jumlah > dp.jumlah_dikembalikan AND p.tanggal_jatuh_tempo < CURDATE()")->fetchColumn(),
];

$monthLabels = []; $monthLoans = []; $monthReturns = [];
$monthNames = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
$loanMap = [];
$q = $pdo->query("SELECT DATE_FORMAT(tanggal_pinjam,'%Y-%m') periode, COUNT(*) total FROM peminjaman WHERE tanggal_pinjam >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH),'%Y-%m-01') AND tanggal_pinjam < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY) GROUP BY periode");
foreach ($q->fetchAll() as $r) $loanMap[$r['periode']] = (int)$r['total'];
$returnMap = [];
$q = $pdo->query("SELECT DATE_FORMAT(tanggal_pengembalian,'%Y-%m') periode, COUNT(*) total FROM pengembalian WHERE tanggal_pengembalian >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH),'%Y-%m-01') AND tanggal_pengembalian < DATE_ADD(LAST_DAY(CURDATE()), INTERVAL 1 DAY) GROUP BY periode");
foreach ($q->fetchAll() as $r) $returnMap[$r['periode']] = (int)$r['total'];
for ($i=5; $i>=0; $i--) {
    $dt = (new DateTimeImmutable('first day of this month'))->modify("-$i months");
    $key = $dt->format('Y-m');
    $monthLabels[] = $monthNames[(int)$dt->format('n')] . ' ' . $dt->format('y');
    $monthLoans[] = $loanMap[$key] ?? 0;
    $monthReturns[] = $returnMap[$key] ?? 0;
}

$columns = []; $rows = []; $reportTitle = '';
$params = [':mulai' => $mulai, ':sampai' => $sampai];
try {
    if ($jenis === 'buku') {
        $reportTitle = 'Laporan Data Buku';
        $columns = ['Judul Buku','Kategori','Rak','Penulis','Penerbit','Tahun Terbit','Stok Total','Stok Tersedia'];
        $sql = "SELECT b.judul,k.nama_kategori,r.nama_rak,b.penulis,b.penerbit,b.tahun_terbit,b.stok_total,b.stok_tersedia FROM buku b JOIN kategori k ON k.id_kategori=b.id_kategori JOIN rak r ON r.id_rak=b.id_rak ORDER BY b.judul";
        $rows = $pdo->query($sql)->fetchAll();
    } elseif ($jenis === 'peminjaman') {
        $reportTitle = 'Laporan Peminjaman';
        $columns = ['ID Peminjaman','Nama Peminjam','Jenis','Tanggal Pinjam','Jatuh Tempo','Jumlah Dipinjam','Belum Kembali','Status'];
        $st = $pdo->prepare("SELECT p.id_peminjaman,pm.nama_peminjam,pm.jenis_peminjam,p.tanggal_pinjam,p.tanggal_jatuh_tempo,COALESCE(SUM(dp.jumlah),0) jumlah,COALESCE(SUM(GREATEST(dp.jumlah-dp.jumlah_dikembalikan,0)),0) sisa FROM peminjaman p JOIN peminjam pm ON pm.id_peminjam=p.id_peminjam LEFT JOIN detail_peminjaman dp ON dp.id_peminjaman=p.id_peminjaman WHERE p.tanggal_pinjam BETWEEN :mulai AND :sampai GROUP BY p.id_peminjaman,p.id_peminjam,p.id_user,p.tanggal_pinjam,p.tanggal_jatuh_tempo,p.catatan,p.created_at,pm.nama_peminjam,pm.jenis_peminjam ORDER BY p.tanggal_pinjam DESC,p.id_peminjaman DESC");
        $st->execute($params);
        foreach ($st->fetchAll() as $r) {
            $status = (int)$r['sisa'] === 0 ? 'Dikembalikan' : ($r['tanggal_jatuh_tempo'] < date('Y-m-d') ? 'Terlambat' : 'Dipinjam');
            $rows[] = [$r['id_peminjaman'],$r['nama_peminjam'],$r['jenis_peminjam'],$r['tanggal_pinjam'],$r['tanggal_jatuh_tempo'],$r['jumlah'],$r['sisa'],$status];
        }
    } elseif ($jenis === 'pengembalian') {
        $reportTitle = 'Laporan Pengembalian';
        $columns = ['ID Pengembalian','Nama Peminjam','Tanggal Pengembalian','Judul Buku','Jumlah','Kondisi','Catatan'];
        $st = $pdo->prepare("SELECT pg.id_pengembalian,pm.nama_peminjam,pg.tanggal_pengembalian,b.judul,dp.jumlah_dikembalikan,dp.kondisi_buku,dp.catatan FROM pengembalian pg JOIN peminjaman p ON p.id_peminjaman=pg.id_peminjaman JOIN peminjam pm ON pm.id_peminjam=p.id_peminjam JOIN detail_pengembalian dp ON dp.id_pengembalian=pg.id_pengembalian JOIN detail_peminjaman dpm ON dpm.id_detail_pinjam=dp.id_detail_pinjam JOIN buku b ON b.id_buku=dpm.id_buku WHERE pg.tanggal_pengembalian BETWEEN :mulai AND :sampai ORDER BY pg.tanggal_pengembalian DESC,pg.id_pengembalian DESC");
        $st->execute($params); $rows = $st->fetchAll();
    } elseif ($jenis === 'terlambat') {
        $reportTitle = 'Laporan Keterlambatan';
        $columns = ['ID Peminjaman','Nama Peminjam','Tanggal Pinjam','Jatuh Tempo','Judul Buku','Sisa Belum Kembali','Hari Terlambat'];
        $st = $pdo->prepare("SELECT p.id_peminjaman,pm.nama_peminjam,p.tanggal_pinjam,p.tanggal_jatuh_tempo,b.judul,GREATEST(dpm.jumlah-dpm.jumlah_dikembalikan,0) sisa,DATEDIFF(CURDATE(),p.tanggal_jatuh_tempo) hari FROM peminjaman p JOIN peminjam pm ON pm.id_peminjam=p.id_peminjam JOIN detail_peminjaman dpm ON dpm.id_peminjaman=p.id_peminjaman JOIN buku b ON b.id_buku=dpm.id_buku WHERE dpm.jumlah>dpm.jumlah_dikembalikan AND p.tanggal_jatuh_tempo<CURDATE() AND p.tanggal_jatuh_tempo BETWEEN :mulai AND :sampai ORDER BY p.tanggal_jatuh_tempo ASC");
        $st->execute($params); $rows = $st->fetchAll();
    } else {
        $reportTitle = 'Laporan Buku Hilang Ditemukan Kembali';
        $columns = ['ID Penemuan','Tanggal Ditemukan','Judul Buku','Nama Petugas','Jumlah Ditemukan','Kondisi','Catatan'];
        $st = $pdo->prepare("SELECT pb.id_penemuan,pb.tanggal_ditemukan,b.judul,u.nama_user,pb.jumlah_ditemukan,pb.kondisi_ditemukan,pb.catatan FROM penemuan_buku pb JOIN detail_pengembalian dpk ON dpk.id_detail_pengembalian=pb.id_detail_pengembalian JOIN detail_peminjaman dpm ON dpm.id_detail_pinjam=dpk.id_detail_pinjam JOIN buku b ON b.id_buku=dpm.id_buku JOIN users u ON u.id_user=pb.id_user WHERE pb.tanggal_ditemukan BETWEEN :mulai AND :sampai ORDER BY pb.tanggal_ditemukan DESC,pb.id_penemuan DESC");
        $st->execute($params); $rows = $st->fetchAll();
    }
} catch (PDOException $ex) {
    if ($jenis === 'penemuan') {
        $reportTitle = 'Laporan Buku Hilang Ditemukan Kembali';
        $columns = ['Informasi'];
        $rows = [['Tabel penemuan_buku belum tersedia. Pastikan database_tahap7_penemuan.sql sudah dijalankan satu kali.']];
    } else {
        error_log($ex->getMessage());
        $rows = [];
    }
}

$export = $_GET['export'] ?? '';
if ($export === 'excel') {
    $filename = 'laporan_perpustakaan_' . $jenis . '_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, [$reportTitle]);
    fputcsv($out, ['Periode', $mulai, 's.d.', $sampai]);
    fputcsv($out, $columns);
    foreach ($rows as $row) {
        if (array_is_list($row)) fputcsv($out, $row); else fputcsv($out, array_values($row));
    }
    fclose($out); exit;
}

$reportRows = [];
foreach ($rows as $row) $reportRows[] = array_is_list($row) ? $row : array_values($row);

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/sidebar.php';
?>
<style>
.report-filter{background:#fff;border:1px solid #e9ece4;border-radius:18px;padding:18px;margin-bottom:18px}.report-stat{background:#fff;border:1px solid #e9ece4;border-radius:18px;padding:18px;height:100%}.report-stat .icon{width:40px;height:40px;border-radius:13px;background:#f1f6df;color:#708b24;display:grid;place-items:center;font-size:19px;margin-bottom:12px}.report-stat small{color:#81867b}.report-stat strong{display:block;font-size:26px;margin-top:4px}.report-chart,.report-table{background:#fff;border:1px solid #e9ece4;border-radius:18px;padding:20px}.report-chart canvas{max-height:270px}.report-table table{font-size:13px}.report-actions{display:flex;gap:8px;flex-wrap:wrap}.print-heading{display:none}
@media print{body{background:#fff!important}.sidebar,.topbar,.no-print,.report-chart,.report-stat{display:none!important}.main-content{margin:0!important;padding:0!important}.content-wrap{padding:0!important}.report-table{border:0!important;padding:0!important}.print-heading{display:block!important;margin-bottom:18px}.report-table table{font-size:10px}.report-table th,.report-table td{border:1px solid #bbb!important;padding:5px!important;color:#000!important}.report-table .table-responsive{overflow:visible!important}}
</style>
<div class="section-heading mt-2"><div><span class="lime-kicker">RINGKASAN DATA</span><h2>Statistik perpustakaan</h2><p class="text-muted mb-0">Ringkasan koleksi dan aktivitas transaksi perpustakaan.</p></div></div>
<div class="row g-3 mb-4">
 <?php $cards=[['Total Judul Buku',$stats['judul'],'bi-book'],['Total Eksemplar',$stats['eksemplar'],'bi-collection'],['Stok Tersedia',$stats['tersedia'],'bi-bookmark-check'],['Peminjaman Aktif',$stats['aktif'],'bi-arrow-left-right'],['Transaksi Terlambat',$stats['terlambat'],'bi-clock-history']]; foreach($cards as $c): ?>
 <div class="col-6 col-xl"><div class="report-stat"><div class="icon"><i class="bi <?= e($c[2]) ?>"></i></div><small><?= e($c[0]) ?></small><strong><?= number_format((int)$c[1],0,',','.') ?></strong></div></div>
 <?php endforeach; ?>
</div>
<div class="report-chart mb-4"><div class="panel-title"><div><span class="lime-kicker">TREN 6 BULAN</span><h3>Peminjaman dan pengembalian</h3></div></div><div style="height:270px"><canvas id="reportChart"></canvas></div></div>
<div class="report-filter no-print">
 <form method="get" class="row g-3 align-items-end">
  <div class="col-12 col-md-4"><label class="form-label">Jenis Laporan</label><select class="form-select" name="jenis"><option value="buku" <?= $jenis==='buku'?'selected':'' ?>>Data Buku</option><option value="peminjaman" <?= $jenis==='peminjaman'?'selected':'' ?>>Peminjaman</option><option value="pengembalian" <?= $jenis==='pengembalian'?'selected':'' ?>>Pengembalian</option><option value="terlambat" <?= $jenis==='terlambat'?'selected':'' ?>>Keterlambatan</option><option value="penemuan" <?= $jenis==='penemuan'?'selected':'' ?>>Buku Hilang Ditemukan</option></select></div>
  <div class="col-6 col-md-3"><label class="form-label">Dari Tanggal</label><input type="date" name="mulai" class="form-control" value="<?= e($mulai) ?>"></div>
  <div class="col-6 col-md-3"><label class="form-label">Sampai Tanggal</label><input type="date" name="sampai" class="form-control" value="<?= e($sampai) ?>"></div>
  <div class="col-12 col-md-2 d-grid"><button class="btn btn-dark"><i class="bi bi-funnel"></i> Tampilkan</button></div>
 </form>
</div>
<div class="report-table">
 <div class="print-heading"><h2>SMP NEGERI 12 WAY KHILAU</h2><h3><?= e($reportTitle) ?></h3><p>Periode: <?= date('d/m/Y',strtotime($mulai)) ?> s.d. <?= date('d/m/Y',strtotime($sampai)) ?><br>Dicetak: <?= date('d/m/Y H:i') ?></p></div>
 <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><div><span class="lime-kicker">HASIL LAPORAN</span><h3 class="mb-0"><?= e($reportTitle) ?></h3><small class="text-muted">Periode <?= date('d/m/Y',strtotime($mulai)) ?> – <?= date('d/m/Y',strtotime($sampai)) ?> · <?= count($reportRows) ?> baris</small></div><div class="report-actions no-print"><a class="btn btn-outline-success" href="?<?= http_build_query(['jenis'=>$jenis,'mulai'=>$mulai,'sampai'=>$sampai,'export'=>'excel']) ?>"><i class="bi bi-file-earmark-excel"></i> Ekspor Excel</a><button class="btn btn-outline-dark" type="button" onclick="window.print()"><i class="bi bi-file-earmark-pdf"></i> Cetak / Simpan PDF</button></div></div>
 <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><?php foreach($columns as $col): ?><th><?= e($col) ?></th><?php endforeach; ?></tr></thead><tbody>
 <?php if(!$reportRows): ?><tr><td colspan="<?= count($columns) ?>" class="text-center text-muted py-4">Tidak ada data pada periode yang dipilih.</td></tr><?php else: foreach($reportRows as $row): ?><tr><?php foreach($row as $value): ?><td><?= e((string)($value ?? '-')) ?></td><?php endforeach; ?></tr><?php endforeach; endif; ?>
 </tbody></table></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded',function(){const el=document.getElementById('reportChart');if(!el||typeof Chart==='undefined')return;new Chart(el,{type:'bar',data:{labels:<?= json_encode($monthLabels,JSON_UNESCAPED_UNICODE) ?>,datasets:[{label:'Peminjaman',data:<?= json_encode($monthLoans) ?>,backgroundColor:'#b5d04d',borderRadius:6},{label:'Pengembalian',data:<?= json_encode($monthReturns) ?>,backgroundColor:'#252820',borderRadius:6}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}},scales:{x:{grid:{display:false}},y:{beginAtZero:true,ticks:{precision:0}}}}});});
</script>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
