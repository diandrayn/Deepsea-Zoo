<?php
declare(strict_types=1);

ob_start();
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title">Kelola Artikel</h1>
    </div>
    <div class="header-actions">
      <a class="btn btn--primary" href="<?= e(url('/?r=articles_create')) ?>">+ Tambah Artikel</a>
    </div>
  </div>

  <?php require __DIR__ . '/../partials/flash.php'; ?>

  <div class="card">
    <div class="card__body">
      <?php
        $route = 'articles';
        $searchPlaceholder = 'Cari artikel...';
        $showKelompokFilter = true;
        $showStatusFilter = false;
        $kelompokOptions = $kelompokOptions ?? [];
        require __DIR__ . '/../partials/list_toolbar.php';
      ?>

      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th style="width:70px">No.</th>
              <th style="width:90px">Gambar</th>
              <th style="width:120px">ID</th>
              <th>Judul Artikel</th>
              <th style="width:170px">Kelompok</th>
              <th style="width:170px">Waktu Terbit</th>
              <th style="width:200px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="7" class="td-empty">Belum ada data artikel.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $i => $row): ?>
                <tr>
                  <td><?= e((string)($paginator->offset() + $i + 1)) ?></td>
                  <td>
                    <?php $thumbUrl = upload_public_url(!empty($row['feature_image']) ? (string)$row['feature_image'] : null); ?>
                    <?php if ($thumbUrl): ?>
                      <img class="table-thumb" src="<?= e($thumbUrl) ?>" alt="" width="64" height="48" style="object-fit:cover;border-radius:8px;" />
                    <?php else: ?>
                      <span class="muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td>ART-<?= e(str_pad((string)$row['id'], 3, '0', STR_PAD_LEFT)) ?></td>
                  <td><?= e((string)$row['title']) ?></td>
                  <td><?= e((string)($row['group_name'] ?? '-')) ?></td>
                  <td><?= !empty($row['published_at']) ? e(date('d M Y', strtotime((string)$row['published_at']))) : '-' ?></td>
                  <td>
                    <div class="actions">
                      <a class="btn btn--pill btn--secondary" href="<?= e(url('/?r=articles_edit&id=' . (string)$row['id'])) ?>">Edit</a>
                      <form method="post" action="<?= e(url('/?r=articles_delete')) ?>" onsubmit="return confirm('Hapus artikel ini?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= e((string)$row['id']) ?>" />
                        <button class="btn btn--pill btn--danger" type="submit">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php require __DIR__ . '/../partials/table_footer.php'; ?>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
