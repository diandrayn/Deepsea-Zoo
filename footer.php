<?php
declare(strict_types=1);

require_once __DIR__ . '/newsletter_handler.php';

$footerBase = dz_nav_base();
$newsletter = dz_newsletter_state();
$footerAction = $footerBase . basename((string)($_SERVER['SCRIPT_NAME'] ?? 'landing_page.php'));
?>
<footer class="site-footer">
  <h2 class="footer-title">Temukan Kami</h2>
  <div class="footer-line"></div>

  <div class="footer-grid">
    <div>
      <div class="footer-logo-container">
        <img src="<?= dz_e($footerBase) ?>images/logodeepsea_white.png" class="footer-logo" alt="Deepsea Zoo">
        <div>
          <h2 class="footer-brand-name">Deepsea Zoo</h2>
          <p class="footer-desc">
            Deepsea Zoo menghadirkan edukasi digital seputar fauna di bawah laut nusantara.
          </p>
        </div>
      </div>
      <div class="social-icons">
        <img src="<?= dz_e($footerBase) ?>images/logo_youtube.png" alt="YouTube">
        <img src="<?= dz_e($footerBase) ?>images/logo_ig.png" alt="Instagram">
        <img src="<?= dz_e($footerBase) ?>images/logo_tiktok.png" alt="TikTok">
        <img src="<?= dz_e($footerBase) ?>images/logo_twitter.png" alt="Twitter">
      </div>
    </div>

    <div class="footer-links">
      <h3 class="footer-subtitle">Navigasi</h3>
      <p><a href="<?= dz_e($footerBase) ?>landing_page.php">Beranda</a></p>
      <p><a href="<?= dz_e($footerBase) ?>galeri_fauna.php">Galeri Fauna</a></p>
      <p><a href="<?= dz_e($footerBase) ?>artikel1.php">Artikel</a></p>
      <p><a href="<?= dz_e($footerBase) ?>kontak.php">Kontak</a></p>
    </div>

    <div class="footer-links">
      <h3 class="footer-subtitle">Kontak</h3>
      <p>(319) 555-0115</p>
      <p>deepseazoo@gmail.com</p>
      <p>775 Rolling Green Rd.</p>
    </div>

    <div>
      <h3 class="newsletter-title">Dapatkan Informasi Terbaru</h3>

      <?php if ($newsletter['success']): ?>
        <p class="form-message form-message--success">
          Terima kasih! Email Anda sudah terdaftar.
        </p>
      <?php elseif ($newsletter['error'] !== ''): ?>
        <p class="form-message form-message--error">
          <?= dz_e($newsletter['error']) ?>
        </p>
      <?php endif; ?>

      <form class="newsletter-form" method="post" action="<?= dz_e($footerAction) ?>">
        <input
          type="email"
          name="email"
          value="<?= dz_e($newsletter['email']) ?>"
          placeholder="Masukkan email anda"
          required
          autocomplete="email"
        >
        <button type="submit" name="newsletter_submit">Kirim Email</button>
      </form>
    </div>
  </div>
</footer>
