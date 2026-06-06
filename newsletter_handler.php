<?php
declare(strict_types=1);

require_once __DIR__ . '/init.php';
require_once __DIR__ . '/../../app/core/data_db.php';
require_once __DIR__ . '/../../app/core/activity_log.php';

/**
 * @return array{success: bool, error: string, email: string}
 */
function dz_newsletter_state(): array
{
  static $state = null;
  if ($state !== null) {
    return $state;
  }

  $state = ['success' => false, 'error' => '', 'email' => ''];

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter_submit'])) {
    $email = trim((string)($_POST['email'] ?? ''));

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $state['error'] = 'Masukkan alamat email yang valid.';
      $state['email'] = $email;
      return $state;
    }

    try {
      $pdo = dz_db();
      $stmt = $pdo->prepare(
        'INSERT INTO customers (email, subscribed, created_at)
         VALUES (:email, 1, NOW())
         ON DUPLICATE KEY UPDATE subscribed = 1'
      );
      $stmt->execute([':email' => $email]);

      ActivityLog::logUser(
        'subscribe',
        'customer',
        'Pengunjung mendaftar newsletter melalui footer website',
        null,
        $email
      );

      $redirect = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'landing_page.php'));
      header('Location: ' . $redirect . '?newsletter=ok');
      exit;
    } catch (PDOException) {
      $state['error'] = 'Terjadi kesalahan. Silakan coba lagi.';
      $state['email'] = $email;
    }

    return $state;
  }

  if (isset($_GET['newsletter']) && $_GET['newsletter'] === 'ok') {
    $state['success'] = true;
  }

  return $state;
}
