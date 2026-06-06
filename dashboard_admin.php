<?php
declare(strict_types=1);

final class DashboardController
{
  public function index(): void
  {
    $dataDashboard = $this->loadStats();
    $growthData = $this->loadCustomerGrowth();
    $activityList = $this->loadRecentActivities(5);

    view('dashboard/index', [
      'title' => 'Terkini',
      'stats' => $dataDashboard,
      'growth' => $growthData,
      'activities' => $activityList,
      'activeNav' => 'dashboard',
    ]);
  }

  public function activitiesIndex(): void
  {
    $cari = ListQuery::search();
    $entityType = ListQuery::entityType();
    $urut = ListQuery::sort('terbaru');
    $halaman = ListQuery::page();

    $kondisi = [];
    $paramQ = [];
    if ($cari !== '') {
      $like = ListQuery::searchLike(
        ['description', 'entity_name', 'entity_type', 'action'],
        $cari
      );
      $kondisi[] = $like['condition'];
      $paramQ = array_merge($paramQ, $like['params']);
    }
    if ($entityType !== '') {
      $kondisi[] = 'entity_type = :etype';
      $paramQ[':etype'] = $entityType;
    }

    $orderBy = match ($urut) {
      'terlama' => 'created_at ASC, id ASC',
      'az' => 'description ASC, id ASC',
      'za' => 'description DESC, id DESC',
      default => 'created_at DESC, id DESC',
    };
    $whereSql = empty($kondisi) ? '' : ('WHERE ' . implode(' AND ', $kondisi));

    ActivityLog::ensureTablePublic();
    $pdo = Database::pdo();

    $countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM activity_logs $whereSql");
    $countStmt->execute($paramQ);
    $total = (int)$countStmt->fetch()['c'];
    $paginator = new Paginator($halaman, ListQuery::PER_PAGE, $total);

    $listStmt = $pdo->prepare(
      "SELECT id, action, entity_type, entity_id, entity_name, description, actor_type, created_at
       FROM activity_logs
       $whereSql
       ORDER BY $orderBy
       LIMIT :limit OFFSET :offset"
    );
    foreach ($paramQ as $k => $v) {
      $listStmt->bindValue($k, $v);
    }
    $listStmt->bindValue(':limit', $paginator->perPage, PDO::PARAM_INT);
    $listStmt->bindValue(':offset', $paginator->offset(), PDO::PARAM_INT);
    $listStmt->execute();
    $rows = $listStmt->fetchAll();

    $displayRows = [];
    foreach ($rows as $row) {
      $createdAt = (string)($row['created_at'] ?? '');
      $displayRows[] = [
        'icon' => ActivityLog::iconFor((string)($row['action'] ?? ''), (string)($row['entity_type'] ?? '')),
        'title' => (string)($row['description'] ?? ''),
        'subtitle' => (string)($row['entity_name'] ?? ''),
        'entity_type' => (string)($row['entity_type'] ?? ''),
        'action' => (string)($row['action'] ?? ''),
        'time' => $this->humanTime($createdAt),
        'datetime' => $this->formatDateTime($createdAt),
      ];
    }

    view('dashboard/activities', [
      'title' => 'Semua Aktivitas',
      'activeNav' => 'dashboard',
      'rows' => $displayRows,
      'paginator' => $paginator,
      'filters' => array_merge(
        ListQuery::filtersArray($cari, $urut),
        ['entity_type' => $entityType]
      ),
      'entityTypeOptions' => [
        '' => 'Semua Tipe',
        'fauna' => 'Fauna',
        'article' => 'Artikel',
        'message' => 'Pesan',
        'customer' => 'Pelanggan',
        'landing_slider' => 'Kelompok',
        'fauna_group' => 'Galeri',
        'fauna_group_description' => 'Deskripsi Kelompok',
      ],
    ]);
  }

