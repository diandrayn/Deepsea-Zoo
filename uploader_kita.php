<?php
declare(strict_types=1);

final class UploadHandler
{
  public const MAX_BYTES = 10485760; // 10 MB
  public const MAX_LABEL = '10 MB';

  /** @var list<string> */
  public const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

  public static function saveImage(array $file, string $destDirAbs, ?array $allowedMime = null, ?int $maxBytes = null): array
  {
    $allowedMime ??= self::IMAGE_MIMES;
    $maxBytes ??= self::MAX_BYTES;

    if (!isset($file['error']) || is_array($file['error'])) {
      return ['ok' => false, 'error' => 'Upload tidak valid.'];
    }
    if ((int)$file['error'] === UPLOAD_ERR_INI_SIZE || (int)$file['error'] === UPLOAD_ERR_FORM_SIZE) {
      return ['ok' => false, 'error' => 'Ukuran file melebihi batas maksimum ' . self::MAX_LABEL . '.'];
    }
    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
      return ['ok' => false, 'error' => 'Upload gagal.'];
    }
    if ((int)$file['size'] > $maxBytes) {
      return ['ok' => false, 'error' => 'Ukuran file melebihi batas maksimum ' . self::MAX_LABEL . '.'];
    }

    $tmpFile = (string)$file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = (string)$finfo->file($tmpFile);
    if (!in_array($mimeType, $allowedMime, true)) {
      return ['ok' => false, 'error' => 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.'];
    }

    $ext = match ($mimeType) {
      'image/jpeg' => 'jpg',
      'image/png' => 'png',
      'image/webp' => 'webp',
      default => 'bin'
    };

    if (!is_dir($destDirAbs)) {
      if (!mkdir($destDirAbs, 0775, true) && !is_dir($destDirAbs)) {
        return ['ok' => false, 'error' => 'Gagal membuat folder upload.'];
      }
    }

    $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destAbs = rtrim($destDirAbs, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $fileName;
    if (!move_uploaded_file($tmpFile, $destAbs)) {
      return ['ok' => false, 'error' => 'Gagal menyimpan file.'];
    }

    return ['ok' => true, 'filename' => $fileName];
  }

  public static function hasUploadedFile(string $fieldName): bool
  {
    if (empty($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
      return false;
    }

    return (int)($_FILES[$fieldName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
      && !empty($_FILES[$fieldName]['tmp_name']);
  }

  public static function postBodyExceededLimit(): bool
  {
    $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length <= 0) {
      return false;
    }

    return $length > self::iniBytes('post_max_size');
  }

  public static function normalizeStoredPath(string $path): string
  {
    $path = trim(str_replace('\\', '/', $path));
    $path = ltrim($path, '/');
    if (str_starts_with($path, 'public/')) {
      $path = substr($path, 7);
    }

    return $path;
  }

  public static function publicRootAbs(): string
  {
    return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public';
  }

  public static function absolutePath(string $storedPath): string
  {
    return self::publicRootAbs() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, self::normalizeStoredPath($storedPath));
  }

  public static function unlinkStoredFile(?string $storedPath): void
  {
    if ($storedPath === null || trim($storedPath) === '') {
      return;
    }

    $abs = self::absolutePath($storedPath);
    if (is_file($abs)) {
      @unlink($abs);
    }
  }
  
  private static function iniBytes(string $iniKey): int
  {
    $raw = (string)ini_get($iniKey);
    if ($raw === '' || $raw === '-1') {
      return PHP_INT_MAX;
    }

    $unit = strtolower(substr($raw, -1));
    $num = (float)$raw;
    return (int)match ($unit) {
      'g' => $num * 1073741824,
      'm' => $num * 1048576,
      'k' => $num * 1024,
      default => $num,
    };
  }
}
