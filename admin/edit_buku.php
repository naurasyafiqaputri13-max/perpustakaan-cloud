
<?php
require_once '../auth/cek_session.php';
wajib_role('admin');

require_once '../config/koneksi.php';
require_once '../includes/fungsi.php';
require_once '../includes/object_storage.php';

$db = $conn ?? $koneksi ?? null;

if (!$db instanceof mysqli) {
    die('Koneksi database tidak ditemukan.');
}

$logo_url = '../logo.png';
$nama = $_SESSION['nama'] ?? 'Admin Perpustakaan';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    exit('ID buku tidak valid.');
}

// Ambil data buku
$stmt = $db->prepare("SELECT * FROM books WHERE id = ?");

if (!$stmt) {
    die('Gagal mempersiapkan query buku.');
}

$stmt->bind_param('i', $id);
$stmt->execute();

$data = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$data) {
    http_response_code(404);
    exit('Buku tidak ditemukan.');
}

$error = '';
$coverLama = $data['cover'] ?? '';

// Fungsi untuk menampilkan foto sampul
function tampilkanCover($cover)
{
    if (empty($cover)) {
        return '';
    }

    // Jika berupa URL Object Storage, gunakan langsung
    if (filter_var($cover, FILTER_VALIDATE_URL)) {
        return $cover;
    }

    // Jika berupa path lokal dari data lama
    return '../' . ltrim($cover, '/\\');
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    cek_csrf();

    $judul_buku = trim($_POST['judul'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $penerbit = trim($_POST['penerbit'] ?? '');
    $tahun = (int) ($_POST['tahun'] ?? 0);
    $stok = (int) ($_POST['stok'] ?? -1);
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    // Pertahankan sampul lama jika tidak ada gambar baru
    $coverBaru = $coverLama;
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

    // Proses upload sampul baru ke Object Storage
    if (
        $error === '' &&
        isset($_FILES['cover']) &&
        $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {

            $error = 'Upload foto gagal. Silakan coba kembali.';

        } elseif ($_FILES['cover']['size'] > 5 * 1024 * 1024) {

            $error = 'Ukuran foto maksimal 5 MB.';

        } else {

            $tmpFile = $_FILES['cover']['tmp_name'];

            // Periksa MIME file
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpFile);

            $formatDiizinkan = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatDiizinkan[$mime])) {

                $error = 'Format foto harus JPG, JPEG, atau WEBP.';

            } elseif (@getimagesize($tmpFile) === false) {

                $error = 'File yang diunggah bukan gambar yang valid.';

            } else {

                try {

                    // Upload langsung ke IDCloudHost Object Storage
                    $hasilUpload = uploadCoverObjectStorage(
                        $tmpFile,
                        $mime,
                        $formatDiizinkan[$mime]
                    );

                    // Simpan URL publik sebagai cover baru
                    $coverBaru = $hasilUpload['url'];

                    // Simpan key untuk menghapus jika database gagal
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

    // Update data buku ke database
    if ($error === '') {

        try {

            $stmt = $db->prepare("
                UPDATE books
                SET judul = ?,
                    penulis = ?,
                    penerbit = ?,
                    tahun_terbit = ?,
                    deskripsi = ?,
                    stok = ?,
                    cover = ?
                WHERE id = ?
            ");

            if (!$stmt) {
                throw new Exception('Query update gagal dipersiapkan.');
            }

            $stmt->bind_param(
                'sssisisi',
                $judul_buku,
                $penulis,
                $penerbit,
                $tahun,
                $deskripsi,
                $stok,
                $coverBaru,
                $id
            );

            if ($stmt->execute()) {

                $stmt->close();

                // Sampul lama sengaja tidak dihapus dari Object Storage.
                // Ini menjaga file lama tetap aman.

                $_SESSION['flash_message'] = 'Data buku berhasil diperbarui.';

                header('Location: buku.php');
                exit;

            } else {

                $stmt->close();

                throw new Exception('Gagal memperbarui data buku.');
            }

        } catch (Throwable $e) {

            // Hapus sampul baru jika database gagal diperbarui
            if ($coverObjectKey !== null) {
                hapusCoverObjectStorage($coverObjectKey);
            }

            error_log(
                'Update buku gagal: ' . $e->getMessage()
            );

            $error = 'Terjadi kesalahan saat memperbarui data buku. Silakan coba kembali.';
        }
    }

    // Pertahankan data yang sudah diinput jika terjadi kesalahan
    $data['judul'] = $judul_buku;
    $data['penulis'] = $penulis;
    $data['penerbit'] = $penerbit;
    $data['tahun_terbit'] = $tahun;
    $data['stok'] = $stok;
    $data['deskripsi'] = $deskripsi;

    // Jika upload baru berhasil tetapi update database gagal,
    // tampilkan kembali sampul lama.
    $data['cover'] = $coverLama;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<title>Edit Buku - Panel Pustakawan</title>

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
                    cyan: '#5eead4'
                }
            }
        }
    }
}
</script>

