<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'Booking'; $currentPage = ''; $bodyClass = 'inner-page';
$bannerTitle = 'Book Your Stay'; $bannerSub = 'Reserve in a few simple steps';
$bannerImage = 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1600&q=80';
require_once ROOT_PATH . '/models/rooms.php';
$rooms   = array_filter(public_rooms(), fn($r) => $r['status'] === 'Available');
$extraScripts = [asset('js/auth.js')];
$selRoom = (int)($_GET['room_id'] ?? 0);
$in      = e($_GET['check_in'] ?? '');
$out     = e($_GET['check_out'] ?? '');
$guests  = (int)($_GET['guests'] ?? 2);
require_once FRONTEND_PATH . '/includes/public/header.php';
require_once FRONTEND_PATH . '/includes/public/page-banner.php';
?>
<section class="section-padding">
  <div class="container">
    <form id="bookingForm" class="js-auth-form" data-endpoint="<?= API_URL ?>/public/booking.php" novalidate>
      <?= csrf_field() ?>
      <div class="row g-4">
        <div class="col-lg-8">
          <div class="form-card mb-4">
            <h4 class="mb-4"><i class="bi bi-person text-gold me-2"></i>Guest Information</h4>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label" for="bkName">Full name</label><input id="bkName" placeholder="e.g. Daud Abdi Farah" name="full_name" class="form-control" required><div class="invalid-feedback">Required.</div></div>
              <div class="col-md-6"><label class="form-label" for="bkEmail">Email</label><input type="email" id="bkEmail" placeholder="name@example.com" name="email" class="form-control" required><div class="invalid-feedback">Valid email required.</div></div>
              <div class="col-md-6"><label class="form-label" for="bkPhone">Phone</label><input type="tel" id="bkPhone" placeholder="e.g. +252 61 234 5678" name="phone" class="form-control" required><div class="invalid-feedback">Required.</div></div>
              <div class="col-md-6"><label class="form-label" for="bkSex">Sex</label><select id="bkSex" name="sex" class="form-select"><option>Male</option><option>Female</option></select></div>
              <div class="col-12"><label class="form-label" for="bkAddress">Address</label><input id="bkAddress" placeholder="Street, district, city" name="address" maxlength="255" class="form-control"></div>
            </div>
          </div>
          <div class="form-card">
            <h4 class="mb-4"><i class="bi bi-calendar-check text-gold me-2"></i>Stay Details</h4>
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label" for="bkRoom">Room</label>
                <select id="bkRoom" name="room_id" class="form-select" required><option value="">Choose a room...</option>
                  <?php foreach ($rooms as $r): ?><option value="<?= (int)$r['id'] ?>" data-price="<?= (float)$r['price'] ?>" data-name="<?= e($r['name']) ?>" <?= $selRoom === $r['id'] ? 'selected' : '' ?>><?= e($r['name']) ?> - <?= money($r['price']) ?>/night</option><?php endforeach; ?>
                </select><div class="invalid-feedback">Please choose a room.</div></div>
              <div class="col-md-6"><label class="form-label" for="bkGuests">Guests</label><select id="bkGuests" name="guests" class="form-select"><?php for ($i = 1; $i <= 6; $i++): ?><option <?= $i === $guests ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></div>
              <div class="col-md-6"><label class="form-label" for="bkIn">Check-in</label><input type="date" id="bkIn" name="check_in" class="form-control" value="<?= $in ?>" required><div class="invalid-feedback">Required.</div></div>
              <div class="col-md-6"><label class="form-label" for="bkOut">Check-out</label><input type="date" id="bkOut" name="check_out" class="form-control" value="<?= $out ?>" required><div class="invalid-feedback">Must be after check-in.</div></div>
              <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="bkTerms" name="terms" value="1" required><label class="form-check-label small" for="bkTerms">I agree to the booking terms and cancellation policy.</label><div class="invalid-feedback">You must agree to continue.</div></div></div>
            </div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="side-card">
            <h5 class="mb-3">Booking Summary</h5>
            <div class="summary-row"><span>Room</span><strong id="sumRoom">-</strong></div>
            <div class="summary-row"><span>Price / night</span><strong id="sumPrice">-</strong></div>
            <div class="summary-row"><span>Nights</span><strong id="sumNights">-</strong></div>
            <div class="summary-total"><span>Total</span><strong id="sumTotal">$0.00</strong></div>
            <button class="btn btn-gold w-100 mt-4">Confirm Booking</button>
            <p class="small text-muted mt-3 mb-0"><i class="bi bi-shield-lock text-gold me-1"></i>Your request is sent to our reservations team for confirmation.</p>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
