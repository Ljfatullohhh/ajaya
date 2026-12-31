
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$pageTitle = 'Monitoring Keterlambatan';
$user = current_user();

/*
|--------------------------------------------------------------------------
| QUERY DASAR MONITORING
|--------------------------------------------------------------------------
| outstanding = jumlah buku yang belum dikembalikan
| last_return = tanggal pengembalian terakhir
|--------------------------------------------------------------------------
*/

$base = "
    SELECT
        p.id_peminjaman,
        p.tanggal_pinjam,
        p.tanggal_jatuh_tempo,
        pm.nama_peminjam,
        pm.jenis_peminjam,
        t.total_qty,
        t.outstanding,
        r.last_return
    FROM peminjaman p

    INNER JOIN peminjam pm
        ON pm.id_peminjam = p.id_peminjam

    INNER JOIN (
        SELECT
            id_peminjaman,
            SUM(jumlah) AS total_qty,
            SUM(
                GREATEST(jumlah - jumlah_dikembalikan, 0)
            ) AS outstanding
        FROM detail_peminjaman
        GROUP BY id_peminjaman
    ) t
        ON t.id_peminjaman = p.id_peminjaman

    LEFT JOIN (
        SELECT
            id_peminjaman,
            MAX(tanggal_pengembalian) AS last_return
        FROM pengembalian
        GROUP BY id_peminjaman
    ) r
        ON r.id_peminjaman = p.id_peminjaman
";

/*
|--------------------------------------------------------------------------
| PEMINJAMAN TERLAMBAT AKTIF
|--------------------------------------------------------------------------
| Masih ada buku belum kembali dan tanggal jatuh tempo sudah lewat.
|--------------------------------------------------------------------------
*/

$sqlOverdue = $base . "
    WHERE t.outstanding > 0
      AND DATE(p.tanggal_jatuh_tempo) < CURDATE()
    ORDER BY p.tanggal_jatuh_tempo ASC
";

$overdue = $pdo->query($sqlOverdue)->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| SEGERA JATUH TEMPO
|--------------------------------------------------------------------------
| Peminjaman aktif yang jatuh tempo hari ini sampai 3 hari ke depan.
|--------------------------------------------------------------------------
*/

$sqlDueSoon = $base . "
    WHERE t.outstanding > 0
      AND DATE(p.tanggal_jatuh_tempo)
          BETWEEN CURDATE()
          AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
    ORDER BY p.tanggal_jatuh_tempo ASC
";

$dueSoon = $pdo->query($sqlDueSoon)->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| RIWAYAT PERNAH TERLAMBAT
|--------------------------------------------------------------------------
| Transaksi telah selesai dan tanggal pengembalian terakhir
| melewati tanggal jatuh tempo.
|--------------------------------------------------------------------------
*/

$sqlLateHistory = $base . "
    WHERE t.outstanding = 0
      AND r.last_return IS NOT NULL
      AND DATE(r.last_return) > DATE(p.tanggal_jatuh_tempo)
    ORDER BY r.last_return DESC
";

$lateHistory = $pdo->query($sqlLateHistory)->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| HITUNG SELISIH HARI
|--------------------------------------------------------------------------
| Menggunakan DateTime agar lebih aman dibanding menghitung
| selisih timestamp dalam detik.
|--------------------------------------------------------------------------
*/

function selisihHari($tanggalAwal, $tanggalAkhir)
{
    $awal = new DateTimeImmutable(
        date('Y-m-d', strtotime($tanggalAwal))
    );

    $akhir = new DateTimeImmutable(
        date('Y-m-d', strtotime($tanggalAkhir))
    );

    return (int) $awal->diff($akhir)->format('%r%a');
}

function hariTerlambat($tanggalJatuhTempo, $tanggalAkhir)
{
    return max(
        0,
        selisihHari($tanggalJatuhTempo, $tanggalAkhir)
    );
}

function hariMenujuJatuhTempo($tanggalJatuhTempo)
{
    return max(
        0,
        selisihHari(date('Y-m-d'), $tanggalJatuhTempo)
    );
}

require __DIR__ . '/../../includes/header.php';
require __DIR__ . '/../../includes/sidebar.php';
?>

<div class="welcome-panel mb-3">
    <div>
        <span class="lime-kicker">PEMANTAUAN TRANSAKSI</span>
        <h2>Monitoring keterlambatan</h2>
        <p>
            Pantau peminjaman yang mendekati jatuh tempo,
            masih terlambat, dan riwayat transaksi yang pernah terlambat.
        </p>
    </div>

    <span class="welcome-art">
        <i class="bi bi-calendar2-check"></i>
    </span>
</div>

<!-- STATISTIK -->

<div class="row g-3 mb-3">

    <div class="col-md-4">
        <div class="stat-card">
            <span class="stat-icon">
                <i class="bi bi-exclamation-circle"></i>
            </span>

            <span class="stat-label">Terlambat Aktif</span>

            <strong><?= count($overdue) ?></strong>

            <small>Masih ada buku belum kembali</small>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <span class="stat-icon">
                <i class="bi bi-calendar-event"></i>
            </span>

            <span class="stat-label">Segera Jatuh Tempo</span>

            <strong><?= count($dueSoon) ?></strong>

            <small>Jatuh tempo hari ini hingga 3 hari</small>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card">
            <span class="stat-icon">
                <i class="bi bi-clock-history"></i>
            </span>

            <span class="stat-label">Riwayat Pernah Terlambat</span>

            <strong><?= count($lateHistory) ?></strong>

            <small>Sudah dikembalikan setelah jatuh tempo</small>
        </div>
    </div>

</div>

