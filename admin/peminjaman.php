<?php
require_once '../auth/cek_session.php'; wajib_role('admin');
require_once '../config/koneksi.php'; require_once '../includes/fungsi.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 cek_csrf(); $id=(int)($_POST['id']??0); $aksi=$_POST['aksi']??'';
 try {
  $conn->begin_transaction();
  $stmt=$conn->prepare("SELECT book_id,status FROM transactions WHERE id=? FOR UPDATE");$stmt->bind_param('i',$id);$stmt->execute();$t=$stmt->get_result()->fetch_assoc();
  if(!$t || $t['status']!=='diajukan') throw new Exception('Transaksi tidak ditemukan atau sudah diproses.');
  if($aksi==='setujui'){
   $book_id=(int)$t['book_id'];$stmt=$conn->prepare("UPDATE books SET stok=stok-1 WHERE id=? AND stok>0");$stmt->bind_param('i',$book_id);$stmt->execute();
   if($stmt->affected_rows!==1) throw new Exception('Stok buku habis. Pengajuan tidak dapat disetujui.');
   $stmt=$conn->prepare("UPDATE transactions SET status='disetujui',tanggal_pinjam=CURDATE() WHERE id=?");$stmt->bind_param('i',$id);$stmt->execute();
  } elseif($aksi==='tolak') {
   $stmt=$conn->prepare("UPDATE transactions SET status='ditolak' WHERE id=?");$stmt->bind_param('i',$id);$stmt->execute();
  } else throw new Exception('Aksi tidak valid.');
  $conn->commit(); redirect_pesan('peminjaman.php','Pengajuan berhasil diproses.');
 } catch(Throwable $e){$conn->rollback();redirect_pesan('peminjaman.php',$e->getMessage());}
}
$judul='Verifikasi Peminjaman';
$rows=$conn->query("SELECT t.*,u.nama,u.nim,b.judul FROM transactions t JOIN users u ON u.id=t.user_id JOIN books b ON b.id=t.book_id WHERE t.status='diajukan' ORDER BY t.tanggal_pengajuan ASC");
require '../includes/header.php';?><h3 class="page-title mb-3">Verifikasi Peminjaman</h3><?php flash_message();?>
<div class="card p-3 table-responsive"><table class="table align-middle"><thead><tr><th>Mahasiswa</th><th>NIM</th><th>Buku</th><th>Tanggal Pengajuan</th><th>Aksi</th></tr></thead><tbody>
<?php if($rows->num_rows===0):?><tr><td colspan="5">Tidak ada pengajuan menunggu.</td></tr><?php endif;?>
<?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['nama'])?></td><td><?=e($r['nim'])?></td><td><?=e($r['judul'])?></td><td><?=e($r['tanggal_pengajuan'])?></td><td class="text-nowrap">
<?php foreach(['setujui'=>'success','tolak'=>'danger'] as $aksi=>$warna):?><form method="post" class="d-inline" onsubmit="return confirm('<?= $aksi==='setujui'?'Setujui':'Tolak' ?> pengajuan ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="aksi" value="<?=$aksi?>"><button class="btn btn-sm btn-<?=$warna?>"><?=$aksi==='setujui'?'Setujui':'Tolak'?></button></form><?php endforeach;?>
</td></tr><?php endwhile;?></tbody></table></div><?php require '../includes/footer.php';?>
