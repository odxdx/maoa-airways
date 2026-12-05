<?php
require 'config.php';

$next = $db->query("
  SELECT f.*, f.seat_rows * 6 - COUNT(b.id) AS seats_left
  FROM flights f
  LEFT JOIN bookings b ON b.flight_id = f.id AND b.status <> 'cancelled'
  WHERE f.depart_at > NOW()
  GROUP BY f.id ORDER BY f.depart_at LIMIT 6")->fetchAll();

$cities = $db->query("SELECT origin AS c FROM flights UNION SELECT destination FROM flights ORDER BY c")->fetchAll(PDO::FETCH_COLUMN);

$places = $db->query("
  SELECT destination, MIN(price) AS from_price FROM flights
  WHERE depart_at > NOW() AND status = 'scheduled'
  GROUP BY destination ORDER BY from_price LIMIT 6")->fetchAll();

$blurbs = [
  'Luxor' => 'Karnak at sunrise, the west bank by bike.',
  'Aswan' => 'Felucca sails, Nubian villages, slow evenings.',
  'Sharm El Sheikh' => 'Reef dives a short ride from the runway.',
  'Hurghada' => 'Wind, sun and a long Red Sea coast.',
  'Cairo' => 'Where every MAOA trip begins.',
  'Dubai' => 'A red-eye there, a long weekend back.',
  'Istanbul' => 'Two continents and a Bosphorus ferry.',
  'London' => 'Our longest route, with a hot meal on board.',
];

mt_srand(7); // same star field on every load
$title = 'Fly the Nile';
$bodyClass = 'home';
require 'partials/header.php';
?>
<section class="hero">
  <svg class="hero-scene" viewBox="0 0 1440 680" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
    <defs>
      <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#081430"/>
        <stop offset=".42" stop-color="#16285C"/>
        <stop offset=".7" stop-color="#5E3355"/>
        <stop offset=".86" stop-color="#C46A43"/>
        <stop offset="1" stop-color="#F2BE6E"/>
      </linearGradient>
      <radialGradient id="sun" cx=".5" cy=".5" r=".5">
        <stop offset="0" stop-color="#FFE7A8"/>
        <stop offset=".55" stop-color="#F6B85E"/>
        <stop offset="1" stop-color="#F6B85E" stop-opacity="0"/>
      </radialGradient>
      <linearGradient id="ground" x1="0" y1="0" x2="0" y2="1">
        <stop offset="0" stop-color="#2B1A2C"/>
        <stop offset="1" stop-color="#140D1A"/>
      </linearGradient>
      <linearGradient id="trail" x1="0" y1="0" x2="1" y2="0">
        <stop offset="0" stop-color="#F3D88F" stop-opacity="0"/>
        <stop offset=".6" stop-color="#F3D88F" stop-opacity=".55"/>
        <stop offset="1" stop-color="#FFF4D6" stop-opacity=".9"/>
      </linearGradient>
    </defs>
    <rect width="1440" height="680" fill="url(#sky)"/>
    <g class="stars" fill="#FFF4D6">
      <?php for ($i = 0; $i < 70; $i++): ?>
        <circle cx="<?= mt_rand(0, 1440) ?>" cy="<?= mt_rand(0, 300) ?>" r="<?= mt_rand(4, 14) / 10 ?>" opacity="<?= mt_rand(30, 90) / 100 ?>" <?= $i % 5 === 0 ? 'class="twinkle" style="animation-delay:' . mt_rand(0, 40) / 10 . 's"' : '' ?>/>
      <?php endfor; ?>
    </g>
    <circle cx="1030" cy="545" r="150" fill="url(#sun)" opacity=".85"/>
    <circle cx="1030" cy="560" r="58" fill="#FFE2A0"/>
    <path d="M0 560 C220 520 380 548 560 530 C760 510 940 540 1140 520 C1280 506 1380 520 1440 516 V680 H0Z" fill="#3A2440" opacity=".7"/>
    <!-- Giza: Menkaure, Khufu, Khafre -->
    <path d="M500 590 L585 470 L670 590Z" fill="#2A1A2E"/><path d="M585 470 L670 590 L620 590Z" fill="#3D2738"/>
    <path d="M720 590 L940 300 L1160 590Z" fill="#26172A"/><path d="M940 300 L1160 590 L1010 590Z" fill="#3A2435"/>
    <path d="M1090 590 L1250 360 L1410 590Z" fill="#2C1B2F"/><path d="M1250 360 L1410 590 L1300 590Z" fill="#40293A"/>
    <path d="M940 300 L948 311 L932 311Z" fill="#F3D88F" opacity=".8"/>
    <!-- palms -->
    <g fill="#140D1A">
      <path d="M150 600 C158 540 160 500 152 450 L158 450 C168 500 168 540 162 600Z"/>
      <path d="M155 452 C120 430 92 440 70 458 C100 446 128 446 155 456Z M155 452 C190 426 222 434 244 452 C212 442 184 444 157 456Z M155 452 C140 420 116 404 92 402 C118 412 138 428 153 455Z M155 452 C172 418 196 404 222 404 C196 414 176 430 157 455Z M155 452 C150 426 156 404 168 390 C162 410 160 430 158 454Z"/>
      <path d="M250 600 C256 560 258 530 252 496 L257 496 C264 530 264 560 259 600Z"/>
      <path d="M254 498 C228 482 206 488 190 502 C214 492 234 492 254 502Z M254 498 C280 480 304 486 320 500 C296 492 276 492 256 502Z M254 498 C244 474 226 462 208 460 C228 468 242 480 252 500Z M254 498 C266 474 284 464 304 464 C284 472 270 484 256 500Z"/>
    </g>
    <path d="M0 588 C300 580 600 600 900 588 C1100 580 1300 592 1440 586 V680 H0Z" fill="url(#ground)"/>
    <path class="nile" d="M0 640 C260 610 420 660 700 632 C960 606 1180 650 1440 624" fill="none" stroke="#F2BE6E" stroke-width="3" opacity=".45"/>
    <!-- the flight -->
    <path id="route" d="M-120 430 C220 300 640 170 1000 150 C1200 140 1380 170 1580 120" fill="none"/>
    <path class="contrail" d="M-120 430 C220 300 640 170 1000 150 C1200 140 1380 170 1580 120" pathLength="1" fill="none" stroke="url(#trail)" stroke-width="2" stroke-linecap="round" stroke-dasharray="1 1" stroke-dashoffset="1">
      <animate attributeName="stroke-dashoffset" values="1;0;0" keyTimes="0;.85;1" dur="16s" repeatCount="indefinite"/>
      <animate attributeName="opacity" values="1;1;0" keyTimes="0;.85;1" dur="16s" repeatCount="indefinite"/>
    </path>
    <g class="plane">
      <path d="M-26 0 L-18 -2.5 L6 -2.5 L16 -1.2 C20 -0.5 20 0.8 16 1.4 L6 2.6 L-18 2.6 Z M-2 -2 L-12 -14 L-7 -14 L8 -2Z M-2 2 L-12 14 L-7 14 L8 2Z M-24 -1 L-28 -8 L-24 -8 L-18 -1.5Z" fill="#FFF4D6"/>
      <animateMotion dur="16s" repeatCount="indefinite" rotate="auto" keyPoints="0;1;1" keyTimes="0;.85;1" calcMode="linear">
        <mpath href="#route"/>
      </animateMotion>
    </g>
  </svg>

  <div class="wrap hero-content">
    <h1>Fly the Nile,<br>then the world.</h1>
    <p class="lede">Daily flights from Cairo to Luxor, Aswan and the Red Sea, plus a few cities further out. Choose the exact seat you want and pay when you’re ready.</p>

    <form class="search" action="flights.php" method="get" role="search" aria-label="Find a flight">
      <label class="field">
        <span>From</span>
        <input name="from" list="cities" placeholder="Cairo" autocomplete="off">
      </label>
      <button type="button" class="swap" aria-label="Swap from and to" data-swap>
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M7 7h12l-3-3M17 17H5l3 3" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </button>
      <label class="field">
        <span>To</span>
        <input name="to" list="cities" placeholder="Luxor" autocomplete="off">
      </label>
      <label class="field">
        <span>Date</span>
        <input type="date" name="date" min="<?= date('Y-m-d') ?>">
      </label>
      <button class="btn btn-gold">Find flights</button>
      <datalist id="cities"><?php foreach ($cities as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist>
    </form>
  </div>
</section>

<section class="board-section">
  <div class="wrap">
    <div class="section-head">
      <h2>Next departures</h2>
      <a href="flights.php" class="link-arrow">All flights</a>
    </div>
    <div class="board" role="table" aria-label="Upcoming departures">
      <div class="board-row board-head" role="row">
        <span role="columnheader">Time</span><span role="columnheader">Flight</span><span role="columnheader">Route</span><span role="columnheader">Seats</span><span role="columnheader"></span>
      </div>
      <?php foreach ($next as $f): $left = (int)$f['seats_left']; ?>
        <a class="board-row" role="row" href="seats.php?flight=<?= $f['id'] ?>">
          <span role="cell" class="flap" data-flap="<?= fdate($f['depart_at'], 'D H:i') ?>"><?= fdate($f['depart_at'], 'D H:i') ?></span>
          <span role="cell" class="flap" data-flap="<?= h($f['flight_no']) ?>"><?= h($f['flight_no']) ?></span>
          <span role="cell" class="route"><?= h($f['origin']) ?> <i aria-hidden="true">→</i> <?= h($f['destination']) ?></span>
          <span role="cell" class="<?= $f['status'] === 'cancelled' ? 'st-bad' : ($left < 20 ? 'st-warn' : 'st-ok') ?>">
            <?= $f['status'] === 'cancelled' ? 'Cancelled' : ($left ? $left . ' left' : 'Full') ?>
          </span>
          <span role="cell" class="board-go">Choose seat</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="places">
  <div class="wrap places-grid">
    <div class="places-intro">
      <h2>Where we fly</h2>
      <p>Short hops along the Nile, the Red Sea a little over an hour away, and a handful of cities abroad. Prices are one way in economy.</p>
    </div>
    <ul class="place-list">
      <?php foreach ($places as $p): ?>
        <li>
          <a href="flights.php?to=<?= urlencode($p['destination']) ?>">
            <span class="place-name"><?= h($p['destination']) ?></span>
            <span class="place-blurb"><?= h($blurbs[$p['destination']] ?? '') ?></span>
            <span class="place-price">from <?= money($p['from_price']) ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="steps">
  <div class="wrap">
    <h2>Booking takes three steps</h2>
    <ol class="step-line">
      <li><strong>Pick a flight</strong><span>Search by city and date, or take one from the board.</span></li>
      <li><strong>Choose your seat</strong><span>See the whole cabin. Rows 1 to 3 are business class.</span></li>
      <li><strong>Pay or hold</strong><span>Pay now, or keep it pending and pay later from My trips.</span></li>
    </ol>
    <div class="steps-cta">
      <div>
        <span class="steps-cta-kicker">Your next journey starts here</span>
        <h3>Ready for takeoff?</h3>
        <p>Find the flight that fits your plans.</p>
      </div>
      <a class="btn btn-gold steps-cta-link" href="flights.php">
        Explore flights
        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </a>
    </div>
  </div>
</section>
<?php require 'partials/footer.php'; ?>
