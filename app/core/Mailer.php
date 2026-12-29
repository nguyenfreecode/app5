<?php
declare(strict_types=1);

namespace App\Core;

use App\Core\Mail\Mail;

/**
 * Tuong thich ban cu: gui 1 email van ban ngay lap tuc (dung cho dat lai mat khau).
 * Email di qua hang doi sys_email (co lich su) va duoc xu ly ngay; neu chua co tai khoan nao thi dung cau hinh mail trong config.php.
 */
final class Mailer
{
    /** $secret: noi dung chua link/ma bi mat -> khong gan nguoi tao va xoa noi dung khoi lich su sau khi gui. */
    public static function send(string $to, string $subject, string $body, bool $secret = false): bool
    {
        try {
            if (!Repo::val("SELECT COUNT(*) FROM sys_email_accounts WHERE status = 'active' AND deleted_at IS NULL")) {
                return self::legacy($to, $subject, $body);
            }
            $id = Mail::enqueue(['to_email' => $to, 'subject' => $subject, 'body_text' => $body, 'source' => 'system', 'max_attempts' => 1, 'secret' => $secret]);
            if (!$id) {
                return false;
            }
            Mail::process(1, null, $id);
            if ($secret) { // con 'queued' (het han muc ngay) thi giu lai de gui sau
                Repo::exec("UPDATE sys_email_messages SET body_text = '***', body_html = NULL WHERE id = ? AND status <> 'queued'", [$id]);
            }
            return Repo::val('SELECT status FROM sys_email_messages WHERE id = ?', [$id]) === 'sent';
        } catch (\Throwable $e) {
            @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] MAIL: ' . $e->getMessage() . "\n", FILE_APPEND);
            return false;
        }
    }

    /** Cau hinh cu trong config.php (chi dung khi chua tao tai khoan o sys_email). */
    private static function legacy(string $to, string $subject, string $body): bool
    {
        $cfg = di('config')['mail'];
        $acc = ['driver' => empty($cfg['enabled']) ? 'log' : 'smtp', 'host' => $cfg['host'], 'port' => $cfg['port'], 'encryption' => 'none', 'username' => $cfg['username'],
            'password' => $cfg['password'], 'from_email' => $cfg['from'], 'from_name' => $cfg['from_name'], 'timeout_sec' => 10, 'reply_to' => null];
        [$ok, $resp] = Mail::deliver(['to_email' => $to, 'to_name' => null, 'subject' => $subject, 'body_text' => $body, 'body_html' => null], $acc);
        if (!$ok) {
            @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] MAIL: ' . $resp . "\n", FILE_APPEND);
        }
        return $ok;
    }
}
