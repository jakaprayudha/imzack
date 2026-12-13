<?php

declare(strict_types=1);

require __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/cms/ai.php';
require_login();

$error = '';
$aiError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'ai') {
    verify_csrf();
    $key = trim((string) ($_POST['api_key'] ?? ''));
    if (isset($_POST['remove'])) {
        ai_save_key('');
        flash('Claude API key removed.');
        redirect('account.php');
    } elseif (!preg_match('/^sk-ant-[A-Za-z0-9_\-]{20,}$/', $key)) {
        $aiError = 'That does not look like a Claude API key (it starts with "sk-ant-").';
    } else {
        ai_save_key($key);
        flash('Claude API key saved. You can now generate drafts in the article editor.');
        redirect('account.php');
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $account = admin_account();
    $current = (string) ($_POST['current'] ?? '');
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (!$account || !password_verify($current, $account['hash'])) {
        $error = 'Current password is wrong.';
    } elseif (!preg_match('/^[a-zA-Z0-9._-]{3,32}$/', $username)) {
        $error = 'Username: 3–32 characters, letters, numbers, dot, dash or underscore.';
    } elseif ($password !== '' && strlen($password) < 10) {
        $error = 'New password must be at least 10 characters.';
    } elseif ($password !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        save_admin_account($username, $password !== '' ? $password : $current);
        $_SESSION['admin'] = $username;
        session_regenerate_id(true);
        flash('Account updated.');
        redirect('account.php');
    }
}

$account = admin_account();
admin_header('Account', 'account');
render_flash();
?>
<div class="page-head"><h1>Account</h1></div>
<section class="panel narrow">
  <?php if ($error): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <label>Username
      <input type="text" name="username" required value="<?= e($account['username'] ?? '') ?>" autocomplete="username">
    </label>
    <label>New password <small>(leave empty to keep the current one)</small>
      <input type="password" name="password" minlength="10" autocomplete="new-password">
    </label>
    <label>Confirm new password
      <input type="password" name="confirm" minlength="10" autocomplete="new-password">
    </label>
    <label>Current password <small>(required)</small>
      <input type="password" name="current" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn btn-primary">Save</button>
  </form>
</section>

<section class="panel narrow" id="ai">
  <h2>AI writing assistant (Claude)</h2>
  <?php if ($aiError): ?><div class="notice notice-error"><?= e($aiError) ?></div><?php endif; ?>
  <?php if (!ai_sdk_available()): ?>
    <p class="notice notice-error">The Claude library is not installed on the server yet.</p>
  <?php endif; ?>
  <p class="muted small">
    Used by “Generate with AI” in the article editor. Create a key in the
    <a href="https://console.anthropic.com/settings/keys" target="_blank" rel="noopener">Anthropic Console</a>
    (billed to your Console account). The key is stored on the server outside the website folder and is never shown again.
  </p>
  <?php if (ai_key() !== ''): ?>
    <p class="small">Current key: <code><?= e(ai_key_hint()) ?></code></p>
  <?php endif; ?>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="ai">
    <label><?= ai_key() !== '' ? 'Replace key' : 'Claude API key' ?>
      <input type="password" name="api_key" placeholder="sk-ant-…" autocomplete="off" spellcheck="false">
    </label>
    <div class="row-buttons">
      <button type="submit" class="btn btn-primary">Save key</button>
      <?php if (ai_key() !== ''): ?>
        <button type="submit" name="remove" value="1" class="btn btn-danger" formnovalidate>Remove key</button>
      <?php endif; ?>
    </div>
  </form>
</section>
<?php admin_footer();
