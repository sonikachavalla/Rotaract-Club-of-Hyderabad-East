
<?php
require_once __DIR__ . '/gallery-config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

try {
    $photos = gallery_manifest();

    // Detect the actual API directory.
    $apiBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

    if ($apiBase === '.' || $apiBase === '/') {
        $apiBase = '';
    }

    $result = [];

    foreach ($photos as $photo) {
        $id = rawurlencode($photo['id']);

        $result[] = [
            'id' => $photo['id'],
            'name' => $photo['name'],
            'thumbnail' =>
                $apiBase . '/gallery-image.php?id=' . $id . '&size=thumb',
            'preview' =>
                $apiBase . '/gallery-image.php?id=' . $id . '&size=preview',
            'download' =>
                $apiBase . '/gallery-download.php?id=' . $id
        ];
    }

    echo json_encode([
        'success' => true,
        'total' => count($result),
        'images' => $result
    ]);

} catch (Throwable $e) {
    error_log('AURELIA gallery error: ' . $e->getMessage());

    http_response_code(503);

    echo json_encode([
        'success' => false,
        'message' => 'Gallery is temporarily unavailable.'
    ]);
}
