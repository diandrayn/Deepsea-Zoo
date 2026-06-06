<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

final class NewsletterMail
{
  public static function isConfigured(): bool
  {
    if (!defined('SMTP_ENABLED') || !SMTP_ENABLED) {
      return false;
    }

    return SMTP_HOST !== ''
      && SMTP_USER !== ''
      && SMTP_PASS !== ''
      && SMTP_FROM_EMAIL !== '';
  }

  public static function subscriberCount(): int
  {
    try {
      $stmt = Database::pdo()->query(
        'SELECT COUNT(*) AS c FROM customers WHERE subscribed = 1 AND email IS NOT NULL AND email <> \'\''
      );

      return (int)$stmt->fetch()['c'];
    } catch (Throwable $e) {
      self::logDebug('subscriberCount failed: ' . $e->getMessage());

      return 0;
    }
  }

  /** @return list<string> */
  public static function fetchSubscriberEmails(): array
  {
    try {
      $stmt = Database::pdo()->query(
        'SELECT email FROM customers WHERE subscribed = 1 AND email IS NOT NULL AND email <> \'\' ORDER BY email ASC'
      );
      $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
      self::logDebug('fetchSubscriberEmails failed: ' . $e->getMessage());
      throw new RuntimeException('Gagal membaca daftar pelanggan dari database: ' . $e->getMessage(), 0, $e);
    }

    $emails = [];
    foreach ($rows as $row) {
      $email = strtolower(trim((string)($row['email'] ?? '')));
      if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $emails[$email] = $email;
      }
    }

