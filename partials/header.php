<?php
// $title and optional $bodyClass are set by the page before including this.
$u = user();
$page = basename($_SERVER['SCRIPT_NAME']);
function nav_link($href, $label, $page) {
    $cur = $page === $href ? ' aria-current="page"' : '';
    return "<a href=\"$href\"$cur>$label</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title ?? 'MAOA Airways') ?> · MAOA Airways</title>
  <meta name="description" content="Book flights across Egypt and beyond with MAOA Airways. Pick your seat, pay, and manage your trips.">
  <link rel="icon" href="assets/logo.svg" type="image/svg+xml">
  <link rel="preload" href="assets/fonts/marcellus-400-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/style.css">
  <script src="assets/app.js" defer></script>
</head>
<body class="<?= h($bodyClass ?? '') ?>">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
  <div class="wrap nav">
    <a class="brand" href="index.php" aria-label="MAOA Airways home">
      <img src="assets/logo.svg" alt="" width="60" height="22">
      <span>MAOA<small>Airways</small></span>
    </a>
    <button class="nav-toggle" aria-expanded="false" aria-controls="nav-links" aria-label="Menu">
      <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
    </button>
    <nav id="nav-links" class="nav-links">
      <?= nav_link('flights.php', 'Flights', $page) ?>
      <?php if ($u): ?>
        <?= nav_link('dashboard.php', 'My trips', $page) ?>
        <?php if ($u['role'] === 'admin'): ?><?= nav_link('admin.php', 'Admin', $page) ?><?php endif; ?>
        <span class="nav-user">Hi, <?= h(explode(' ', $u['name'])[0]) ?></span>
        <a class="btn btn-ghost btn-sm" href="logout.php">Log out</a>
      <?php else: ?>
        <?= nav_link('login.php', 'Log in', $page) ?>
        <a class="btn btn-gold btn-sm" href="register.php">Create account</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php if ($f = flash()): ?>
  <div class="flash flash-<?= h($f[1]) ?>" role="status"><div class="wrap"><?= h($f[0]) ?></div></div>
<?php endif; ?>
<main id="main">
