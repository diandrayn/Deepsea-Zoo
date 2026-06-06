<?php declare(strict_types=1); ?>
<?php if (!empty($breadcrumbs) && is_array($breadcrumbs)): ?>
  <div class="breadcrumb">
    <?php foreach ($breadcrumbs as $i => $bc): ?>
      <?php
        $label = (string)($bc['label'] ?? '');
        $u = (string)($bc['url'] ?? '');
        $isLast = ($i === array_key_last($breadcrumbs));
      ?>
      <?php if (!$isLast && $u !== ''): ?>
        <a class="breadcrumb__link" href="<?= e($u) ?>"><?= e($label) ?></a>
        <span class="breadcrumb__sep">/</span>
      <?php else: ?>
        <span class="breadcrumb__current"><?= e($label) ?></span>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

