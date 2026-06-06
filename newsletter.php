<?php
declare(strict_types=1);

ob_start();
$subscriberCount = (int)($subscriberCount ?? 0);
$smtpConfigured = (bool)($smtpConfigured ?? false);
?>
<div class="page">
  <div class="page__header">
    <div>
      <h1 class="page__title">Kirim Email</h1>
      <p class="muted" style="margin-top:8px;font-weight:700;">
        Email akan dikirim otomatis ke <strong><?= e((string)$subscriberCount) ?></strong> pelanggan berlangganan dari database Pelanggan.
      </p>
    </div>
    <a class="btn btn--outline btn--back" href="<?= e(url('/?r=customers')) ?>">← Kembali ke Pelanggan</a>
  </div>

  <?php if (!$smtpConfigured): ?>
    <div class="alert alert--error">
      Konfigurasi SMTP belum lengkap. Isi <strong>SMTP_USER</strong>, <strong>SMTP_PASS</strong>, dan
      <strong>SMTP_FROM_EMAIL</strong> di <code>app/config/config.php</code> atau salin
      <code>app/config/config.local.php.example</code> menjadi <code>config.local.php</code>.
      Untuk Gmail (smtp.gmail.com:587 + TLS) gunakan App Password, bukan password login biasa.
      Setel <code>SMTP_DEBUG</code> ke <code>2</code> untuk log detail di error log PHP.
    </div>
  <?php endif; ?>

  <?php if (!empty($errors['smtp'])): ?>
    <div class="alert alert--error"><?= e((string)$errors['smtp']) ?></div>
  <?php endif; ?>
  <?php if (!empty($errors['recipients'])): ?>
    <div class="alert alert--error"><?= e((string)$errors['recipients']) ?></div>
  <?php endif; ?>

  <div class="newsletter-layout">
    <div class="card">
      <div class="card__header">
        <div class="card__title">Form Newsletter</div>
      </div>
      <div class="card__body">
        <form id="newsletter-form" class="form" method="post" action="<?= e(url('/?r=customers_newsletter')) ?>">
          <?= csrf_field() ?>
          <?php if (!empty($values['article_id'])): ?>
            <input type="hidden" name="article_id" value="<?= e((string)$values['article_id']) ?>" />
          <?php endif; ?>

          <label class="field">
            <span class="field__label">Subject Email</span>
            <input class="input" id="newsletter-subject" name="subject" placeholder="Masukkan subject email" value="<?= e((string)($values['subject'] ?? '')) ?>" />
            <?php if (!empty($errors['subject'])): ?><div class="field__error"><?= e((string)$errors['subject']) ?></div><?php endif; ?>
          </label>

          <label class="field">
            <span class="field__label">Isi Email</span>
            <textarea class="textarea" id="newsletter-body" name="body_html" rows="14" placeholder="Tulis isi email..."><?= e((string)($values['body_html'] ?? '')) ?></textarea>
            <?php if (!empty($errors['body_html'])): ?><div class="field__error"><?= e((string)$errors['body_html']) ?></div><?php endif; ?>
          </label>

          <div class="newsletter-form-actions">
            <button class="btn btn--outline" type="button" id="btn-preview-refresh">Perbarui Pratinjau</button>
            <a class="btn btn--outline" href="<?= e(url('/?r=customers')) ?>">Batal</a>
            <button
              class="btn btn--primary"
              type="submit"
              id="btn-send-newsletter"
              <?= (!$smtpConfigured || $subscriberCount < 1) ? 'disabled' : '' ?>
              data-subscribers="<?= e((string)$subscriberCount) ?>"
            >Kirim ke <?= e((string)$subscriberCount) ?> Pelanggan</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card newsletter-preview-card">
      <div class="card__header">
        <div class="card__title">Pratinjau Email</div>
        <div class="chip">Sebelum dikirim</div>
      </div>
      <div class="card__body">
        <div class="newsletter-preview">
          <div class="newsletter-preview__subject" id="preview-subject"><?= e((string)($values['subject'] ?? 'Subject email')) ?></div>
          <div class="newsletter-preview__body" id="preview-body"><?= (string)($values['body_html'] ?? '<p class="muted">Isi email akan tampil di sini.</p>') ?></div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
$extraScripts = '<script src="' . e(url('/assets/js/admin-newsletter.js')) . '"></script>';
require __DIR__ . '/../layouts/admin_layout.php';
