<?php
declare(strict_types=1);

require_once __DIR__ . '/init.php';

$pageNow = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
$scriptPath = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
$navBase = dz_nav_base();

$isLanding = $pageNow === 'landing_page.php';
$logoFile = $isLanding ? 'logodeepsea_white.png' : 'logodeepseaa.png';
$navClass = $isLanding ? 'navbar navbar--landing' : 'navbar navbar--solid';

$isGaleriSection = $pageNow === 'galeri_fauna.php'
  || $pageNow === 'galeri.php'
  || $pageNow === 'fauna.php'
  || str_contains($scriptPath, '/galeri/')
  || str_contains($scriptPath, '/info_fauna/');

$isArtikelSection = $pageNow === 'artikel1.php'
  || $pageNow === 'artikel.php'
  || $pageNow === 'artikel2.php';

$isActive = static function (string $file) use ($pageNow): string {
  return $pageNow === $file ? 'is-active' : '';
};

?>
<nav class="<?= dz_e($navClass) ?>">
  <div class="logo">
    <img src="<?= dz_e($navBase) ?>images/<?= dz_e($logoFile) ?>" alt="Deepsea Zoo">
    <span>Deepsea Zoo</span>
  </div>
  <ul>
    <li><a class="<?= dz_e($isActive('landing_page.php')) ?>" href="<?= dz_e($navBase) ?>landing_page.php">Beranda</a></li>
    <li><a class="<?= dz_e($isGaleriSection ? 'is-active' : '') ?>" href="<?= dz_e($navBase) ?>galeri_fauna.php">Galeri Fauna</a></li>
    <li><a class="<?= dz_e($isArtikelSection ? 'is-active' : '') ?>" href="<?= dz_e($navBase) ?>artikel1.php">Artikel</a></li>
    <li><a class="<?= dz_e($isActive('kontak.php')) ?>" href="<?= dz_e($navBase) ?>kontak.php">Kontak</a></li>
  </ul>
</nav>
