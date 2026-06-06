<?php
declare(strict_types=1);

ob_start();
$isEdit = ($mode ?? '') === 'edit';
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title"><?= $isEdit ? 'Edit Galeri Fauna' : 'Tambah Galeri Fauna' ?></h1>
    </div>
    <a class="btn btn--outline btn--back" href="<?= e(url('/?r=fauna_gallery')) ?>">← Kembali</a>
  </div>

  <?php $flash = flash_get('gallery_flash'); require __DIR__ . '/../partials/flash.php'; ?>

  <div class="card">
    <div class="card__body">
      <form class="form-grid" method="post" enctype="multipart/form-data" action="<?= e(url('/?r=' . ($isEdit ? 'fauna_gallery_edit' : 'fauna_gallery_create'))) ?>">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
          <input type="hidden" name="id" value="<?= e((string)($values['id'] ?? '')) ?>" />
          <input type="hidden" name="cover_image" value="<?= e((string)($values['cover_image'] ?? '')) ?>" />
        <?php endif; ?>

        <label class="field">
          <span class="field__label">Nama Fauna</span>
          <input class="input" name="name" placeholder="Contoh: Hiu" value="<?= e((string)($values['name'] ?? '')) ?>" />
          <?php if (!empty($errors['name'])): ?><div class="field__error"><?= e((string)$errors['name']) ?></div><?php endif; ?>
        </label>

        <label class="field">
          <span class="field__label">Pilih Kelompok</span>
          <select class="select" name="landing_slider_id">
            <option value="">Pilih Kelompok</option>
            <?php foreach ($kelompokList as $k): ?>
              <option value="<?= e((string)$k['id']) ?>" <?= ((string)($values['landing_slider_id'] ?? '') === (string)$k['id']) ? 'selected' : '' ?>>
                <?= e((string)$k['nama_fauna']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['landing_slider_id'])): ?><div class="field__error"><?= e((string)$errors['landing_slider_id']) ?></div><?php endif; ?>
        </label>

        <label class="field" style="grid-column:1/-1">
          <span class="field__label">Deskripsi Singkat</span>
          <textarea class="textarea" name="short_description" rows="5" placeholder="Deskripsi singkat..."><?= e((string)($values['short_description'] ?? '')) ?></textarea>
        </label>

        <?php
          $inputName = 'cover_image_file';
          $errorKey = 'cover_image';
          $currentImageUrl = ($isEdit && !empty($values['cover_image']))
            ? upload_public_url((string)$values['cover_image'])
            : null;
          $required = !$isEdit;
          require __DIR__ . '/../partials/upload_field.php';
        ?>

        <div class="form-actions">
          <a class="btn btn--outline" href="<?= e(url('/?r=fauna_gallery')) ?>">Batal</a>
          <button class="btn btn--primary" type="submit">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
