<?php
require 'config/db.php';
require 'includes/functions.php';
$roomTypes = $pdo->query(
    "SELECT rt.*,
            COALESCE((SELECT MIN(r.room_price) FROM rooms r WHERE r.room_type_id = rt.room_type_id AND r.room_status != 'Maintenance'), rt.room_price) AS display_price
     FROM room_types rt
     ORDER BY display_price ASC"
)->fetchAll();
$pageTitle = 'Casa Terra — A Quiet Place to Stay';
require 'includes/public_header.php';
?>
<section class="hero">
  <div class="container">
    <div class="hero-shell">
      <div class="hero-copy">
        <span class="eyebrow">Welcome to Casa Terra</span>
        <h1>A better stay awaits you.</h1>
        <p>Comfortable rooms, honest prices and a simple booking experience. Everything you need for a calm stay, without the clutter.</p>
        <div><a href="rooms.php" class="btn btn-primary">Explore Rooms</a></div>
      </div>
      <div class="hero-art" aria-hidden="true"></div>
    </div>
    <div class="feature-strip">
      <div class="feature-item"><strong>Comfortable Rooms</strong><span>Designed for a relaxed stay</span></div>
      <div class="feature-item"><strong>Simple Booking</strong><span>Reserve directly in minutes</span></div>
      <div class="feature-item"><strong>Easy Check-in</strong><span>Your booking stays organised</span></div>
    </div>
  </div>
</section>
<section>
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Our Rooms</span>
      <h2>Choose your kind of quiet</h2>
      <p>From cosy standard rooms to spacious suites with breakfast and lunch included.</p>
    </div>
    <div class="room-grid">
      <?php foreach ($roomTypes as $rt): ?>
      <article class="room-card">
        <div class="thumb"><?= roomIllustration($rt['room_type_name']) ?></div>
        <div class="body">
          <h3><?= h($rt['room_type_name']) ?></h3>
          <div class="meta">Sleeps up to <?= (int)$rt['max_occupancy'] ?> guests</div>
          <div class="tags">
            <?php if ($rt['breakfast_included']): ?><span class="tag">Breakfast included</span><?php endif; ?>
            <?php if ($rt['lunch_included']): ?><span class="tag">Lunch included</span><?php endif; ?>
          </div>
          <div class="price">
            <div><small>From</small> <strong><?= money($rt['display_price']) ?></strong> <small>/ night</small></div>
            <a href="book.php?room_type_id=<?= (int)$rt['room_type_id'] ?>" class="btn btn-outline btn-sm">Book</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section>
  <div class="container">
    <div class="card" style="text-align:center; padding:44px 28px;">
      <span class="eyebrow">Ready when you are</span>
      <h2 style="font-size:34px; margin-bottom:10px;">Your room is a few clicks away.</h2>
      <p style="color:var(--muted); margin:0 0 24px;">Check availability and reserve directly with Casa Terra.</p>
      <a href="rooms.php" class="btn btn-primary">Check Availability</a>
    </div>
  </div>
</section>
<?php require 'includes/public_footer.php'; ?>
