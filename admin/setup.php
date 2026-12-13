<?php
/**
 * One-time admin account setup.
 * Requires the token stored in DATA_DIR/setup-token (created over SSH),
 * so nobody else can claim the admin account first. The token file is
 * deleted after a successful setup, which disables this page.
 */

declare(strict_types=1);

require __DIR__ . '/_layout.php';

if (admin_account()) {
    redirect('login.php');
}

$tokenFile = DATA_DIR . '/setup-token';
$expected = is_file($tokenFile) ? trim((string) file_get_contents($tokenFile)) : '';
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $token = (string) ($_POST['token'] ?? '');
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if ($expected === '' || !hash_equals($expected, $token)) {
        $error = 'Setup token is invalid.';
    } elseif (!preg_match('/^[a-zA-Z0-9._-]{3,32}$/', $username)) {
        $error = 'Username: 3–32 characters, letters, numbers, dot, dash or underscore.';
    } elseif (strlen($password) < 10) {
        $error = 'Password must be at least 10 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        save_admin_account($username, $password);
        @unlink($tokenFile);
        start_session();
        session_regenerate_id(true);
        $_SESSION['admin'] = $username;
        flash('Admin account created. Welcome!');
        redirect('index.php');
    }
}

admin_header('Setup');
?>
<section class="auth-card">
  <h1>Create admin account</h1>
  <?php if ($expected === ''): ?>
    <p class="muted">Setup is not available. A setup token has not been issued for this site.</p>
  <?php else: ?>
    <p class="muted">Choose the username and password you will use to log in.</p>
    <?php if ($error): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack" autocomplete="off">
      <?= csrf_field() ?>
      <label>Setup token
        <input type="text" name="token" required value="<?= e((string) ($_GET['token'] ?? $_POST['token'] ?? '')) ?>">
      </label>
      <label>Username
        <input type="text" name="username" required value="<?= e($username) ?>" autocomplete="username">
      </label>
      <label>Password <small>(min. 10 characters)</small>
        <input type="password" name="password" required minlength="10" autocomplete="new-password">
      </label>
      <label>Confirm password
        <input type="password" name="confirm" required minlength="10" autocomplete="new-password">
      </label>
      <button type="submit" class="btn btn-primary">Create account</button>
    </form>
  <?php endif; ?>
</section>
<?php admin_footer();
