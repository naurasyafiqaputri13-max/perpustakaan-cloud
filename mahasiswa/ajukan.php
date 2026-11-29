<?php
require_once '../auth/cek_session.php';
wajib_role('mahasiswa');

require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: katalog.php');
    exit;
}

$user_id = (int) ($_SESSION['user_id'] ?? ($_POST['user_id'] ?? 0));
$book_id = (int) ($_POST['book_id'] ?? $_POST['buku_id'] ?? 0);

// Cek stok
$stmt = $conn->prepare("SELECT stok FROM books WHERE id=?");
$stmt->bind_param('i', $book_id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row || (int)$row['stok'] < 1) {
    $_SESSION['flash_message'] = 'Stok buku tidak tersedia.';
    header('Location: katalog.php');
    exit;
}

// Cek pengajuan aktif duplikat
$stmt = $conn->prepare("SELECT id FROM transactions WHERE user_id=? AND book_id=? AND status IN ('diajukan','disetujui')");
$stmt->bind_param('ii', $user_id, $book_id);
$stmt->execute();
$ada = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($ada) {
    $_SESSION['flash_message'] = 'Anda masih memiliki pengajuan/peminjaman aktif untuk buku ini.';
    header('Location: riwayat.php');
    exit;
}

$stmt = $conn->prepare("INSERT INTO transactions (user_id, book_id, status, tanggal_pengajuan) VALUES (?, ?, 'diajukan', NOW())");
$stmt->bind_param('ii', $user_id, $book_id);
if ($stmt->execute()) {
    $_SESSION['flash_message'] = 'Pengajuan peminjaman berhasil dikirim.';
} else {
    $_SESSION['flash_message'] = 'Gagal mengirim pengajuan.';
}
$stmt->close();

header('Location: riwayat.php');
exit;
?>