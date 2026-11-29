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

// Handler perpanjangan mandiri (+7 hari)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'perpanjang') {
        try {
            $conn->begin_transaction();
            $stmt = $conn->prepare("SELECT id, status, perpanjangan FROM transactions WHERE id = ? AND user_id = ? FOR UPDATE");
            $stmt->bind_param('ii', $id, $user_id);
            $stmt->execute();
            $t = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$t || $t['status'] !== 'disetujui') {
                throw new Exception('Peminjaman tidak aktif.');
            }
            if ((int) $t['perpanjangan'] >= 1) {
                throw new Exception('Hak perpanjangan sudah terpakai.');
            }

            $stmt = $conn->prepare("UPDATE transactions SET tanggal_jatuh_tempo = COALESCE(DATE_ADD(tanggal_jatuh_tempo, INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 7 DAY)), perpanjangan = 1 WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $_SESSION['flash_message'] = 'Perpanjangan 7 hari berhasil diajukan.';
        } catch (Throwable $e) {
            $conn->rollback();
            $_SESSION['flash_message'] = $e->getMessage();
        }
        header('Location: peminjaman.php');
        exit;
    }
}

$aktif = (int) ($conn->query("SELECT COUNT(*) c FROM transactions WHERE user_id = $user_id AND status IN ('diajukan','disetujui')")->fetch_assoc()['c'] ?? 0);
$kuota_max = 3;
$sisa_kuota = max(0, $kuota_max - $aktif);
$progress = $kuota_max > 0 ? round(($aktif / $kuota_max) * 100) : 0;

