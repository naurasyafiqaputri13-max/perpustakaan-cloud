<?php
require_once '../auth/cek_session.php';
wajib_role('admin');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die('Koneksi database tidak ditemukan.');
}

$logo_url = '../logo.png';
$nama = $_SESSION['nama'] ?? 'Admin Perpustakaan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    try {
        $db->begin_transaction();

        $stmt = $db->prepare("SELECT book_id,status FROM transactions WHERE id=? FOR UPDATE");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $t = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$t || $t['status'] !== 'disetujui') {
            throw new Exception('Transaksi tidak ditemukan atau bukan peminjaman aktif.');
        }

        $stmt = $db->prepare("UPDATE transactions SET status='dikembalikan',tanggal_kembali=CURDATE() WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        $book_id = (int) $t['book_id'];
        $stmt = $db->prepare("UPDATE books SET stok=stok+1 WHERE id=?");
        $stmt->bind_param('i', $book_id);
        $stmt->execute();
        $stmt->close();

        $db->commit();
        $_SESSION['flash_message'] = 'Pengembalian berhasil diproses dan stok bertambah satu.';
    } catch (Throwable $e) {
        $db->rollback();
        $_SESSION['flash_message'] = $e->getMessage();
    }
    header('Location: pengembalian.php');
    exit;
}

$rows = $db->query("SELECT t.*,u.nama,u.nim,b.judul,b.penulis,b.penerbit
    FROM transactions t
    JOIN users u ON u.id=t.user_id
    JOIN books b ON b.id=t.book_id
    WHERE t.status='disetujui'
    ORDER BY t.tanggal_pinjam ASC");

$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Pengembalian Buku - Panel Pustakawan</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        colors: {
          brand: { navy: '#0d2841', dark: '#132e48', teal: '#089182', 'teal-light': '#dcfce7', cyan: '#5eead4', bg: '#f6f9fc', border: '#e2e8f0', gray: '#64748b' }
        },
        fontFamily: { sans: ['-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'Helvetica', 'Arial', 'sans-serif'] }
      }
    }
  }
</script>
<style>
  body { -webkit-tap-highlight-color: transparent; background-color: #eef2f7; }
  ::-webkit-scrollbar { display: none; }
  * { -ms-overflow-style: none; scrollbar-width: none; }
</style>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet"/></head>
<body class="flex justify-center text-slate-800 antialiased font-sans bg-[#eef2f7]">
<div class="w-full max-w-7xl bg-[#f8faff] min-h-screen pb-10 shadow-2xl relative flex flex-col">
<header class="bg-white px-4 md:px-8 pt-4 pb-3 border-b border-slate-100 flex items-center justify-between sticky top-0 z-30 shadow-sm">
  <div class="flex items-center space-x-3">
    <div class="w-10 h-10 rounded-lg bg-[#0e3b56]/10 flex items-center justify-center text-[#0e3b56] shrink-0 overflow-hidden">
      <img src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="h-8 w-auto object-contain" onerror="this.style.display='none'"/>
    </div>
    <div>
      <h1 class="text-[13px] md:text-base font-bold text-[#0d2841] leading-tight">Panel Pustakawan Perpustakaan Digital</h1>
      <div class="flex items-center space-x-1.5 mt-0.5">
        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
        <p class="text-[10px] md:text-xs text-slate-500 leading-snug">Petugas Aktif: <strong class="text-slate-700 font-semibold"><?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></strong></p>
      </div>
    </div>
  </div>
  <nav class="hidden md:flex items-center space-x-4 text-xs font-semibold">
    <a href="dashboard.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Halaman Utama</a>
    <a href="buku.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Data Buku</a>
    <a href="tambah_buku.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Tambah Buku Baru</a>
    <a href="peminjaman.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Verifikasi</a>
    <a href="pengembalian.php" class="text-[#0c6b61] bg-[#5ce4ce]/25 px-3 py-1.5 rounded-lg">Pengembalian</a>
    <a href="../auth/logout.php" class="text-red-600 hover:bg-red-50 px-3 py-1.5 rounded-lg border border-red-200">Logout</a>
  </nav>
</header>

<main class="p-3.5 md:p-8 space-y-6">
  <?php if ($flash !== ''): ?>
  <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-sm font-medium"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
  <?php endif; ?>

  <div>
    <h2 class="text-base md:text-xl font-bold text-[#0d2841]">Pengembalian Buku</h2>
    <p class="text-xs md:text-sm text-slate-600">Konfirmasi pengembalian buku dan tambah stok.</p>
  </div>

  <?php if (!$rows || $rows->num_rows === 0): ?>
    <div class="text-center text-slate-500 py-12 bg-white rounded-xl border border-slate-200">Tidak ada buku yang sedang dipinjam.</div>
  <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <?php while ($r = $rows->fetch_assoc()): ?>
        <article class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm flex flex-col gap-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1">
              <div class="text-xs font-bold text-[#0e3b56] uppercase">Peminjam</div>
              <div class="font-bold text-slate-800 truncate"><?php echo htmlspecialchars($r['nama'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="text-xs text-slate-500">NIM: <?php echo htmlspecialchars($r['nim'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold flex-shrink-0">Disetujui</span>
          </div>
          <div class="bg-slate-50 rounded-lg p-3 flex flex-col gap-1">
            <div class="font-semibold text-slate-800 leading-snug"><?php echo htmlspecialchars($r['judul'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="text-xs text-slate-500">Pengarang: <?php echo htmlspecialchars($r['penulis'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="text-xs text-slate-500">Penerbit: <?php echo htmlspecialchars($r['penerbit'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="text-xs text-slate-500">Tanggal Pinjam: <?php echo htmlspecialchars($r['tanggal_pinjam'], ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
            <button class="w-full h-11 bg-[#0e3b56] text-white rounded-lg font-semibold text-sm flex items-center justify-center gap-2 shadow-sm hover:bg-[#0d2841] transition-colors" type="submit">
              <span class="material-symbols-outlined text-base">archive</span>Konfirmasi Pengembalian
            </button>
          </form>
        </article>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>

  <footer class="bg-white border-t border-slate-200 mt-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-slate-500 text-sm">
      UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.
    </div>
  </footer>
</main>
</div>
</body>
</html>