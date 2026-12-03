<?php
// First-run page: create the admin login. Works only while no login exists.
declare(strict_types=1);
require __DIR__ . '/../inc/admin_layout.php';

start_admin_session();
if (admin_account()) {
    redirect('login.php');
}

$error = null;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    $error = !preg_match('/^[A-Za-z0-9._@-]{3,60}$/', $username)
        ? 'Use 3 to 60 letters, numbers or . _ @ - for the username.'
        : password_problem($pass, (string) ($_POST['confirm'] ?? ''));
    if (!$error) {
        try {
            if (admin_account()) {
                redirect('login.php'); // someone finished setup first
            }
            set_admin_password($username, $pass);
            attempt_login($username, $pass);
            flash('Your admin login is ready.');
            redirect('index.php');
        } catch (Throwable $t) {
            $error = $t->getMessage();
        }
    }
}

admin_header('Set up', '', false);
?>
<section class="card card--narrow">
  <h1>Create your admin login</h1>
  <p class="muted">This page works only once. After you save, it is switched off and you log in with these details.</p>
<?php if ($error): ?><p class="flash flash--error"><?= e($error) ?></p><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Username <input name="username" value="<?= e($username) ?>" required autocomplete="username" autofocus></label>
    <label>Password <input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
    <label>Repeat password <input name="confirm" type="password" required minlength="10" autocomplete="new-password"></label>
    <button class="btn" type="submit">Create login</button>
  </form>
</section>
<?php admin_footer();
