<?php
declare(strict_types=1);

require_once __DIR__ . '/init.php';

function dz_get_page_slug_from_filename(string $file): string
{
  return basename($file, '.php');
}

$pageSlug = dz_get_page_slug_from_filename($_SERVER['SCRIPT_FILENAME'] ?? __FILE__);
$db = dz_db();

$stmt = $db->prepare(
  'SELECT f.id, f.name, f.latin_name, f.short_description, f.thumbnail_image, g.name AS group_name
   FROM fauna f
   JOIN fauna_groups g ON g.id = f.fauna_group_id
   WHERE f.page_slug = :slug
   LIMIT 1'
);
$stmt->execute([':slug' => $pageSlug]);
$fauna = $stmt->fetch();

if (!$fauna) {
  http_response_code(404);
  echo 'Info fauna tidak ditemukan. Pastikan `page_slug` di admin sama dengan nama file ini.';
  exit;
}

$stmt2 = $db->prepare('SELECT habitat, diet, threats, fun_facts, content_html FROM fauna_details WHERE fauna_id = :id LIMIT 1');
$stmt2->execute([':id' => (int)$fauna['id']]);
$detail = $stmt2->fetch() ?: ['habitat' => '', 'diet' => '', 'threats' => '', 'fun_facts' => '', 'content_html' => ''];

