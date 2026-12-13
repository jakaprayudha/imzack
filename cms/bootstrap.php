<?php
/**
 * imzack CMS — bootstrap
 *
 * Shared by /admin, /api and the server-rendered pages.
 * Data (SQLite DB, admin credentials) lives OUTSIDE public_html in
 * ../imzack-data so it is never web-accessible and never touched by
 * the git-based deploy. Override locally with IMZACK_DATA_DIR.
 *
 * Requires PHP 8.1+ (server runs 8.2).
 */

declare(strict_types=1);

const CMS_ROOT = __DIR__;
define('SITE_ROOT', dirname(__DIR__));
define('DATA_DIR', rtrim(getenv('IMZACK_DATA_DIR') ?: dirname(SITE_ROOT) . '/imzack-data', '/'));
define('UPLOAD_DIR', SITE_ROOT . '/uploads');

const WORK_FILTERS = ['AI', 'Healthcare', 'Enterprise', 'IoT'];
const ARTICLE_CATEGORIES = [
    'ai' => 'AI',
    'architecture' => 'Architecture',
    'healthcare' => 'Healthcare',
    'engineering' => 'Engineering',
];

require_once CMS_ROOT . '/sanitize.php';

/* ---------------------------------------------------------------------------
 * Database
 * ------------------------------------------------------------------------- */

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }

    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0750, true) && !is_dir(DATA_DIR)) {
        throw new RuntimeException('Cannot create data directory.');
    }

    $fresh = !file_exists(DATA_DIR . '/cms.sqlite');
    $pdo = new PDO('sqlite:' . DATA_DIR . '/cms.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    migrate($pdo);
    if ($fresh) {
        require_once CMS_ROOT . '/seed.php';
        seed($pdo);
    }
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<SQL
        CREATE TABLE IF NOT EXISTS works (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            slug          TEXT NOT NULL UNIQUE,
            title         TEXT NOT NULL,
            kind          TEXT NOT NULL DEFAULT 'project',   -- project | product
            category      TEXT NOT NULL DEFAULT '',
            filters       TEXT NOT NULL DEFAULT '',          -- comma list of WORK_FILTERS
            description   TEXT NOT NULL DEFAULT '',
            content       TEXT NOT NULL DEFAULT '',          -- sanitized HTML
            tags          TEXT NOT NULL DEFAULT '',          -- comma list
            image         TEXT NOT NULL DEFAULT '',          -- path from site root
            link_url      TEXT NOT NULL DEFAULT '',
            show_projects INTEGER NOT NULL DEFAULT 1,
            show_products INTEGER NOT NULL DEFAULT 0,
            featured      INTEGER NOT NULL DEFAULT 0,        -- homepage
            sort_order    INTEGER NOT NULL DEFAULT 0,
            status        TEXT NOT NULL DEFAULT 'published', -- published | draft
            created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS articles (
            id            INTEGER PRIMARY KEY AUTOINCREMENT,
            slug          TEXT NOT NULL UNIQUE,
            title         TEXT NOT NULL,
            category      TEXT NOT NULL DEFAULT 'engineering',
            excerpt       TEXT NOT NULL DEFAULT '',
            content       TEXT NOT NULL DEFAULT '',          -- sanitized HTML
            cover_image   TEXT NOT NULL DEFAULT '',
            tags          TEXT NOT NULL DEFAULT '',
            featured      INTEGER NOT NULL DEFAULT 0,
            status        TEXT NOT NULL DEFAULT 'draft',
            published_at  TEXT,
            created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS login_attempts (
            ip         TEXT NOT NULL,
            attempted  INTEGER NOT NULL
        );
        CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip, attempted);
    SQL);
}

/* ---------------------------------------------------------------------------
 * Admin credentials (single user) — DATA_DIR/admin.json
 * ------------------------------------------------------------------------- */

function admin_account(): ?array
{
    $file = DATA_DIR . '/admin.json';
    if (!is_file($file)) {
        return null;
    }
    $data = json_decode((string) file_get_contents($file), true);
    return is_array($data) && !empty($data['username']) && !empty($data['hash']) ? $data : null;
}

function save_admin_account(string $username, string $password): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0750, true);
    }
    $file = DATA_DIR . '/admin.json';
    file_put_contents($file, json_encode([
        'username' => $username,
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'updated' => date('c'),
    ], JSON_PRETTY_PRINT), LOCK_EX);
    @chmod($file, 0600);
}

/* ---------------------------------------------------------------------------
 * Session, auth, CSRF
 * ------------------------------------------------------------------------- */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('imzack_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Idle timeout: 4 hours
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 14400) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();
}

function is_logged_in(): bool
{
    start_session();
    return !empty($_SESSION['admin']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    start_session();
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit('Invalid or expired form. Reload the page and try again.');
    }
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/** Max 5 failed logins per IP per 15 minutes. */
function login_locked(): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted > ?');
    $stmt->execute([client_ip(), time() - 900]);
    return (int) $stmt->fetchColumn() >= 5;
}

function record_failed_login(): void
{
    db()->prepare('INSERT INTO login_attempts (ip, attempted) VALUES (?, ?)')->execute([client_ip(), time()]);
    db()->prepare('DELETE FROM login_attempts WHERE attempted < ?')->execute([time() - 86400]);
}

function clear_failed_logins(): void
{
    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
}

/* ---------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------- */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item';
}

function unique_slug(string $table, string $slug, int $exceptId = 0): string
{
    $base = slugify($slug);
    $candidate = $base;
    $n = 2;
    $stmt = db()->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id != ?");
    while (true) {
        $stmt->execute([$candidate, $exceptId]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = $base . '-' . $n++;
    }
}

function csv_list(string $value): array
{
    return array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen'));
}

function reading_minutes(string $html): int
{
    $words = str_word_count(strip_tags($html));
    return max(1, (int) ceil($words / 200));
}

/** Make a stored path (e.g. "uploads/x.webp") usable from a given page depth. */
function asset_url(string $path, string $prefix = '/'): string
{
    if ($path === '' || preg_match('#^https?://#', $path)) {
        return $path;
    }
    return $prefix . ltrim($path, '/');
}

function no_cache_headers(): void
{
    header('Cache-Control: no-store, max-age=0');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}
