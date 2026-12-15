<?php
// includes/footer.php
require_once __DIR__ . "/init.php";
defined('APP_RUNNING') or exit('akses ditolak');
?>

<script src="<?= url('assets/js/sellerDashboard.js') ?>"></script>
<?php foreach (($scriptHalaman ?? []) as $s): ?>
<script src="<?= e($s['src']) ?>" <?php foreach (($s['data'] ?? []) as $k => $v): ?> data-<?= e($k) ?>="<?= e($v) ?>"
  <?php endforeach; ?>></script>
<?php endforeach; ?>

</body>

</html>