
<?php
require_once '../auth/cek_session.php';
wajib_role('admin');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';
require_once '../includes/object_storage.php';

$db = $conn ?? $koneksi ?? null;

if (!$db instanceof mysqli) {
    die("Koneksi database tidak ditemukan.");
}

$logo_url = '../logo.png';
$nama = $_SESSION['nama'] ?? 'Admin Perpustakaan';

$error = '';

$judul_buku = '';
$penulis = '';
$penerbit = '';
$tahun = 2024;
$stok = 0;
$deskripsi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $judul_buku = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $tahun = (int) ($_POST['tahun'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? -1);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    $cover = null;
    $coverObjectKey = null;

    // Validasi data buku
    if (
        $judul_buku === '' ||
        $penulis === '' ||
        $penerbit === '' ||
        $stok < 0 ||
        $tahun < 1000 ||
        $tahun > 2155
    ) {
        $error = 'Periksa kembali judul, penulis, penerbit, tahun, dan stok.';
    }

    // Proses upload sampul ke Object Storage
    if ($error === '' && isset($_FILES['cover'])) {

        if ($_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {

                $error = 'Upload foto gagal. Silakan coba kembali.';

            } elseif ($_FILES['cover']['size'] > 3 * 1024 * 1024) {

                $error = 'Ukuran foto maksimal 3 MB.';

            } else {

                $tmp_file = $_FILES['cover']['tmp_name'];

                // Periksa MIME file
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp_file);
                finfo_close($finfo);

                $format_diizinkan = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($format_diizinkan[$mime])) {

                    $error = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';

                } elseif (@getimagesize($tmp_file) === false) {

                    $error = 'File yang dipilih bukan gambar yang valid.';

                } else {

                    try {

                        // Upload langsung ke IDCloudHost Object Storage
                        $hasilUpload = uploadCoverObjectStorage(
                            $tmp_file,
                            $mime,
                            $format_diizinkan[$mime]
                        );

                        // URL publik disimpan ke database
                        $cover = $hasilUpload['url'];

                        // Simpan key untuk menghapus file jika database gagal
                        $coverObjectKey = $hasilUpload['key'];

                    } catch (Throwable $e) {

                        error_log(
                            'Upload sampul Object Storage gagal: ' .
                            $e->getMessage()
                        );

                        $error = 'Gagal mengunggah sampul ke penyimpanan cloud. Silakan coba kembali.';
                    }
                }
            }
        }
    }

    // Simpan data buku ke database
    if ($error === '') {

        try {

            $stmt = $db->prepare(
                "INSERT INTO books
                (
                    judul,
                    penulis,
                    penerbit,
                    tahun_terbit,
                    deskripsi,
                    stok,
                    cover,
                    created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())"
            );

            if (!$stmt) {
                throw new Exception('Query database gagal dipersiapkan.');
            }

            $stmt->bind_param(
                'sssisis',
                $judul_buku,
                $penulis,
                $penerbit,
                $tahun,
                $deskripsi,
                $stok,
                $cover
            );

            if ($stmt->execute()) {

                $stmt->close();

                $_SESSION['flash_message'] = 'Buku berhasil ditambahkan.';

                header('Location: buku.php');
                exit;

            } else {

                $stmt->close();

                throw new Exception('Gagal menyimpan data buku.');
            }

        } catch (Throwable $e) {

            // Hapus sampul dari Object Storage jika database gagal
            if ($coverObjectKey !== null) {
                hapusCoverObjectStorage($coverObjectKey);
            }

            error_log(
                'Penyimpanan buku gagal: ' . $e->getMessage()
            );

            $error = 'Terjadi kesalahan saat menyimpan data buku. Silakan coba kembali.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>Tambah Buku - Panel Pustakawan</title>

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
                sans: [
                    '-apple-system',
                    'BlinkMacSystemFont',
                    'Segoe UI',
                    'Roboto',
                    'Helvetica',
                    'Arial',
                    'sans-serif'
                ]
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

<link
    href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap"
    rel="stylesheet"
/>

</head>

<body class="flex justify-center text-slate-800 antialiased font-sans bg-[#eef2f7]">

<div class="w-full max-w-7xl bg-[#f8faff] min-h-screen pb-10 shadow-2xl relative flex flex-col">

<!-- HEADER -->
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

        <a href="buku.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
            Data Buku
        </a>

        <a href="tambah_buku.php" class="text-[#0c6b61] bg-[#5ce4ce]/25 px-3 py-1.5 rounded-lg">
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

<!-- KONTEN -->
<main class="p-3.5 md:p-8 space-y-6">

    <?php if ($error !== ''): ?>

        <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>

    <?php endif; ?>

    <!-- BREADCRUMB -->
    <nav aria-label="Breadcrumb" class="flex items-center space-x-1.5 text-xs text-slate-500">

        <span>Panel Pustakawan</span>

        <span class="material-symbols-outlined text-sm">
            chevron_right
        </span>

        <span class="text-[#089182] font-semibold">
            Tambah Buku
        </span>

    </nav>

    <!-- FORM TAMBAH BUKU -->
    <section class="bg-white rounded-2xl p-4 md:p-6 border border-slate-200/80 shadow-sm space-y-4 max-w-3xl">

        <div class="space-y-1">

            <h2 class="text-base md:text-xl font-bold text-[#0d2841]">
                Tambah Buku Baru
            </h2>

            <p class="text-xs md:text-sm text-slate-600">
                Input koleksi pustaka baru ke database.
            </p>

        </div>

        <form
            action="tambah_buku.php"
            class="flex flex-col gap-4"
            method="POST"
            enctype="multipart/form-data"
        >

            <!-- CSRF TOKEN -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
            />

            <!-- JUDUL -->
            <div class="flex flex-col gap-1.5">

                <label class="text-sm font-semibold text-slate-700" for="judul">
                    Judul Buku <span class="text-red-600">*</span>
                </label>

                <input
                    class="w-full h-11 px-3 rounded-lg bg-slate-50 text-slate-800 border border-slate-200 focus:outline-none focus:border-[#0e3b56]"
                    id="judul"
                    name="judul"
                    placeholder="Judul buku"
                    required
                    type="text"
                    value="<?php echo htmlspecialchars($judul_buku, ENT_QUOTES, 'UTF-8'); ?>"
                />

            </div>

            <!-- PENULIS -->
            <div class="flex flex-col gap-1.5">

                <label class="text-sm font-semibold text-slate-700" for="penulis">
                    Penulis <span class="text-red-600">*</span>
                </label>

                <input
                    class="w-full h-11 px-3 rounded-lg bg-slate-50 text-slate-800 border border-slate-200 focus:outline-none focus:border-[#0e3b56]"
                    id="penulis"
                    name="penulis"
                    placeholder="Nama penulis"
                    required
                    type="text"
                    value="<?php echo htmlspecialchars($penulis, ENT_QUOTES, 'UTF-8'); ?>"
                />

            </div>

            <!-- PENERBIT -->
            <div class="flex flex-col gap-1.5">

                <label class="text-sm font-semibold text-slate-700" for="penerbit">
                    Penerbit <span class="text-red-600">*</span>
                </label>

                <input
                    class="w-full h-11 px-3 rounded-lg bg-slate-50 text-slate-800 border border-slate-200 focus:outline-none focus:border-[#0e3b56]"
                    id="penerbit"
                    name="penerbit"
                    placeholder="Nama penerbit"
                    required
                    type="text"
                    value="<?php echo htmlspecialchars($penerbit, ENT_QUOTES, 'UTF-8'); ?>"
                />

            </div>

            <!-- TAHUN DAN STOK -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div class="flex flex-col gap-1.5">

                    <label class="text-sm font-semibold text-slate-700" for="tahun">
                        Tahun Terbit <span class="text-red-600">*</span>
                    </label>

                    <input
                        class="w-full h-11 px-3 rounded-lg bg-slate-50 text-slate-800 border border-slate-200 focus:outline-none focus:border-[#0e3b56]"
                        id="tahun"
                        max="2155"
                        min="1000"
                        name="tahun"
                        required
                        type="number"
                        value="<?php echo htmlspecialchars((string)$tahun, ENT_QUOTES, 'UTF-8'); ?>"
                    />

                </div>

                <div class="flex flex-col gap-1.5">

                    <label class="text-sm font-semibold text-slate-700" for="stok">
                        Stok <span class="text-red-600">*</span>
                    </label>

                    <input
                        class="w-full h-11 px-3 rounded-lg bg-slate-50 text-slate-800 border border-slate-200 focus:outline-none focus:border-[#0e3b56]"
                        id="stok"
                        min="0"
                        name="stok"
                        required
                        type="number"
                        value="<?php echo htmlspecialchars((string)$stok, ENT_QUOTES, 'UTF-8'); ?>"
                    />

                </div>

            </div>

            <!-- DESKRIPSI -->
            <div class="flex flex-col gap-1.5">

                <label class="text-sm font-semibold text-slate-700" for="deskripsi">
                    Deskripsi
                </label>

                <textarea
                    class="w-full p-3 rounded-lg bg-slate-50 text-slate-800 border border-slate-200 focus:outline-none focus:border-[#0e3b56]"
                    id="deskripsi"
                    name="deskripsi"
                    rows="3"
                ><?php echo htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8'); ?></textarea>

            </div>

            <!-- UPLOAD FOTO -->
            <div class="flex flex-col gap-2">

                <label class="text-sm font-semibold text-slate-700" for="cover">
                    Foto Sampul Buku
                </label>

                <div class="border-2 border-dashed border-slate-300 rounded-xl p-4 bg-slate-50">

                    <input
                        class="w-full text-sm text-slate-700 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-[#0e3b56] file:text-white file:font-semibold hover:file:bg-[#0d2841]"
                        id="cover"
                        name="cover"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                    />

                    <p class="text-xs text-slate-500 mt-2">
                        Format JPG, JPEG, PNG, atau WEBP. Maksimal 3 MB.
                    </p>

                </div>

                <!-- PREVIEW FOTO -->
                <div id="preview-container" class="hidden mt-2">

                    <p class="text-sm font-semibold text-slate-700 mb-2">
                        Preview Foto:
                    </p>

                    <img
                        id="preview-cover"
                        src=""
                        alt="Preview sampul buku"
                        class="w-40 h-52 object-cover rounded-lg border border-slate-200 shadow-sm"
                    />

                    <p id="preview-name" class="text-xs text-slate-500 mt-2"></p>

                </div>

            </div>

            <!-- TOMBOL -->
            <div class="flex items-center gap-3 pt-2">

                <a
                    href="buku.php"
                    class="flex-1 h-11 rounded-lg bg-slate-100 text-slate-700 font-semibold flex items-center justify-center hover:bg-slate-200"
                >
                    Batal
                </a>

                <button
                    class="flex-[2] h-11 bg-[#0e3b56] text-white rounded-lg font-semibold flex items-center justify-center gap-2 shadow-sm hover:bg-[#0d2841] transition-colors"
                    type="submit"
                >

                    <span class="material-symbols-outlined text-lg">
                        save
                    </span>

                    <span>Simpan Buku</span>

                </button>

            </div>

        </form>

    </section>

</main>

</div>

<!-- JAVASCRIPT PREVIEW FOTO -->
<script>
const inputCover = document.getElementById('cover');
const preview = document.getElementById('preview-cover');
const previewContainer = document.getElementById('preview-container');
const previewName = document.getElementById('preview-name');

let previewUrl = null;

inputCover.addEventListener('change', function () {

    const file = this.files[0];

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }

    if (!file) {
        previewContainer.classList.add('hidden');
        preview.src = '';
        previewName.textContent = '';
        return;
    }

    const allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!allowedTypes.includes(file.type)) {
        alert('Format foto harus JPG, PNG, atau WEBP.');
        this.value = '';
        previewContainer.classList.add('hidden');
        return;
    }

    if (file.size > 3 * 1024 * 1024) {
        alert('Ukuran foto maksimal 3 MB.');
        this.value = '';
        previewContainer.classList.add('hidden');
        return;
    }

    previewUrl = URL.createObjectURL(file);

    preview.src = previewUrl;

    previewName.textContent =
        file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';

    previewContainer.classList.remove('hidden');

});
</script>

</body>
</html>