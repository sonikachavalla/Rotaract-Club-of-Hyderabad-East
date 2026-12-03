
<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/gallery-config.php';

$tempFile = tempnam(sys_get_temp_dir(), 'rche_test_');

try {
    $id = '1VHZ59zBJ0Bcj89XdaXwUG3Csf56zLs2l';

    echo "Testing image ID: " . $id . "\n\n";

    $photo = gallery_find_photo($id);

    if (!$photo) {
        throw new RuntimeException('Image ID not found in manifest.');
    }

    echo "Filename: " . $photo['name'] . "\n";
    echo "Manifest MIME type: " . $photo['type'] . "\n\n";

    $url = 'https://drive.google.com/thumbnail?id='
        . rawurlencode($id)
        . '&sz=w320';

    echo "Fetching Google thumbnail...\n";

    $result = gallery_drive_fetch($url, $tempFile);

    echo "cURL success: " . ($result['success'] ? 'YES' : 'NO') . "\n";
    echo "HTTP status: " . $result['status'] . "\n";
    echo "Returned MIME type: " . $result['mime'] . "\n";
    echo "cURL error: " . $result['error'] . "\n";

    $size = filesize($tempFile);

    echo "Downloaded bytes: " . $size . "\n";

    $handle = fopen($tempFile, 'rb');
    $bytes = fread($handle, 16);
    fclose($handle);

    echo "First 16 bytes (hex): " . bin2hex($bytes) . "\n";

    if (strpos($result['mime'], 'image/') !== 0) {
        echo "\n--- Returned content (first 500 characters) ---\n";
        echo substr(file_get_contents($tempFile), 0, 500);
    }

} catch (Throwable $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
} finally {
    if ($tempFile && is_file($tempFile)) {
        unlink($tempFile);
    }
}
