<?php
declare(strict_types=1);

final class Auth
{
  public static function check(): bool
  {
    return !empty($_SESSION['user_id']);
  }

  public static function userId(): ?int
  {
    $id = $_SESSION['user_id'] ?? null;
    return is_int($id) ? $id : (is_string($id) && ctype_digit($id) ? (int)$id : null);
  }

  public static function login(int $userId): void
  {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
  }

  public static function logout(): void
  {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
      $cookieParam = session_get_cookie_params();
      setcookie(session_name(), '', time() - 42000, $cookieParam['path'], $cookieParam['domain'], $cookieParam['secure'], $cookieParam['httponly']);
    }
    session_destroy();
  }
}

