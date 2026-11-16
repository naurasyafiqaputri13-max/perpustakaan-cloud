<?php
/**
 * mahasiswa/pengajuan.php
 * Form pengajuan peminjaman buku.
 * Catatan: stok TIDAK dikurangi di sini (dikurangi saat admin menyetujui).
 */
require_once '../config/koneksi.php';
require_once '../auth/cek_session.php';
require_once '../config/gcs_upload.php'; // untuk url_cover()

cek_session('mahasiswa');

// Sesuaikan jika variabel koneksi di koneksi.php bernama lain
$db = $conn ?? ($koneksi ?? null);
if (!($db instanceof mysqli)) {
    die('Koneksi database tidak ditemukan. Sesuaikan nama variabel koneksi di bagian atas file ini.');
}

$user_id = (int) $_SESSION['user_id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function set_flash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/* ---------------- Proses form ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token   = $_POST['csrf_token'] ?? '';
    $book_id = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        set_flash('danger', 'Sesi formulir tidak valid. Silakan coba lagi.');
    } elseif (!$book_id) {
        set_flash('danger', 'Silakan pilih buku yang ingin dipinjam.');
    } else {
        // 1) Pastikan buku ada dan stok tersedia (hanya dibaca, TIDAK diubah)
        $stmt = $db->prepare('SELECT id, judul, stok FROM books WHERE id = ?');
        $stmt->bind_param('i', $book_id);
        $stmt->execute();
        $buku = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$buku) {
            set_flash('danger', 'Buku tidak ditemukan.');
        } elseif ((int) $buku['stok'] < 1) {
            set_flash('warning', 'Maaf, stok buku "' . $buku['judul'] . '" sedang habis.');
        } else {
            // 2) Cegah pengajuan ganda untuk buku yang masih aktif
            $stmt = $db->prepare(
                "SELECT COUNT(*) AS jml FROM transactions
                 WHERE user_id = ? AND book_id = ? AND status IN ('diajukan','disetujui')"
            );
            $stmt->bind_param('ii', $user_id, $book_id);
            $stmt->execute();
            $aktif = (int) $stmt->get_result()->fetch_assoc()['jml'];
            $stmt->close();

            if ($aktif > 0) {
                set_flash('warning', 'Anda sudah memiliki pengajuan/peminjaman aktif untuk buku "' . $buku['judul'] . '".');
            } else {
                // 3) Simpan pengajuan, status otomatis "diajukan"
                $stmt = $db->prepare(
                    "INSERT INTO transactions (user_id, book_id, tanggal_pengajuan, status)
                     VALUES (?, ?, NOW(), 'diajukan')"
                );
                $stmt->bind_param('ii', $user_id, $book_id);

                if ($stmt->execute()) {
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    set_flash('success', 'Pengajuan peminjaman buku "' . $buku['judul'] . '" berhasil dikirim. Menunggu persetujuan admin.');
                    $stmt->close();
                    header('Location: riwayat.php');
                    exit;
                }
                $stmt->close();
                set_flash('danger', 'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.');
            }
        }
    }

    header('Location: pengajuan.php');
    exit;
}

/* ---------------- Data untuk tampilan ---------------- */
$hasil = $db->query('SELECT id, judul, penulis, penerbit, tahun_terbit, stok, cover FROM books ORDER BY judul ASC');
$daftar_buku = $hasil->fetch_all(MYSQLI_ASSOC);

$pilih_id = filter_input(INPUT_GET, 'book_id', FILTER_VALIDATE_INT) ?: 0;

