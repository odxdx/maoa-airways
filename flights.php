<?php
require 'config.php';
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$date = $_GET['date'] ?? '';

$sql = "SELECT f.*, f.seat_rows * 6 - COUNT(b.id) AS seats_left
        FROM flights f
        LEFT JOIN bookings b ON b.flight_id = f.id AND b.status <> 'cancelled'
        WHERE f.depart_at > NOW()";
$args = [];
if ($from !== '') { $sql .= ' AND f.origin LIKE ?'; $args[] = "%$from%"; }
if ($to !== '') { $sql .= ' AND f.destination LIKE ?'; $args[] = "%$to%"; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { $sql .= ' AND DATE(f.depart_at) = ?'; $args[] = $date; }
$sql .= ' GROUP BY f.id ORDER BY f.depart_at';
$stmt = $db->prepare($sql);
$stmt->execute($args);
$flights = $stmt->fetchAll();

$cities = $db->query("SELECT origin AS c FROM flights UNION SELECT destination FROM flights ORDER BY c")->fetchAll(PDO::FETCH_COLUMN);
$title = 'Flights';
require 'partials/header.php';
?>
<section class="page-head">
  <div class="wrap">
    <h1>Flights</h1>
    <form class="search search-inline" method="get" role="search" aria-label="Filter flights">
      <label class="field"><span>From</span><input name="from" list="cities" value="<?= h($from) ?>" placeholder="Any city"></label>
      <label class="field"><span>To</span><input name="to" list="cities" value="<?= h($to) ?>" placeholder="Any city"></label>
      <label class="field"><span>Date</span><input type="date" name="date" value="<?= h($date) ?>" min="<?= date('Y-m-d') ?>"></label>
      <button class="btn btn-gold">Search</button>
      <datalist id="cities"><?php foreach ($cities as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist>
    </form>
  </div>
</section>

<section class="wrap list-section">
  <?php if (!$flights): ?>
    <div class="empty">
      <h2>No flights match that search</h2>
      <p>Try another date, or leave a field empty to see more.</p>
      <a class="btn btn-ghost" href="flights.php">Show all flights</a>
    </div>
  <?php else: ?>
    <p class="muted"><?= count($flights) ?> flight<?= count($flights) > 1 ? 's' : '' ?> found</p>
    <ul class="flight-list">
      <?php foreach ($flights as $i => $f): $left = (int)$f['seats_left']; ?>
        <li class="ticket reveal" style="--i:<?= $i ?>">
          <div class="ticket-main">
            <div class="t-time">
              <strong><?= fdate($f['depart_at'], 'H:i') ?></strong>
              <span><?= h($f['origin']) ?></span>
            </div>
            <div class="t-path">
              <span><?= duration($f['depart_at'], $f['arrive_at']) ?></span>
              <svg viewBox="0 0 200 20" preserveAspectRatio="none" aria-hidden="true"><path d="M2 14 Q100 -6 198 14" fill="none" stroke="currentColor" stroke-dasharray="3 5" vector-effect="non-scaling-stroke"/></svg>
              <span><?= fdate($f['depart_at'], 'D j M') ?></span>
            </div>
            <div class="t-time t-right">
              <strong><?= fdate($f['arrive_at'], 'H:i') ?></strong>
              <span><?= h($f['destination']) ?></span>
            </div>
          </div>
          <div class="ticket-stub">
            <span class="t-no"><?= h($f['flight_no']) ?></span>
            <span class="t-price"><?= money($f['price']) ?></span>
            <?php if ($f['status'] === 'cancelled'): ?>
              <span class="badge badge-bad">Cancelled</span>
            <?php elseif (!$left): ?>
              <span class="badge badge-bad">Full</span>
            <?php else: ?>
              <span class="small <?= $left < 20 ? 'st-warn' : 'muted' ?>"><?= $left ?> seats left</span>
              <a class="btn btn-gold btn-sm" href="seats.php?flight=<?= $f['id'] ?>">Choose seat</a>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php require 'partials/footer.php'; ?>
