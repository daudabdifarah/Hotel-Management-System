<?php
/** Shared scripts. Optional: $extraScripts = ['https://...chart.js', asset('js/page.js')]; */
$layout = $layout ?? 'public';
?>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.12.4/dist/sweetalert2.all.min.js"></script>
<script src="<?= asset('js/global.js') ?>"></script>
<script src="<?= asset('js/' . $layout . '.js') ?>"></script>
<?php foreach (($extraScripts ?? []) as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php close_db(); ?>
