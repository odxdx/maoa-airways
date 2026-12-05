<?php
require 'config.php';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (strlen($name) < 2) $errors[] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email, like name@example.com.';
    if (strlen($pass) < 6) $errors[] = 'Use a password with at least 6 characters.';
    if (!$errors) {
        $stmt = $db->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'An account with this email already exists. Try logging in.';
    }
    if (!$errors) {
        $db->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)')
           ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $db->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'user'];
        flash('Your account is ready. Pick a flight to get started.');
        header('Location: flights.php');
        exit;
    }
}
$title = 'Create account';
$bodyClass = 'auth-page';
require 'partials/header.php';
?>
<section class="auth">
  <form class="panel auth-card" method="post" novalidate>
    <h1>Create your account</h1>
    <p class="muted">It takes a minute, and your bookings stay in one place.</p>
    <?= csrf_field() ?>
    <?php if ($errors): ?><div class="form-error" role="alert"><?= implode('<br>', array_map('h', $errors)) ?></div><?php endif; ?>
    <label>Full name<input name="name" autocomplete="name" required value="<?= h($_POST['name'] ?? '') ?>"></label>
    <label>Email<input type="email" name="email" autocomplete="email" required value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" autocomplete="new-password" minlength="6" required></label>
    <button class="btn btn-gold btn-block">Create account</button>
    <p class="muted small">Already flying with us? <a href="login.php">Log in</a></p>
  </form>
</section>
<?php require 'partials/footer.php'; ?>
