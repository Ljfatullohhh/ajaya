<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');
$pageTitle = 'Buku Hilang Ditemukan Kembali';
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $lostId = filter_var($_POST['id_detail_pengembalian'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($_POST['jumlah_ditemukan'] ?? null, FILTER_VALIDATE_INT);
        $condition = $_POST['kondisi_ditemukan'] ?? '';
        $date = $_POST['tanggal_ditemukan'] ?? date('Y-m-d');
        $note = trim($_POST['catatan'] ?? '');
        if (!$lostId || $qty === false || $qty < 1 || !in_array($condition, ['Baik','Rusak'], true)) {
            throw new RuntimeException('Data penemuan buku tidak valid.');
        }
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) throw new RuntimeException('Tanggal penemuan tidak valid.');

        $pdo->beginTransaction();
        $q = $pdo->prepare("SELECT dpk.id_detail_pengembalian, dpk.jumlah_dikembalikan AS jumlah_hilang, dp.id_buku, b.judul
            FROM detail_pengembalian dpk
            JOIN detail_peminjaman dp ON dp.id_detail_pinjam = dpk.id_detail_pinjam
            JOIN buku b ON b.id_buku = dp.id_buku
            WHERE dpk.id_detail_pengembalian = ? AND dpk.kondisi_buku = 'Hilang'
            FOR UPDATE");
        $q->execute([$lostId]);
        $lost = $q->fetch();
        if (!$lost) throw new RuntimeException('Catatan buku hilang tidak ditemukan.');

        $sum = $pdo->prepare('SELECT COALESCE(SUM(jumlah_ditemukan),0) FROM penemuan_buku WHERE id_detail_pengembalian = ?');
        $sum->execute([$lostId]);
        $alreadyFound = (int)$sum->fetchColumn();
        $remaining = (int)$lost['jumlah_hilang'] - $alreadyFound;
        if ($qty > $remaining) throw new RuntimeException('Jumlah melebihi sisa buku yang belum ditemukan (' . $remaining . ').');

        $ins = $pdo->prepare('INSERT INTO penemuan_buku (id_detail_pengembalian,id_user,tanggal_ditemukan,jumlah_ditemukan,kondisi_ditemukan,catatan) VALUES (?,?,?,?,?,?)');
        $ins->execute([$lostId, (int)$user['id_user'], $date, $qty, $condition, $note !== '' ? $note : null]);
        if ($condition === 'Baik') {
            $stock = $pdo->prepare('UPDATE buku SET stok_total = stok_total + ?, stok_tersedia = stok_tersedia + ? WHERE id_buku = ?');
            $stock->execute([$qty, $qty, $lost['id_buku']]);
        } else {
            $stock = $pdo->prepare('UPDATE buku SET stok_total = stok_total + ? WHERE id_buku = ?');
            $stock->execute([$qty, $lost['id_buku']]);
        }
        $pdo->commit();
        set_flash('success', 'Penemuan buku berhasil dicatat dan stok telah diperbarui.');
        redirect('admin/penemuan/index.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', $e instanceof PDOException ? 'Gagal menyimpan penemuan. Pastikan SQL tambahan sudah dijalankan.' : $e->getMessage());
        redirect('admin/penemuan/index.php');
    }
}

