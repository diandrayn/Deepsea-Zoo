<?php
declare(strict_types=1);
require_once __DIR__ . '/_inc/init.php';
require_once __DIR__ . '/_inc/newsletter_handler.php';
require_once __DIR__ . '/_inc/page_data.php';
dz_newsletter_state();

$slug = trim((string)($_GET['slug'] ?? ''));
$data = dz_load_gallery_group($slug);

if (!$data) {
  http_response_code(404);
  $pageTitle = 'Galeri tidak ditemukan';
} else {
  $group = $data['group'];
  $descText = $data['descText'];
  $listFauna = $data['listFauna'];
  $pageTitle = 'Galeri ' . (string)$group['name'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= dz_e($pageTitle) ?> - Deepsea Zoo</title>
    <?php require_once __DIR__ . '/_inc/head_common.php'; ?>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Poppins", sans-serif; }
        body { background: #f8f9fb; }
        .container { padding: 40px 120px; }
        .row { display: flex; justify-content: space-between; gap: 30px; margin-bottom: 30px; align-items: flex-start; }
        .left h1 { font-size: 30px; line-height: 1.15; color: #011530; }
        .break { display: block; }
        .right { max-width: 420px; font-size: 15px; color: #333; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; justify-content: center; max-width: 850px; margin: 0 auto; }
        .card { position: relative; border-radius: 12px; overflow: hidden; cursor: pointer; }
        .card img { width: 100%; height: 170px; object-fit: cover; display: block; }
        .card a { display: block; text-decoration: none; color: inherit; }
        .label { position: absolute; bottom: 10px; left: 15px; color: #fff; font-weight: 600; font-size: 15px; text-shadow: 0 2px 5px rgba(0,0,0,0.6); }
        .arrow { position: absolute; bottom: 10px; right: 15px; background: rgba(255,255,255,.9); width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; }
        .empty-msg { color: #16425B; font-weight: 600; text-align: center; }
        @media (max-width: 900px) { .row { flex-direction: column; } .container { padding: 30px 24px; } }
        @media (max-width: 600px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="site-layout">
<?php require_once __DIR__ . '/_inc/navbar.php'; ?>

<div class="container">
<?php if (!$data): ?>
    <p class="empty-msg">Galeri tidak ditemukan.</p>
<?php else: ?>
    <div class="row">
        <div class="left">
            <h1>
                Beberapa jenis <?= dz_e((string)$group['name']) ?> yang hidup
                <span class="break">di perairan Indonesia</span>
            </h1>
        </div>
        <div class="right">
            <?= dz_e($descText !== '' ? $descText : 'Belum ada deskripsi, silakan isi dari admin.') ?>
        </div>
    </div>

    <div class="grid">
        <?php if (empty($listFauna)): ?>
            <div class="empty-msg">Belum ada fauna untuk kategori ini. Tambahkan dari Admin → Kelola Fauna.</div>
        <?php else: ?>
            <?php foreach ($listFauna as $f): ?>
                <?php
                  $img = (string)($f['thumbnail_image'] ?? '');
                  $imgSrc = $img !== '' ? dz_public_url($img) : 'images/gambar_hiu.jpg';
                  $pageSlug = (string)($f['page_slug'] ?? '');
                  $linkInfo = $pageSlug !== '' ? dz_fauna_url($pageSlug) : 'galeri_fauna.php';
                ?>
                <div class="card">
                    <a href="<?= dz_e($linkInfo) ?>">
                        <img src="<?= dz_e($imgSrc) ?>" alt="<?= dz_e((string)$f['name']) ?>">
                    </a>
                    <div class="label"><?= dz_e((string)$f['name']) ?></div>
                    <div class="arrow">↗</div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>

<?php require_once __DIR__ . '/_inc/footer.php'; ?>
</body>
</html>
