<?php
declare(strict_types=1);

/** @var string $inputName */
/** @var string|null $errorKey */
/** @var array<string, string> $errors */
/** @var string|null $currentImageUrl */
/** @var bool $required */

$inputName = $inputName ?? 'gambar';
$errorKey = $errorKey ?? $inputName;
$required = $required ?? false;
$currentImageUrl = $currentImageUrl ?? null;
?>
<label class="field" style="grid-column:1/-1">
  <span class="field__label">Upload Gambar</span>
  <?php if (!empty($currentImageUrl)): ?>
    <div class="img-preview js-current-upload-preview">
      <img src="<?= e($currentImageUrl) ?>" alt="" />
    </div>
  <?php endif; ?>
  <label class="upload-box upload-box--wide">
    <input
      type="file"
      name="<?= e($inputName) ?>"
      class="js-upload-image"
      accept="<?= e(upload_image_accept()) ?>"
      data-max-bytes="<?= e((string)upload_max_bytes()) ?>"
      data-max-label="<?= e(upload_max_label()) ?>"
      <?= $required ? 'required' : '' ?>
    />
    <div class="upload-box__inner">
      <div class="upload-box__icon">☁️</div>
      <div class="upload-box__title">Klik atau seret gambar ke sini</div>
      <div class="upload-box__subtitle">JPG, PNG, WEBP (maks. <?= e(upload_max_label()) ?>)</div>
    </div>
  </label>
  <?php if (!empty($errors[$errorKey])): ?>
    <div class="field__error js-upload-error"><?= e((string)$errors[$errorKey]) ?></div>
  <?php else: ?>
    <div class="field__error js-upload-error" hidden></div>
  <?php endif; ?>
</label>
