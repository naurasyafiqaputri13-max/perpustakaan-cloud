<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

$db = $conn ?? $koneksi ?? null;
if (!$db instanceof mysqli) {
    header('Location: lupa_password.php?error=' . urlencode('Koneksi database tidak ditemukan.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lupa_password.php');
    exit;
}

$identity = trim((string) ($_POST['identity'] ?? ''));
$forgot_confirmed = (string) ($_POST['forgot_confirmed'] ?? '0');
$new_password = (string) ($_POST['new_password'] ?? '');
$confirm_password = (string) ($_POST['confirm_password'] ?? '');

if ($forgot_confirmed !== '1') {
    header('Location: lupa_password.php?error=' . urlencode('Harap konfirmasi permintaan lupa kata sandi terlebih dahulu.'));
    exit;
}

if ($identity === '') {
    header('Location: lupa_password.php?error=' . urlencode('Identitas akun (NIM/NIP atau email) wajib diisi.'));
    exit;
}

if (strlen($new_password) < 8) {
    header('Location: lupa_password.php?error=' . urlencode('Kata sandi baru minimal 8 karakter.'));
    exit;
}

if ($new_password !== $confirm_password) {
    header('Location: lupa_password.php?error=' . urlencode('Konfirmasi kata sandi baru tidak cocok.'));
    exit;
}

$stmt = $db->prepare("SELECT id FROM users WHERE nim = ? OR LOWER(email) = LOWER(?) LIMIT 1");
if (!$stmt) {
    header('Location: lupa_password.php?error=' . urlencode('Terjadi kesalahan pada query.'));
    exit;
}
$stmt->bind_param('ss', $identity, $identity);
$stmt->execute();
$res = $stmt->get_result();
$user = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$user) {
    header('Location: lupa_password.php?error=' . urlencode('Akun dengan identitas tersebut tidak ditemukan.'));
    exit;
}

$hash = password_hash($new_password, PASSWORD_DEFAULT);
$stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
if (!$stmt) {
    header('Location: lupa_password.php?error=' . urlencode('Terjadi kesalahan saat memperbarui kata sandi.'));
    exit;
}
$stmt->bind_param('si', $hash, $user['id']);
if ($stmt->execute()) {
    $stmt->close();
    header('Location: lupa_password.php?status=success');
    exit;
}
$stmt->close();
header('Location: lupa_password.php?error=' . urlencode('Gagal memperbarui kata sandi. Coba lagi.'));
exit;
?>