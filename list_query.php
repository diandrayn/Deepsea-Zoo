<?php
declare(strict_types=1);

final class ListQuery
{
  public const PER_PAGE = 10;

  public static function page(): int
  {
    return max(1, (int)($_GET['page'] ?? 1));
  }

  public static function search(): string
  {
    return trim((string)($_GET['search'] ?? ''));
  }

  public static function sort(string $default = 'terbaru'): string
  {
    $sort = (string)($_GET['sort'] ?? $default);
    $legacy = [
      'name_asc' => 'az',
      'name_desc' => 'za',
      'judul_asc' => 'az',
      'judul_desc' => 'za',
      'lama' => 'terlama',
    ];
    if (isset($legacy[$sort])) {
      $sort = $legacy[$sort];
    }

    return in_array($sort, ['terbaru', 'terlama', 'az', 'za'], true) ? $sort : $default;
  }

  public static function groupId(): string
  {
    $id = (string)($_GET['group_id'] ?? '');
    return ctype_digit($id) ? $id : '';
  }

  public static function status(): string
  {
    return (string)($_GET['status'] ?? '');
  }

  public static function entityType(): string
  {
    $type = (string)($_GET['entity_type'] ?? '');
    $allowed = [
      'fauna',
      'article',
      'message',
      'customer',
      'landing_slider',
      'fauna_group',
      'fauna_group_description',
    ];

    return in_array($type, $allowed, true) ? $type : '';
  }

  /**
   * Case-insensitive partial match with unique PDO placeholders (avoids HY093).
   *
   * @param list<string> $columns SQL column expressions, e.g. ['f.name', 'f.code']
   * @return array{condition: string, params: array<string, string>}
   */
  public static function searchLike(array $columns, string $term): array
  {
    if ($term === '' || $columns === []) {
      return ['condition' => '', 'params' => []];
    }

    $parts = [];
    $params = [];
    $needle = '%' . $term . '%';

    foreach ($columns as $i => $column) {
      $key = ':q' . $i;
      $parts[] = "LOWER($column) LIKE LOWER($key)";
      $params[$key] = $needle;
    }

    return [
      'condition' => '(' . implode(' OR ', $parts) . ')',
      'params' => $params,
    ];
  }

  public static function orderSql(
    string $sort,
    string $nameColumn,
    string $dateColumn = 'created_at',
    string $tableAlias = ''
  ): string {
    $prefix = $tableAlias !== '' ? $tableAlias . '.' : '';

    return match ($sort) {
      'terlama' => "{$prefix}{$dateColumn} ASC, {$prefix}id ASC",
      'az' => "{$prefix}{$nameColumn} ASC, {$prefix}id ASC",
      'za' => "{$prefix}{$nameColumn} DESC, {$prefix}id DESC",
      default => "{$prefix}{$dateColumn} DESC, {$prefix}id DESC",
    };
  }

  /** Kelompok options from Kelola Kelompok Fauna (landing_slider). */
  public static function fetchKelompokOptions(): array
  {
    try {
      return Database::pdo()->query(
        'SELECT id, nama_fauna AS name FROM landing_slider ORDER BY urutan ASC, nama_fauna ASC'
      )->fetchAll();
    } catch (Throwable) {
      return [];
    }
  }

  public static function fetchFaunaGroups(): array
  {
    try {
      return Database::pdo()->query('SELECT id, name FROM fauna_groups ORDER BY name ASC')->fetchAll();
    } catch (Throwable) {
      return [];
    }
  }

  public static function filtersArray(string $search, string $sort, string $groupId = '', string $status = ''): array
  {
    return [
      'search' => $search,
      'sort' => $sort,
      'group_id' => $groupId,
      'status' => $status,
    ];
  }
}
