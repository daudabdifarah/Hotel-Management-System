<?php /** Reusable room card. Expects $room (a decorated room from includes/rooms.php). */ ?>
<div class="card-luxe h-100 d-flex flex-column">
  <div class="card-img-wrap position-relative">
    <img src="<?= e($room['image']) ?>" alt="<?= e($room['name']) ?>" loading="lazy" class="object-cover">
    <span class="status-badge <?= status_class($room['status']) ?> position-absolute top-0 end-0 m-3"><?= e($room['status']) ?></span>
  </div>
  <div class="p-4 d-flex flex-column flex-grow-1">
    <small class="text-gold fw-semibold text-uppercase" style="letter-spacing:.12em"><?= e($room['room_type']) ?></small>
    <h5 class="mt-1 mb-2"><?= e($room['name']) ?></h5>
    <p class="text-muted small mb-3"><?= e($room['description']) ?></p>
    <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
      <span><i class="bi bi-people text-gold me-1"></i><?= (int)$room['capacity'] ?> Guests</span>
      <span><i class="bi bi-aspect-ratio text-gold me-1"></i><?= (int)$room['size'] ?> m&sup2;</span>
      <span><i class="bi bi-moon-stars text-gold me-1"></i><?= e($room['bed']) ?></span>
    </div>
    <div class="d-flex justify-content-between align-items-center mt-auto pt-3 border-top">
      <div class="price-tag"><?= money($room['price']) ?> <small>/ night</small></div>
      <a href="<?= PUBLIC_URL ?>/room-details.php?id=<?= (int)$room['id'] ?>" class="btn btn-sm btn-navy">View Details</a>
    </div>
  </div>
</div>
