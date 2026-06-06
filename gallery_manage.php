<?php
declare(strict_types=1);

ob_start();
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title">Kelola Gambar</h1>
    </div>
    <div class="header-actions">
      <a class="btn btn--outline btn--back" href="<?= e(url('/?r=fauna_gallery')) ?>">← Kembali</a>
    </div>
  </div>

  <?php require __DIR__ . '/../partials/flash.php'; ?>

  <div class="grid-2">
    <section class="card">
      <div class="card__header">
        <div>
          <div class="card__title">Upload Gambar</div>
          <div class="card__subtitle">Mendukung JPG, PNG, WEBP (maks. 5MB)</div>
        </div>
      </div>
      <div class="card__body">
        <form method="post" action="<?= e(url('/?r=fauna_gallery_upload')) ?>" enctype="multipart/form-data" class="upload-form">
          <?= csrf_field() ?>
          <input type="hidden" name="fauna_id" value="<?= e((string)$fauna['id']) ?>" />
          <label class="upload-box">
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required />
            <div class="upload-box__inner">
              <div class="upload-box__icon">☁️</div>
              <div class="upload-box__title">Klik atau seret berkas gambar ke sini</div>
              <div class="upload-box__subtitle">Mendukung format JPG, PNG, atau WEBP (Maks. 5MB)</div>
            </div>
          </label>
          <label class="field" style="margin-top:12px">
            <span class="field__label">Caption (opsional)</span>
            <input class="input" name="caption" placeholder="Caption..." />
          </label>
          <button class="btn btn--primary" type="submit" style="margin-top:12px">Upload</button>
        </form>
      </div>
    </section>

    <section class="card">
      <div class="card__header">
        <div class="card__title">Galeri: <?= e((string)$fauna['name']) ?></div>
      </div>
      <div class="card__body">
        <?php if (empty($images)): ?>
          <div class="muted">Belum ada gambar.</div>
        <?php else: ?>
          <div class="thumb-grid">
            <?php foreach ($images as $img): ?>
              <div class="thumb">
                <img src="<?= e(url('/' . ltrim((string)$img['image_path'], '/'))) ?>" alt="" />
                <div class="thumb__meta">
                  <div class="thumb__caption"><?= e((string)($img['caption'] ?? '')) ?></div>
                  <form method="post" action="<?= e(url('/?r=fauna_gallery_delete')) ?>" onsubmit="return confirm('Hapus gambar ini?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="fauna_id" value="<?= e((string)$fauna['id']) ?>" />
                    <input type="hidden" name="id" value="<?= e((string)$img['id']) ?>" />
                    <button class="btn btn--pill btn--danger" type="submit">Hapus</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';

