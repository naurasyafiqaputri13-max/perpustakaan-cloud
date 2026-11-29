<?php
require_once '../auth/cek_session.php';
wajib_role('mahasiswa');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';

$book_id = (int) ($_GET['book_id'] ?? 0);
if ($book_id < 1) {
    $book_id = 1;
}
$stmt = $conn->prepare("SELECT * FROM books WHERE id=?");
$stmt->bind_param('i', $book_id);
$stmt->execute();
$book = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$book) {
    header('Location: katalog.php');
    exit;
}

$nama = $_SESSION['nama'] ?? '';
$nim = $_SESSION['nim'] ?? '';
$logo_url = 'logo.png';
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"/><meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" name="viewport"/><meta content="mobile_tab" name="shell-type"/><link href="https://fonts.googleapis.com" rel="preconnect"/><link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/><script src="https://cdn.tailwindcss.com"></script><script id="tailwind-config">tailwind.config = { darkMode: "class", theme: { extend: { colors: { "surface-container-high": "#dce9ff", "on-tertiary-fixed-variant": "#004f52", "secondary": "#006781", "inverse-primary": "#b0c9e8", "on-surface": "#0b1c30", "tertiary-fixed-dim": "#63d7dd", "on-secondary-container": "#006078", "tertiary-container": "#002d2f", "primary-fixed": "#d1e4ff", "surface-container-highest": "#d3e4fe", "on-primary-fixed-variant": "#314863", "on-surface-variant": "#43474d", "primary": "#001428", "on-secondary": "#ffffff", "on-secondary-fixed-variant": "#004d61", "on-tertiary-fixed": "#002021", "secondary-fixed": "#b9eaff", "on-primary": "#ffffff", "tertiary-fixed": "#82f4fa", "surface": "#f8f9ff", "outline": "#74777e", "on-error": "#ffffff", "on-error-container": "#93000a", "surface-bright": "#f8f9ff", "surface-container-low": "#eff4ff", "primary-container": "#0f2942", "secondary-fixed-dim": "#71d3f6", "primary-fixed-dim": "#b0c9e8", "error": "#ba1a1a", "error-container": "#ffdad6", "tertiary": "#001618", "inverse-surface": "#213145", "on-background": "#0b1c30", "surface-container-lowest": "#ffffff", "surface-variant": "#d3e4fe", "on-primary-fixed": "#011d35", "surface-dim": "#cbdbf5", "on-tertiary-container": "#0b9ea4", "secondary-container": "#7bdbff", "surface-container": "#e5eeff", "inverse-on-surface": "#eaf1ff", "on-primary-container": "#7991af", "background": "#f8f9ff", "on-tertiary": "#ffffff", "surface-tint": "#49607c", "outline-variant": "#c3c6ce", "on-secondary-fixed": "#001f29" }, borderRadius: { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" }, spacing: { "space-xs": "0.25rem", "space-sm": "0.5rem", "space-xl": "1.5rem", "gutter": "1rem", "margin": "1rem", "space-md": "0.75rem", "space-lg": "1rem" }, fontFamily: { "headline-lg": ["Plus Jakarta Sans"], "label-sm": ["Plus Jakarta Sans"], "body-md": ["Plus Jakarta Sans"], "body-lg": ["Plus Jakarta Sans"], "label-md": ["Plus Jakarta Sans"], "body-sm": ["Plus Jakarta Sans"], "headline-xl": ["Plus Jakarta Sans"], "label-lg": ["Plus Jakarta Sans"], "headline-md": ["Plus Jakarta Sans"] }, fontSize: { "headline-lg": ["22px", { "lineHeight": "30px", "fontWeight": "700" }], "label-sm": ["11px", { "lineHeight": "14px", "letterSpacing": "0.025em", "fontWeight": "700" }], "body-md": ["14px", { "lineHeight": "20px", "fontWeight": "400" }], "body-lg": ["16px", { "lineHeight": "24px", "fontWeight": "400" }], "label-md": ["12px", { "lineHeight": "16px", "fontWeight": "600" }], "body-sm": ["12px", { "lineHeight": "18px", "fontWeight": "400" }], "headline-xl": ["30px", { "lineHeight": "38px", "fontWeight": "700" }], "label-lg": ["14px", { "lineHeight": "20px", "fontWeight": "600" }], "headline-md": ["18px", { "lineHeight": "26px", "fontWeight": "600" }] } } } };</script><style>@layer base{html,body{width:100vw;margin:0;padding:0;}body{overscroll-behavior:none;}.pb-safe{padding-bottom:env(safe-area-inset-bottom,0px);}.pt-safe{padding-top:env(safe-area-inset-top,0px);}main>:first-child{margin-top:0!important;}main>:last-child{margin-bottom:0!important;}}::-webkit-scrollbar{display:none;}</style><link rel="stylesheet" href="ui.css"/></head><body class="bg-surface font-body-md text-on-surface flex flex-col min-h-screen"><header class="fixed top-0 w-full z-50 pt-safe bg-surface/80 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-16 px-gutter flex items-center justify-between"><div class="flex items-center gap-space-sm"><img src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo Perpustakaan Digital" class="h-8 w-auto object-contain" onerror="this.style.display='none'"/><div class="flex flex-col"><span class="font-label-lg text-label-lg text-on-surface leading-tight">Perpustakaan Digital</span><span class="font-label-sm text-label-sm text-secondary font-medium tracking-tight">Sirkulasi Akademik</span></div></div><div class="flex items-center gap-space-sm"><a href="../auth/logout.php" class="w-10 h-10 rounded-full flex items-center justify-center text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined text-[22px]">logout</span></a></div></div></header>
<nav class="hidden md:flex w-full bg-white border-b border-slate-200 px-6 py-2 items-center gap-6 text-sm font-medium text-slate-600 max-w-[1200px] mx-auto"><a class="hover:text-[#0E7079]" href="dashboard.php">Beranda</a><a class="hover:text-[#0E7079]" href="katalog.php">Katalog</a><a class="hover:text-[#0E7079]" href="konfirmasi_pinjam.php?book_id=<?php echo (int)$book['id']; ?>">Peminjaman</a><a class="hover:text-[#0E7079]" href="riwayat.php">Riwayat</a><a class="hover:text-[#0E7079]" href="profil.php">Profil</a><a class="hover:text-rose-600 ml-auto" href="../auth/logout.php">Logout</a></nav>
<main class="flex-1 flex flex-col relative w-full px-gutter pt-16 pb-28 bg-surface"><div class="flex flex-col w-full gap-y-space-lg max-w-[440px] md:max-w-[1200px] mx-auto">
<!-- 1. BREADCRUMB & STATUS SISTEM SIRKULASI -->
<div class="flex flex-col gap-y-space-sm pt-space-xs">
<div class="flex items-center gap-1.5 overflow-x-auto whitespace-nowrap text-on-surface-variant font-label-sm text-label-sm">
<span class="hover:text-primary transition-colors">Portal Mahasiswa</span>
<span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
<span class="hover:text-primary transition-colors">Katalog Buku</span>
<span class="material-symbols-outlined text-[14px] text-outline">chevron_right</span>
<span class="font-bold text-secondary">Pengajuan Peminjaman</span>
</div>
<div class="inline-flex items-center gap-2 self-start px-2.5 py-1 rounded-full bg-surface-container-high/70 text-on-tertiary-fixed-variant">
<span class="w-2 h-2 rounded-full bg-on-tertiary-container animate-pulse"></span>
<span class="font-label-sm text-label-sm uppercase tracking-wider font-semibold">STATUS SERVER SIRKULASI: Sistem Otomasi Aktif (Online)</span>
</div>
<div class="flex flex-col gap-0.5 mt-1">
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Form Pengajuan Peminjaman Buku</h1>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">Periksa kembali rincian data buku dan ketentuan sirkulasi akademik sebelum mengirimkan permohonan peminjaman mandiri.</p>
</div>
</div>
<!-- 2. KARTU BUKU YANG DIPILIH -->
<div class="flex flex-col bg-surface-container-lowest rounded-xl p-space-lg shadow-sm gap-y-space-md">
<div class="flex items-center justify-between gap-2 pb-space-sm bg-surface-container-low/50 -mx-space-lg -mt-space-lg p-space-lg rounded-t-xl">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-lg bg-primary-container text-on-primary flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">menu_book</span></div>
<span class="font-label-lg text-label-lg text-on-surface">Buku yang Dipilih</span>
</div>
<span class="px-2.5 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm"><?php echo htmlspecialchars($book['penerbit'] ?: 'Umum', ENT_QUOTES, 'UTF-8'); ?></span>
</div>
<div class="flex items-center justify-between px-3 py-2 rounded-lg bg-surface-container-high/60 text-on-surface">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-secondary text-[18px]">shelves</span>
<span class="font-label-sm text-label-sm tracking-wide text-secondary uppercase font-bold">LOKASI PENYIMPANAN:</span>
</div>
<span class="font-label-md text-label-md font-bold text-primary">Rak <?php echo htmlspecialchars($book['penerbit'] ? 'TI-04-B' : '-', ENT_QUOTES, 'UTF-8'); ?></span>
</div>
<div class="flex gap-space-md items-start">
<div class="w-24 h-32 rounded-lg overflow-hidden shrink-0 shadow-sm bg-surface-container flex items-center justify-center">
<span class="material-symbols-outlined text-[40px] text-outline">menu_book</span>
</div>
<div class="flex flex-col min-w-0 flex-1 gap-1">
<h2 class="font-headline-md text-headline-md text-on-surface leading-snug line-clamp-2"><?php echo htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8'); ?></h2>
<div class="flex items-center gap-1 text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[16px]">person</span>
<span class="truncate"><?php echo htmlspecialchars($book['penulis'], ENT_QUOTES, 'UTF-8'); ?></span>
</div>
<div class="inline-flex items-center gap-1.5 self-start mt-1 px-2 py-0.5 rounded-full bg-surface-container text-on-tertiary-fixed-variant font-label-sm text-label-sm">
<span class="w-1.5 h-1.5 rounded-full bg-on-tertiary-container"></span>
<span>Tersedia <?php echo (int)$book['stok']; ?> Eksemplar</span>
</div>
</div>
</div>
<div class="flex flex-col bg-surface-container-low rounded-lg p-3 gap-y-2 text-body-sm">
<div class="flex justify-between items-center py-1">
<span class="text-on-surface-variant font-body-sm">Nomor ISBN / ISSN</span>
<span class="font-label-sm text-label-sm text-on-surface font-semibold">-</span>
</div>
<div class="flex justify-between items-center py-1">
<span class="text-on-surface-variant font-body-sm">Penerbit</span>
<span class="font-label-sm text-label-sm text-on-surface text-right"><?php echo htmlspecialchars($book['penerbit'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span>
</div>
<div class="flex justify-between items-center py-1">
<span class="text-on-surface-variant font-body-sm">Tahun Terbit</span>
<span class="font-label-sm text-label-sm text-on-surface"><?php echo htmlspecialchars($book['tahun_terbit'], ENT_QUOTES, 'UTF-8'); ?></span>
</div>
</div>
<div class="flex items-center justify-between pt-1">
<a class="inline-flex items-center gap-1 text-secondary font-label-md text-label-md hover:underline" href="katalog.php">
<span class="material-symbols-outlined text-[16px]">arrow_back</span>
<span>Pilih Koleksi Buku Lainnya</span>
</a>
</div>
<div class="flex items-center justify-between p-3 rounded-lg bg-surface-container-high/50 text-on-surface mt-1">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm font-bold uppercase tracking-wider text-secondary">Sisa Kuota Peminjaman Anda</span>
<span class="font-headline-md text-headline-md font-bold text-primary">2 dari 3 Buku Aktif</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Masih dapat meminjam 1 buku lagi.</span>
</div>
</div>
</div>
<!-- 3. BAGIAN FORMULIR PEMINJAMAN KOLEKSI -->
<form action="ajukan.php" class="flex flex-col bg-surface-container-lowest rounded-xl p-space-lg shadow-sm gap-y-space-md" id="formPeminjaman" method="POST">
<input name="buku_id" type="hidden" value="<?php echo (int)$book['id']; ?>"/>
<input name="user_id" type="hidden" value="<?php echo (int)($_SESSION['user_id'] ?? 0); ?>"/>
<input name="nim" type="hidden" value="<?php echo htmlspecialchars($nim, ENT_QUOTES, 'UTF-8'); ?>"/>
<div class="flex items-start justify-between gap-2 pb-space-sm bg-surface-container-low/50 -mx-space-lg -mt-space-lg p-space-lg rounded-t-xl">
<div class="flex items-center gap-2">
<div class="w-8 h-8 rounded-lg bg-secondary text-on-secondary flex items-center justify-center"><span class="material-symbols-outlined text-[18px]">assignment</span></div>
<div class="flex flex-col">
<h2 class="font-label-lg text-label-lg text-on-surface">Formulir Peminjaman Koleksi</h2>
<span class="font-label-sm text-label-sm text-on-surface-variant">Sirkulasi Otomatis Data Akademik Terpadu</span>
</div>
</div>
<span class="px-2 py-0.5 rounded-full bg-surface-container-highest text-on-primary-fixed-variant font-label-sm text-label-sm flex items-center gap-1">
<span class="material-symbols-outlined text-[12px] text-secondary">verified</span>
<span>SSO Terverifikasi</span>
</span>
</div>
<div class="flex flex-col gap-y-space-sm">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface font-semibold">Identitas Anggota Pustaka</span>
<span class="font-label-sm text-label-sm text-on-surface-variant flex items-center gap-0.5"><span class="material-symbols-outlined text-[13px]">lock</span>Data Otomatis Terkunci</span>
</div>
<div class="flex flex-col gap-1">
<label class="font-label-sm text-label-sm text-on-surface-variant" for="nama_mahasiswa">Nama Lengkap Mahasiswa</label>
<div class="flex items-center px-3 h-11 rounded-lg bg-surface-container-low text-on-surface">
<span class="material-symbols-outlined text-outline text-[18px] mr-2">person</span>
<input class="w-full bg-transparent font-label-lg text-label-lg text-on-surface focus:outline-none cursor-not-allowed" id="nama_mahasiswa" name="nama_mahasiswa" readonly="" type="text" value="<?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"/>
</div>
</div>
<div class="flex flex-col gap-1">
<label class="font-label-sm text-label-sm text-on-surface-variant" for="nim_display">Nomor Induk Mahasiswa (NIM)</label>
<div class="flex items-center px-3 h-11 rounded-lg bg-surface-container-low text-on-surface">
<span class="material-symbols-outlined text-outline text-[18px] mr-2">badge</span>
<input class="w-full bg-transparent font-label-lg text-label-lg text-on-surface focus:outline-none cursor-not-allowed" id="nim_display" readonly="" type="text" value="<?php echo htmlspecialchars($nim, ENT_QUOTES, 'UTF-8'); ?>"/>
</div>
</div>
</div>
<div class="flex items-start gap-2.5 p-3 rounded-lg bg-surface-container-low/70 mb-2">
<input checked="" class="mt-1 w-4 h-4 rounded text-primary focus:ring-0 accent-[#0f2942] cursor-pointer" id="persetujuan" name="persetujuan" type="checkbox" value="1"/>
<label class="font-body-sm text-body-sm text-on-surface-variant leading-snug cursor-pointer select-none" for="persetujuan">Saya menyetujui regulasi pemeliharaan buku dan batas waktu pengembalian.</label>
</div>
<div class="grid grid-cols-5 gap-2 pt-2">
<button class="col-span-2 h-11 rounded-lg bg-surface-container font-label-lg text-label-lg text-on-surface hover:bg-surface-container-high transition-colors flex items-center justify-center" onclick="window.history.back();" type="button">Batal</button>
<?php if ((int)$book['stok'] < 1): ?>
<button class="col-span-3 h-11 rounded-lg bg-slate-100 font-label-lg text-label-lg text-slate-400 cursor-not-allowed flex items-center justify-center" disabled>Stok Habis</button>
<?php else: ?>
<button class="col-span-3 h-11 rounded-lg bg-primary font-label-lg text-label-lg text-on-primary hover:bg-primary-container transition-colors flex items-center justify-center gap-1.5 shadow-sm" type="submit"><span class="material-symbols-outlined text-[18px]">send</span><span>Kirim Pengajuan</span></button>
<?php endif; ?>
</div>
</form>
<!-- 4. BOX INFORMASI KETENTUAN -->
<div class="flex flex-col bg-surface-container-high/40 rounded-xl p-space-lg gap-y-space-sm shadow-sm">
<div class="flex items-center gap-2">
<div class="w-7 h-7 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-[18px]">info</span></div>
<h3 class="font-label-lg text-label-lg text-on-surface">Ketentuan Pengambilan Fisik Koleksi</h3>
</div>
<ul class="flex flex-col gap-y-2 text-body-sm text-on-surface-variant pl-1">
<li class="flex items-start gap-2"><span class="w-1.5 h-1.5 rounded-full bg-secondary mt-1.5 shrink-0"></span><span>Setelah status diverifikasi sistem (<strong class="text-on-surface font-semibold">Status: Disetujui</strong>), harap mengambil buku di <strong class="text-on-surface font-semibold">Meja Layanan Sirkulasi Lt. 1</strong>.</span></li>
<li class="flex items-start gap-2"><span class="w-1.5 h-1.5 rounded-full bg-secondary mt-1.5 shrink-0"></span><span>Wajib menunjukkan Kartu Tanda Mahasiswa (KTM) fisik atau QR Code Profil Mahasiswa di aplikasi.</span></li>
<li class="flex items-start gap-2"><span class="w-1.5 h-1.5 rounded-full bg-secondary mt-1.5 shrink-0"></span><span>Batas waktu pengambilan fisik adalah <strong class="text-on-surface font-semibold">1x24 jam</strong> sejak pengajuan disetujui pustakawan.</span></li>
<li class="flex items-start gap-2"><span class="w-1.5 h-1.5 rounded-full bg-secondary mt-1.5 shrink-0"></span><span>Jam Layanan Sirkulasi: <strong class="text-on-surface font-semibold">Senin – Jumat (08.00 – 16.00 WIB)</strong>.</span></li>
</ul>
</div>
<footer class="flex flex-col items-center text-center gap-y-2 pt-space-xs pb-space-sm text-on-surface-variant">
<p class="font-body-sm text-[11px] leading-relaxed">UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.</p>
</footer>
</div></main>
<nav class="fixed bottom-0 w-full z-50 pb-safe md:hidden bg-surface/85 backdrop-blur-xl shadow-[0_-4px_16px_rgba(15,41,66,0.06)]"><div class="h-16 px-space-xs flex items-center justify-around">
<a class="flex flex-col items-center justify-center min-w-[56px] h-12 px-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="dashboard.php"><span class="material-symbols-outlined text-[20px]">home</span><span class="font-label-sm text-label-sm mt-0.5">Beranda</span></a>
<a class="flex flex-col items-center justify-center min-w-[56px] h-12 px-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="katalog.php"><span class="material-symbols-outlined text-[20px]">menu_book</span><span class="font-label-sm text-label-sm mt-0.5">Katalog</span></a>
<a aria-current="page" class="flex flex-col items-center justify-center min-w-[64px] h-12 px-space-sm rounded-full transition-all bg-secondary-fixed text-on-secondary-fixed-variant font-bold shadow-sm" href="konfirmasi_pinjam.php?book_id=<?php echo (int)$book['id']; ?>"><span class="material-symbols-outlined text-[20px]">swap_horizontal_circle</span><span class="font-label-sm text-label-sm mt-0.5">Peminjaman</span></a>
<a class="flex flex-col items-center justify-center min-w-[56px] h-12 px-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="riwayat.php"><span class="material-symbols-outlined text-[20px]">history</span><span class="font-label-sm text-label-sm mt-0.5">Riwayat</span></a>
<a class="flex flex-col items-center justify-center min-w-[56px] h-12 px-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="profil.php"><span class="material-symbols-outlined text-[20px]">account_circle</span><span class="font-label-sm text-label-sm mt-0.5">Profil</span></a>
</div></nav></body></html>
