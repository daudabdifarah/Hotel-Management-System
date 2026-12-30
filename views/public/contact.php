<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'Contact'; $currentPage = 'contact'; $bodyClass = 'inner-page';
$bannerSub = 'We would love to hear from you';
$bannerImage = 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=1600&q=80';
$info = [
  ['bi-geo-alt','Address','Maka Al-Mukarama Road, Mogadishu, Somalia'],
  ['bi-telephone','Phone','+252 61 000 0000'],
  ['bi-envelope','Email','info@somhotel.example'],
  ['bi-clock','Front Desk','Open 24 hours, 7 days a week'],
];
require_once FRONTEND_PATH . '/includes/public/header.php';
require_once FRONTEND_PATH . '/includes/public/page-banner.php';
?>
<section class="section-padding">
  <div class="container"><div class="row g-5">
    <div class="col-lg-5">
      <h2 class="mb-4">Get in Touch</h2>
      <?php foreach ($info as [$icon, $label, $val]): ?>
        <div class="contact-info-item"><span class="icon-circle"><i class="bi <?= $icon ?>"></i></span>
          <div><h6 class="mb-1"><?= $label ?></h6><p class="text-muted mb-0"><?= e($val) ?></p></div></div>
      <?php endforeach; ?>
      <iframe class="map-frame mt-3" title="Hotel location map" loading="lazy"
        src="https://www.openstreetmap.org/export/embed.html?bbox=45.30%2C2.02%2C45.38%2C2.07&amp;layer=mapnik"></iframe>
    </div>
    <div class="col-lg-7">
      <form class="form-card" data-demo-message="Thank you! Your message has been sent." novalidate>
        <h4 class="mb-4">Send us a message</h4>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label" for="cName">Full name</label><input id="cName" placeholder="e.g. Daud Abdi Farah" class="form-control" required><div class="invalid-feedback">Please enter your name.</div></div>
          <div class="col-md-6"><label class="form-label" for="cEmail">Email</label><input type="email" id="cEmail" placeholder="name@example.com" class="form-control" required><div class="invalid-feedback">Enter a valid email.</div></div>
          <div class="col-md-6"><label class="form-label" for="cPhone">Phone</label><input type="tel" id="cPhone" placeholder="e.g. +252 61 234 5678" class="form-control"></div>
          <div class="col-md-6"><label class="form-label" for="cSubject">Subject</label>
            <select id="cSubject" class="form-select"><option>General enquiry</option><option>Booking</option><option>Events &amp; meetings</option><option>Feedback</option></select></div>
          <div class="col-12"><label class="form-label" for="cMsg">Message</label><textarea id="cMsg" placeholder="Write your message here..." rows="5" class="form-control" required></textarea><div class="invalid-feedback">Please write a message.</div></div>
          <div class="col-12"><button class="btn btn-gold px-5">Send Message</button></div>
        </div>
      </form>
    </div>
  </div></div>
</section>
<?php require_once FRONTEND_PATH . '/includes/public/footer.php'; ?>
