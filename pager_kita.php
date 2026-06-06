<?php
declare(strict_types=1);

final class Paginator
{
  public int $page;
  public int $perPage;
  public int $total;

  public function __construct(int $page, int $perPage, int $total)
  {
    $this->page = max(1, $page);
    $this->perPage = max(1, $perPage);
    $this->total = max(0, $total);
  }

  public function offset(): int
  {
    return ($this->page - 1) * $this->perPage;
  }

  public function totalPages(): int
  {
    if ($this->total <= 0) {
      return 1;
    }

    return (int)max(1, (int)ceil($this->total / $this->perPage));
  }

  public function rangeFrom(): int
  {
    if ($this->total <= 0) {
      return 0;
    }

    return $this->offset() + 1;
  }

  public function rangeTo(int $shown): int
  {
    if ($this->total <= 0 || $shown <= 0) {
      return 0;
    }

    return min($this->offset() + $shown, $this->total);
  }

  /** @return list<int|string> */
  public static function pageItems(int $page, int $totalPages): array
  {
    if ($totalPages <= 1) {
      return [1];
    }

    if ($totalPages <= 7) {
      $items = [];
      for ($i = 1; $i <= $totalPages; $i++) {
        $items[] = $i;
      }

      return $items;
    }

    $items = [1];
    $start = max(2, $page - 1);
    $end = min($totalPages - 1, $page + 1);

    if ($start > 2) {
      $items[] = '...';
    }

    for ($i = $start; $i <= $end; $i++) {
      $items[] = $i;
    }

    if ($end < $totalPages - 1) {
      $items[] = '...';
    }

    $items[] = $totalPages;

    return $items;
  }
}

