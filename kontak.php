<?php
declare(strict_types=1);

require_once __DIR__ . '/_inc/init.php';
require_once __DIR__ . '/../app/core/activity_log.php';
require_once __DIR__ . '/_inc/newsletter_handler.php';

dz_newsletter_state();

$contactSuccess = false;
$contactError = '';
$contactData = ['name' => '', 'email' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    $contactData['name'] = trim((string)($_POST['name'] ?? ''));
    $contactData['email'] = trim((string)($_POST['email'] ?? ''));
    $contactData['message'] = trim((string)($_POST['message'] ?? ''));

    if ($contactData['name'] === '' || $contactData['email'] === '' || $contactData['message'] === '') {
        $contactError = 'Semua bidang harus diisi.';
    } elseif (!filter_var($contactData['email'], FILTER_VALIDATE_EMAIL)) {
        $contactError = 'Masukkan email yang valid.';
    } else {
        try {
            $pdo = dz_db();
            $customerId = null;
            $stmtExisting = $pdo->prepare('SELECT id FROM customers WHERE email = :email LIMIT 1');
            $stmtExisting->execute([':email' => $contactData['email']]);
            $existing = $stmtExisting->fetch();
            if ($existing) {
                $customerId = (int)$existing['id'];
            }

            $stmt = $pdo->prepare('INSERT INTO messages (customer_id, name, email, subject, body) VALUES (:customer_id, :name, :email, :subject, :body)');
            $stmt->execute([
                ':customer_id' => $customerId,
                ':name' => $contactData['name'],
                ':email' => $contactData['email'],
                ':subject' => 'Pesan Kontak Website',
                ':body' => $contactData['message'],
            ]);
            $messageId = (int)$pdo->lastInsertId();

            ActivityLog::logUser(
                'message',
                'message',
                'Pengunjung mengirim pesan melalui halaman kontak',
                $messageId,
                $contactData['name']
            );

            header('Location: kontak.php?sent=1');
            exit;
        } catch (PDOException $e) {
            $contactError = 'Terjadi kesalahan saat mengirim pesan. Silakan coba lagi.';
        }
    }
}

$contactSuccess = isset($_GET['sent']) && $_GET['sent'] === '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hubungi Kami - Deepsea Zoo</title>
    <?php require_once __DIR__ . '/_inc/head_common.php'; ?>
    <style>
        body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    background-color: #fff;
    color: #0c1b33;
}



.body {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    background-color: #fff;
    color: #0c1b33;
}

/* === CONTACT SECTION === */
.contact {
    max-width: 1100px;
    margin: 60px auto;
    text-align: center;
}


.contact h2 {
    font-size: 1.8rem;
    margin-bottom: 50px;
    font-weight: 700;
}


.contact-container {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 60px;
}


/* === FORM === */
.contact-form {
    flex: 1;
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    justify-content: flex-start;
}


.form-group {
    display: flex;
    flex-direction: column;
    flex: 1 1 45%;
    text-align: left;
}


.form-group.full-width {
    flex: 1 1 100%;
}


label {
    margin-bottom: 6px;
    font-weight: 500;
}


input,
textarea {
    padding: 15px 16px; 
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 1rem;
    font-family: inherit;
}

textarea {
    resize: none;
    min-height: 250px;
}

.btn {
    background-color: #0c1b33;
    color: #fff;
    border: none;
    border-radius: 20px;
    padding: 10px 26px;
    font-size: 1rem;
    cursor: pointer;
    margin-top: 10px;
}


.btn:hover {
    background-color: #102855;
}


/* === IMAGE === */
.contact-image {
    flex-shrink: 0;
}


.contact-image img {
    width: 360px;
    height: auto;
    border-radius: 12px;
    object-fit: cover;
}

/* === RESPONSIVE === */
@media (max-width: 900px) {
    .contact-container {
    flex-direction: column;
    align-items: center;
    }


    .contact-image img {
    width: 100%;
    max-width: 400px;
    }


    .contact-form {
    width: 100%;
    }
}


    </style>
</head>
<body>
<?php require_once __DIR__ . '/_inc/navbar.php'; ?>

<section class="contact">
    <h2>Hubungi Kami Disini</h2>
    <div class="contact-container">
    <form class="contact-form" method="post" action="kontak.php">
        <?php if ($contactSuccess): ?>
            <p class="form-message form-message--success">Pesan Anda sudah terkirim. Terima kasih telah menghubungi kami.</p>
        <?php elseif ($contactError): ?>
            <p class="form-message form-message--error"><?= dz_e($contactError) ?></p>
        <?php endif; ?>
        <div class="form-group">
        <label for="name">Nama</label>
        <input type="text" id="name" name="name" placeholder="Ex. Jane Cooper" value="<?= dz_e($contactData['name']) ?>" required />
        </div>
        <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" placeholder="example@gmail.com" value="<?= dz_e($contactData['email']) ?>" required />
        </div>
        <div class="form-group full-width">
        <label for="message">Pesan anda</label>
        <textarea id="message" name="message" rows="6" required><?= dz_e($contactData['message']) ?></textarea>
        </div>
        <button type="submit" class="btn" name="contact_submit">Kirim Pesan</button>
        </form>
        <div class="contact-image">
        <img src="images/gambar_kontak.png" alt="Tim berdiskusi di perpustakaan" />
    </div>
    </div>
</section>
<?php require_once __DIR__ . '/_inc/footer.php'; ?>
</body>
</html>


