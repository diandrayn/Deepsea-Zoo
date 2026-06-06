<?php
declare(strict_types=1);

ob_start();
$isEdit = ($modeForm ?? '') === 'edit';
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title"><?= $isEdit ? 'Edit Artikel' : 'Tambah Artikel' ?></h1>
    </div>
    <a class="btn btn--outline btn--back" href="<?= e(url('/?r=articles')) ?>">← Kembali</a>
  </div>

  <?php $flash = flash_get('artikel_flash'); require __DIR__ . '/../partials/flash.php'; ?>

  <div class="card">
    <div class="card__body">
      <form class="form-grid" method="post" enctype="multipart/form-data" action="<?= e(url('/?r=' . ($isEdit ? 'articles_edit' : 'articles_create'))) ?>">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
          <input type="hidden" name="id" value="<?= e((string)($values['id'] ?? '')) ?>" />
          <input type="hidden" name="feature_image" value="<?= e((string)($values['feature_image'] ?? '')) ?>" />
        <?php endif; ?>

        <label class="field" style="grid-column:1/-1">
          <span class="field__label">Judul Artikel</span>
          <input class="input" name="title" placeholder="Masukkan judul artikel" value="<?= e((string)($values['title'] ?? '')) ?>" />
          <?php if (!empty($errors['title'])): ?><div class="field__error"><?= e((string)$errors['title']) ?></div><?php endif; ?>
        </label>

        <label class="field" style="grid-column:1/-1">
          <span class="field__label">Isi Artikel</span>
          <textarea class="textarea" name="content_html" rows="12" placeholder="Tuliskan isi artikel..."><?= e((string)($values['content_html'] ?? '')) ?></textarea>
        </label>

        <?php
          $inputName = 'feature_image_file';
          $errorKey = 'feature_image';
          $currentImageUrl = upload_public_url(!empty($values['feature_image']) ? (string)$values['feature_image'] : null);
          $required = false;
          require __DIR__ . '/../partials/upload_field.php';
        ?>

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

        <label class="field">
          <span class="field__label">Tanggal Publikasi</span>
          <input class="input" type="date" name="published_at" value="<?= e((string)($values['published_at'] ?? '')) ?>" />
          <?php if (!empty($errors['published_at'])): ?><div class="field__error"><?= e((string)$errors['published_at']) ?></div><?php endif; ?>
        </label>

        <div class="form-actions">
          <a class="btn btn--outline" href="<?= e(url('/?r=articles')) ?>">Batal</a>
          <?php if ($isEdit && !empty($values['id'])): ?>
            <a class="btn btn--outline" href="<?= e(url('/?r=customers_newsletter&article_id=' . (string)$values['id'])) ?>">Kirim sebagai Newsletter</a>
          <?php endif; ?>
          <button class="btn btn--primary" type="submit">Simpan Artikel</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