$judul_halaman = 'Ajukan Peminjaman Buku';
require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h4 mb-3"><i class="bi bi-journal-plus me-2"></i>Ajukan Peminjaman Buku</h1>

        <div class="card shadow-sm">
            <div class="card-body">
                <?php if (empty($daftar_buku)): ?>
                    <div class="alert alert-info mb-0">Belum ada buku yang tersedia di perpustakaan.</div>
                <?php else: ?>
                <form method="post" action="pengajuan.php" id="formPengajuan" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                    <div class="mb-3">
                        <label for="book_id" class="form-label fw-semibold">Pilih Buku</label>
                        <select name="book_id" id="book_id" class="form-select" required>
                            <option value="">-- Pilih buku --</option>
                            <?php foreach ($daftar_buku as $b): ?>
                                <option value="<?= (int) $b['id'] ?>"
                                        data-penulis="<?= e($b['penulis']) ?>"
                                        data-penerbit="<?= e($b['penerbit']) ?>"
                                        data-tahun="<?= e($b['tahun_terbit']) ?>"
                                        data-stok="<?= (int) $b['stok'] ?>"
                                        data-cover="<?= e(url_cover($b['cover']) ?? '') ?>"
                                        <?= (int) $b['stok'] < 1 ? 'disabled' : '' ?>
                                        <?= $pilih_id === (int) $b['id'] ? 'selected' : '' ?>>
                                    <?= e($b['judul']) ?> (stok: <?= (int) $b['stok'] ?>)<?= (int) $b['stok'] < 1 ? ' - habis' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Silakan pilih buku terlebih dahulu.</div>
                    </div>

                    <!-- Detail buku terpilih -->
                    <div id="detailBuku" class="border rounded p-3 mb-3 bg-light d-none">
                        <div class="row g-3 align-items-center">
                            <div class="col-4 col-md-3" id="kolomCover">
                                <img id="detailCover" src="" alt="Cover buku" class="img-fluid rounded">
                            </div>
                            <div class="col">
                                <dl class="row mb-0 small">
                                    <dt class="col-sm-4">Penulis</dt>
                                    <dd class="col-sm-8" id="detailPenulis"></dd>
                                    <dt class="col-sm-4">Penerbit</dt>
                                    <dd class="col-sm-8" id="detailPenerbit"></dd>
                                    <dt class="col-sm-4">Tahun Terbit</dt>
                                    <dd class="col-sm-8" id="detailTahun"></dd>
                                    <dt class="col-sm-4">Stok Tersedia</dt>
                                    <dd class="col-sm-8" id="detailStok"></dd>
                                </dl>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info small">
                        <i class="bi bi-info-circle me-1"></i>
                        Pengajuan akan berstatus <strong>Diajukan</strong> dan menunggu persetujuan admin.
                        Stok buku baru berkurang setelah pengajuan disetujui.
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send me-1"></i>Kirim Pengajuan
                        </button>
                        <a href="riwayat.php" class="btn btn-outline-secondary">Lihat Riwayat</a>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const select = document.getElementById('book_id');
        const form   = document.getElementById('formPengajuan');
        if (!select) return;

        const detail = document.getElementById('detailBuku');

        function tampilkanDetail() {
            const opt = select.options[select.selectedIndex];
            if (!select.value) {
                detail.classList.add('d-none');
                return;
            }
            document.getElementById('detailPenulis').textContent  = opt.dataset.penulis;
            document.getElementById('detailPenerbit').textContent = opt.dataset.penerbit;
            document.getElementById('detailTahun').textContent    = opt.dataset.tahun;
            document.getElementById('detailStok').textContent     = opt.dataset.stok + ' eksemplar';

            const kolomCover = document.getElementById('kolomCover');
            const gambar     = document.getElementById('detailCover');
            if (opt.dataset.cover) {
                gambar.src = opt.dataset.cover;
                kolomCover.classList.remove('d-none');
            } else {
                kolomCover.classList.add('d-none');
            }
            detail.classList.remove('d-none');
        }

        select.addEventListener('change', function () {
            select.classList.remove('is-invalid');
            tampilkanDetail();
        });

        form.addEventListener('submit', function (ev) {
            if (!select.value) {
                ev.preventDefault();
                select.classList.add('is-invalid');
            }
        });

        tampilkanDetail();
    })();
</script>

<?php require_once '../includes/footer.php'; ?>
