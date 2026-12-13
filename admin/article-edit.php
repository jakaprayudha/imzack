<?php

declare(strict_types=1);

require __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/cms/ai.php';
require_once dirname(__DIR__) . '/cms/images.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$article = $id ? find_article_by_id($id) : null;
if ($id && !$article) {
    flash('Article not found.', 'error');
    redirect('index.php?tab=articles');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (($_POST['action'] ?? '') === 'delete' && $article) {
        db()->prepare('DELETE FROM articles WHERE id = ?')->execute([$article['id']]);
        flash('Article deleted.');
        redirect('index.php?tab=articles');
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $category = (string) ($_POST['category'] ?? 'engineering');
    $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $featured = !empty($_POST['featured']) ? 1 : 0;
    $content = sanitize_html(str_replace(['&nbsp;', "\u{00A0}"], ' ', (string) ($_POST['content'] ?? '')));
    $cover = (string) ($article['cover_image'] ?? '');

    try {
        if ($title === '') {
            throw new RuntimeException('Title is required.');
        }
        if (!isset(ARTICLE_CATEGORIES[$category])) {
            $category = 'engineering';
        }
        if ($status === 'published' && trim(strip_tags($content)) === '') {
            throw new RuntimeException('Write some content before publishing (or save as draft).');
        }
        if (!empty($_FILES['cover']['name'])) {
            $cover = store_uploaded_image($_FILES['cover']);
        } elseif (!empty($_POST['remove_cover'])) {
            $cover = '';
        }

        $data = [
            'title' => $title,
            'slug' => unique_slug('articles', trim((string) ($_POST['slug'] ?? '')) ?: $title, (int) ($article['id'] ?? 0)),
            'category' => $category,
            'excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
            'content' => $content,
            'cover_image' => $cover,
            'tags' => implode(', ', csv_list((string) ($_POST['tags'] ?? ''))),
            'featured' => $featured,
            'status' => $status,
            'published_at' => $status === 'published'
                ? ($article['published_at'] ?? null) ?: date('Y-m-d H:i:s')
                : ($article['published_at'] ?? null),
        ];

        $pdo = db();
        $pdo->beginTransaction();
        if ($featured) {
            $pdo->exec('UPDATE articles SET featured = 0');
        }
        if ($article) {
            $sets = implode(', ', array_map(fn ($k) => "$k = :$k", array_keys($data)));
            $stmt = $pdo->prepare("UPDATE articles SET $sets, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
            $stmt->execute($data + ['id' => $article['id']]);
            $savedId = (int) $article['id'];
        } else {
            $cols = implode(', ', array_keys($data));
            $params = implode(', ', array_map(fn ($k) => ":$k", array_keys($data)));
            $pdo->prepare("INSERT INTO articles ($cols) VALUES ($params)")->execute($data);
            $savedId = (int) $pdo->lastInsertId();
        }
        $pdo->commit();

        flash($status === 'published' ? 'Saved and published.' : 'Draft saved.');
        redirect('article-edit.php?id=' . $savedId);
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        $error = $ex->getMessage();
        // Keep what was typed
        $article = array_merge($article ?? [], [
            'title' => $title, 'category' => $category, 'status' => $status, 'featured' => $featured,
            'content' => $content, 'cover_image' => $cover,
            'slug' => (string) ($_POST['slug'] ?? ''), 'excerpt' => (string) ($_POST['excerpt'] ?? ''),
            'tags' => (string) ($_POST['tags'] ?? ''),
        ]);
    }
}

$a = $article ?? ['title' => '', 'slug' => '', 'category' => 'engineering', 'excerpt' => '', 'content' => '',
    'cover_image' => '', 'tags' => '', 'featured' => 0, 'status' => 'draft', 'published_at' => null];

admin_header($a['title'] ?: 'New article', 'articles');
render_flash();
?>
<div class="page-head">
  <div>
    <a class="back-link" href="index.php?tab=articles">← Articles</a>
    <h1><?= $article ? 'Edit article' : 'New article' ?></h1>
  </div>
  <?php if (!empty($article['id']) && $a['status'] === 'published'): ?>
    <a class="btn btn-outline" href="../pages/article.php?slug=<?= e(urlencode($a['slug'])) ?>&amp;preview=1" target="_blank" rel="noopener">View on site ↗</a>
  <?php endif; ?>
</div>

<?php if ($error): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="editor-layout" data-editor-form>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($article['id'] ?? 0) ?>">

  <div class="editor-main">
    <details class="ai-panel" data-ai-panel <?= $article ? '' : 'open' ?>>
      <summary>✨ Generate draft with AI <span class="muted small">— Claude</span></summary>
<?php if (!ai_configured()): ?>
      <p class="muted small ai-setup">
        Add your Claude API key on the <a href="account.php#ai">Account page</a> to enable this.
      </p>
<?php else: ?>
      <div class="ai-fields">
        <label>Topic
          <input type="text" data-ai="topic" maxlength="300" placeholder="e.g. Designing an audit trail for electronic medical records">
        </label>
        <label>Points to cover <small>(optional)</small>
          <textarea data-ai="notes" rows="3" maxlength="3000" placeholder="Key ideas, your experience, audience, examples to include…"></textarea>
        </label>
        <div class="ai-row">
          <label>Language
            <select data-ai="language">
              <option value="en">English</option>
              <option value="id">Bahasa Indonesia</option>
            </select>
          </label>
          <label>Length
            <select data-ai="length">
              <option value="short">Short (~600 words)</option>
              <option value="medium" selected>Medium (~1,000 words)</option>
              <option value="long">Long (~1,800 words)</option>
            </select>
          </label>
        </div>
        <div class="ai-actions">
          <button type="button" class="btn btn-primary" data-ai-generate>Generate draft</button>
          <span class="muted small" data-ai-status>Fills in title, excerpt, content, tags and category. Review before publishing.</span>
        </div>
      </div>
<?php endif; ?>
    </details>

    <input class="title-input" type="text" name="title" placeholder="Article title" required
           value="<?= e($a['title']) ?>" data-slug-source>

    <label class="field">Excerpt <small>(shown on cards and in link previews)</small>
      <textarea name="excerpt" rows="3" maxlength="400"><?= e($a['excerpt']) ?></textarea>
    </label>

    <div class="field">
      <span class="field-label">Content</span>
      <div class="rich-editor" data-editor data-placeholder="Start writing…"><?= $a['content'] ?></div>
      <input type="hidden" name="content" data-editor-input>
    </div>
  </div>

  <aside class="editor-side">
    <section class="panel">
      <h2>Publish</h2>
      <label class="field">Status
        <select name="status">
          <option value="draft" <?= $a['status'] === 'draft' ? 'selected' : '' ?>>Draft (hidden)</option>
          <option value="published" <?= $a['status'] === 'published' ? 'selected' : '' ?>>Published</option>
        </select>
      </label>
      <label class="check"><input type="checkbox" name="featured" value="1" <?= $a['featured'] ? 'checked' : '' ?>> Featured article</label>
      <?php if ($a['published_at']): ?>
        <p class="muted small">Published <?= e(format_date($a['published_at'])) ?></p>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary btn-block">Save</button>
    </section>

    <section class="panel">
      <h2>Details</h2>
      <label class="field">Category
        <select name="category">
          <?php foreach (ARTICLE_CATEGORIES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $a['category'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="field">Tags <small>(comma separated)</small>
        <input type="text" name="tags" value="<?= e($a['tags']) ?>" placeholder="AI, Data, Python">
      </label>
      <label class="field">URL slug
        <input type="text" name="slug" value="<?= e($a['slug']) ?>" placeholder="auto from title" data-slug-target>
      </label>
    </section>

    <section class="panel">
      <h2>Cover image</h2>
      <div class="image-field" data-image-field>
        <img class="image-preview" src="<?= $a['cover_image'] ? '../' . e($a['cover_image']) : '' ?>" alt="" <?= $a['cover_image'] ? '' : 'hidden' ?> data-image-preview>
        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif" data-image-input>
        <?php if ($a['cover_image']): ?>
          <label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove cover</label>
        <?php endif; ?>
        <p class="muted small">Converted to WebP and resized automatically.</p>
      </div>
    </section>
  </aside>
</form>

<?php if (!empty($article['id'])): ?>
<form method="post" class="danger-zone" onsubmit="return confirm('Delete this article permanently?');">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
  <input type="hidden" name="action" value="delete">
  <button type="submit" class="btn btn-danger">Delete article</button>
</form>
<?php endif; ?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<?php admin_footer([
    'https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js',
    'admin.js',
]);
