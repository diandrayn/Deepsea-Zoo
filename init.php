<?php
declare(strict_types=1);

// init sederhana buat halaman frontend DeepseaZoo
require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/core/data_db.php';
require_once __DIR__ . '/../../app/core/uploader_kita.php';

function dz_db(): PDO
{
  return Database::pdo();
}

// URL untuk folder /public (buat upload dari admin)
function dz_public_url(string $path = ''): string
{
  $baseDir = rtrim(dirname((string)BASE_URL), '/');
  $path = UploadHandler::normalizeStoredPath($path);
  return $baseDir . '/public/' . $path;
}

function dz_public_url_cached(string $path = ''): string
{
  $url = dz_public_url($path);
  $normalized = UploadHandler::normalizeStoredPath($path);
  if ($normalized === '') {
    return $url;
  }

  $abs = UploadHandler::absolutePath($normalized);
  if (is_file($abs)) {
    $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . (string)filemtime($abs);
  }

  return $url;
}

function dz_e(string $s): string
{
  return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dz_nav_base(): string
{
  static $base = null;
  if ($base === null) {
    $scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $base = (str_contains($scriptPath, '/galeri/') || str_contains($scriptPath, '/info_fauna/')) ? '../' : '';
  }

  return $base;
}

