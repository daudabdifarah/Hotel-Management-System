<?php /** Inner-page banner. Set $bannerTitle, optional $bannerSub, $bannerImage before including. */ ?>
<section class="page-banner" <?php if (!empty($bannerImage)): ?>style="background-image:linear-gradient(rgba(10,20,40,.78),rgba(10,20,40,.78)),url('<?= e($bannerImage) ?>')"<?php endif; ?>>
  <div class="container">
    <h1><?= e($bannerTitle ?? $pageTitle) ?></h1>
    <?php if (!empty($bannerSub)): ?><p class="mb-3" style="color:rgba(255,255,255,.8)"><?= e($bannerSub) ?></p><?php endif; ?>
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= PUBLIC_URL ?>/index.php">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page"><?= e($pageTitle) ?></li>
    </ol></nav>
  </div>
</section>
