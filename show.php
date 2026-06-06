<?php
declare(strict_types=1);

ob_start();
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title">Detail Pesan</h1>
    </div>
    <a class="btn btn--outline btn--back" href="<?= e(url('/?r=messages')) ?>">← Kembali</a>
  </div>

  <div class="card">
    <div class="card__body">
      <div class="form-grid">
        <div class="field">
          <span class="field__label">Nama</span>
          <input class="input" value="<?= e((string)($dataPesan['name'] ?: '-')) ?>" disabled />
        </div>
        <div class="field">
          <span class="field__label">Email</span>
          <input class="input" value="<?= e((string)($dataPesan['email'] ?: '-')) ?>" disabled />
        </div>
        <div class="field">
          <span class="field__label">Waktu</span>
          <input class="input" value="<?= e(date('d M Y, H:i', strtotime((string)$dataPesan['created_at']))) ?>" disabled />
        </div>
        <div class="field">
          <span class="field__label">Subjek</span>
          <input class="input" value="<?= e((string)($dataPesan['subject'] ?: '-')) ?>" disabled />
        </div>
        <label class="field" style="grid-column:1/-1;">
          <span class="field__label">Isi Pesan</span>
          <textarea class="textarea" rows="8" disabled><?= e((string)$dataPesan['body']) ?></textarea>
        </label>
        <div class="form-actions">
          <form method="post" action="<?= e(url('/?r=messages_delete')) ?>" onsubmit="return confirm('Hapus pesan ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string)$dataPesan['id']) ?>" />
            <button class="btn btn--danger" type="submit">Hapus</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/admin_layout.php';
