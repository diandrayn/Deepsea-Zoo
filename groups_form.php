<?php
declare(strict_types=1);

ob_start();
$isEdit = ($mode ?? '') === 'edit';
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title"><?= $isEdit ? 'Edit Kelompok Fauna' : 'Tambah Kelompok Fauna' ?></h1>
    </div>
    <a class="btn btn--outline btn--back" href="<?= e(url('/?r=fauna_groups')) ?>">← Kembali</a>
  </div>

  <div class="card">
    <div class="card__body">
      <form class="form-grid" method="post" enctype="multipart/form-data" action="<?= e(url('/?r=' . ($isEdit ? 'fauna_groups_edit' : 'fauna_groups_create'))) ?>">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
          <input type="hidden" name="id" value="<?= e((string)($values['id'] ?? '')) ?>" />
          <input type="hidden" name="image_path" value="<?= e((string)($values['image_path'] ?? '')) ?>" />
        <?php endif; ?>

        <label class="field">
          <span class="field__label">Nama Fauna</span>
          <input class="input" name="nama_fauna" placeholder="Contoh: Hiu" value="<?= e((string)($values['nama_fauna'] ?? '')) ?>" />
          <?php if (!empty($errors['nama_fauna'])): ?><div class="field__error"><?= e((string)$errors['nama_fauna']) ?></div><?php endif; ?>
        </label>

        <label class="field">
          <span class="field__label">Nama Latin</span>
          <input class="input" name="nama_latin" placeholder="Contoh: Selachimorpha" value="<?= e((string)($values['nama_latin'] ?? '')) ?>" />
        </label>

        <label class="field">
          <span class="field__label">Urutan</span>
          <input class="input" name="urutan" value="<?= e((string)($values['urutan'] ?? '1')) ?>" />
          <?php if (!empty($errors['urutan'])): ?><div class="field__error"><?= e((string)$errors['urutan']) ?></div><?php endif; ?>
        </label>

        <?php
          $currentImageUrl = ($isEdit && !empty($values['image_path']))
            ? url('/' . ltrim((string)$values['image_path'], '/'))
            : null;
          $required = !$isEdit;
          require __DIR__ . '/../partials/upload_field.php';
        ?>

        <div class="form-actions">
          <a class="btn btn--outline" href="<?= e(url('/?r=fauna_groups')) ?>">Batal</a>
          <button class="btn btn--primary" type="submit">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
