<?php
declare(strict_types=1);
require_once __DIR__ . '/../_inc/init.php';
require_once __DIR__ . '/../_inc/page_data.php';

$slug = str_replace('galeri_', '', basename((string)($_SERVER['SCRIPT_FILENAME'] ?? ''), '.php'));
header('Location: ../' . dz_gallery_url($slug), true, 302);
exit;
