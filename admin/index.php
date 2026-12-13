<?php

declare(strict_types=1);

require __DIR__ . '/_layout.php';
require_login();

$tab = ($_GET['tab'] ?? 'articles') === 'works' ? 'works' : 'articles';

admin_header($tab === 'works' ? 'Projects & Products' : 'Articles', $tab);
render_flash();

if ($tab === 'articles'):
    $articles = list_articles(false);
    ?>
  <div class="page-head">
    <div>
      <h1>Articles</h1>
      <p class="muted">Drafts are hidden from the site until you publish them.</p>
    </div>
    <a class="btn btn-primary" href="article-edit.php">+ New article</a>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Title</th><th>Category</th><th>Status</th><th>Published</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($articles as $a): ?>
        <tr>
          <td>
            <a class="row-title" href="article-edit.php?id=<?= (int) $a['id'] ?>"><?= e($a['title']) ?></a>
            <?php if ($a['featured']): ?><span class="pill pill-accent">Featured</span><?php endif; ?>
          </td>
          <td><?= e(ARTICLE_CATEGORIES[$a['category']] ?? $a['category']) ?></td>
          <td><span class="pill pill-<?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
          <td class="muted"><?= e(format_date($a['published_at'])) ?: '—' ?></td>
          <td class="row-actions">
            <?php if ($a['status'] === 'published'): ?>
              <a href="../pages/article.php?slug=<?= e(urlencode($a['slug'])) ?>&amp;preview=1" target="_blank" rel="noopener">View ↗</a>
            <?php endif; ?>
            <a href="article-edit.php?id=<?= (int) $a['id'] ?>">Edit</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$articles): ?>
        <tr><td colspan="5" class="empty">No articles yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
<?php else:
    $works = list_works('all', false);
    ?>
  <div class="page-head">
    <div>
      <h1>Projects &amp; Products</h1>
      <p class="muted">Lower “order” numbers appear first. “Home” items show on the homepage.</p>
    </div>
    <a class="btn btn-primary" href="work-edit.php">+ New project / product</a>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th></th><th>Title</th><th>Type</th><th>Shown on</th><th>Status</th><th>Order</th><th></th></tr>
      </thead>
      <tbody>
      <?php foreach ($works as $w):
          $where = array_filter([
              $w['show_projects'] ? 'Projects' : null,
              $w['show_products'] ? 'Products' : null,
              $w['featured'] ? 'Home' : null,
          ]);
          ?>
        <tr>
          <td class="thumb-cell">
            <?php if ($w['image']): ?><img src="../<?= e($w['image']) ?>" alt="" loading="lazy"><?php endif; ?>
          </td>
          <td>
            <a class="row-title" href="work-edit.php?id=<?= (int) $w['id'] ?>"><?= e($w['title']) ?></a>
            <div class="muted small"><?= e($w['category']) ?></div>
          </td>
          <td><?= e(ucfirst($w['kind'])) ?></td>
          <td class="muted"><?= e(implode(', ', $where)) ?: '—' ?></td>
          <td><span class="pill pill-<?= e($w['status']) ?>"><?= e(ucfirst($w['status'])) ?></span></td>
          <td class="muted"><?= (int) $w['sort_order'] ?></td>
          <td class="row-actions">
            <?php if ($w['status'] === 'published'): ?>
              <a href="../pages/project.php?slug=<?= e(urlencode($w['slug'])) ?>&amp;preview=1" target="_blank" rel="noopener">View ↗</a>
            <?php endif; ?>
            <a href="work-edit.php?id=<?= (int) $w['id'] ?>">Edit</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif;

admin_footer();
