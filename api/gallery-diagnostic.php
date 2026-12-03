
<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

header('Content-Type: text/plain; charset=utf-8');

echo "PHP is executing.\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "cURL enabled: " . (function_exists('curl_init') ? 'YES' : 'NO') . "\n";

echo "\n--- Cache folder ---\n";

$cache = __DIR__ . '/gallery-cache';

echo "Folder exists: " . (is_dir($cache) ? 'YES' : 'NO') . "\n";
echo "Folder writable: " . (is_writable($cache) ? 'YES' : 'NO') . "\n";

echo "\n--- Configuration test ---\n";

try {
    require_once __DIR__ . '/gallery-config.php';

    echo "Configuration loaded successfully.\n";

    echo "\n--- Apps Script connection ---\n";

    $ch = curl_init(
        'https://script.google.com/macros/s/AKfycbwuDTrPhD2DhMRLPYklVwGp_NlVmV7neAyPd9iHRLBf4ffxty04LwRN0kXYIZPeWO_MZQ/exec'
    );

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);

    echo "HTTP status: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . "\n";
    echo "cURL error: " . curl_error($ch) . "\n";
    echo "Response received: " . ($response !== false ? 'YES' : 'NO') . "\n";

    curl_close($ch);

    echo "\n--- Gallery manifest test ---\n";

    $images = gallery_manifest();

    echo "Images retrieved: " . count($images) . "\n";

} catch (Throwable $e) {
    echo "\nERROR TYPE: " . get_class($e) . "\n";
    echo "ERROR MESSAGE: " . $e->getMessage() . "\n";
    echo "ERROR FILE: " . $e->getFile() . "\n";
    echo "ERROR LINE: " . $e->getLine() . "\n";
}
