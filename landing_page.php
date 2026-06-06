<?php
declare(strict_types=1);
require_once __DIR__ . '/_inc/init.php';
require_once __DIR__ . '/_inc/newsletter_handler.php';
dz_newsletter_state();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deepsea Zoo</title>

    <?php require_once __DIR__ . '/_inc/head_common.php'; ?>

    <style>
        /* ── Reset ────────────────────────────────────────── */
        *, *::before, *::after {
            margin: 0; padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #fff;
            font-family: 'Poppins', sans-serif;
        }

        /* ── Hero ────────────────────────────────────────── */
        .hero {
            height: 360px;
            background: url("images/gambar_homepage.png") center/cover no-repeat;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            padding-top: 90px;
            color: white;
        }

        .hero h1 { font-size: 36px; font-weight: 700; margin-bottom: 15px; }

        .search-box {
            display: flex;
            background: white;
            padding: 6px 14px;
            border-radius: 30px;
            gap: 10px;
            width: 260px;
            margin: 0 auto;
        }

        .search-box input { border: none; outline: none; width: 100%; font-family: inherit; }

        .search-box button {
            background: none; border: none;
            font-size: 18px; cursor: pointer;
        }

        /* ── Jelajahi / Slider ───────────────────────────── */
        .section { padding: 60px; margin-top: 10px; }

        .section-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 35px;
        }

        .section-header h2 { font-size: 24px; font-weight: 600; }

        .section-header p {
            font-size: 15px; color: #555;
            width: 260px; text-align: right; line-height: 1.5;
        }

        .slider-container {
            display: flex;
            overflow-x: auto;
            gap: 25px;
            scroll-snap-type: x mandatory;
            padding-bottom: 12px;
        }

        .slider-container::-webkit-scrollbar { height: 5px; }
        .slider-container::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }

        .card {
            width: 230px; flex: 0 0 auto;
            scroll-snap-align: start;
        }

        .card img { width: 100%; height: 160px; object-fit: cover; border-radius: 4px; }
        .card h3  { margin-top: 8px; font-size: 15px; }
        .card span { font-style: italic; color: #666; }

        /* ── Why Section ─────────────────────────────────── */
        .why-section { padding: 20px 60px 60px 60px; margin-top: 30px; }

        .why-wrapper { display: flex; gap: 80px; }

        .why-content { max-width: 500px; margin-top: 150px; }
        .why-title  { font-size: 26px; font-weight: 600; margin-bottom: 15px; }
        .why-desc   { font-size: 15px; line-height: 1.6; margin-bottom: 25px; }

        .why-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px 2px;
            row-gap: 30px;
            flex-grow: 1;
        }

        .why-card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0,0,0,.08);
            border: 1px solid #e8e8e8;
            height: 200px;
            width: 300px;
            max-width: 320px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }

        .why-icon { width: 30px; height: 30px; margin-bottom: 10px; font-size: 24px; }
        .why-card h4 { font-size: 15px; font-weight: 600; line-height: 1.5; margin-top: 0; }

        /* ── Fauna Section ───────────────────────────────── */
        .fauna-section {
            padding: 40px 60px 80px 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 40px;
        }

        .fauna-section img { width: 400px; height: 460px; object-fit: cover; }

        .fauna-text { max-width: 480px; }
        .fauna-text h2 { font-size: 26px; margin-bottom: 12px; }
        .fauna-text p  { line-height: 1.6; margin-bottom: 20px; }

        .fauna-text button {
            padding: 10px 26px;
            border-radius: 25px;
            border: 2px solid #1a2a3a;
            background: white;
            cursor: pointer;
            font-weight: 600;
            font-family: inherit;
            transition: background .15s ease, color .15s ease, transform .05s ease;
        }

        .fauna-text button:hover  { background: #1155cc; color: #fff; border-color: #1155cc; }
        .fauna-text button:active { transform: translateY(1px); }

        /* ── Responsive ──────────────────────────────────── */
        @media (max-width: 1024px) {
            .why-wrapper { flex-direction: column; gap: 30px; }
            .why-content { margin-top: 0; }
        }

        @media (max-width: 900px) {
            .section, .why-section, .fauna-section { padding: 40px 30px; }
        }

        @media (max-width: 768px) {
            .section, .why-section, .fauna-section { padding: 30px 20px; }
            .fauna-section { flex-direction: column; }
            .fauna-section img { width: 100%; height: 260px; }
            .why-grid { grid-template-columns: 1fr; }
            .why-card { width: 100%; max-width: 100%; height: auto; }
        }
    </style>
</head>
<body>

    <?php require_once __DIR__ . '/_inc/navbar.php'; ?>

    <!-- ── Hero ─────────────────────────────────────────── -->
    <section class="hero">
        <div>
            <h1>Temukan ragam fauna yang<br>menakjubkan</h1>
            <div class="search-box">
                <input type="text" placeholder="Cari">
                <button type="button">
                    <img src="images/logo_search.png" alt="Cari">
                </button>
            </div>
        </div>
    </section>

    <!-- ── Jelajahi / Slider ─────────────────────────────── -->
    <section class="section">
        <div class="section-header">
            <h2>Jelajahi</h2>
            <p>Jadilah bagian dari upaya menjaganya.</p>
        </div>

        <div class="slider-container">
            <?php
            try {
                $db = dz_db();
                $sliderData = $db->query(
                    'SELECT image_path, nama_fauna, nama_latin, link_url
                     FROM landing_slider ORDER BY urutan ASC, id DESC'
                )->fetchAll();
            } catch (Throwable) {
                $sliderData = [];
            }

            if (empty($sliderData)): ?>
                <div class="card">
                    <a href="galeri_fauna.php">
                        <img src="images/gambar_hiu.jpg" alt="Fauna">
                        <h3>Contoh <span>Tambahkan dari Admin</span></h3>
                    </a>
                </div>
            <?php else:
                foreach ($sliderData as $s):
                    $link  = (string)($s['link_url'] ?? 'galeri_fauna.php');
                    $img   = (string)($s['image_path'] ?? '');
                    $nama  = (string)($s['nama_fauna'] ?? '');
                    $latin = (string)($s['nama_latin'] ?? '');
            ?>
                <div class="card">
                    <a href="<?= dz_e($link) ?>">
                        <img src="<?= dz_e(dz_public_url($img)) ?>" alt="<?= dz_e($nama) ?>">
                        <h3><?= dz_e($nama) ?> <span><?= dz_e($latin) ?></span></h3>
                    </a>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </section>

    <!-- ── Why Section ───────────────────────────────────── -->
    <section class="why-section">
        <div class="why-wrapper">
            <div class="why-content">
                <h2 class="why-title">Mengapa Deepsea ada?</h2>
                <p class="why-desc">
                    Website kami berfungsi sebagai media informasi<br>
                    yang berisi informasi mengenai fauna<br>
                    yang berada di bawah laut.
                </p>
            </div>

            <div class="why-grid">
                <div class="why-card">
                    <img src="images/icon_buku1.png" class="why-icon" alt="Buku">
                    <h4>Menambah wawasan tentang fauna bawah laut</h4>
                </div>
                <div class="why-card">
                    <img src="images/icon_orang.png" class="why-icon" alt="Orang">
                    <h4>Menumbuhkan rasa ingin tahu serta kepedulian terhadap fauna bawah laut.</h4>
                </div>
                <div class="why-card">
                    <img src="images/icon_turtle.png" class="why-icon" alt="Penyu">
                    <h4>Mendorong kesadaran akan pentingnya menjaga keberagaman hayati laut</h4>
                </div>
                <div class="why-card">
                    <img src="images/icon_buku2.png" class="why-icon" alt="Buku 2">
                    <h4>Memberikan ruang pembelajaran yang menyenangkan</h4>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Fauna Section ─────────────────────────────────── -->
    <section class="fauna-section">
        <img src="images/gambar_ikan.jpg" alt="Fauna Bawah Laut">
        <div class="fauna-text">
            <h2>Fauna Bawah Laut</h2>
            <p>
                Fauna bawah laut adalah berbagai jenis hewan yang hidup di lingkungan perairan laut,
                mulai dari permukaan hingga dasar samudra. Keanekaragamannya sangat besar: ikan
                (tuna, hiu, kerapu), mamalia laut (paus, lumba-lumba), invertebrata (ubur-ubur,
                cumi-cumi, gurita, bintang laut), hingga terumbu karang.
                <br><br>
                Fauna ini dikelompokkan berdasarkan zona hidupnya — neritik (dekat pantai), pelagik
                (laut lepas), bentonik (dasar laut), hingga abisal (laut dalam dengan hewan unik
                seperti ikan berlampu).
            </p>
            <a href="galeri_fauna.php">
                <button type="button">Jelajahi</button>
            </a>
        </div>
    </section>

    <?php require_once __DIR__ . '/_inc/footer.php'; ?>

</body>
</html>