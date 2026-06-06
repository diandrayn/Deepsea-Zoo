<?php
declare(strict_types=1);

ob_start();
$isEdit = ($mode ?? 'edit') === 'edit';
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title"><?= $isEdit ? 'Edit Deskripsi Rinci' : 'Tambah Deskripsi Rinci' ?></h1>
    </div>
    <a class="btn btn--outline btn--back" href="<?= e(url('/?r=fauna_details')) ?>">← Kembali</a>
  </div>

  <div class="card">
    <div class="card__body">
      <form class="form-grid" method="post" enctype="multipart/form-data" action="<?= e(url('/?r=' . ($isEdit ? 'fauna_details_edit' : 'fauna_details_create'))) ?>">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
          <input type="hidden" name="fauna_id" value="<?= e((string)($values['fauna_id'] ?? '')) ?>" />
          <input type="hidden" name="thumbnail_image" value="<?= e((string)($values['thumbnail_image'] ?? '')) ?>" />
        <?php endif; ?>

        <label class="field">
          <span class="field__label">Nama Fauna</span>
          <input class="input" name="name" placeholder="Contoh: Hiu Koboi" value="<?= e((string)($values['name'] ?? '')) ?>" />
          <?php if (!empty($errors['name'])): ?><div class="field__error"><?= e((string)$errors['name']) ?></div><?php endif; ?>
        </label>

        <label class="field">
          <span class="field__label">Pilih Kelompok</span>
          <select class="select" name="fauna_group_id">
            <option value="">Pilih Kelompok</option>
            <?php foreach ($groups as $g): ?>
              <option value="<?= e((string)$g['id']) ?>" <?= ((string)($values['fauna_group_id'] ?? '') === (string)$g['id']) ? 'selected' : '' ?>>
                <?= e((string)$g['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['fauna_group_id'])): ?><div class="field__error"><?= e((string)$errors['fauna_group_id']) ?></div><?php endif; ?>
        </label>

        <label class="field" style="grid-column:1/-1">
          <span class="field__label">Deskripsi Ciri Fisik</span>
          <textarea class="textarea" name="content_html" rows="6" placeholder="Jelaskan ciri fisik fauna..."><?= e((string)($values['content_html'] ?? '')) ?></textarea>
        </label>

        <label class="field" style="grid-column:1/-1">
          <span class="field__label">Fakta Unik</span>
          <textarea class="textarea" name="fun_facts" rows="4" placeholder="Fakta unik tentang fauna..."><?= e((string)($values['fun_facts'] ?? '')) ?></textarea>
        </label>

        <label class="field">
          <span class="field__label">Makanan</span>
          <textarea class="textarea" name="diet" rows="4" placeholder="Jenis makanan..."><?= e((string)($values['diet'] ?? '')) ?></textarea>
        </label>

        <label class="field">
          <span class="field__label">Ancaman</span>
          <textarea class="textarea" name="threats" rows="4" placeholder="Ancaman yang dihadapi..."><?= e((string)($values['threats'] ?? '')) ?></textarea>
        </label>

        <div class="field" style="grid-column:1/-1">
          <span class="field__label">Status Konservasi</span>
          <div class="segmented">
            <?php foreach (['AMAN' => 'Aman', 'DILINDUNGI' => 'Dilindungi', 'TERANCAM' => 'Terancam'] as $key => $label): ?>
              <label class="segmented__item">
                <input type="radio" name="status" value="<?= e($key) ?>" <?= ((string)($values['status'] ?? 'AMAN') === $key) ? 'checked' : '' ?> />
                <span><?= e($label) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <?php if (!empty($errors['status'])): ?><div class="field__error"><?= e((string)$errors['status']) ?></div><?php endif; ?>
        </div>

        <?php
          $inputName = 'thumbnail';
          $errorKey = 'thumbnail';
          $currentImageUrl = (!empty($values['thumbnail_image']))
            ? url('/' . ltrim((string)$values['thumbnail_image'], '/'))
            : null;
          $required = false;
          require __DIR__ . '/../partials/upload_field.php';
        ?>

        <div class="form-actions">
          <a class="btn btn--outline" href="<?= e(url('/?r=fauna_details')) ?>">Batal</a>
          <button class="btn btn--primary" type="submit">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
