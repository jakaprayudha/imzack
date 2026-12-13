<?php
/**
 * AJAX: draft an article with Claude. Logged-in admin + CSRF only.
 * Returns {"draft": {title, excerpt, content, tags, category}} or {"error": "..."}.
 */

declare(strict_types=1);

require __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/cms/ai.php';

header('Content-Type: application/json; charset=utf-8');
no_cache_headers();

$fail = function (int $status, string $message): never {
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit;
};

if (!is_logged_in()) {
    $fail(401, 'Your session expired. Log in again.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $fail(405, 'POST only.');
}
verify_csrf();

$topic = trim((string) ($_POST['topic'] ?? ''));
if (mb_strlen($topic) < 5) {
    $fail(422, 'Describe the topic in a few words first.');
}

// Simple guard against accidental double-clicks / runaway spend: one draft per 20 s.
$last = (int) ($_SESSION['ai_last'] ?? 0);
if (time() - $last < 20) {
    $fail(429, 'Please wait a few seconds before generating again.');
}
$_SESSION['ai_last'] = time();
session_write_close(); // don't lock the session while Claude is writing

try {
    $draft = ai_generate_article([
        'topic' => mb_substr($topic, 0, 300),
        'notes' => mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 3000),
        'category' => (string) ($_POST['category'] ?? ''),
        'language' => (string) ($_POST['language'] ?? 'en'),
        'length' => (string) ($_POST['length'] ?? 'medium'),
    ]);
    echo json_encode(['draft' => $draft], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (AiError $e) {
    $fail(502, $e->getMessage());
} catch (Throwable $e) {
    error_log('[imzack ai] ' . $e->getMessage());
    $fail(500, 'Something went wrong while generating. Please try again.');
}
