<?php
require_once '../auth/cek_session.php';
wajib_role('mahasiswa');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$nama = $_SESSION['nama'] ?? 'Mahasiswa';
$nim  = $_SESSION['nim'] ?? '';

$stmt = $conn->prepare("SELECT nama, nim FROM users WHERE id = ?");
if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($u) {
        $nama = $u['nama'];
        $nim  = $u['nim'];
        $_SESSION['nama'] = $nama;
        $_SESSION['nim']  = $nim;
    }
}

$aktif = (int) ($conn->query("SELECT COUNT(*) c FROM transactions WHERE user_id=$user_id AND status='disetujui'")->fetch_assoc()['c'] ?? 0);
$diajukan = (int) ($conn->query("SELECT COUNT(*) c FROM transactions WHERE user_id=$user_id AND status='diajukan'")->fetch_assoc()['c'] ?? 0);
$dikembalikan = (int) ($conn->query("SELECT COUNT(*) c FROM transactions WHERE user_id=$user_id AND status='dikembalikan'")->fetch_assoc()['c'] ?? 0);

$books = $conn->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 6");

$logo_url = 'logo.png';
$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Beranda Mahasiswa - Perpustakaan Digital</title>
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
  tailwind.config = {
    darkMode: "class",
    theme: {
      extend: {
        colors: {
          "surface-container-high": "#dce9ff",
          "tertiary-fixed": "#82f4fa",
          "on-surface-variant": "#43474d",
          "inverse-primary": "#b0c9e8",
          "on-tertiary": "#ffffff",
          "surface-container": "#e5eeff",
          "surface-dim": "#cbdbf5",
          "on-primary": "#ffffff",
          "on-tertiary-fixed": "#002021",
          "primary-fixed": "#d1e4ff",
          "secondary": "#006781",
          "secondary-container": "#7bdbff",
          "surface-container-lowest": "#ffffff",
          "on-secondary-container": "#006078",
          "on-primary-container": "#7991af",
          "on-background": "#0b1c30",
          "outline": "#74777e",
          "primary-container": "#0f2942",
          "on-tertiary-container": "#0b9ea4",
          "on-tertiary-fixed-variant": "#004f52",
          "on-error-container": "#93000a",
          "inverse-on-surface": "#eaf1ff",
          "surface-bright": "#f8f9ff",
          "surface-variant": "#d3e4fe",
          "secondary-fixed-dim": "#71d3f6",
          "outline-variant": "#c3c6ce",
          "surface": "#f8f9ff",
          "on-error": "#ffffff",
          "on-secondary": "#ffffff",
          "on-surface": "#0b1c30",
          "on-secondary-fixed-variant": "#004d61",
          "tertiary-fixed-dim": "#63d7dd",
          "error-container": "#ffdad6",
          "tertiary-container": "#002d2f",
          "surface-container-highest": "#d3e4fe",
          "background": "#f8f9ff",
          "surface-container-low": "#eff4ff",
          "on-secondary-fixed": "#001f29",
          "secondary-fixed": "#b9eaff",
          "surface-tint": "#49607c",
          "on-primary-fixed": "#011d35",
          "primary": "#001428",
          "primary-fixed-dim": "#b0c9e8",
          "tertiary": "#001618",
          "inverse-surface": "#213145",
          "on-primary-fixed-variant": "#314863",
          "error": "#ba1a1a"
        },
        borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
        spacing: { "space-xs": "0.25rem", "space-sm": "0.5rem", "space-md": "0.75rem", "space-lg": "1rem", "space-xl": "1.5rem", "gutter": "1rem", "margin": "1rem" },
        fontFamily: { "body-md": ["Plus Jakarta Sans"], "label-lg": ["Plus Jakarta Sans"], "headline-xl": ["Plus Jakarta Sans"], "body-lg": ["Plus Jakarta Sans"], "headline-md": ["Plus Jakarta Sans"], "body-sm": ["Plus Jakarta Sans"], "label-sm": ["Plus Jakarta Sans"], "headline-lg": ["Plus Jakarta Sans"], "label-md": ["Plus Jakarta Sans"] },
        fontSize: { "body-md": ["14px", { "lineHeight": "20px", "fontWeight": "400" }], "label-lg": ["14px", { "lineHeight": "20px", "fontWeight": "600" }], "headline-xl": ["30px", { "lineHeight": "38px", "fontWeight": "700" }], "body-lg": ["16px", { "lineHeight": "24px", "fontWeight": "400" }], "headline-md": ["18px", { "lineHeight": "26px", "fontWeight": "600" }], "body-sm": ["12px", { "lineHeight": "18px", "fontWeight": "400" }], "label-sm": ["11px", { "lineHeight": "14px", "letterSpacing": "0.025em", "fontWeight": "700" }], "headline-lg": ["22px", { "lineHeight": "30px", "fontWeight": "700" }], "label-md": ["12px", { "lineHeight": "16px", "fontWeight": "600" }] }
      }
    }
  };