  private function loadStats(): array
  {
    $blank = [
      'fauna_total' => 0,
      'fauna_new' => 0,
      'articles_total' => 0,
      'messages_total' => 0,
      'messages_unread' => 0,
      'customers_total' => 0,
      'customers_subscribed' => 0,
    ];

    try {
      $dataDb = Database::pdo();

      $faunaTotal = (int)$dataDb->query('SELECT COUNT(*) AS c FROM fauna')->fetch()['c'];
      $faunaNew = (int)$dataDb
        ->query("SELECT COUNT(*) AS c FROM fauna WHERE created_at >= (NOW() - INTERVAL 7 DAY)")
        ->fetch()['c'];

      $articlesTotal = (int)$dataDb->query('SELECT COUNT(*) AS c FROM articles')->fetch()['c'];

      $messagesTotal = (int)$dataDb->query('SELECT COUNT(*) AS c FROM messages')->fetch()['c'];
      $messagesUnread = (int)$dataDb->query('SELECT COUNT(*) AS c FROM messages WHERE is_read = 0')->fetch()['c'];

      $customersTotal = (int)$dataDb->query('SELECT COUNT(*) AS c FROM customers')->fetch()['c'];
      $customersSubscribed = (int)$dataDb->query('SELECT COUNT(*) AS c FROM customers WHERE subscribed = 1')->fetch()['c'];

      return [
        'fauna_total' => $faunaTotal,
        'fauna_new' => $faunaNew,
        'articles_total' => $articlesTotal,
        'messages_total' => $messagesTotal,
        'messages_unread' => $messagesUnread,
        'customers_total' => $customersTotal,
        'customers_subscribed' => $customersSubscribed,
      ];
    } catch (Throwable) {
      return $blank;
    }
  }

  /** @return array<string, mixed> */
  private function loadCustomerGrowth(): array
  {
    $blank = [
      'current_30d' => 0,
      'previous_30d' => 0,
      'growth_percent' => 0,
      'trend' => 'flat',
      'daily_labels' => [],
      'daily_counts' => [],
    ];

    try {
      $pdo = Database::pdo();

      $current30 = (int)$pdo
        ->query("SELECT COUNT(*) AS c FROM customers WHERE created_at >= (NOW() - INTERVAL 30 DAY)")
        ->fetch()['c'];

      $previous30 = (int)$pdo
        ->query("SELECT COUNT(*) AS c FROM customers WHERE created_at >= (NOW() - INTERVAL 60 DAY) AND created_at < (NOW() - INTERVAL 30 DAY)")
        ->fetch()['c'];

      $growthPercent = 0;
      if ($previous30 > 0) {
        $growthPercent = (int)round((($current30 - $previous30) / $previous30) * 100);
      } elseif ($current30 > 0) {
        $growthPercent = 100;
      }

      $trend = 'flat';
      if ($growthPercent > 0) {
        $trend = 'up';
      } elseif ($growthPercent < 0) {
        $trend = 'down';
      }

      $dailyStmt = $pdo->query(
        "SELECT DATE(created_at) AS day_key, COUNT(*) AS total
         FROM customers
         WHERE created_at >= (NOW() - INTERVAL 30 DAY)
         GROUP BY DATE(created_at)
         ORDER BY day_key ASC"
      );
      $dailyRows = $dailyStmt->fetchAll();

      $labels = [];
      $counts = [];
      foreach ($dailyRows as $row) {
        $labels[] = date('d M', strtotime((string)$row['day_key']));
        $counts[] = (int)$row['total'];
      }

      return [
        'current_30d' => $current30,
        'previous_30d' => $previous30,
        'growth_percent' => $growthPercent,
        'trend' => $trend,
        'daily_labels' => $labels,
        'daily_counts' => $counts,
      ];
    } catch (Throwable) {
      return $blank;
    }
  }

