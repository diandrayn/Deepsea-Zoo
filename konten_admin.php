<?php
declare(strict_types=1);

final class KontenAdminController
{
  public function artikelList(): void
  {
    $cariData = ListQuery::search();
    $kelompokId = ListQuery::groupId();
    $urutData = ListQuery::sort('terbaru');
    $halaman = ListQuery::page();

    $kondisi = [];
    $paramQ = [];
    if ($cariData !== '') {
      $like = ListQuery::searchLike(['a.title', 'a.slug'], $cariData);
      $kondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    if ($kelompokId !== '') {
      $kondisi[] = 'g.landing_slider_id = :gid';
      $paramQ[':gid'] = (int)$kelompokId;
    }
    $whereSql = empty($kondisi) ? '' : ('WHERE ' . implode(' AND ', $kondisi));
    $orderSql = match ($urutData) {
      'terlama' => 'ORDER BY COALESCE(a.published_at, a.created_at) ASC, a.id ASC',
      'az' => 'ORDER BY a.title ASC, a.id ASC',
      'za' => 'ORDER BY a.title DESC, a.id DESC',
      default => 'ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC',
    };

    $pdo = Database::pdo();
    $countStmt = $pdo->prepare(
      "SELECT COUNT(*) AS c
       FROM articles a
       LEFT JOIN fauna_groups g ON g.id = a.fauna_group_id
       $whereSql"
    );
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $stmt = $pdo->prepare(
      "SELECT a.id, a.title, a.slug, a.feature_image, a.published_at, g.name AS group_name
       FROM articles a
       LEFT JOIN fauna_groups g ON g.id = a.fauna_group_id
       $whereSql
       $orderSql
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    view('artikel/list', [
      'title' => 'Kelola Artikel',
      'activeNav' => 'articles',
      'rows' => $rows,
      'kelompokOptions' => ListQuery::fetchKelompokOptions(),
      'filters' => ListQuery::filtersArray($cariData, $urutData, $kelompokId),
      'paginator' => $paginator,
      'flash' => flash_get('artikel_flash'),
    ]);
  }

  public function newsletterKirimGet(): void
  {
    $articleId = (string)($_GET['article_id'] ?? '');
    $values = [
      'subject' => '',
      'body_html' => '',
      'article_id' => '',
    ];

    if (ctype_digit($articleId)) {
      $article = $this->fetchArticleForNewsletter((int)$articleId);
      if ($article) {
        $prefill = NewsletterMail::buildFromArticle($article);
        $values = [
          'subject' => $prefill['subject'],
          'body_html' => $prefill['body_html'],
          'article_id' => (string)$prefill['article_id'],
        ];
      }
    }

    view('pelanggan/newsletter', [
      'title' => 'Kirim Email',
      'activeNav' => 'customers',
      'values' => $values,
      'errors' => [],
      'subscriberCount' => NewsletterMail::subscriberCount(),
      'smtpConfigured' => NewsletterMail::isConfigured(),
    ]);
  }

  public function newsletterKirimPost(): void
  {
    csrf_verify();

    $subject = trim((string)($_POST['subject'] ?? ''));
    $bodyHtml = trim((string)($_POST['body_html'] ?? ''));
    $articleIdRaw = trim((string)($_POST['article_id'] ?? ''));
    $articleId = ctype_digit($articleIdRaw) ? (int)$articleIdRaw : null;

    $values = [
      'subject' => $subject,
      'body_html' => $bodyHtml,
      'article_id' => $articleIdRaw,
    ];
    $errors = $this->validateNewsletter($subject, $bodyHtml);

    if (!NewsletterMail::isConfigured()) {
      $errors['smtp'] = 'SMTP belum dikonfigurasi. Isi SMTP_USER, SMTP_PASS, dan SMTP_FROM_EMAIL di app/config/config.php.';
    }

    try {
      $recipients = NewsletterMail::fetchSubscriberEmails();
    } catch (Throwable $e) {
      $errors['recipients'] = $e->getMessage();
      $recipients = [];
    }

    if (empty($recipients) && !isset($errors['recipients'])) {
      $errors['recipients'] = 'Tidak ada pelanggan berlangganan. Tambahkan pelanggan melalui form newsletter di website (tabel customers).';
    }

    if (!empty($errors)) {
      view('pelanggan/newsletter', [
        'title' => 'Kirim Email',
        'activeNav' => 'customers',
        'values' => $values,
        'errors' => $errors,
        'subscriberCount' => count($recipients),
        'smtpConfigured' => NewsletterMail::isConfigured(),
      ]);
      return;
    }

    $pdo = Database::pdo();
    $logStmt = $pdo->prepare(
      'INSERT INTO newsletter_sends (subject, body_html, article_id, total_recipients, sent_count, failed_count, status, error_summary)
       VALUES (:subject, :body, :aid, :total, 0, 0, \'failed\', NULL)'
    );
    $logStmt->execute([
      ':subject' => $subject,
      ':body' => $bodyHtml,
      ':aid' => $articleId,
      ':total' => count($recipients),
    ]);
    $logId = (int)$pdo->lastInsertId();

    $result = NewsletterMail::sendToRecipients($subject, $bodyHtml, $recipients);
    $sent = (int)$result['sent'];
    $failed = (int)$result['failed'];
    $status = $failed === 0 ? 'sent' : ($sent > 0 ? 'partial' : 'failed');
    $errorSummary = empty($result['errors']) ? null : implode(' | ', $result['errors']);

    $updateLog = $pdo->prepare(
      'UPDATE newsletter_sends SET sent_count = :sent, failed_count = :failed, status = :status, error_summary = :err WHERE id = :id'
    );
    $updateLog->execute([
      ':sent' => $sent,
      ':failed' => $failed,
      ':status' => $status,
      ':err' => $errorSummary,
      ':id' => $logId,
    ]);

    ActivityLog::logAdmin(
      'create',
      'newsletter',
      'Admin mengirim newsletter ke pelanggan',
      $logId,
      $subject
    );

    if ($status === 'sent') {
      flash_set(
        'pelanggan_flash',
        'Email berhasil dikirim ke ' . $sent . ' pelanggan.',
        'success'
      );
    } elseif ($status === 'partial') {
      $partialMsg = 'Email terkirim ke ' . $sent . ' pelanggan, gagal ' . $failed . '.';
      if (!empty($errorSummary)) {
        $partialMsg .= ' Detail: ' . $errorSummary;
      }
      flash_set('pelanggan_flash', $partialMsg, 'error');
    } else {
      $failMsg = 'Email gagal dikirim. Periksa konfigurasi SMTP di app/config/config.php';
      if (!empty($errorSummary)) {
        $failMsg .= '. Detail: ' . $errorSummary;
      }
      flash_set('pelanggan_flash', $failMsg, 'error');
    }

    redirect(url('/?r=customers'));
  }

  public function artikelTambahGet(): void
  {
    view('artikel/form', [
      'title' => 'Tambah Artikel',
      'activeNav' => 'articles',
      'modeForm' => 'create',
      'groups' => $this->fetchArticleGroups(),
      'values' => [
        'title' => '',
        'content_html' => '',
        'feature_image' => '',
        'fauna_group_id' => '',
        'published_at' => date('Y-m-d'),
      ],
      'errors' => [],
    ]);
  }

  public function artikelTambahPost(): void
  {
    csrf_verify();
    $dataForm = $this->ambilDataFormArtikel();
    $errForm = $this->cekArtikel($dataForm);

    if (!empty($errForm)) {
      view('artikel/form', [
        'title' => 'Tambah Artikel',
        'activeNav' => 'articles',
        'modeForm' => 'create',
        'groups' => $this->fetchArticleGroups(),
        'values' => $dataForm,
        'errors' => $errForm,
      ]);
      return;
    }

    $featurePath = null;
    $uploadResult = $this->processFeatureImageUpload(null);
    if (isset($uploadResult['error'])) {
      $errForm['feature_image'] = $uploadResult['error'];
      view('artikel/form', [
        'title' => 'Tambah Artikel',
        'activeNav' => 'articles',
        'modeForm' => 'create',
        'groups' => $this->fetchArticleGroups(),
        'values' => $dataForm,
        'errors' => $errForm,
      ]);
      return;
    }
    if (array_key_exists('path', $uploadResult)) {
      $featurePath = $uploadResult['path'];
    }

    $pdo = Database::pdo();
    $slug = $this->uniqueArticleSlug($pdo, $dataForm['title']);
    $stmt = $pdo->prepare(
      'INSERT INTO articles (title, slug, content_html, feature_image, fauna_group_id, published_at)
       VALUES (:t, :s, :c, :img, :gid, :p)'
    );
    $stmt->execute([
      ':t' => $dataForm['title'],
      ':s' => $slug,
      ':c' => $dataForm['content_html'] ?: null,
      ':img' => $featurePath,
      ':gid' => $dataForm['fauna_group_id'] !== '' ? (int)$dataForm['fauna_group_id'] : null,
      ':p' => $this->dateToDb($dataForm['published_at']),
    ]);
    $newId = (int)$pdo->lastInsertId();

    ActivityLog::logAdmin('create', 'article', 'Admin menambahkan artikel baru', $newId, $dataForm['title']);

    flash_set('artikel_flash', 'Artikel berhasil ditambahkan.', 'success');
    redirect(url('/?r=articles_edit&id=' . $newId));
  }

  public function artikelEditGet(): void
  {
    $idArtikel = (string)($_GET['id'] ?? '');
    if (!ctype_digit($idArtikel)) redirect(url('/?r=articles'));

    $pdo = Database::pdo();
    $stmt = $pdo->prepare(
      'SELECT id, title, slug, content_html, feature_image, fauna_group_id, published_at FROM articles WHERE id = :id'
    );
    $stmt->execute([':id' => (int)$idArtikel]);
    $row = $stmt->fetch();
    if (!$row) redirect(url('/?r=articles'));

    view('artikel/form', [
      'title' => 'Edit Artikel',
      'activeNav' => 'articles',
      'modeForm' => 'edit',
      'groups' => $this->fetchArticleGroups(),
      'values' => [
        'id' => (string)$row['id'],
        'title' => (string)$row['title'],
        'content_html' => (string)($row['content_html'] ?? ''),
        'feature_image' => (string)($row['feature_image'] ?? ''),
        'fauna_group_id' => (string)($row['fauna_group_id'] ?? ''),
        'published_at' => !empty($row['published_at']) ? date('Y-m-d', strtotime((string)$row['published_at'])) : '',
      ],
      'errors' => [],
    ]);
  }

  public function artikelEditPost(): void
  {
    csrf_verify();
    $idArtikel = (string)($_POST['id'] ?? '');
    if (!ctype_digit($idArtikel)) redirect(url('/?r=articles'));

    $dataForm = $this->ambilDataFormArtikel();
    $dataForm['id'] = $idArtikel;
    $dataForm['feature_image'] = trim((string)($_POST['feature_image'] ?? ''));
    $errForm = $this->cekArtikel($dataForm, (int)$idArtikel);

    if (!empty($errForm)) {
      view('artikel/form', [
        'title' => 'Edit Artikel',
        'activeNav' => 'articles',
        'modeForm' => 'edit',
        'groups' => $this->fetchArticleGroups(),
        'values' => $dataForm,
        'errors' => $errForm,
      ]);
      return;
    }

    $featurePath = $dataForm['feature_image'] !== '' ? $dataForm['feature_image'] : null;
    $uploadResult = $this->processFeatureImageUpload($featurePath);
    if (isset($uploadResult['error'])) {
      $errForm['feature_image'] = $uploadResult['error'];
      view('artikel/form', [
        'title' => 'Edit Artikel',
        'activeNav' => 'articles',
        'modeForm' => 'edit',
        'groups' => $this->fetchArticleGroups(),
        'values' => $dataForm,
        'errors' => $errForm,
      ]);
      return;
    }
    if (array_key_exists('path', $uploadResult)) {
      $featurePath = $uploadResult['path'];
    }

    $pdo = Database::pdo();
    $slug = $this->uniqueArticleSlug($pdo, $dataForm['title'], (int)$idArtikel);
    $stmt = $pdo->prepare(
      'UPDATE articles SET title = :t, slug = :s, content_html = :c, feature_image = :img, fauna_group_id = :gid, published_at = :p WHERE id = :id'
    );
    $stmt->execute([
      ':id' => (int)$idArtikel,
      ':t' => $dataForm['title'],
      ':s' => $slug,
      ':c' => $dataForm['content_html'] ?: null,
      ':img' => $featurePath,
      ':gid' => $dataForm['fauna_group_id'] !== '' ? (int)$dataForm['fauna_group_id'] : null,
      ':p' => $this->dateToDb($dataForm['published_at']),
    ]);

    ActivityLog::logAdmin('update', 'article', 'Admin mengubah artikel', (int)$idArtikel, $dataForm['title']);

    flash_set('artikel_flash', 'Artikel berhasil diupdate.', 'success');
    redirect(url('/?r=articles_edit&id=' . $idArtikel));
  }

  public function artikelHapusPost(): void
  {
    csrf_verify();
    $idArtikel = (string)($_POST['id'] ?? '');
    if (!ctype_digit($idArtikel)) redirect(url('/?r=articles'));

    $pdo = Database::pdo();
    $nameStmt = $pdo->prepare('SELECT title, feature_image FROM articles WHERE id = :id');
    $nameStmt->execute([':id' => (int)$idArtikel]);
    $articleRow = $nameStmt->fetch();

    $stmt = $pdo->prepare('DELETE FROM articles WHERE id = :id');
    $stmt->execute([':id' => (int)$idArtikel]);

    if ($articleRow && !empty($articleRow['feature_image'])) {
      UploadHandler::unlinkStoredFile((string)$articleRow['feature_image']);
    }

    ActivityLog::logAdmin(
      'delete',
      'article',
      'Admin menghapus artikel',
      (int)$idArtikel,
      (string)($articleRow['title'] ?? '')
    );

    flash_set('artikel_flash', 'Artikel berhasil dihapus.', 'success');
    redirect(url('/?r=articles'));
  }

  public function pesanList(): void
  {
    $cariData = ListQuery::search();
    $statusData = ListQuery::status();
    $urutData = ListQuery::sort('terbaru');
    $halaman = ListQuery::page();

    $listKondisi = [];
    $paramQ = [];
    if ($cariData !== '') {
      $like = ListQuery::searchLike(['name', 'email', 'body'], $cariData);
      $listKondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    if ($statusData === 'unread') {
      $listKondisi[] = 'is_read = 0';
    } elseif ($statusData === 'read') {
      $listKondisi[] = 'is_read = 1';
    }
    $whereSql = empty($listKondisi) ? '' : 'WHERE ' . implode(' AND ', $listKondisi);
    $orderSql = 'ORDER BY ' . ListQuery::orderSql($urutData, 'name', 'created_at');

    $pdo = Database::pdo();
    $countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM messages $whereSql");
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $stmt = $pdo->prepare(
      "SELECT id, name, email, body, is_read, created_at
       FROM messages
       $whereSql
       $orderSql
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    view('pesan/list', [
      'title' => 'Pesan Masuk dari Pengunjung',
      'activeNav' => 'messages',
      'rows' => $rows,
      'filters' => ListQuery::filtersArray($cariData, $urutData, '', $statusData),
      'paginator' => $paginator,
      'flash' => flash_get('pesan_flash'),
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Pesan', 'url' => ''],
      ],
    ]);
  }

  public function pesanLihat(): void
  {
    $idPesan = (string)($_GET['id'] ?? '');
    if (!ctype_digit($idPesan)) redirect(url('/?r=messages'));

    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT id, name, email, subject, body, is_read, created_at FROM messages WHERE id = :id');
    $stmt->execute([':id' => (int)$idPesan]);
    $row = $stmt->fetch();
    if (!$row) redirect(url('/?r=messages'));

    $updateRead = $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = :id');
    $updateRead->execute([':id' => (int)$idPesan]);
    $row['is_read'] = 1;

    ActivityLog::logAdmin(
      'view',
      'message',
      'Admin membaca pesan dari pengunjung',
      (int)$idPesan,
      (string)($row['name'] ?? $row['email'] ?? 'Pengunjung')
    );

    view('pesan/show', [
      'title' => 'Detail Pesan',
      'activeNav' => 'messages',
      'dataPesan' => $row,
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Pesan', 'url' => url('/?r=messages')],
        ['label' => 'Detail', 'url' => ''],
      ],
    ]);
  }

  public function pesanHapusPost(): void
  {
    csrf_verify();
    $idPesan = (string)($_POST['id'] ?? '');
    if (!ctype_digit($idPesan)) redirect(url('/?r=messages'));

    $pdo = Database::pdo();
    $nameStmt = $pdo->prepare('SELECT name, email FROM messages WHERE id = :id');
    $nameStmt->execute([':id' => (int)$idPesan]);
    $msgRow = $nameStmt->fetch();

    $stmt = $pdo->prepare('DELETE FROM messages WHERE id = :id');
    $stmt->execute([':id' => (int)$idPesan]);

    ActivityLog::logAdmin(
      'delete',
      'message',
      'Admin menghapus pesan',
      (int)$idPesan,
      (string)($msgRow['name'] ?? $msgRow['email'] ?? 'Pengunjung')
    );

    flash_set('pesan_flash', 'Pesan berhasil dihapus.', 'success');
    redirect(url('/?r=messages'));
  }

  public function pelangganList(): void
  {
    $cariData = ListQuery::search();
    $statusData = ListQuery::status();
    $urutData = ListQuery::sort('terbaru');
    $halaman = ListQuery::page();

    $listKondisi = [];
    $paramQ = [];
    if ($cariData !== '') {
      $like = ListQuery::searchLike(['name', 'email'], $cariData);
      $listKondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    if ($statusData === 'aktif') {
      $listKondisi[] = 'subscribed = 1';
    } elseif ($statusData === 'off') {
      $listKondisi[] = 'subscribed = 0';
    }
    $whereSql = empty($listKondisi) ? '' : 'WHERE ' . implode(' AND ', $listKondisi);
    $orderSql = 'ORDER BY ' . ListQuery::orderSql($urutData, 'email', 'created_at');

    $pdo = Database::pdo();
    $countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM customers $whereSql");
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $stmt = $pdo->prepare(
      "SELECT id, email, subscribed, created_at
       FROM customers
       $whereSql
       $orderSql
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $nhPage = max(1, (int)($_GET['nhpage'] ?? 1));
    $newsletterHistory = $this->fetchNewsletterHistory($nhPage);

    view('pelanggan/list', [
      'title' => 'Kelola Pelanggan',
      'activeNav' => 'customers',
      'rows' => $rows,
      'filters' => ListQuery::filtersArray($cariData, $urutData, '', $statusData),
      'paginator' => $paginator,
      'flash' => flash_get('pelanggan_flash'),
      'subscriberCount' => NewsletterMail::subscriberCount(),
      'smtpConfigured' => NewsletterMail::isConfigured(),
      'newsletterRows' => $newsletterHistory['rows'],
      'newsletterPaginator' => $newsletterHistory['paginator'],
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Pelanggan', 'url' => ''],
      ],
    ]);
  }

  public function pelangganHapusPost(): void
  {
    csrf_verify();
    $idPelanggan = (string)($_POST['id'] ?? '');
    if (!ctype_digit($idPelanggan)) redirect(url('/?r=customers'));

    $pdo = Database::pdo();
    $nameStmt = $pdo->prepare('SELECT email FROM customers WHERE id = :id');
    $nameStmt->execute([':id' => (int)$idPelanggan]);
    $custRow = $nameStmt->fetch();

    $stmt = $pdo->prepare('DELETE FROM customers WHERE id = :id');
    $stmt->execute([':id' => (int)$idPelanggan]);

    ActivityLog::logAdmin(
      'delete',
      'customer',
      'Admin menghapus data pelanggan',
      (int)$idPelanggan,
      (string)($custRow['email'] ?? '')
    );

    flash_set('pelanggan_flash', 'Pelanggan berhasil dihapus.', 'success');
    redirect(url('/?r=customers'));
  }

  private function ambilDataFormArtikel(): array
  {
    $title = trim((string)($_POST['title'] ?? ''));
    return [
      'title' => $title,
      'slug' => slugify($title),
      'content_html' => trim((string)($_POST['content_html'] ?? '')),
      'published_at' => trim((string)($_POST['published_at'] ?? '')),
      'fauna_group_id' => (string)($_POST['fauna_group_id'] ?? ''),
    ];
  }

  private function cekArtikel(array $dataArtikel, ?int $ignoreId = null): array
  {
    $errForm = [];
    if (($dataArtikel['title'] ?? '') === '') $errForm['title'] = 'Judul artikel wajib diisi.';
    if (empty($dataArtikel['fauna_group_id']) || !ctype_digit((string)$dataArtikel['fauna_group_id'])) {
      $errForm['fauna_group_id'] = 'Kelompok wajib dipilih.';
    }

    if (($dataArtikel['published_at'] ?? '') !== '') {
      $cekDate = DateTime::createFromFormat('Y-m-d', (string)$dataArtikel['published_at']);
      if (!$cekDate || $cekDate->format('Y-m-d') !== (string)$dataArtikel['published_at']) {
        $errForm['published_at'] = 'Format tanggal harus YYYY-MM-DD.';
      }
    }

    if (empty($errForm) && ($dataArtikel['slug'] ?? '') === '') {
      $errForm['title'] = 'Judul artikel tidak valid untuk slug.';
    }

    return $errForm;
  }

  private function uniqueArticleSlug(PDO $pdo, string $title, ?int $ignoreId = null): string
  {
    $base = slugify($title);
    if ($base === '') $base = 'artikel';
    $candidate = $base;
    $n = 1;
    while (true) {
      $sql = 'SELECT id FROM articles WHERE slug = :slug';
      $params = [':slug' => $candidate];
      if ($ignoreId !== null) {
        $sql .= ' AND id <> :id';
        $params[':id'] = $ignoreId;
      }
      $stmt = $pdo->prepare($sql);
      $stmt->execute($params);
      if (!$stmt->fetch()) return $candidate;
      $candidate = $base . '-' . (++$n);
    }
  }

  private function fetchArticleGroups(): array
  {
    try {
      return Database::pdo()->query('SELECT id, name FROM fauna_groups ORDER BY name ASC')->fetchAll();
    } catch (Throwable) {
      return [];
    }
  }

  private function dateToDb(string $tanggal): ?string
  {
    if ($tanggal === '') return null;
    return $tanggal . ' 00:00:00';
  }

  /** @return array{rows: array<int, array<string, mixed>>, paginator: Paginator} */
  private function fetchNewsletterHistory(int $page): array
  {
    try {
      $pdo = Database::pdo();
      $total = (int)$pdo->query('SELECT COUNT(*) AS c FROM newsletter_sends')->fetch()['c'];
      $paginator = new Paginator($page, 5, $total);

      $stmt = $pdo->prepare(
        'SELECT id, subject, total_recipients, sent_count, failed_count, status, created_at
         FROM newsletter_sends
         ORDER BY created_at DESC
         LIMIT :limit OFFSET :offset'
      );
      $stmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
      $stmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
      $stmt->execute();

      return ['rows' => $stmt->fetchAll(), 'paginator' => $paginator];
    } catch (Throwable) {
      return ['rows' => [], 'paginator' => new Paginator(1, 5, 0)];
    }
  }

  private function fetchArticleForNewsletter(int $id): ?array
  {
    $stmt = Database::pdo()->prepare(
      'SELECT a.id, a.title, a.slug, a.content_html, a.feature_image, a.published_at, g.name AS group_name
       FROM articles a
       LEFT JOIN fauna_groups g ON g.id = a.fauna_group_id
       WHERE a.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
  }

  /** @return array<string, string> */
  private function validateNewsletter(string $subject, string $bodyHtml): array
  {
    $errors = [];
    if ($subject === '') {
      $errors['subject'] = 'Subject email wajib diisi.';
    } elseif (mb_strlen($subject) > 255) {
      $errors['subject'] = 'Subject email maksimal 255 karakter.';
    }

    $plain = trim(strip_tags($bodyHtml));
    if ($plain === '' && !preg_match('/<img\b/i', $bodyHtml)) {
      $errors['body_html'] = 'Isi email wajib diisi.';
    }

    return $errors;
  }

  /**
   * @return array{error?: string, path?: ?string}
   */
  private function processFeatureImageUpload(?string $currentPath): array
  {
    if (UploadHandler::postBodyExceededLimit()) {
      return [
        'error' => 'Ukuran total form melebihi batas server (post_max_size). Kurangi ukuran gambar atau naikkan post_max_size / upload_max_filesize di php.ini.',
      ];
    }

    if (!UploadHandler::hasUploadedFile('feature_image_file')) {
      return [];
    }

    $upload = UploadHandler::saveImage(
      $_FILES['feature_image_file'],
      UploadHandler::publicRootAbs() . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'articles'
    );
    if (!$upload['ok']) {
      return ['error' => (string)$upload['error']];
    }

    if ($currentPath !== null && $currentPath !== '') {
      UploadHandler::unlinkStoredFile($currentPath);
    }

    return ['path' => 'assets/uploads/articles/' . (string)$upload['filename']];
  }
}