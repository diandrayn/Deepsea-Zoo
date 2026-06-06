<?php
declare(strict_types=1);

final class FaunaController
{
  public function overview(): void
  {
    view('fauna/index', [
      'title' => 'Kelola Fauna',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
      ],
    ]);
  }

  public function faunaIndex(): void
  {
    $cariFauna = ListQuery::search();
    $kelompokId = ListQuery::groupId();
    $urut = ListQuery::sort('az');
    $halaman = ListQuery::page();

    $listKelompok = ListQuery::fetchKelompokOptions();

    $kondisi = [];
    $paramQ = [];
    if ($cariFauna !== '') {
      $like = ListQuery::searchLike(['f.name', 'f.code', 'f.latin_name'], $cariFauna);
      $kondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    if ($kelompokId !== '') {
      $kondisi[] = 'g.landing_slider_id = :gid';
      $paramQ[':gid'] = (int)$kelompokId;
    }

    $orderBy = ListQuery::orderSql($urut, 'name', 'created_at', 'f');
    $whereSql = empty($kondisi) ? '' : ('WHERE ' . implode(' AND ', $kondisi));

    $pdo = Database::pdo();
    $countStmt = $pdo->prepare(
      "SELECT COUNT(*) AS c FROM fauna f JOIN fauna_groups g ON g.id = f.fauna_group_id $whereSql"
    );
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];

    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $listStmt = $pdo->prepare(
      "SELECT f.id, f.code, f.name, f.latin_name, f.thumbnail_image, g.name AS group_name
       FROM fauna f
       JOIN fauna_groups g ON g.id = f.fauna_group_id
       $whereSql
       ORDER BY $orderBy
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $listStmt->bindValue($k, $v);
    $listStmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    view('fauna/list', [
      'title' => 'Kelola Fauna',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
        ['label' => 'Daftar Fauna', 'url' => url('/?r=fauna_list')],
      ],
      'rows' => $rows,
      'kelompokOptions' => $listKelompok,
      'filters' => ListQuery::filtersArray($cariFauna, $urut, $kelompokId),
      'paginator' => $paginator,
      'flash' => flash_get('fauna_flash'),
    ]);
  }

  public function faunaCreateGet(): void
  {
    view('fauna/form', [
      'title' => 'Tambah Jenis Fauna',
      'activeNav' => 'fauna',
      'groups' => $this->fetchGroups(),
      'mode' => 'create',
      'values' => [
        'name' => '',
        'latin_name' => '',
        'fauna_group_id' => '',
        'thumbnail_image' => '',
      ],
      'errors' => [],
    ]);
  }

  public function faunaCreatePost(): void
  {
    csrf_verify();

    $dataFauna = [
      'name' => trim((string)($_POST['name'] ?? '')),
      'latin_name' => trim((string)($_POST['latin_name'] ?? '')),
      'fauna_group_id' => (string)($_POST['fauna_group_id'] ?? ''),
    ];
    $errForm = $this->validateJenisFauna($dataFauna);

    if (!empty($errForm)) {
      view('fauna/form', [
        'title' => 'Tambah Jenis Fauna',
        'activeNav' => 'fauna',
        'groups' => $this->fetchGroups(),
        'mode' => 'create',
        'values' => $dataFauna,
        'errors' => $errForm,
      ]);
      return;
    }

    $thumbPath = null;
    if (!empty($_FILES['thumbnail']) && (int)($_FILES['thumbnail']['error'] ?? 0) !== UPLOAD_ERR_NO_FILE) {
      $upload = UploadHandler::saveImage(
        $_FILES['thumbnail'],
        __DIR__ . '/../../public/assets/uploads/fauna_thumb'
      );
      if (!$upload['ok']) {
        $errForm['thumbnail'] = (string)$upload['error'];
        view('fauna/form', [
          'title' => 'Tambah Jenis Fauna',
          'activeNav' => 'fauna',
          'groups' => $this->fetchGroups(),
          'mode' => 'create',
          'values' => $dataFauna,
          'errors' => $errForm,
        ]);
        return;
      }
      $thumbPath = 'assets/uploads/fauna_thumb/' . (string)$upload['filename'];
    }

    $dataDb = Database::pdo();
    $code = generate_fauna_code($dataDb);
    $slug = $this->uniqueFaunaSlug($dataDb, $dataFauna['name']);

    $stmt = $dataDb->prepare(
      'INSERT INTO fauna (code, name, latin_name, page_slug, fauna_group_id, thumbnail_image, status)
       VALUES (:code, :name, :latin, :slug, :gid, :thumb, :st)'
    );
    $stmt->execute([
      ':code' => $code,
      ':name' => $dataFauna['name'],
      ':latin' => $dataFauna['latin_name'] ?: null,
      ':slug' => $slug,
      ':gid' => (int)$dataFauna['fauna_group_id'],
      ':thumb' => $thumbPath,
      ':st' => 'AMAN',
    ]);

    $newId = (int)$dataDb->lastInsertId();
    ActivityLog::logAdmin('create', 'fauna', 'Admin menambahkan jenis fauna', $newId, $dataFauna['name']);

    flash_set('fauna_flash', 'Jenis fauna berhasil ditambahkan.', 'success');
    redirect(url('/?r=fauna_list'));
  }

  public function faunaEditGet(): void
  {
    $id = (string)($_GET['id'] ?? '');
    if (!ctype_digit($id)) {
      redirect(url('/?r=fauna_list'));
    }
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT id, code, name, latin_name, page_slug, short_description, thumbnail_image, fauna_group_id, status FROM fauna WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);
    $row = $stmt->fetch();
    if (!$row) redirect(url('/?r=fauna_list'));

    view('fauna/form', [
      'title' => 'Edit Jenis Fauna',
      'activeNav' => 'fauna',
      'groups' => $this->fetchGroups(),
      'mode' => 'edit',
      'values' => [
        'id' => (string)$row['id'],
        'name' => (string)$row['name'],
        'latin_name' => (string)($row['latin_name'] ?? ''),
        'thumbnail_image' => (string)($row['thumbnail_image'] ?? ''),
        'fauna_group_id' => (string)$row['fauna_group_id'],
      ],
      'errors' => [],
    ]);
  }

  public function faunaEditPost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_list'));

    $values = [
      'id' => $id,
      'name' => trim((string)($_POST['name'] ?? '')),
      'latin_name' => trim((string)($_POST['latin_name'] ?? '')),
      'fauna_group_id' => (string)($_POST['fauna_group_id'] ?? ''),
      'thumbnail_image' => trim((string)($_POST['thumbnail_image'] ?? '')),
    ];
    $errors = $this->validateJenisFauna($values);

    if (!empty($errors)) {
      view('fauna/form', [
        'title' => 'Edit Jenis Fauna',
        'activeNav' => 'fauna',
        'groups' => $this->fetchGroups(),
        'mode' => 'edit',
        'values' => $values,
        'errors' => $errors,
      ]);
      return;
    }

    $thumbPath = $values['thumbnail_image'] ?: null;
    if (!empty($_FILES['thumbnail']) && (int)($_FILES['thumbnail']['error'] ?? 0) !== UPLOAD_ERR_NO_FILE) {
      $upload = UploadHandler::saveImage(
        $_FILES['thumbnail'],
        __DIR__ . '/../../public/assets/uploads/fauna_thumb'
      );
      if (!$upload['ok']) {
        $errors['thumbnail'] = (string)$upload['error'];
        view('fauna/form', [
          'title' => 'Edit Jenis Fauna',
          'activeNav' => 'fauna',
          'groups' => $this->fetchGroups(),
          'mode' => 'edit',
          'values' => $values,
          'errors' => $errors,
        ]);
        return;
      }

      if (!empty($thumbPath)) {
        $absOld = __DIR__ . '/../../public/' . ltrim((string)$thumbPath, '/');
        if (is_file($absOld)) @unlink($absOld);
      }

      $thumbPath = 'assets/uploads/fauna_thumb/' . (string)$upload['filename'];
    }

    $pdo = Database::pdo();
    $slug = $this->uniqueFaunaSlug($pdo, $values['name'], (int)$id);
    $stmt = $pdo->prepare(
      'UPDATE fauna
       SET name = :name, latin_name = :latin, page_slug = :slug,
           fauna_group_id = :gid, thumbnail_image = :thumb
       WHERE id = :id'
    );
    $stmt->execute([
      ':id' => (int)$id,
      ':name' => $values['name'],
      ':latin' => $values['latin_name'] ?: null,
      ':slug' => $slug,
      ':gid' => (int)$values['fauna_group_id'],
      ':thumb' => $thumbPath,
    ]);

    ActivityLog::logAdmin('update', 'fauna', 'Admin mengubah jenis fauna', (int)$id, $values['name']);

    flash_set('fauna_flash', 'Jenis fauna berhasil diperbarui.', 'success');
    redirect(url('/?r=fauna_list'));
  }

  public function faunaDeletePost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_list'));

    $pdo = Database::pdo();
    $nameStmt = $pdo->prepare('SELECT name FROM fauna WHERE id = :id');
    $nameStmt->execute([':id' => (int)$id]);
    $faunaRow = $nameStmt->fetch();

    $stmt = $pdo->prepare('DELETE FROM fauna WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);

    ActivityLog::logAdmin('delete', 'fauna', 'Admin menghapus fauna', (int)$id, (string)($faunaRow['name'] ?? ''));

    flash_set('fauna_flash', 'Fauna berhasil dihapus.', 'success');
    redirect(url('/?r=fauna_list'));
  }

  public function groupsIndex(): void
  {
    $cari = ListQuery::search();
    $urut = ListQuery::sort('terbaru');
    $halaman = ListQuery::page();

    $kondisi = [];
    $paramQ = [];
    if ($cari !== '') {
      $like = ListQuery::searchLike(['nama_fauna', 'nama_latin'], $cari);
      $kondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    $orderBy = match ($urut) {
      'terlama' => 'created_at ASC, id ASC',
      'az' => 'nama_fauna ASC, id ASC',
      'za' => 'nama_fauna DESC, id DESC',
      default => 'created_at DESC, id DESC',
    };
    $whereSql = empty($kondisi) ? '' : ('WHERE ' . implode(' AND ', $kondisi));

    $dataDb = Database::pdo();
    $countStmt = $dataDb->prepare("SELECT COUNT(*) AS c FROM landing_slider $whereSql");
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $listStmt = $dataDb->prepare(
      "SELECT id, image_path, nama_fauna, nama_latin, urutan, created_at
       FROM landing_slider
       $whereSql
       ORDER BY $orderBy
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $listStmt->bindValue($k, $v);
    $listStmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    view('fauna/groups_list', [
      'title' => 'Kelola Kelompok',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
        ['label' => 'Kelola Kelompok', 'url' => ''],
      ],
      'rows' => $rows,
      'filters' => ListQuery::filtersArray($cari, $urut),
      'paginator' => $paginator,
      'flash' => flash_get('groups_flash'),
    ]);
  }

  public function groupsCreateGet(): void
  {
    view('fauna/groups_form', [
      'title' => 'Tambah Kelompok',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
        ['label' => 'Kelola Kelompok', 'url' => url('/?r=fauna_groups')],
        ['label' => 'Tambah', 'url' => ''],
      ],
      'mode' => 'create',
      'values' => ['image_path' => '', 'nama_fauna' => '', 'nama_latin' => '', 'urutan' => '1'],
      'errors' => [],
    ]);
  }

  public function groupsCreatePost(): void
  {
    csrf_verify();
    $dataSlider = [
      'nama_fauna' => trim((string)($_POST['nama_fauna'] ?? '')),
      'nama_latin' => trim((string)($_POST['nama_latin'] ?? '')),
      'urutan' => (string)($_POST['urutan'] ?? '1'),
    ];
    $errors = $this->validateSlider($dataSlider, false);
    if (!empty($errors)) {
      view('fauna/groups_form', [
        'title' => 'Tambah Kelompok',
        'activeNav' => 'fauna',
        'breadcrumbs' => [
          ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
          ['label' => 'Fauna', 'url' => url('/?r=fauna')],
          ['label' => 'Kelola Kelompok', 'url' => url('/?r=fauna_groups')],
          ['label' => 'Tambah', 'url' => ''],
        ],
        'mode' => 'create',
        'values' => $dataSlider,
        'errors' => $errors,
      ]);
      return;
    }

    if (empty($_FILES['gambar']) || (int)($_FILES['gambar']['error'] ?? 0) === UPLOAD_ERR_NO_FILE) {
      $errors['gambar'] = 'Gambar wajib diupload.';
      view('fauna/groups_form', [
        'title' => 'Tambah Kelompok',
        'activeNav' => 'fauna',
        'breadcrumbs' => [
          ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
          ['label' => 'Fauna', 'url' => url('/?r=fauna')],
          ['label' => 'Kelola Kelompok', 'url' => url('/?r=fauna_groups')],
          ['label' => 'Tambah', 'url' => ''],
        ],
        'mode' => 'create',
        'values' => $dataSlider,
        'errors' => $errors,
      ]);
      return;
    }

    $upload = UploadHandler::saveImage(
      $_FILES['gambar'],
      __DIR__ . '/../../public/assets/uploads/slider',
      ['image/jpeg', 'image/png', 'image/webp'],
      UploadHandler::MAX_BYTES
    );
    if (!$upload['ok']) {
      $errors['gambar'] = (string)$upload['error'];
      view('fauna/groups_form', [
        'title' => 'Tambah Kelompok',
        'activeNav' => 'fauna',
        'breadcrumbs' => [
          ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
          ['label' => 'Fauna', 'url' => url('/?r=fauna')],
          ['label' => 'Kelola Kelompok', 'url' => url('/?r=fauna_groups')],
          ['label' => 'Tambah', 'url' => ''],
        ],
        'mode' => 'create',
        'values' => $dataSlider,
        'errors' => $errors,
      ]);
      return;
    }

    $dataDb = Database::pdo();
    $stmt = $dataDb->prepare(
      'INSERT INTO landing_slider (image_path, nama_fauna, nama_latin, urutan)
       VALUES (:img, :nf, :nl, :u)'
    );
    $stmt->execute([
      ':img' => 'assets/uploads/slider/' . (string)$upload['filename'],
      ':nf' => $dataSlider['nama_fauna'],
      ':nl' => $dataSlider['nama_latin'] ?: null,
      ':u' => (int)$dataSlider['urutan'],
    ]);

    $newId = (int)$dataDb->lastInsertId();
    ActivityLog::logAdmin('create', 'landing_slider', 'Admin menambahkan item slider landing page', $newId, $dataSlider['nama_fauna']);

    flash_set('groups_flash', 'Data slider berhasil ditambahkan.', 'success');
    redirect(url('/?r=fauna_groups'));
  }

  public function groupsEditGet(): void
  {
    $id = (string)($_GET['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_groups'));
    $dataDb = Database::pdo();
    $stmt = $dataDb->prepare('SELECT id, image_path, nama_fauna, nama_latin, urutan FROM landing_slider WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);
    $row = $stmt->fetch();
    if (!$row) redirect(url('/?r=fauna_groups'));

    view('fauna/groups_form', [
      'title' => 'Edit Kelompok',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
        ['label' => 'Kelola Kelompok', 'url' => url('/?r=fauna_groups')],
        ['label' => 'Edit', 'url' => ''],
      ],
      'mode' => 'edit',
      'values' => [
        'id' => (string)$row['id'],
        'image_path' => (string)$row['image_path'],
        'nama_fauna' => (string)$row['nama_fauna'],
        'nama_latin' => (string)($row['nama_latin'] ?? ''),
        'urutan' => (string)$row['urutan'],
      ],
      'errors' => [],
    ]);
  }

  public function groupsEditPost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_groups'));

    $dataSlider = [
      'id' => $id,
      'nama_fauna' => trim((string)($_POST['nama_fauna'] ?? '')),
      'nama_latin' => trim((string)($_POST['nama_latin'] ?? '')),
      'urutan' => (string)($_POST['urutan'] ?? '1'),
      'image_path' => trim((string)($_POST['image_path'] ?? '')),
    ];
    $errors = $this->validateSlider($dataSlider, true);
    if (!empty($errors)) {
      view('fauna/groups_form', [
        'title' => 'Edit Kelompok',
        'activeNav' => 'fauna',
        'breadcrumbs' => [
          ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
          ['label' => 'Fauna', 'url' => url('/?r=fauna')],
          ['label' => 'Kelola Kelompok', 'url' => url('/?r=fauna_groups')],
          ['label' => 'Edit', 'url' => ''],
        ],
        'mode' => 'edit',
        'values' => $dataSlider,
        'errors' => $errors,
      ]);
      return;
    }

    $imgPath = $dataSlider['image_path'];
    if (!empty($_FILES['gambar']) && (int)($_FILES['gambar']['error'] ?? 0) !== UPLOAD_ERR_NO_FILE) {
      $upload = UploadHandler::saveImage(
        $_FILES['gambar'],
        __DIR__ . '/../../public/assets/uploads/slider',
        ['image/jpeg', 'image/png', 'image/webp'],
        UploadHandler::MAX_BYTES
      );
      if (!$upload['ok']) {
        $errors['gambar'] = (string)$upload['error'];
        view('fauna/groups_form', [
          'title' => 'Edit Kelompok',
          'activeNav' => 'fauna',
          'breadcrumbs' => [
            ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
            ['label' => 'Fauna', 'url' => url('/?r=fauna')],
            ['label' => 'Kelola Kelompok', 'url' => url('/?r=fauna_groups')],
            ['label' => 'Edit', 'url' => ''],
          ],
          'mode' => 'edit',
          'values' => $dataSlider,
          'errors' => $errors,
        ]);
        return;
      }

      // hapus file lama kalau ada
      if ($imgPath !== '') {
        $absOld = __DIR__ . '/../../public/' . ltrim($imgPath, '/');
        if (is_file($absOld)) @unlink($absOld);
      }

      $imgPath = 'assets/uploads/slider/' . (string)$upload['filename'];
    }

    $dataDb = Database::pdo();
    $stmt = $dataDb->prepare(
      'UPDATE landing_slider
       SET image_path = :img, nama_fauna = :nf, nama_latin = :nl, urutan = :u
       WHERE id = :id'
    );
    $stmt->execute([
      ':id' => (int)$id,
      ':img' => $imgPath,
      ':nf' => $dataSlider['nama_fauna'],
      ':nl' => $dataSlider['nama_latin'] ?: null,
      ':u' => (int)$dataSlider['urutan'],
    ]);

    ActivityLog::logAdmin('update', 'landing_slider', 'Admin mengubah item slider landing page', (int)$id, $dataSlider['nama_fauna']);

    flash_set('groups_flash', 'Data slider berhasil diperbarui.', 'success');
    redirect(url('/?r=fauna_groups'));
  }

  public function groupsDeletePost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_groups'));
    $dataDb = Database::pdo();
    $stmt = $dataDb->prepare('SELECT image_path, nama_fauna FROM landing_slider WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);
    $row = $stmt->fetch();

    $del = $dataDb->prepare('DELETE FROM landing_slider WHERE id = :id');
    $del->execute([':id' => (int)$id]);

    if ($row && !empty($row['image_path'])) {
      $abs = __DIR__ . '/../../public/' . ltrim((string)$row['image_path'], '/');
      if (is_file($abs)) @unlink($abs);
    }

    ActivityLog::logAdmin('delete', 'landing_slider', 'Admin menghapus item slider landing page', (int)$id, (string)($row['nama_fauna'] ?? ''));

    flash_set('groups_flash', 'Data slider berhasil dihapus.', 'success');
    redirect(url('/?r=fauna_groups'));
  }

  public function groupDescriptionsIndex(): void
  {
    $cari = ListQuery::search();
    $kelompokId = ListQuery::groupId();
    $urut = ListQuery::sort('az');
    $halaman = ListQuery::page();

    $kondisi = [];
    $paramQ = [];
    if ($cari !== '') {
      $like = ListQuery::searchLike(['d.summary', 'g.name'], $cari);
      $kondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    if ($kelompokId !== '') {
      $kondisi[] = 'g.landing_slider_id = :gid';
      $paramQ[':gid'] = (int)$kelompokId;
    }
    $orderBy = match ($urut) {
      'terlama' => 'd.created_at ASC, d.id ASC',
      'za' => 'g.name DESC, d.display_order ASC',
      'terbaru' => 'd.created_at DESC, d.id DESC',
      default => 'g.name ASC, d.display_order ASC',
    };
    $whereSql = empty($kondisi) ? '' : ('WHERE ' . implode(' AND ', $kondisi));

    $pdo = Database::pdo();
    $countStmt = $pdo->prepare(
      "SELECT COUNT(*) AS c
       FROM fauna_group_descriptions d
       JOIN fauna_groups g ON g.id = d.fauna_group_id
       $whereSql"
    );
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $listStmt = $pdo->prepare(
      "SELECT d.id, d.fauna_group_id, d.display_order, LEFT(d.summary, 100) AS summary_snippet, g.name AS group_name
       FROM fauna_group_descriptions d
       JOIN fauna_groups g ON g.id = d.fauna_group_id
       $whereSql
       ORDER BY $orderBy
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $listStmt->bindValue($k, $v);
    $listStmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    view('fauna/kelola_desk_kel', [
      'title' => 'Kelola Deskripsi Kelompok',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
        ['label' => 'Deskripsi Kelompok', 'url' => ''],
      ],
      'rows' => $rows,
      'kelompokOptions' => ListQuery::fetchKelompokOptions(),
      'filters' => ListQuery::filtersArray($cari, $urut, $kelompokId),
      'paginator' => $paginator,
      'flash' => flash_get('group_desc_flash'),
    ]);
  }

  public function groupDescriptionsCreateGet(): void
  {
    view('fauna/group_desc_form', [
      'title' => 'Tambah Deskripsi Kelompok',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
        ['label' => 'Deskripsi Kelompok', 'url' => url('/?r=fauna_group_descriptions')],
        ['label' => 'Tambah', 'url' => ''],
      ],
      'groups' => $this->fetchGroups(),
      'mode' => 'create',
      'values' => ['fauna_group_id' => '', 'display_order' => '1', 'summary' => ''],
      'errors' => [],
    ]);
  }

  public function groupDescriptionsCreatePost(): void
  {
    csrf_verify();
    $values = [
      'fauna_group_id' => (string)($_POST['fauna_group_id'] ?? ''),
      'display_order' => (string)($_POST['display_order'] ?? '1'),
      'summary' => trim((string)($_POST['summary'] ?? '')),
    ];
    $errors = $this->validateGroupDesc($values);
    if (!empty($errors)) {
      view('fauna/group_desc_form', [
        'title' => 'Tambah Deskripsi Kelompok',
        'activeNav' => 'fauna',
        'breadcrumbs' => [
          ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
          ['label' => 'Fauna', 'url' => url('/?r=fauna')],
          ['label' => 'Deskripsi Kelompok', 'url' => url('/?r=fauna_group_descriptions')],
          ['label' => 'Tambah', 'url' => ''],
        ],
        'groups' => $this->fetchGroups(),
        'mode' => 'create',
        'values' => $values,
        'errors' => $errors,
      ]);
      return;
    }

    $pdo = Database::pdo();
    $stmt = $pdo->prepare(
      'INSERT INTO fauna_group_descriptions (fauna_group_id, summary, display_order) VALUES (:gid, :sum, :ord)'
    );
    $stmt->execute([
      ':gid' => (int)$values['fauna_group_id'],
      ':sum' => $values['summary'],
      ':ord' => (int)$values['display_order'],
    ]);
    $newId = (int)$pdo->lastInsertId();
    ActivityLog::logAdmin('create', 'fauna_group_description', 'Admin menambahkan deskripsi kelompok fauna', $newId, mb_substr($values['summary'], 0, 80));
    flash_set('group_desc_flash', 'Deskripsi kelompok berhasil ditambahkan.', 'success');
    redirect(url('/?r=fauna_group_descriptions'));
  }

  public function groupDescriptionsEditGet(): void
  {
    $id = (string)($_GET['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_group_descriptions'));
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT id, fauna_group_id, summary, display_order FROM fauna_group_descriptions WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);
    $row = $stmt->fetch();
    if (!$row) redirect(url('/?r=fauna_group_descriptions'));

    view('fauna/group_desc_form', [
      'title' => 'Edit Deskripsi Kelompok',
      'activeNav' => 'fauna',
      'breadcrumbs' => [
        ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
        ['label' => 'Fauna', 'url' => url('/?r=fauna')],
        ['label' => 'Deskripsi Kelompok', 'url' => url('/?r=fauna_group_descriptions')],
        ['label' => 'Edit', 'url' => ''],
      ],
      'groups' => $this->fetchGroups(),
      'mode' => 'edit',
      'values' => [
        'id' => (string)$row['id'],
        'fauna_group_id' => (string)$row['fauna_group_id'],
        'display_order' => (string)$row['display_order'],
        'summary' => (string)$row['summary'],
      ],
      'errors' => [],
    ]);
  }

  public function groupDescriptionsEditPost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_group_descriptions'));

    $values = [
      'id' => $id,
      'fauna_group_id' => (string)($_POST['fauna_group_id'] ?? ''),
      'display_order' => (string)($_POST['display_order'] ?? '1'),
      'summary' => trim((string)($_POST['summary'] ?? '')),
    ];
    $errors = $this->validateGroupDesc($values);
    if (!empty($errors)) {
      view('fauna/group_desc_form', [
        'title' => 'Edit Deskripsi Kelompok',
        'activeNav' => 'fauna',
        'breadcrumbs' => [
          ['label' => 'Beranda', 'url' => url('/?r=dashboard')],
          ['label' => 'Fauna', 'url' => url('/?r=fauna')],
          ['label' => 'Deskripsi Kelompok', 'url' => url('/?r=fauna_group_descriptions')],
          ['label' => 'Edit', 'url' => ''],
        ],
        'groups' => $this->fetchGroups(),
        'mode' => 'edit',
        'values' => $values,
        'errors' => $errors,
      ]);
      return;
    }

    $pdo = Database::pdo();
    $stmt = $pdo->prepare(
      'UPDATE fauna_group_descriptions SET fauna_group_id = :gid, summary = :sum, display_order = :ord WHERE id = :id'
    );
    $stmt->execute([
      ':id' => (int)$id,
      ':gid' => (int)$values['fauna_group_id'],
      ':sum' => $values['summary'],
      ':ord' => (int)$values['display_order'],
    ]);
    ActivityLog::logAdmin('update', 'fauna_group_description', 'Admin mengubah deskripsi kelompok fauna', (int)$id, mb_substr($values['summary'], 0, 80));
    flash_set('group_desc_flash', 'Deskripsi kelompok berhasil diperbarui.', 'success');
    redirect(url('/?r=fauna_group_descriptions'));
  }

  public function groupDescriptionsDeletePost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_group_descriptions'));
    $pdo = Database::pdo();
    $nameStmt = $pdo->prepare('SELECT summary FROM fauna_group_descriptions WHERE id = :id');
    $nameStmt->execute([':id' => (int)$id]);
    $descRow = $nameStmt->fetch();

    $stmt = $pdo->prepare('DELETE FROM fauna_group_descriptions WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);

    ActivityLog::logAdmin('delete', 'fauna_group_description', 'Admin menghapus deskripsi kelompok fauna', (int)$id, mb_substr((string)($descRow['summary'] ?? ''), 0, 80));
    flash_set('group_desc_flash', 'Deskripsi kelompok berhasil dihapus.', 'success');
    redirect(url('/?r=fauna_group_descriptions'));
  }

  public function galleryIndex(): void
  {
    $cari = ListQuery::search();
    $urut = ListQuery::sort('az');
    $halaman = ListQuery::page();

    $kondisi = [];
    $paramQ = [];
    if ($cari !== '') {
      $like = ListQuery::searchLike(['g.name', 'g.latin_name', 'g.short_description'], $cari);
      $kondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    $orderBy = ListQuery::orderSql($urut, 'name', 'created_at', 'g');
    $whereSql = empty($kondisi) ? '' : ('WHERE ' . implode(' AND ', $kondisi));

    $dataDb = Database::pdo();
    $countStmt = $dataDb->prepare("SELECT COUNT(*) AS c FROM fauna_groups g $whereSql");
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $listStmt = $dataDb->prepare(
      "SELECT g.id, g.name, g.latin_name, g.short_description, g.cover_image
       FROM fauna_groups g
       $whereSql
       ORDER BY $orderBy
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $listStmt->bindValue($k, $v);
    $listStmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    view('fauna/gallery_index', [
      'title' => 'Kelola Galeri Fauna',
      'activeNav' => 'fauna',
      'rows' => $rows,
      'filters' => ListQuery::filtersArray($cari, $urut),
      'paginator' => $paginator,
      'flash' => flash_get('gallery_flash'),
    ]);
  }

  public function galleryCreateGet(): void
  {
    view('fauna/gallery_form', [
      'title' => 'Tambah Galeri Fauna',
      'activeNav' => 'fauna',
      'kelompokList' => $this->fetchKelompokSlider(),
      'mode' => 'create',
      'values' => ['name' => '', 'landing_slider_id' => '', 'short_description' => '', 'cover_image' => ''],
      'errors' => [],
    ]);
  }

  public function galleryCreatePost(): void
  {
    csrf_verify();
    $dataGaleri = [
      'name' => trim((string)($_POST['name'] ?? '')),
      'landing_slider_id' => (string)($_POST['landing_slider_id'] ?? ''),
      'short_description' => trim((string)($_POST['short_description'] ?? '')),
    ];

    $errors = $this->validateGaleriKategori($dataGaleri);
    if (!empty($errors)) {
      view('fauna/gallery_form', [
        'title' => 'Tambah Galeri Fauna',
        'activeNav' => 'fauna',
        'kelompokList' => $this->fetchKelompokSlider(),
        'mode' => 'create',
        'values' => $dataGaleri,
        'errors' => $errors,
      ]);
      return;
    }

    if (UploadHandler::postBodyExceededLimit()) {
      $errors['cover_image'] = 'Ukuran total form melebihi batas server (post_max_size). Kurangi ukuran gambar atau naikkan post_max_size di php.ini.';
      view('fauna/gallery_form', [
        'title' => 'Tambah Galeri Fauna',
        'activeNav' => 'fauna',
        'kelompokList' => $this->fetchKelompokSlider(),
        'mode' => 'create',
        'values' => $dataGaleri,
        'errors' => $errors,
      ]);
      return;
    }

    if (!UploadHandler::hasUploadedFile('cover_image_file')) {
      $errors['cover_image'] = 'Gambar wajib diupload.';
      view('fauna/gallery_form', [
        'title' => 'Tambah Galeri Fauna',
        'activeNav' => 'fauna',
        'kelompokList' => $this->fetchKelompokSlider(),
        'mode' => 'create',
        'values' => $dataGaleri,
        'errors' => $errors,
      ]);
      return;
    }

    $uploadResult = $this->processCoverImageUpload(null, true);
    if (isset($uploadResult['error'])) {
      $errors['cover_image'] = $uploadResult['error'];
      view('fauna/gallery_form', [
        'title' => 'Tambah Galeri Fauna',
        'activeNav' => 'fauna',
        'kelompokList' => $this->fetchKelompokSlider(),
        'mode' => 'create',
        'values' => $dataGaleri,
        'errors' => $errors,
      ]);
      return;
    }

    $coverPath = (string)$uploadResult['path'];
    $latinName = $this->latinFromSlider((int)$dataGaleri['landing_slider_id']);
    $slug = $this->uniqueGroupSlug(Database::pdo(), $dataGaleri['name']);

    $dataDb = Database::pdo();
    $stmt = $dataDb->prepare(
      'INSERT INTO fauna_groups (name, latin_name, short_description, slug, display_order, cover_image, landing_slider_id)
       VALUES (:n, :ln, :sd, :slug, :ord, :img, :lsid)'
    );
    $stmt->execute([
      ':n' => $dataGaleri['name'],
      ':ln' => $latinName,
      ':sd' => $dataGaleri['short_description'] ?: null,
      ':slug' => $slug,
      ':ord' => 1,
      ':img' => $coverPath,
      ':lsid' => (int)$dataGaleri['landing_slider_id'],
    ]);

    $newId = (int)$dataDb->lastInsertId();
    ActivityLog::logAdmin('create', 'fauna_group', 'Admin menambahkan galeri fauna', $newId, $dataGaleri['name']);

    flash_set('gallery_flash', 'Galeri fauna berhasil ditambahkan.', 'success');
    redirect(url('/?r=fauna_gallery_edit&id=' . $newId));
  }

  public function galleryEditGet(): void
  {
    $id = (string)($_GET['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_gallery'));

    $dataDb = Database::pdo();
    $stmt = $dataDb->prepare(
      'SELECT id, name, latin_name, short_description, cover_image, landing_slider_id FROM fauna_groups WHERE id = :id'
    );
    $stmt->execute([':id' => (int)$id]);
    $row = $stmt->fetch();
    if (!$row) redirect(url('/?r=fauna_gallery'));

    view('fauna/gallery_form', [
      'title' => 'Edit Galeri Fauna',
      'activeNav' => 'fauna',
      'kelompokList' => $this->fetchKelompokSlider(),
      'mode' => 'edit',
      'values' => [
        'id' => (string)$row['id'],
        'name' => (string)$row['name'],
        'latin_name' => (string)($row['latin_name'] ?? ''),
        'short_description' => (string)($row['short_description'] ?? ''),
        'cover_image' => (string)($row['cover_image'] ?? ''),
        'landing_slider_id' => (string)($row['landing_slider_id'] ?? ''),
      ],
      'errors' => [],
    ]);
  }

  public function galleryEditPost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_gallery'));

    $dataGaleri = [
      'id' => $id,
      'name' => trim((string)($_POST['name'] ?? '')),
      'landing_slider_id' => (string)($_POST['landing_slider_id'] ?? ''),
      'short_description' => trim((string)($_POST['short_description'] ?? '')),
      'cover_image' => trim((string)($_POST['cover_image'] ?? '')),
    ];
    $errors = $this->validateGaleriKategori($dataGaleri, (int)$id);
    if (!empty($errors)) {
      view('fauna/gallery_form', [
        'title' => 'Edit Galeri Fauna',
        'activeNav' => 'fauna',
        'kelompokList' => $this->fetchKelompokSlider(),
        'mode' => 'edit',
        'values' => $dataGaleri,
        'errors' => $errors,
      ]);
      return;
    }

    $coverPath = $dataGaleri['cover_image'] !== '' ? $dataGaleri['cover_image'] : null;
    $uploadResult = $this->processCoverImageUpload($coverPath, false);
    if (isset($uploadResult['error'])) {
      $errors['cover_image'] = $uploadResult['error'];
      view('fauna/gallery_form', [
        'title' => 'Edit Galeri Fauna',
        'activeNav' => 'fauna',
        'kelompokList' => $this->fetchKelompokSlider(),
        'mode' => 'edit',
        'values' => $dataGaleri,
        'errors' => $errors,
      ]);
      return;
    }
    if (array_key_exists('path', $uploadResult)) {
      $coverPath = $uploadResult['path'];
    }

    $latinName = $this->latinFromSlider((int)$dataGaleri['landing_slider_id']);
    $slug = $this->uniqueGroupSlug(Database::pdo(), $dataGaleri['name'], (int)$id);

    $dataDb = Database::pdo();
    $stmt = $dataDb->prepare(
      'UPDATE fauna_groups
       SET name = :n, latin_name = :ln, short_description = :sd, slug = :slug,
           cover_image = :img, landing_slider_id = :lsid
       WHERE id = :id'
    );
    $stmt->execute([
      ':id' => (int)$id,
      ':n' => $dataGaleri['name'],
      ':ln' => $latinName,
      ':sd' => $dataGaleri['short_description'] ?: null,
      ':slug' => $slug,
      ':img' => $coverPath,
      ':lsid' => (int)$dataGaleri['landing_slider_id'],
    ]);

    ActivityLog::logAdmin('update', 'fauna_group', 'Admin mengubah galeri fauna', (int)$id, $dataGaleri['name']);

    flash_set('gallery_flash', 'Galeri fauna berhasil diperbarui.', 'success');
    redirect(url('/?r=fauna_gallery_edit&id=' . $id));
  }

  public function galleryDeletePost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_gallery'));
    $dataDb = Database::pdo();
    $nameStmt = $dataDb->prepare('SELECT name, cover_image FROM fauna_groups WHERE id = :id');
    $nameStmt->execute([':id' => (int)$id]);
    $groupRow = $nameStmt->fetch();

    $stmt = $dataDb->prepare('DELETE FROM fauna_groups WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($groupRow && !empty($groupRow['cover_image'])) {
      UploadHandler::unlinkStoredFile((string)$groupRow['cover_image']);
    }

    ActivityLog::logAdmin('delete', 'fauna_group', 'Admin menghapus galeri fauna', (int)$id, (string)($groupRow['name'] ?? ''));
    flash_set('gallery_flash', 'Galeri fauna berhasil dihapus.', 'success');
    redirect(url('/?r=fauna_gallery'));
  }

  private function validateSlider(array $dataSlider, bool $isEdit): array
  {
    $err = [];
    if (trim((string)($dataSlider['nama_fauna'] ?? '')) === '') $err['nama_fauna'] = 'Nama Fauna wajib diisi.';
    if (!ctype_digit((string)($dataSlider['urutan'] ?? ''))) $err['urutan'] = 'Urutan harus angka.';
    if ($isEdit && trim((string)($dataSlider['image_path'] ?? '')) === '') $err['gambar'] = 'Gambar lama tidak ditemukan.';
    return $err;
  }

  private function validateGaleriKategori(array $dataGaleri, ?int $ignoreId = null): array
  {
    $err = [];
    if (trim((string)($dataGaleri['name'] ?? '')) === '') $err['name'] = 'Nama Fauna wajib diisi.';
    if (empty($dataGaleri['landing_slider_id']) || !ctype_digit((string)$dataGaleri['landing_slider_id'])) {
      $err['landing_slider_id'] = 'Kelompok wajib dipilih.';
    }
    return $err;
  }

  public function detailsIndex(): void
  {
    $cari = ListQuery::search();
    $kelompokId = ListQuery::groupId();
    $urut = ListQuery::sort('az');
    $halaman = ListQuery::page();

    $kondisi = [];
    $paramQ = [];
    if ($cari !== '') {
      $like = ListQuery::searchLike(['f.name', 'f.code', 'f.latin_name'], $cari);
      $kondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    if ($kelompokId !== '') {
      $kondisi[] = 'g.landing_slider_id = :gid';
      $paramQ[':gid'] = (int)$kelompokId;
    }
    $orderBy = ListQuery::orderSql($urut, 'name', 'created_at', 'f');
    $whereSql = empty($kondisi) ? '' : ('WHERE ' . implode(' AND ', $kondisi));

    $pdo = Database::pdo();
    $countStmt = $pdo->prepare(
      "SELECT COUNT(*) AS c FROM fauna f JOIN fauna_groups g ON g.id = f.fauna_group_id $whereSql"
    );
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $listStmt = $pdo->prepare(
      "SELECT f.id, f.code, f.name, f.status, g.name AS group_name
       FROM fauna f
       JOIN fauna_groups g ON g.id = f.fauna_group_id
       $whereSql
       ORDER BY $orderBy
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) $listStmt->bindValue($k, $v);
    $listStmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    view('fauna/details_index', [
      'title' => 'Kelola Deskripsi Rinci',
      'activeNav' => 'fauna',
      'rows' => $rows,
      'kelompokOptions' => ListQuery::fetchKelompokOptions(),
      'filters' => ListQuery::filtersArray($cari, $urut, $kelompokId),
      'paginator' => $paginator,
      'flash' => flash_get('details_flash'),
    ]);
  }

  public function detailsDeletePost(): void
  {
    csrf_verify();
    $id = (string)($_POST['id'] ?? '');
    if (!ctype_digit($id)) redirect(url('/?r=fauna_details'));

    $pdo = Database::pdo();
    $nameStmt = $pdo->prepare('SELECT name, thumbnail_image FROM fauna WHERE id = :id');
    $nameStmt->execute([':id' => (int)$id]);
    $faunaRow = $nameStmt->fetch();
    if (!$faunaRow) redirect(url('/?r=fauna_details'));

    $stmt = $pdo->prepare('DELETE FROM fauna WHERE id = :id');
    $stmt->execute([':id' => (int)$id]);

    if (!empty($faunaRow['thumbnail_image'])) {
      $abs = __DIR__ . '/../../public/' . ltrim((string)$faunaRow['thumbnail_image'], '/');
      if (is_file($abs)) @unlink($abs);
    }

    ActivityLog::logAdmin(
      'delete',
      'fauna_detail',
      'Admin menghapus deskripsi rinci fauna',
      (int)$id,
      (string)($faunaRow['name'] ?? '')
    );

    flash_set('details_flash', 'Deskripsi rinci berhasil dihapus.', 'success');
    redirect(url('/?r=fauna_details'));
  }

  public function detailsCreateGet(): void
  {
    view('fauna/details_form', [
      'title' => 'Tambah Deskripsi Rinci',
      'activeNav' => 'fauna',
      'mode' => 'create',
      'groups' => $this->fetchGroups(),
      'values' => [
        'name' => '',
        'fauna_group_id' => '',
        'content_html' => '',
        'fun_facts' => '',
        'diet' => '',
        'threats' => '',
        'status' => 'AMAN',
        'thumbnail_image' => '',
      ],
      'errors' => [],
    ]);
  }

  public function detailsCreatePost(): void
  {
    csrf_verify();
    $values = $this->collectDetailsForm();
    $errors = $this->validateDetailsForm($values);

    if (!empty($errors)) {
      view('fauna/details_form', [
        'title' => 'Tambah Deskripsi Rinci',
        'activeNav' => 'fauna',
        'mode' => 'create',
        'groups' => $this->fetchGroups(),
        'values' => $values,
        'errors' => $errors,
      ]);
      return;
    }

    $thumbPath = $this->handleDetailsThumbnailUpload($values, $errors);
    if (!empty($errors)) {
      view('fauna/details_form', [
        'title' => 'Tambah Deskripsi Rinci',
        'activeNav' => 'fauna',
        'mode' => 'create',
        'groups' => $this->fetchGroups(),
        'values' => $values,
        'errors' => $errors,
      ]);
      return;
    }

    $pdo = Database::pdo();
    $code = generate_fauna_code($pdo);
    $slug = $this->uniqueFaunaSlug($pdo, $values['name']);

    $stmt = $pdo->prepare(
      'INSERT INTO fauna (code, name, page_slug, fauna_group_id, thumbnail_image, status)
       VALUES (:code, :name, :slug, :gid, :thumb, :st)'
    );
    $stmt->execute([
      ':code' => $code,
      ':name' => $values['name'],
      ':slug' => $slug,
      ':gid' => (int)$values['fauna_group_id'],
      ':thumb' => $thumbPath,
      ':st' => $values['status'],
    ]);
    $faunaId = (int)$pdo->lastInsertId();

    $det = $pdo->prepare(
      'INSERT INTO fauna_details (fauna_id, content_html, fun_facts, diet, threats)
       VALUES (:id, :c, :f, :d, :t)'
    );
    $det->execute([
      ':id' => $faunaId,
      ':c' => $values['content_html'] ?: null,
      ':f' => $values['fun_facts'] ?: null,
      ':d' => $values['diet'] ?: null,
      ':t' => $values['threats'] ?: null,
    ]);

    ActivityLog::logAdmin('create', 'fauna_detail', 'Admin menambahkan deskripsi rinci fauna', $faunaId, $values['name']);
    flash_set('details_flash', 'Deskripsi rinci berhasil ditambahkan.', 'success');
    redirect(url('/?r=fauna_details'));
  }

  public function detailsEditGet(): void
  {
    $faunaId = (string)($_GET['fauna_id'] ?? '');
    if (!ctype_digit($faunaId)) redirect(url('/?r=fauna_details'));
    $pdo = Database::pdo();

    $stmt = $pdo->prepare(
      'SELECT f.id, f.name, f.fauna_group_id, f.status, f.thumbnail_image,
              d.content_html, d.fun_facts, d.diet, d.threats
       FROM fauna f
       LEFT JOIN fauna_details d ON d.fauna_id = f.id
       WHERE f.id = :id'
    );
    $stmt->execute([':id' => (int)$faunaId]);
    $row = $stmt->fetch();
    if (!$row) redirect(url('/?r=fauna_details'));

    view('fauna/details_form', [
      'title' => 'Edit Deskripsi Rinci',
      'activeNav' => 'fauna',
      'mode' => 'edit',
      'groups' => $this->fetchGroups(),
      'values' => [
        'fauna_id' => (string)$row['id'],
        'name' => (string)$row['name'],
        'fauna_group_id' => (string)$row['fauna_group_id'],
        'content_html' => (string)($row['content_html'] ?? ''),
        'fun_facts' => (string)($row['fun_facts'] ?? ''),
        'diet' => (string)($row['diet'] ?? ''),
        'threats' => (string)($row['threats'] ?? ''),
        'status' => (string)$row['status'],
        'thumbnail_image' => (string)($row['thumbnail_image'] ?? ''),
      ],
      'errors' => [],
    ]);
  }

  public function detailsEditPost(): void
  {
    csrf_verify();
    $faunaId = (string)($_POST['fauna_id'] ?? '');
    if (!ctype_digit($faunaId)) redirect(url('/?r=fauna_details'));

    $values = $this->collectDetailsForm();
    $values['fauna_id'] = $faunaId;
    $errors = $this->validateDetailsForm($values);

    if (!empty($errors)) {
      view('fauna/details_form', [
        'title' => 'Edit Deskripsi Rinci',
        'activeNav' => 'fauna',
        'mode' => 'edit',
        'groups' => $this->fetchGroups(),
        'values' => $values,
        'errors' => $errors,
      ]);
      return;
    }

    $thumbPath = $this->handleDetailsThumbnailUpload($values, $errors);
    if (!empty($errors)) {
      view('fauna/details_form', [
        'title' => 'Edit Deskripsi Rinci',
        'activeNav' => 'fauna',
        'mode' => 'edit',
        'groups' => $this->fetchGroups(),
        'values' => $values,
        'errors' => $errors,
      ]);
      return;
    }

    $pdo = Database::pdo();
    $slug = $this->uniqueFaunaSlug($pdo, $values['name'], (int)$faunaId);

    $stmt = $pdo->prepare(
      'UPDATE fauna SET name = :name, page_slug = :slug, fauna_group_id = :gid, thumbnail_image = :thumb, status = :st WHERE id = :id'
    );
    $stmt->execute([
      ':id' => (int)$faunaId,
      ':name' => $values['name'],
      ':slug' => $slug,
      ':gid' => (int)$values['fauna_group_id'],
      ':thumb' => $thumbPath,
      ':st' => $values['status'],
    ]);

    $det = $pdo->prepare(
      'INSERT INTO fauna_details (fauna_id, content_html, fun_facts, diet, threats)
       VALUES (:id, :c, :f, :d, :t)
       ON DUPLICATE KEY UPDATE content_html = VALUES(content_html), fun_facts = VALUES(fun_facts),
         diet = VALUES(diet), threats = VALUES(threats)'
    );
    $det->execute([
      ':id' => (int)$faunaId,
      ':c' => $values['content_html'] ?: null,
      ':f' => $values['fun_facts'] ?: null,
      ':d' => $values['diet'] ?: null,
      ':t' => $values['threats'] ?: null,
    ]);

    ActivityLog::logAdmin('update', 'fauna_detail', 'Admin menyimpan deskripsi rinci fauna', (int)$faunaId, $values['name']);
    flash_set('details_flash', 'Deskripsi rinci berhasil disimpan.', 'success');
    redirect(url('/?r=fauna_details'));
  }

  private function fetchGroups(): array
  {
    try {
      return Database::pdo()->query('SELECT id, name FROM fauna_groups ORDER BY name ASC')->fetchAll();
    } catch (Throwable) {
      return [];
    }
  }

  private function fetchKelompokSlider(): array
  {
    try {
      return Database::pdo()->query(
        'SELECT id, nama_fauna, nama_latin FROM landing_slider ORDER BY urutan ASC, id ASC'
      )->fetchAll();
    } catch (Throwable) {
      return [];
    }
  }

  private function latinFromSlider(int $sliderId): ?string
  {
    if ($sliderId <= 0) return null;
    $stmt = Database::pdo()->prepare('SELECT nama_latin FROM landing_slider WHERE id = :id');
    $stmt->execute([':id' => $sliderId]);
    $row = $stmt->fetch();
    return $row ? ((string)($row['nama_latin'] ?? '') ?: null) : null;
  }

  private function uniqueFaunaSlug(PDO $pdo, string $name, ?int $ignoreId = null): string
  {
    $base = slugify($name);
    if ($base === '') $base = 'fauna';
    $candidate = $base;
    $n = 1;
    while (true) {
      $sql = 'SELECT id FROM fauna WHERE page_slug = :s';
      $params = [':s' => $candidate];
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

  private function uniqueGroupSlug(PDO $pdo, string $name, ?int $ignoreId = null): string
  {
    $base = slugify($name);
    if ($base === '') $base = 'kelompok';
    $candidate = $base;
    $n = 1;
    while (true) {
      $sql = 'SELECT id FROM fauna_groups WHERE slug = :s';
      $params = [':s' => $candidate];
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

  private function collectDetailsForm(): array
  {
    return [
      'name' => trim((string)($_POST['name'] ?? '')),
      'fauna_group_id' => (string)($_POST['fauna_group_id'] ?? ''),
      'content_html' => trim((string)($_POST['content_html'] ?? '')),
      'fun_facts' => trim((string)($_POST['fun_facts'] ?? '')),
      'diet' => trim((string)($_POST['diet'] ?? '')),
      'threats' => trim((string)($_POST['threats'] ?? '')),
      'status' => (string)($_POST['status'] ?? 'AMAN'),
      'thumbnail_image' => trim((string)($_POST['thumbnail_image'] ?? '')),
    ];
  }

  private function validateDetailsForm(array $values): array
  {
    $err = [];
    if (($values['name'] ?? '') === '') $err['name'] = 'Nama fauna wajib diisi.';
    if (empty($values['fauna_group_id']) || !ctype_digit((string)$values['fauna_group_id'])) {
      $err['fauna_group_id'] = 'Kelompok wajib dipilih.';
    }
    if (!in_array((string)($values['status'] ?? ''), ['AMAN', 'DILINDUNGI', 'TERANCAM'], true)) {
      $err['status'] = 'Status konservasi tidak valid.';
    }
    return $err;
  }

  /** @param array<string, string> $errors */
  private function handleDetailsThumbnailUpload(array &$values, array &$errors): ?string
  {
    $thumbPath = ($values['thumbnail_image'] ?? '') ?: null;
    if (empty($_FILES['thumbnail']) || (int)($_FILES['thumbnail']['error'] ?? 0) === UPLOAD_ERR_NO_FILE) {
      return $thumbPath;
    }

    $upload = UploadHandler::saveImage(
      $_FILES['thumbnail'],
      __DIR__ . '/../../public/assets/uploads/fauna_thumb'
    );
    if (!$upload['ok']) {
      $errors['thumbnail'] = (string)$upload['error'];
      return $thumbPath;
    }

    if (!empty($thumbPath)) {
      $absOld = __DIR__ . '/../../public/' . ltrim((string)$thumbPath, '/');
      if (is_file($absOld)) @unlink($absOld);
    }

    return 'assets/uploads/fauna_thumb/' . (string)$upload['filename'];
  }

  private function validateJenisFauna(array $dataFauna): array
  {
    $errList = [];
    if (($dataFauna['name'] ?? '') === '') $errList['name'] = 'Nama fauna wajib diisi.';
    if (empty($dataFauna['fauna_group_id']) || !ctype_digit((string)$dataFauna['fauna_group_id'])) {
      $errList['fauna_group_id'] = 'Kelompok wajib dipilih.';
    }
    return $errList;
  }

  private function validateFauna(array $dataFauna, ?int $ignoreId = null): array
  {
    $errList = [];
    if (($dataFauna['code'] ?? '') === '') $errList['code'] = 'ID fauna wajib diisi.';
    if (($dataFauna['name'] ?? '') === '') $errList['name'] = 'Nama fauna wajib diisi.';
    if (empty($dataFauna['fauna_group_id']) || !ctype_digit((string)$dataFauna['fauna_group_id'])) $errList['fauna_group_id'] = 'Kelompok wajib dipilih.';
    if (!in_array((string)($dataFauna['status'] ?? ''), ['AMAN', 'DILINDUNGI', 'TERANCAM'], true)) $errList['status'] = 'Status tidak valid.';

    if (empty($errList)) {
      try {
        $dataDb = Database::pdo();
        $querySql = 'SELECT id FROM fauna WHERE code = :code';
        $paramQ = [':code' => (string)$dataFauna['code']];
        if ($ignoreId !== null) {
          $querySql .= ' AND id <> :id';
          $paramQ[':id'] = $ignoreId;
        }
        $cekStmt = $dataDb->prepare($querySql);
        $cekStmt->execute($paramQ);
        if ($cekStmt->fetch()) $errList['code'] = 'ID fauna sudah digunakan.';
      } catch (Throwable) {
        // ignore
      }
    }

    return $errList;
  }

  private function validateGroup(array $dataKelompok, ?int $ignoreId = null): array
  {
    $errList = [];
    if (($dataKelompok['name'] ?? '') === '') $errList['name'] = 'Nama kelompok wajib diisi.';
    if (($dataKelompok['slug'] ?? '') === '') $errList['slug'] = 'Slug wajib diisi.';

    if (empty($errList)) {
      try {
        $dataDb = Database::pdo();
        $querySql = 'SELECT id FROM fauna_groups WHERE slug = :slug';
        $paramQ = [':slug' => (string)$dataKelompok['slug']];
        if ($ignoreId !== null) {
          $querySql .= ' AND id <> :id';
          $paramQ[':id'] = $ignoreId;
        }
        $cekStmt = $dataDb->prepare($querySql);
        $cekStmt->execute($paramQ);
        if ($cekStmt->fetch()) $errList['slug'] = 'Slug sudah digunakan.';
      } catch (Throwable) {
        // ignore
      }
    }

    return $errList;
  }

  private function validateGroupDesc(array $dataDescKelompok): array
  {
    $errList = [];
    if (empty($dataDescKelompok['fauna_group_id']) || !ctype_digit((string)$dataDescKelompok['fauna_group_id'])) $errList['fauna_group_id'] = 'Kelompok wajib dipilih.';
    if (($dataDescKelompok['summary'] ?? '') === '') $errList['summary'] = 'Ringkasan wajib diisi.';
    if (!ctype_digit((string)($dataDescKelompok['display_order'] ?? ''))) $errList['display_order'] = 'Urutan harus angka.';
    return $errList;
  }

  /**
   * @return array{error?: string, path?: string}
   */
  private function processCoverImageUpload(?string $currentPath, bool $required): array
  {
    if (UploadHandler::postBodyExceededLimit()) {
      return [
        'error' => 'Ukuran total form melebihi batas server (post_max_size). Kurangi ukuran gambar atau naikkan post_max_size / upload_max_filesize di php.ini.',
      ];
    }

    if (!UploadHandler::hasUploadedFile('cover_image_file')) {
      if ($required) {
        return ['error' => 'Gambar wajib diupload.'];
      }

      return [];
    }

    $upload = UploadHandler::saveImage(
      $_FILES['cover_image_file'],
      UploadHandler::publicRootAbs() . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'gallery'
    );
    if (!$upload['ok']) {
      return ['error' => (string)$upload['error']];
    }

    if ($currentPath !== null && $currentPath !== '') {
      UploadHandler::unlinkStoredFile($currentPath);
    }

    return ['path' => 'assets/uploads/gallery/' . (string)$upload['filename']];
  }
}

