<?php
/**
 * mahasiswa/riwayat.php
 * Riwayat peminjaman milik mahasiswa yang sedang login.
 */
require_once '../config/koneksi.php';
require_once '../auth/cek_session.php';

cek_session('mahasiswa');

$db = $conn ?? ($koneksi ?? null);
if (!($db instanceof mysqli)) {
    die('Koneksi database tidak ditemukan. Sesuaikan nama variabel koneksi di bagian atas file ini.');
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $db->prepare(
    'SELECT t.id, t.tanggal_pengajuan, t.tanggal_pinjam, t.tanggal_kembali, t.status,
            b.judul, b.penulis
     FROM transactions t
     JOIN books b ON b.id = t.book_id
     WHERE t.user_id = ?
     ORDER BY t.tanggal_pengajuan DESC, t.id DESC'
);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$riwayat = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Label & warna badge per status
$status_info = [
    'diajukan'     => ['Diajukan',     'bg-warning text-dark'],
    'disetujui'    => ['Disetujui',    'bg-success'],
    'ditolak'      => ['Ditolak',      'bg-danger'],
    'dikembalikan' => ['Dikembalikan', 'bg-info text-dark'],
];

// Ringkasan jumlah per status
$ringkasan = array_fill_keys(array_keys($status_info), 0);
foreach ($riwayat as $r) {
    if (isset($ringkasan[$r['status']])) {
        $ringkasan[$r['status']]++;
    }
}

function format_tanggal($nilai, $dengan_jam = false)
{
    if (empty($nilai)) {
        return '-';
    }
    $ts = strtotime($nilai);
    return $ts ? date($dengan_jam ? 'd/m/Y H:i' : 'd/m/Y', $ts) : '-';
}

$judul_halaman = 'Riwayat Peminjaman';
require_once '../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h4 mb-0"><i class="bi bi-clock-history me-2"></i>Riwayat Peminjaman</h1>
    <a href="pengajuan.php" class="btn btn-primary btn-sm">
        <i class="bi bi-journal-plus me-1"></i>Ajukan Peminjaman Baru
    </a>
</div>

<!-- Ringkasan status -->
<div class="row g-2 mb-3">
    <?php foreach ($status_info as $kode => [$label, $kelas]): ?>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm text-center">
                <div class="card-body py-2">
                    <span class="badge <?= e($kelas) ?>"><?= e($label) ?></span>
                    <div class="fs-4 fw-semibold"><?= (int) $ringkasan[$kode] ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($riwayat)): ?>
            <div class="p-4 text-center text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                Belum ada riwayat peminjaman.
                <div class="mt-2"><a href="pengajuan.php">Ajukan peminjaman pertama Anda</a></div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center">No</th>
                            <th scope="col">Judul Buku</th>
                            <th scope="col">Tgl. Pengajuan</th>
                            <th scope="col">Tgl. Pinjam</th>
                            <th scope="col">Tgl. Kembali</th>
                            <th scope="col" class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayat as $i => $r):
                            [$label, $kelas] = $status_info[$r['status']] ?? [ucfirst($r['status']), 'bg-secondary'];
                        ?>
                            <tr>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($r['judul']) ?></div>
                                    <div class="small text-muted"><?= e($r['penulis']) ?></div>
                                </td>
                                <td><?= e(format_tanggal($r['tanggal_pengajuan'], true)) ?></td>
                                <td><?= e(format_tanggal($r['tanggal_pinjam'])) ?></td>
                                <td><?= e(format_tanggal($r['tanggal_kembali'])) ?></td>
                                <td class="text-center">
                                    <span class="badge <?= e($kelas) ?>"><?= e($label) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
