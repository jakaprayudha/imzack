<?php
/**
 * Admin page chrome. Included by every admin page.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/cms/content.php';

no_cache_headers();

function admin_header(string $title, string $active = ''): void
{
    $loggedIn = is_logged_in();
    $nav = [
        'articles' => ['index.php?tab=articles', 'Articles'],
        'works' => ['index.php?tab=works', 'Projects & Products'],
        'account' => ['account.php', 'Account'],
    ];
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> — imzack admin</title>
  <link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <?php if ($loggedIn): ?>
  <header class="admin-bar">
    <a class="admin-brand" href="index.php">Zack<span>.</span> <small>admin</small></a>
    <nav class="admin-nav">
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= e($href) ?>" class="<?= $active === $key ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-bar-actions">
      <a href="../" target="_blank" rel="noopener">View site ↗</a>
      <form method="post" action="logout.php">
        <?= csrf_field() ?>
        <button type="submit" class="link-button">Log out</button>
      </form>
    </div>
  </header>
  <?php endif; ?>
  <main class="admin-main">
<?php
}

function admin_footer(array $scripts = []): void
{
    ?>
  </main>
  <?php foreach ($scripts as $src): ?>
  <script src="<?= e($src) ?>"></script>
  <?php endforeach; ?>
</body>
</html>
<?php
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    start_session();
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function render_flash(): void
{
    if ($f = flash()) {
        echo '<div class="notice notice-' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
    }
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}
