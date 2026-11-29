<?php
require_once '../auth/cek_session.php';
wajib_role('mahasiswa');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$nama = $_SESSION['nama'] ?? 'Mahasiswa';
$nim = $_SESSION['nim'] ?? '';
$logo_url = 'logo.png';

$stmt = $conn->prepare("SELECT nama, nim FROM users WHERE id = ?");
if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($u) {
        $nama = $u['nama'];
        $nim = $u['nim'];
        $_SESSION['nama'] = $nama;
        $_SESSION['nim'] = $nim;
    }
}

$rows = $conn->query("SELECT t.*, b.judul, b.penulis, b.penerbit
    FROM transactions t
    JOIN books b ON b.id=t.book_id
    WHERE t.user_id=$user_id
    ORDER BY t.tanggal_pengajuan DESC");

$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"/><meta content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover" name="viewport"/><meta content="mobile_tab" name="shell-type"/><title>Riwayat Peminjaman</title><link href="https://fonts.googleapis.com" rel="preconnect"/><link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/><style>@layer base{html,body{width:100vw;margin:0;padding:0;font-family:'Plus Jakarta Sans',sans-serif;}body{overscroll-behavior:none;}.pb-safe{padding-bottom:env(safe-area-inset-bottom,0px);}.pt-safe{padding-top:env(safe-area-inset-top,0px);}main>:first-child{margin-top:0!important;}main>:last-child{margin-bottom:0!important;}}::-webkit-scrollbar{display:none;}</style><script src="https://cdn.tailwindcss.com"></script><script id="tailwind-config">tailwind.config={darkMode:"class",theme:{extend:{"colors":{"on-primary-fixed-variant":"#314863","surface-variant":"#d3e4fe","on-primary":"#ffffff","on-error":"#ffffff","primary-container":"#0f2942","tertiary-container":"#002d2f","surface-container":"#e5eeff","on-surface-variant":"#43474d","secondary-fixed-dim":"#71d3f6","surface-dim":"#cbdbf5","on-tertiary-fixed-variant":"#004f52","on-surface":"#0b1c30","background":"#f8f9ff","primary-fixed-dim":"#b0c9e8","secondary":"#006781","on-primary-fixed":"#011d35","inverse-surface":"#213145","on-secondary-container":"#006078","secondary-container":"#7bdbff","primary":"#001428","surface-tint":"#49607c","tertiary-fixed-dim":"#63d7dd","inverse-primary":"#b0c9e8","outline-variant":"#c3c6ce","on-secondary":"#ffffff","on-background":"#0b1c30","surface-container-high":"#dce9ff","surface-bright":"#f8f9ff","surface-container-highest":"#d3e4fe","inverse-on-surface":"#eaf1ff","on-tertiary-fixed":"#002021","error-container":"#ffdad6","on-tertiary-container":"#0b9ea4","surface-container-low":"#eff4ff","on-tertiary":"#ffffff","outline":"#74777e","tertiary":"#001618","tertiary-fixed":"#82f4fa","on-secondary-fixed-variant":"#004d61","on-error-container":"#93000a","on-secondary-fixed":"#001f29","surface":"#f8f9ff","secondary-fixed":"#b9eaff","on-primary-container":"#7991af","surface-container-lowest":"#ffffff","primary-fixed":"#d1e4ff","error":"#ba1a1a"},"borderRadius":{"DEFAULT":"0.25rem","lg":"0.5rem","xl":"0.75rem","full":"9999px"},"spacing":{"gutter":"1rem","space-xs":"0.25rem","space-md":"0.75rem","space-lg":"1rem","margin":"1rem","space-sm":"0.5rem","space-xl":"1.5rem"},"fontFamily":{"label-lg":["Plus Jakarta Sans"],"body-lg":["Plus Jakarta Sans"],"label-md":["Plus Jakarta Sans"],"headline-xl":["Plus Jakarta Sans"],"body-md":["Plus Jakarta Sans"],"headline-lg":["Plus Jakarta Sans"],"headline-md":["Plus Jakarta Sans"],"label-sm":["Plus Jakarta Sans"],"body-sm":["Plus Jakarta Sans"]},"fontSize":{"label-lg":["14px",{"lineHeight":"20px","fontWeight":"600"}],"body-lg":["16px",{"lineHeight":"24px","fontWeight":"400"}],"label-md":["12px",{"lineHeight":"16px","fontWeight":"600"}],"headline-xl":["30px",{"lineHeight":"38px","fontWeight":"700"}],"body-md":["14px",{"lineHeight":"20px","fontWeight":"400"}],"headline-lg":["22px",{"lineHeight":"30px","fontWeight":"700"}],"headline-md":["18px",{"lineHeight":"26px","fontWeight":"600"}],"label-sm":["11px",{"lineHeight":"14px","letterSpacing":"0.025em","fontWeight":"700"}],"body-sm":["12px",{"lineHeight":"18px","fontWeight":"400"}]}}}}</script><style>body{min-height:max(884px,100dvh);}</style><link rel="stylesheet" href="ui.css"/></head><body class="bg-surface text-on-surface flex flex-col min-h-screen"><header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md px-5 py-3.5 border-b border-slate-100 flex items-center justify-between shadow-xs">
  <div class="max-w-7xl mx-auto w-full flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo Perpustakaan Digital" class="h-8 w-auto object-contain" onerror="this.style.display='none'"/>
      <h1 class="text-base font-bold text-[#1A384C] tracking-tight">Perpustakaan Digital</h1>
    </div>
    <div class="flex items-center gap-3">
      <a href="../auth/logout.php" class="p-2 text-slate-500 hover:text-slate-700 transition" title="Logout">
        <svg class="w-6 h-6 fill-none stroke-currentColor stroke-2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
      <a href="profil.php" class="w-9 h-9 rounded-full ring-2 ring-teal-500/30 overflow-hidden bg-slate-200 flex items-center justify-center text-slate-600 font-bold" title="<?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>"><?php echo strtoupper(substr($nama, 0, 2)); ?></a>
    </div>
  </div>
</header>
<nav class="hidden md:flex w-full bg-white border-b border-slate-200 px-6 py-2 items-center gap-6 text-sm font-medium text-slate-600 max-w-7xl mx-auto">
  <a class="hover:text-[#0E7079]" href="dashboard.php">Beranda</a>
  <a class="hover:text-[#0E7079]" href="katalog.php">Katalog</a>
  <a class="hover:text-[#0E7079]" href="peminjaman.php">Peminjaman</a>
  <a class="text-[#0E7079] font-bold" href="riwayat.php">Riwayat</a>
  <a class="hover:text-[#0E7079]" href="profil.php">Profil</a>
  <a class="hover:text-rose-600 ml-auto" href="../auth/logout.php">Logout</a>
</nav>
<main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col gap-6">
<div class="flex flex-col w-full gap-6">
<?php if ($flash !== ''): ?>
<div class="p-3 rounded-lg bg-secondary-container/40 text-on-secondary-container text-[12px] font-medium"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-md">
<?php if ($rows->num_rows === 0): ?>
<div class="text-center text-on-surface-variant py-space-md">Belum ada riwayat peminjaman.</div>
<?php endif; ?>
<?php while ($r = $rows->fetch_assoc()): 
    $status = $r['status'];
    $badge = 'bg-surface-container text-on-surface-variant';
    if ($status === 'diajukan') $badge = 'bg-secondary-fixed text-on-secondary-fixed';
    if ($status === 'disetujui') $badge = 'bg-secondary-container text-on-secondary-container';
    if ($status === 'dikembalikan') $badge = 'bg-tertiary-fixed text-on-tertiary-fixed';
    if ($status === 'ditolak') $badge = 'bg-error-container text-on-error-container';
?>
<article class="flex flex-col gap-space-md bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
<div class="flex items-start justify-between gap-space-sm">
<span class="font-label-md text-label-md text-on-surface-variant">#TRX-<?php echo (int)$r['id']; ?></span>
<span class="inline-flex items-center px-space-sm py-space-xs rounded-full <?php echo $badge; ?> font-label-sm text-label-sm"><?php echo htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?></span>
</div>
<div class="flex flex-col gap-space-xs">
<h2 class="font-headline-md text-headline-md text-on-surface"><?php echo htmlspecialchars($r['judul'], ENT_QUOTES, 'UTF-8'); ?></h2>
<p class="font-body-md text-body-md text-on-surface-variant"><?php echo htmlspecialchars($r['penulis'], ENT_QUOTES, 'UTF-8'); ?></p>
</div>
<div class="grid grid-cols-3 gap-space-sm bg-surface-container-low rounded-lg p-space-sm">
<div class="flex flex-col"><span class="font-label-sm text-label-sm text-on-surface-variant">Tgl Pengajuan</span><span class="font-body-sm text-body-sm text-on-surface"><?php echo htmlspecialchars($r['tanggal_pengajuan'], ENT_QUOTES, 'UTF-8'); ?></span></div>
<div class="flex flex-col"><span class="font-label-sm text-label-sm text-on-surface-variant">Tgl Pinjam</span><span class="font-body-sm text-body-sm text-on-surface"><?php echo htmlspecialchars($r['tanggal_pinjam'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span></div>
<div class="flex flex-col"><span class="font-label-sm text-label-sm text-on-surface-variant">Kembali</span><span class="font-body-sm text-body-sm text-on-surface"><?php echo htmlspecialchars($r['tanggal_kembali'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span></div>
</div>
</article>
<?php endwhile; ?>
</div>
</div>
<nav class="fixed bottom-0 w-full z-50 pb-safe md:hidden bg-surface/80 backdrop-blur-xl shadow-[0_-1px_8px_rgba(0,0,0,0.04)]"><div class="flex justify-around items-center h-16 px-space-sm">
<a class="flex flex-col items-center justify-center gap-space-xs min-w-[44px] min-h-[44px] px-space-md py-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="dashboard.php"><span class="material-symbols-outlined text-[22px]">home</span><span class="font-label-sm text-label-sm">Beranda</span></a>
<a class="flex flex-col items-center justify-center gap-space-xs min-w-[44px] min-h-[44px] px-space-md py-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="katalog.php"><span class="material-symbols-outlined text-[22px]">menu_book</span><span class="font-label-sm text-label-sm">Katalog</span></a>
<a class="flex flex-col items-center justify-center gap-space-xs min-w-[44px] min-h-[44px] px-space-md py-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="katalog.php"><span class="material-symbols-outlined text-[22px]">assignment_return</span><span class="font-label-sm text-label-sm">Peminjaman</span></a>
<a aria-current="page" class="flex flex-col items-center justify-center gap-space-xs min-w-[44px] min-h-[44px] px-space-md py-space-xs rounded-full transition-all bg-secondary-container text-on-secondary-container font-bold" href="riwayat.php"><span class="material-symbols-outlined text-[22px]">history</span><span class="font-label-sm text-label-sm">Riwayat</span></a>
<a class="flex flex-col items-center justify-center gap-space-xs min-w-[44px] min-h-[44px] px-space-md py-space-xs rounded-full text-on-surface-variant hover:text-on-surface transition-all" href="profil.php"><span class="material-symbols-outlined text-[22px]">person</span><span class="font-label-sm text-label-sm">Profil</span></a>
</div></nav></body></html>
