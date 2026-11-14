<?php
require_once '../auth/cek_session.php'; wajib_role('admin');
require_once '../config/koneksi.php'; require_once '../includes/fungsi.php';
$judul='Data Buku';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['aksi'] ?? '')==='hapus') {
    cek_csrf();
    $id=(int)($_POST['id']??0);
    $stmt=$conn->prepare("SELECT COUNT(*) FROM transactions WHERE book_id=? AND status IN ('diajukan','disetujui')");
    $stmt->bind_param('i',$id); $stmt->execute(); $aktif=(int)$stmt->get_result()->fetch_row()[0];
    if ($aktif>0) redirect_pesan('buku.php','Buku tidak dapat dihapus karena masih memiliki transaksi aktif.');
    $stmt=$conn->prepare("DELETE FROM books WHERE id=?"); $stmt->bind_param('i',$id); $stmt->execute();
    redirect_pesan('buku.php','Data buku berhasil dihapus.');
}
$q=trim($_GET['q']??'');
if ($q!=='') {
 $like='%'.$q.'%'; $stmt=$conn->prepare("SELECT * FROM books WHERE judul LIKE ? OR penulis LIKE ? ORDER BY created_at DESC");
 $stmt->bind_param('ss',$like,$like); $stmt->execute(); $books=$stmt->get_result();
} else $books=$conn->query("SELECT * FROM books ORDER BY created_at DESC");
require '../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="page-title">Data Buku</h3><a class="btn btn-success" href="tambah_buku.php">+ Tambah Buku</a></div>
<?php flash_message(); ?>
<form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="q" value="<?=e($q)?>" placeholder="Cari judul atau penulis"></div><div class="col-auto"><button class="btn btn-outline-success">Cari</button></div></form>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Sampul</th><th>Judul</th><th>Penulis</th><th>Penerbit</th><th>Tahun</th><th>Stok</th><th>Aksi</th></tr></thead><tbody>
<?php if($books->num_rows===0): ?><tr><td colspan="7" class="text-center">Belum ada data buku.</td></tr><?php endif; ?>
<?php while($b=$books->fetch_assoc()): ?><tr><td><?php if($b['cover']): ?><img class="cover" src="<?=e($b['cover'])?>" alt="Sampul"><?php else: ?><div class="cover"></div><?php endif;?></td>
<td><?=e($b['judul'])?></td><td><?=e($b['penulis'])?></td><td><?=e($b['penerbit'])?></td><td><?=e($b['tahun_terbit'])?></td><td><?=e($b['stok'])?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-warning" href="edit_buku.php?id=<?=(int)$b['id']?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Hapus buku ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?=(int)$b['id']?>"><button class="btn btn-sm btn-danger">Hapus</button></form></td></tr><?php endwhile;?>
</tbody></table></div></div>
<?php require '../includes/footer.php'; ?>
