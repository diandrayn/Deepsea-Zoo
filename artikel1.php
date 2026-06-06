<?php
declare(strict_types=1);
require_once __DIR__ . '/_inc/init.php';
require_once __DIR__ . '/_inc/newsletter_handler.php';
require_once __DIR__ . '/_inc/page_data.php';
dz_newsletter_state();

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 4;

$db = dz_db();
$countStmt = $db->query('SELECT COUNT(*) AS c FROM articles');
$total = (int)$countStmt->fetch()['c'];
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $db->prepare(
  "SELECT a.id, a.title, a.slug, a.feature_image, a.published_at, g.name AS group_name
   FROM articles a
   LEFT JOIN fauna_groups g ON g.id = a.fauna_group_id
   ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC
   LIMIT :limit OFFSET :offset"
);
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$articles = $listStmt->fetchAll();

$queryBase = $page > 1 || $totalPages > 1 ? [] : [];
$from = $total > 0 ? $offset + 1 : 0;
$to = min($offset + count($articles), $total);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artikel Terkini - Deepsea Zoo</title>
    <?php require_once __DIR__ . '/_inc/head_common.php'; ?>
    <style>
    body { font-family: 'Poppins', sans-serif; margin: 0; background-color: #fff; color: #0c1b33; }
    .artikel-section { max-width: 1200px; margin: 50px auto; padding: 0 40px; }
    .artikel-section h2 { font-size: 1.8rem; font-weight: 700; margin-bottom: 32px; color: #0c1b33; }
    .artikel-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 30px; }
    .artikel-card {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08);
      overflow: hidden;
      transition: transform .2s ease, box-shadow .2s ease;
    }
    .artikel-card:hover { transform: translateY(-4px); box-shadow: 0 10px 24px rgba(0,0,0,0.12); }
    .artikel-card img { width: 100%; height: 220px; object-fit: cover; display: block; background: #eef2f6; }
    .artikel-content { padding: 16px 20px 22px; text-align: left; }
    .tag {
      display: inline-block;
      background-color: #0c1b33;
      color: #fff;
      font-size: 0.75rem;
      font-weight: 600;
      border-radius: 6px;
      padding: 4px 10px;
      margin-bottom: 12px;
    }
    .artikel-content .card-title {
      font-size: 0.95rem;
      font-weight: 700;
      margin: 0 0 14px;
      line-height: 1.45;
      color: #0c1b33;
      border-bottom: 1px solid #e4e8ec;
      padding-bottom: 14px;
    }
    .artikel-footer { display: flex; justify-content: space-between; align-items: center; }
    .artikel-footer a.read-more { text-decoration: underline; color: #507dbc; font-weight: 500; font-size: 0.9rem; }
    .icon-btn {
      background-color: #507DBC;
      color: white;
      border: none;
      border-radius: 50%;
      width: 32px;
      height: 32px;
      font-size: 1rem;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
    }
    .empty-msg { grid-column: 1 / -1; text-align: center; color: #667; padding: 30px 0; }
    .artikel-footer-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 36px;
      color: #394248;
      font-size: 13px;
      font-weight: 600;
    }
    .dz-pagination { display: flex; gap: 8px; align-items: center; }
    .dz-page-btn {
      width: 32px; height: 32px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center;
      background: #fff; border: 1px solid #d7e0e8; text-decoration: none; color: #394248; font-weight: 700;
    }
    .dz-page-btn.is-active { background: #0c1b33; border-color: #0c1b33; color: #fff; }
    .dz-page-btn.is-disabled { opacity: .4; pointer-events: none; }
    .dz-page-ellipsis { width: 32px; text-align: center; font-weight: 700; color: #6b7c85; }
    @media (max-width: 768px) {
      .artikel-section { padding: 0 20px; }
      .artikel-grid { grid-template-columns: 1fr; }
    }
    </style>
</head>
<body class="site-layout">
<?php require_once __DIR__ . '/_inc/navbar.php'; ?>

<main class="site-main">
  <section class="artikel-section">
    <h2>Artikel Terkini</h2>

    <div class="artikel-grid">
      <?php if (empty($articles)): ?>
        <div class="empty-msg">Belum ada artikel.</div>
      <?php else: ?>
        <?php foreach ($articles as $article): ?>
          <?php
            $img = (string)($article['feature_image'] ?? '');
            $imgSrc = $img !== '' ? dz_public_url_cached($img) : 'images/penyu_artikel.png';
            $detailUrl = dz_article_url((string)$article['slug']);
          ?>
          <article class="artikel-card">
            <img src="<?= dz_e($imgSrc) ?>" alt="<?= dz_e((string)$article['title']) ?>">
            <div class="artikel-content">
              <span class="tag"><?= dz_e((string)($article['group_name'] ?? 'Artikel Terkini')) ?></span>
              <h3 class="card-title"><?= dz_e((string)$article['title']) ?></h3>
              <div class="artikel-footer">
                <a class="read-more" href="<?= dz_e($detailUrl) ?>">Baca Selengkapnya</a>
                <a class="icon-btn" href="<?= dz_e($detailUrl) ?>" aria-label="Baca artikel">↗</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if ($total > 0): ?>
      <div class="artikel-footer-bar">
        <span>Menampilkan <?= dz_e((string)$from) ?>-<?= dz_e((string)$to) ?> dari <?= dz_e((string)$total) ?> artikel</span>
        <?php dz_frontend_pagination($page, $totalPages, $queryBase); ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php require_once __DIR__ . '/_inc/footer.php'; ?>
</body>
</html>
