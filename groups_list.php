<?php
declare(strict_types=1);

ob_start();
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title">Kelola Kelompok Fauna</h1>
    </div>
    <div class="header-actions">
      <a class="btn btn--outline btn--back" href="<?= e(url('/?r=fauna')) ?>">← Kembali</a>
      <a class="btn btn--primary" href="<?= e(url('/?r=fauna_groups_create')) ?>">+ Tambah Kelompok</a>
    </div>
  </div>

  <?php require __DIR__ . '/../partials/flash.php'; ?>

  <div class="card">
    <div class="card__body">
      <?php
        $route = 'fauna_groups';
        $searchPlaceholder = 'Cari kelompok fauna...';
        $showKelompokFilter = false;
        $showStatusFilter = false;
        require __DIR__ . '/../partials/list_toolbar.php';
      ?>

      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th style="width:70px">No.</th>
              <th style="width:140px">Gambar</th>
              <th>Nama Fauna</th>
              <th style="width:220px">Nama Latin</th>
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
                  <td>
                    <img class="img-thumb" src="<?= e(url('/' . ltrim((string)$row['image_path'], '/'))) ?>" alt="" />
                  </td>
                  <td><?= e((string)$row['nama_fauna']) ?></td>
                  <td><i><?= e((string)($row['nama_latin'] ?? '')) ?></i></td>
                  <td>
                    <div class="actions">
                      <a class="btn btn--pill btn--secondary" href="<?= e(url('/?r=fauna_groups_edit&id=' . (string)$row['id'])) ?>">Edit</a>
                      <form method="post" action="<?= e(url('/?r=fauna_groups_delete')) ?>" onsubmit="return confirm('Hapus kelompok ini?')">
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
