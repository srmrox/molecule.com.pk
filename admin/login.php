<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin_layout.php';

if (!admin_account()) {
    redirect('setup.php');
}
if (is_logged_in()) {
    redirect('index.php');
}

$error = null;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $wait = login_locked_for();
    if ($wait > 0) {
        $error = 'Too many failed attempts. Try again in ' . ceil($wait / 60) . ' minutes.';
    } elseif (attempt_login($username, (string) ($_POST['password'] ?? ''))) {
        redirect('index.php');
    } else {
        $error = 'Wrong username or password.';
    }
}

admin_header('Log in', '', false);
?>
<section class="card card--narrow">
  <h1>Log in</h1>
<?php if ($error): ?><p class="flash flash--error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required autocomplete="username" autofocus></label>
    <label>Password <input name="password" type="password" required autocomplete="current-password"></label>
    <button class="btn" type="submit">Log in</button>
  </form>
</section>
<?php admin_footer();
