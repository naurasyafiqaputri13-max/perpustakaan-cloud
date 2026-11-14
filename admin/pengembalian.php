<?php
require_once '../auth/cek_session.php'; wajib_role('admin');
require_once '../config/koneksi.php'; require_once '../includes/fungsi.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 cek_csrf();$id=(int)($_POST['id']??0);
 try{
  $conn->begin_transaction();
  $stmt=$conn->prepare("SELECT book_id,status FROM transactions WHERE id=? FOR UPDATE");$stmt->bind_param('i',$id);$stmt->execute();$t=$stmt->get_result()->fetch_assoc();
  if(!$t||$t['status']!=='disetujui') throw new Exception('Transaksi tidak ditemukan atau bukan peminjaman aktif.');
  $stmt=$conn->prepare("UPDATE transactions SET status='dikembalikan',tanggal_kembali=CURDATE() WHERE id=?");$stmt->bind_param('i',$id);$stmt->execute();
  $book_id=(int)$t['book_id'];$stmt=$conn->prepare("UPDATE books SET stok=stok+1 WHERE id=?");$stmt->bind_param('i',$book_id);$stmt->execute();
  $conn->commit();redirect_pesan('pengembalian.php','Pengembalian berhasil diproses dan stok bertambah satu.');
 }catch(Throwable $e){$conn->rollback();redirect_pesan('pengembalian.php',$e->getMessage());}
}
$judul='Pengembalian Buku';
$rows=$conn->query("SELECT t.*,u.nama,u.nim,b.judul FROM transactions t JOIN users u ON u.id=t.user_id JOIN books b ON b.id=t.book_id WHERE t.status='disetujui' ORDER BY t.tanggal_pinjam ASC");
require '../includes/header.php';?><h3 class="page-title mb-3">Pengembalian Buku</h3><?php flash_message();?>
<div class="card p-3 table-responsive"><table class="table"><thead><tr><th>Mahasiswa</th><th>NIM</th><th>Buku</th><th>Tanggal Pinjam</th><th>Aksi</th></tr></thead><tbody>
<?php if($rows->num_rows===0):?><tr><td colspan="5">Tidak ada buku yang sedang dipinjam.</td></tr><?php endif;?>
<?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['nama'])?></td><td><?=e($r['nim'])?></td><td><?=e($r['judul'])?></td><td><?=e($r['tanggal_pinjam'])?></td><td><form method="post" onsubmit="return confirm('Konfirmasi buku sudah dikembalikan?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="btn btn-sm btn-success">Proses Pengembalian</button></form></td></tr><?php endwhile;?>
</tbody></table></div><?php require '../includes/footer.php';?>
