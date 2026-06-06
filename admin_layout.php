<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title><?= e(APP_NAME) ?><?= isset($title) ? ' · ' . e((string)$title) : '' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('/assets/css/admin.css')) ?>">
  </head>
  <body class="admin-body">
    <div class="admin-shell">
      <aside class="sidebar">
        <div class="sidebar__brand">
          <div class="sidebar__logo">
            <img src="<?= e(url('/assets/css/images/logodeepsea_white.png')) ?>" alt="Logo" style="width: 54px; height: 54px;object-fit:contain">
            <span>Deepsea Zoo</span>
          </div>
        </div>
        <nav class="sidebar__nav">
          <a class="nav-item <?= ($activeNav ?? '') === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(url('/?r=dashboard')) ?>">
            <span class="nav-item__icon">
              <?php if (($activeNav ?? '') === 'dashboard'): ?>
                <img src="<?= e(url('/assets/css/images/icon_beranda_active.png')) ?>" alt="Beranda" style="width:20px;height:20px;object-fit:contain">
              <?php else: ?>
                <img src="<?= e(url('/assets/css/images/icon_beranda.png')) ?>" alt="Beranda" style="width:20px;height:20px;object-fit:contain">
              <?php endif; ?>
            </span>
            <span class="nav-item__label">Beranda</span>
          </a>
          <a class="nav-item <?= ($activeNav ?? '') === 'fauna' ? 'is-active' : '' ?>" href="<?= e(url('/?r=fauna')) ?>">
            <span class="nav-item__icon">
              <?php if (($activeNav ?? '') === 'fauna'): ?>
                <img src="<?= e(url('/assets/css/images/icon_fauna_active.png')) ?>" alt="Fauna" style="width:20px;height:20px;object-fit:contain">
              <?php else: ?>
                <img src="<?= e(url('/assets/css/images/icon_fauna.png')) ?>" alt="Fauna" style="width:20px;height:20px;object-fit:contain">
              <?php endif; ?>
            </span>
            <span class="nav-item__label">Fauna</span>
          </a>
          <a class="nav-item <?= ($activeNav ?? '') === 'articles' ? 'is-active' : '' ?>" href="<?= e(url('/?r=articles')) ?>">
            <span class="nav-item__icon">
              <?php if (($activeNav ?? '') === 'articles'): ?>
                <img src="<?= e(url('/assets/css/images/icon_artikel_active.png')) ?>" alt="Artikel" style="width:20px;height:20px;object-fit:contain">
              <?php else: ?>
                <img src="<?= e(url('/assets/css/images/icon_artikel.png')) ?>" alt="Artikel" style="width:20px;height:20px;object-fit:contain">
              <?php endif; ?>
            </span>
            <span class="nav-item__label">Artikel</span>
          </a>
          <a class="nav-item <?= ($activeNav ?? '') === 'messages' ? 'is-active' : '' ?>" href="<?= e(url('/?r=messages')) ?>">
            <span class="nav-item__icon">
              <?php if (($activeNav ?? '') === 'messages'): ?>
                <img src="<?= e(url('/assets/css/images/icon_pesan_active.png')) ?>" alt="Pesan" style="width:20px;height:20px;object-fit:contain">
              <?php else: ?>
                <img src="<?= e(url('/assets/css/images/icon_pesan.png')) ?>" alt="Pesan" style="width:20px;height:20px;object-fit:contain">
              <?php endif; ?>
            </span>
            <span class="nav-item__label">Pesan</span>
          </a>
          <a class="nav-item <?= ($activeNav ?? '') === 'customers' ? 'is-active' : '' ?>" href="<?= e(url('/?r=customers')) ?>">
            <span class="nav-item__icon">
              <?php if (($activeNav ?? '') === 'customers'): ?>
                <img src="<?= e(url('/assets/css/images/icon_pelanggan_active.png')) ?>" alt="Pelanggan" style="width:20px;height:20px;object-fit:contain">
              <?php else: ?>
                <img src="<?= e(url('/assets/css/images/icon_pelanggan.png')) ?>" alt="Pelanggan" style="width:20px;height:20px;object-fit:contain">
              <?php endif; ?>
            </span>
            <span class="nav-item__label">Pelanggan</span>
          </a>
        </nav>
        <div class="sidebar__footer">
          <a class="nav-item" href="<?= e(url('/?r=logout')) ?>">
            <span class="nav-item__icon">
              <?php if (($activeNav ?? '') === 'logout'): ?>
                <img src="<?= e(url('/assets/css/images/icon_logout_active.png')) ?>" alt="Logout" style="width:20px;height:20px;object-fit:contain">
              <?php else: ?>
                <img src="<?= e(url('/assets/css/images/icon_logout.png')) ?>" alt="Logout" style="width:20px;height:20px;object-fit:contain">
              <?php endif; ?>
            </span>
            <span class="nav-item__label">Logout</span>
          </a>
        </div>
      </aside>

      <main class="admin-main">
        <div class="admin-content">
          <?= $content ?? '' ?>
        </div>
      </main>
    </div>
    <script src="<?= e(url('/assets/js/admin-upload.js')) ?>"></script>
    <?= $extraScripts ?? '' ?>
  </body>
</html>