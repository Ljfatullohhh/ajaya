<?php
require_once __DIR__.'/../../includes/auth.php';
require_role('admin');
$pageTitle='Monitoring Stok Buku';
$user=current_user();
$q=trim($_GET['q']??'');
$params=[];
$sql="SELECT b.id_buku,b.judul,b.penulis,b.stok_total,b.stok_tersedia,k.nama_kategori,r.kode_rak,r.nama_rak FROM buku b JOIN kategori k ON k.id_kategori=b.id_kategori JOIN rak r ON r.id_rak=b.id_rak";
if($q!==''){$sql.=" WHERE b.judul LIKE ? OR b.penulis LIKE ? OR r.kode_rak LIKE ?";$like='%'.$q.'%';$params=[$like,$like,$like];}
$sql.=" ORDER BY b.stok_tersedia ASC,b.judul ASC";
$stmt=$pdo->prepare($sql);$stmt->execute($params);$books=$stmt->fetchAll();
$summary=$pdo->query("SELECT COUNT(*) total_judul,COALESCE(SUM(stok_total),0) total_eksemplar,COALESCE(SUM(stok_tersedia),0) tersedia,COALESCE(SUM(stok_total-stok_tersedia),0) dipinjam,COALESCE(SUM(CASE WHEN stok_tersedia=0 THEN 1 ELSE 0 END),0) habis,COALESCE(SUM(CASE WHEN stok_tersedia BETWEEN 1 AND 2 THEN 1 ELSE 0 END),0) menipis FROM buku")->fetch();
require __DIR__.'/../../includes/header.php';require __DIR__.'/../../includes/sidebar.php';
?>
<div class="welcome-panel mb-3"><div><span class="lime-kicker">PENGELOLAAN KOLEKSI</span><h2>Monitoring stok buku</h2><p>Pantau jumlah eksemplar, stok tersedia, stok dipinjam, dan buku yang perlu diperhatikan.</p></div><span class="welcome-art"><i class="bi bi-box-seam"></i></span></div>
<div class="row g-3 mb-3">
<?php $cards=[['Total Judul',$summary['total_judul'],'bi-book'],['Total Eksemplar',$summary['total_eksemplar'],'bi-collection'],['Stok Tersedia',$summary['tersedia'],'bi-bookmark-check'],['Sedang Dipinjam',$summary['dipinjam'],'bi-arrow-left-right']];foreach($cards as $c):?>
<div class="col-6 col-xl-3"><div class="stat-card"><span class="stat-icon"><i class="bi <?=$c[2]?>"></i></span><span class="stat-label"><?=e($c[0])?></span><strong><?=number_format((int)$c[1],0,',','.')?></strong></div></div>
<?php endforeach;?>
</div>
<div class="row g-3 mb-3"><div class="col-md-6"><div class="panel-card stock-alert-card"><div class="d-flex align-items-center justify-content-between"><div><span class="lime-kicker">STOK HABIS</span><h3 class="mb-1"><?=number_format((int)$summary['habis'])?> judul</h3><p class="panel-subtitle">Buku tidak memiliki eksemplar yang tersedia.</p></div><span class="alert-icon"><i class="bi bi-x-circle"></i></span></div></div></div><div class="col-md-6"><div class="panel-card stock-alert-card"><div class="d-flex align-items-center justify-content-between"><div><span class="lime-kicker">STOK MENIPIS</span><h3 class="mb-1"><?=number_format((int)$summary['menipis'])?> judul</h3><p class="panel-subtitle">Buku dengan 1–2 eksemplar tersedia.</p></div><span class="chart-icon"><i class="bi bi-exclamation-triangle"></i></span></div></div></div></div>
<div class="panel-card"><div class="panel-title"><div><span class="lime-kicker">DAFTAR KOLEKSI</span><h3>Rincian stok buku</h3></div><span class="table-count"><?=count($books)?> buku</span></div>
<form method="get" class="row g-2 mb-3"><div class="col"><input class="form-control" name="q" value="<?=e($q)?>" placeholder="Cari judul, penulis, atau kode rak"></div><div class="col-auto"><button class="btn btn-dark"><i class="bi bi-search"></i> Cari</button></div><?php if($q!==''):?><div class="col-auto"><a class="btn btn-light" href="<?=url('admin/stok/index.php')?>">Reset</a></div><?php endif;?></form>
<div class="table-responsive"><table class="table dashboard-table align-middle"><thead><tr><th>No</th><th>Judul Buku</th><th>Kategori</th><th>Lokasi Rak</th><th>Stok Total</th><th>Tersedia</th><th>Dipinjam / Tidak Tersedia</th><th>Keterangan</th></tr></thead><tbody>
<?php if(!$books):?><tr><td colspan="8" class="text-center py-4">Data buku tidak ditemukan.</td></tr><?php else:foreach($books as $i=>$b):$unavailable=(int)$b['stok_total']-(int)$b['stok_tersedia'];?><tr><td><?=$i+1?></td><td><strong><?=e($b['judul'])?></strong><small class="d-block text-muted"><?=e($b['penulis'])?></small></td><td><?=e($b['nama_kategori'])?></td><td><?=e($b['kode_rak'])?> — <?=e($b['nama_rak'])?></td><td><?=(int)$b['stok_total']?></td><td><strong><?=(int)$b['stok_tersedia']?></strong></td><td><?=$unavailable?></td><td><?php if((int)$b['stok_tersedia']===0):?><span class="status-badge status-late">Habis</span><?php elseif((int)$b['stok_tersedia']<=2):?><span class="status-badge status-active">Menipis</span><?php else:?><span class="status-badge status-done">Aman</span><?php endif;?></td></tr><?php endforeach;endif;?>
</tbody></table></div><p class="small text-muted mb-0">Catatan: stok menipis ditetapkan pada 1–2 eksemplar tersedia. Buku Rusak tidak dihitung sebagai stok tersedia.</p></div>
<?php require __DIR__.'/../../includes/footer.php'; ?>
