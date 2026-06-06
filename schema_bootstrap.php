<?php
declare(strict_types=1);

final class SchemaBootstrap
{
  public static function ensure(): void
  {
    static $done = false;
    if ($done) {
      return;
    }

    try {
      $pdo = Database::pdo();
      self::addColumnIfMissing($pdo, 'fauna_groups', 'cover_image', 'VARCHAR(255) NULL AFTER short_description');
      self::addColumnIfMissing($pdo, 'fauna_groups', 'landing_slider_id', 'INT UNSIGNED NULL AFTER cover_image');
      self::addColumnIfMissing($pdo, 'articles', 'fauna_group_id', 'INT UNSIGNED NULL AFTER feature_image');
      self::ensureNewsletterTable($pdo);
      $done = true;
    } catch (Throwable) {
      // Non-fatal for local dev without DB.
    }
  }

  private static function ensureNewsletterTable(PDO $pdo): void
  {
    $pdo->exec(
      'CREATE TABLE IF NOT EXISTS newsletter_sends (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        subject VARCHAR(255) NOT NULL,
        body_html MEDIUMTEXT NOT NULL,
        article_id INT UNSIGNED NULL,
        total_recipients INT UNSIGNED NOT NULL DEFAULT 0,
        sent_count INT UNSIGNED NOT NULL DEFAULT 0,
        failed_count INT UNSIGNED NOT NULL DEFAULT 0,
        status ENUM(\'sent\',\'partial\',\'failed\') NOT NULL DEFAULT \'sent\',
        error_summary VARCHAR(500) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_newsletter_created (created_at),
        KEY idx_newsletter_article (article_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
  }

  private static function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition): void
  {
    $stmt = $pdo->prepare(
      'SELECT COUNT(*) FROM information_schema.COLUMNS
       WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table AND COLUMN_NAME = :column'
    );
    $stmt->execute([':table' => $table, ':column' => $column]);
    if ((int)$stmt->fetchColumn() > 0) {
      return;
    }
    $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
  }
}
