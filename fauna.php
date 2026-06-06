<?php
declare(strict_types=1);
require_once __DIR__ . '/_inc/init.php';
require_once __DIR__ . '/_inc/newsletter_handler.php';
require_once __DIR__ . '/_inc/page_data.php';
dz_newsletter_state();

$slug = trim((string)($_GET['slug'] ?? ''));
$data = dz_load_fauna_detail($slug);

if (!$data) {
  http_response_code(404);
  $pageTitle = 'Info fauna tidak ditemukan';
} else {
  $fauna = $data['fauna'];
  $detail = $data['detail'];
  $pageTitle = (string)$fauna['name'];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= dz_e($pageTitle) ?> - Deepsea Zoo</title>
    <?php require_once __DIR__ . '/_inc/head_common.php'; ?>
    <style>
    :root{ --accent:#0b5260; --muted:#55727b; --line:#d7e6ea; --container:1100px; }
    *{box-sizing:border-box}
    body{
      font-family:'Poppins',system-ui,-apple-system,Segoe UI,Roboto,'Helvetica Neue',Arial;
      color:var(--muted); margin:0; background:#fff;
    }
    .page{ max-width:var(--container); margin:0 auto; padding: 40px 24px; }
    h1{ color:var(--accent); font-size:34px; margin-bottom:20px; font-weight:700; }
    .hero{ width:100%; border-radius:12px; overflow:hidden; box-shadow:0 4px 0 rgba(11,82,96,0.03); margin-bottom:34px; }
    .hero img{ display:block; width:100%; height:340px; object-fit:cover; }
    .grid{ display:flex; gap:32px; align-items:flex-start; }
    .col{ flex:1; padding:6px 28px; position:relative; }
    .col + .col{ border-left:3px solid var(--line); padding-left:40px; }
    h3{ color:var(--accent); font-size:22px; margin-bottom:12px; font-weight:700; }
    ul{ list-style:disc; padding-left:22px; margin-top:8px; line-height:1.8; }
    p{line-height:1.8; margin-top:6px}
    .empty-msg { text-align:center; padding:40px 0; color:#16425B; font-weight:600; }
    @media (max-width:900px){
      .hero img{height:260px}
      .grid{flex-direction:column}
      .col + .col{border-left:0;padding-left:28px;padding-top:18px}
    }
    @media (max-width:480px){ h1{font-size:24px} .hero img{height:180px} }
    </style>
</head>
<body class="site-layout">
<?php require_once __DIR__ . '/_inc/navbar.php'; ?>

<main class="site-main">
<?php if (!$data): ?>
  <div class="page"><p class="empty-msg">Info fauna tidak ditemukan.</p></div>
<?php else: ?>
  <div class="page">
    <h1><?= dz_e((string)$fauna['name']) ?><?php if (!empty($fauna['latin_name'])): ?> <span style="font-style:italic;font-weight:500;color:#55727b;font-size:16px"> (<?= dz_e((string)$fauna['latin_name']) ?>)</span><?php endif; ?></h1>
    <div class="hero">
      <?php
        $img = (string)($fauna['thumbnail_image'] ?? '');
        $imgSrc = $img !== '' ? dz_public_url($img) : 'images/gambar_hiu.jpg';
      ?>
      <img src="<?= dz_e($imgSrc) ?>" alt="<?= dz_e((string)$fauna['name']) ?>">
    </div>

    <div class="grid">
      <div class="col">
        <h3>Ciri Fisik</h3>
        <?php if (!empty($detail['content_html'])): ?>
          <div style="color:#55727b;line-height:1.8"><?= $detail['content_html'] ?></div>
        <?php else: ?>
          <p>Belum ada deskripsi lengkap. Silakan isi dari admin.</p>
        <?php endif; ?>
      </div>

      <div class="col">
        <h3>Fakta Unik</h3>
        <?php if (!empty($detail['fun_facts'])): ?>
          <p><?= dz_e((string)$detail['fun_facts']) ?></p>
        <?php else: ?>
          <p>Belum ada fakta unik.</p>
        <?php endif; ?>
      </div>

      <div class="col">
        <h3>Makanan</h3>
        <p><?= dz_e((string)($detail['diet'] ?? 'Belum ada data.')) ?></p>
        <h3 style="margin-top:22px">Ancaman</h3>
        <p><?= dz_e((string)($detail['threats'] ?? 'Belum ada data.')) ?></p>
      </div>
    </div>
  </div>
<?php endif; ?>
</main>

<?php require_once __DIR__ . '/_inc/footer.php'; ?>
</body>
</html>
