<?php
// Konfigurasi koneksi database MySQL (XAMPP)
// MySQL pada environment ini berjalan di port 3307.
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_perpustakaan';
$db_port = 3306;

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);

if ($conn->connect_error) {
    die('Koneksi database gagal: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

// Alias untuk kompatibilitas dengan kode yang memakai $koneksi
$koneksi = $conn;
?>