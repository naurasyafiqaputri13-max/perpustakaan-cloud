<?php
require_once '../auth/cek_session.php';
wajib_role('mahasiswa');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);

// ==========================================
// PROFIL MAHASISWA
// ==========================================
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

// ==========================================
// KUOTA PEMINJAMAN
// ==========================================
$kuota_max = 3;
$aktif_pinjam = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) AS c
    FROM transactions
    WHERE user_id = ?
    AND status IN ('diajukan','disetujui')
");

if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();

    $aktif_pinjam = (int) (
        $stmt->get_result()->fetch_assoc()['c'] ?? 0
    );

    $stmt->close();
}

$sisa_kuota = max(0, $kuota_max - $aktif_pinjam);
$kuota_penuh = $aktif_pinjam >= $kuota_max;

// ==========================================
// PARAMETER PENCARIAN DAN FILTER
// ==========================================
$q        = trim($_GET['q'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$sort     = trim($_GET['sort'] ?? 'terbaru');

$allowed_sort = [
    'terbaru',
    'judul',
    'judul_desc',
    'stok',
    'tahun'
];

if (!in_array($sort, $allowed_sort, true)) {
    $sort = 'terbaru';
}

// ==========================================
// DAFTAR KATEGORI
// ==========================================
$categories = [];

$catRes = $conn->query("
    SELECT DISTINCT penerbit
    FROM books
    WHERE penerbit IS NOT NULL
    AND penerbit <> ''
    ORDER BY penerbit ASC
");

if ($catRes) {
    while ($c = $catRes->fetch_assoc()) {
        $categories[] = $c['penerbit'];
    }
}

// ==========================================
// QUERY DATA BUKU
// Data selalu dibaca dari tabel books
// yang sama dengan halaman admin.
// ==========================================
$sql = "SELECT * FROM books WHERE 1=1";

$params = [];
$types  = '';

if ($q !== '') {
    $sql .= " AND (
        judul LIKE ?
        OR penulis LIKE ?
        OR penerbit LIKE ?
    )";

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

switch ($sort) {
    case 'judul':
        $sql .= " ORDER BY judul ASC";
        break;

    case 'judul_desc':
        $sql .= " ORDER BY judul DESC";
        break;

    case 'stok':
        $sql .= " ORDER BY stok DESC";
        break;

    case 'tahun':
        $sql .= " ORDER BY tahun_terbit DESC";
        break;

    default:
        $sql .= " ORDER BY created_at DESC";
        break;
}

$stmt = $conn->prepare($sql);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $books = $stmt->get_result();
} else {
    $books = $conn->query("
        SELECT * FROM books
        ORDER BY created_at DESC
    ");
}

// ==========================================
// INFORMASI HALAMAN
// ==========================================
$logo_url = 'logo.png';

$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);

$jumlah_buku = $books ? (int) $books->num_rows : 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>Katalog Buku Mahasiswa - Perpustakaan Digital</title>

<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>

<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
    rel="stylesheet"
/>

<link
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap"
    rel="stylesheet"
/>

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
                "tertiary": "#001618",
                "inverse-surface": "#213145",
                "on-primary-fixed-variant": "#314863",
                "error": "#ba1a1a"
            },

            borderRadius: {
                "DEFAULT": "0.25rem",
                "lg": "0.5rem",
                "xl": "0.75rem",
                "full": "9999px"
            },

            spacing: {
                "space-xs": "0.25rem",
                "space-sm": "0.5rem",
                "space-md": "0.75rem",
                "space-lg": "1rem",
                "space-xl": "1.5rem",
                "gutter": "1rem",
                "margin": "1rem"
            },

            fontFamily: {
                "body-md": ["Plus Jakarta Sans"],
                "label-lg": ["Plus Jakarta Sans"],
                "headline-xl": ["Plus Jakarta Sans"],
                "body-lg": ["Plus Jakarta Sans"],
                "headline-md": ["Plus Jakarta Sans"],
                "body-sm": ["Plus Jakarta Sans"],
                "label-sm": ["Plus Jakarta Sans"],
                "headline-lg": ["Plus Jakarta Sans"],
                "label-md": ["Plus Jakarta Sans"]
            },

            fontSize: {
                "body-md": ["14px", {"lineHeight":"20px","fontWeight":"400"}],
                "label-lg": ["14px", {"lineHeight":"20px","fontWeight":"600"}],
                "headline-xl": ["30px", {"lineHeight":"38px","fontWeight":"700"}],
                "body-lg": ["16px", {"lineHeight":"24px","fontWeight":"400"}],
                "headline-md": ["18px", {"lineHeight":"26px","fontWeight":"600"}],
                "body-sm": ["12px", {"lineHeight":"18px","fontWeight":"400"}],
                "label-sm": ["11px", {"lineHeight":"14px","letterSpacing":"0.025em","fontWeight":"700"}],
                "headline-lg": ["22px", {"lineHeight":"30px","fontWeight":"700"}],
                "label-md": ["12px", {"lineHeight":"16px","fontWeight":"600"}]
            }
        }
    }
};
</script>

