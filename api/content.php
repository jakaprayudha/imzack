<?php
/**
 * Public, read-only content API used by the static pages.
 *
 *   /api/content.php?type=works&scope=projects|products|home-projects|home-products
 *   /api/content.php?type=articles[&limit=3]
 *
 * Only published items are ever returned.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/cms/content.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
header('X-Content-Type-Options: nosniff');

try {
    $type = $_GET['type'] ?? '';

    if ($type === 'works') {
        $scope = $_GET['scope'] ?? 'projects';
        if (!in_array($scope, ['projects', 'products', 'home-projects', 'home-products'], true)) {
            $scope = 'projects';
        }
        $data = array_map('work_public', list_works($scope));
    } elseif ($type === 'articles') {
        $limit = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : null;
        $data = array_map('article_public', list_articles(true, $limit));
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Unknown type']);
        exit;
    }

    echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log('[imzack api] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
