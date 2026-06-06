<?php declare(strict_types=1); ?>
<?php if (!empty($paginator) && $paginator instanceof Paginator): ?>
  <?php
    $totalPages = $paginator->totalPages();
    if ($totalPages <= 1) return;
    $page = $paginator->page;
    $pageParam = $pageParam ?? 'page';

    $qs = $_GET;
    $buildUrl = function(int $p) use ($qs, $pageParam): string {
      $qs2 = $qs;
      $qs2[$pageParam] = $p;
      return url('/?' . http_build_query($qs2));
    };
    $pageItems = Paginator::pageItems($page, $totalPages);
  ?>
  <div class="pagination">
    <a class="page-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= e($buildUrl(max(1, $page - 1))) ?>" aria-label="Halaman sebelumnya">&lt;</a>
    <?php foreach ($pageItems as $item): ?>
      <?php if ($item === '...'): ?>
        <span class="page-btn page-btn--ellipsis" aria-hidden="true">…</span>
      <?php else: ?>
        <?php $i = (int)$item; ?>
        <a class="page-btn <?= $i === $page ? 'is-active' : '' ?>" href="<?= e($buildUrl($i)) ?>"><?= e((string)$i) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    <a class="page-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" href="<?= e($buildUrl(min($totalPages, $page + 1))) ?>" aria-label="Halaman berikutnya">&gt;</a>
  </div>
<?php endif; ?>
