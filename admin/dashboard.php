<?php
require_once '../auth/cek_session.php';
wajib_role('admin');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    die("Koneksi database tidak ditemukan.");
}

$logo_url = '../logo.png';
$nama = $_SESSION['nama'] ?? 'Admin Perpustakaan';

$total_buku = (int) (($db->query("SELECT COUNT(*) AS c FROM books")->fetch_assoc()['c'] ?? 0));
$total_anggota = (int) (($db->query("SELECT COUNT(*) AS c FROM users WHERE LOWER(role) = 'mahasiswa'")->fetch_assoc()['c'] ?? 0));
$aktif = (int) (($db->query("SELECT COUNT(*) AS c FROM transactions WHERE status = 'disetujui'")->fetch_assoc()['c'] ?? 0));
$pending = (int) (($db->query("SELECT COUNT(*) AS c FROM transactions WHERE status = 'diajukan'")->fetch_assoc()['c'] ?? 0));

$pengajuan = $db->query("SELECT t.id, u.nama, u.nim, b.judul, t.tanggal_pengajuan
    FROM transactions t
    JOIN users u ON u.id = t.user_id
    JOIN books b ON b.id = t.book_id
    WHERE t.status = 'diajukan'
    ORDER BY t.id DESC
    LIMIT 10");

$sirkulasi = $db->query("SELECT t.id, u.nama, u.nim, b.judul, t.tanggal_pinjam
    FROM transactions t
    JOIN users u ON u.id = t.user_id
    JOIN books b ON b.id = t.book_id
    WHERE t.status = 'disetujui'
    ORDER BY t.id DESC
    LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Panel Pustakawan Perpustakaan Digital</title>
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
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet"/>
<style>
  body { -webkit-tap-highlight-color: transparent; background-color: #eef2f7; }
  ::-webkit-scrollbar { display: none; }
  * { -ms-overflow-style: none; scrollbar-width: none; }
</style>
</head>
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
        <p class="text-[10px] md:text-xs text-slate-500 leading-snug">
          Petugas Aktif: <strong class="text-slate-700 font-semibold"><?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?></strong>
        </p>
      </div>
    </div>
  </div>
  <nav class="hidden md:flex items-center space-x-4 text-xs font-semibold">
    <a href="dashboard.php" class="text-[#0c6b61] bg-[#5ce4ce]/25 px-3 py-1.5 rounded-lg">Halaman Utama</a>
    <a href="buku.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Data Buku</a>
    <a href="tambah_buku.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Tambah Buku Baru</a>
    <a href="peminjaman.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Verifikasi</a>
    <a href="pengembalian.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Pengembalian</a>
    <a href="../auth/logout.php" class="text-red-600 hover:bg-red-50 px-3 py-1.5 rounded-lg border border-red-200">Logout</a>
  </nav>
</header>

<main class="p-3.5 md:p-8 space-y-6">
  <section class="bg-white rounded-2xl p-4 md:p-6 border border-slate-200/80 shadow-sm">
    <div class="flex items-center justify-between text-[11px] mb-2">
      <div class="inline-flex items-center px-2.5 py-0.5 rounded-full text-emerald-800 bg-[#cbf3d2] font-semibold">
        Sistem Aktif & Terhubung
      </div>
    </div>
    <h2 class="text-base md:text-xl font-bold text-[#0d2841] mt-1">
      Selamat Bertugas, <?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>
    </h2>
    <p class="text-xs md:text-sm text-slate-600 mt-1 leading-relaxed">
      Pantau katalog buku, verifikasi pengajuan peminjaman mahasiswa, dan kelola pengembalian buku.
    </p>
  </section>

  <section class="space-y-3">
    <h3 class="font-bold text-xs md:text-sm text-[#0f2d42]">Ringkasan Statistik Pustaka</h3>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 md:gap-4">
      <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
        <div class="text-2xl font-bold text-slate-900"><?php echo $total_buku; ?></div>
        <div class="text-xs font-bold text-slate-800 mt-1">Total Judul Buku</div>
      </div>
      <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
        <div class="text-2xl font-bold text-slate-900"><?php echo $total_anggota; ?></div>
        <div class="text-xs font-bold text-slate-800 mt-1">Anggota Terdaftar</div>
      </div>
      <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
        <div class="text-2xl font-bold text-slate-900"><?php echo $aktif; ?></div>
        <div class="text-xs font-bold text-slate-800 mt-1">Peminjaman Aktif</div>
      </div>
      <div class="bg-amber-50 rounded-xl p-4 border border-amber-300 shadow-sm">
        <div class="text-2xl font-bold text-[#b45309]"><?php echo $pending; ?></div>
        <div class="text-xs font-bold text-slate-800 mt-1">Menunggu Verifikasi</div>
      </div>
    </div>
  </section>

  <section class="space-y-3">
    <h3 class="font-bold text-xs md:text-sm text-[#0f2d42]">Menu Cepat Sirkulasi</h3>
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
      <a href="peminjaman.php" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-blue-400 transition-colors shadow-sm block">
        <div class="font-bold text-xs text-slate-800">Verifikasi Pinjam</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Proses pengajuan masuk</div>
      </a>
      <a href="pengembalian.php" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-blue-400 transition-colors shadow-sm block">
        <div class="font-bold text-xs text-slate-800">Konfirmasi Pengembalian</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Kembalikan buku & tambah stok</div>
      </a>
      <a href="tambah_buku.php" class="bg-white p-4 rounded-xl border border-slate-200 hover:border-blue-400 transition-colors shadow-sm block">
        <div class="font-bold text-xs text-slate-800">Tambah Buku Baru</div>
        <div class="text-[11px] text-slate-400 mt-0.5">Input koleksi pustaka</div>
      </a>
    </div>
  </section>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <section class="bg-white rounded-2xl p-4 md:p-5 border border-slate-200 shadow-sm space-y-3">
      <div class="flex items-center justify-between">
        <div>
          <h3 class="text-xs md:text-sm font-bold text-[#0d2841]">Pengajuan Peminjaman Terbaru</h3>
          <p class="text-[11px] text-slate-500">Perlu Verifikasi & Persetujuan</p>
        </div>
        <a href="peminjaman.php" class="text-xs font-bold text-[#0d2841] hover:underline">Lihat Semua →</a>
      </div>

      <?php if (!$pengajuan || $pengajuan->num_rows === 0): ?>
        <div class="text-xs text-slate-500">Tidak ada pengajuan menunggu.</div>
      <?php else: ?>
        <?php while ($p = $pengajuan->fetch_assoc()): ?>
          <div class="border border-slate-200 rounded-xl p-3 space-y-2">
            <div class="flex items-center justify-between">
              <div>
                <div class="font-bold text-xs text-[#0d2841]"><?php echo htmlspecialchars($p['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="text-[10px] text-slate-500">NIM: <?php echo htmlspecialchars($p['nim'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
              </div>
              <span class="text-[9px] text-slate-500"><?php echo htmlspecialchars($p['tanggal_pengajuan'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="text-[11px] text-slate-700 font-medium"><?php echo htmlspecialchars($p['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="grid grid-cols-2 gap-2 pt-1">
              <form method="post" action="peminjaman.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string) csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                <input type="hidden" name="aksi" value="setujui">
                <button class="w-full py-1.5 bg-[#0d5952] text-white rounded-lg text-[10.5px] font-bold" type="submit">Setujui</button>
              </form>
              <form method="post" action="peminjaman.php">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars((string) csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                <input type="hidden" name="aksi" value="tolak">
                <button class="w-full py-1.5 border border-red-300 text-red-600 rounded-lg text-[10.5px] font-bold" type="submit">Tolak</button>
              </form>
            </div>
          </div>
        <?php endwhile; ?>
      <?php endif; ?>
    </section>

    <section class="bg-white rounded-2xl p-4 md:p-5 border border-slate-200 shadow-sm space-y-3">
      <div>
        <h3 class="text-xs md:text-sm font-bold text-[#0d2841]">Status Sirkulasi Aktif</h3>
        <p class="text-[11px] text-slate-500">Daftar buku yang sedang dipinjam mahasiswa</p>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-[11px]">
          <thead>
            <tr class="border-b border-slate-100 text-slate-400 font-bold uppercase text-[9px]">
              <th class="py-2 pr-2">Peminjam</th>
              <th class="py-2 px-2">Judul</th>
              <th class="py-2 pl-2">Tgl Pinjam</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php if (!$sirkulasi || $sirkulasi->num_rows === 0): ?>
              <tr><td colspan="3" class="py-3 text-slate-500">Tidak ada sirkulasi aktif.</td></tr>
            <?php else: ?>
              <?php while ($s = $sirkulasi->fetch_assoc()): ?>
                <tr>
                  <td class="py-2 pr-2 font-medium text-slate-700"><?php echo htmlspecialchars($s['nama'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                  <td class="py-2 px-2 text-slate-600"><?php echo htmlspecialchars($s['judul'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                  <td class="py-2 pl-2 text-slate-500"><?php echo htmlspecialchars($s['tanggal_pinjam'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
              <?php endwhile; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</main>
</div>
</body>
</html>