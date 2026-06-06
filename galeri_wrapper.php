<?php
declare(strict_types=1);

require_once __DIR__ . '/init.php';

function dz_get_group_slug_from_filename(string $file): string
{
  $base = basename($file, '.php'); // galeri_hiu
  $slug = str_replace('galeri_', '', $base);
  return $slug;
}

$slugGroup = dz_get_group_slug_from_filename($_SERVER['SCRIPT_FILENAME'] ?? __FILE__);
$db = dz_db();

$stmt = $db->prepare('SELECT id, name, latin_name, slug, short_description FROM fauna_groups WHERE slug = :s LIMIT 1');
$stmt->execute([':s' => $slugGroup]);
$group = $stmt->fetch();

if (!$group) {
  http_response_code(404);
  echo 'Galeri tidak ditemukan.';
  exit;
}

$descText = (string)($group['short_description'] ?? '');
try {
  $stmt2 = $db->prepare('SELECT summary FROM fauna_group_descriptions WHERE fauna_group_id = :id ORDER BY display_order ASC, id ASC LIMIT 1');
  $stmt2->execute([':id' => (int)$group['id']]);
  $d = $stmt2->fetch();
  if ($d && !empty($d['summary'])) $descText = (string)$d['summary'];
} catch (Throwable $e) {}

$stmt3 = $db->prepare(
  'SELECT id, name, latin_name, thumbnail_image, page_slug
   FROM fauna
   WHERE fauna_group_id = :gid
   ORDER BY name ASC'
);
$stmt3->execute([':gid' => (int)$group['id']]);
$listFauna = $stmt3->fetchAll();

