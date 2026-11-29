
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

// Hapus buku
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    $stmt = $db->prepare("SELECT COUNT(*) FROM transactions WHERE book_id = ? AND status IN ('diajukan','disetujui')");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $aktif = (int) $stmt->get_result()->fetch_row()[0];
    $stmt->close();

    if ($aktif > 0) {
        $_SESSION['flash_message'] = 'Buku tidak dapat dihapus karena masih memiliki transaksi aktif.';
    } else {
        $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['flash_message'] = 'Data buku berhasil dihapus.';
    }

    header('Location: buku.php');
    exit;
}

// Pencarian dan filter
$q = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');

$total_judul = (int) (($db->query("SELECT COUNT(*) c FROM books")->fetch_assoc()['c'] ?? 0));
$tersedia = (int) (($db->query("SELECT COUNT(*) c FROM books WHERE stok > 0")->fetch_assoc()['c'] ?? 0));
$stok_habis = (int) (($db->query("SELECT COUNT(*) c FROM books WHERE stok <= 0")->fetch_assoc()['c'] ?? 0));

$categories = [];
$catRes = $db->query("SELECT DISTINCT penerbit FROM books WHERE penerbit IS NOT NULL AND penerbit <> '' ORDER BY penerbit ASC");

if ($catRes) {
    while ($c = $catRes->fetch_assoc()) {
        $categories[] = $c['penerbit'];
    }
}

$sql = "SELECT * FROM books WHERE 1=1";
$params = [];
$types = '';

