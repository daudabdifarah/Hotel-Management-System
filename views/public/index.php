<?php
require_once __DIR__ . '/../../config/config.php';

$pageTitle       = 'Home';
$currentPage     = 'home';
$metaDescription = SITE_NAME . ' - luxury rooms, fine dining and unforgettable hospitality.';

require_once ROOT_PATH . '/models/rooms.php';
$featuredRooms = featured_rooms(3);               // real rooms from the database
$facilities    = sample('facilities');
$testimonials  = sample('testimonials');
$gallery       = sample('gallery');
$roomTypes     = room_types();

require_once FRONTEND_PATH . '/includes/public/header.php';
?>

<!-- HERO -->
<header class="hero">
  <div class="container">
    <div class="row"><div class="col-lg-8">
      <span class="eyebrow">Welcome to <?= e(SITE_NAME) ?></span>
      <h1>Experience <span>Luxury</span> Like Never Before</h1>
      <p class="lead mb-4">Elegant rooms, world-class dining and warm, personal service, in the heart of the city.</p>
      <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-md-start">
        <a href="<?= PUBLIC_URL ?>/rooms.php" class="btn btn-gold btn-lg">Explore Rooms</a>
        <a href="<?= PUBLIC_URL ?>/about.php" class="btn btn-outline-light-gold btn-lg">Our Story</a>
      </div>
    </div></div>
  </div>
</header>

<!-- BOOKING SEARCH -->
<section class="booking-search-wrap">
  <div class="container">
    <form class="booking-search needs-validation" action="<?= PUBLIC_URL ?>/rooms.php" method="get" novalidate>
      <div class="row g-3 align-items-end">
        <div class="col-6 col-lg-3">
          <label for="checkIn" class="form-label">Check-in</label>
          <input type="date" id="checkIn" name="check_in" class="form-control" required>
        </div>
        <div class="col-6 col-lg-3">
          <label for="checkOut" class="form-label">Check-out</label>
          <input type="date" id="checkOut" name="check_out" class="form-control" required>
        </div>
        <div class="col-6 col-lg-2">
          <label for="guests" class="form-label">Guests</label>
          <select id="guests" name="guests" class="form-select">
            <?php for ($i = 1; $i <= 6; $i++): ?><option value="<?= $i ?>" <?= $i === 2 ? 'selected' : '' ?>><?= $i ?> Guest<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?>
          </select>
        </div>
        <div class="col-6 col-lg-2">
          <label for="roomType" class="form-label">Room Type</label>
          <select id="roomType" name="room_type" class="form-select">
            <option value="">Any</option>
            <?php foreach ($roomTypes as $t): ?><option><?= e($t) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-lg-2">
          <button type="submit" class="btn btn-gold w-100"><i class="bi bi-search me-1"></i> Search</button>
        </div>
      </div>
    </form>
  </div>
</section>

<!-- FEATURED ROOMS -->
<section class="section-padding">
  <div class="container">
    <div class="section-title reveal">
      <span class="eyebrow">Accommodation</span>
      <h2>Featured Rooms &amp; Suites</h2>
      <div class="divider"></div>
      <p>Each room is designed for comfort, with refined details and the finest amenities.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($featuredRooms as $room): ?>
        <div class="col-md-6 col-lg-4 reveal"><?php include FRONTEND_PATH . '/includes/public/room-card.php'; ?></div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5 reveal">
      <a href="<?= PUBLIC_URL ?>/rooms.php" class="btn btn-outline-gold btn-lg">View All Rooms</a>
    </div>
  </div>
</section>

<!-- HOTEL INTRODUCTION -->
<section class="section-padding bg-cream">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6 reveal">
        <div class="intro-img-wrap">
          <img src="https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?auto=format&fit=crop&w=1000&q=80" alt="<?= e(SITE_NAME) ?> lobby" loading="lazy">
          <div class="intro-badge"><strong data-count="15" data-suffix="+">15+</strong>Years of Excellence</div>
        </div>
      </div>
      <div class="col-lg-6 reveal">
        <span class="text-gold fw-semibold text-uppercase" style="letter-spacing:.25em;font-size:.8rem">About Our Hotel</span>
        <h2 class="mt-2 mb-3">A Home Away From Home, Refined</h2>
        <p class="text-muted">At <?= e(SITE_NAME) ?>, hospitality is an art. Since opening our doors we have welcomed thousands of guests with elegant interiors, attentive service and a commitment to making every stay memorable.</p>
        <ul class="check-list my-4">
          <li>Prime location close to business and leisure</li>
          <li>Professional multilingual staff, 24 hours a day</li>
          <li>Modern rooms with premium bedding and amenities</li>
        </ul>
        <div class="row g-3 mb-4">
          <div class="col-4 stat-box"><strong data-count="120" data-suffix="+">120+</strong><span>Rooms &amp; Suites</span></div>
          <div class="col-4 stat-box"><strong data-count="5000" data-suffix="+">5,000+</strong><span>Happy Guests</span></div>
          <div class="col-4 stat-box"><strong data-count="40" data-suffix="+">40+</strong><span>Team Members</span></div>
        </div>
        <a href="<?= PUBLIC_URL ?>/about.php" class="btn btn-navy">Learn More</a>
      </div>
    </div>
  </div>