  private function loadRecentActivities(int $limit): array
  {
    try {
      ActivityLog::ensureTablePublic();
      $dataDb = Database::pdo();

      $stmt = $dataDb->prepare(
        'SELECT action, entity_type, entity_id, entity_name, description, actor_type, created_at
         FROM activity_logs
         ORDER BY created_at DESC
         LIMIT :limit'
      );
      $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $stmt->execute();
      $rows = $stmt->fetchAll();

      if (empty($rows)) {
        return $this->loadLegacyActivities($limit);
      }

      $hasil = [];
      foreach ($rows as $r) {
        $action = (string)($r['action'] ?? '');
        $entityType = (string)($r['entity_type'] ?? '');
        $entityName = (string)($r['entity_name'] ?? '');
        $description = (string)($r['description'] ?? '');
        $createdAt = (string)($r['created_at'] ?? '');

        $hasil[] = [
          'icon' => ActivityLog::iconFor($action, $entityType),
          'title' => $description,
          'subtitle' => $entityName !== '' ? $entityName : ucfirst(str_replace('_', ' ', $entityType)),
          'time' => $this->humanTime($createdAt),
          'datetime' => $this->formatDateTime($createdAt),
        ];
      }

      return $hasil;
    } catch (Throwable) {
      return $this->loadLegacyActivities($limit);
    }
  }

  private function loadLegacyActivities(int $limit): array
  {
    try {
      $dataDb = Database::pdo();
      $feedStmt = $dataDb->prepare(
        "(
          SELECT 'message' AS type, CONCAT('Pesan baru dari ', COALESCE(name, 'Pengunjung')) AS title,
                 LEFT(body, 60) AS subtitle, created_at AS at_time
          FROM messages ORDER BY created_at DESC LIMIT :limit
        )
        UNION ALL
        (
          SELECT 'subscriber' AS type, 'Pelanggan baru mendaftar newsletter' AS title,
                 email AS subtitle, created_at AS at_time
          FROM customers WHERE subscribed = 1 ORDER BY created_at DESC LIMIT :limit
        )
        UNION ALL
        (
          SELECT 'fauna' AS type, 'Fauna baru ditambahkan' AS title,
                 name AS subtitle, created_at AS at_time
          FROM fauna ORDER BY created_at DESC LIMIT :limit
        )
        ORDER BY at_time DESC LIMIT :limit2"
      );
      $feedStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
      $feedStmt->bindValue(':limit2', $limit, PDO::PARAM_INT);
      $feedStmt->execute();

      $hasil = [];
      foreach ($feedStmt->fetchAll() as $r) {
        $tipe = (string)($r['type'] ?? '');
        $atTime = (string)($r['at_time'] ?? '');
        $hasil[] = [
          'icon' => $tipe === 'message' ? '✉️' : ($tipe === 'subscriber' ? '📧' : '➕'),
          'title' => (string)($r['title'] ?? ''),
          'subtitle' => (string)($r['subtitle'] ?? ''),
          'time' => $this->humanTime($atTime),
          'datetime' => $this->formatDateTime($atTime),
        ];
      }

      return $hasil;
    } catch (Throwable) {
      return [];
    }
  }

  private function humanTime(string $dateTime): string
  {
    $ts = strtotime($dateTime);
    if ($ts === false) {
      return '';
    }

    $diffSeconds = time() - $ts;
    if ($diffSeconds < 60) {
      return 'Baru saja';
    }
    if ($diffSeconds < 3600) {
      return (int)floor($diffSeconds / 60) . ' menit yang lalu';
    }
    if ($diffSeconds < 86400) {
      return (int)floor($diffSeconds / 3600) . ' jam yang lalu';
    }
    return (int)floor($diffSeconds / 86400) . ' hari yang lalu';
  }

  private function formatDateTime(string $dateTime): string
  {
    $ts = strtotime($dateTime);
    if ($ts === false) {
      return '';
    }

    return date('d M Y, H:i', $ts);
  }
}
