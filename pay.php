<?php
require 'config.php';
require_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $db->prepare('SELECT b.*, f.flight_no, f.origin, f.destination, f.depart_at, f.status AS flight_status
                      FROM bookings b JOIN flights f ON f.id = b.flight_id
                      WHERE b.id = ? AND b.user_id = ?');
$stmt->execute([$id, user()['id']]);
$b = $stmt->fetch();
if (!$b || $b['status'] !== 'pending') { flash('That booking can’t be paid.', 'bad'); header('Location: dashboard.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // Demo checkout: we only check the format and never store card details.
    $card = preg_replace('/\D/', '', $_POST['card'] ?? '');
    if (strlen($card) < 13 || strlen($card) > 19) $errors[] = 'The card number should be 13 to 19 digits.';
    if (!preg_match('#^(0[1-9]|1[0-2])/(\d{2})$#', $_POST['expiry'] ?? '', $m) || mktime(0, 0, 0, $m[1] + 1, 1, 2000 + $m[2]) < time()) $errors[] = 'Enter an expiry date in MM/YY that hasn’t passed.';
    if (!preg_match('/^\d{3,4}$/', $_POST['cvc'] ?? '')) $errors[] = 'The CVC is the 3 or 4 digits on the back of the card.';
    if (strtotime($b['depart_at']) < time() || $b['flight_status'] !== 'scheduled') $errors[] = 'This flight is no longer taking payments.';
    if (!$errors) {
        $db->prepare("UPDATE bookings SET status = 'paid', paid_at = NOW() WHERE id = ? AND status = 'pending'")->execute([$id]);
        flash("Paid. Seat {$b['seat']} on {$b['flight_no']} is yours.");
        header('Location: dashboard.php');
        exit;
    }
}
$title = 'Payment';
$bodyClass = 'auth-page';
require 'partials/header.php';
?>
<section class="auth">
  <form class="panel pay-card" method="post" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="boarding">
      <div>
        <span class="muted small">Passenger</span>
        <strong><?= h($b['passenger_name']) ?></strong>
      </div>
      <div class="boarding-route">
        <strong><?= h($b['origin']) ?></strong>
        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M2 14l8-2 4-8h2l-2 8 6-1 2-3h2l-1 5 1 5h-2l-2-3-6-1 2 8h-2l-4-8-8-2z" fill="currentColor"/></svg>
        <strong><?= h($b['destination']) ?></strong>
      </div>
      <div class="boarding-meta">
        <span><small>Flight</small><?= h($b['flight_no']) ?></span>
        <span><small>Seat</small><?= h($b['seat']) ?></span>
        <span><small>Departs</small><?= fdate($b['depart_at'], 'j M H:i') ?></span>
      </div>
    </div>
    <h1>Pay <?= money($b['amount']) ?></h1>
    <p class="muted small">This is a practice checkout for a university project. Use any made-up numbers, nothing is charged or saved.</p>
    <?php if ($errors): ?><div class="form-error" role="alert"><?= implode('<br>', array_map('h', $errors)) ?></div><?php endif; ?>
    <label>Card number<input name="card" inputmode="numeric" placeholder="4242 4242 4242 4242" maxlength="23" data-card required></label>
    <div class="row-2">
      <label>Expiry<input name="expiry" placeholder="MM/YY" maxlength="5" data-expiry required></label>
      <label>CVC<input name="cvc" inputmode="numeric" placeholder="123" maxlength="4" required></label>
    </div>
    <button class="btn btn-gold btn-block">Pay <?= money($b['amount']) ?></button>
    <a class="btn btn-ghost btn-block" href="dashboard.php">Pay later</a>
  </form>
</section>
<?php require 'partials/footer.php'; ?>
