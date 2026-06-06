<?php
declare(strict_types=1);
require_once __DIR__ . '/_inc/init.php';
require_once __DIR__ . '/_inc/newsletter_handler.php';
require_once __DIR__ . '/_inc/page_data.php';
dz_newsletter_state();

$slug = trim((string)($_GET['slug'] ?? ''));
if ($slug === '') {
  header('Location: artikel1.php', true, 302);
  exit;
}
$article = dz_load_article($slug);

if (!$article) {
  http_response_code(404);
  $pageTitle = 'Artikel tidak ditemukan';
} else {
  $pageTitle = (string)$article['title'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= dz_e($pageTitle) ?> - Deepsea Zoo</title>
  <?php require_once __DIR__ . '/_inc/head_common.php'; ?>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
    body { background: #fff; }
    .artikel-wrapper { display: flex; justify-content: center; padding: 40px 20px; }
    .artikel-box {
      background: #ffffff; width: 100%; max-width: 900px; padding: 40px 45px;
      border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }
    .artikel-box h1 { font-size: 20px; font-weight: 600; color: #0e2a47; line-height: 1.5; margin-bottom: 20px; }
    .artikel-box .meta { font-size: 13px; color: #667; margin-bottom: 18px; }
    .artikel-box .content { font-size: 14px; color: #3a3a3a; line-height: 1.9; text-align: justify; }
    .artikel-box .content p { margin-bottom: 18px; }
    .artikel-box .hero { width: 100%; border-radius: 10px; margin-bottom: 20px; max-height: 320px; object-fit: cover; }
    .empty-msg { text-align: center; padding: 40px 0; color: #16425B; font-weight: 600; }
    .back-link { display: inline-block; margin-top: 24px; color: #1b67e0; text-decoration: none; font-weight: 600; }
    @media (max-width: 768px) { .artikel-box { padding: 25px 20px; } }
  </style>
</head>
<body class="site-layout">
<?php require_once __DIR__ . '/_inc/navbar.php'; ?>

<main class="site-main">
<section class="artikel-wrapper">
  <div class="artikel-box">
    <?php if (!$article): ?>
      <p class="empty-msg">Artikel tidak ditemukan.</p>
      <a class="back-link" href="artikel1.php">← Kembali ke daftar artikel</a>
    <?php else: ?>
      <h1><?= dz_e((string)$article['title']) ?></h1>
      <div class="meta">
        <?php if (!empty($article['group_name'])): ?>
          Kelompok: <?= dz_e((string)$article['group_name']) ?> ·
        <?php endif; ?>
        <?php if (!empty($article['published_at'])): ?>
          <?= dz_e(date('d M Y', strtotime((string)$article['published_at']))) ?>
        <?php endif; ?>
      </div>
      <?php if (!empty($article['feature_image'])): ?>
        <img class="hero" src="<?= dz_e(dz_public_url_cached((string)$article['feature_image'])) ?>" alt="">
      <?php endif; ?>
      <div class="content">
        <?php if (!empty($article['content_html'])): ?>
          <?= $article['content_html'] ?>
        <?php else: ?>
          <p>Belum ada konten artikel.</p>
        <?php endif; ?>
      </div>
      <a class="back-link" href="artikel1.php">← Kembali ke daftar artikel</a>
    <?php endif; ?>
  </div>
</section>
</main>

<?php require_once __DIR__ . '/_inc/footer.php'; ?>
</body>
</html>