<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet"/>

<style>
body {
    -webkit-tap-highlight-color: transparent;
    background-color: #eef2f7;
}

::-webkit-scrollbar {
    display: none;
}

* {
    scrollbar-width: none;
}
</style>

</head>

<body class="flex justify-center text-slate-800 antialiased font-sans bg-[#eef2f7]">

<div class="w-full max-w-7xl bg-[#f8faff] min-h-screen pb-10 shadow-2xl relative flex flex-col">

    <!-- HEADER -->
    <header class="bg-white px-4 md:px-8 pt-4 pb-3 border-b border-slate-100 flex items-center justify-between sticky top-0 z-30 shadow-sm">

        <div class="flex items-center space-x-3">

            <div class="w-10 h-10 rounded-lg bg-[#0e3b56]/10 flex items-center justify-center shrink-0 overflow-hidden">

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

                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>

                    <p class="text-[10px] md:text-xs text-slate-500">
                        Petugas Aktif:

                        <strong class="text-slate-700">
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

            <a href="tambah_buku.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
                Tambah Buku Baru
            </a>

            <a href="peminjaman.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
                Verifikasi
            </a>

            <a href="pengembalian.php" class="text-slate-600 hover:text-[#0d2841] px-2 py-1.5">
                Pengembalian
            </a>

            <a href="../auth/logout.php" class="text-red-600 px-3 py-1.5 rounded-lg border border-red-200 hover:bg-red-50">
                Logout
            </a>

        </nav>

    </header>

    <!-- KONTEN UTAMA -->
    <main class="p-3.5 md:p-8 space-y-6">

        <?php if ($error !== ''): ?>

            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>

        <?php endif; ?>

        <!-- BREADCRUMB -->
        <nav class="flex items-center space-x-1.5 text-xs text-slate-500">

            <a href="dashboard.php" class="hover:text-[#089182]">
                Panel Pustakawan
            </a>

            <span class="material-symbols-outlined text-sm">chevron_right</span>

            <a href="buku.php" class="hover:text-[#089182]">
                Data Buku
            </a>

            <span class="material-symbols-outlined text-sm">chevron_right</span>

            <span class="text-[#089182] font-semibold">
                Edit Buku
            </span>

        </nav>

        <!-- FORM EDIT -->
        <section class="bg-white rounded-2xl p-4 md:p-6 border border-slate-200/80 shadow-sm space-y-5 max-w-3xl">

            <div class="space-y-1">

                <h2 class="text-base md:text-xl font-bold text-[#0d2841]">
                    Edit Buku
                </h2>

                <p class="text-xs md:text-sm text-slate-600">
                    Perbarui informasi dan foto sampul koleksi buku.
                </p>

            </div>

            <form
                action="edit_buku.php?id=<?php echo (int) $id; ?>"
                class="flex flex-col gap-4"
                method="POST"
                enctype="multipart/form-data"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>"
                >

                <input type="hidden" name="id" value="<?php echo (int) $id; ?>">

                <!-- JUDUL -->
                <div class="flex flex-col gap-1.5">

                    <label class="text-sm font-semibold text-slate-700" for="judul">
                        Judul Buku <span class="text-red-600">*</span>
                    </label>

                    <input
                        class="w-full h-11 px-3 rounded-lg bg-slate-50 border border-slate-200 focus:outline-none focus:border-[#0e3b56] focus:ring-1 focus:ring-[#0e3b56]"
                        id="judul"
                        name="judul"
                        required
                        type="text"
                        value="<?php echo htmlspecialchars($data['judul'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                </div>

                <!-- PENULIS -->
                <div class="flex flex-col gap-1.5">

                    <label class="text-sm font-semibold text-slate-700" for="penulis">
                        Penulis <span class="text-red-600">*</span>
                    </label>

                    <input
                        class="w-full h-11 px-3 rounded-lg bg-slate-50 border border-slate-200 focus:outline-none focus:border-[#0e3b56] focus:ring-1 focus:ring-[#0e3b56]"
                        id="penulis"
                        name="penulis"
                        required
                        type="text"
                        value="<?php echo htmlspecialchars($data['penulis'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                </div>

                <!-- PENERBIT -->
                <div class="flex flex-col gap-1.5">

                    <label class="text-sm font-semibold text-slate-700" for="penerbit">
                        Penerbit <span class="text-red-600">*</span>
                    </label>

                    <input
                        class="w-full h-11 px-3 rounded-lg bg-slate-50 border border-slate-200 focus:outline-none focus:border-[#0e3b56] focus:ring-1 focus:ring-[#0e3b56]"
                        id="penerbit"
                        name="penerbit"
                        required
                        type="text"
                        value="<?php echo htmlspecialchars($data['penerbit'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                </div>

                <!-- TAHUN DAN STOK -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div class="flex flex-col gap-1.5">

                        <label class="text-sm font-semibold text-slate-700" for="tahun">
                            Tahun Terbit <span class="text-red-600">*</span>
                        </label>

                        <input
                            class="w-full h-11 px-3 rounded-lg bg-slate-50 border border-slate-200 focus:outline-none focus:border-[#0e3b56] focus:ring-1 focus:ring-[#0e3b56]"
                            id="tahun"
                            max="2155"
                            min="1000"
                            name="tahun"
                            required
                            type="number"
                            value="<?php echo htmlspecialchars((string) $data['tahun_terbit'], ENT_QUOTES, 'UTF-8'); ?>"
                        >

                    </div>

                    <div class="flex flex-col gap-1.5">

                        <label class="text-sm font-semibold text-slate-700" for="stok">
                            Stok Buku <span class="text-red-600">*</span>
                        </label>

                        <input
                            class="w-full h-11 px-3 rounded-lg bg-slate-50 border border-slate-200 focus:outline-none focus:border-[#0e3b56] focus:ring-1 focus:ring-[#0e3b56]"
                            id="stok"
                            min="0"
                            name="stok"
                            required
                            type="number"
                            value="<?php echo htmlspecialchars((string) $data['stok'], ENT_QUOTES, 'UTF-8'); ?>"
                        >

                    </div>

                </div>

                <!-- DESKRIPSI -->
                <div class="flex flex-col gap-1.5">

                    <label class="text-sm font-semibold text-slate-700" for="deskripsi">
                        Deskripsi Buku
                    </label>

                    <textarea
                        class="w-full p-3 rounded-lg bg-slate-50 border border-slate-200 focus:outline-none focus:border-[#0e3b56] focus:ring-1 focus:ring-[#0e3b56]"
                        id="deskripsi"
                        name="deskripsi"
                        rows="4"
                    ><?php echo htmlspecialchars($data['deskripsi'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>

                </div>

                <!-- FOTO SAMPUL BUKU -->
                <div class="flex flex-col gap-3">

                    <div>

                        <label class="text-sm font-semibold text-slate-700">
                            Foto Sampul Buku
                        </label>

                        <p class="text-xs text-slate-500 mt-1">
                            Kelola gambar sampul buku yang ditampilkan pada katalog.
                        </p>

                    </div>

                    <div class="flex flex-col sm:flex-row gap-4 p-4 rounded-xl border border-slate-200 bg-slate-50">

                        <!-- SAMPUL SAAT INI -->
                        <div class="w-32 shrink-0">

                            <div class="w-32 h-44 rounded-lg overflow-hidden bg-white border border-slate-200 flex items-center justify-center">

                                <?php if (!empty($data['cover'])): ?>

                                    <img
                                        src="<?php echo htmlspecialchars(tampilkanCover($data['cover']), ENT_QUOTES, 'UTF-8'); ?>"
                                        alt="Sampul buku saat ini"
                                        class="w-full h-full object-contain"
                                        onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');"
                                    >

                                    <div class="hidden flex-col items-center text-slate-400">
                                        <span class="material-symbols-outlined text-4xl">broken_image</span>
                                        <span class="text-xs">Gambar tidak ditemukan</span>
                                    </div>

                                <?php else: ?>

                                    <div class="flex flex-col items-center text-slate-400">
                                        <span class="material-symbols-outlined text-4xl">menu_book</span>
                                        <span class="text-xs mt-1">Belum ada sampul</span>
                                    </div>

                                <?php endif; ?>

                            </div>

                            <p class="text-xs text-center text-slate-500 mt-2">
                                Sampul saat ini
                            </p>

                        </div>

                        <!-- PILIH FOTO BARU -->
                        <div class="flex-1 flex flex-col justify-center gap-3">

                            <div>

                                <p class="text-sm font-semibold text-slate-700">
                                    Ganti Foto Sampul
                                </p>

                                <p class="text-xs text-slate-500 mt-1">
                                    Pilih gambar dari perangkat untuk mengganti sampul yang lama.
                                </p>

                            </div>

                            <label
                                for="cover"
                                class="inline-flex items-center justify-center gap-2 w-full sm:w-fit px-4 py-2.5 rounded-lg bg-[#0e3b56] text-white text-sm font-semibold cursor-pointer hover:bg-[#0d2841] transition-colors"
                            >

                                <span class="material-symbols-outlined text-lg">upload_file</span>

                                Pilih Foto Baru

                            </label>

                            <input
                                id="cover"
                                name="cover"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="hidden"
                            >

                            <p id="namaFileCover" class="text-xs text-slate-500">
                                Belum ada foto baru dipilih.
                            </p>

                            <p class="text-xs text-slate-400">
                                JPG, PNG, atau WEBP. Maksimal 5 MB.
                            </p>

                        </div>

                    </div>

                    <!-- PREVIEW FOTO BARU -->
                    <div
                        id="previewContainer"
                        class="hidden p-4 rounded-xl border border-emerald-200 bg-emerald-50"
                    >

                        <p class="text-sm font-semibold text-emerald-800 mb-3">

                            <span class="material-symbols-outlined text-base align-middle">
                                check_circle
                            </span>

                            Preview Sampul Baru

                        </p>

                        <div class="flex items-center gap-4">

                            <img
                                id="previewCover"
                                class="w-24 h-32 object-contain rounded-lg border border-slate-200 bg-white"
                                alt="Preview sampul baru"
                            >

                            <div>

                                <p class="text-sm font-semibold text-slate-700">
                                    Foto siap digunakan
                                </p>

                                <p class="text-xs text-slate-500 mt-1">
                                    Sampul lama akan diganti setelah perubahan berhasil disimpan.
                                </p>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- TOMBOL -->
                <div class="flex flex-col sm:flex-row items-center gap-3 pt-3 border-t border-slate-100">

                    <a
                        href="buku.php"
                        class="w-full sm:flex-1 h-11 rounded-lg bg-slate-100 text-slate-700 font-semibold flex items-center justify-center hover:bg-slate-200 transition-colors"
                    >
                        Batal
                    </a>

                    <button
                        class="w-full sm:flex-[2] h-11 bg-[#0e3b56] text-white rounded-lg font-semibold flex items-center justify-center gap-2 shadow-sm hover:bg-[#0d2841] transition-colors"
                        type="submit"
                    >

                        <span class="material-symbols-outlined text-lg">
                            save
                        </span>

                        <span>Simpan Perubahan</span>

                    </button>

                </div>

            </form>

        </section>

    </main>

    <!-- FOOTER -->
    <footer class="bg-white border-t border-slate-200 mt-8">

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 text-center text-slate-500 text-sm">
            UPT Perpustakaan &amp; Layanan Koleksi Akademik • Hak Cipta © 2025 Kampus Terpadu. Seluruh Hak Dilindungi.
        </div>

    </footer>

</div>

<!-- PREVIEW FOTO -->
<script>
let previewUrl = null;

document.getElementById('cover').addEventListener('change', function(event) {

    const file = event.target.files[0];

    const preview = document.getElementById('previewCover');
    const container = document.getElementById('previewContainer');
    const namaFile = document.getElementById('namaFileCover');

    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }

    if (!file) {
        container.classList.add('hidden');
        namaFile.textContent = 'Belum ada foto baru dipilih.';
        preview.src = '';
        return;
    }

    const formatDiizinkan = [
        'image/jpeg',
        'image/png',
        'image/webp'
    ];

    if (!formatDiizinkan.includes(file.type)) {

        alert('Format foto harus JPG, JPEG, atau WEBP.');

        event.target.value = '';

        container.classList.add('hidden');

        namaFile.textContent = 'Belum ada foto baru dipilih.';

        return;
    }

    if (file.size > 5 * 1024 * 1024) {

        alert('Ukuran foto maksimal 5 MB.');

        event.target.value = '';

        container.classList.add('hidden');

        namaFile.textContent = 'Belum ada foto baru dipilih.';

        return;
    }

    previewUrl = URL.createObjectURL(file);

    preview.src = previewUrl;

    container.classList.remove('hidden');

    namaFile.textContent = 'File dipilih: ' + file.name;

});
</script>

</body>
</html>
