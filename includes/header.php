<?php
$pageTitle = $pageTitle ?? 'SchoolEventEase';
$base = APP_BASE_URL;
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> | SchoolEventEase</title>
<link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head><body>
<header class="topbar"><a class="brand" href="<?= $base ?>/index.php">School<span>EventEase</span></a>
<nav>
<a href="<?= $base ?>/index.php">Home</a><a href="<?= $base ?>/events.php">Events</a>
<?php if (is_logged_in()): ?>
<?php if ($_SESSION['user']['role']==='admin'): ?><a href="<?= $base ?>/admin/dashboard.php">Admin</a><?php else: ?><a href="<?= $base ?>/user/dashboard.php">Dashboard</a><?php endif; ?>
<a href="<?= $base ?>/logout.php">Logout</a>
<?php else: ?><a href="<?= $base ?>/login.php">Login</a><a class="nav-cta" href="<?= $base ?>/register.php">Get Started</a><?php endif; ?>
</nav></header><main class="container">
<?php show_flash(); ?>
