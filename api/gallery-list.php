
<?php
require_once __DIR__ . '/gallery-config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');

try {
    $photos = gallery_manifest();

    $result = [];

    foreach ($photos as $photo) {
        $id = rawurlencode($photo['id']);
        $name = rawurlencode($photo['name']);

        $result[] = [
            'id' => $photo['id'],
            'name' => $photo['name'],
            'thumbnail' =>
                'api/gallery-image.php?id=' . $id . '&size=thumb',
            'preview' =>
                'api/gallery-image.php?id=' . $id . '&size=preview',
            'download' =>
                'api/gallery-download.php?id=' . $id
        ];
    }

    echo json_encode([
        'success' => true,
        'total' => count($result),
        'images' => $result
    ]);

} catch (Throwable $e) {
    http_response_code(503);

    echo json_encode([
        'success' => false,
        'message' => 'Gallery is temporarily unavailable.'
    ]);
}
