<?php
require 'config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (isset($_POST['add'])) {
        $no = strtoupper(trim($_POST['flight_no'] ?? ''));
        $dep = $_POST['depart_at'] ?? '';
        $arr = $_POST['arrive_at'] ?? '';
        $ok = preg_match('/^[A-Z0-9]{3,8}$/', $no) && trim($_POST['origin'] ?? '') !== '' && trim($_POST['destination'] ?? '') !== ''
            && strtotime($dep) && strtotime($arr) > strtotime($dep) && (float)($_POST['price'] ?? 0) > 0
            && (int)($_POST['seat_rows'] ?? 0) >= 4 && (int)$_POST['seat_rows'] <= 40;
        if ($ok) {
            $db->prepare('INSERT INTO flights (flight_no, origin, destination, depart_at, arrive_at, price, seat_rows) VALUES (?, ?, ?, ?, ?, ?, ?)')
               ->execute([$no, trim($_POST['origin']), trim($_POST['destination']), $dep, $arr, (float)$_POST['price'], (int)$_POST['seat_rows']]);
            flash("Flight $no added.");
        } else {
            flash('Flight not added. Check the number (3-8 letters or digits), that arrival is after departure, the price, and rows between 4 and 40.', 'bad');
        }
    } elseif (isset($_POST['toggle'])) {
        $db->prepare("UPDATE flights SET status = IF(status = 'scheduled', 'cancelled', 'scheduled') WHERE id = ?")->execute([(int)$_POST['toggle']]);
        flash('Flight status updated.');
    }
    header('Location: admin.php' . (isset($_POST['back']) ? '?flight=' . (int)$_POST['back'] : ''));
    exit;
}