if ($q !== '') {
    $sql .= " AND (judul LIKE ? OR penulis LIKE ? OR penerbit LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

if ($kategori !== '') {
    $sql .= " AND penerbit = ?";
    $params[] = $kategori;
    $types .= 's';
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $books = $stmt->get_result();
} else {
    $books = $db->query("SELECT * FROM books ORDER BY created_at DESC");
}

$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>Kelola Data Buku - Panel Pustakawan</title>

<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

<script>
tailwind.config = {
    theme: {
        extend: {
            colors: {
                brand: {
                    navy: '#0d2841',
                    dark: '#132e48',
                    teal: '#089182',
                    'teal-light': '#dcfce7',
                    cyan: '#5eead4',
                    bg: '#f6f9fc',
                    border: '#e2e8f0',
                    gray: '#64748b'
                }
            },
            fontFamily: {
                sans: ['-apple-system', 'BlinkMacSystemFont', 'Segoe UI', 'Roboto', 'Helvetica', 'Arial', 'sans-serif']
            }
        }
    }
}
</script>

<style>
body {
    -webkit-tap-highlight-color: transparent;
    background-color: #eef2f7;
}

::-webkit-scrollbar {
    display: none;
}

* {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>

<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet"/>
</head>

<body class="flex justify-center text-slate-800 antialiased font-sans bg-[#eef2f7]">

<div class="w-full max-w-7xl bg-[#f8faff] min-h-screen pb-10 shadow-2xl relative flex flex-col">

<header class="bg-white px-4 md:px-8 pt-4 pb-3 border-b border-slate-100 flex items-center justify-between sticky top-0 z-30 shadow-sm">

    <div class="flex items-center space-x-3">
        <div class="w-10 h-10 rounded-lg bg-[#0e3b56]/10 flex items-center justify-center text-[#0e3b56] shrink-0 overflow-hidden">
            <img
                src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>"
                alt="Logo"
                class="h-8 w-auto object-contain"
                onerror="this.style.display='none'"
            />
        </div>

        <div>
            <h1 class="text-[13px] md:text-base font-bold text-[#0d2841] leading-tight">
                Panel Pustakawan Perpustakaan Digital
            </h1>

            <div class="flex items-center space-x-1.5 mt-0.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>

                <p class="text-[10px] md:text-xs text-slate-500 leading-snug">
                    Petugas Aktif:
                    <strong class="text-slate-700 font-semibold">
                        <?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>
                    </strong>
                </p>
            </div>
        </div>
    </div>

    <nav class="hidden md:flex items-center space-x-4 text-xs font-semibold">
        <a href="dashboard.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
            Halaman Utama
        </a>

        <a href="buku.php" class="text-[#0c6b61] bg-[#5ce4ce]/25 px-3 py-1.5 rounded-lg">
            Data Buku
        </a>

        <a href="tambah_buku.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
            Tambah Buku Baru
        </a>

        <a href="peminjaman.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
            Verifikasi
        </a>

        <a href="pengembalian.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
            Pengembalian
        </a>

        <a href="../auth/logout.php" class="text-red-600 hover:bg-red-50 px-3 py-1.5 rounded-lg border border-red-200">
            Logout
        </a>
    </nav>

</header>

<main class="p-3.5 md:p-8 space-y-6">

    <?php if ($flash !== ''): ?>
        <div class="mb-4 p-3 rounded-lg bg-blue-50 border border-blue-200 text-blue-800 text-sm font-medium">
            <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <nav aria-label="Breadcrumb" class="flex items-center space-x-1.5 text-xs text-slate-500">
        <span>Panel Pustakawan</span>
        <span class="material-symbols-outlined text-sm">chevron_right</span>
        <span class="text-[#089182] font-semibold">Data Buku</span>
    </nav>

    <!-- Judul halaman -->
    <section class="bg-white rounded-2xl p-4 md:p-6 border border-slate-200/80 shadow-sm space-y-3">

        <div class="space-y-1">
            <h2 class="text-base md:text-xl font-bold text-[#0d2841]">
                Kelola Data Buku
            </h2>

            <p class="text-xs md:text-sm text-slate-600">
                Kelola koleksi pustaka, stok eksemplar fisik, dan lokasi rak perpustakaan.
            </p>
        </div>

        <a href="tambah_buku.php"
           class="w-full md:w-auto h-11 bg-[#0e3b56] text-white rounded-lg font-semibold text-sm flex items-center justify-center space-x-2 shadow-sm hover:bg-[#0d2841] transition-colors">

            <span class="material-symbols-outlined text-lg">add</span>
            <span>Tambah Buku Baru</span>
        </a>

    </section>

    <!-- Statistik -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-3 md:gap-4">

        <div class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500">Total Judul</span>
                <span class="material-symbols-outlined text-[#0e3b56]">library_books</span>
            </div>

            <p class="text-2xl font-bold text-slate-900 mt-1">
                <?php echo $total_judul; ?>
            </p>
        </div>

        <div class="bg-[#dcfce7] rounded-xl p-4 border border-emerald-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-emerald-800">Tersedia</span>
                <span class="material-symbols-outlined text-emerald-700">check_circle</span>
            </div>

            <p class="text-2xl font-bold text-emerald-900 mt-1">
                <?php echo $tersedia; ?>
            </p>
        </div>

        <div class="bg-red-50 rounded-xl p-4 border border-red-200 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold text-red-700">Stok Habis</span>
                <span class="material-symbols-outlined text-red-600">error</span>
            </div>

            <p class="text-2xl font-bold text-red-800 mt-1">
                <?php echo $stok_habis; ?>
            </p>
        </div>

    </section>

    <!-- Pencarian -->
    <section class="space-y-3">

        <form action="buku.php" method="GET" class="flex flex-col md:flex-row gap-3">

            <input
                type="hidden"
                name="kategori"
                value="<?php echo htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8'); ?>"
            />

            <div class="relative flex-1">
                <span class="material-symbols-outlined text-slate-400 absolute left-3 top-1/2 -translate-y-1/2">
                    search
                </span>

                <input
                    name="q"
                    type="search"
                    value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="Cari judul buku, pengarang, atau ISBN..."
                    class="w-full h-11 pl-10 pr-3 rounded-lg bg-white border border-slate-200 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#0e3b56] transition-colors"
                />
            </div>

            <button type="submit"
                    class="h-11 px-6 rounded-lg bg-[#0e3b56] text-white font-semibold hover:bg-[#0d2841] transition-colors">
                Cari
            </button>

        </form>

        <!-- Filter penerbit -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">

            <?php $pillBase = ['q' => $q]; ?>

            <a href="buku.php?<?php echo htmlspecialchars(http_build_query(array_merge($pillBase, ['kategori' => ''])), ENT_QUOTES, 'UTF-8'); ?>"
               class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold <?php echo $kategori === '' ? 'bg-[#0e3b56] text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'; ?>">
                Semua
            </a>

            <?php foreach ($categories as $cat): ?>

                <a href="buku.php?<?php echo htmlspecialchars(http_build_query(array_merge($pillBase, ['kategori' => $cat])), ENT_QUOTES, 'UTF-8'); ?>"
                   class="shrink-0 px-3.5 py-1.5 rounded-full text-xs font-semibold <?php echo $kategori === $cat ? 'bg-[#0e3b56] text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'; ?>">

                    <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>

                </a>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Daftar buku -->
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">

        <?php if (!$books || $books->num_rows === 0): ?>

            <div class="col-span-full text-center text-slate-500 py-12 bg-white rounded-xl border border-slate-200">
                <span class="material-symbols-outlined text-5xl text-slate-300">
                    search_off
                </span>

                <p class="mt-2">Tidak ada data buku.</p>
            </div>

        <?php else: ?>

            <?php while ($b = $books->fetch_assoc()): ?>

                <?php
                // Membaca lokasi sampul dari database.
                $coverPath = trim($b['cover'] ?? '');

                $coverUrl = '';
                $coverExists = false;

                if ($coverPath !== '') {

                    // Jika sampul berupa URL Object Storage.
                    if (filter_var($coverPath, FILTER_VALIDATE_URL)) {

                        $coverUrl = $coverPath;
                        $coverExists = true;

                    } else {

                        // Jika sampul masih menggunakan path lokal lama.
                        $fileCover = dirname(__DIR__) . DIRECTORY_SEPARATOR .
                            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $coverPath);

                        if (is_file($fileCover)) {
                            $coverUrl = '../' . str_replace('\\', '/', $coverPath);
                            $coverExists = true;
                        }
                    }
                }
                ?>

                <article class="bg-white rounded-xl p-4 border border-slate-200 shadow-sm flex flex-col gap-3">

                    <div class="flex items-center justify-between gap-2">

                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-[#0e3b56]">
                            <?php echo htmlspecialchars($b['penerbit'] ?: 'Umum', ENT_QUOTES, 'UTF-8'); ?>
                        </span>

                        <?php if ((int)$b['stok'] > 0): ?>

                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#dcfce7] text-[#0c6b61]">
                                Tersedia: <?php echo (int)$b['stok']; ?>
                            </span>

                        <?php else: ?>

                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-50 text-red-700">
                                Stok Habis
                            </span>

                        <?php endif; ?>

                    </div>

                    <!-- FOTO SAMPUL BUKU -->
                    <div class="w-full h-48 rounded-lg overflow-hidden bg-slate-100 flex items-center justify-center">

                        <?php if ($coverExists): ?>

                            <img
                                src="<?php echo htmlspecialchars($coverUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="Sampul <?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-full h-full object-contain"
                                loading="lazy"
                                onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                            >

                            <div class="hidden flex-col items-center justify-center text-slate-400">
                                <span class="material-symbols-outlined text-5xl">menu_book</span>
                                <span class="text-xs mt-2">Sampul tidak ditemukan</span>
                            </div>

                        <?php else: ?>

                            <div class="flex flex-col items-center justify-center text-slate-400">
                                <span class="material-symbols-outlined text-5xl">menu_book</span>
                                <span class="text-xs mt-2">Sampul belum tersedia</span>
                            </div>

                        <?php endif; ?>

                    </div>

                    <!-- Informasi buku -->
                    <div class="flex flex-col gap-1">

                        <h3 class="font-semibold text-slate-800 line-clamp-2">
                            <?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?>
                        </h3>

                        <p class="text-sm text-slate-500 truncate">
                            <?php echo htmlspecialchars($b['penulis'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                    </div>

                    <!-- Detail buku -->
                    <div class="bg-slate-50 rounded-lg p-2.5 text-sm space-y-1 text-slate-500">

                        <div class="flex items-center justify-between">
                            <span>ISBN</span>
                            <span class="font-mono text-slate-700 font-medium">-</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span>Penerbit</span>
                            <span class="font-semibold text-slate-700">
                                <?php echo htmlspecialchars($b['penerbit'] ?: '-', ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span>Tahun</span>
                            <span class="font-semibold text-slate-700">
                                <?php echo htmlspecialchars($b['tahun_terbit'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>

                    </div>

                    <!-- Tombol aksi -->
                    <div class="grid grid-cols-2 gap-2 pt-1">

                        <a href="edit_buku.php?id=<?php echo (int)$b['id']; ?>"
                           class="h-9 rounded-lg bg-[#5eead4]/20 text-[#0c6b61] font-semibold text-sm flex items-center justify-center gap-1.5 hover:bg-[#5eead4]/40 transition-colors">

                            <span class="material-symbols-outlined text-lg">edit</span>
                            Edit
                        </a>

                        <button
                            class="w-full h-9 rounded-lg bg-red-50 text-red-700 font-semibold text-sm flex items-center justify-center gap-1.5 hover:bg-red-100 transition-colors"
                            type="button"
                            onclick="openDeleteModal(<?php echo (int)$b['id']; ?>)"
                        >
                            <span class="material-symbols-outlined text-lg">delete</span>
                            Hapus
                        </button>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php endif; ?>

    </section>

    <!-- Modal Konfirmasi Hapus -->
    <div id="delete-modal"
         class="hidden fixed inset-0 z-50 bg-black/40 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true">

        <div class="bg-white rounded-2xl max-w-md w-full p-6 flex flex-col gap-4 shadow-xl">

            <div class="flex items-center justify-between">

                <h4 class="text-lg font-bold text-[#0d2841]">
                    Konfirmasi Hapus
                </h4>

                <button
                    type="button"
                    class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-100"
                    onclick="closeDeleteModal()"
                >
                    <span class="material-symbols-outlined text-xl">close</span>
                </button>

            </div>

            <p class="text-sm text-slate-600">
                Yakin ingin menghapus buku ini? Tindakan tidak dapat dibatalkan.
            </p>

            <div class="flex gap-2 pt-2">

                <button
                    type="button"
                    class="flex-1 h-11 rounded-lg bg-slate-100 text-slate-700 font-semibold"
                    onclick="closeDeleteModal()"
                >
                    Batal
                </button>

                <form method="post" class="flex-1">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <input type="hidden" name="aksi" value="hapus">

                    <input type="hidden" name="id" id="delete-id" value="">

                    <button
                        class="w-full h-11 rounded-lg bg-red-600 text-white font-semibold"
                        type="submit"
                    >
                        Ya, Hapus
                    </button>

                </form>

            </div>

        </div>

    </div>

    <script>
    function openDeleteModal(id) {
        document.getElementById('delete-id').value = id;
        document.getElementById('delete-modal').classList.remove('hidden');
    }

    function closeDeleteModal() {
        document.getElementById('delete-modal').classList.add('hidden');
    }

    document.getElementById('delete-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeleteModal();
        }
    });
    </script>

    <footer class="bg-white border-t border-slate-200 mt-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-slate-500 text-sm">
            UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.
        </div>
    </footer>

</main>
</div>

</body>
</html>
