<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/master_helpers.php';
require_role('admin');
$base='admin/kategori/index.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
  post_only(); $action=$_POST['action']??'';
  try {
    if ($action==='save') {
      $id=(int)($_POST['id_kategori']??0); $nama=post_string('nama_kategori',100); $deskripsi=post_string('deskripsi',5000);
      if ($nama==='') throw new RuntimeException('Nama kategori wajib diisi.');
      if ($id>0) { $st=$pdo->prepare('UPDATE kategori SET nama_kategori=?, deskripsi=? WHERE id_kategori=?'); $st->execute([$nama,$deskripsi?:null,$id]); $msg='Kategori berhasil diperbarui.'; }
      else { $st=$pdo->prepare('INSERT INTO kategori(nama_kategori,deskripsi) VALUES(?,?)'); $st->execute([$nama,$deskripsi?:null]); $msg='Kategori berhasil ditambahkan.'; }
      flash_redirect('success',$msg,$base);
    }
    if ($action==='delete') { $id=valid_int('id_kategori',1); $st=$pdo->prepare('DELETE FROM kategori WHERE id_kategori=?'); $st->execute([$id]); flash_redirect('success','Kategori berhasil dihapus.',$base); }
  } catch (PDOException $e) { if ($e->getCode()==='23000') flash_redirect('error','Kategori tidak dapat dihapus karena masih digunakan atau nama sudah terdaftar.',$base); error_log($e->getMessage()); flash_redirect('error','Terjadi kesalahan database.',$base); }
    catch (Throwable $e) { flash_redirect('error',$e->getMessage(),$base); }
}
$edit=null;
if (isset($_GET['edit'])) { $st=$pdo->prepare('SELECT * FROM kategori WHERE id_kategori=?'); $st->execute([(int)$_GET['edit']]); $edit=$st->fetch(); if (!$edit) flash_redirect('warning','Data kategori tidak ditemukan.',$base); }
$rows=$pdo->query('SELECT k.*, COUNT(b.id_buku) jumlah_buku FROM kategori k LEFT JOIN buku b ON b.id_kategori=k.id_kategori GROUP BY k.id_kategori ORDER BY k.nama_kategori')->fetchAll();
master_page_start('Data Kategori','kategori');
?>
<div class="row g-3"><div class="col-12 col-xl-4"><div class="panel-card"><h3><?= $edit?'Edit kategori':'Tambah kategori' ?></h3><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id_kategori" value="<?= (int)($edit['id_kategori']??0) ?>"><div class="mb-3"><label class="form-label">Nama kategori *</label><input class="form-control" name="nama_kategori" maxlength="100" required value="<?= e($edit['nama_kategori']??'') ?>" placeholder="Contoh: Fiksi"></div><div class="mb-3"><label class="form-label">Deskripsi</label><textarea class="form-control" name="deskripsi" rows="4" placeholder="Keterangan kategori"><?= e($edit['deskripsi']??'') ?></textarea></div><button class="btn btn-lime" type="submit"><i class="bi bi-save me-1"></i> Simpan</button><?php if($edit): ?> <a class="btn btn-light" href="<?= url($base) ?>">Batal</a><?php endif; ?></form></div></div>
<div class="col-12 col-xl-8"><div class="panel-card"><div class="panel-title"><div><span class="lime-kicker">DAFTAR DATA</span><h3>Kategori buku</h3></div><span class="table-count"><?= count($rows) ?> kategori</span></div><div class="table-responsive"><table class="table dashboard-table align-middle"><thead><tr><th>No</th><th>Nama kategori</th><th>Deskripsi</th><th>Jumlah buku</th><th>Aksi</th></tr></thead><tbody><?php if(!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori.</td></tr><?php else: foreach($rows as $i=>$r): ?><tr><td><?= $i+1 ?></td><td><strong><?= e($r['nama_kategori']) ?></strong></td><td><?= e($r['deskripsi']?:'-') ?></td><td><?= (int)$r['jumlah_buku'] ?></td><td class="text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="<?= url($base.'?edit='.$r['id_kategori']) ?>"><i class="bi bi-pencil"></i></a> <form class="d-inline" method="post" onsubmit="return confirm('Hapus kategori ini?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id_kategori" value="<?= (int)$r['id_kategori'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; endif; ?></tbody></table></div></div></div></div>
<?php master_page_end(); ?>
