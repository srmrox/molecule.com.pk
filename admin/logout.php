<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    logout();
}
redirect('login.php');
