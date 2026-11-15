**Status Progres Minggu 1:** **Pembuatan proyek `Perpustakaan-Cloud-Kel5` di GCP Console selesai; menunggu aktivasi billing/kredit edukasi untuk pembuatan instance VM dan bucket GCS.**

# Rancangan Infrastruktur Cloud & Jaringan
**Proyek: Sistem Informasi Peminjaman Perpustakaan Berbasis Cloud (Kelompok 5)  
Penanggung Jawab Divisi Cloud:** **Alvia Tussa'adah (244110601006)**

 **1. Spesifikasi Server (Google Compute Engine)**
- **Project Name:** `Perpustakaan-Cloud-Kel5`
- **Instance Name:** `web-server-perpus`
- **Region / Zone:** `asia-southeast2` (Jakarta)
- **Machine Type:** `e2-micro` (2 vCPU, 1 GB RAM)
- **Operating System:** Ubuntu 22.04 LTS (Standard persistent disk 10 GB)
- **Web Server & Runtime:** Apache2, PHP 8.x (`php-mysql`, `php-curl`, `php-mbstring`, `php-xml`), Git

## 2. Konfigurasi Jaringan & Firewall
- **Port 80 (HTTP):** Dibuka (`Allow HTTP traffic`) untuk akses aplikasi web oleh pengguna.
- **Port 443 (HTTPS):** Dibuka (`Allow HTTPS traffic`) untuk komunikasi terenkripsi.
- **Port 22 (SSH):** Dibuka untuk akses administrasi server dan proses deployment dari GitHub.
- **Static External IP:** Dialokasikan agar alamat IP publik server tetap dan dapat didaftarkan ke *Authorized Networks* pada Cloud SQL.

## 3. Kesepakatan Jalur Akses Google Cloud Storage (GCS)
- **Nama Bucket:** `bucket-perpus-kel5-uinsaizu` (Region: `asia-southeast2`)
- **Folder Sampul Buku:** `covers/`
- **Akses Publik (Read):** Objek pada bucket diberikan akses baca publik (`Storage Object Viewer` untuk `allUsers`) agar gambar sampul dapat dimuat langsung melalui URL publik.
- **Akses Unggah (Write):** Aplikasi PHP pada Compute Engine menggunakan kredensial **Service Account** (`Storage Object Admin`) untuk mengunggah file gambar dari form admin.
- **Format Data Database:** Kolom `cover` pada tabel `books` menyimpan URL publik gambar (`https://storage.googleapis.com/bucket-perpus-kel5-uinsaizu/covers/<nama-file>`).
