<?php
require_once __DIR__ . '/gallery-config.php';

$id = (string)($_GET['id'] ?? '');
$size = (string)($_GET['size'] ?? 'thumb');

if (!preg_match('/^[a-zA-Z0-9_-]+$/', $id) ||
    !in_array($size, ['thumb', 'preview'], true)) {
    http_response_code(400);
    exit('Invalid request.');
}

try {
    $photo = gallery_find_photo($id);

    if (!$photo) {
        http_response_code(404);
        exit('Image not found.');
    }

    $width = ($size === 'thumb') ? 320 : 1400;
    $extension = gallery_extension($photo['type']);

    $cacheFile = GALLERY_CACHE_DIR . '/' .
        $id . '-' . $size . '.' . $extension;

    // Check whether an existing cached image is actually valid.
    $validCache = false;

    if (is_file($cacheFile) && filesize($cacheFile) > 0) {
        $info = @getimagesize($cacheFile);
        $validCache = ($info !== false && !empty($info['mime']));
    }

    // Remove invalid cache and download it again.
    if (!$validCache) {
        if (is_file($cacheFile)) {
            @unlink($cacheFile);
        }

        $url = 'https://drive.google.com/thumbnail?id=' .
            rawurlencode($id) . '&sz=w' . $width;

        $tempFile = $cacheFile . '.' . uniqid('', true) . '.tmp';

        $result = gallery_drive_fetch($url, $tempFile);

        $info = ($result['success'] && $result['status'] === 200)
            ? @getimagesize($tempFile)
            : false;

        if (!$info || empty($info['mime'])) {
            @unlink($tempFile);
            http_response_code(502);
            exit('Invalid image received from Google Drive.');
        }

        if (!@rename($tempFile, $cacheFile)) {
            @unlink($tempFile);
            http_response_code(500);
            exit('Unable to save image.');
        }
    }

    // Validate the final cached file before serving it.
    $info = @getimagesize($cacheFile);
    $fileSize = filesize($cacheFile);

    if (!$info || !$fileSize) {
        @unlink($cacheFile);
        http_response_code(502);
        exit('Cached image is invalid.');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $info['mime']);
    header('Content-Length: ' . $fileSize);
    header('Cache-Control: public, max-age=300, must-revalidate');
    header('X-Content-Type-Options: nosniff');

    readfile($cacheFile);
    exit;

} catch (Throwable $e) {
    error_log('Gallery image error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to serve image.');
}
