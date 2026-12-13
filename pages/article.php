<?php
/**
 * Article — /pages/article.php?slug=<slug>
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/cms/public.php';

$slug = (string) ($_GET['slug'] ?? '');
$preview = admin_preview_allowed();

try {
    $a = $slug !== '' ? find_article($slug, !$preview) : null;
} catch (Throwable $ex) {
    error_log('[imzack article] ' . $ex->getMessage());
    $a = null;
}

if (!$a) {
    public_not_found('article', 'articles.html', 'Articles');
}

$category = ARTICLE_CATEGORIES[$a['category']] ?? ucfirst($a['category']);
$tags = csv_list($a['tags']);
$minutes = reading_minutes($a['content']);
$date = format_date($a['published_at'] ?: $a['updated_at']);
$path = '/pages/article.php?slug=' . rawurlencode($a['slug']);

$more = array_values(array_filter(
    list_articles(true, 4),
    fn ($o) => $o['id'] !== $a['id']
));
$more = array_slice($more, 0, 3);

if ($preview) {
    header('X-Robots-Tag: noindex');
}

public_head([
    'title' => $a['title'],
    'description' => $a['excerpt'] ?: mb_substr(trim(strip_tags($a['content'])), 0, 160),
    'image' => $a['cover_image'],
    'type' => 'article',
    'path' => $path,
    'css' => ['content.css'],
]);

$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $a['title'],
    'description' => $a['excerpt'],
    'author' => ['@type' => 'Person', 'name' => 'Zack Prayudha', 'url' => SITE_URL . '/'],
    'mainEntityOfPage' => SITE_URL . $path,
    'keywords' => implode(', ', $tags),
];
if ($a['published_at']) {
    $ld['datePublished'] = date('c', strtotime($a['published_at']));
    $ld['dateModified'] = date('c', strtotime($a['updated_at']));
}
if ($a['cover_image']) {
    $ld['image'] = SITE_URL . asset_url($a['cover_image']);
}
?>
    <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>

    <main>
      <article class="article-page">
        <header class="article-header container">
<?php if ($a['status'] !== 'published'): ?>
          <p class="draft-banner">Draft preview — only you can see this page.</p>
<?php endif; ?>
          <nav class="article-breadcrumb" aria-label="Breadcrumb">
            <a href="articles.html">Journal</a>
            <span aria-hidden="true">/</span>
            <span><?= e($category) ?></span>
          </nav>

          <h1 class="article-title"><?= e($a['title']) ?></h1>

<?php if ($a['excerpt']): ?>
          <p class="article-lead"><?= e($a['excerpt']) ?></p>
<?php endif; ?>

          <div class="article-byline">
            <span>Zack Prayudha</span>
<?php if ($date): ?>
            <time datetime="<?= e(date('Y-m-d', strtotime($a['published_at'] ?: $a['updated_at']))) ?>"><?= e($date) ?></time>
<?php endif; ?>
            <span><?= $minutes ?> min read</span>
          </div>
        </header>

<?php if ($a['cover_image']): ?>
        <figure class="article-cover container">
          <img src="<?= e(asset_url($a['cover_image'])) ?>" alt="" width="1600" height="900" fetchpriority="high" decoding="async" />
        </figure>
<?php endif; ?>

        <div class="article-body container">
          <?= $a['content'] /* sanitized on save */ ?>
        </div>

        <footer class="article-footer container">
<?php if ($tags): ?>
          <div class="article-tag-list">
<?php foreach ($tags as $tag): ?>
            <span><?= e($tag) ?></span>
<?php endforeach; ?>
          </div>
<?php endif; ?>
          <div class="article-footer-actions">
            <a href="articles.html" class="btn btn-outline">← All Articles</a>
            <a href="contact.html" class="btn btn-primary">Discuss This Topic <span>→</span></a>
          </div>
        </footer>
      </article>

<?php if ($more): ?>
      <section class="section section-secondary">
        <div class="container">
          <div class="section-header">
            <span class="section-label">Keep Reading</span>
            <h2 class="section-title">More from the <span class="text-gradient">Journal.</span></h2>
          </div>
          <div class="article-more">
<?php foreach ($more as $o): ?>
            <a class="article-more-card card" href="article.php?slug=<?= e(rawurlencode($o['slug'])) ?>">
              <span class="article-more-category"><?= e(ARTICLE_CATEGORIES[$o['category']] ?? $o['category']) ?></span>
              <strong><?= e($o['title']) ?></strong>
              <span class="article-more-meta"><?= reading_minutes($o['content']) ?> min read</span>
            </a>
<?php endforeach; ?>
          </div>
        </div>
      </section>
<?php endif; ?>
    </main>
<?php public_footer();
