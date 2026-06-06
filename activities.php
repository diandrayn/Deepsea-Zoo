<?php
declare(strict_types=1);

ob_start();
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title">Semua Aktivitas</h1>
    </div>
    <div class="header-actions">
      <a class="btn btn--outline btn--back" href="<?= e(url('/?r=dashboard')) ?>">← Kembali</a>
    </div>
  </div>

  <div class="card">
    <div class="card__body">
      <form class="toolbar" method="get" action="<?= e(url('/')) ?>">
        <input type="hidden" name="r" value="activities" />

        <div class="toolbar__filters">
          <label class="field field--inline">
            <span class="field__label">Filter Tipe</span>
            <select class="select" name="entity_type">
              <?php foreach ($entityTypeOptions as $value => $label): ?>
                <option
                  value="<?= e((string)$value) ?>"
                  <?= ((string)($filters['entity_type'] ?? '') === (string)$value) ? 'selected' : '' ?>
                ><?= e((string)$label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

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
              placeholder="Cari aktivitas..."
              value="<?= e((string)($filters['search'] ?? '')) ?>"
            />
          </label>
        </div>
      </form>

      <div class="activity activity--list">
        <?php if (empty($rows)): ?>
          <div class="muted">Tidak ada aktivitas yang cocok dengan filter.</div>
        <?php else: ?>
          <?php foreach ($rows as $item): ?>
            <div class="activity-item">
              <div class="activity-item__icon"><?= e((string)$item['icon']) ?></div>
              <div class="activity-item__content">
                <div class="activity-item__title"><?= e((string)$item['title']) ?></div>
                <?php if (!empty($item['subtitle'])): ?>
                  <div class="activity-item__subtitle"><?= e((string)$item['subtitle']) ?></div>
                <?php endif; ?>
                <div class="activity-item__time">
                  <?= e((string)($item['time'] ?? '')) ?>
                  <?php if (!empty($item['datetime'])): ?>
                    <span class="activity-item__datetime">· <?= e((string)$item['datetime']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?php require __DIR__ . '/../partials/table_footer.php'; ?>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
