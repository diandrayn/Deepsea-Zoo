<?php
declare(strict_types=1);

final class AuthController
{
  public function loginGet(): void
  {
    $flashMsg = flash_get('auth_error');
    view('auth/login', [
      'title' => 'Login',
      'flash' => $flashMsg,
    ]);
  }

  public function loginPost(): void
  {
    csrf_verify();

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
      flash_set('auth_error', 'Username dan password wajib diisi.', 'error');
      redirect(url('/?r=login'));
    }

    $dataDb = Database::pdo();
    $cek = $dataDb->prepare('SELECT id, password_hash FROM users WHERE username = :username LIMIT 1');
    $cek->execute([':username' => $username]);
    $akun = $cek->fetch();

    if (!$akun || !password_verify($password, (string)$akun['password_hash'])) {
      flash_set('auth_error', 'Username atau password salah.', 'error');
      redirect(url('/?r=login'));
    }

    Auth::login((int)$akun['id']);
    redirect(url('/?r=dashboard'));
  }

  public function logout(): void
  {
    Auth::logout();
    redirect(url('/?r=login'));
  }
}

