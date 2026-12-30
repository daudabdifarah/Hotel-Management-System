<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'About'; $currentPage = 'about'; $bodyClass = 'inner-page';
$bannerTitle = 'About Us'; $bannerSub = 'Our story, our values, our people';
$bannerImage = 'https://images.unsplash.com/photo-1551882547-ff40c63fe5fa?auto=format&fit=crop&w=1600&q=80';
$team = sample('team');
$values = [
  ['bi-heart','Genuine Hospitality','We treat every guest like family, with warmth and attention to detail.'],
  ['bi-gem','Uncompromising Quality','From linen to cuisine, we choose excellence in everything we offer.'],
  ['bi-shield-check','Trust & Safety','A safe, secure and welcoming environment, day and night.'],
];
require_once FRONTEND_PATH . '/includes/public/header.php';
require_once FRONTEND_PATH . '/includes/public/page-banner.php';
?>
<section class="section-padding">
  <div class="container"><div class="row align-items-center g-5">
    <div class="col-lg-6"><img class="rounded-lg shadow-soft" src="https://images.unsplash.com/photo-1564501049412-61c2a3083791?auto=format&fit=crop&w=1000&q=80" alt="<?= e(SITE_NAME) ?> building" loading="lazy"></div>
    <div class="col-lg-6">
      <span class="text-gold fw-semibold text-uppercase" style="letter-spacing:.25em;font-size:.8rem">Our Story</span>
      <h2 class="mt-2 mb-3">Fifteen Years of Redefining Comfort</h2>
      <p class="text-muted"><?= e(SITE_NAME) ?> opened with a simple promise: to offer a place where business travelers, families and honeymooners all feel looked after. Today we welcome guests from around the world to 120 rooms and suites, a spa, three restaurants and event spaces.</p>
      <p class="text-muted">Our team of more than 40 professionals works around the clock to deliver warm, memorable stays.</p>
      <div class="row g-3 mt-2">
        <div class="col-6"><div class="p-3 bg-cream rounded-lg"><h5 class="mb-1">Our Mission</h5><p class="small text-muted mb-0">Deliver exceptional hospitality with integrity and care.</p></div></div>
        <div class="col-6"><div class="p-3 bg-cream rounded-lg"><h5 class="mb-1">Our Vision</h5><p class="small text-muted mb-0">Be the most loved hotel in the region.</p></div></div>
      </div>
    </div>
  </div></div>
</section>

<section class="section-padding bg-cream">
  <div class="container">
    <div class="section-title"><span class="eyebrow">What we stand for</span><h2>Our Values</h2><div class="divider"></div></div>
    <div class="row g-4">
      <?php foreach ($values as [$icon, $t, $d]): ?>
        <div class="col-md-4"><div class="card-luxe value-card h-100"><span class="icon-circle"><i class="bi <?= $icon ?>"></i></span><h5 class="mt-3"><?= $t ?></h5><p class="text-muted small mb-0"><?= $d ?></p></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-padding">
  <div class="container">
    <div class="section-title"><span class="eyebrow">Our people</span><h2>Meet the Team</h2><div class="divider"></div></div>
    <div class="row g-4">
      <?php foreach ($team as $m): ?>
        <div class="col-6 col-lg-3"><div class="team-card">
          <div class="photo"><img src="<?= e($m['photo']) ?>" alt="<?= e($m['name']) ?>" loading="lazy"></div>
          <h5><?= e($m['name']) ?></h5><span class="text-gold small"><?= e($m['role']) ?></span>
        </div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
