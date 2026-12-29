<?php
declare(strict_types=1);

namespace App\Core\Mail;

use App\Core\Repo;
use App\Core\Secret;

/**
 * Dich vu email (sys_email). Moi email deu di qua hang doi sys_email_messages (co lich su, thu lai, gioi han ngay).
 *   Mail::fromTemplate('approval_request', [['email'=>..,'name'=>..,'user_id'=>..,'lang'=>'vi']], ['title'=>..], ['source'=>'approval']);
 *   Mail::enqueue(['to_email'=>.., 'subject'=>.., 'body_html'=>.., 'body_text'=>..]);
 * Gui that su: Mail::process() (cron bin/cron.php, nut "Xu ly hang doi" hoac ngay sau khi tra phan hoi neu bat "gui ngay").
 */
final class Mail
{
    public static bool $pending = false;

    public static function setting(string $key, string $default = ''): string
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                foreach (Repo::all('SELECT setting_key, setting_value FROM sys_email_settings') as $r) {
                    $cache[$r['setting_key']] = $r['setting_value'];
                }
            } catch (\Throwable $e) {
            }
        }
        return $cache[$key] ?? $default;
    }

    public static function saveSetting(string $key, string $value): void
    {
        Repo::exec('INSERT INTO sys_email_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
    }

    /** Dia chi goc cua ung dung (dung tao lien ket tuyet doi trong email). */
    public static function appUrl(): string
    {
        $u = rtrim(self::setting('app_url'), '/');
        if ($u !== '') {
            return $u;
        }
        if (!empty($_SERVER['HTTP_HOST'])) {
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') === '443';
            return ($https ? 'https://' : 'http://') . preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $_SERVER['HTTP_HOST']) . rtrim(url(''), '/');
        }
        return '';
    }

    public static function clean(string $s): string
    {
        return trim(preg_replace('/[\r\n\0]+/', ' ', $s));
    }

    public static function validEmail(string $e): bool
    {
        return strlen($e) <= 190 && !preg_match('/[\r\n<>,;\s]/', $e) && (bool) filter_var($e, FILTER_VALIDATE_EMAIL);
    }

    /** Danh sach email hop le tu chuoi cach nhau dau phay/cham phay; email xau bi bo. @return string[] */
    public static function emails(?string $list): array
    {
        $out = [];
        foreach (preg_split('/[,;\s]+/', (string) $list, -1, PREG_SPLIT_NO_EMPTY) as $e) {
            if (self::validEmail($e)) {
                $out[strtolower($e)] = $e;
            }
        }
        return array_values($out);
    }

    // ------------------------------------------------------------------ tai khoan
    public static function account(?int $id = null): ?array
    {
        $a = $id
            ? Repo::one("SELECT * FROM sys_email_accounts WHERE id = ? AND status = 'active' AND deleted_at IS NULL", [$id])
            : (Repo::one("SELECT * FROM sys_email_accounts WHERE is_default = 1 AND status = 'active' AND deleted_at IS NULL ORDER BY id LIMIT 1")
                ?? Repo::one("SELECT * FROM sys_email_accounts WHERE status = 'active' AND deleted_at IS NULL ORDER BY id LIMIT 1"));
        if ($a) {
            $a['password'] = Secret::decrypt($a['password_enc']);
        }
        return $a;
    }

    // ------------------------------------------------------------------ mau
    /** Mau theo ma hoac theo su kien (event). */
    public static function template(string $codeOrEvent, bool $byEvent = false): ?array
    {
        return Repo::one("SELECT * FROM sys_email_templates WHERE " . ($byEvent ? 'event' : 'code') . " = ? AND status = 'active' AND deleted_at IS NULL ORDER BY id LIMIT 1", [$codeOrEvent]);
    }

    /** Noi dung mau theo ngon ngu (uu tien ngon ngu yeu cau, roi vi, roi bat ky). */
    public static function templateLang(int $tplId, ?string $lang): ?array
    {
        $rows = Repo::all('SELECT * FROM sys_email_template_langs WHERE template_id = ?', [$tplId]);
        $by = array_column($rows, null, 'lang_code');
        return $by[$lang ?? ''] ?? $by['vi'] ?? ($rows[0] ?? null);
    }

    /** Thay {{bien}}: HTML thi ma hoa gia tri, text thi giu nguyen. */
    public static function fill(string $tpl, array $vars, bool $html): string
    {
        return preg_replace_callback('/\{\{\s*([a-z0-9_.]+)\s*\}\}/i', function ($m) use ($vars, $html) {
            $v = (string) ($vars[$m[1]] ?? '');
            return $html ? htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : $v;
        }, $tpl);
    }

    /** @return array{0:string,1:string,2:string} subject, html, text */
    public static function render(array $tplLang, array $vars): array
    {
        $subject = self::clean(self::fill($tplLang['subject'], $vars, false));
        $html = self::fill($tplLang['body_html'], $vars, true);
        $text = ($tplLang['body_text'] ?? '') !== '' ? self::fill($tplLang['body_text'], $vars, false) : self::htmlToText($html);
        return [mb_substr($subject, 0, 300), $html, $text];
    }

    public static function htmlToText(string $html): string
    {
        $t = preg_replace('#<(br|/p|/div|/h[1-6]|/tr|/li)\s*/?>#i', "\n", $html);
        $t = preg_replace('#<(style|script)\b.*?</\1>#is', '', $t);
        return trim(html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    // ------------------------------------------------------------------ hang doi
    /**
     * Dua 1 email vao hang doi. @param array{to_email:string,to_name?:?string,subject:string,body_html?:?string,body_text?:?string,cc?:?string,bcc?:?string,
     *   user_id?:?int,template_id?:?int,account_id?:?int,batch_id?:?int,lang_code?:?string,source?:string,ref_type?:?string,ref_id?:?int,send_after?:?string,max_attempts?:int} $m
     * @return int id (0 neu dia chi khong hop le)
     */
    public static function enqueue(array $m): int
    {
        $to = trim((string) $m['to_email']);
        if (!self::validEmail($to)) {
            return 0;
        }
        $id = Repo::insert('sys_email_messages', [
            'batch_id' => $m['batch_id'] ?? null, 'template_id' => $m['template_id'] ?? null, 'account_id' => $m['account_id'] ?? null, 'user_id' => $m['user_id'] ?? null,
            'to_email' => $to, 'to_name' => isset($m['to_name']) ? mb_substr(self::clean((string) $m['to_name']), 0, 150) : null,
            'cc' => implode(', ', self::emails($m['cc'] ?? '')) ?: null, 'bcc' => implode(', ', self::emails($m['bcc'] ?? '')) ?: null,
            'subject' => mb_substr(self::clean((string) $m['subject']), 0, 300), 'body_html' => $m['body_html'] ?? null, 'body_text' => $m['body_text'] ?? null,
            'lang_code' => $m['lang_code'] ?? null, 'status' => 'queued', 'max_attempts' => (int) ($m['max_attempts'] ?? 3),
            'next_attempt_at' => $m['send_after'] ?? Repo::now(), 'source' => $m['source'] ?? 'manual',
            'ref_type' => $m['ref_type'] ?? null, 'ref_id' => $m['ref_id'] ?? null,
        ] + (empty($m['secret']) ? [] : ['created_at' => Repo::now()]), empty($m['secret']), false); // thu bi mat: created_by = NULL
        self::$pending = true;
        return $id;
    }

    /**
     * Gui theo mau cho nhieu nguoi nhan; moi nguoi nhan dung ngon ngu cua minh.
     * @param array<int,array{email:string,name?:string,user_id?:int,lang?:string}> $to
     * @return int[] id cac email da dua vao hang doi
     */
    public static function fromTemplate(string $code, array $to, array $vars = [], array $opt = []): array
    {
        $tpl = self::template($code);
        if (!$tpl) {
            return [];
        }
        $ids = [];
        foreach ($to as $r) {
            $tl = self::templateLang((int) $tpl['id'], $r['lang'] ?? null);
            if (!$tl) {
                continue;
            }
            $v = $vars + ['name' => $r['name'] ?? '', 'email' => $r['email'], 'app_url' => self::appUrl(), 'date' => date('Y-m-d H:i')];
            if (isset($opt['vars_for']) && is_callable($opt['vars_for'])) {
                $v = $opt['vars_for']($r, $v);
            }
            [$subj, $html, $text] = self::render($tl, $v);
            $id = self::enqueue([
                'to_email' => $r['email'], 'to_name' => $r['name'] ?? null, 'user_id' => $r['user_id'] ?? null, 'subject' => $subj, 'body_html' => $html, 'body_text' => $text,
                'template_id' => (int) $tpl['id'], 'lang_code' => $tl['lang_code'], 'account_id' => $opt['account_id'] ?? null, 'batch_id' => $opt['batch_id'] ?? null,
                'source' => $opt['source'] ?? 'manual', 'ref_type' => $opt['ref_type'] ?? null, 'ref_id' => $opt['ref_id'] ?? null, 'send_after' => $opt['send_after'] ?? null,
            ]);
            if ($id) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * Tich hop Thong bao (com_notification) -> email: Workflow, Approval, Tai lieu... deu phat sinh thong bao nen tu dong co email.
     * Chi gui cho danh muc trong cau hinh "notify_categories"; mau chon theo msg_key (event), khong co thi dung mau '*'.
     * @param int[] $userIds
     */
    public static function fromNotification(array $userIds, array $n, string $category, ?string $link, ?int $notificationId): void
    {
        if (self::setting('notify_enabled', '1') !== '1' || !in_array($category, array_filter(explode(',', self::setting('notify_categories', 'approval,task,result'))), true)) {
            return;
        }
        $key = $n['msg_key'] ?? null;
        $tpl = ($key ? self::template((string) $key, true) : null) ?? self::template('*', true);
        if (!$tpl || !$userIds) {
            return;
        }
        [$ph, $bind] = Repo::in($userIds);
        $users = Repo::all("SELECT u.id, u.email, u.full_name, u.username, l.code AS lang FROM sys_user_users u LEFT JOIN sys_lang_languages l ON l.id = u.language_id
                             WHERE u.id IN ($ph) AND u.status = 'active' AND u.deleted_at IS NULL AND u.email IS NOT NULL AND u.email <> ''", $bind);
        $lang = di('lang');
        $abs = $link ? self::appUrl() . '/' . ltrim($link, '/') : '';
        $params = (array) ($n['msg_params'] ?? []);
        foreach ($users as $u) {
            $l = $u['lang'] ?: 'vi';
            if ($key) {
                $title = (string) ($lang->getIn($l, $key . '.title') ?? $n['title']);
                $body = (string) ($lang->getIn($l, $key . '.body') ?? ($n['body'] ?? ''));
                foreach ($params as $k => $v) {
                    $title = str_replace('{' . $k . '}', (string) $v, $title);
                    $body = str_replace('{' . $k . '}', (string) $v, $body);
                }
            } else {
                $title = (string) $n['title'];
                $body = (string) ($n['body'] ?? '');
            }
            self::fromTemplate((string) $tpl['code'], [['email' => $u['email'], 'name' => $u['full_name'], 'user_id' => (int) $u['id'], 'lang' => $l]],
                ['title' => $title, 'body' => $body, 'link' => $abs, 'username' => $u['username'], 'category' => $category] + array_map('strval', array_filter($params, 'is_scalar')),
                ['source' => ($n['source'] ?? '') ?: 'notification', 'ref_type' => 'com_notification_notifications', 'ref_id' => $notificationId]);
        }
    }

    // ------------------------------------------------------------------ MIME
    private static function b64(string $s): string
    {
        return chunk_split(base64_encode($s), 76, "\r\n");
    }

    private static function encWord(string $s): string
    {
        return preg_match('/^[\x20-\x7E]*$/', $s) ? $s : '=?UTF-8?B?' . base64_encode($s) . '?=';
    }

    private static function addr(string $email, ?string $name): string
    {
        $name = self::clean((string) $name);
        return $name === '' ? "<$email>" : self::encWord($name) . " <$email>";
    }

    public static function mime(array $acc, array $m, string $messageId): string
    {
        $from = $acc['from_email'];
        $h = ['Date: ' . date('r'), 'From: ' . self::addr($from, $acc['from_name']), 'To: ' . self::addr($m['to_email'], $m['to_name'])];
        if (!empty($m['cc'])) {
            $h[] = 'Cc: ' . implode(', ', array_map(fn($e) => "<$e>", self::emails($m['cc'])));
        }
        if (!empty($acc['reply_to'])) {
            $h[] = 'Reply-To: <' . self::clean($acc['reply_to']) . '>';
        }
        $h[] = 'Subject: ' . self::encWord(self::clean($m['subject']));
        $h[] = "Message-ID: <$messageId>";
        $h[] = 'MIME-Version: 1.0';
        $h[] = 'X-Mailer: app5';
        $text = (string) ($m['body_text'] ?? '');
        $html = (string) ($m['body_html'] ?? '');
        if ($html === '') {
            $h[] = 'Content-Type: text/plain; charset=UTF-8';
            $h[] = 'Content-Transfer-Encoding: base64';
            return implode("\r\n", $h) . "\r\n\r\n" . self::b64($text);
        }
        $b = 'app5_' . bin2hex(random_bytes(8));
        $h[] = "Content-Type: multipart/alternative; boundary=\"$b\"";
        return implode("\r\n", $h) . "\r\n\r\n--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . self::b64($text !== '' ? $text : self::htmlToText($html))
            . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . self::b64($html) . "--$b--";
    }

    // ------------------------------------------------------------------ gui
    /** @return array{0:bool,1:string} thanh cong, phan hoi/loi */
    public static function deliver(array $m, ?array $acc): array
    {
        if (!$acc) {
            return [false, 'No active email account'];
        }
        try {
            if ($acc['driver'] === 'log') {
                @file_put_contents(BASE_PATH . '/storage/logs/mail.log', '=== ' . date('Y-m-d H:i:s') . ' TO: ' . $m['to_email'] . "\nSUBJECT: " . $m['subject'] . "\n"
                    . ($m['body_text'] ?: self::htmlToText((string) $m['body_html'])) . "\n\n", FILE_APPEND);
                return [true, 'logged (driver log)'];
            }
            $domain = substr(strrchr($acc['from_email'], '@') ?: '@app5.local', 1);
            $raw = self::mime($acc, $m, bin2hex(random_bytes(12)) . '@' . $domain);
            $rcpt = array_values(array_unique(array_merge([$m['to_email']], self::emails($m['cc'] ?? ''), self::emails($m['bcc'] ?? ''))));
            return [true, (new Smtp($acc))->send($acc['from_email'], $rcpt, $raw)];
        } catch (\Throwable $e) {
            return [false, mb_substr($e->getMessage(), 0, 480)];
        }
    }

    /** Gui thu: kiem tra tai khoan (khong qua hang doi). @return array{0:bool,1:string} */
    public static function testAccount(array $acc, ?string $to = null): array
    {
        try {
            if ($acc['driver'] === 'smtp') {
                $acc['password'] = $acc['password'] ?? Secret::decrypt($acc['password_enc']);
                $r = (new Smtp($acc))->test();
            } else {
                $r = 'OK (driver log)';
            }
            if ($to && self::validEmail($to)) {
                [$ok, $resp] = self::deliver(['to_email' => $to, 'to_name' => null, 'subject' => 'App5 SMTP test', 'body_text' => 'This is a test email from app5.', 'body_html' => null], $acc);
                return [$ok, $ok ? "$r; test mail: $resp" : $resp];
            }
            return [true, $r];
        } catch (\Throwable $e) {
            return [false, mb_substr($e->getMessage(), 0, 480)];
        }
    }

    /** Xu ly hang doi. @return array{sent:int,failed:int,retry:int} */
    public static function process(int $limit = 20, ?int $batchId = null, ?int $onlyId = null): array
    {
        $res = ['sent' => 0, 'failed' => 0, 'retry' => 0];
        Repo::exec("UPDATE sys_email_messages SET status = 'queued' WHERE status = 'sending' AND updated_at < ?", [date('Y-m-d H:i:s', time() - 600)]); // ket sau 10 phut
        $where = "status = 'queued' AND deleted_at IS NULL AND (next_attempt_at IS NULL OR next_attempt_at <= ?)";
        $bind = [Repo::now()];
        if ($batchId) {
            $where .= ' AND batch_id = ?';
            $bind[] = $batchId;
        }
        if ($onlyId) {
            $where .= ' AND id = ?';
            $bind[] = $onlyId;
        }
        $rows = Repo::all("SELECT * FROM sys_email_messages WHERE $where ORDER BY id LIMIT " . (int) $limit, $bind);
        $accs = [];
        $sentToday = [];
        foreach ($rows as $m) {
            $aid = (int) ($m['account_id'] ?: 0);
            $accs[$aid] ??= self::account($aid ?: null);
            $acc = $accs[$aid];
            // nhan quyen gui (tranh 2 tien trinh cung gui)
            $db = Repo::db();
            $db->execute("UPDATE sys_email_messages SET status = 'sending', attempts = attempts + 1, updated_at = ? WHERE id = ? AND status = 'queued'", [Repo::now(), $m['id']]);
            if ((int) $db->affectedRows() !== 1) {
                continue;
            }
            $no = (int) $m['attempts'] + 1;
            if ($acc && (int) $acc['daily_limit'] > 0) {
                $sentToday[$acc['id']] ??= (int) Repo::val("SELECT COUNT(*) FROM sys_email_messages WHERE account_id = ? AND status = 'sent' AND sent_at >= ?", [$acc['id'], date('Y-m-d 00:00:00')]);
                if ($sentToday[$acc['id']] >= (int) $acc['daily_limit']) { // het han muc ngay: de sang mai, khong tinh la lan thu
                    Repo::exec("UPDATE sys_email_messages SET status = 'queued', attempts = attempts - 1, next_attempt_at = ?, last_error = ? WHERE id = ?", [date('Y-m-d 00:05:00', strtotime('+1 day')), 'Daily limit reached', $m['id']]);
                    continue;
                }
            }
            [$ok, $resp] = self::deliver($m, $acc);
            Repo::exec('INSERT INTO sys_email_attempts (message_id, attempt_no, account_id, ok, response, created_at) VALUES (?,?,?,?,?,?)', [$m['id'], $no, $acc['id'] ?? null, $ok ? 1 : 0, $resp, Repo::now()]);
            if ($ok) {
                Repo::exec("UPDATE sys_email_messages SET status = 'sent', sent_at = ?, account_id = ?, last_error = NULL, updated_at = ? WHERE id = ?", [Repo::now(), $acc['id'] ?? null, Repo::now(), $m['id']]);
                $res['sent']++;
                if ($acc) {
                    $sentToday[$acc['id']] = ($sentToday[$acc['id']] ?? 0) + 1;
                }
            } elseif ($no >= (int) $m['max_attempts']) {
                Repo::exec("UPDATE sys_email_messages SET status = 'failed', last_error = ?, updated_at = ? WHERE id = ?", [$resp, Repo::now(), $m['id']]);
                $res['failed']++;
            } else {
                Repo::exec("UPDATE sys_email_messages SET status = 'queued', last_error = ?, next_attempt_at = ?, updated_at = ? WHERE id = ?", [$resp, date('Y-m-d H:i:s', time() + 300 * (2 ** ($no - 1))), Repo::now(), $m['id']]);
                $res['retry']++;
            }
        }
        // cap nhat trang thai dot gui
        Repo::exec("UPDATE sys_email_batches b SET status = 'completed' WHERE b.status = 'queued' AND NOT EXISTS (SELECT 1 FROM sys_email_messages m WHERE m.batch_id = b.id AND m.status IN ('queued','sending'))");
        return $res;
    }
}