</script>
<style>
  ::-webkit-scrollbar { display: none; }
  * { -ms-overflow-style: none; scrollbar-width: none; -webkit-tap-highlight-color: transparent; }
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
</style>
</head>
<body class="font-body-md bg-background text-on-surface min-h-screen flex flex-col">

<header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md px-5 py-3.5 border-b border-slate-100 flex items-center justify-between shadow-xs">
  <div class="max-w-7xl mx-auto w-full flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo Perpustakaan Digital" class="h-8 w-auto object-contain" onerror="this.style.display='none'"/>
      <h1 class="text-base font-bold text-[#1A384C] tracking-tight">Perpustakaan Digital</h1>
    </div>
    <div class="flex items-center gap-3">
      <a href="../auth/logout.php" class="p-2 text-slate-500 hover:text-slate-700 transition" title="Logout">
        <svg class="w-6 h-6 fill-none stroke-currentColor stroke-2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
      <a href="profil.php" class="w-9 h-9 rounded-full ring-2 ring-teal-500/30 overflow-hidden bg-slate-200 flex items-center justify-center text-slate-600 font-bold" title="<?php echo htmlspecialchars($nama . ' (' . $nim . ')', ENT_QUOTES, 'UTF-8'); ?>"><?php echo strtoupper(substr($nama, 0, 2)); ?></a>
    </div>
  </div>
</header>
<nav class="hidden md:flex w-full bg-white border-b border-slate-200 px-6 py-2 items-center gap-6 text-sm font-medium text-slate-600 max-w-7xl mx-auto">
  <a class="text-[#0E7079] font-bold" href="dashboard.php">Beranda</a>
  <a class="hover:text-[#0E7079]" href="katalog.php">Katalog</a>
  <a class="hover:text-[#0E7079]" href="peminjaman.php">Peminjaman</a>
  <a class="hover:text-[#0E7079]" href="riwayat.php">Riwayat</a>
  <a class="hover:text-[#0E7079]" href="profil.php">Profil</a>
  <a class="hover:text-rose-600 ml-auto" href="../auth/logout.php">Logout</a>
</nav>

<main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col gap-6">
<?php if ($flash !== ''): ?>
<div class="rounded-lg bg-secondary-container/40 text-on-secondary-container p-3 text-sm font-medium">
  <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php endif; ?>

<section class="bg-surface-container-lowest rounded-xl p-6 shadow-sm flex flex-col gap-3">
  <div class="inline-flex items-center gap-2 bg-secondary-fixed/40 text-on-secondary-fixed-variant px-3 py-1.5 rounded-full w-fit">
    <span class="w-2 h-2 rounded-full bg-secondary"></span>
    <span class="text-label-sm font-label-sm uppercase tracking-wider font-semibold">Status Keanggotaan Aktif</span>
  </div>
  <div>
    <h2 class="text-headline-xl font-headline-xl text-on-surface leading-snug">Selamat Datang,<br/><?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>!</h2>
    <p class="text-on-surface-variant text-body-md mt-1.5">Jelajahi katalog buku dan pantau status pinjaman Anda.</p>
  </div>
