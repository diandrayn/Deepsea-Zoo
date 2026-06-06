<?php
declare(strict_types=1);

ob_start();
$isEdit = ($mode ?? '') === 'edit';
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title"><?= $isEdit ? 'Edit Deskripsi Kelompok' : 'Tambah Deskripsi Kelompok' ?></h1>
    </div>
    <a class="btn btn--outline btn--back" href="<?= e(url('/?r=fauna_group_descriptions')) ?>">← Kembali</a>
  </div>

  <div class="card">
    <div class="card__body">
      <form class="form-grid" method="post" action="<?= e(url('/?r=' . ($isEdit ? 'fauna_group_descriptions_edit' : 'fauna_group_descriptions_create'))) ?>">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
          <input type="hidden" name="id" value="<?= e((string)($values['id'] ?? '')) ?>" />
        <?php endif; ?>

        <label class="field">
          <span class="field__label">Kelompok</span>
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
          <span class="field__label">Urutan</span>
          <input class="input" name="display_order" value="<?= e((string)($values['display_order'] ?? '1')) ?>" />
          <?php if (!empty($errors['display_order'])): ?><div class="field__error"><?= e((string)$errors['display_order']) ?></div><?php endif; ?>
        </label>

        <label class="field" style="grid-column:1/-1">
          <span class="field__label">Ringkasan</span>
          <textarea class="textarea" name="summary" rows="6" placeholder="Deskripsi singkat kelompok..."><?= e((string)($values['summary'] ?? '')) ?></textarea>
          <?php if (!empty($errors['summary'])): ?><div class="field__error"><?= e((string)$errors['summary']) ?></div><?php endif; ?>
        </label>

        <div class="form-actions">
          <a class="btn btn--outline" href="<?= e(url('/?r=fauna_group_descriptions')) ?>">Batal</a>
          <button class="btn btn--primary" type="submit">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';

