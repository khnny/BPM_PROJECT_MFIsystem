<?php
require_once __DIR__ . '/../../config/config.php';

$pageTitle = $pageTitle ?? 'LenDen';
$currentPage = $currentPage ?? '';

require_once __DIR__ . '/header.php';
require_once __DIR__ . '/sidebar.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo $pageTitle; ?></h1>
    <?php if (isset($pageActions)): ?>
        <div class="btn-toolbar mb-2 mb-md-0">
            <?php echo $pageActions; ?>
        </div>
    <?php endif; ?>
</div>
