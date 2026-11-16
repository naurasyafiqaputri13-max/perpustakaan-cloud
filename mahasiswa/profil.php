<?php
/**
 * mahasiswa/profil.php
 * Profil akun mahasiswa yang sedang login (hanya baca).
 */
require_once '../config/koneksi.php';
require_once '../auth/cek_session.php';

cek_session('mahasiswa');

$db = $conn ?? ($koneksi ?? null);
if (!($db instanceof mysqli)) {
    die('Koneksi database tidak ditemukan. Sesuaikan nama variabel koneksi di bagian atas file ini.');
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $db->prepare('SELECT nim, nama, email, role, created_at FROM users WHERE id = ?');
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Akun tidak ditemukan (mis. sudah dihapus): akhiri sesi
if (!$user) {
    session_unset();
    session_destroy();
    header('Location: ../index.php?error=belum_login');
    exit;
}

$label_role = ['mahasiswa' => 'Mahasiswa', 'admin' => 'Admin'];
$tgl_daftar = strtotime($user['created_at']);

$judul_halaman = 'Profil Saya';
require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <h1 class="h4 mb-3"><i class="bi bi-person-circle me-2"></i>Profil Saya</h1>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center"
                         style="width: 80px; height: 80px; font-size: 2rem;">
                        <?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?>
                    </div>
                    <h2 class="h5 mt-2 mb-0"><?= e($user['nama']) ?></h2>
                    <span class="badge bg-primary mt-1"><?= e($label_role[$user['role']] ?? $user['role']) ?></span>
                </div>

                <dl class="row mb-0">
                    <dt class="col-sm-4">NIM</dt>
                    <dd class="col-sm-8"><?= e($user['nim']) ?></dd>

                    <dt class="col-sm-4">Nama Lengkap</dt>
                    <dd class="col-sm-8"><?= e($user['nama']) ?></dd>

                    <dt class="col-sm-4">Email</dt>
                    <dd class="col-sm-8"><?= e($user['email']) ?></dd>

                    <dt class="col-sm-4">Peran</dt>
                    <dd class="col-sm-8"><?= e($label_role[$user['role']] ?? $user['role']) ?></dd>

                    <dt class="col-sm-4">Terdaftar Sejak</dt>
                    <dd class="col-sm-8"><?= $tgl_daftar ? e(date('d/m/Y H:i', $tgl_daftar)) : '-' ?></dd>
                </dl>
            </div>
            <div class="card-footer bg-white text-end">
                <a href="riwayat.php" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-clock-history me-1"></i>Lihat Riwayat Peminjaman
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
