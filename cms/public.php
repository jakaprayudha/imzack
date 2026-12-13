<?php
/**
 * Shared markup for the public, server-rendered pages in /pages/*.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/content.php';

const SITE_URL = 'https://imzack.id';

/**
 * @param array{title:string, description:string, image?:string, type?:string, path:string, css?:list<string>} $meta
 */
function public_head(array $meta): void
{
    $title = $meta['title'] . ' — Zack | Software Engineer';
    $image = !empty($meta['image']) ? SITE_URL . asset_url($meta['image']) : SITE_URL . '/assets/img/profile/profile.webp';
    $url = SITE_URL . $meta['path'];
    ?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>" />
    <meta name="author" content="Zack Prayudha" />
    <link rel="canonical" href="<?= e($url) ?>" />

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="icon" href="../assets/img/favicon.svg" type="image/svg+xml" />
    <meta name="theme-color" content="#070a0f" />

    <meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>" />
    <meta property="og:title" content="<?= e($title) ?>" />
    <meta property="og:description" content="<?= e($meta['description']) ?>" />
    <meta property="og:url" content="<?= e($url) ?>" />
    <meta property="og:image" content="<?= e($image) ?>" />
    <meta name="twitter:card" content="summary_large_image" />

    <link rel="stylesheet" href="../assets/css/variables.css" />
    <link rel="stylesheet" href="../assets/css/style.css" />
    <link rel="stylesheet" href="../assets/css/components.css" />
    <link rel="stylesheet" href="../assets/css/animations.css" />
    <link rel="stylesheet" href="../assets/css/responsive.css" />
<?php foreach ($meta['css'] ?? [] as $css): ?>
    <link rel="stylesheet" href="../assets/css/<?= e($css) ?>" />
<?php endforeach; ?>

    <script src="../assets/js/navbar.js" defer></script>
    <script src="../assets/js/animation.js" defer></script>
    <script src="../assets/js/image-skeleton.js" defer></script>
    <script src="../assets/js/app.js" defer></script>
  </head>

  <body>
    <div id="component-navbar"></div>
<?php
}

function public_footer(): void
{
    ?>
    <div id="component-footer"></div>
  </body>
</html>
<?php
}

/** Send a 404 with the site's own "not found" block. */
function public_not_found(string $what, string $listUrl, string $listLabel): never
{
    http_response_code(404);
    public_head([
        'title' => 'Not Found',
        'description' => "This $what doesn't exist.",
        'path' => $_SERVER['REQUEST_URI'] ?? '/',
        'css' => ['project-detail.css'],
    ]);
    ?>
    <main>
      <section class="project-detail-hero">
        <div class="container project-detail-empty">
          <span class="section-label">Not Found</span>
          <h1 class="project-detail-title">This <?= e($what) ?> doesn't exist.</h1>
          <p class="project-detail-description">The link may be outdated, or it hasn't been published yet.</p>
          <div class="project-detail-actions">
            <a href="<?= e($listUrl) ?>" class="btn btn-primary">All <?= e($listLabel) ?> <span>→</span></a>
            <a href="../index.html" class="btn btn-outline">Home</a>
          </div>
        </div>
      </section>
    </main>
<?php
    public_footer();
    exit;
}

/** Preview of drafts is allowed for a logged-in admin. */
function admin_preview_allowed(): bool
{
    if (!isset($_GET['preview'])) {
        return false;
    }
    start_session();
    return is_logged_in();
}
