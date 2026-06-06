<?php
declare(strict_types=1);

final class ActivityLog
{
  public static function log(
    string $action,
    string $entityType,
    string $description,
    ?int $entityId = null,
    string $entityName = '',
    string $actorType = 'admin',
    ?int $actorUserId = null
  ): void {
    try {
      self::ensureTable();
      $pdo = Database::pdo();
      $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (action, entity_type, entity_id, entity_name, description, actor_type, actor_user_id)
         VALUES (:action, :entity_type, :entity_id, :entity_name, :description, :actor_type, :actor_user_id)'
      );
      $stmt->execute([
        ':action' => $action,
        ':entity_type' => $entityType,
        ':entity_id' => $entityId,
        ':entity_name' => $entityName !== '' ? $entityName : null,
        ':description' => $description,
        ':actor_type' => $actorType,
        ':actor_user_id' => $actorUserId,
      ]);
    } catch (Throwable) {
      // Logging must not break primary operations.
    }
  }

  public static function logAdmin(string $action, string $entityType, string $description, ?int $entityId = null, string $entityName = ''): void
  {
    $userId = null;
    if (class_exists('Auth') && Auth::check()) {
      $userId = Auth::userId();
    }
    self::log($action, $entityType, $description, $entityId, $entityName, 'admin', $userId);
  }

  public static function logUser(string $action, string $entityType, string $description, ?int $entityId = null, string $entityName = ''): void
  {
    self::log($action, $entityType, $description, $entityId, $entityName, 'user', null);
  }

  public static function iconFor(string $action, string $entityType): string
  {
    return match ($action) {
      'create' => '➕',
      'update' => '✏️',
      'delete' => '🗑️',
      'view' => '👁️',
      'subscribe' => '📧',
      'message' => '✉️',
      default => '📌',
    };
  }

  public static function ensureTablePublic(): void
  {
    self::ensureTable();
  }

  private static function ensureTable(): void
  {
    static $ready = false;
    if ($ready) {
      return;
    }

    $pdo = Database::pdo();
    $pdo->exec(
      'CREATE TABLE IF NOT EXISTS activity_logs (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        action VARCHAR(40) NOT NULL,
        entity_type VARCHAR(60) NOT NULL,
        entity_id INT UNSIGNED NULL,
        entity_name VARCHAR(200) NULL,
        description VARCHAR(500) NOT NULL,
        actor_type ENUM(\'admin\',\'user\',\'system\') NOT NULL DEFAULT \'system\',
        actor_user_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_activity_created (created_at),
        KEY idx_activity_entity (entity_type, entity_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $ready = true;
  }
}
