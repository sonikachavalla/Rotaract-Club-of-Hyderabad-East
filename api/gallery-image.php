
<?php
require_once __DIR__ . '/gallery-config.php';

$id = (string)($_GET['id'] ?? '');
$size = (string)($_GET['size'] ?? 'thumb');

if (!preg_match('/^[a-zA-Z0-9_-]+$/', $id)) {
    http_response_code(400);
    exit;
}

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

    // Thumbnail dimensions and cache file.
    $width = ($size === 'thumb') ? 320 : 1400;

    $cacheFile = GALLERY_CACHE_DIR . '/'
        . $id . '-' . $size . '.img';

    // Check whether an existing cached file is a valid image.
    $imageInfo = false;

    if (is_file($cacheFile) && filesize($cacheFile) > 0) {
        $imageInfo = @getimagesize($cacheFile);
    }

    // Remove invalid or incomplete cached files.
    if (!$imageInfo) {
        if (is_file($cacheFile)) {
            @unlink($cacheFile);
        }

        $url = 'https://drive.google.com/thumbnail?id='
            . rawurlencode($id)
            . '&sz=w' . $width;

        $tempFile = $cacheFile . '.'
            . bin2hex(random_bytes(6)) . '.tmp';

        $result = gallery_drive_fetch($url, $tempFile);

        if (
            !$result['success'] ||
            $result['status'] !== 200 ||
            !str_starts_with($result['mime'], 'image/')
        ) {
            @unlink($tempFile);
            http_response_code(502);
            exit('Image source unavailable.');
        }

        // Verify actual image content, not just the HTTP MIME type.
        $imageInfo = @getimagesize($tempFile);

        if (
            !$imageInfo ||
            empty($imageInfo['mime']) ||
            !str_starts_with($imageInfo['mime'], 'image/')
        ) {
            @unlink($tempFile);
            http_response_code(502);
            exit('Invalid image received.');
        }

        // Save the verified image into the cache.
        if (!@rename($tempFile, $cacheFile)) {
            @unlink($tempFile);
            http_response_code(500);
            exit('Unable to save image cache.');
        }
    }

    // Determine MIME type from the actual cached image.
    $imageInfo = @getimagesize($cacheFile);

    if (!$imageInfo || empty($imageInfo['mime'])) {
        @unlink($cacheFile);
        http_response_code(502);
        exit('Cached image is invalid.');
    }

    $mime = $imageInfo['mime'];
    $fileSize = filesize($cacheFile);

    if ($fileSize === false || $fileSize === 0) {
        http_response_code(502);
        exit('Image file is empty.');
    }

    // Clear any accidental buffered output before sending image bytes.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . $fileSize);
    header('Cache-Control: public, max-age=2592000');
    header('X-Content-Type-Options: nosniff');

    readfile($cacheFile);
    exit;

} catch (Throwable $e) {
    error_log('Gallery image error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to serve image.');
}
