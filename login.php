<?php
declare(strict_types=1);

ob_start();
?>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-card__header">
      <div class="auth-logo" aria-hidden="true"></div>
      <h1 class="auth-title">Deepsea Zoo Login</h1>
    </div>

    <?php if (!empty($flash)): ?>
      <div class="alert alert--<?= e((string)($flash['type'] ?? 'info')) ?>">
        <?= e((string)($flash['message'] ?? '')) ?>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/?r=login')) ?>" class="form">
      <?= csrf_field() ?>
      <label class="field">
        <span class="field__label">Username</span>
        <input class="input" name="username" type="text" placeholder="Masukkan username Anda" autocomplete="username" required />
      </label>
      <label class="field">
        <span class="field__label">Password</span>
        <input class="input" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required />
      </label>
      <button class="btn btn--primary btn--block" type="submit">Login</button>
    </form>
  </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/auth_layout.php';

