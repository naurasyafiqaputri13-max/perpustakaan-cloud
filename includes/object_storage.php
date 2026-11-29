
<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

/**
 * Membuat koneksi Object Storage.
 */
function koneksiObjectStorage(): Aws\S3\S3Client
{
    static $client = null;

    if ($client !== null) {
        return $client;
    }

    $config = require dirname(__DIR__) . '/config/object_storage.php';

    $client = new Aws\S3\S3Client([
        'version' => 'latest',
        'region' => $config['region'],
        'endpoint' => $config['endpoint'],
        'use_path_style_endpoint' => true,
        'credentials' => [
            'key' => $config['key'],
            'secret' => $config['secret'],
        ],
    ]);

    return $client;
}

/**
 * Mengunggah sampul buku ke Object Storage.
 */
function uploadCoverObjectStorage(
    string $fileTmp,
    string $mime,
    string $extension
): array {
    $config = require dirname(__DIR__) . '/config/object_storage.php';

    $key = 'covers/cover_' .
        bin2hex(random_bytes(16)) .
        '.' . $extension;

    $s3 = koneksiObjectStorage();

    $s3->putObject([
    'Bucket' => $config['bucket'],
    'Key' => $key,
    'SourceFile' => $fileTmp,
    'ContentType' => $mime,
    'ContentDisposition' => 'inline',
    'ACL' => 'public-read',
]);

    $publicBase = rtrim($config['public_url'], '/');

    $encodedKey = implode(
        '/',
        array_map('rawurlencode', explode('/', $key))
    );

    return [
        'key' => $key,
        'url' => $publicBase . '/' . $encodedKey,
    ];
}

/**
 * Menghapus sampul baru jika penyimpanan database gagal.
 */
function hapusCoverObjectStorage(string $key): bool
{
    try {
        $config = require dirname(__DIR__) . '/config/object_storage.php';

        koneksiObjectStorage()->deleteObject([
            'Bucket' => $config['bucket'],
            'Key' => $key,
        ]);

        return true;

    } catch (Throwable $e) {
        error_log('Gagal menghapus sampul Object Storage: ' . $e->getMessage());
        return false;
    }
}
