
<?php
require_once __DIR__ . '/gallery-config.php';

$id = (string)($_GET['id'] ?? '');
$size = (string)($_GET['size'] ?? 'thumb');

if (!in_array($size, ['thumb', 'preview'], true)) {
    http_response_code(400);
    exit;
}

try {
    $photo = gallery_find_photo($id);

    if (!$photo) {
        http_response_code(404);
        exit;
    }

    $width = $size === 'thumb' ? 320 : 1400;

    $extension = gallery_extension($photo['type']);

    $cacheFile = GALLERY_CACHE_DIR . '/'
        . $id . '-' . $size . '.' . $extension;

    if (!is_file($cacheFile)) {
        $url = 'https://drive.google.com/thumbnail?id='
            . rawurlencode($id)
            . '&sz=w' . $width;

        $tempFile = $cacheFile . '.tmp';

        $result = gallery_drive_fetch($url, $tempFile);

        if (
            !$result['success'] ||
            $result['status'] !== 200 ||
            !str_starts_with($result['mime'], 'image/')
        ) {
            @unlink($tempFile);
            http_response_code(502);
            exit('Unable to retrieve image.');
        }

        rename($tempFile, $cacheFile);
    }

    header('Content-Type: ' . $photo['type']);
    header('Content-Length: ' . filesize($cacheFile));
    header('Cache-Control: public, max-age=2592000, immutable');
    header('X-Content-Type-Options: nosniff');

    readfile($cacheFile);

} catch (Throwable $e) {
    http_response_code(503);
}
