<?php

declare(strict_types=1);

require __DIR__ . '/_layout.php';

if (!admin_account()) {
    redirect('setup.php');
}
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $account = admin_account();

    if (login_locked()) {
        $error = 'Too many failed attempts. Try again in 15 minutes.';
    } elseif ($account
        && hash_equals($account['username'], $username)
        && password_verify($password, $account['hash'])) {
        clear_failed_logins();
        if (password_needs_rehash($account['hash'], PASSWORD_DEFAULT)) {
            save_admin_account($account['username'], $password);
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = $account['username'];
        redirect('index.php');
    } else {
        record_failed_login();
        usleep(400000); // slow down guessing
        $error = 'Wrong username or password.';
    }
}

admin_header('Log in');
?>
<section class="auth-card">
  <a class="admin-brand auth-brand" href="../">Zack<span>.</span></a>
  <h1>Admin login</h1>
  <?php if ($error): ?><div class="notice notice-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="form-stack">
    <?= csrf_field() ?>
    <label>Username
      <input type="text" name="username" required autofocus value="<?= e($username) ?>" autocomplete="username">
    </label>
    <label>Password
      <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button type="submit" class="btn btn-primary">Log in</button>
  </form>
</section>
<?php admin_footer();
