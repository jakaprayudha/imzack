<?php

declare(strict_types=1);

require __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/cms/images.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$work = $id ? find_work_by_id($id) : null;
if ($id && !$work) {
    flash('Item not found.', 'error');
    redirect('index.php?tab=works');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (($_POST['action'] ?? '') === 'delete' && $work) {
        db()->prepare('DELETE FROM works WHERE id = ?')->execute([$work['id']]);
        flash('Deleted.');
        redirect('index.php?tab=works');
    }

    $title = trim((string) ($_POST['title'] ?? ''));
    $image = (string) ($work['image'] ?? '');
    $filters = array_values(array_intersect(WORK_FILTERS, (array) ($_POST['filters'] ?? [])));
    $link = trim((string) ($_POST['link_url'] ?? ''));

    try {
        if ($title === '') {
            throw new RuntimeException('Title is required.');
        }
        if ($link !== '' && !preg_match('#^https?://#i', $link)) {
            throw new RuntimeException('Live link must start with http:// or https://');
        }
        if (!empty($_FILES['image']['name'])) {
            $image = store_uploaded_image($_FILES['image']);
        } elseif (!empty($_POST['remove_image'])) {
            $image = '';
        }

        $data = [
            'title' => $title,
            'slug' => unique_slug('works', trim((string) ($_POST['slug'] ?? '')) ?: $title, (int) ($work['id'] ?? 0)),
            'kind' => ($_POST['kind'] ?? 'project') === 'product' ? 'product' : 'project',
            'category' => trim((string) ($_POST['category'] ?? '')),
            'filters' => implode(',', $filters),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'content' => sanitize_html(str_replace(['&nbsp;', "\u{00A0}"], ' ', (string) ($_POST['content'] ?? ''))),
            'tags' => implode(', ', csv_list((string) ($_POST['tags'] ?? ''))),
            'image' => $image,
            'link_url' => $link,
            'show_projects' => !empty($_POST['show_projects']) ? 1 : 0,
            'show_products' => !empty($_POST['show_products']) ? 1 : 0,
            'featured' => !empty($_POST['featured']) ? 1 : 0,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'status' => ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published',
        ];

        if ($work) {
            $sets = implode(', ', array_map(fn ($k) => "$k = :$k", array_keys($data)));
            db()->prepare("UPDATE works SET $sets, updated_at = CURRENT_TIMESTAMP WHERE id = :id")
                ->execute($data + ['id' => $work['id']]);
            $savedId = (int) $work['id'];
        } else {
            $cols = implode(', ', array_keys($data));
            $params = implode(', ', array_map(fn ($k) => ":$k", array_keys($data)));
            db()->prepare("INSERT INTO works ($cols) VALUES ($params)")->execute($data);
            $savedId = (int) db()->lastInsertId();
        }

        flash('Saved.');
        redirect('work-edit.php?id=' . $savedId);
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
        // Re-show exactly what was submitted
        $work = array_merge($work ?? [], [
            'title' => $title,
            'slug' => (string) ($_POST['slug'] ?? ''),
            'kind' => ($_POST['kind'] ?? 'project') === 'product' ? 'product' : 'project',
            'category' => (string) ($_POST['category'] ?? ''),
            'filters' => implode(',', $filters),
            'description' => (string) ($_POST['description'] ?? ''),
            'content' => sanitize_html((string) ($_POST['content'] ?? '')),
            'tags' => (string) ($_POST['tags'] ?? ''),
            'image' => $image,
            'link_url' => $link,
            'show_projects' => !empty($_POST['show_projects']) ? 1 : 0,
            'show_products' => !empty($_POST['show_products']) ? 1 : 0,
            'featured' => !empty($_POST['featured']) ? 1 : 0,
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'status' => ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published',
        ]);
    }
}

$maxOrder = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) FROM works')->fetchColumn();
$w = $work ?? ['title' => '', 'slug' => '', 'kind' => 'project', 'category' => '', 'filters' => '',
    'description' => '', 'content' => '', 'tags' => '', 'image' => '', 'link_url' => '',
    'show_projects' => 1, 'show_products' => 0, 'featured' => 0, 'sort_order' => $maxOrder + 10,
    'status' => 'published'];
$activeFilters = csv_list((string) $w['filters']);

admin_header($w['title'] ?: 'New project / product', 'works');
render_flash();
?>
<div class="page-head">
  <div>
    <a class="back-link" href="index.php?tab=works">← Projects &amp; Products</a>
    <h1><?= $work && !empty($work['id']) ? 'Edit' : 'New project / product' ?></h1>
  </div>
  <?php if (!empty($work['id']) && ($w['status'] ?? '') === 'published'): ?>
    <a class="btn btn-outline" href="../pages/project.php?slug=<?= e(urlencode((string) $w['slug'])) ?>&amp;preview=1" target="_blank" rel="noopener">View on site ↗</a>
  <?php endif; ?>