</section>

<!-- FACILITIES -->
<section class="section-padding">
  <div class="container">
    <div class="section-title reveal">
      <span class="eyebrow">Amenities</span>
      <h2>Hotel Facilities</h2>
      <div class="divider"></div>
      <p>Everything you need for a relaxing and productive stay.</p>
    </div>
    <div class="row g-4">
      <?php foreach ($facilities as $f): ?>
        <div class="col-6 col-lg-4 reveal">
          <div class="facility-card">
            <span class="icon-circle"><i class="bi <?= e($f['icon']) ?>"></i></span>
            <h5><?= e($f['title']) ?></h5>
            <p><?= e($f['text']) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="section-padding testimonial-section">
  <div class="container">
    <div class="section-title reveal">
      <span class="eyebrow">Testimonials</span>
      <h2>What Our Guests Say</h2>
      <div class="divider"></div>
    </div>
    <div id="testimonialCarousel" class="carousel slide reveal" data-bs-ride="carousel">
      <div class="carousel-inner">
        <?php foreach ($testimonials as $i => $t): ?>
          <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
            <div class="testimonial-card">
              <i class="bi bi-quote quote-icon"></i>
              <p class="text">&ldquo;<?= e($t['text']) ?>&rdquo;</p>
              <div class="rating-stars mb-2">
                <?php for ($s = 1; $s <= 5; $s++): ?><i class="bi bi-star<?= $s <= $t['rating'] ? '-fill' : '' ?>"></i><?php endfor; ?>
              </div>
              <img src="<?= e($t['photo']) ?>" alt="<?= e($t['name']) ?>" loading="lazy">
              <p class="name"><?= e($t['name']) ?></p>
              <span class="role"><?= e($t['title']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="carousel-indicators mb-0">
        <?php foreach ($testimonials as $i => $t): ?>
          <button type="button" data-bs-target="#testimonialCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Testimonial <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- GALLERY -->
<section class="section-padding">
  <div class="container">
    <div class="section-title reveal">
      <span class="eyebrow">Gallery</span>
      <h2>A Glimpse of <?= e(SITE_NAME) ?></h2>
      <div class="divider"></div>
    </div>
    <div class="row g-3">
      <?php foreach ($gallery as $g): ?>
        <div class="col-6 col-lg-4 reveal">
          <button type="button" class="gallery-item" data-full="<?= e($g['src']) ?>" data-alt="<?= e($g['alt']) ?>" aria-label="Open image: <?= e($g['alt']) ?>">
            <img src="<?= e($g['src']) ?>" alt="<?= e($g['alt']) ?>" loading="lazy">
          </button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CALL TO ACTION -->
<section class="section-padding cta-section">
  <div class="container reveal">
    <span class="text-gold text-uppercase fw-semibold" style="letter-spacing:.25em;font-size:.8rem">Ready to Stay?</span>
    <h2 class="my-3">Book Your Perfect Getaway Today</h2>
    <p class="mb-4 mx-auto" style="max-width:560px;color:rgba(255,255,255,.8)">Reserve directly and enjoy the best rates and personalized service.</p>
    <a href="<?= PUBLIC_URL ?>/booking.php" class="btn btn-gold btn-lg">Book Now</a>
  </div>
</section>

<!-- Gallery lightbox -->
<div class="modal fade" id="lightboxModal" tabindex="-1" aria-label="Image preview" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <button type="button" class="btn-close btn-close-white ms-auto mb-2" data-bs-dismiss="modal" aria-label="Close"></button>
      <img id="lightboxImg" src="" alt="" class="img-fluid">
    </div>
  </div>
</div>

<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
