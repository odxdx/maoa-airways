<?php
require 'config.php';
$error = '';
// only allow local redirects after login
$next = $_GET['next'] ?? $_POST['next'] ?? '';
if (!preg_match('#^/[^/]#', $next)) $next = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $row = $stmt->fetch();
    if ($row && password_verify($_POST['password'] ?? '', $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $row['id'], 'name' => $row['name'], 'email' => $row['email'], 'role' => $row['role']];
        header('Location: ' . ($next ?: ($row['role'] === 'admin' ? 'admin.php' : 'dashboard.php')));
        exit;
    }
    $error = 'That email and password don’t match. Check them and try again.';
}
$title = 'Log in';
$bodyClass = 'auth-page';
require 'partials/header.php';
?>
<section class="auth">
  <form class="panel auth-card" method="post" novalidate>
    <h1>Welcome back</h1>
    <p class="muted">Log in to see your trips and pay for bookings.</p>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= h($next) ?>">
    <?php if ($error): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <label>Email<input type="email" name="email" autocomplete="email" required value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn btn-gold btn-block">Log in</button>
    <p class="muted small">New here? <a href="register.php">Create an account</a></p>
    <details class="demo">
      <summary>Demo accounts</summary>
      <p>Passenger: sara@example.com / user123<br>Admin: admin@maoa.com / admin123</p>
    </details>
  </form>
</section>
<?php require 'partials/footer.php'; ?>
