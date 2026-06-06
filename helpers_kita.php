<?php
declare(strict_types=1);

function url(string $path = ''): string
{
  $base = rtrim((string)BASE_URL, '/');
  if ($path === '' || $path === '/') return $base . '/';
  if ($path[0] !== '/') $path = '/' . $path;
  return $base . $path;
}

function frontend_url(string $path = ''): string
{
  $adminBase = rtrim((string)BASE_URL, '/');
  $projectBase = preg_replace('#/public$#i', '', $adminBase);
  $base = rtrim($projectBase, '/') . '/deepseazoo/';
  return $base . ltrim($path, '/');
}

function absolute_url(string $path): string
{
  if ($path === '') {
    return rtrim((string)BASE_URL, '/');
  }
  if (preg_match('#^https?://#i', $path)) {
    return $path;
  }

  return rtrim((string)BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $to): void
{
  header('Location: ' . $to);
  exit;
}

function e(string $value): string
{
  return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flash_set(string $key, string $message, string $type = 'info'): void
{
  $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
}

function flash_get(string $key): ?array
{
  if (!isset($_SESSION['flash'][$key])) return null;
  $val = $_SESSION['flash'][$key];
  unset($_SESSION['flash'][$key]);
  return $val;
}

function csrf_token(): string
{
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return (string)$_SESSION['csrf_token'];
}

function csrf_field(): string
{
  return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
  $token = (string)($_POST['csrf_token'] ?? '');
  if ($token === '' || empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], $token)) {
    http_response_code(419);
    exit('Invalid CSRF token.');
  }
}

function view(string $templatePath, array $data = []): void
{
  $fullPath = __DIR__ . '/../views/' . ltrim($templatePath, '/');
  if (!str_ends_with($fullPath, '.php')) {
    $fullPath .= '.php';
  }
  if (!file_exists($fullPath)) {
    http_response_code(500);
    exit('View not found: ' . e($templatePath));
  }
  extract($data, EXTR_SKIP);
  require $fullPath;
}

function upload_image_accept(): string
{
  return '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp';
}

function upload_max_bytes(): int
{
  return UploadHandler::MAX_BYTES;
}

function upload_max_label(): string
{
  return UploadHandler::MAX_LABEL;
}

function upload_public_url(?string $storedPath): ?string
{
  if ($storedPath === null || trim($storedPath) === '') {
    return null;
  }

  $rel = UploadHandler::normalizeStoredPath($storedPath);
  $url = url('/' . $rel);
  $abs = UploadHandler::absolutePath($storedPath);
  if (is_file($abs)) {
    $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . (string)filemtime($abs);
  }

  return $url;
}

function slugify(string $text): string
{
  $text = strtolower(trim($text));
  $text = preg_replace('/[^a-z0-9\s-]/', '', $text) ?? '';
  $text = preg_replace('/[\s-]+/', '-', $text) ?? '';
  return trim($text, '-');
}

function generate_fauna_code(PDO $pdo): string
{
  $count = (int)$pdo->query('SELECT COUNT(*) FROM fauna')->fetchColumn();
  return 'FNA-' . str_pad((string)($count + 1), 3, '0', STR_PAD_LEFT);
}