</section>

<section class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
  <article class="bg-surface-container-lowest rounded-xl p-5 border border-surface-container shadow-sm flex flex-col justify-between">
    <div class="flex items-start justify-between">
      <span class="text-label-md font-label-md text-on-surface">Sedang Dipinjam</span>
      <div class="w-8 h-8 rounded-xl bg-secondary-fixed/40 flex items-center justify-center text-secondary">
        <span class="material-symbols-outlined text-[18px]">menu_book</span>
      </div>
    </div>
    <div class="my-1">
      <span class="text-headline-xl font-headline-xl text-primary"><?php echo $aktif; ?></span>
      <span class="text-body-sm font-body-sm text-on-surface-variant ml-1">Buku</span>
    </div>
  </article>
  <article class="bg-surface-container-lowest rounded-xl p-5 border border-surface-container shadow-sm flex flex-col justify-between">
    <div class="flex items-start justify-between">
      <span class="text-label-md font-label-md text-on-surface">Menunggu Persetujuan</span>
      <div class="w-8 h-8 rounded-xl bg-secondary-fixed/40 flex items-center justify-center text-secondary">
        <span class="material-symbols-outlined text-[18px]">schedule</span>
      </div>
    </div>
    <div class="my-1">
      <span class="text-headline-xl font-headline-xl text-primary"><?php echo $diajukan; ?></span>
      <span class="text-body-sm font-body-sm text-on-surface-variant ml-1">Pengajuan</span>
    </div>
  </article>
  <article class="bg-surface-container-lowest rounded-xl p-5 border border-surface-container shadow-sm flex flex-col justify-between">
    <div class="flex items-start justify-between">
      <span class="text-label-md font-label-md text-on-surface">Telah Dikembalikan</span>
      <div class="w-8 h-8 rounded-xl bg-secondary-fixed/40 flex items-center justify-center text-secondary">
        <span class="material-symbols-outlined text-[18px]">task_alt</span>
      </div>
    </div>
    <div class="my-1">
      <span class="text-headline-xl font-headline-xl text-primary"><?php echo $dikembalikan; ?></span>
      <span class="text-body-sm font-body-sm text-on-surface-variant ml-1">Buku</span>
    </div>
  </article>
</section>

<section>
  <div class="flex items-center justify-between mb-4">
    <div>
      <h3 class="text-headline-lg font-headline-lg text-on-surface">Katalog Buku</h3>
      <p class="text-body-sm font-body-sm text-on-surface-variant mt-0.5">Daftar koleksi yang tersedia.</p>
    </div>
    <a class="text-label-md font-label-md text-secondary hover:underline" href="katalog.php">Lihat Semua →</a>
  </div>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if ($books): while ($b = $books->fetch_assoc()): ?>
    <article class="bg-surface-container-lowest rounded-xl p-5 border border-surface-container shadow-sm flex flex-col gap-3">
      <div>
        <h4 class="text-headline-md font-headline-md text-on-surface"><?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?></h4>
        <div class="text-body-sm font-body-sm text-on-surface-variant mt-0.5"><?php echo htmlspecialchars($b['penulis'], ENT_QUOTES, 'UTF-8'); ?></div>
      </div>
      <div class="flex items-center justify-between">
        <span class="text-body-sm font-body-sm text-on-surface-variant">Stok: <?php echo (int)$b['stok']; ?></span>
        <a class="bg-primary-container text-on-primary hover:bg-primary font-label-md text-label-md py-2 px-3 rounded-xl transition-colors" href="konfirmasi_pinjam.php?book_id=<?php echo (int)$b['id']; ?>">Pinjam Buku</a>
      </div>
    </article>
    <?php endwhile; endif; ?>
  </div>
</section>
</main>

<footer class="bg-surface-container-lowest border-t border-surface-container mt-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-on-surface-variant text-body-sm font-body-sm">
    UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.
  </div>
</footer>
</body>
</html>