$lostRows = $pdo->query("SELECT dpk.id_detail_pengembalian, dpk.jumlah_dikembalikan AS jumlah_hilang,
    dp.id_peminjaman, dp.id_buku, b.judul, pm.nama_peminjam, pg.tanggal_pengembalian,
    COALESCE(pb.found_qty,0) AS sudah_ditemukan
    FROM detail_pengembalian dpk
    JOIN pengembalian pg ON pg.id_pengembalian = dpk.id_pengembalian
    JOIN detail_peminjaman dp ON dp.id_detail_pinjam = dpk.id_detail_pinjam
    JOIN peminjaman p ON p.id_peminjaman = dp.id_peminjaman
    JOIN peminjam pm ON pm.id_peminjam = p.id_peminjam
    JOIN buku b ON b.id_buku = dp.id_buku
    LEFT JOIN (SELECT id_detail_pengembalian, SUM(jumlah_ditemukan) AS found_qty FROM penemuan_buku GROUP BY id_detail_pengembalian) pb
      ON pb.id_detail_pengembalian = dpk.id_detail_pengembalian
    WHERE dpk.kondisi_buku = 'Hilang'
    ORDER BY pg.tanggal_pengembalian DESC, dpk.id_detail_pengembalian DESC")->fetchAll();

$history = $pdo->query("SELECT pb.*, b.judul, pm.nama_peminjam, u.nama_user
    FROM penemuan_buku pb
    JOIN detail_pengembalian dpk ON dpk.id_detail_pengembalian = pb.id_detail_pengembalian
    JOIN detail_peminjaman dp ON dp.id_detail_pinjam = dpk.id_detail_pinjam
    JOIN buku b ON b.id_buku = dp.id_buku
    JOIN pengembalian pg ON pg.id_pengembalian = dpk.id_pengembalian
    JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
    JOIN peminjam pm ON pm.id_peminjam = p.id_peminjam
    JOIN users u ON u.id_user = pb.id_user
    ORDER BY pb.tanggal_ditemukan DESC, pb.id_penemuan DESC")->fetchAll();

require __DIR__.'/../../includes/header.php';
require __DIR__.'/../../includes/sidebar.php';
?>
<div class="panel-card mb-3">
  <div class="panel-title"><div><span class="lime-kicker">PEMULIHAN STOK</span><h3>Daftar Buku Hilang</h3><p class="text-muted mb-0">Catat buku yang sebelumnya dilaporkan hilang, tetapi kemudian ditemukan kembali.</p></div></div>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Buku</th><th>Peminjam</th><th>Tanggal laporan</th><th>Jumlah hilang</th><th>Sudah ditemukan</th><th>Sisa belum ditemukan</th></tr></thead><tbody>
  <?php $hasOpen = false; foreach ($lostRows as $r): $remaining = (int)$r['jumlah_hilang'] - (int)$r['sudah_ditemukan']; if ($remaining <= 0) continue; $hasOpen = true; ?>
    <tr><td><strong><?=e($r['judul'])?></strong><div class="small text-muted">Transaksi #<?=$r['id_peminjaman']?></div></td><td><?=e($r['nama_peminjam'])?></td><td><?=e($r['tanggal_pengembalian'])?></td><td><?=$r['jumlah_hilang']?></td><td><?=$r['sudah_ditemukan']?></td><td><span class="badge text-bg-warning"><?=$remaining?></span></td></tr>
    <tr><td colspan="6" class="bg-light"><form method="post" class="row g-2 align-items-end"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id_detail_pengembalian" value="<?=$r['id_detail_pengembalian']?>">
      <div class="col-md-2"><label class="form-label">Jumlah ditemukan</label><input class="form-control" type="number" name="jumlah_ditemukan" min="1" max="<?=$remaining?>" required></div>
      <div class="col-md-2"><label class="form-label">Tanggal ditemukan</label><input class="form-control" type="date" name="tanggal_ditemukan" value="<?=date('Y-m-d')?>" required></div>
      <div class="col-md-2"><label class="form-label">Kondisi</label><select class="form-select" name="kondisi_ditemukan" required><option value="Baik">Baik</option><option value="Rusak">Rusak</option></select></div>
      <div class="col-md-4"><label class="form-label">Catatan</label><input class="form-control" name="catatan" placeholder="Opsional"></div>
      <div class="col-md-2"><button class="btn btn-dark w-100">Simpan</button></div>
    </form></td></tr>
  <?php endforeach; if (!$hasOpen): ?><tr><td colspan="6" class="text-center text-muted py-4">Tidak ada catatan buku hilang yang belum ditemukan kembali.</td></tr><?php endif; ?>
  </tbody></table></div>
  <p class="small text-muted mb-0">Buku kondisi Baik menambah stok total dan stok tersedia. Buku kondisi Rusak hanya menambah stok total, tidak menambah stok tersedia.</p>
</div>
<div class="panel-card"><div class="panel-title"><div><span class="lime-kicker">RIWAYAT</span><h3>Riwayat Penemuan Buku</h3></div></div>
  <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Tanggal</th><th>Judul Buku</th><th>Peminjam</th><th>Jumlah</th><th>Kondisi</th><th>Petugas</th><th>Catatan</th></tr></thead><tbody>
  <?php if (!$history): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat penemuan buku.</td></tr><?php else: foreach ($history as $h): ?><tr><td><?=e($h['tanggal_ditemukan'])?></td><td><?=e($h['judul'])?></td><td><?=e($h['nama_peminjam'])?></td><td><?=$h['jumlah_ditemukan']?></td><td><span class="badge <?=$h['kondisi_ditemukan']==='Baik'?'text-bg-success':'text-bg-secondary'?>"><?=e($h['kondisi_ditemukan'])?></span></td><td><?=e($h['nama_user'])?></td><td><?=e($h['catatan']??'-')?></td></tr><?php endforeach; endif; ?>
  </tbody></table></div>
</div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
