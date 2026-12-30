<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'Room Details'; $currentPage = 'rooms'; $bodyClass = 'inner-page';

require_once ROOT_PATH . '/models/rooms.php';
$rooms = public_rooms();
$id = (int)($_GET['id'] ?? 0);
$room = null;
foreach ($rooms as $r) { if ($r['id'] === $id) { $room = $r; break; } }

require_once FRONTEND_PATH . '/includes/public/header.php';
if (!$room):
  $bannerTitle = 'Room not found'; require_once FRONTEND_PATH . '/includes/public/page-banner.php'; ?>
  <section class="section-padding text-center"><div class="container">
    <p class="lead text-muted">Sorry, we could not find that room.</p>
    <a href="<?= PUBLIC_URL ?>/rooms.php" class="btn btn-gold">Back to Rooms</a>
  </div></section>
<?php else:
  $bannerTitle = $room['name']; $bannerSub = $room['room_type'] . ' - Room ' . $room['room_number'];
  require_once FRONTEND_PATH . '/includes/public/page-banner.php';
  $thumbs  = array_merge([$room['image']], array_column(array_slice(sample('gallery'), 0, 3), 'src'));
  $related = array_slice(array_filter($rooms, fn($r) => $r['id'] !== $room['id']), 0, 3);
?>
<section class="section-padding">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <div class="room-main-img"><img id="roomMainImg" src="<?= e($room['image']) ?>" alt="<?= e($room['name']) ?>" class="object-cover"></div>
        <div class="room-thumbs">
          <?php foreach ($thumbs as $i => $src): ?>
            <img src="<?= e($src) ?>" data-full="<?= e($src) ?>" alt="Photo <?= $i + 1 ?>" class="<?= $i === 0 ? 'active' : '' ?>">
          <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 gap-2">
          <h2 class="mb-0"><?= e($room['name']) ?></h2>
          <span class="status-badge <?= status_class($room['status']) ?>"><?= e($room['status']) ?></span>
        </div>
        <div class="spec-list">
          <div><i class="bi bi-door-open"></i> Room <?= e($room['room_number']) ?></div>
          <div><i class="bi bi-people"></i> <?= (int)$room['capacity'] ?> Guests</div>
          <div><i class="bi bi-aspect-ratio"></i> <?= (int)$room['size'] ?> m&sup2;</div>
          <div><i class="bi bi-moon-stars"></i> <?= e($room['bed']) ?></div>
        </div>
        <h4>About this room</h4>
        <p class="text-muted"><?= e($room['description']) ?> Enjoy premium linen, blackout curtains, a rain shower and complimentary toiletries, all designed to make you feel at home.</p>

        <h4 class="mt-4">Amenities</h4>
        <div class="row">
          <?php foreach ($room['amenities'] as $a): ?>
            <div class="col-6 col-md-4"><div class="amenity-item"><i class="bi bi-check-circle-fill"></i><?= e($a) ?></div></div>
          <?php endforeach; ?>
        </div>

        <h4 class="mt-4">Hotel policies</h4>
        <ul class="check-list">
          <li>Check-in from 14:00, check-out until 12:00</li>
          <li>Free cancellation up to 48 hours before arrival</li>
          <li>Children of all ages are welcome</li>
        </ul>
      </div>

      <div class="col-lg-4">
        <div class="side-card">
          <div class="price-tag mb-3"><?= money($room['price']) ?> <small>/ night</small></div>
          <form action="<?= PUBLIC_URL ?>/booking.php" method="get">
            <input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>">
            <div class="mb-3"><label class="form-label" for="checkIn">Check-in</label><input type="date" id="checkIn" name="check_in" class="form-control" required></div>
            <div class="mb-3"><label class="form-label" for="checkOut">Check-out</label><input type="date" id="checkOut" name="check_out" class="form-control" required></div>
            <div class="mb-4"><label class="form-label" for="guests">Guests</label>
              <select id="guests" name="guests" class="form-select"><?php for ($i = 1; $i <= $room['capacity']; $i++): ?><option value="<?= $i ?>"><?= $i ?> Guest<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select></div>
            <button class="btn btn-gold w-100" <?= $room['status'] !== 'Available' ? 'disabled' : '' ?>>
              <?= $room['status'] === 'Available' ? 'Book This Room' : 'Currently ' . e($room['status']) ?></button>
          </form>
          <hr>
          <p class="small text-muted mb-0"><i class="bi bi-telephone text-gold me-1"></i> Questions? Call +252 61 000 0000</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section-padding bg-cream">
  <div class="container">
    <div class="section-title"><span class="eyebrow">More choices</span><h2>You May Also Like</h2><div class="divider"></div></div>
    <div class="row g-4">
      <?php foreach ($related as $room): ?><div class="col-md-6 col-lg-4"><?php include FRONTEND_PATH . '/includes/public/room-card.php'; ?></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif;
require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
