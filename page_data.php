<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/pager_kita.php';

require_once __DIR__ . '/init.php';

function dz_load_gallery_group(string $slug): ?array
{
  if ($slug === '') return null;

  $db = dz_db();
  $stmt = $db->prepare('SELECT id, name, latin_name, slug, short_description, cover_image FROM fauna_groups WHERE slug = :s LIMIT 1');
  $stmt->execute([':s' => $slug]);
  $group = $stmt->fetch();
  if (!$group) return null;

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

  return [
    'group' => $group,
    'descText' => $descText,
    'listFauna' => $listFauna,
  ];
}

function dz_load_fauna_detail(string $slug): ?array
{
  if ($slug === '') return null;

  $db = dz_db();
  $stmt = $db->prepare(
    'SELECT f.id, f.name, f.latin_name, f.short_description, f.thumbnail_image, f.page_slug, g.name AS group_name
     FROM fauna f
     JOIN fauna_groups g ON g.id = f.fauna_group_id
     WHERE f.page_slug = :slug
     LIMIT 1'
  );
  $stmt->execute([':slug' => $slug]);
  $fauna = $stmt->fetch();
  if (!$fauna) return null;

  $stmt2 = $db->prepare('SELECT habitat, diet, threats, fun_facts, content_html FROM fauna_details WHERE fauna_id = :id LIMIT 1');
  $stmt2->execute([':id' => (int)$fauna['id']]);
  $detail = $stmt2->fetch() ?: [
    'habitat' => '',
    'diet' => '',
    'threats' => '',
    'fun_facts' => '',
    'content_html' => '',
  ];

  return ['fauna' => $fauna, 'detail' => $detail];
}

function dz_load_article(string $slug): ?array
{
  if ($slug === '') return null;

  $db = dz_db();
  $stmt = $db->prepare(
    'SELECT a.id, a.title, a.slug, a.content_html, a.feature_image, a.published_at, g.name AS group_name
     FROM articles a
     LEFT JOIN fauna_groups g ON g.id = a.fauna_group_id
     WHERE a.slug = :slug
     LIMIT 1'
  );
  $stmt->execute([':slug' => $slug]);
  $article = $stmt->fetch();

  return $article ?: null;
}

function dz_gallery_url(string $slug): string
{
  return 'galeri.php?slug=' . rawurlencode($slug);
}

function dz_fauna_url(string $slug): string
{
  return 'fauna.php?slug=' . rawurlencode($slug);
}

function dz_article_url(string $slug): string
{
  return 'artikel.php?slug=' . rawurlencode($slug);
}

function dz_article_list_url(array $query = []): string
{
  return 'artikel1.php' . (empty($query) ? '' : ('?' . http_build_query($query)));
}

function dz_frontend_pagination(int $page, int $totalPages, array $query = []): void
{
  if ($totalPages <= 1) {
    return;
  }

  $buildUrl = static function (int $p) use ($query): string {
    $qs = $query;
    $qs['page'] = $p;
    return '?' . http_build_query($qs);
  };
  $pageItems = Paginator::pageItems($page, $totalPages);
  ?>
  <div class="dz-pagination">
    <a class="dz-page-btn <?= $page <= 1 ? 'is-disabled' : '' ?>" href="<?= dz_e($buildUrl(max(1, $page - 1))) ?>" aria-label="Halaman sebelumnya">&lt;</a>
    <?php foreach ($pageItems as $item): ?>
      <?php if ($item === '...'): ?>
        <span class="dz-page-ellipsis" aria-hidden="true">…</span>
      <?php else: ?>
        <?php $i = (int)$item; ?>
        <a class="dz-page-btn <?= $i === $page ? 'is-active' : '' ?>" href="<?= dz_e($buildUrl($i)) ?>"><?= dz_e((string)$i) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    <a class="dz-page-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>" href="<?= dz_e($buildUrl(min($totalPages, $page + 1))) ?>" aria-label="Halaman berikutnya">&gt;</a>
  </div>
  <?php
}
