<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'Rooms'; $currentPage = 'rooms'; $bodyClass = 'inner-page';
$bannerSub = 'Find the perfect room for your stay';
$bannerImage = 'https://images.unsplash.com/photo-1618773928121-c32242e63f39?auto=format&fit=crop&w=1600&q=80';

require_once ROOT_PATH . '/models/rooms.php';
$rooms     = public_rooms();
$roomTypes = room_types();
$prices    = $rooms ? array_column($rooms, 'price') : [100];
$minPrice  = (int)(floor(min($prices) / 10) * 10);
$maxPrice  = (int)(ceil(max($prices) / 10) * 10);
$selType   = $_GET['room_type'] ?? '';
$selGuests = max(1, (int)($_GET['guests'] ?? 1));

require_once FRONTEND_PATH . '/includes/public/header.php';
require_once FRONTEND_PATH . '/includes/public/page-banner.php';
?>
<section class="pb-5">
  <div class="container">
    <form class="filter-bar mb-5" onsubmit="return false">
      <div class="row g-3 align-items-end">
        <div class="col-md-6 col-lg-3"><label class="form-label" for="fSearch">Search</label>
          <input type="search" id="fSearch" class="form-control" placeholder="Room name..."></div>
        <div class="col-6 col-lg-2"><label class="form-label" for="fType">Type</label>
          <select id="fType" class="form-select"><option value="">All types</option>
            <?php foreach ($roomTypes as $t): ?><option <?= $t === $selType ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
          </select></div>
        <div class="col-6 col-lg-2"><label class="form-label" for="fGuests">Guests</label>
          <select id="fGuests" class="form-select"><?php for ($i = 1; $i <= 6; $i++): ?><option value="<?= $i ?>" <?= $i === $selGuests ? 'selected' : '' ?>><?= $i ?>+</option><?php endfor; ?></select></div>
        <div class="col-md-6 col-lg-3"><label class="form-label" for="fPrice">Max price: <strong id="fPriceLabel"></strong></label>
          <input type="range" id="fPrice" class="form-range" min="<?= $minPrice ?>" max="<?= $maxPrice ?>" step="10" value="<?= $maxPrice ?>"></div>
        <div class="col-md-6 col-lg-2"><label class="form-label" for="fSort">Sort</label>
          <select id="fSort" class="form-select"><option value="">Default</option><option value="low">Price: low to high</option><option value="high">Price: high to low</option></select></div>
        <div class="col-12 d-flex justify-content-between align-items-center">
          <div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="fAvailable"><label class="form-check-label small" for="fAvailable">Available rooms only</label></div>
          <span class="small text-muted"><strong id="roomCount"><?= count($rooms) ?></strong> rooms found</span>
        </div>
      </div>
    </form>

    <div class="row g-4" id="roomsGrid">
      <?php foreach ($rooms as $room): ?>
        <div class="col-md-6 col-lg-4 room-item" data-name="<?= e($room['name']) ?>" data-type="<?= e($room['room_type']) ?>"
             data-capacity="<?= (int)$room['capacity'] ?>" data-price="<?= (float)$room['price'] ?>" data-status="<?= e($room['status']) ?>">
          <?php include FRONTEND_PATH . '/includes/public/room-card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div id="noRooms" class="text-center py-5 d-none">
      <i class="bi bi-search display-4 text-gold"></i>
      <h4 class="mt-3">No rooms match your filters</h4>
      <p class="text-muted">Try a different type, price or guest count.</p>
    </div>
  </div>
</section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
