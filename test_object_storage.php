
<?php

require_once __DIR__ . '/vendor/autoload.php';

$config = require __DIR__ . '/config/object_storage.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

try {
    $s3 = new S3Client([
        'version' => 'latest',
        'region' => $config['region'],
        'endpoint' => $config['endpoint'],
        'use_path_style_endpoint' => true,
        'credentials' => [
            'key' => $config['key'],
            'secret' => $config['secret'],
        ],
    ]);

    $result = $s3->headBucket([
        'Bucket' => $config['bucket'],
    ]);

    echo 'KONEKSI OBJECT STORAGE BERHASIL!';
    echo '<br>Bucket: ' . htmlspecialchars($config['bucket']);

} catch (AwsException $e) {
    http_response_code(500);
    echo 'KONEKSI GAGAL: ';
    echo htmlspecialchars($e->getAwsErrorMessage() ?: $e->getMessage());
}
