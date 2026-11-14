<?php
require_once '../auth/cek_session.php'; wajib_role('admin');
require_once '../config/koneksi.php'; require_once '../includes/fungsi.php';
$judul='Tambah Buku'; $data=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 cek_csrf(); $judul_buku=trim($_POST['judul']??''); $penulis=trim($_POST['penulis']??'');
 $penerbit=trim($_POST['penerbit']??''); $tahun=(int)($_POST['tahun_terbit']??0); $stok=(int)($_POST['stok']??-1);
 $deskripsi=trim($_POST['deskripsi']??''); $cover=trim($_POST['cover']??'');
 if($judul_buku===''||$penulis===''||$stok<0||$tahun<1000||$tahun>2155) $error='Periksa kembali judul, penulis, tahun, dan stok.';
 else {
  $stmt=$conn->prepare("INSERT INTO books (judul,penulis,penerbit,tahun_terbit,deskripsi,stok,cover,created_at) VALUES (?,?,?,?,?,?,?,NOW())");
  $stmt->bind_param('sssisis',$judul_buku,$penulis,$penerbit,$tahun,$deskripsi,$stok,$cover); $stmt->execute();
  redirect_pesan('buku.php','Buku berhasil ditambahkan.');
 }
}
require '../includes/header.php'; ?>
<h3 class="page-title mb-3">Tambah Buku</h3><?php if(!empty($error)):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="card p-4"><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">

<div class="mb-3"><label class="form-label">Judul</label><input class="form-control" name="judul" maxlength="150" required value="<?=e($data['judul']??'')?>"></div>
<div class="row"><div class="col-md-6 mb-3"><label class="form-label">Penulis</label><input class="form-control" name="penulis" maxlength="100" required value="<?=e($data['penulis']??'')?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Penerbit</label><input class="form-control" name="penerbit" maxlength="100" value="<?=e($data['penerbit']??'')?>"></div></div>
<div class="row"><div class="col-md-6 mb-3"><label class="form-label">Tahun Terbit</label><input type="number" class="form-control" name="tahun_terbit" min="1000" max="2155" value="<?=e($data['tahun_terbit']??date('Y'))?>"></div>
<div class="col-md-6 mb-3"><label class="form-label">Stok</label><input type="number" class="form-control" name="stok" min="0" required value="<?=e($data['stok']??0)?>"></div></div>
<div class="mb-3"><label class="form-label">Deskripsi</label><textarea class="form-control" name="deskripsi" rows="3"><?=e($data['deskripsi']??'')?></textarea></div>
<div class="mb-3"><label class="form-label">URL/path sampul (dari Google Cloud Storage)</label><input class="form-control" name="cover" maxlength="255" value="<?=e($data['cover']??'')?>"><div class="form-text">Upload ke Google Cloud Storage diintegrasikan oleh anggota Frontend 2 & Storage.</div></div>

<button class="btn btn-success">Simpan</button> <a href="buku.php" class="btn btn-secondary">Batal</a></form></div>
<?php require '../includes/footer.php'; ?>
