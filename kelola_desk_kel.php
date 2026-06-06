<?php
declare(strict_types=1);

ob_start();
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title">Kelola Deskripsi Kelompok</h1>
    </div>
    <div class="header-actions">
      <a class="btn btn--outline btn--back" href="<?= e(url('/?r=fauna')) ?>">← Kembali</a>
      <a class="btn btn--primary" href="<?= e(url('/?r=fauna_group_descriptions_create')) ?>">+ Tambah Deskripsi</a>
    </div>
  </div>

  <?php require __DIR__ . '/../partials/flash.php'; ?>

  <div class="card">
    <div class="card__body">
      <?php
        $route = 'fauna_group_descriptions';
        $searchPlaceholder = 'Cari deskripsi kelompok...';
        $showKelompokFilter = true;
        $showStatusFilter = false;
        require __DIR__ . '/../partials/list_toolbar.php';
      ?>

      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th style="width:70px">No.</th>
              <th style="width:180px">Kelompok</th>
              <th>Deskripsi Singkat</th>
              <th style="width:90px">Urutan</th>
              <th style="width:170px">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rows)): ?>
              <tr><td colspan="5" class="td-empty">Tidak ada data.</td></tr>
            <?php else: ?>
              <?php foreach ($rows as $i => $row): ?>
                <tr>
                  <td><?= e((string)($paginator->offset() + $i + 1)) ?></td>
                  <td><?= e((string)$row['group_name']) ?></td>
                  <td><?= e((string)$row['summary_snippet']) ?>...</td>
                  <td><?= e((string)$row['display_order']) ?></td>
                  <td>
                    <div class="actions">
                      <a class="btn btn--pill btn--secondary" href="<?= e(url('/?r=fauna_group_descriptions_edit&id=' . (string)$row['id'])) ?>">Edit</a>
                      <form method="post" action="<?= e(url('/?r=fauna_group_descriptions_delete')) ?>" onsubmit="return confirm('Hapus deskripsi ini?')">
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
