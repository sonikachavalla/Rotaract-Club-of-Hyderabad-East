<?php
require_once __DIR__ . '/gallery-config.php';

$id = (string)($_GET['id'] ?? '');

try {
    $photo = gallery_find_photo($id);

    if (!$photo) {
        http_response_code(404);
        exit('Image not found.');
    }

    $tempFile = tempnam(sys_get_temp_dir(), 'rche_');

    if ($tempFile === false) {
        throw new RuntimeException('Unable to create temporary file.');
    }

    // Use Google's direct download endpoint.
    $url = 'https://drive.usercontent.google.com/download?id=' .
        rawurlencode($id) . '&export=download&confirm=t';

    $result = gallery_drive_fetch($url, $tempFile);

    // Check the actual file contents, not just the response MIME type.
    $imageInfo = (
        $result['success'] &&
        $result['status'] === 200
    ) ? @getimagesize($tempFile) : false;

    if (!$imageInfo || empty($imageInfo['mime'])) {
        @unlink($tempFile);
        http_response_code(502);
        exit('Google Drive did not return a valid image.');
    }

    $fileSize = filesize($tempFile);

    if (!$fileSize || $fileSize < 100) {
        @unlink($tempFile);
        http_response_code(502);
        exit('Downloaded image is incomplete.');
    }

    $filename = basename($photo['name']);
    $filename = str_replace(["\r", "\n", '"'], '', $filename);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $imageInfo['mime']);
    header('Content-Length: ' . $fileSize);
    header(
        'Content-Disposition: attachment; filename="' .
        addslashes($filename) . '"; filename*=UTF-8\'\'' .
        rawurlencode($filename)
    );
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');

    readfile($tempFile);
    @unlink($tempFile);
    exit;

} catch (Throwable $e) {
    if (isset($tempFile) && is_file($tempFile)) {
        @unlink($tempFile);
    }

    error_log('Gallery download error: ' . $e->getMessage());
    http_response_code(500);
    exit('Download temporarily unavailable.');
}
