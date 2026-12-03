<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function admin_header(string $title, string $active = '', bool $nav = true, bool $siteCss = false): void
{
    $tabs = [
        'providers' => 'Service providers',
        'partners'  => 'Partners',
        'gallery'   => 'Gallery',
        'account'   => 'Account',
    ];
    ?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · Molecule admin</title>
  <link rel="icon" href="../assets/img/logo-icon.png" type="image/png">
<?php if ($siteCss): ?>
  <link rel="stylesheet" href="../assets/css/style.css">
<?php endif; ?>
  <link rel="stylesheet" href="admin.css">
</head>
<body class="admin">
  <header class="admin-top">
    <a class="admin-top__brand" href="index.php"><img src="../assets/img/logo-icon.png" alt="" width="22" height="22"> Molecule admin</a>
<?php if ($nav): ?>
    <nav class="admin-tabs" aria-label="Admin">
<?php foreach ($tabs as $key => $label): ?>
      <a href="index.php?view=<?= $key ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="admin-top__right">
      <a href="../" target="_blank" rel="noopener">View site ↗</a>
      <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit" class="linklike">Log out</button></form>
    </div>
<?php endif; ?>
  </header>
  <main class="admin-main">
<?php foreach (take_flashes() as $f): ?>
    <p class="flash flash--<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></p>
<?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    ?>
  </main>
  <script src="admin.js" defer></script>
</body>
</html>
<?php
}

/** Small POST button form (move, delete, toggle). */
function action_button(string $do, array $fields, string $label, string $class = '', string $confirm = '', string $title = ''): string
{
    $h = '<form method="post" action="action.php" class="inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>';
    $h .= csrf_field() . '<input type="hidden" name="do" value="' . e($do) . '">';
    foreach ($fields as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e((string) $v) . '">';
    }
    $h .= '<button type="submit" class="btn-sm ' . e($class) . '"' . ($title ? ' title="' . e($title) . '" aria-label="' . e($title) . '"' : '') . '>' . $label . '</button></form>';
    return $h;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}