$show = $_GET['show'] ?? 'upcoming';
$where = $show === 'past' ? 'f.depart_at <= NOW()' : ($show === 'all' ? '1' : 'f.depart_at > NOW()');
$flights = $db->query("
  SELECT f.*,
         SUM(b.status = 'paid') AS paid,
         SUM(b.status = 'pending') AS pending,
         COALESCE(SUM(CASE WHEN b.status = 'paid' THEN b.amount END), 0) AS revenue
  FROM flights f
  LEFT JOIN bookings b ON b.flight_id = f.id AND b.status <> 'cancelled'
  WHERE $where
  GROUP BY f.id ORDER BY f.depart_at " . ($show === 'past' ? 'DESC' : ''))->fetchAll();

$totals = $db->query("
  SELECT (SELECT COUNT(*) FROM flights WHERE depart_at > NOW() AND status = 'scheduled') AS flights,
         (SELECT COUNT(*) FROM bookings WHERE status <> 'cancelled') AS passengers,
         (SELECT COALESCE(SUM(amount), 0) FROM bookings WHERE status = 'paid') AS revenue,
         (SELECT COUNT(*) FROM users WHERE role = 'user') AS customers")->fetch();

// passenger list for one flight
$detail = null;
if (isset($_GET['flight'])) {
    $stmt = $db->prepare('SELECT * FROM flights WHERE id = ?');
    $stmt->execute([(int)$_GET['flight']]);
    $detail = $stmt->fetch();
    if ($detail) {
        $stmt = $db->prepare('SELECT b.*, u.email FROM bookings b JOIN users u ON u.id = b.user_id WHERE b.flight_id = ? ORDER BY b.status = "cancelled", CAST(b.seat AS UNSIGNED), b.seat');
        $stmt->execute([$detail['id']]);
        $passengers = $stmt->fetchAll();
    }
}

$title = 'Admin';
$bodyClass = 'app';
require 'partials/header.php';
?>
<section class="page-head">
  <div class="wrap head-row">
    <div>
      <h1><?= $detail ? '<span class="fig">' . h($detail['flight_no']) . '</span> passengers' : 'Operations' ?></h1>
      <p class="muted"><?= $detail ? h($detail['origin']) . ' to ' . h($detail['destination']) . ' · ' . fdate($detail['depart_at'], 'l j F, H:i') : 'Every flight, its schedule and who’s on board.' ?></p>
    </div>
    <?php if ($detail): ?><a class="back" href="admin.php">All flights</a><?php endif; ?>
  </div>
</section>

<div class="wrap dash">
<?php if ($detail): ?>
  <?php $active = array_filter($passengers, fn($p) => $p['status'] !== 'cancelled'); $cap = $detail['seat_rows'] * 6; ?>
  <dl class="stats">
    <div><dt>On board</dt><dd><?= count($active) ?> / <?= $cap ?></dd></div>
    <div><dt>Paid</dt><dd><?= count(array_filter($active, fn($p) => $p['status'] === 'paid')) ?></dd></div>
    <div><dt>Revenue</dt><dd><?= money(array_sum(array_map(fn($p) => $p['status'] === 'paid' ? $p['amount'] : 0, $active))) ?></dd></div>
    <div><dt>Status</dt><dd class="<?= $detail['status'] === 'cancelled' ? 'st-bad' : 'st-ok' ?>"><?= ucfirst($detail['status']) ?></dd></div>
  </dl>
  <div class="table-wrap panel">
    <table>
      <thead><tr><th>Seat</th><th>Passenger</th><th>Booked by</th><th>Booked</th><th class="num">Amount</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($passengers as $p): ?>
          <tr class="<?= $p['status'] === 'cancelled' ? 'row-muted' : '' ?>">
            <td><strong><?= h($p['seat']) ?></strong></td>
            <td><?= h($p['passenger_name']) ?></td>
            <td><?= h($p['email']) ?></td>
            <td><?= fdate($p['created_at'], 'j M H:i') ?></td>
            <td class="num"><?= money($p['amount']) ?></td>
            <td><span class="badge badge-<?= $p['status'] === 'paid' ? 'ok' : ($p['status'] === 'pending' ? 'warn' : 'bad') ?>"><?= $p['status'] === 'pending' ? 'Unpaid' : ucfirst($p['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$passengers): ?><tr><td colspan="6" class="empty-cell">No one has booked this flight yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
<?php else: ?>
  <dl class="stats">
    <div><dt>Upcoming flights</dt><dd><?= $totals['flights'] ?></dd></div>
    <div><dt>Passengers booked</dt><dd><?= $totals['passengers'] ?></dd></div>
    <div><dt>Revenue collected</dt><dd><?= money($totals['revenue']) ?></dd></div>
    <div><dt>Customers</dt><dd><?= $totals['customers'] ?></dd></div>
  </dl>

  <div class="head-row">
    <nav class="seg" aria-label="Which flights">
      <?php foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'all' => 'All'] as $k => $label): ?>
        <a href="?show=<?= $k ?>" <?= $show === $k ? 'aria-current="page"' : '' ?>><?= $label ?></a>
      <?php endforeach; ?>
    </nav>
    <button class="btn btn-gold btn-sm" data-open="add-flight">Add flight</button>
  </div>

  <div class="table-wrap panel">
    <table>
      <thead><tr><th>Flight</th><th>Route</th><th>Departs</th><th>Arrives</th><th>Passengers</th><th class="num">Revenue</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($flights as $f): $cap = $f['seat_rows'] * 6; $n = (int)$f['paid'] + (int)$f['pending']; ?>
          <tr class="<?= $f['status'] === 'cancelled' ? 'row-muted' : '' ?>">
            <td><a href="?flight=<?= $f['id'] ?>"><strong><?= h($f['flight_no']) ?></strong></a></td>
            <td><?= h($f['origin']) ?> to <?= h($f['destination']) ?></td>
            <td class="tnum"><?= fdate($f['depart_at'], 'D j M H:i') ?></td>
            <td class="tnum"><?= fdate($f['arrive_at'], 'H:i') ?></td>
            <td>
              <div class="load" title="<?= (int)$f['paid'] ?> paid, <?= (int)$f['pending'] ?> unpaid">
                <span class="tnum"><?= $n ?> / <?= $cap ?></span>
                <span class="bar"><i style="width:<?= round($n / $cap * 100) ?>%"></i></span>
              </div>
            </td>
            <td class="num"><?= money($f['revenue']) ?></td>
            <td><span class="badge badge-<?= $f['status'] === 'cancelled' ? 'bad' : (strtotime($f['depart_at']) < time() ? 'muted' : 'ok') ?>"><?= $f['status'] === 'cancelled' ? 'Cancelled' : (strtotime($f['depart_at']) < time() ? 'Landed' : 'Scheduled') ?></span></td>
            <td class="actions">
              <a class="btn btn-ghost btn-sm" href="?flight=<?= $f['id'] ?>">Passengers</a>
              <?php if (strtotime($f['depart_at']) > time()): ?>
                <form method="post" data-confirm="<?= $f['status'] === 'scheduled' ? 'Cancel ' . h($f['flight_no']) . '? Passengers will see it as cancelled.' : 'Put ' . h($f['flight_no']) . ' back on the schedule?' ?>">
                  <?= csrf_field() ?>
                  <button class="btn btn-ghost btn-sm" name="toggle" value="<?= $f['id'] ?>"><?= $f['status'] === 'scheduled' ? 'Cancel' : 'Restore' ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$flights): ?><tr><td colspan="8" class="empty-cell">No flights here.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <dialog id="add-flight" class="panel dialog" aria-labelledby="add-title">
    <form method="post">
      <?= csrf_field() ?>
      <h2 id="add-title">Add a flight</h2>
      <div class="row-2">
        <label>Flight number<input name="flight_no" placeholder="MA123" required pattern="[A-Za-z0-9]{3,8}"></label>
        <label>Price (EGP)<input type="number" name="price" min="1" step="1" required></label>
      </div>
      <div class="row-2">
        <label>From<input name="origin" value="Cairo" required></label>
        <label>To<input name="destination" required></label>
      </div>
      <div class="row-2">
        <label>Departs<input type="datetime-local" name="depart_at" required></label>
        <label>Arrives<input type="datetime-local" name="arrive_at" required></label>
      </div>
      <label>Seat rows (6 seats each)<input type="number" name="seat_rows" value="20" min="4" max="40" required></label>
      <div class="dialog-actions">
        <button type="button" class="btn btn-ghost" data-close>Close</button>
        <button class="btn btn-gold" name="add" value="1">Add flight</button>
      </div>
    </form>
  </dialog>
<?php endif; ?>
</div>
<?php require 'partials/footer.php'; ?>
