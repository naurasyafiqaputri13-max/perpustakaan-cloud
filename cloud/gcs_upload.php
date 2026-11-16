<?php
/**
 * config/gcs_upload.php
 * Fungsi upload cover buku ke Google Cloud Storage.
 *
 * Prasyarat:
 *   composer require google/cloud-storage   (jalankan di root repository)
 *
 * Konfigurasi (isi lewat environment variable, atau ubah nilai default di bawah):
 *   GCS_BUCKET    -> nama bucket, mis. "perpustakaan-cover"
 *   GCS_KEY_FILE  -> path file service account JSON (JANGAN di-commit ke Git!)
 *                    Di Cloud Run / App Engine / GCE kosongkan saja, kredensial
 *                    otomatis memakai service account bawaan.
 */

if (!defined('GCS_BUCKET')) {
    define('GCS_BUCKET', getenv('GCS_BUCKET') ?: 'nama-bucket-anda');
}
if (!defined('GCS_KEY_FILE')) {
    define('GCS_KEY_FILE', getenv('GCS_KEY_FILE') ?: __DIR__ . '/gcs-key.json');
}
if (!defined('GCS_FOLDER_COVER')) {
    define('GCS_FOLDER_COVER', 'covers/');
}
if (!defined('COVER_MAKS_BYTE')) {
    define('COVER_MAKS_BYTE', 2 * 1024 * 1024); // 2 MB
}

/**
 * Mengubah path objek ("covers/abc.jpg") menjadi URL publik.
 * Jika $path sudah berupa URL penuh, dikembalikan apa adanya.
 * Mengembalikan null jika cover belum ada.
 */
function url_cover($path)
{
    if (empty($path)) {
        return null;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return 'https://storage.googleapis.com/' . GCS_BUCKET . '/' . ltrim($path, '/');
}

/**
 * Validasi file cover: hanya JPG, PNG, WEBP dan maksimal COVER_MAKS_BYTE.
 *
 * @return array ['valid' => bool, 'pesan' => string, 'ext' => string, 'mime' => string]
 */
function validasi_file_cover(array $file)
{
    $gagal = function ($pesan) {
        return ['valid' => false, 'pesan' => $pesan, 'ext' => '', 'mime' => ''];
    };

    if (!isset($file['error']) || is_array($file['error'])) {
        return $gagal('Permintaan unggah tidak valid.');
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return $gagal('Silakan pilih file gambar cover terlebih dahulu.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return $gagal('Ukuran file melebihi batas yang diizinkan.');
        default:
            return $gagal('Terjadi kesalahan saat mengunggah file.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        return $gagal('File unggahan tidak valid.');
    }

    if ($file['size'] > COVER_MAKS_BYTE) {
        return $gagal('Ukuran file maksimal ' . (COVER_MAKS_BYTE / 1024 / 1024) . ' MB.');
    }

    // Cek MIME asli dari isi file (bukan dari ekstensi / header klien)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $diizinkan = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($diizinkan[$mime])) {
        return $gagal('Format file harus JPG, PNG, atau WEBP.');
    }

    // Pastikan benar-benar gambar yang valid
    if (@getimagesize($file['tmp_name']) === false) {
        return $gagal('File bukan gambar yang valid.');
    }

    return ['valid' => true, 'pesan' => '', 'ext' => $diizinkan[$mime], 'mime' => $mime];
}

/**
 * Mengunggah cover ke bucket GCS.
 *
 * @param array $file  Elemen $_FILES, mis. $_FILES['cover']
 * @return array ['sukses' => bool, 'pesan' => string, 'path' => string|null, 'url' => string|null]
 *               'path' inilah yang disimpan ke kolom books.cover
 */
function upload_cover_ke_gcs(array $file)
{
    $cek = validasi_file_cover($file);
    if (!$cek['valid']) {
        return ['sukses' => false, 'pesan' => $cek['pesan'], 'path' => null, 'url' => null];
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        return [
            'sukses' => false,
            'pesan'  => 'Library Google Cloud Storage belum terpasang (jalankan: composer require google/cloud-storage).',
            'path'   => null,
            'url'    => null,
        ];
    }
    require_once $autoload;

    $stream = null;
    try {
        $opsi = [];
        if (is_file(GCS_KEY_FILE)) {
            $opsi['keyFilePath'] = GCS_KEY_FILE;
        }
        $storage = new \Google\Cloud\Storage\StorageClient($opsi);
        $bucket  = $storage->bucket(GCS_BUCKET);

        // Nama unik agar tidak menimpa file lain
        $path = GCS_FOLDER_COVER . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $cek['ext'];

        $stream = fopen($file['tmp_name'], 'r');
        $bucket->upload($stream, [
            'name'     => $path,
            'metadata' => [
                'contentType'  => $cek['mime'],
                'cacheControl' => 'public, max-age=86400',
            ],
        ]);

        return [
            'sukses' => true,
            'pesan'  => 'Cover berhasil diunggah.',
            'path'   => $path,
            'url'    => url_cover($path),
        ];
    } catch (\Throwable $ex) {
        error_log('[GCS] Upload gagal: ' . $ex->getMessage());
        return [
            'sukses' => false,
            'pesan'  => 'Gagal mengunggah ke Cloud Storage. Periksa konfigurasi bucket dan kredensial.',
            'path'   => null,
            'url'    => null,
        ];
    } finally {
        if (is_resource($stream)) {
            fclose($stream);
        }
    }
}
