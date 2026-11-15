#!/bin/bash
# Skrip Konfigurasi Otomatis Web Server Apache & PHP di Ubuntu 22.04 LTS
# Proyek: Sistem Informasi Peminjaman Perpustakaan Berbasis Cloud (Kelompok 5)
# Penanggung Jawab: Alvia Tussa'adah (Divisi Cloud)

# 1. Perbarui daftar paket sistem Ubuntu
sudo apt update && sudo apt upgrade -y

# 2. Instal Web Server Apache2, PHP, ekstensi MySQL & CURL (untuk Cloud SQL & GCS), serta Git
sudo apt install apache2 php libapache2-mod-php php-mysql php-curl php-mbstring php-xml unzip git -y

# 3. Aktifkan layanan Apache2 agar otomatis berjalan saat server menyala
sudo systemctl enable apache2
sudo systemctl start apache2

# 4. Bersihkan halaman bawaan Apache dan tarik kode aplikasi kelompok dari GitHub
cd /var/www/html
sudo rm -f index.html
sudo git clone https://github.com/naurasyafiqaputri13-max/perpustakaan-cloud.git .

# 5. Atur kepemilikan dan izin folder web agar Apache dapat menjalankan aplikasi dengan aman
sudo chown -R www-data:www-data /var/www/html
sudo chmod -R 755 /var/www/html

echo "Konfigurasi Web Server Perpustakaan Kelompok 5 Selesai!"
