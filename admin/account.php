<?php

declare(strict_types=1);

require __DIR__ . '/_layout.php';
require_login();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
<?php admin_footer();
