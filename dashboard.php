<?php
require 'config.php';
require_login();
$uid = user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel'])) {
    check_csrf();
    // only your own, not-yet-flown, not-already-cancelled booking
    $stmt = $db->prepare("UPDATE bookings b JOIN flights f ON f.id = b.flight_id
                          SET b.status = 'cancelled'
                          WHERE b.id = ? AND b.user_id = ? AND b.status <> 'cancelled' AND f.depart_at > NOW()");
    $stmt->execute([(int)$_POST['cancel'], $uid]);
    flash($stmt->rowCount() ? 'Booking cancelled. If it was paid, the refund goes back to your card.' : 'That booking can’t be cancelled.', $stmt->rowCount() ? 'ok' : 'bad');
    header('Location: dashboard.php');
    exit;
}

$stmt = $db->prepare('SELECT b.*, f.flight_no, f.origin, f.destination, f.depart_at, f.arrive_at, f.status AS flight_status
                      FROM bookings b JOIN flights f ON f.id = b.flight_id
                      WHERE b.user_id = ? ORDER BY f.depart_at');
$stmt->execute([$uid]);
$upcoming = $past = $cancelled = [];
foreach ($stmt->fetchAll() as $b) {
    if ($b['status'] === 'cancelled') $cancelled[] = $b;
    elseif (strtotime($b['depart_at']) > time()) $upcoming[] = $b;
    else $past[] = $b;
}
$past = array_reverse($past);
$spent = array_sum(array_map(fn($b) => $b['status'] === 'paid' ? $b['amount'] : 0, array_merge($upcoming, $past)));
$due = array_sum(array_map(fn($b) => $b['status'] === 'pending' ? $b['amount'] : 0, $upcoming));

$title = 'My trips';
$bodyClass = 'app';
require 'partials/header.php';

function trip_card($b, $actions) { ?>
  <li class="trip">
    <div class="trip-date">
      <span><?= fdate($b['depart_at'], 'M') ?></span>
      <strong><?= fdate($b['depart_at'], 'j') ?></strong>
    </div>
    <div class="trip-body">
      <strong><?= h($b['origin']) ?> to <?= h($b['destination']) ?></strong>
      <span class="muted small"><?= h($b['flight_no']) ?> · <?= fdate($b['depart_at'], 'D H:i') ?> · Seat <?= h($b['seat']) ?> · <?= h($b['passenger_name']) ?></span>
    </div>
    <div class="trip-side">
      <span class="badge badge-<?= $b['status'] === 'paid' ? 'ok' : ($b['status'] === 'pending' ? 'warn' : 'bad') ?>"><?= $b['status'] === 'pending' ? 'Unpaid' : ucfirst($b['status']) ?></span>
      <span class="tnum"><?= money($b['amount']) ?></span>
    </div>
    <?php if ($actions): ?>
      <div class="trip-actions">
        <?php if ($b['flight_status'] === 'cancelled'): ?>
          <span class="small st-bad">MAOA cancelled this flight</span>
        <?php elseif ($b['status'] === 'pending'): ?>
          <a class="btn btn-gold btn-sm" href="pay.php?id=<?= $b['id'] ?>">Pay now</a>
        <?php endif; ?>
        <form method="post" data-confirm="Cancel seat <?= h($b['seat']) ?> on <?= h($b['flight_no']) ?>? This can’t be undone.">
          <?= csrf_field() ?>
          <button class="btn btn-ghost btn-sm" name="cancel" value="<?= $b['id'] ?>">Cancel</button>
        </form>
      </div>
    <?php endif; ?>
  </li>
<?php }
?>
<section class="page-head">
  <div class="wrap">
    <h1>My trips</h1>
    <p class="muted">Everything you’ve booked with MAOA, <?= h(user()['name']) ?>.</p>
  </div>
</section>

<div class="wrap dash">
  <dl class="stats">
    <div><dt>Upcoming</dt><dd><?= count($upcoming) ?></dd></div>
    <div><dt>Flown</dt><dd><?= count($past) ?></dd></div>
    <div><dt>To pay</dt><dd class="<?= $due ? 'st-warn' : '' ?>"><?= money($due) ?></dd></div>
    <div><dt>Paid so far</dt><dd><?= money($spent) ?></dd></div>
  </dl>

  <div class="tabs" role="tablist" aria-label="Trips">
    <button role="tab" aria-selected="true" aria-controls="tab-up" id="t-up">Upcoming <span><?= count($upcoming) ?></span></button>
    <button role="tab" aria-selected="false" aria-controls="tab-past" id="t-past" tabindex="-1">Past trips <span><?= count($past) ?></span></button>
    <button role="tab" aria-selected="false" aria-controls="tab-cx" id="t-cx" tabindex="-1">Cancelled <span><?= count($cancelled) ?></span></button>
  </div>

  <div role="tabpanel" id="tab-up" aria-labelledby="t-up">
    <?php if ($upcoming): ?>
      <ul class="trip-list"><?php foreach ($upcoming as $b) trip_card($b, true); ?></ul>
    <?php else: ?>
      <div class="empty"><h2>No trips coming up</h2><p>When you book a seat it shows up here.</p><a class="btn btn-gold" href="flights.php">Find a flight</a></div>
    <?php endif; ?>
  </div>
  <div role="tabpanel" id="tab-past" aria-labelledby="t-past" hidden>
    <?php if ($past): ?>
      <ul class="trip-list"><?php foreach ($past as $b) trip_card($b, false); ?></ul>
    <?php else: ?>
      <div class="empty"><h2>No past trips yet</h2><p>Flights you’ve taken will be listed here.</p></div>
    <?php endif; ?>
  </div>
  <div role="tabpanel" id="tab-cx" aria-labelledby="t-cx" hidden>
    <?php if ($cancelled): ?>
      <ul class="trip-list"><?php foreach ($cancelled as $b) trip_card($b, false); ?></ul>
    <?php else: ?>
      <div class="empty"><h2>Nothing cancelled</h2><p>Good news.</p></div>
    <?php endif; ?>
  </div>
</div>
<?php require 'partials/footer.php'; ?>
