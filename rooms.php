<?php
require 'config/db.php';
require 'includes/functions.php';
$checkin=$_GET['checkin']??'';$checkout=$_GET['checkout']??'';$checking=false;$dateError='';
if($checkin&&$checkout){if(strtotime($checkout)<=strtotime($checkin)){$dateError='Check-out date must be after the check-in date.';}elseif(strtotime($checkin)<strtotime(date('Y-m-d'))){$dateError='Check-in date cannot be in the past.';}else{$checking=true;}}
$roomTypes=$pdo->query(
    "SELECT rt.*,
            COALESCE((SELECT MIN(r.room_price) FROM rooms r WHERE r.room_type_id = rt.room_type_id AND r.room_status != 'Maintenance'), rt.room_price) AS display_price
     FROM room_types rt
     ORDER BY display_price ASC"
)->fetchAll();
$pageTitle='Rooms — Casa Terra';require 'includes/public_header.php';
?>
<section class="page-hero">
  <div class="container"><div class="section-title"><span class="eyebrow">Our Rooms</span><h2>Find your room</h2><p>Choose your dates, see what is available, and book directly.</p></div></div>
</section>
<section style="padding-top:26px;">
  <div class="container">
    <form method="get" class="card availability-card">
      <div class="form-row">
        <div class="form-group"><label>Check-in</label><input type="date" name="checkin" value="<?= h($checkin) ?>" min="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label>Check-out</label><input type="date" name="checkout" value="<?= h($checkout) ?>" min="<?= date('Y-m-d') ?>" required></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Check Availability</button>
      <?php if($dateError):?><div class="alert alert-error" style="margin-top:16px;margin-bottom:0;"><?=h($dateError)?></div><?php endif;?>
    </form>
    <div class="room-grid">
      <?php foreach($roomTypes as $rt):$avail=$checking?countAvailableRooms($pdo,$rt['room_type_id'],$checkin,$checkout):null;?>
      <article class="room-card">
        <div class="thumb"><?=roomIllustration($rt['room_type_name'])?></div>
        <div class="body"><h3><?=h($rt['room_type_name'])?></h3><div class="meta">Sleeps up to <?=(int)$rt['max_occupancy']?> guests</div>
          <div class="tags"><?php if($rt['breakfast_included']):?><span class="tag">Breakfast included</span><?php endif;?><?php if($rt['lunch_included']):?><span class="tag">Lunch included</span><?php endif;?></div>
          <div class="price"><div><small>From</small> <strong><?=money($rt['display_price'])?></strong> <small>/ night</small></div>
          <?php if($checking&&$avail>0):?><a href="book.php?room_type_id=<?=(int)$rt['room_type_id']?>&checkin=<?=h($checkin)?>&checkout=<?=h($checkout)?>" class="btn btn-primary btn-sm">Book</a>
          <?php elseif($checking):?><span class="btn btn-outline btn-sm" style="opacity:.45;pointer-events:none;">Full</span>
          <?php else:?><a href="book.php?room_type_id=<?=(int)$rt['room_type_id']?>" class="btn btn-outline btn-sm">Book</a><?php endif;?></div>
          <?php if($checking):?><div class="availability-note <?=$avail>0?'':'none'?>"><?=$avail>0?"$avail room(s) available":'No rooms available for these dates'?></div><?php endif;?>
        </div>
      </article>
      <?php endforeach;?>
    </div>
  </div>
</section>
<?php require 'includes/public_footer.php'; ?>
