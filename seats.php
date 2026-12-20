<?php
require 'config.php';
$id = (int)($_GET['flight'] ?? $_POST['flight'] ?? 0);
$stmt = $db->prepare('SELECT * FROM flights WHERE id = ?');
$stmt->execute([$id]);
$flight = $stmt->fetch();
if (!$flight) { flash('That flight doesn’t exist.', 'bad'); header('Location: flights.php'); exit; }
$open = $flight['status'] === 'scheduled' && strtotime($flight['depart_at']) > time();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    check_csrf();
    $seat = strtoupper($_POST['seat'] ?? '');
    $name = trim($_POST['passenger'] ?? '');
    $valid = preg_match('/^([1-9]\d?)([A-F])$/', $seat, $m) && $m[1] >= 1 && $m[1] <= $flight['seat_rows'];
    if (!$open) $error = 'This flight is no longer taking bookings.';
    elseif (!$valid) $error = 'Pick a seat on the map first.';
    elseif (strlen($name) < 2) $error = 'Enter the passenger’s full name as it appears on their ID.';
    else {
        try {
            $db->prepare('INSERT INTO bookings (user_id, flight_id, seat, passenger_name, amount) VALUES (?, ?, ?, ?, ?)')
               ->execute([user()['id'], $id, $seat, $name, seat_price($flight, $seat)]);
            header('Location: pay.php?id=' . $db->lastInsertId());
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
            $error = "Seat $seat was just taken by someone else. Pick another one.";
        }
    }
}

$stmt = $db->prepare("SELECT seat FROM bookings WHERE flight_id = ? AND status <> 'cancelled'");
$stmt->execute([$id]);
$taken = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
$total = $flight['seat_rows'] * 6;

$title = 'Choose a seat · ' . $flight['flight_no'];
require 'partials/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <a class="back" href="flights.php">Back to flights</a>
    <h1><?= h($flight['origin']) ?> to <?= h($flight['destination']) ?></h1>
    <p class="muted"><?= h($flight['flight_no']) ?> · <?= fdate($flight['depart_at'], 'l j F, H:i') ?> · <?= duration($flight['depart_at'], $flight['arrive_at']) ?></p>
  </div>
</section>

<form class="wrap seat-layout" method="post" data-seat-form>
  <?= csrf_field() ?>
  <input type="hidden" name="flight" value="<?= $id ?>">

  <div class="plane-wrap">
    <div class="legend" aria-hidden="true">
      <span><i class="lg lg-free"></i>Free</span>
      <span><i class="lg lg-biz"></i>Business</span>
      <span><i class="lg lg-taken"></i>Taken</span>
      <span><i class="lg lg-pick"></i>Your pick</span>
    </div>
    <fieldset class="fuselage" <?= $open ? '' : 'disabled' ?>>
      <legend class="sr-only">Seat map, <?= $total - count($taken) ?> of <?= $total ?> seats free</legend>
      <div class="nose" aria-hidden="true"><img src="assets/logo.svg" alt="" width="70"></div>
      <div class="cabin-labels" aria-hidden="true"><?php foreach (SEAT_LETTERS as $i => $l): ?><?= $i === 3 ? '<span></span>' : '' ?><span><?= $l ?></span><?php endforeach; ?></div>
      <?php for ($r = 1; $r <= $flight['seat_rows']; $r++): $biz = $r <= BUSINESS_ROWS; ?>
        <?php if ($r === BUSINESS_ROWS + 1): ?><div class="cabin-divider" aria-hidden="true">Economy</div><?php endif; ?>
        <div class="seat-row<?= $biz ? ' biz' : '' ?>">
          <?php foreach (SEAT_LETTERS as $i => $l): $s = $r . $l; $isTaken = isset($taken[$s]); ?>
            <?php if ($i === 3): ?><span class="row-no" aria-hidden="true"><?= $r ?></span><?php endif; ?>
            <label class="seat" title="Seat <?= $s ?><?= $isTaken ? ' (taken)' : ' · ' . money(seat_price($flight, $s)) ?>">
              <input type="radio" name="seat" value="<?= $s ?>" data-price="<?= seat_price($flight, $s) ?>" <?= $isTaken ? 'disabled' : '' ?> <?= ($_POST['seat'] ?? '') === $s && !$isTaken ? 'checked' : '' ?>>
              <span aria-label="Seat <?= $s ?><?= $biz ? ', business' : '' ?><?= $isTaken ? ', taken' : '' ?>"><?= $l ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endfor; ?>
      <div class="tail" aria-hidden="true"></div>
    </fieldset>
  </div>

  <aside class="panel summary">
    <h2>Your booking</h2>
    <?php if (!$open): ?>
      <p class="form-error">This flight isn’t taking bookings any more.</p>
    <?php endif; ?>
    <?php if ($error): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>
    <dl class="sum-list">
      <div><dt>Flight</dt><dd><?= h($flight['flight_no']) ?></dd></div>
      <div><dt>Departs</dt><dd><?= fdate($flight['depart_at']) ?></dd></div>
      <div><dt>Seat</dt><dd data-seat-out>Not chosen</dd></div>
      <div><dt>Class</dt><dd data-class-out>–</dd></div>
    </dl>
    <label>Passenger name<input name="passenger" required autocomplete="name" value="<?= h($_POST['passenger'] ?? (user()['name'] ?? '')) ?>"></label>
    <div class="sum-total"><span>Total</span><strong data-total-out><?= money(0) ?></strong></div>
    <?php if (user()): ?>
      <button class="btn btn-gold btn-block" <?= $open ? '' : 'disabled' ?> data-book-btn>Continue to payment</button>
    <?php else: ?>
      <a class="btn btn-gold btn-block" href="login.php?next=<?= urlencode($_SERVER['REQUEST_URI']) ?>">Log in to book</a>
    <?php endif; ?>
    <p class="muted small">You can pay now or later from My trips. Cancel any time before departure.</p>
  </aside>
</form>
<?php require 'partials/footer.php'; ?>
