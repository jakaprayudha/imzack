<?php
/**
 * AJAX image upload for images inside the rich-text editor.
 * Returns { "url": "/uploads/2026/12/xxxx.webp" }.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/cms/bootstrap.php';
require_once dirname(__DIR__) . '/cms/images.php';

no_cache_headers();
header('Content-Type: application/json; charset=utf-8');

if (!is_logged_in()) {
    http_response_code(401);
    exit(json_encode(['error' => 'Not logged in.']));
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit(json_encode(['error' => 'POST only.']));
}
verify_csrf();

try {
    $path = store_uploaded_image($_FILES['image'] ?? []);
    echo json_encode(['url' => '/' . $path], JSON_UNESCAPED_SLASHES);
} catch (RuntimeException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()]);
}
