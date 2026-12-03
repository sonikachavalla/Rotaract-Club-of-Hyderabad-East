
<?php
declare(strict_types=1);

const GALLERY_APPS_SCRIPT =
'https://script.google.com/macros/s/AKfycbwuDTrPhD2DhMRLPYklVwGp_NlVmV7neAyPd9iHRLBf4ffxty04LwRN0kXYIZPeWO_MZQ/exec';

const GALLERY_CACHE_DIR = __DIR__ . '/gallery-cache';
const GALLERY_MANIFEST_CACHE = GALLERY_CACHE_DIR . '/manifest.json';

function gallery_manifest(): array {
    if (!is_dir(GALLERY_CACHE_DIR)) {
        mkdir(GALLERY_CACHE_DIR, 0755, true);
    }

    // Use cached manifest for one hour.
    if (
        is_file(GALLERY_MANIFEST_CACHE) &&
        (time() - filemtime(GALLERY_MANIFEST_CACHE) < 3600)
    ) {
        $cached = json_decode(
            file_get_contents(GALLERY_MANIFEST_CACHE),
            true
        );

        if (is_array($cached) && isset($cached['images'])) {
            return $cached['images'];
        }
    }

    $ch = curl_init(GALLERY_APPS_SCRIPT);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'RCHE-Aurelia-Gallery/1.0'
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($response === false || $status !== 200) {
        // Serve stale cache if Apps Script is temporarily unavailable.
        if (is_file(GALLERY_MANIFEST_CACHE)) {
            $stale = json_decode(
                file_get_contents(GALLERY_MANIFEST_CACHE),
                true
            );

            if (is_array($stale) && isset($stale['images'])) {
                return $stale['images'];
            }
        }

        throw new RuntimeException(
            'Unable to retrieve gallery list: ' . $error
        );
    }

    $data = json_decode($response, true);

    if (
        !is_array($data) ||
        empty($data['success']) ||
        !isset($data['images']) ||
        !is_array($data['images'])
    ) {
        throw new RuntimeException('Invalid gallery response.');
    }

    $images = [];

    foreach ($data['images'] as $photo) {
        $id = (string)($photo['id'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $id)) {
            continue;
        }

        $images[] = [
            'id' => $id,
            'name' => (string)($photo['name'] ?? 'photo.jpg'),
            'type' => (string)($photo['type'] ?? 'image/jpeg')
        ];
    }

    $payload = json_encode(['images' => $images]);

    $temp = GALLERY_MANIFEST_CACHE . '.tmp';

    file_put_contents($temp, $payload, LOCK_EX);
    rename($temp, GALLERY_MANIFEST_CACHE);

    return $images;
}

function gallery_find_photo(string $id): ?array {
    foreach (gallery_manifest() as $photo) {
        if ($photo['id'] === $id) {
            return $photo;
        }
    }

    return null;
}

function gallery_extension(string $mime): string {
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'image/avif' => 'avif'
    ];

    return $extensions[$mime] ?? 'jpg';
}

function gallery_drive_fetch(string $url, string $destination): array {
    $ch = curl_init($url);

    $fp = fopen($destination, 'wb');

    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 8,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'Mozilla/5.0 RCHE Gallery',
        CURLOPT_COOKIEJAR => GALLERY_CACHE_DIR . '/drive-cookies.txt',
        CURLOPT_COOKIEFILE => GALLERY_CACHE_DIR . '/drive-cookies.txt'
    ]);

    $success = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $mime = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $error = curl_error($ch);

    curl_close($ch);
    fclose($fp);

    return [
        'success' => $success !== false,
        'status' => $status,
        'mime' => strtolower(trim(explode(';', (string)$mime)[0])),
        'error' => $error
    ];
}
