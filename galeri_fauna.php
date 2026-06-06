<?php
declare(strict_types=1);
require_once __DIR__ . '/_inc/init.php';
require_once __DIR__ . '/_inc/page_data.php';
require_once __DIR__ . '/_inc/newsletter_handler.php';
dz_newsletter_state();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deepsea Zoo - Eksplorasi Fauna</title>
    <?php require_once __DIR__ . '/_inc/head_common.php'; ?>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif; 
            background-color: #ffffff; 
            color: #0d1a26;
        }

        .main-content {
            padding: 20px;
        }


        .main-content h1 {
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 30px;
            color: #011530;
        }

        .card-container {
            display: flex;
            overflow-x: auto; 
            scroll-snap-type: x mandatory; 
            gap: 25px; 
            padding-bottom: 20px; 
        }

        .card-container::-webkit-scrollbar {
            height: 8px;
        }
        .card-container::-webkit-scrollbar-thumb {
            background-color: #ccc;
            border-radius: 10px;
        }
        .card-container::-webkit-scrollbar-track {
            background-color: #f0f4f8;
        }


        .card {
            flex: 0 0 300px; 
            width: 300px;
            background-color: #011530; 
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            scroll-snap-align: start; 
            color: white;
            min-height: 480px;
            display: flex;
            flex-direction: column;
        }

        .card img {
            width: 100%;
            height: 200px; 
            object-fit: cover; 
            display: block;
        }
        
        .card img[alt*="placeholder"] {
            background-color: #333;
            border: 2px dashed #aaa;
            color: #aaa;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            text-align: center;
        }

        .card-content {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .scientific-name {
            font-style: italic;
            font-weight: 400;
            font-size: 0.9rem;
            color: #ccc;
        }

        .card-description {
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .button {
            display: inline-block;
            background-color: #0077ff;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            text-align: center;
            transition: background-color 0.2s;
        }

        .button:hover {
            background-color: #005fcc;
            transform: translateY(-2px);
        }

        @media (min-width: 1024px) {
    .card-container {
        overflow-x: auto;         
        scroll-snap-type: x mandatory;
        display: flex;             
        gap: 25px;
    }

    .card {
        flex: 0 0 300px;           
    }
}
    </style>
</head>
<body class="site-layout">

    <?php require_once __DIR__ . '/_inc/navbar.php'; ?>

    <main class="main-content site-main">
        <br>
        <h1>Mari telusuri lebih dalam</h1>
        <br>

        <section class="card-container">
            <?php
              try {
                $db = dz_db();
                $listGroup = $db->query('SELECT id, name, latin_name, slug, short_description, cover_image FROM fauna_groups ORDER BY display_order ASC, name ASC')->fetchAll();
              } catch (Throwable $e) {
                $listGroup = [];
              }

              if (empty($listGroup)):
            ?>
              <div class="card">
                <img src="images/gambar_hiu.jpg" alt="">
                <div class="card-content">
                  <h2 class="card-title">Belum ada data <span class="scientific-name">Tambah dari Admin</span></h2>
                  <p class="card-description">Silakan isi kategori galeri fauna di admin dashboard.</p>
                  <a href="landing_page.php" class="button">Kembali</a>
                </div>
              </div>
            <?php else: ?>
              <?php foreach ($listGroup as $g): ?>
                <?php
                  $nama = (string)($g['name'] ?? '');
                  $latin = (string)($g['latin_name'] ?? '');
                  $slug = (string)($g['slug'] ?? '');
                  $desc = (string)($g['short_description'] ?? '');

                  try {
                    $stmt = $db->prepare('SELECT summary FROM fauna_group_descriptions WHERE fauna_group_id = :id ORDER BY display_order ASC, id ASC LIMIT 1');
                    $stmt->execute([':id' => (int)$g['id']]);
                    $rowDesc = $stmt->fetch();
                    if ($rowDesc && !empty($rowDesc['summary'])) $desc = (string)$rowDesc['summary'];
                  } catch (Throwable $e) {}

                  $cover = (string)($g['cover_image'] ?? '');
                  $imgFallback = $cover !== '' ? dz_public_url_cached($cover) : 'images/gambar_hiu.jpg';
                  if ($cover === '' && ($slug === 'ubur' || $slug === 'ubur-ubur')) $imgFallback = 'images/gambar_ubur-ubur.jpg';
                  if ($cover === '' && $slug === 'paus') $imgFallback = 'images/gambar_paus.jpg';

                  $urlGaleri = dz_gallery_url($slug);
                ?>
                <div class="card">
                  <img src="<?= dz_e($imgFallback) ?>" alt="">
                  <div class="card-content">
                    <h2 class="card-title"><?= dz_e($nama) ?> <span class="scientific-name"><?= dz_e($latin) ?></span></h2>
                    <p class="card-description"><?= dz_e($desc) ?></p>
                    <a href="<?= dz_e($urlGaleri) ?>" class="button">Lihat</a>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>

        </section>
    </main>

    <?php require_once __DIR__ . '/_inc/footer.php'; ?>
</body>
</html>
