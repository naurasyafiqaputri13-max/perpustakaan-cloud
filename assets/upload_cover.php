<?php
/**
 * admin/upload_cover.php
 * Form unggah cover buku -> Google Cloud Storage -> simpan path ke books.cover.
 * Hanya untuk admin.
 */
require_once '../config/koneksi.php';
require_once '../auth/cek_session.php';
require_once '../config/gcs_upload.php';

cek_session('admin');

$db = $conn ?? ($koneksi ?? null);
if (!($db instanceof mysqli)) {
    die('Koneksi database tidak ditemukan. Sesuaikan nama variabel koneksi di bagian atas file ini.');
}

function h($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pesan = null;
$tipe  = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token   = $_POST['csrf_token'] ?? '';
    $book_id = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $pesan = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
        $tipe  = 'danger';
    } elseif (!$book_id) {
        $pesan = 'Silakan pilih buku terlebih dahulu.';
        $tipe  = 'danger';
    } else {
        $stmt = $db->prepare('SELECT id, cover FROM books WHERE id = ?');
        $stmt->bind_param('i', $book_id);
        $stmt->execute();
        $buku = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$buku) {
            $pesan = 'Buku tidak ditemukan.';
            $tipe  = 'danger';
        } else {
            $hasil = upload_cover_ke_gcs($_FILES['cover'] ?? []);

            if (!$hasil['sukses']) {
                $pesan = $hasil['pesan'];
                $tipe  = 'danger';
            } else {
                $stmt = $db->prepare('UPDATE books SET cover = ? WHERE id = ?');
                $stmt->bind_param('si', $hasil['path'], $book_id);
                $ok = $stmt->execute();
                $stmt->close();

                if ($ok) {
                    $pesan = 'Cover buku berhasil diunggah dan disimpan.';
                    $tipe  = 'success';
                } else {
                    $pesan = 'File terunggah, tetapi gagal menyimpan path ke database.';
                    $tipe  = 'danger';
                }
            }
        }
    }
}

$daftar_buku = $db->query('SELECT id, judul, cover FROM books ORDER BY judul ASC')->fetch_all(MYSQLI_ASSOC);
$maks_mb     = COVER_MAKS_BYTE / 1024 / 1024;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Unggah Cover Buku | Perpustakaan Cloud</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 760px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">Unggah Cover Buku</h1>
        <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-<?= h($tipe) ?>"><?= h($pesan) ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) COVER_MAKS_BYTE ?>">

                <div class="mb-3">
                    <label for="book_id" class="form-label">Pilih Buku</label>
                    <select name="book_id" id="book_id" class="form-select" required>
                        <option value="">-- Pilih buku --</option>
                        <?php foreach ($daftar_buku as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= h($b['judul']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="cover" class="form-label">File Cover</label>
                    <input type="file" name="cover" id="cover" class="form-control"
                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                    <div class="form-text">Format: JPG, PNG, atau WEBP. Ukuran maksimal <?= h($maks_mb) ?> MB.</div>
                </div>

                <div class="mb-3 d-none" id="wadahPratinjau">
                    <img id="pratinjau" alt="Pratinjau cover" class="img-thumbnail" style="max-height: 220px;">
                </div>

                <button type="submit" class="btn btn-primary">Unggah Cover</button>
            </form>
        </div>
    </div>
</div>

<script>
    // Validasi sisi klien (validasi utama tetap di server)
    const inputCover = document.getElementById('cover');
    const maksByte   = <?= (int) COVER_MAKS_BYTE ?>;
    const tipeBoleh  = ['image/jpeg', 'image/png', 'image/webp'];

    inputCover.addEventListener('change', function () {
        const wadah = document.getElementById('wadahPratinjau');
        const gambar = document.getElementById('pratinjau');
        const berkas = this.files[0];
        wadah.classList.add('d-none');
        if (!berkas) return;

        if (!tipeBoleh.includes(berkas.type)) {
            alert('Format file harus JPG, PNG, atau WEBP.');
            this.value = '';
            return;
        }
        if (berkas.size > maksByte) {
            alert('Ukuran file maksimal <?= h($maks_mb) ?> MB.');
            this.value = '';
            return;
        }
        gambar.src = URL.createObjectURL(berkas);
        wadah.classList.remove('d-none');
    });
</script>
</body>
</html>
