<?php
/**
 * Shared <head>. Set these BEFORE including:
 *   $pageTitle  (string)   $layout ('public' | 'admin')   $bodyClass (optional)
 */
$layout    = $layout    ?? 'public';
$pageTitle = $pageTitle ?? SITE_NAME;
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php if (!empty($themeable)): ?><script>(function(){var t='light';try{t=localStorage.getItem('hms-theme')||'light'}catch(e){}document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t)})();</script><?php endif; ?>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
  <?php if (function_exists('csrf_token')): ?><meta name="csrf-token" content="<?= e(csrf_token()) ?>"><?php endif; ?>
  <meta name="description" content="<?= e($metaDescription ?? SITE_TAGLINE) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.12.4/dist/sweetalert2.min.css" rel="stylesheet">

  <link href="<?= asset('css/global.css') ?>" rel="stylesheet">
  <link href="<?= asset('css/' . $layout . '.css') ?>" rel="stylesheet">
</head>
<body class="<?= e($layout) ?>-layout <?= e($bodyClass) ?>">
