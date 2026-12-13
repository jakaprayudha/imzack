<?php
/**
 * Read/write helpers for works (projects + products) and articles.
 */

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/* ---------------------------------------------------------------------------
 * Works
 * ------------------------------------------------------------------------- */

/**
 * @param string $scope projects | products | home-projects | home-products | all
 */
function list_works(string $scope = 'all', bool $publishedOnly = true): array
{
    $where = [];
    if ($publishedOnly) {
        $where[] = "status = 'published'";
    }
    switch ($scope) {
        case 'projects':      $where[] = 'show_projects = 1'; break;
        case 'products':      $where[] = 'show_products = 1'; break;
        case 'home-projects': $where[] = "featured = 1 AND kind = 'project'"; break;
        case 'home-products': $where[] = "featured = 1 AND kind = 'product'"; break;
    }
    $sql = 'SELECT * FROM works' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY sort_order ASC, id ASC';
    return db()->query($sql)->fetchAll();
}

function find_work(string $slug, bool $publishedOnly = true): ?array
{
    $sql = 'SELECT * FROM works WHERE slug = ?' . ($publishedOnly ? " AND status = 'published'" : '');
    $stmt = db()->prepare($sql);
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

function find_work_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM works WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Public JSON shape (no internal fields). */
function work_public(array $w, bool $withContent = false): array
{
    $out = [
        'slug' => $w['slug'],
        'title' => $w['title'],
        'kind' => $w['kind'],
        'category' => $w['category'],
        'filters' => csv_list($w['filters']),
        'description' => $w['description'],
        'tags' => csv_list($w['tags']),
        'image' => $w['image'],
        'link' => $w['link_url'],
    ];
    if ($withContent) {
        $out['content'] = $w['content'];
    }
    return $out;
}

function related_works(array $work, int $limit = 3): array
{
    $all = array_filter(list_works('all'), fn ($w) => $w['id'] !== $work['id']);
    $mine = array_map('strtolower', csv_list($work['filters']) ?: [$work['category']]);
    usort($all, function ($a, $b) use ($mine) {
        $score = fn ($w) => count(array_intersect($mine, array_map('strtolower', csv_list($w['filters']) ?: [$w['category']])));
        return $score($b) <=> $score($a) ?: $a['sort_order'] <=> $b['sort_order'];
    });
    return array_slice(array_values($all), 0, $limit);
}

/* ---------------------------------------------------------------------------
 * Articles
 * ------------------------------------------------------------------------- */

function list_articles(bool $publishedOnly = true, ?int $limit = null): array
{
    $sql = 'SELECT * FROM articles'
        . ($publishedOnly ? " WHERE status = 'published'" : '')
        . ' ORDER BY ' . ($publishedOnly ? 'published_at DESC' : "status = 'published' DESC, COALESCE(published_at, updated_at) DESC")
        . ', id DESC';
    if ($limit) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return db()->query($sql)->fetchAll();
}

function find_article(string $slug, bool $publishedOnly = true): ?array
{
    $sql = 'SELECT * FROM articles WHERE slug = ?' . ($publishedOnly ? " AND status = 'published'" : '');
    $stmt = db()->prepare($sql);
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

function find_article_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM articles WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function article_public(array $a, bool $withContent = false): array
{
    $out = [
        'slug' => $a['slug'],
        'title' => $a['title'],
        'category' => $a['category'],
        'categoryLabel' => ARTICLE_CATEGORIES[$a['category']] ?? ucfirst($a['category']),
        'excerpt' => $a['excerpt'],
        'cover' => $a['cover_image'],
        'tags' => csv_list($a['tags']),
        'featured' => (bool) $a['featured'],
        'readingMinutes' => reading_minutes($a['content']),
        'publishedAt' => $a['published_at'],
    ];
    if ($withContent) {
        $out['content'] = $a['content'];
    }
    return $out;
}

function format_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('j M Y', $ts) : '';
}