$rows = $conn->query("SELECT t.*, b.judul, b.penulis, b.penerbit
    FROM transactions t
    JOIN books b ON b.id = t.book_id
    WHERE t.user_id = $user_id AND t.status IN ('diajukan','disetujui')
    ORDER BY t.tanggal_pengajuan DESC");

$logo_url = 'logo.png';
$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

function due_date(array $r): ?string {
    if (!empty($r['tanggal_jatuh_tempo'])) {
        return $r['tanggal_jatuh_tempo'];
    }
    if (!empty($r['tanggal_pinjam'])) {
        return date('Y-m-d', strtotime($r['tanggal_pinjam'] . ' +7 days'));
    }
    return null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Peminjaman Aktif Mahasiswa - Perpustakaan Digital</title>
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
  <a class="hover:text-[#0E7079]" href="dashboard.php">Beranda</a>
  <a class="hover:text-[#0E7079]" href="katalog.php">Katalog</a>
  <a class="text-[#0E7079] font-bold" href="peminjaman.php">Peminjaman</a>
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

<section class="flex flex-col gap-1.5">
  <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-label-sm font-label-sm text-outline">
    <span>Portal Mahasiswa</span>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <span class="text-secondary font-semibold">Peminjaman Aktif</span>
  </nav>
  <div>
    <h2 class="text-headline-lg font-headline-lg text-on-surface">Peminjaman Aktif Mahasiswa</h2>
    <p class="text-body-sm font-body-sm text-on-surface-variant mt-0.5">Kelola dan pantau buku fisik yang sedang Anda pinjam, jadwal jatuh tempo, serta pengajuan perpanjangan mandiri.</p>
  </div>
</section>

<section class="bg-surface-container-lowest rounded-xl shadow-sm p-6 flex flex-col gap-4">
  <div class="flex items-center justify-between gap-2">
    <div class="flex items-center gap-2">
      <span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
      <span class="font-label-md text-on-surface tracking-tight">Hak Pinjam Mahasiswa Aktif</span>
    </div>
    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-surface-container text-secondary text-label-sm font-label-sm">Mahasiswa Aktif</span>
  </div>
  <div class="flex flex-col gap-2">
    <div class="flex items-baseline justify-between text-body-sm">
      <span class="text-primary font-semibold"><?php echo $aktif; ?> dari <?php echo $kuota_max; ?> Buku Sedang Dipinjam</span>
      <span class="text-secondary font-label-md">Tersisa kuota <?php echo $sisa_kuota; ?> buku</span>
    </div>
    <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden">
      <div class="h-full bg-secondary rounded-full" style="width: <?php echo $progress; ?>%;"></div>
    </div>
  </div>
  <?php
  $ada_urgent = false;
  if ($rows) {
      // peek not possible; compute below in loop. We'll show static notice if any urgent by checking rows count? Simpler: always show if aktif>0
  }
  ?>
  <div class="flex items-start gap-2.5 p-3 rounded-lg bg-surface-container-high text-on-surface">
    <span class="material-symbols-outlined text-[20px] text-on-secondary-container shrink-0 mt-0.5">notification_important</span>
    <div class="flex-1 flex flex-col gap-0.5">
      <span class="text-label-sm font-label-sm text-on-secondary-container">Peringatan Waktu Sirkulasi</span>
      <p class="text-body-sm text-on-surface leading-tight">Pantau buku yang mendekati batas pengembalian (kurang dari 3 hari kalender).</p>
    </div>
  </div>
  <a class="inline-flex items-center justify-center gap-2 w-full h-11 px-4 rounded-lg bg-primary-container text-on-primary font-label-md shadow-sm active:opacity-90 transition-opacity" href="katalog.php">
    <span class="material-symbols-outlined text-[18px]">add</span>
    <span>Pinjam Buku Lagi via Katalog</span>
  </a>
</section>

<section class="mb-2">
  <div class="flex items-center gap-2 overflow-x-auto pb-1" id="filter-tabs">
    <button class="filter-btn active shrink-0 px-3.5 py-1.5 rounded-full text-label-sm font-label-sm bg-primary text-on-primary transition-colors" data-filter="all">Semua Aktif (<?php echo (int)($rows ? $rows->num_rows : 0); ?>)</button>
    <button class="filter-btn shrink-0 px-3.5 py-1.5 rounded-full text-label-sm font-label-sm bg-surface-container-lowest text-on-surface-variant hover:text-on-surface shadow-sm transition-colors" data-filter="urgent">Mendekati Jatuh Tempo</button>
    <button class="filter-btn shrink-0 px-3.5 py-1.5 rounded-full text-label-sm font-label-sm bg-surface-container-lowest text-on-surface-variant hover:text-on-surface shadow-sm transition-colors" data-filter="safe">Dalam Masa Pinjam</button>
    <button class="filter-btn shrink-0 px-3.5 py-1.5 rounded-full text-label-sm font-label-sm bg-surface-container-lowest text-on-surface-variant hover:text-on-surface shadow-sm transition-colors" data-filter="pickup">Menunggu Validasi Ambil</button>
  </div>
</section>

<section class="grid grid-cols-1 xl:grid-cols-2 gap-6">
<?php if (!$rows || $rows->num_rows === 0): ?>
  <div class="col-span-full text-center text-on-surface-variant py-12 bg-surface-container-lowest rounded-xl">
    <span class="material-symbols-outlined text-5xl text-outline">inbox</span>
    <p class="mt-2">Belum ada peminjaman aktif.</p>
  </div>
<?php else: ?>
  <?php while ($r = $rows->fetch_assoc()): ?>
    <?php
    $status = $r['status'];
    $dd = due_date($r);
    $sisa = null;
    if ($dd) {
        $sisa = (int) floor((strtotime($dd) - strtotime(date('Y-m-d'))) / 86400);
    }
    if ($status === 'diajukan') {
        $card_class = 'pickup';
        $badge_class = 'bg-tertiary-fixed text-on-tertiary-fixed';
        $badge_text = 'Siap Diambil di Sirkulasi';
        $badge_icon = 'storefront';
    } elseif ($sisa !== null && $sisa < 0) {
        $card_class = 'urgent';
        $badge_class = 'bg-error-container text-on-error-container';
        $badge_text = 'Jatuh Tempo ' . abs($sisa) . ' Hari Lalu';
        $badge_icon = 'timer';
    } elseif ($sisa !== null && $sisa <= 3) {
        $card_class = 'urgent';
        $badge_class = 'bg-error-container text-on-error-container';
        $badge_text = 'Jatuh Tempo ' . $sisa . ' Hari Lagi';
        $badge_icon = 'timer';
    } else {
        $card_class = 'safe';
        $badge_class = 'bg-secondary-fixed text-on-secondary-fixed';
        $badge_text = 'Sedang Dipinjam • Sisa ' . ($sisa !== null ? $sisa : '-') . ' Hari';
        $badge_icon = 'check_circle';
    }
    $rak = 'Rak ' . strtoupper(substr(preg_replace('/\s+/', '', $r['penerbit'] ?: 'A'), 0, 2)) . '-' . str_pad((string)$r['book_id'], 2, '0', STR_PAD_LEFT);
    $extended = (int) ($r['perpanjangan'] ?? 0) >= 1;
    ?>
    <article class="loan-card <?php echo $card_class; ?> bg-surface-container-lowest rounded-xl p-4 shadow-sm flex flex-col gap-3">
      <div class="flex items-center justify-between gap-2">
        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full <?php echo $badge_class; ?> text-label-sm font-label-sm">
          <span class="material-symbols-outlined text-[14px]"><?php echo $badge_icon; ?></span>
          <?php echo htmlspecialchars($badge_text, ENT_QUOTES, 'UTF-8'); ?>
        </span>
        <span class="text-label-sm font-label-sm text-outline-variant font-mono">TRX-<?php echo (int) $r['id']; ?></span>
      </div>

      <div class="flex gap-3">
        <div class="w-20 h-28 rounded-lg overflow-hidden shrink-0 bg-surface-container-high shadow-xs flex items-center justify-center">
          <span class="material-symbols-outlined text-outline text-4xl">menu_book</span>
        </div>
        <div class="flex-1 flex flex-col justify-between min-w-0">
          <div>
            <h2 class="text-headline-md font-headline-md text-primary tracking-tight leading-snug line-clamp-2"><?php echo htmlspecialchars($r['judul'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <p class="text-body-sm text-on-surface-variant mt-0.5 truncate"><?php echo htmlspecialchars($r['penulis'], ENT_QUOTES, 'UTF-8'); ?></p>
          </div>
          <div class="flex flex-col gap-1 mt-2 text-label-sm text-on-surface-variant">
            <span class="flex items-center gap-1.5">
              <span class="material-symbols-outlined text-[16px] text-secondary">tag</span>
              <span class="truncate">ISBN: -</span>
            </span>
            <span class="flex items-center gap-1.5">
              <span class="material-symbols-outlined text-[16px] text-secondary">shelves</span>
              <span class="text-primary font-semibold">Rak: <?php echo htmlspecialchars($rak, ENT_QUOTES, 'UTF-8'); ?></span>
            </span>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-2 p-3 rounded-lg bg-surface-container-low text-body-sm">
        <div class="flex flex-col">
          <span class="text-label-sm text-on-surface-variant">Tanggal Pinjam</span>
          <span class="text-on-surface font-semibold"><?php echo htmlspecialchars($r['tanggal_pinjam'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="flex flex-col">
          <span class="text-label-sm text-on-surface-variant">Batas Pengembalian</span>
          <span class="<?php echo ($sisa !== null && $sisa < 0) ? 'text-error' : 'text-primary'; ?> font-semibold"><?php echo $dd ? htmlspecialchars($dd, ENT_QUOTES, 'UTF-8') : '-'; ?></span>
        </div>
        <div class="flex flex-col">
          <span class="text-label-sm text-on-surface-variant">Sisa Waktu</span>
          <span class="text-on-surface font-semibold"><?php echo $sisa !== null ? $sisa . ' Hari Kalender' : '-'; ?></span>
        </div>
        <div class="flex flex-col">
          <span class="text-label-sm text-on-surface-variant">Hak Perpanjangan</span>
          <span class="text-secondary font-semibold"><?php echo $extended ? 'Maksimal (1x Terpakai)' : 'Tersedia (Sisa 1x)'; ?></span>
        </div>
      </div>

      <div class="flex flex-col gap-2 pt-1">
        <?php if ($status === 'disetujui'): ?>
          <?php if (!$extended): ?>
            <button class="w-full h-11 px-4 rounded-lg bg-primary-container text-on-primary font-label-md flex items-center justify-center gap-2 shadow-sm" type="button" onclick="openExtendModal('TRX-<?php echo (int)$r['id']; ?>', '<?php echo htmlspecialchars($r['judul'], ENT_QUOTES, 'UTF-8'); ?>', <?php echo (int)$r['id']; ?>)">
              <span class="material-symbols-outlined text-[18px]">update</span>
              <span>Ajukan Perpanjangan (7 Hari)</span>
            </button>
          <?php else: ?>
            <div class="w-full h-11 px-4 rounded-lg bg-surface-container text-on-surface-variant font-label-md flex items-center justify-center gap-2 cursor-not-allowed select-none">
              <span class="material-symbols-outlined text-[18px]">lock_reset</span>
              <span>Maksimal Perpanjangan Tercapai</span>
            </div>
          <?php endif; ?>
        <?php endif; ?>
        <button class="w-full h-10 px-4 rounded-lg bg-surface-container text-on-secondary-container font-label-md flex items-center justify-center gap-2" type="button" onclick="showReturnGuide()">
          <span class="material-symbols-outlined text-[18px]">info</span>
          <span>Petunjuk Pengembalian Buku</span>
        </button>
        <button class="w-full h-10 px-4 rounded-lg bg-surface-container-low text-on-surface font-label-md flex items-center justify-center gap-2" type="button" onclick="openTicketModal('TRX-<?php echo (int)$r['id']; ?>')">
          <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
          <span>Tampilkan Tiket Pengambilan</span>
        </button>
      </div>
    </article>
  <?php endwhile; ?>
<?php endif; ?>
</section>

<section class="bg-surface-container-lowest rounded-xl p-6 shadow-sm flex flex-col gap-4">
  <div class="flex items-center gap-2.5">
    <div class="w-9 h-9 rounded-lg bg-surface-container-high flex items-center justify-center text-primary shrink-0">
      <span class="material-symbols-outlined text-[20px]">policy</span>
    </div>
    <h3 class="font-headline-md text-on-surface">Ketentuan Sirkulasi & Pengembalian</h3>
  </div>
  <ol class="flex flex-col gap-2.5 pl-1 text-body-sm text-on-surface-variant leading-relaxed">
    <li class="flex items-start gap-2.5">
      <span class="w-5 h-5 rounded-full bg-surface-container text-secondary text-label-sm font-label-sm flex items-center justify-center shrink-0 mt-0.5">1</span>
      <span>Perpanjangan masa pinjam mandiri maksimal dilakukan <strong>1 kali (tambahan 7 hari kalender)</strong> sebelum tanggal jatuh tempo terlampaui.</span>
    </li>
    <li class="flex items-start gap-2.5">
      <span class="w-5 h-5 rounded-full bg-surface-container text-secondary text-label-sm font-label-sm flex items-center justify-center shrink-0 mt-0.5">2</span>
      <span>Pengembalian fisik dapat diserahkan langsung ke <strong>Meja Sirkulasi Lantai 1</strong> atau dimasukkan ke dalam unit <strong>Drop-Box Mandiri 24 Jam</strong> di area lobi perpustakaan.</span>
    </li>
    <li class="flex items-start gap-2.5">
      <span class="w-5 h-5 rounded-full bg-surface-container text-secondary text-label-sm font-label-sm flex items-center justify-center shrink-0 mt-0.5">3</span>
      <span>Wajib menunjukkan identitas civitas akademika aktif berupa <strong>Kartu Tanda Mahasiswa (KTM)</strong> fisik atau e-KTM resmi pada aplikasi kampus.</span>
    </li>
  </ol>
</section>

<!-- Modal Perpanjangan -->
<div id="extend-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true">
  <div class="bg-surface-container-lowest rounded-2xl max-w-lg w-full p-6 flex flex-col gap-4 shadow-xl">
    <div class="flex items-center justify-between">
      <h4 class="font-headline-md text-on-surface">Konfirmasi Perpanjangan</h4>
      <button class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container" onclick="closeExtendModal()">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>
    <p class="text-body-sm text-on-surface-variant">Anda akan mengajukan perpanjangan masa pinjam selama <strong>7 hari kalender</strong> untuk buku:</p>
    <div class="p-3 rounded-lg bg-surface-container-low flex flex-col gap-1">
      <span class="text-label-sm text-outline-variant font-mono" id="modal-loan-code">TRX-000</span>
      <span class="text-body-md font-headline-md text-primary" id="modal-book-title">Judul Buku</span>
    </div>
    <div class="flex gap-2 pt-2">
      <button class="flex-1 h-11 rounded-lg bg-surface-container text-on-surface-variant font-label-md" onclick="closeExtendModal()">Batal</button>
      <form method="post" class="flex-1" id="extend-form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="id" id="extend-id" value="">
        <input type="hidden" name="aksi" value="perpanjang">
        <button class="w-full h-11 rounded-lg bg-primary-container text-on-primary font-label-md shadow-sm" type="submit">Setujui & Perpanjang</button>
      </form>
    </div>
  </div>
</div>

<!-- Modal Tiket -->
<div id="ticket-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true">
  <div class="bg-surface-container-lowest rounded-2xl max-w-lg w-full p-6 flex flex-col gap-4 shadow-xl">
    <div class="flex items-center justify-between">
      <h4 class="font-headline-md text-on-surface">Tiket Pengambilan Sirkulasi</h4>
      <button class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container" onclick="closeTicketModal()">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>
    <div class="flex flex-col items-center justify-center p-4 rounded-xl bg-surface-container-low text-center gap-2">
      <span class="text-label-sm text-secondary uppercase tracking-wider">Nomor Reservasi Digital</span>
      <span class="font-mono text-headline-lg text-primary tracking-widest" id="ticket-code">TRX-000</span>
    </div>
    <button class="w-full h-11 rounded-lg bg-primary text-on-primary font-label-md shadow-sm" onclick="closeTicketModal()">Tutup Tiket</button>
  </div>
</div>

<!-- Modal Petunjuk -->
<div id="guide-modal" class="hidden fixed inset-0 z-50 bg-primary/40 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true">
  <div class="bg-surface-container-lowest rounded-2xl max-w-lg w-full p-6 flex flex-col gap-4 shadow-xl">
    <div class="flex items-center justify-between">
      <h4 class="font-headline-md text-on-surface">Petunjuk Pengembalian Buku</h4>
      <button class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container" onclick="closeReturnGuide()">
        <span class="material-symbols-outlined text-[20px]">close</span>
      </button>
    </div>
    <div class="flex flex-col gap-3 text-body-sm text-on-surface-variant">
      <div class="p-3 rounded-lg bg-surface-container-low flex items-start gap-2.5">
        <span class="material-symbols-outlined text-[20px] text-secondary shrink-0 mt-0.5">desk</span>
        <div>
          <span class="font-semibold text-primary block">Opsi 1: Meja Layanan Sirkulasi</span>
          <span>Datangi Meja Sirkulasi Utama (Lantai 1), serahkan buku fisik dan pindai kartu identitas mahasiswa pada pemindai mandiri.</span>
        </div>
      </div>
      <div class="p-3 rounded-lg bg-surface-container-low flex items-start gap-2.5">
        <span class="material-symbols-outlined text-[20px] text-secondary shrink-0 mt-0.5">move_to_inbox</span>
        <div>
          <span class="font-semibold text-primary block">Opsi 2: Drop-Box 24 Jam</span>
          <span>Gunakan kotak pengembalian mandiri di lobi utama luar jam operasional. Buku akan tercatat kembali dalam sistem pada jam buka berikutnya.</span>
        </div>
      </div>
    </div>
    <button class="w-full h-11 rounded-lg bg-primary text-on-primary font-label-md shadow-sm" onclick="closeReturnGuide()">Mengerti</button>
  </div>
</div>

<footer class="bg-surface-container-lowest border-t border-surface-container mt-8">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-on-surface-variant text-body-sm font-body-sm">
    UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.
  </div>
</footer>

<script>
  const filterBtns = document.querySelectorAll('.filter-btn');
  const loanCards = document.querySelectorAll('.loan-card');

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => {
        b.classList.remove('bg-primary', 'text-on-primary');
        b.classList.add('bg-surface-container-lowest', 'text-on-surface-variant');
      });
      btn.classList.remove('bg-surface-container-lowest', 'text-on-surface-variant');
      btn.classList.add('bg-primary', 'text-on-primary');

      const filter = btn.getAttribute('data-filter');
      loanCards.forEach(card => {
        if (filter === 'all') {
          card.classList.remove('hidden');
        } else if (card.classList.contains(filter)) {
          card.classList.remove('hidden');
        } else {
          card.classList.add('hidden');
        }
      });
    });
  });

  function openExtendModal(code, title, id) {
    document.getElementById('modal-loan-code').textContent = code;
    document.getElementById('modal-book-title').textContent = title;
    document.getElementById('extend-id').value = id;
    document.getElementById('extend-modal').classList.remove('hidden');
  }
  function closeExtendModal() {
    document.getElementById('extend-modal').classList.add('hidden');
  }
  function openTicketModal(code) {
    document.getElementById('ticket-code').textContent = code;
    document.getElementById('ticket-modal').classList.remove('hidden');
  }
  function closeTicketModal() {
    document.getElementById('ticket-modal').classList.add('hidden');
  }
  function showReturnGuide() {
    document.getElementById('guide-modal').classList.remove('hidden');
  }
  function closeReturnGuide() {
    document.getElementById('guide-modal').classList.add('hidden');
  }

  document.getElementById('extend-modal').addEventListener('click', function(e){ if (e.target === this) closeExtendModal(); });
  document.getElementById('ticket-modal').addEventListener('click', function(e){ if (e.target === this) closeTicketModal(); });
  document.getElementById('guide-modal').addEventListener('click', function(e){ if (e.target === this) closeReturnGuide(); });
</script>
</body>
</html>