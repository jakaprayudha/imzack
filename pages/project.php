<?php
/**
 * Project / product detail — /pages/project.php?slug=<slug>
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/cms/public.php';

$slug = (string) ($_GET['slug'] ?? '');
$preview = admin_preview_allowed();

try {
    $w = $slug !== '' ? find_work($slug, !$preview) : null;
} catch (Throwable $ex) {
    error_log('[imzack project] ' . $ex->getMessage());
    $w = null;
}

if (!$w) {
    public_not_found('project', 'projects.html', 'Projects');
}

$isProduct = $w['kind'] === 'product';
$listUrl = $isProduct ? 'products.html' : 'projects.html';
$listLabel = $isProduct ? 'Products' : 'Projects';
$kindLabel = $isProduct ? 'Product' : 'Project';
$tags = csv_list($w['tags']);
$related = related_works($w);

if ($preview) {
    header('X-Robots-Tag: noindex');
}

public_head([
    'title' => $w['title'],
    'description' => $w['description'],
    'image' => $w['image'],
    'path' => '/pages/project.php?slug=' . rawurlencode($w['slug']),
    'css' => ['projects.css', 'project-detail.css', 'content.css'],
]);
?>
    <main>
      <section class="project-detail-hero">
        <div class="container">
<?php if ($w['status'] !== 'published'): ?>
          <p class="draft-banner">Draft preview — only you can see this page.</p>
<?php endif; ?>
          <nav class="project-detail-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= $listUrl ?>"><?= $listLabel ?></a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= e($w['title']) ?></span>
          </nav>

          <div class="project-detail-header">
            <div>
              <span class="section-label"><?= $kindLabel ?> · <?= e($w['category']) ?></span>
              <h1 class="project-detail-title"><?= e($w['title']) ?></h1>
              <p class="project-detail-description"><?= e($w['description']) ?></p>
              <div class="project-tags">
<?php foreach ($tags as $tag): ?>
                <span><?= e($tag) ?></span>
<?php endforeach; ?>
              </div>
            </div>

            <dl class="project-detail-facts card">
              <div><dt>Type</dt><dd><?= $kindLabel ?></dd></div>
              <div><dt>Domain</dt><dd><?= e($w['category']) ?></dd></div>
<?php if ($tags): ?>
              <div><dt>Focus</dt><dd><?= e(implode(', ', $tags)) ?></dd></div>
<?php endif; ?>
            </dl>
          </div>

<?php if ($w['image']): ?>
          <figure class="project-detail-image">
            <img src="<?= e(asset_url($w['image'])) ?>" alt="<?= e($w['title']) ?> — interface preview"
                 width="1200" height="800" fetchpriority="high" decoding="async" />
          </figure>
<?php endif; ?>

<?php if (trim(strip_tags($w['content'], '<img>')) !== ''): ?>
          <div class="article-body project-detail-content">
            <?= $w['content'] /* sanitized on save */ ?>
          </div>
<?php endif; ?>

          <div class="project-detail-actions">
            <a href="contact.html" class="btn btn-primary">Discuss a Similar <?= $kindLabel ?> <span>→</span></a>
<?php if ($w['link_url']): ?>
            <a href="<?= e($w['link_url']) ?>" class="btn btn-outline" target="_blank" rel="noopener noreferrer">Visit Website ↗</a>
<?php endif; ?>
            <a href="<?= $listUrl ?>" class="btn btn-outline">All <?= $listLabel ?></a>
          </div>
        </div>
      </section>

<?php if ($related): ?>
      <section class="section section-secondary">
        <div class="container">
          <div class="section-header">
            <span class="section-label">More Work</span>
            <h2 class="section-title">Related <span class="text-gradient">Work.</span></h2>
          </div>
          <div class="project-detail-related">
<?php foreach ($related as $r): ?>
            <a class="project-detail-related-card card" href="project.php?slug=<?= e(rawurlencode($r['slug'])) ?>">
              <div class="project-detail-related-image">
<?php if ($r['image']): ?>
                <img src="<?= e(asset_url($r['image'])) ?>" alt="<?= e($r['title']) ?> preview" width="1200" height="800" loading="lazy" decoding="async" />
<?php endif; ?>
              </div>
              <span class="project-detail-related-category"><?= e($r['category']) ?></span>
              <strong><?= e($r['title']) ?></strong>
            </a>
<?php endforeach; ?>
          </div>
        </div>
      </section>
<?php endif; ?>
    </main>
<?php public_footer();