</div>

<?php if ($error): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="editor-layout" data-editor-form>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($work['id'] ?? 0) ?>">

  <div class="editor-main">
    <input class="title-input" type="text" name="title" placeholder="Name" required
           value="<?= e((string) $w['title']) ?>" data-slug-source>

    <label class="field">Short description <small>(cards and link previews)</small>
      <textarea name="description" rows="3" maxlength="400"><?= e((string) $w['description']) ?></textarea>
    </label>

    <div class="field">
      <span class="field-label">Details <small>(optional — overview, features, results; shown on the detail page)</small></span>
      <div class="rich-editor" data-editor data-placeholder="Describe the problem, solution, features, and results…"><?= (string) $w['content'] ?></div>
      <input type="hidden" name="content" data-editor-input>
    </div>
  </div>

  <aside class="editor-side">
    <section class="panel">
      <h2>Publish</h2>
      <label class="field">Status
        <select name="status">
          <option value="published" <?= $w['status'] === 'published' ? 'selected' : '' ?>>Published</option>
          <option value="draft" <?= $w['status'] === 'draft' ? 'selected' : '' ?>>Draft (hidden)</option>
        </select>
      </label>
      <fieldset class="checks">
        <legend>Show on</legend>
        <label class="check"><input type="checkbox" name="show_projects" value="1" <?= $w['show_projects'] ? 'checked' : '' ?>> Projects page</label>
        <label class="check"><input type="checkbox" name="show_products" value="1" <?= $w['show_products'] ? 'checked' : '' ?>> Products page</label>
        <label class="check"><input type="checkbox" name="featured" value="1" <?= $w['featured'] ? 'checked' : '' ?>> Homepage</label>
      </fieldset>
      <label class="field">Order <small>(lower = first)</small>
        <input type="number" name="sort_order" value="<?= (int) $w['sort_order'] ?>" step="1">
      </label>
      <button type="submit" class="btn btn-primary btn-block">Save</button>
    </section>

    <section class="panel">
      <h2>Details</h2>
      <label class="field">Type
        <select name="kind">
          <option value="project" <?= $w['kind'] === 'project' ? 'selected' : '' ?>>Project</option>
          <option value="product" <?= $w['kind'] === 'product' ? 'selected' : '' ?>>Product</option>
        </select>
      </label>
      <label class="field">Category label
        <input type="text" name="category" value="<?= e((string) $w['category']) ?>" placeholder="Healthcare AI">
      </label>
      <fieldset class="checks">
        <legend>Projects page filters</legend>
        <?php foreach (WORK_FILTERS as $f): ?>
          <label class="check"><input type="checkbox" name="filters[]" value="<?= e($f) ?>" <?= in_array($f, $activeFilters, true) ? 'checked' : '' ?>> <?= e($f) ?></label>
        <?php endforeach; ?>
      </fieldset>
      <label class="field">Tags <small>(comma separated)</small>
        <input type="text" name="tags" value="<?= e((string) $w['tags']) ?>" placeholder="Laravel, IoT, Dashboard">
      </label>
      <label class="field">Live link <small>(optional)</small>
        <input type="url" name="link_url" value="<?= e((string) $w['link_url']) ?>" placeholder="https://…">
      </label>
      <label class="field">URL slug
        <input type="text" name="slug" value="<?= e((string) $w['slug']) ?>" placeholder="auto from name" data-slug-target>
      </label>
    </section>

    <section class="panel">
      <h2>Image</h2>
      <div class="image-field" data-image-field>
        <img class="image-preview" src="<?= $w['image'] ? '../' . e((string) $w['image']) : '' ?>" alt="" <?= $w['image'] ? '' : 'hidden' ?> data-image-preview>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-image-input>
        <?php if ($w['image']): ?>
          <label class="check"><input type="checkbox" name="remove_image" value="1"> Remove image</label>
        <?php endif; ?>
        <p class="muted small">Best at 3:2 (e.g. 1200×800). Converted to WebP automatically.</p>
      </div>
    </section>
  </aside>
</form>

<?php if (!empty($work['id'])): ?>
<form method="post" class="danger-zone" onsubmit="return confirm('Delete this item permanently?');">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $work['id'] ?>">
  <input type="hidden" name="action" value="delete">
  <button type="submit" class="btn btn-danger">Delete</button>
</form>
<?php endif; ?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
<?php admin_footer([
    'https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js',
    'admin.js',
]);
