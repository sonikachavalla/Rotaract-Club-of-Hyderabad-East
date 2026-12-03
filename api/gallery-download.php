
<?php
require_once __DIR__ . '/gallery-config.php';

$id = (string)($_GET['id'] ?? '');

try {
    $photo = gallery_find_photo($id);

    if (!$photo) {
        http_response_code(404);
        exit('Image not found.');
    }

    $url = 'https://drive.google.com/uc?export=download&id='
        . rawurlencode($id);

    $tempFile = tempnam(sys_get_temp_dir(), 'rche_');

    if ($tempFile === false) {
        throw new RuntimeException('Unable to create temporary file.');
    }

    $result = gallery_drive_fetch($url, $tempFile);

    if (
    !$result['success'] ||
    $result['status'] !== 200 ||
    (
        strpos($result['mime'], 'image/') !== 0 &&
        $result['mime'] !== 'application/octet-stream'
    )
) {
    @unlink($tempFile);
    http_response_code(502);
    exit('Unable to retrieve the original image.');
}

$downloadMime = strpos($result['mime'], 'image/') === 0
    ? $result['mime']
    : $photo['type'];

    $filename = basename($photo['name']);
    $filename = str_replace(["\r", "\n", '"'], '', $filename);

    header('Content-Type: ' . $downloadMime);
    header('Content-Length: ' . filesize($tempFile));
    header(
        'Content-Disposition: attachment; filename="'
        . addslashes($filename)
        . '"; filename*=UTF-8\'\''
        . rawurlencode($filename)
    );
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');

    readfile($tempFile);
    @unlink($tempFile);

} catch (Throwable $e) {
    http_response_code(503);
    exit('Download temporarily unavailable.');
}