<!-- PEMINJAMAN TERLAMBAT -->

<div class="panel-card mb-3">

    <div class="panel-title">
        <div>
            <span class="lime-kicker">PERLU TINDAKAN</span>

            <h3>Peminjaman terlambat</h3>

            <p class="panel-subtitle">
                Transaksi yang masih memiliki buku belum dikembalikan
                setelah tanggal jatuh tempo.
            </p>
        </div>

        <span class="status-badge status-late">
            <?= count($overdue) ?> transaksi
        </span>
    </div>

    <div class="table-responsive">

        <table class="table dashboard-table align-middle">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Tanggal Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Belum Kembali</th>
                    <th>Terlambat</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($overdue)): ?>

                <tr>
                    <td colspan="7" class="text-center py-4">
                        Tidak ada peminjaman yang terlambat saat ini.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($overdue as $r): ?>

                    <tr>

                        <td>
                            #<?= (int) $r['id_peminjaman'] ?>
                        </td>

                        <td>
                            <strong><?= e($r['nama_peminjam']) ?></strong>

                            <small class="d-block text-muted">
                                <?= e($r['jenis_peminjam']) ?>
                            </small>
                        </td>

                        <td>
                            <?= date('d/m/Y', strtotime($r['tanggal_pinjam'])) ?>
                        </td>

                        <td>
                            <?= date('d/m/Y', strtotime($r['tanggal_jatuh_tempo'])) ?>
                        </td>

                        <td>
                            <?= (int) $r['outstanding'] ?> eksemplar
                        </td>

                        <td>
                            <span class="status-badge status-late">
                                <?= hariTerlambat(
                                    $r['tanggal_jatuh_tempo'],
                                    date('Y-m-d')
                                ) ?> hari
                            </span>
                        </td>

                        <td>
                            <a
                                class="btn btn-sm btn-outline-dark"
                                href="<?= url(
                                    'admin/pengembalian/index.php?id=' .
                                    (int) $r['id_peminjaman']
                                ) ?>"
                            >
                                Proses kembali
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- SEGERA JATUH TEMPO -->

<div class="panel-card mb-3">

    <div class="panel-title">

        <div>
            <span class="lime-kicker">PENCEGAHAN</span>

            <h3>Mendekati jatuh tempo</h3>

            <p class="panel-subtitle">
                Peminjaman yang jatuh tempo dalam 0–3 hari ke depan.
            </p>
        </div>

        <span class="status-badge status-active">
            <?= count($dueSoon) ?> transaksi
        </span>

    </div>

    <div class="table-responsive">

        <table class="table dashboard-table align-middle">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Sisa Pinjaman</th>
                    <th>Keterangan</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($dueSoon)): ?>

                <tr>
                    <td colspan="5" class="text-center py-4">
                        Tidak ada peminjaman yang mendekati jatuh tempo.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($dueSoon as $r): ?>

                    <?php
                    $left = hariMenujuJatuhTempo(
                        $r['tanggal_jatuh_tempo']
                    );
                    ?>

                    <tr>

                        <td>
                            #<?= (int) $r['id_peminjaman'] ?>
                        </td>

                        <td>
                            <strong><?= e($r['nama_peminjam']) ?></strong>

                            <small class="d-block text-muted">
                                <?= e($r['jenis_peminjam']) ?>
                            </small>
                        </td>

                        <td>
                            <?= date(
                                'd/m/Y',
                                strtotime($r['tanggal_jatuh_tempo'])
                            ) ?>
                        </td>

                        <td>
                            <?= (int) $r['outstanding'] ?> eksemplar
                        </td>

                        <td>

                            <?php if ($left === 0): ?>

                                <span class="status-badge status-active">
                                    Jatuh tempo hari ini
                                </span>

                            <?php else: ?>

                                <span class="status-badge status-active">
                                    <?= $left ?> hari lagi
                                </span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<!-- RIWAYAT KETERLAMBATAN -->

<div class="panel-card">

    <div class="panel-title">

        <div>
            <span class="lime-kicker">ARSIP</span>

            <h3>Riwayat pernah terlambat</h3>

            <p class="panel-subtitle">
                Transaksi selesai yang tanggal pengembalian terakhirnya
                melewati jatuh tempo. Catatan tetap terlihat setelah
                status menjadi Dikembalikan.
            </p>
        </div>

        <span class="table-count">
            <?= count($lateHistory) ?> transaksi
        </span>

    </div>

    <div class="table-responsive">

        <table class="table dashboard-table align-middle">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Pengembalian Terakhir</th>
                    <th>Terlambat</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($lateHistory)): ?>

                <tr>
                    <td colspan="6" class="text-center py-4">
                        Belum ada riwayat pengembalian terlambat.
                    </td>
                </tr>

            <?php else: ?>

                <?php foreach ($lateHistory as $r): ?>

                    <tr>

                        <td>
                            #<?= (int) $r['id_peminjaman'] ?>
                        </td>

                        <td>
                            <strong><?= e($r['nama_peminjam']) ?></strong>
                        </td>

                        <td>
                            <?= date(
                                'd/m/Y',
                                strtotime($r['tanggal_jatuh_tempo'])
                            ) ?>
                        </td>

                        <td>
                            <?= date(
                                'd/m/Y',
                                strtotime($r['last_return'])
                            ) ?>
                        </td>

                        <td>
                            <span class="status-badge status-late">
                                <?= hariTerlambat(
                                    $r['tanggal_jatuh_tempo'],
                                    $r['last_return']
                                ) ?> hari
                            </span>
                        </td>

                        <td>
                            <span class="status-badge status-done">
                                Dikembalikan
                            </span>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