    return array_values($emails);
  }

  /**
   * @param array<string, mixed> $article
   * @return array{subject: string, body_html: string, article_id: int}
   */
  public static function buildFromArticle(array $article): array
  {
    $title = (string)($article['title'] ?? '');
    $slug = (string)($article['slug'] ?? '');
    $link = frontend_url('artikel.php?slug=' . rawurlencode($slug));
    $groupName = (string)($article['group_name'] ?? 'Artikel Terkini');
    $published = !empty($article['published_at'])
      ? date('d M Y', strtotime((string)$article['published_at']))
      : '';

    $plain = trim(strip_tags((string)($article['content_html'] ?? '')));
    $summary = $plain;
    if (mb_strlen($summary) > 320) {
      $summary = mb_substr($summary, 0, 320) . '…';
    }

    $body = '<div style="font-family:Montserrat,Arial,sans-serif;color:#1a1c1e;line-height:1.7;max-width:640px;">';
    $body .= '<p style="margin:0 0 16px;">Halo,</p>';
    $body .= '<p style="margin:0 0 16px;">Kami punya artikel terbaru untuk Anda dari <strong>Deepsea Zoo</strong>:</p>';
    $body .= '<p style="margin:0 0 8px;"><span style="display:inline-block;background:#0E6B70;color:#fff;font-size:12px;font-weight:700;padding:4px 10px;border-radius:6px;">'
      . htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8') . '</span></p>';

    if (!empty($article['feature_image'])) {
      $imgUrl = absolute_url((string)$article['feature_image']);
      $body .= '<p style="margin:16px 0;"><img src="' . htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8')
        . '" alt="" style="max-width:100%;border-radius:12px;display:block;"></p>';
    }

    $body .= '<h2 style="margin:0 0 12px;font-size:20px;color:#0E6B70;">'
      . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>';

    if ($published !== '') {
      $body .= '<p style="margin:0 0 12px;font-size:13px;color:#6B7280;">Terbit: '
        . htmlspecialchars($published, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    if ($summary !== '') {
      $body .= '<p style="margin:0 0 20px;">' . nl2br(htmlspecialchars($summary, ENT_QUOTES, 'UTF-8')) . '</p>';
    }

    $body .= '<p style="margin:0 0 24px;"><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8')
      . '" style="display:inline-block;background:#008D77;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px;">Baca Selengkapnya</a></p>';
    $body .= '<p style="margin:0;font-size:12px;color:#6B7280;">Anda menerima email ini karena berlangganan newsletter Deepsea Zoo.</p>';
    $body .= '</div>';

    return [
      'subject' => 'Artikel Terbaru: ' . $title,
      'body_html' => $body,
      'article_id' => (int)($article['id'] ?? 0),
    ];
  }

  /**
   * @param list<string> $recipients
   * @return array{sent: int, failed: int, errors: list<string>}
   */
  public static function sendToRecipients(string $subject, string $bodyHtml, array $recipients): array
  {
    $sent = 0;
    $failed = 0;
    $errors = [];

    foreach ($recipients as $email) {
      try {
        self::sendOne($email, $subject, $bodyHtml);
        $sent++;
      } catch (Throwable $e) {
        $failed++;
        if (count($errors) < 5) {
          $errors[] = $email . ': ' . $e->getMessage();
        }
        self::logDebug('Send failed for ' . $email . ': ' . $e->getMessage());
      }
    }

    return ['sent' => $sent, 'failed' => $failed, 'errors' => $errors];
  }

  private static function sendOne(string $toEmail, string $subject, string $bodyHtml): void
  {
    if (!self::isConfigured()) {
      throw new RuntimeException(
        'Konfigurasi SMTP belum lengkap. Isi SMTP_USER, SMTP_PASS, dan SMTP_FROM_EMAIL di app/config/config.php (atau config.local.php).'
      );
    }

    $mail = new PHPMailer(true);

    try {
      $mail->CharSet = 'UTF-8';
      $mail->isSMTP();
      $mail->Host = SMTP_HOST;
      $mail->SMTPAuth = true;
      $mail->Username = SMTP_USER;
      $mail->Password = SMTP_PASS;
      $mail->Port = (int)SMTP_PORT;
      $mail->Timeout = 30;

      $debugLevel = defined('SMTP_DEBUG') ? (int)SMTP_DEBUG : 0;
      if ($debugLevel > 0) {
        $mail->SMTPDebug = $debugLevel;
        $mail->Debugoutput = static function (string $str, int $level): void {
          self::logDebug('SMTP[' . $level . ']: ' . trim($str));
        };
      } else {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
      }

      $encryption = strtolower((string)SMTP_ENCRYPTION);
      if ($encryption === 'tls') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
      } elseif ($encryption === 'ssl') {
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
      } else {
        $mail->SMTPSecure = false;
        $mail->SMTPAutoTLS = false;
      }

      $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
      $mail->addAddress($toEmail);
      $mail->isHTML(true);
      $mail->Subject = $subject;
      $mail->Body = $bodyHtml;
      $mail->AltBody = trim(strip_tags($bodyHtml));

      $mail->send();
    } catch (MailerException $e) {
      throw new RuntimeException(self::formatSmtpError($mail, $e), 0, $e);
    } catch (Throwable $e) {
      throw new RuntimeException(self::formatSmtpError($mail, $e), 0, $e);
    }
  }

  private static function formatSmtpError(PHPMailer $mail, Throwable $e): string
  {
    $detail = trim($mail->ErrorInfo !== '' ? $mail->ErrorInfo : $e->getMessage());
    $hint = '';

    if (stripos($detail, 'authenticate') !== false || stripos($detail, 'authentication') !== false) {
      $hint = ' Periksa SMTP_USER/SMTP_PASS (Gmail: gunakan App Password, bukan password login).';
    } elseif (stripos($detail, 'connect') !== false) {
      $hint = ' Periksa SMTP_HOST/SMTP_PORT dan koneksi internet/firewall.';
    }

    return sprintf(
      'SMTP gagal (%s:%d, encryption=%s, from=%s): %s.%s',
      SMTP_HOST,
      (int)SMTP_PORT,
      (string)SMTP_ENCRYPTION,
      SMTP_FROM_EMAIL,
      $detail,
      $hint
    );
  }

  private static function logDebug(string $message): void
  {
    error_log('[DeepSeaZoo Newsletter] ' . $message);
  }
}
