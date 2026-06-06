<?php
declare(strict_types=1);

ob_start();

$growthTrend = (string)($growth['trend'] ?? 'flat');
$growthPercent = (int)($growth['growth_percent'] ?? 0);
$growthCurrent = (int)($growth['current_30d'] ?? 0);
$growthPrevious = (int)($growth['previous_30d'] ?? 0);
$chartLabels = $growth['daily_labels'] ?? [];
$chartCounts = $growth['daily_counts'] ?? [];
$chartMax = !empty($chartCounts) ? max($chartCounts) : 1;
if ($chartMax < 1) {
  $chartMax = 1;
}

$trendLabel = match ($growthTrend) {
  'up' => 'Naik ' . abs($growthPercent) . '%',
  'down' => 'Turun ' . abs($growthPercent) . '%',
  default => 'Stabil',
};
$trendClass = match ($growthTrend) {
  'up' => 'growth-trend--up',
  'down' => 'growth-trend--down',
  default => 'growth-trend--flat',
};
?>
<div class="page">
  <div class="page__header">
    <h1 class="page__title">Terkini</h1>
  </div>

  <div class="stats">
    <div class="stat-card">
      <div class="stat-card__label">Total Fauna</div>
      <div class="stat-card__value"><?= e((string)$stats['fauna_total']) ?> <span class="stat-card__sub"><?= e((string)$stats['fauna_new']) ?> Baru</span></div>
      <div class="stat-card__bar stat-card__bar--primary"></div>
    </div>
    <div class="stat-card">
      <div class="stat-card__label">Total Artikel</div>
      <div class="stat-card__value"><?= e((string)$stats['articles_total']) ?> <span class="stat-card__sub">Terbit</span></div>
      <div class="stat-card__bar stat-card__bar--primary"></div>
    </div>
    <div class="stat-card">
      <div class="stat-card__label">Total Pesan</div>
      <div class="stat-card__value"><?= e((string)$stats['messages_total']) ?> <span class="stat-card__sub"><?= e((string)$stats['messages_unread']) ?> Belum Dibaca</span></div>
      <div class="stat-card__bar stat-card__bar--tertiary"></div>
    </div>
    <div class="stat-card">
      <div class="stat-card__label">Total Pelanggan</div>
      <div class="stat-card__value"><?= e((string)$stats['customers_total']) ?> <span class="stat-card__sub"><?= e((string)$stats['customers_subscribed']) ?> Berlangganan</span></div>
      <div class="stat-card__bar stat-card__bar--primary"></div>
    </div>
  </div>

  <div class="grid-2">
    <section class="card">
      <div class="card__header">
        <div>
          <div class="card__title">Pertumbuhan Pelanggan 1 Bulan</div>
          <div class="card__subtitle">Pendaftaran email 30 hari terakhir</div>
        </div>
        <div class="chip <?= e($trendClass) ?>"><?= e($trendLabel) ?></div>
      </div>
      <div class="card__body">
        <div class="growth-summary">
          <div class="growth-summary__value"><?= e((string)$growthCurrent) ?></div>
          <div class="growth-summary__label">pelanggan baru dalam 30 hari</div>
          <div class="growth-summary__compare muted">
            Periode sebelumnya: <?= e((string)$growthPrevious) ?> pelanggan
          </div>
        </div>

        <?php if (empty($chartCounts)): ?>
          <div class="muted" style="margin-top:16px;">Belum ada pendaftaran email dalam 30 hari terakhir.</div>
        <?php else: ?>
          <div class="growth-chart" aria-hidden="true">
            <?php foreach ($chartCounts as $i => $count): ?>
              <?php $height = max(8, (int)round(($count / $chartMax) * 100)); ?>
              <div class="growth-chart__bar-wrap" title="<?= e((string)($chartLabels[$i] ?? '')) ?>: <?= e((string)$count) ?>">
                <div class="growth-chart__bar" style="height: <?= e((string)$height) ?>%;"></div>
                <span class="growth-chart__label"><?= e((string)($chartLabels[$i] ?? '')) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section class="card">
      <div class="card__header">
        <div class="card__title">Aktivitas Terkini</div>
        <a class="btn btn--outline" href="<?= e(url('/?r=activities')) ?>">Lihat Semua</a>
      </div>
      <div class="card__body activity">
        <?php if (empty($activities)): ?>
          <div class="muted">Belum ada aktivitas.</div>
        <?php else: ?>
          <?php foreach ($activities as $item): ?>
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
    </section>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
