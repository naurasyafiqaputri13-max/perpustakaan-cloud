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
    $aksi = $_POST['aksi'] ?? '';

    try {
        $db->begin_transaction();

        $stmt = $db->prepare("SELECT book_id, status FROM transactions WHERE id = ? FOR UPDATE");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $t = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$t) {
            throw new Exception('Transaksi tidak ditemukan.');
        }

        if ($aksi === 'setujui') {
            if ($t['status'] !== 'diajukan') {
                throw new Exception('Transaksi sudah diproses.');
            }
            $book_id = (int) $t['book_id'];
            $stmt = $db->prepare("UPDATE books SET stok = stok - 1 WHERE id = ? AND stok > 0");
            $stmt->bind_param('i', $book_id);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) {
                throw new Exception('Stok buku habis. Pengajuan tidak dapat disetujui.');
            }
            $stmt->close();
            $stmt = $db->prepare("UPDATE transactions SET status = 'disetujui', tanggal_pinjam = CURDATE(), tanggal_jatuh_tempo = DATE_ADD(CURDATE(), INTERVAL 7 DAY), perpanjangan = 0 WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['flash_message'] = 'Pengajuan berhasil disetujui.';
        } elseif ($aksi === 'tolak') {
            if ($t['status'] !== 'diajukan') {
                throw new Exception('Transaksi sudah diproses.');
            }
            $stmt = $db->prepare("UPDATE transactions SET status = 'ditolak' WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['flash_message'] = 'Pengajuan berhasil ditolak.';
        } elseif ($aksi === 'perpanjang') {
            if ($t['status'] !== 'disetujui') {
                throw new Exception('Hanya peminjaman aktif yang dapat diperpanjang.');
            }
            $stmt = $db->prepare("UPDATE transactions SET tanggal_jatuh_tempo = DATE_ADD(COALESCE(tanggal_jatuh_tempo, DATE_ADD(tanggal_pinjam, INTERVAL 7 DAY)), INTERVAL 7 DAY), perpanjangan = 1 WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['flash_message'] = 'Perpanjangan 7 hari berhasil diproses.';
        } elseif ($aksi === 'kembalikan') {
            if ($t['status'] !== 'disetujui') {
                throw new Exception('Transaksi bukan peminjaman aktif.');
            }
            $stmt = $db->prepare("UPDATE transactions SET status = 'dikembalikan', tanggal_kembali = CURDATE() WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $book_id = (int) $t['book_id'];
            $stmt = $db->prepare("UPDATE books SET stok = stok + 1 WHERE id = ?");
            $stmt->bind_param('i', $book_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['flash_message'] = 'Pengembalian berhasil diproses.';
        } else {
            throw new Exception('Aksi tidak valid.');
        }

        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        $_SESSION['flash_message'] = $e->getMessage();
    }

    header('Location: peminjaman.php');
    exit;
}

$total = (int) (($db->query("SELECT COUNT(*) c FROM transactions")->fetch_assoc()['c'] ?? 0));
$pending = (int) (($db->query("SELECT COUNT(*) c FROM transactions WHERE status='diajukan'")->fetch_assoc()['c'] ?? 0));
$aktif = (int) (($db->query("SELECT COUNT(*) c FROM transactions WHERE status='disetujui'")->fetch_assoc()['c'] ?? 0));
$terlambat = (int) (($db->query("SELECT COUNT(*) c FROM transactions WHERE status='disetujui' AND DATEDIFF(COALESCE(tanggal_jatuh_tempo, DATE_ADD(tanggal_pinjam, INTERVAL 7 DAY)), CURDATE()) < 0")->fetch_assoc()['c'] ?? 0));
$selesai = (int) (($db->query("SELECT COUNT(*) c FROM transactions WHERE status IN ('dikembalikan','ditolak')")->fetch_assoc()['c'] ?? 0));

$filter = $_GET['filter'] ?? 'semua';
$allowed_filter = ['semua', 'diajukan', 'mendekati', 'dalam', 'terlambat', 'selesai'];
if (!in_array($filter, $allowed_filter, true)) {
    $filter = 'semua';
}

$sql = "SELECT t.*, u.nama, u.nim, b.judul, b.penulis, b.penerbit
        FROM transactions t
        JOIN users u ON u.id = t.user_id
        JOIN books b ON b.id = t.book_id";
if ($filter === 'diajukan') {
    $sql .= " WHERE t.status = 'diajukan'";
} elseif ($filter === 'mendekati') {
    $sql .= " WHERE t.status = 'disetujui' AND DATEDIFF(COALESCE(t.tanggal_jatuh_tempo, DATE_ADD(t.tanggal_pinjam, INTERVAL 7 DAY)), CURDATE()) BETWEEN 0 AND 3";
} elseif ($filter === 'dalam') {
    $sql .= " WHERE t.status = 'disetujui' AND DATEDIFF(COALESCE(t.tanggal_jatuh_tempo, DATE_ADD(t.tanggal_pinjam, INTERVAL 7 DAY)), CURDATE()) > 3";
} elseif ($filter === 'terlambat') {
    $sql .= " WHERE t.status = 'disetujui' AND DATEDIFF(COALESCE(t.tanggal_jatuh_tempo, DATE_ADD(t.tanggal_pinjam, INTERVAL 7 DAY)), CURDATE()) < 0";
} elseif ($filter === 'selesai') {
    $sql .= " WHERE t.status IN ('dikembalikan','ditolak')";
}
$sql .= " ORDER BY t.tanggal_pengajuan DESC";

$rows = $db->query($sql);

$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Verifikasi Peminjaman - Panel Pustakawan</title>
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
    <a href="peminjaman.php" class="text-[#0c6b61] bg-[#5ce4ce]/25 px-3 py-1.5 rounded-lg">Verifikasi</a>
    <a href="pengembalian.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">Pengembalian</a>
    <a href="../auth/logout.php" class="text-red-600 hover:bg-red-50 px-3 py-1.5 rounded-lg border border-red-200">Logout</a>
  </nav>
  
</header>

<main class="p-3.5 md:p-8 space-y-6">
  <?php if ($flash !== ''): ?>
  <div class="p-3 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-sm font-medium"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
  <?php endif; ?>

  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
    <div>
      <h2 class="text-base md:text-xl font-bold text-[#0d2841]">Verifikasi Peminjaman</h2>
      <p class="text-xs md:text-sm text-slate-600">Kelola verifikasi, perpanjangan, dan pengembalian peminjaman mahasiswa.</p>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-5 gap-2 text-center text-xs">
      <div class="bg-white rounded-lg p-2 border border-slate-200"><div class="text-lg font-bold text-slate-900"><?php echo $total; ?></div><div class="text-slate-500">Total</div></div>
      <div class="bg-white rounded-lg p-2 border border-slate-200"><div class="text-lg font-bold text-[#089182]"><?php echo $pending; ?></div><div class="text-slate-500">Menunggu</div></div>
      <div class="bg-white rounded-lg p-2 border border-slate-200"><div class="text-lg font-bold text-slate-900"><?php echo $aktif; ?></div><div class="text-slate-500">Aktif</div></div>
      <div class="bg-red-50 rounded-lg p-2 border border-red-200"><div class="text-lg font-bold text-red-700"><?php echo $terlambat; ?></div><div class="text-slate-500">Terlambat</div></div>
      <div class="bg-white rounded-lg p-2 border border-slate-200"><div class="text-lg font-bold text-slate-500"><?php echo $selesai; ?></div><div class="text-slate-500">Selesai</div></div>
    </div>
  </div>

  <div class="flex items-center gap-2 overflow-x-auto pb-1">
    <?php
    $tabs = ['semua'=>'Semua','diajukan'=>'Menunggu Validasi Ambil','mendekati'=>'Mendekati Jatuh Tempo','dalam'=>'Dalam Masa Pinjam','terlambat'=>'Terlambat','selesai'=>'Selesai'];
    foreach ($tabs as $key=>$label):
    ?>
      <a href="peminjaman.php?filter=<?php echo urlencode($key); ?>" class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold <?php echo $filter === $key ? 'bg-[#0e3b56] text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'; ?>">
        <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if (!$rows || $rows->num_rows === 0): ?>
      <div class="col-span-full text-center text-slate-500 py-12 bg-white rounded-xl border border-slate-200">
        <span class="material-symbols-outlined text-5xl text-slate-300">inbox</span>
        <p class="mt-2">Tidak ada data peminjaman untuk filter ini.</p>
      </div>
    <?php else: ?>
      <?php while ($r = $rows->fetch_assoc()): ?>
        <?php
        $status = $r['status'];
        $due = !empty($r['tanggal_jatuh_tempo']) ? $r['tanggal_jatuh_tempo'] : (!empty($r['tanggal_pinjam']) ? date('Y-m-d', strtotime($r['tanggal_pinjam'] . ' +7 days')) : null);
        $sisa = $due ? (int) floor((strtotime($due) - strtotime(date('Y-m-d'))) / 86400) : null;
        if ($status === 'diajukan') {
            $badge = 'bg-blue-50 text-blue-700';
            $badge_text = 'Menunggu Validasi Ambil';
        } elseif ($status === 'disetujui') {
            if ($sisa !== null && $sisa < 0) { $badge = 'bg-red-50 text-red-700'; $badge_text = 'Terlambat'; }
            elseif ($sisa !== null && $sisa <= 3) { $badge = 'bg-amber-50 text-amber-700'; $badge_text = 'Mendekati Jatuh Tempo'; }
            else { $badge = 'bg-[#dcfce7] text-[#0c6b61]'; $badge_text = 'Dalam Masa Pinjam'; }
        } elseif ($status === 'dikembalikan') {
            $badge = 'bg-slate-100 text-slate-600'; $badge_text = 'Selesai';
        } else {
            $badge = 'bg-red-50 text-red-700'; $badge_text = 'Ditolak';
        }
        $rak = 'Rak ' . strtoupper(substr(preg_replace('/\s+/', '', $r['penerbit'] ?: 'A'), 0, 2)) . '-' . str_pad((string)$r['book_id'], 2, '0', STR_PAD_LEFT);
        ?>
        <article class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm flex flex-col gap-3">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="text-xs font-bold text-[#0e3b56] uppercase">Peminjam</div>
              <div class="font-bold text-slate-800 truncate"><?php echo htmlspecialchars($r['nama'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="text-xs text-slate-500">NIM: <?php echo htmlspecialchars($r['nim'], ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $badge; ?> flex-shrink-0">
              <?php echo htmlspecialchars($badge_text, ENT_QUOTES, 'UTF-8'); ?>
            </span>
          </div>

          <div class="bg-slate-50 rounded-lg p-3 flex flex-col gap-1">
            <div class="font-semibold text-slate-800 leading-snug"><?php echo htmlspecialchars($r['judul'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="text-xs text-slate-500">Pengarang: <?php echo htmlspecialchars($r['penulis'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="text-xs text-slate-500">Penerbit: <?php echo htmlspecialchars($r['penerbit'] ?: '-', ENT_QUOTES, 'UTF-8'); ?> • Rak: <?php echo htmlspecialchars($rak, ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="text-xs text-slate-500">Kode: <span class="font-mono">TRX-<?php echo (int)$r['id']; ?></span></div>
          </div>

          <div class="grid grid-cols-2 gap-2 text-xs">
            <div class="flex flex-col">
              <span class="text-slate-500">Tgl Pengajuan</span>
              <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($r['tanggal_pengajuan'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex flex-col">
              <span class="text-slate-500">Tgl Pinjam</span>
              <span class="font-semibold text-slate-800"><?php echo htmlspecialchars($r['tanggal_pinjam'] ?: '-', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="flex flex-col">
              <span class="text-slate-500">Batas Kembali</span>
              <span class="font-semibold text-slate-800"><?php echo $due ? htmlspecialchars($due, ENT_QUOTES, 'UTF-8') : '-'; ?></span>
            </div>
            <div class="flex flex-col">
              <span class="text-slate-500">Sisa Hari</span>
              <span class="font-semibold text-slate-800"><?php echo $sisa !== null ? $sisa . ' hari' : '-'; ?></span>
            </div>
          </div>

          <div class="flex flex-col gap-2 pt-1">
            <?php if ($status === 'diajukan'): ?>
              <div class="flex gap-2">
                <form method="post" class="flex-1">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                  <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                  <input type="hidden" name="aksi" value="setujui">
                  <button class="w-full h-10 bg-[#0e3b56] text-white rounded-lg font-semibold text-sm flex items-center justify-center gap-1" type="submit">
                    <span class="material-symbols-outlined text-base">check</span>Setujui
                  </button>
                </form>
                <form method="post" class="flex-1">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                  <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                  <input type="hidden" name="aksi" value="tolak">
                  <button class="w-full h-10 bg-red-50 text-red-700 rounded-lg font-semibold text-sm flex items-center justify-center gap-1" type="submit">
                    <span class="material-symbols-outlined text-base">close</span>Tolak
                  </button>
                </form>
              </div>
            <?php elseif ($status === 'disetujui'): ?>
              <button class="w-full h-10 bg-[#0e3b56] text-white rounded-lg font-semibold text-sm flex items-center justify-center gap-2" type="button" onclick="openExtendModal('TRX-<?php echo (int)$r['id']; ?>', '<?php echo htmlspecialchars($r['judul'], ENT_QUOTES, 'UTF-8'); ?>', <?php echo (int)$r['id']; ?>)">
                <span class="material-symbols-outlined text-base">update</span>Ajukan Perpanjangan (7 Hari)
              </button>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>">
                <input type="hidden" name="aksi" value="kembalikan">
                <button class="w-full h-10 bg-slate-100 text-slate-700 rounded-lg font-semibold text-sm flex items-center justify-center gap-2" type="submit">
                  <span class="material-symbols-outlined text-base">assignment_return</span>Konfirmasi Pengembalian
                </button>
              </form>
            <?php endif; ?>
            <button class="w-full h-10 bg-slate-50 text-slate-700 rounded-lg font-semibold text-sm flex items-center justify-center gap-2" type="button" onclick="openTicketModal('TRX-<?php echo (int)$r['id']; ?>')">
              <span class="material-symbols-outlined text-base">qr_code_2</span>Tampilkan Tiket Sirkulasi
            </button>
          </div>
        </article>
      <?php endwhile; ?>
    <?php endif; ?>
  </div>

  <!-- Modal Perpanjangan -->
  <div id="extend-modal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 flex flex-col gap-4 shadow-xl">
      <div class="flex items-center justify-between">
        <h4 class="text-lg font-bold text-[#0d2841]">Konfirmasi Perpanjangan</h4>
        <button class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-100" onclick="closeExtendModal()">
          <span class="material-symbols-outlined text-xl">close</span>
        </button>
      </div>
      <p class="text-sm text-slate-600">Anda akan memperpanjang masa pinjam selama <strong>7 hari kalender</strong> untuk buku:</p>
      <div class="p-3 rounded-lg bg-slate-50 flex flex-col gap-1">
        <span class="text-xs text-slate-400 font-mono" id="modal-loan-code">TRX-000</span>
        <span class="font-semibold text-slate-800" id="modal-book-title">Judul Buku</span>
      </div>
      <div class="flex gap-2 pt-2">
        <button class="flex-1 h-11 rounded-lg bg-slate-100 text-slate-700 font-semibold" onclick="closeExtendModal()">Batal</button>
        <form method="post" class="flex-1">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
          <input type="hidden" name="id" id="extend-id" value="">
          <input type="hidden" name="aksi" value="perpanjang">
          <button class="w-full h-11 rounded-lg bg-[#0e3b56] text-white font-semibold" type="submit">Setujui & Perpanjang</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Tiket -->
  <div id="ticket-modal" class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 flex flex-col gap-4 shadow-xl">
      <div class="flex items-center justify-between">
        <h4 class="text-lg font-bold text-[#0d2841]">Tiket Sirkulasi</h4>
        <button class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-100" onclick="closeTicketModal()">
          <span class="material-symbols-outlined text-xl">close</span>
        </button>
      </div>
      <div class="flex flex-col items-center justify-center p-4 rounded-xl bg-slate-50 text-center gap-2">
        <span class="text-xs text-[#089182] uppercase tracking-wider font-semibold">Nomor Reservasi Digital</span>
        <span class="font-mono text-2xl text-[#0d2841] tracking-widest font-bold" id="ticket-code">TRX-000</span>
      </div>
      <button class="w-full h-11 rounded-lg bg-[#0e3b56] text-white font-semibold" onclick="closeTicketModal()">Tutup Tiket</button>
    </div>
  </div>

  <footer class="bg-white border-t border-slate-200 mt-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-slate-500 text-sm">
      UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.
    </div>
  </footer>
</main>

<script>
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
  document.getElementById('extend-modal').addEventListener('click', function(e){ if (e.target === this) closeExtendModal(); });
  document.getElementById('ticket-modal').addEventListener('click', function(e){ if (e.target === this) closeTicketModal(); });
</script>
</body>
</html>