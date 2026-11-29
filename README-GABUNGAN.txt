PAKET GABUNGAN AUTH + ADMIN
===========================

Isi paket:
- auth/ : empat file autentikasi versi yang diperbarui
- admin/ : lima file admin yang dipertahankan dari ZIP sebelumnya

Perubahan pada auth dibanding ZIP sebelumnya:
1. cek_session.php tetap menyediakan cek_session() dan wajib_role().
2. proses_login.php memvalidasi email, password, dan role; memakai prepared statement,
   password_verify(), serta session_regenerate_id().
3. proses_register.php memvalidasi input, memeriksa duplikasi NIM/email, memakai
   password_hash(), dan menetapkan role pendaftar sebagai mahasiswa.
4. logout.php menghapus data session dan cookie session.

Kebutuhan integrasi:
- config/koneksi.php harus menyediakan koneksi MySQLi dengan variabel $conn atau $koneksi.
- Tabel users minimal memiliki kolom id, nim, nama, email, password, dan role.
- Form login mengirim POST ke auth/proses_login.php dengan field email dan password.
- Form registrasi mengirim POST ke auth/proses_register.php dengan field nama, nim,
  email, dan password.
- Halaman admin memanggil wajib_role('admin').
- Halaman mahasiswa dapat memanggil wajib_role('mahasiswa').

Catatan:
Paket ini bukan aplikasi lengkap yang berdiri sendiri. Folder config/, includes/,
halaman index, dashboard, dan database tetap harus tersedia dari proyek utama.
File admin tidak diubah dari ZIP sebelumnya. Uji integrasi dengan database proyek
sebelum digunakan bersama.
