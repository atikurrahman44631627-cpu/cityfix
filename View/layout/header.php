<?php
$currentUser = current_user();
$flashMessage = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'CityFix') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset_url('images/cityfix-mark.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
</head>
<body>
<header class="site-header">
  <a class="brand-link" href="<?= e(app_url()) ?>" aria-label="CityFix home">
    <img class="brand-mark" src="<?= e(asset_url('images/cityfix-mark.svg')) ?>" alt="">
    <h1>City<span>Fix</span></h1>
  </a>
  <nav>
    <ul>
      <li><a href="<?= e(app_url()) ?>">Home</a></li>
      <?php if ($currentUser): ?>
        <li><a href="<?= e(app_url('dashboard')) ?>">Dashboard</a></li>
        <li>
          <form method="post" action="<?= e(app_url()) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="nav-button">Logout</button>
          </form>
        </li>
      <?php else: ?>
        <li><a href="<?= e(app_url('login')) ?>">Login</a></li>
        <li><a href="<?= e(app_url('signup')) ?>">Sign up</a></li>
      <?php endif; ?>
    </ul>
  </nav>
</header>
<?php if ($flashMessage): ?>
  <div class="flash-message flash-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>
<main class="page-content">
