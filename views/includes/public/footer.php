<footer class="site-footer">
  <div class="container">
    <div class="row g-4 py-5">
      <div class="col-lg-4">
        <a class="footer-brand d-inline-block mb-3" href="<?= PUBLIC_URL ?>/index.php"><i class="bi bi-gem text-gold me-2"></i><?= e(SITE_NAME) ?></a>
        <p class="footer-text"><?= e(SITE_TAGLINE) ?>. Experience refined hospitality, elegant rooms and unforgettable service.</p>
        <div class="footer-social">
          <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
          <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
          <a href="#" aria-label="Twitter"><i class="bi bi-twitter-x"></i></a>
          <a href="#" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
        </div>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Explore</h6>
        <ul class="footer-links">
          <li><a href="<?= PUBLIC_URL ?>/index.php">Home</a></li>
          <li><a href="<?= PUBLIC_URL ?>/rooms.php">Rooms</a></li>
          <li><a href="<?= PUBLIC_URL ?>/about.php">About</a></li>
          <li><a href="<?= PUBLIC_URL ?>/services.php">Services</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-2">
        <h6 class="footer-heading">Guests</h6>
        <ul class="footer-links">
          <li><a href="<?= PUBLIC_URL ?>/booking.php">Book a Room</a></li>
          <li><a href="<?= PUBLIC_URL ?>/login.php">Login</a></li>
          <?php if (!users_exist()): ?><li><a href="<?= PUBLIC_URL ?>/register.php">Register</a></li><?php endif; ?>
          <li><a href="<?= PUBLIC_URL ?>/contact.php">Contact</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h6 class="footer-heading">Contact</h6>
        <ul class="footer-contact">
          <li><i class="bi bi-geo-alt"></i> Maka Al-Mukarama Road, Mogadishu, Somalia</li>
          <li><i class="bi bi-telephone"></i> +252 61 000 0000</li>
          <li><i class="bi bi-envelope"></i> info@somhotel.example</li>
          <li><i class="bi bi-clock"></i> Front desk open 24/7</li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between gap-2 py-3">
      <span>&copy; <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</span>
      <span><a href="#">Privacy Policy</a> &middot; <a href="#">Terms of Service</a></span>
    </div>
  </div>
</footer>

<button id="backToTop" type="button" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>

<?php require_once FRONTEND_PATH . '/includes/shared/scripts.php'; ?>
