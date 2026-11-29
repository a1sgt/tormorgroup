<?php
$selectBadgeCssVersion = filemtime(ROOTPATH . 'plugins/backoffice/assets/css/select-badges.css') ?: 1;
$selectBadgeJsVersion = filemtime(ROOTPATH . 'plugins/backoffice/assets/js/select-badges.js') ?: 1;
?>
<link rel="stylesheet" href="<?=ROOT?>/plugins/backoffice/assets/css/select-badges.css?v=<?=$selectBadgeCssVersion?>">
<script src="<?=ROOT?>/plugins/backoffice/assets/js/select-badges.js?v=<?=$selectBadgeJsVersion?>"></script>
