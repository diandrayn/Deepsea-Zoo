<?php
declare(strict_types=1);

/** @var string $route */
/** @var array<string, string> $filters */
/** @var string $searchPlaceholder */
/** @var bool $showKelompokFilter */
/** @var bool $showStatusFilter */
/** @var array<int, array<string, mixed>>|null $kelompokOptions */
/** @var array<string, string>|null $statusOptions */

$route = $route ?? '';
$filters = $filters ?? [];
$searchPlaceholder = $searchPlaceholder ?? 'Cari...';
$showKelompokFilter = $showKelompokFilter ?? false;
$showStatusFilter = $showStatusFilter ?? false;
$kelompokOptions = $kelompokOptions ?? [];
$statusOptions = $statusOptions ?? [];
?>
<form class="toolbar" method="get" action="<?= e(url('/')) ?>">
  <input type="hidden" name="r" value="<?= e($route) ?>" />

  <div class="toolbar__filters">
    <?php if ($showKelompokFilter): ?>
      <label class="field field--inline">
        <span class="field__label">Filter Kelompok</span>
        <select class="select" name="group_id">
          <option value="">Semua Kelompok</option>
          <?php foreach ($kelompokOptions as $g): ?>
            <option
              value="<?= e((string)$g['id']) ?>"
              <?= ((string)($filters['group_id'] ?? '') === (string)$g['id']) ? 'selected' : '' ?>
            ><?= e((string)$g['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>

    <?php if ($showStatusFilter && !empty($statusOptions)): ?>
      <label class="field field--inline">
        <span class="field__label">Filter</span>
        <select class="select" name="status">
          <?php foreach ($statusOptions as $value => $label): ?>
            <option
              value="<?= e((string)$value) ?>"
              <?= ((string)($filters['status'] ?? '') === (string)$value) ? 'selected' : '' ?>
            ><?= e((string)$label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>

    <label class="field field--inline">
      <span class="field__label">Urutkan</span>
      <select class="select" name="sort">
        <option value="terbaru" <?= (($filters['sort'] ?? '') === 'terbaru') ? 'selected' : '' ?>>Terbaru</option>
        <option value="terlama" <?= (($filters['sort'] ?? '') === 'terlama') ? 'selected' : '' ?>>Terlama</option>
        <option value="az" <?= (($filters['sort'] ?? '') === 'az') ? 'selected' : '' ?>>A-Z</option>
        <option value="za" <?= (($filters['sort'] ?? '') === 'za') ? 'selected' : '' ?>>Z-A</option>
      </select>
    </label>

    <button class="btn btn--outline btn--filter" type="submit">Terapkan Filter</button>
  </div>

  <div class="toolbar__search">
    <label class="search">
      <span class="search__icon" aria-hidden="true">🔎</span>
      <input
        class="input input--search"
        name="search"
        placeholder="<?= e($searchPlaceholder) ?>"
        value="<?= e((string)($filters['search'] ?? '')) ?>"
      />
    </label>
  </div>
</form>