<style>
::-webkit-scrollbar {
    display: none;
}

* {
    -ms-overflow-style: none;
    scrollbar-width: none;
    -webkit-tap-highlight-color: transparent;
}

.material-symbols-outlined {
    font-variation-settings:
        'FILL' 0,
        'wght' 400,
        'GRAD' 0,
        'opsz' 24;
}

.nav-active .material-symbols-outlined {
    font-variation-settings:
        'FILL' 1,
        'wght' 600,
        'GRAD' 0,
        'opsz' 24;
}
</style>

</head>

<body class="font-body-md bg-background text-on-surface min-h-screen flex flex-col">

<!-- HEADER -->
<header class="sticky top-0 z-30 bg-white/95 backdrop-blur-md px-5 py-3.5 border-b border-slate-100 flex items-center justify-between shadow-xs">

    <div class="max-w-7xl mx-auto w-full flex items-center justify-between">

        <div class="flex items-center gap-3">

            <img
                src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>"
                alt="Logo Perpustakaan Digital"
                class="h-8 w-auto object-contain"
                onerror="this.style.display='none'"
            />

            <h1 class="text-base font-bold text-[#1A384C] tracking-tight">
                Perpustakaan Digital
            </h1>

        </div>

        <div class="flex items-center gap-3">

            <a
                href="../auth/logout.php"
                class="p-2 text-slate-500 hover:text-slate-700 transition"
                title="Logout (<?php echo htmlspecialchars($nama . ' - ' . $nim, ENT_QUOTES, 'UTF-8'); ?>)"
            >
                <svg class="w-6 h-6 fill-none stroke-currentColor stroke-2" viewBox="0 0 24 24">
                    <path
                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>
            </a>

            <a
                href="profil.php"
                class="w-9 h-9 rounded-full ring-2 ring-teal-500/30 overflow-hidden bg-slate-200 flex items-center justify-center text-slate-600 font-bold"
                title="<?php echo htmlspecialchars($nama . ' (' . $nim . ')', ENT_QUOTES, 'UTF-8'); ?>"
            >
                <?php echo htmlspecialchars(strtoupper(substr($nama, 0, 2)), ENT_QUOTES, 'UTF-8'); ?>
            </a>

        </div>

    </div>

</header>

<!-- NAVIGATION -->
<nav class="hidden md:flex w-full bg-white border-b border-slate-200 px-6 py-2 items-center gap-6 text-sm font-medium text-slate-600 max-w-7xl mx-auto">

    <a class="hover:text-[#0E7079]" href="dashboard.php">Beranda</a>

    <a class="text-[#0E7079] font-bold" href="katalog.php">Katalog</a>

    <a class="hover:text-[#0E7079]" href="peminjaman.php">Peminjaman</a>

    <a class="hover:text-[#0E7079]" href="riwayat.php">Riwayat</a>

    <a class="hover:text-[#0E7079]" href="profil.php">Profil</a>

    <a class="hover:text-rose-600 ml-auto" href="../auth/logout.php">Logout</a>

</nav>

