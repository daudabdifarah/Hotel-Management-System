<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'Services'; $currentPage = 'services'; $bodyClass = 'inner-page';
$bannerSub = 'Everything you need, beautifully delivered';
$bannerImage = 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1600&q=80';
$services = sample('services');
require_once FRONTEND_PATH . '/includes/public/header.php';
require_once FRONTEND_PATH . '/includes/public/page-banner.php';
?>
<section class="section-padding">
  <div class="container">
    <div class="section-title"><span class="eyebrow">What we offer</span><h2>Hotel Services</h2><div class="divider"></div>
      <p>From a relaxing spa to boardroom-ready meeting spaces, we have you covered.</p></div>
    <div class="row g-4">
      <?php foreach ($services as $s): ?>
        <div class="col-md-6 col-lg-4"><div class="service-card">
          <div class="img"><img src="<?= e($s['image']) ?>" alt="<?= e($s['title']) ?>" loading="lazy"></div>
          <div class="body"><span class="icon-circle"><i class="bi <?= e($s['icon']) ?>"></i></span>
            <h5><?= e($s['title']) ?></h5><p class="text-muted small mb-0"><?= e($s['text']) ?></p></div>
        </div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<section class="section-padding cta-section"><div class="container">
  <h2 class="mb-3">Need a Custom Package?</h2>
  <p class="mb-4 mx-auto" style="max-width:520px;color:rgba(255,255,255,.8)">Planning an event or group stay? Our team will tailor a package for you.</p>
  <a href="<?= PUBLIC_URL ?>/contact.php" class="btn btn-gold btn-lg">Contact Us</a>
</div></section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
