<?php
declare(strict_types=1);

/** @var array<int, mixed> $rows */
/** @var Paginator|null $paginator */

$rows = $rows ?? [];
$paginator = $paginator ?? null;
$shown = count($rows);
$total = $paginator instanceof Paginator ? $paginator->total : $shown;
?>
<div class="table-footer">
  <div class="table-footer__left">
    <?php if ($paginator instanceof Paginator && $total > 0): ?>
      <?php
        $from = $paginator->rangeFrom();
        $to = $paginator->rangeTo($shown);
      ?>
      Menampilkan <?= e((string)$from) ?>-<?= e((string)$to) ?> dari <?= e((string)$total) ?> data
    <?php elseif ($paginator instanceof Paginator): ?>
      Menampilkan 0 dari 0 data
    <?php else: ?>
      Menampilkan <?= e((string)$shown) ?> data
    <?php endif; ?>
  </div>
  <div class="table-footer__right">
    <?php require __DIR__ . '/pagination.php'; ?>
  </div>
</div>