<main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col gap-6">

    <!-- PESAN NOTIFIKASI -->
    <?php if ($flash !== ''): ?>

        <div class="rounded-lg bg-secondary-container/40 text-on-secondary-container p-3 text-sm font-medium">
            <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
        </div>

    <?php endif; ?>

    <!-- TOMBOL KEMBALI -->
    <div class="flex items-center">

        <a
            href="dashboard.php"
            class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-[#1A384C] hover:border-slate-300 transition-colors text-sm font-medium shadow-sm"
        >
            <svg class="w-5 h-5 fill-none stroke-currentColor stroke-2" viewBox="0 0 24 24">
                <path
                    d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                />
            </svg>

            Kembali ke Beranda
        </a>

    </div>

    <!-- JUDUL -->
    <section class="flex flex-col gap-1.5">

        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-label-sm font-label-sm text-outline">

            <span>Portal Mahasiswa</span>

            <span class="material-symbols-outlined text-[14px]">
                chevron_right
            </span>

            <span class="text-secondary font-semibold">
                Katalog Koleksi Buku
            </span>

        </nav>

        <div>

            <h2 class="text-headline-lg font-headline-lg text-on-surface">
                Katalog Buku Mahasiswa
            </h2>

            <p class="text-body-sm font-body-sm text-on-surface-variant mt-0.5">
                Eksplorasi ribuan literatur akademik, buku teks, dan referensi ilmiah kampus.
            </p>

        </div>

    </section>

    <!-- SEARCH -->
    <section class="bg-surface-container-lowest rounded-xl p-3.5 shadow-sm space-y-3">

        <form action="katalog.php" method="GET" id="search-form" class="space-y-3">

            <input
                type="hidden"
                name="kategori"
                value="<?php echo htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8'); ?>"
            />

            <div class="relative flex items-center">

                <span class="material-symbols-outlined text-outline absolute left-3.5 text-[20px] pointer-events-none">
                    search
                </span>

                <input
                    id="katalog-search-input"
                    name="q"
                    type="search"
                    value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>"
                    placeholder="Cari judul buku, pengarang, atau ISBN..."
                    class="w-full pl-10 pr-3.5 py-2.5 bg-surface-container-low rounded-lg text-body-md font-body-md text-on-surface placeholder:text-outline focus:outline-none focus:bg-surface-container-lowest transition-all"
                />

            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">

                <button
                    id="btn-filter-kategori"
                    type="button"
                    class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-lg bg-surface-container-low hover:bg-surface-container text-secondary text-label-lg font-label-lg transition-colors"
                >
                    <span class="material-symbols-outlined text-[18px]">tune</span>
                    <span>Filter Kategori</span>
                </button>

                <button
                    id="btn-submit-search"
                    type="submit"
                    class="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-lg bg-primary-container text-on-primary hover:bg-primary text-label-lg font-label-lg transition-colors shadow-sm"
                >
                    <span class="material-symbols-outlined text-[18px]">manage_search</span>
                    <span>Cari Pustaka</span>
                </button>

            </div>

        </form>

    </section>

    <!-- KATEGORI -->
    <section aria-label="Filter Cepat Kategori" class="flex items-center gap-2 overflow-x-auto py-1 -mx-4 px-4 no-scrollbar">

        <?php
        $pillBase = [
            'q' => $q,
            'sort' => $sort
        ];
        ?>

        <a
            href="katalog.php?<?php echo htmlspecialchars(http_build_query(array_merge($pillBase, ['kategori' => ''])), ENT_QUOTES, 'UTF-8'); ?>"
            class="whitespace-nowrap px-3.5 py-1.5 rounded-full text-label-sm font-label-sm <?php echo $kategori === '' ? 'bg-primary-container text-on-primary shadow-xs' : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors shadow-xs'; ?>"
        >
            Semua Kategori
        </a>

        <?php foreach ($categories as $cat): ?>

            <a
                href="katalog.php?<?php echo htmlspecialchars(http_build_query(array_merge($pillBase, ['kategori' => $cat])), ENT_QUOTES, 'UTF-8'); ?>"
                class="whitespace-nowrap px-3.5 py-1.5 rounded-full text-label-sm font-label-sm <?php echo $kategori === $cat ? 'bg-primary-container text-on-primary shadow-xs' : 'bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors shadow-xs'; ?>"
            >
                <?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>
            </a>

        <?php endforeach; ?>

    </section>

    <!-- RINGKASAN KUOTA -->
    <section class="flex flex-col gap-2.5">

        <div class="bg-surface-container-lowest rounded-xl p-3.5 shadow-sm flex items-center justify-between gap-3">

            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-lg bg-surface-container-high text-secondary flex items-center justify-center shrink-0">

                    <span class="material-symbols-outlined text-[22px]">
                        account_balance_wallet
                    </span>

                </div>

                <div class="min-w-0">

                    <p class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                        Status Hak Pinjam
                    </p>

                    <p class="text-body-md font-body-md font-semibold text-on-surface truncate">

                        Kuota Aktif:

                        <span class="text-secondary font-bold">
                            <?php echo $aktif_pinjam; ?> / <?php echo $kuota_max; ?> Buku
                        </span>

                    </p>

                </div>

            </div>

            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-label-sm font-label-sm bg-secondary-fixed text-on-secondary-fixed shrink-0">

                Tersisa <?php echo $sisa_kuota; ?>

            </span>

        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 px-1 text-body-sm font-body-sm text-on-surface-variant">

            <span>
                Menampilkan <strong><?php echo $jumlah_buku; ?></strong> koleksi buku
            </span>

            <form action="katalog.php" method="GET" class="flex items-center gap-2">

                <input
                    type="hidden"
                    name="q"
                    value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>"
                />

                <input
                    type="hidden"
                    name="kategori"
                    value="<?php echo htmlspecialchars($kategori, ENT_QUOTES, 'UTF-8'); ?>"
                />

                <span class="material-symbols-outlined text-[16px] text-secondary">
                    swap_vert
                </span>

                <select
                    name="sort"
                    onchange="this.form.submit()"
                    class="bg-transparent text-secondary font-label-sm font-semibold focus:outline-none"
                >

                    <option value="terbaru" <?php echo $sort === 'terbaru' ? 'selected' : ''; ?>>
                        Terbaru
                    </option>

                    <option value="judul" <?php echo $sort === 'judul' ? 'selected' : ''; ?>>
                        Judul A-Z
                    </option>

                    <option value="judul_desc" <?php echo $sort === 'judul_desc' ? 'selected' : ''; ?>>
                        Judul Z-A
                    </option>

                    <option value="stok" <?php echo $sort === 'stok' ? 'selected' : ''; ?>>
                        Stok Terbanyak
                    </option>

                    <option value="tahun" <?php echo $sort === 'tahun' ? 'selected' : ''; ?>>
                        Tahun Terbaru
                    </option>

                </select>

            </form>

        </div>

    </section>

    <!-- DAFTAR BUKU -->
    <section
        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6"
        id="katalog-book-list"
    >

        <?php if (!$books || $books->num_rows === 0): ?>

            <div class="col-span-full text-center text-on-surface-variant py-12 bg-surface-container-lowest rounded-xl">

                <span class="material-symbols-outlined text-5xl text-outline">
                    search_off
                </span>

                <p class="mt-2">
                    Tidak ada buku ditemukan.
                </p>

            </div>

        <?php else: ?>

            <?php while ($b = $books->fetch_assoc()): ?>

                <?php
                // ==========================================
                // INFORMASI BUKU
                // ==========================================
                $stok = (int) $b['stok'];

                $disabled = ($stok <= 0) || $kuota_penuh;

                $rak = 'Rak ' .
                    strtoupper(substr(
                        preg_replace('/\s+/', '', $b['penerbit'] ?: 'A'),
                        0,
                        2
                    )) .
                    '-' .
                    str_pad((string) $b['id'], 2, '0', STR_PAD_LEFT);

                // ==========================================
                // COVER BUKU
                // Mendukung:
                // 1. URL Object Storage IDCloudHost
                // 2. Path lokal covers/nama-file.jpg
                // ==========================================
                $cover_url = trim((string) ($b['cover'] ?? ''));

                $show_cover = false;
                $cover_src = '';

                if ($cover_url !== '') {

                    // Jika cover berupa URL
                    if (filter_var($cover_url, FILTER_VALIDATE_URL)) {

                        $url_scheme = strtolower(
                            (string) parse_url($cover_url, PHP_URL_SCHEME)
                        );

                        if (in_array($url_scheme, ['http', 'https'], true)) {
                            $cover_src = $cover_url;
                            $show_cover = true;
                        }

                    } else {

                        // Jika cover berupa path lokal
                        $cover_relative = ltrim(
                            str_replace('\\', '/', $cover_url),
                            '/'
                        );

                        // Cegah path keluar dari root proyek
                        if (
                            strpos($cover_relative, '../') !== 0 &&
                            strpos($cover_relative, '..\\') !== 0
                        ) {

                            $cover_file = dirname(__DIR__) .
                                DIRECTORY_SEPARATOR .
                                str_replace(
                                    '/',
                                    DIRECTORY_SEPARATOR,
                                    $cover_relative
                                );

                            if (is_file($cover_file)) {

                                $cover_src = '../' . $cover_relative;
                                $show_cover = true;

                            }
                        }
                    }
                }

                // ==========================================
                // STATUS STOK
                // ==========================================
                if ($stok <= 0) {

                    $status_text = 'Stok Habis / Dipinjam';
                    $status_class = 'bg-error-container text-on-error-container';
                    $status_dot = 'bg-error';

                } else {

                    $status_text = 'Tersedia ' . $stok . ' Eksemplar';
                    $status_class = 'bg-surface-container text-secondary';
                    $status_dot = 'bg-secondary';

                }
                ?>

                <article class="bg-surface-container-lowest rounded-xl p-3.5 shadow-sm flex flex-col gap-3 transition-transform active:scale-[0.99]">

                    <!-- KATEGORI DAN STATUS -->
                    <div class="flex items-center justify-between gap-2">

                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-label-sm font-label-sm bg-surface-container-high text-secondary font-semibold">

                            <?php echo htmlspecialchars($b['penerbit'] ?: 'Umum', ENT_QUOTES, 'UTF-8'); ?>

                        </span>

                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-label-sm font-label-sm <?php echo $status_class; ?> font-bold">

                            <span class="w-1.5 h-1.5 rounded-full <?php echo $status_dot; ?>"></span>

                            <?php echo htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8'); ?>

                        </span>

                    </div>

                    <!-- COVER BUKU -->
                    <div class="w-full h-44 rounded-lg overflow-hidden bg-surface-container-low relative">

                        <?php if ($show_cover): ?>

                            <img
                                class="w-full h-full object-contain"
                                src="<?php echo htmlspecialchars($cover_src, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="Sampul <?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                                loading="lazy"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            />

                        <?php endif; ?>

                        <div class="w-full h-full items-center justify-center text-outline <?php echo $show_cover ? 'hidden' : 'flex'; ?>">

                            <span class="material-symbols-outlined text-5xl">
                                menu_book
                            </span>

                        </div>

                    </div>

                    <!-- JUDUL DAN PENULIS -->
                    <div class="flex flex-col gap-1">

                        <h3 class="text-headline-md font-headline-md text-on-surface leading-snug line-clamp-2">

                            <?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?>

                        </h3>

                        <p class="text-body-sm font-body-sm text-on-surface-variant flex items-center gap-1.5">

                            <span class="material-symbols-outlined text-[15px] text-outline">
                                person
                            </span>

                            <?php echo htmlspecialchars($b['penulis'], ENT_QUOTES, 'UTF-8'); ?>

                        </p>

                    </div>

                    <!-- INFORMASI TAMBAHAN -->
                    <div class="bg-surface-container-low rounded-lg p-2.5 text-body-sm font-body-sm space-y-1">

                        <div class="flex items-center justify-between text-outline">

                            <span>ISBN</span>

                            <span class="font-mono text-on-surface font-medium">
                                -
                            </span>

                        </div>

                        <div class="flex items-center justify-between text-outline">

                            <span>Lokasi Rak</span>

                            <span class="font-semibold text-secondary">
                                <?php echo htmlspecialchars($rak, ENT_QUOTES, 'UTF-8'); ?>
                            </span>

                        </div>

                    </div>

                    <!-- TOMBOL AKSI -->
                    <div class="grid grid-cols-2 gap-2 pt-1">

                        <button
                            type="button"
                            class="w-full py-2.5 px-3 rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface font-label-lg text-label-lg flex items-center justify-center gap-1.5 transition-colors"
                            onclick="openDetailModal(this)"

                            data-judul="<?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?>"

                            data-penulis="<?php echo htmlspecialchars($b['penulis'], ENT_QUOTES, 'UTF-8'); ?>"

                            data-penerbit="<?php echo htmlspecialchars($b['penerbit'] ?: '-', ENT_QUOTES, 'UTF-8'); ?>"

                            data-tahun="<?php echo htmlspecialchars($b['tahun_terbit'], ENT_QUOTES, 'UTF-8'); ?>"

                            data-stok="<?php echo $stok; ?>"

                            data-rak="<?php echo htmlspecialchars($rak, ENT_QUOTES, 'UTF-8'); ?>"

                            data-desc="<?php echo htmlspecialchars($b['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        >

                            <span class="material-symbols-outlined text-[18px]">
                                info
                            </span>

                            Lihat Detail

                        </button>

                        <?php if ($stok <= 0): ?>

                            <button
                                type="button"
                                class="w-full py-2.5 px-3 rounded-lg bg-surface-container text-outline font-label-lg text-label-lg flex items-center justify-center gap-1.5 cursor-not-allowed opacity-80"
                                disabled
                            >

                                <span class="material-symbols-outlined text-[18px]">
                                    block
                                </span>

                                Stok Habis

                            </button>

                        <?php elseif ($kuota_penuh): ?>

                            <button
                                type="button"
                                class="w-full py-2.5 px-3 rounded-lg bg-surface-container text-outline font-label-lg text-label-lg flex items-center justify-center gap-1.5 cursor-not-allowed opacity-80"
                                disabled
                            >

                                <span class="material-symbols-outlined text-[18px]">
                                    block
                                </span>

                                Kuota Penuh

                            </button>

                        <?php else: ?>

                            <button
                                type="button"
                                class="w-full py-2.5 px-3 rounded-lg bg-primary-container text-on-primary hover:bg-primary font-label-lg text-label-lg flex items-center justify-center gap-1.5 transition-colors shadow-sm"

                                onclick="openLoanModal(this)"

                                data-id="<?php echo (int) $b['id']; ?>"

                                data-judul="<?php echo htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8'); ?>"

                                data-penulis="<?php echo htmlspecialchars($b['penulis'], ENT_QUOTES, 'UTF-8'); ?>"

                                data-rak="<?php echo htmlspecialchars($rak, ENT_QUOTES, 'UTF-8'); ?>"
                            >

                                <span class="material-symbols-outlined text-[18px]">
                                    bookmark_add
                                </span>

                                Ajukan Pinjam

                            </button>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endwhile; ?>

        <?php endif; ?>

    </section>

    <!-- KEBIJAKAN PEMINJAMAN -->
    <section class="bg-surface-container-low rounded-xl p-4 flex gap-3.5 items-start">

        <div class="w-10 h-10 rounded-xl bg-primary-container text-on-primary flex items-center justify-center shrink-0">

            <span class="material-symbols-outlined text-[20px]">
                help_outline
            </span>

        </div>

        <div class="flex flex-col gap-1">

            <h4 class="text-headline-md font-headline-md text-on-surface text-[15px]">
                Kebijakan Peminjaman Mandiri
            </h4>

            <p class="text-body-sm font-body-sm text-on-surface-variant leading-relaxed">
                Maksimal peminjaman mandiri 3 buku dalam satu waktu dengan durasi standar 7 hari kalender. Bawa KTM untuk verifikasi di meja sirkulasi.
            </p>

        </div>

    </section>

</main>

<!-- ==========================================
     DETAIL MODAL
========================================== -->
<div
    id="detail-modal"
    class="hidden fixed inset-0 z-[60] flex items-center justify-center bg-primary/60 backdrop-blur-xs p-4"
>

    <div class="bg-surface-container-lowest rounded-2xl max-w-lg w-full shadow-xl overflow-hidden">

        <div class="flex items-center justify-between p-5 border-b border-surface-container">

            <h3 class="text-headline-md font-headline-md text-on-surface">
                Detail Buku
            </h3>

            <button
                type="button"
                onclick="closeDetailModal()"
                class="w-9 h-9 rounded-full hover:bg-surface-container flex items-center justify-center text-on-surface-variant"
            >

                <span class="material-symbols-outlined">
                    close
                </span>

            </button>

        </div>

        <div class="p-5 space-y-3">

            <div>

                <div class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                    Judul
                </div>

                <div id="detail-judul" class="text-headline-md font-headline-md text-on-surface"></div>

            </div>

            <div class="grid grid-cols-2 gap-3">

                <div>

                    <div class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                        Penulis
                    </div>

                    <div id="detail-penulis" class="text-body-md font-body-md text-on-surface"></div>

                </div>

                <div>

                    <div class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                        Penerbit
                    </div>

                    <div id="detail-penerbit" class="text-body-md font-body-md text-on-surface"></div>

                </div>

                <div>

                    <div class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                        Tahun Terbit
                    </div>

                    <div id="detail-tahun" class="text-body-md font-body-md text-on-surface"></div>

                </div>

                <div>

                    <div class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                        Stok
                    </div>

                    <div id="detail-stok" class="text-body-md font-body-md text-on-surface"></div>

                </div>

                <div>

                    <div class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                        Lokasi Rak
                    </div>

                    <div id="detail-rak" class="text-body-md font-body-md text-on-surface"></div>

                </div>

            </div>

            <div>

                <div class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                    Deskripsi
                </div>

                <div id="detail-desc" class="text-body-md font-body-md text-on-surface-variant"></div>

            </div>

        </div>

    </div>

</div>

<!-- ==========================================
     MODAL PENGAJUAN PEMINJAMAN
========================================== -->
<div
    id="loan-modal"
    class="hidden fixed inset-0 z-[60] flex items-center justify-center bg-primary/60 backdrop-blur-xs p-4"
>

    <div class="bg-surface-container-lowest rounded-2xl max-w-lg w-full shadow-xl overflow-hidden">

        <div class="flex items-start justify-between p-5 border-b border-surface-container">

            <div class="flex items-center gap-3">

                <div class="w-10 h-10 rounded-xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center">

                    <span class="material-symbols-outlined text-[22px]">
                        assignment_turned_in
                    </span>

                </div>

                <div>

                    <h3 class="text-headline-md font-headline-md text-on-surface leading-tight">
                        Konfirmasi Pengajuan
                    </h3>

                    <p class="text-body-sm font-body-sm text-on-surface-variant">
                        Periksa kembali data sirkulasi akademik Anda
                    </p>

                </div>

            </div>

            <button
                type="button"
                onclick="closeLoanModal()"
                class="w-8 h-8 rounded-full bg-surface-container hover:bg-surface-container-high text-on-surface flex items-center justify-center transition-colors"
            >

                <span class="material-symbols-outlined text-[18px]">
                    close
                </span>

            </button>

        </div>

        <div class="p-5 space-y-4">

            <div class="bg-surface-container-low rounded-xl p-3 flex items-center gap-3">

                <div class="w-10 h-10 rounded-lg bg-primary-container text-on-primary flex items-center justify-center shrink-0">

                    <span class="material-symbols-outlined text-[20px]">
                        menu_book
                    </span>

                </div>

                <div class="min-w-0">

                    <p class="text-label-sm font-label-sm text-outline uppercase tracking-wider">
                        Buku Terpilih
                    </p>

                    <p
                        class="text-body-md font-body-md font-bold text-on-surface truncate"
                        id="modal-book-title"
                    >
                        Judul Buku
                    </p>

                    <p
                        class="text-body-sm font-body-sm text-on-surface-variant truncate"
                        id="modal-book-author"
                    >
                        Penulis • Rak
                    </p>

                </div>

            </div>

            <div class="bg-surface-container-lowest rounded-xl p-3.5 space-y-2.5 text-body-sm font-body-sm shadow-xs border border-surface-container">

                <div class="flex items-center justify-between text-on-surface-variant">

                    <span class="flex items-center gap-1.5">

                        <span class="material-symbols-outlined text-[16px] text-outline">
                            badge
                        </span>

                        Nama Peminjam

                    </span>

                    <span class="font-semibold text-on-surface">

                        <?php echo htmlspecialchars($nama, ENT_QUOTES, 'UTF-8'); ?>

                    </span>

                </div>

                <div class="flex items-center justify-between text-on-surface-variant">

                    <span class="flex items-center gap-1.5">

                        <span class="material-symbols-outlined text-[16px] text-outline">
                            numbers
                        </span>

                        Nomor Induk Mahasiswa

                    </span>

                    <span class="font-mono font-semibold text-on-surface">

                        <?php echo htmlspecialchars($nim, ENT_QUOTES, 'UTF-8'); ?>

                    </span>

                </div>

                <div class="flex items-center justify-between text-on-surface-variant">

                    <span class="flex items-center gap-1.5">

                        <span class="material-symbols-outlined text-[16px] text-outline">
                            schedule
                        </span>

                        Durasi Peminjaman

                    </span>

                    <span class="font-semibold text-secondary">
                        7 Hari Kalender
                    </span>

                </div>

                <div class="flex items-center justify-between text-on-surface-variant">

                    <span class="flex items-center gap-1.5">

                        <span class="material-symbols-outlined text-[16px] text-outline">
                            calendar_month
                        </span>

                        Batas Pengembalian

                    </span>

                    <span class="font-bold text-error">

                        <?php echo date('d F Y', strtotime('+7 days')); ?>

                    </span>

                </div>

            </div>

            <form action="ajukan.php" method="POST" class="space-y-3">

                <input
                    type="hidden"
                    name="book_id"
                    id="loan-book-id"
                    value=""
                />

                <input
                    type="hidden"
                    name="user_id"
                    value="<?php echo $user_id; ?>"
                />

                <div class="flex items-start gap-2.5">

                    <input
                        type="checkbox"
                        id="persetujuan"
                        name="persetujuan"
                        value="1"
                        checked
                        class="mt-1 w-4 h-4 rounded text-primary focus:ring-0 accent-[#0f2942]"
                    />

                    <label
                        for="persetujuan"
                        class="text-body-sm font-body-sm text-on-surface-variant leading-snug cursor-pointer select-none"
                    >
                        Saya menyetujui regulasi pemeliharaan buku dan batas waktu pengembalian.
                    </label>

                </div>

                <div class="grid grid-cols-5 gap-2 pt-2">

                    <button
                        type="button"
                        onclick="closeLoanModal()"
                        class="col-span-2 h-11 rounded-lg bg-surface-container font-label-lg text-label-lg text-on-surface hover:bg-surface-container-high transition-colors"
                    >
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="col-span-3 h-11 rounded-lg bg-primary font-label-lg text-label-lg text-on-primary hover:bg-primary-container transition-colors flex items-center justify-center gap-1.5 shadow-sm"
                    >

                        <span class="material-symbols-outlined text-[18px]">
                            send
                        </span>

                        <span>Konfirmasi &amp; Kirim</span>

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<!-- ==========================================
     JAVASCRIPT
========================================== -->
<script>

function openDetailModal(btn) {

    document.getElementById('detail-judul').textContent =
        btn.dataset.judul || '';

    document.getElementById('detail-penulis').textContent =
        btn.dataset.penulis || '';

    document.getElementById('detail-penerbit').textContent =
        btn.dataset.penerbit || '';

    document.getElementById('detail-tahun').textContent =
        btn.dataset.tahun || '';

    document.getElementById('detail-stok').textContent =
        btn.dataset.stok || '0';

    document.getElementById('detail-rak').textContent =
        btn.dataset.rak || '-';

    document.getElementById('detail-desc').textContent =
        btn.dataset.desc || '-';

    document.getElementById('detail-modal').classList.remove('hidden');
}

function closeDetailModal() {

    document.getElementById('detail-modal').classList.add('hidden');

}

function openLoanModal(btnOrTitle, author, rak) {

    let id = '';
    let title = '';
    let penulis = '';
    let lokasi = '';

    if (btnOrTitle && btnOrTitle.dataset) {

        id = btnOrTitle.dataset.id || '';
        title = btnOrTitle.dataset.judul || '';
        penulis = btnOrTitle.dataset.penulis || '';
        lokasi = btnOrTitle.dataset.rak || '';

    } else {

        title = btnOrTitle || '';
        penulis = author || '';
        lokasi = rak || '';

    }

    document.getElementById('loan-book-id').value = id;

    document.getElementById('modal-book-title').textContent =
        title;

    document.getElementById('modal-book-author').textContent =
        penulis + ' • ' + lokasi;

    document.getElementById('loan-modal').classList.remove('hidden');

}

function closeLoanModal() {

    document.getElementById('loan-modal').classList.add('hidden');

}

// Alias kompatibilitas
const openBorrowModal = openLoanModal;
const closeBorrowModal = closeLoanModal;

// Tutup modal jika area luar diklik
document.getElementById('detail-modal').addEventListener('click', function(e) {

    if (e.target === this) {
        closeDetailModal();
    }

});

document.getElementById('loan-modal').addEventListener('click', function(e) {

    if (e.target === this) {
        closeLoanModal();
    }

});

// Tombol filter kategori
document.getElementById('btn-filter-kategori').addEventListener('click', function() {

    const kategori = <?php echo json_encode($kategori); ?>;

    const pilihan = document.querySelector('select[name="sort"]');

    const daftarKategori = <?php echo json_encode($categories); ?>;

    let pesan = 'Pilih nomor kategori:\n0. Semua Kategori\n';

    daftarKategori.forEach(function(item, index) {
        pesan += (index + 1) + '. ' + item + '\n';
    });

    const jawaban = prompt(pesan);

    if (jawaban === null) {
        return;
    }

    const nomor = parseInt(jawaban, 10);

    if (nomor === 0) {

        window.location.href = 'katalog.php?q=' +
            encodeURIComponent(<?php echo json_encode($q); ?>);

    } else if (
        Number.isInteger(nomor) &&
        nomor >= 1 &&
        nomor <= daftarKategori.length
    ) {

        const params = new URLSearchParams();

        params.set('q', <?php echo json_encode($q); ?>);
        params.set('kategori', daftarKategori[nomor - 1]);

        window.location.href = 'katalog.php?' + params.toString();

    }

});

</script>

<!-- FOOTER -->
<footer class="bg-surface-container-lowest border-t border-surface-container mt-8">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-on-surface-variant text-body-sm font-body-sm">

        UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.

    </div>

</footer>

</body>
</html>
