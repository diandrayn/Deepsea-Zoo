<?php declare(strict_types=1); ?>
<?php if (!empty($flash) && is_array($flash)): ?>
  <div class="alert alert--<?= e((string)($flash['type'] ?? 'info')) ?>">
    <?= e((string)($flash['message'] ?? '')) ?>
  </div>
<?php endif; ?>

