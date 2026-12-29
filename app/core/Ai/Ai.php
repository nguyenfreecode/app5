<?php
declare(strict_types=1);

namespace App\Core\Ai;

use App\Core\Repo;
use App\Core\Report\Report;

/** Dich vu AI trung tam (com_ai): mo hinh, quyen, han muc, ghi nhan su dung/chi phi, goi mo hinh. */
final class Ai
{
    private static array $set = [];

    public static function setting(string $k, string $d = ''): string
    {
        if (!array_key_exists($k, self::$set)) {
            try {
                $v = Repo::val('SELECT setting_value FROM com_ai_settings WHERE setting_key = ?', [$k]);
            } catch (\Throwable $e) {
                $v = null;
            }
            self::$set[$k] = $v === null || $v === false ? null : (string) $v;
        }
        return self::$set[$k] ?? $d;
    }

    public static function saveSetting(string $k, string $v): void
    {
        Repo::exec('INSERT INTO com_ai_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        self::$set[$k] = $v;
    }

    public static function enabled(): bool
    {
        return self::setting('enabled', '1') === '1';
    }

    /** Thong bao loi than thien tu AiException (khoa dich + chi tiet). */
    public static function errText(\Throwable $e): string
    {
        if (preg_match('/^(ai\.err\.[a-z_]+)(?:: (.*))?$/s', $e->getMessage(), $m)) {
            return t($m[1]) . (isset($m[2]) && $m[2] !== '' ? ' (' . $m[2] . ')' : '');
        }
        return $e instanceof AiException ? $e->getMessage() : t('ai.err.connect');
    }

    public static function estimate(string $s): int
    {
        return (int) ceil(mb_strlen($s) / 4);
    }

    /* ---------------- mo hinh ---------------- */

    public static function model(int $id): ?array
    {
        $m = Repo::find('com_ai_models', $id);
        return $m ?: null;
    }

    /** Mo hinh nguoi dung duoc dung: dang bat, chua xoa; neu mo hinh co gioi han vai tro thi phai thuoc vai tro do. */
    public static function modelsFor(int $uid): array
    {
        $rows = Repo::all('SELECT * FROM com_ai_models WHERE deleted_at IS NULL AND enabled = 1 ORDER BY is_default DESC, provider <> \'builtin\', name');
        if (di('acl')->isSuper()) {
            return $rows;
        }
        $mine = Report::userRoleIds($uid);
        $out = [];
        foreach ($rows as $m) {
            $roles = array_map('intval', array_column(Repo::all('SELECT role_id FROM com_ai_model_roles WHERE model_id = ?', [$m['id']]), 'role_id'));
            if (!$roles || array_intersect($roles, $mine)) {
                $out[] = $m;
            }
        }
        return $out;
    }

    public static function pickModel(int $uid, int $id): ?array
    {
        $list = self::modelsFor($uid);
        foreach ($list as $m) {
            if ((int) $m['id'] === $id) {
                return $m;
            }
        }
        return $list[0] ?? null; // mac dinh (mo hinh dau tien: mac dinh hoac noi bo)
    }

    /* ---------------- han muc ---------------- */

    /** @return array{req:int,tok:int,cost:float} 0 = khong gioi han */
    public static function quota(int $uid): array
    {
        $roles = Report::userRoleIds($uid);
        $rows = [];
        if ($roles) {
            [$ph, $b] = Repo::in($roles);
            $rows = Repo::all("SELECT * FROM com_ai_quotas WHERE deleted_at IS NULL AND role_id IN ($ph)", $b);
        }
        if (!$rows) {
            $rows = Repo::all('SELECT * FROM com_ai_quotas WHERE deleted_at IS NULL AND role_id IS NULL');
        }
        if (!$rows) {
            return ['req' => 0, 'tok' => 0, 'cost' => 0.0];
        }
        $pick = function (string $f) use ($rows) {
            $v = array_map('floatval', array_column($rows, $f));
            return in_array(0.0, $v, true) ? 0.0 : max($v); // vai tro nao khong gioi han thi khong gioi han
        };
        return ['req' => (int) $pick('max_requests_day'), 'tok' => (int) $pick('max_tokens_month'), 'cost' => $pick('max_cost_month')];
    }

    /** @return array{req:int,tok:int,cost:float} da dung hom nay / thang nay */
    public static function used(int $uid): array
    {
        $day = (int) Repo::val("SELECT COUNT(*) FROM com_ai_usage WHERE user_id = ? AND status <> 'blocked' AND created_at >= ?", [$uid, date('Y-m-d 00:00:00')]);
        $r = Repo::one("SELECT COALESCE(SUM(tokens_in + tokens_out), 0) t, COALESCE(SUM(cost), 0) c FROM com_ai_usage WHERE user_id = ? AND status = 'ok' AND created_at >= ?", [$uid, date('Y-m-01 00:00:00')]);
        return ['req' => $day, 'tok' => (int) $r['t'], 'cost' => (float) $r['c']];
    }

    /** @return ?string khoa loi neu vuot han muc */
    public static function checkQuota(int $uid): ?string
    {
        if (di('acl')->isSuper()) {
            return null;
        }
        $q = self::quota($uid);
        $u = self::used($uid);
        if ($q['req'] > 0 && $u['req'] >= $q['req']) {
            return 'ai.err.quota_day';
        }
        if ($q['tok'] > 0 && $u['tok'] >= $q['tok']) {
            return 'ai.err.quota_tokens';
        }
        if ($q['cost'] > 0 && $u['cost'] >= $q['cost']) {
            return 'ai.err.quota_cost';
        }
        return null;
    }

    /* ---------------- ghi nhan ---------------- */

    public static function cost(array $m, int $in, int $out): float
    {
        return round($in * (float) $m['price_in'] / 1e6 + $out * (float) $m['price_out'] / 1e6, 6);
    }

    public static function log(int $uid, ?array $m, string $feature, string $status, int $in, int $out, float $cost, int $ms, ?string $prompt = null, ?string $err = null): void
    {
        $prev = null;
        if ($prompt !== null && self::setting('store_content', '0') === '1') {
            $prev = mb_substr(preg_replace('/\s+/', ' ', $prompt), 0, 300);
        }
        try {
            Repo::exec('INSERT INTO com_ai_usage (user_id, model_id, feature, status, tokens_in, tokens_out, cost, duration_ms, preview, error, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$uid, $m['id'] ?? null, $feature, $status, $in, $out, $cost, $ms, $prev, $err ? mb_substr($err, 0, 300) : null, date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
        }
    }

    /** Che email / so dien thoai truoc khi gui ra mo hinh ben ngoai. */
    public static function mask(string $s): string
    {
        if (self::setting('mask_pii', '1') !== '1') {
            return $s;
        }
        $s = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[email]', $s);
        return (string) preg_replace('/(?<!\d)(?:\+?\d[\d .\-]{7,}\d)(?!\d)/', '[phone]', $s);
    }

    /**
     * Goi mo hinh ngoai (khong dung cho 'builtin'). Kiem tra bat/tat, han muc; ghi su dung + chi phi.
     * @return array{text:string,in:int,out:int,cost:float,ms:int}
     */
    public static function call(int $uid, array $m, string $feature, array $messages, array $opt = []): array
    {
        if (!self::enabled()) {
            throw new AiException('ai.err.disabled');
        }
        if ($m['provider'] === 'builtin') {
            throw new AiException('ai.err.provider');
        }
        $prompt = '';
        foreach ($messages as $x) {
            $prompt .= $x['content'] . "\n";
        }
        if ($e = self::checkQuota($uid)) {
            self::log($uid, $m, $feature, 'blocked', 0, 0, 0, 0, null, $e);
            throw new AiException($e);
        }
        $t0 = microtime(true);
        try {
            $r = Client::send($m, $messages, $opt);
        } catch (\Throwable $e) {
            self::log($uid, $m, $feature, 'error', 0, 0, 0, (int) round((microtime(true) - $t0) * 1000), $prompt, $e->getMessage());
            throw $e instanceof AiException ? $e : new AiException('ai.err.connect');
        }
        $ms = (int) round((microtime(true) - $t0) * 1000);
        $in = $r['in'] ?: self::estimate($prompt);
        $out = $r['out'] ?: self::estimate($r['text']);
        $cost = self::cost($m, $in, $out);
        self::log($uid, $m, $feature, 'ok', $in, $out, $cost, $ms, $prompt);
        return ['text' => $r['text'], 'in' => $in, 'out' => $out, 'cost' => $cost, 'ms' => $ms];
    }

    /** Dich vu noi bo (khong ton token): van ghi lich su de thong ke. */
    public static function logBuiltin(int $uid, array $m, string $feature, int $ms, string $prompt, string $answer): void
    {
        self::log($uid, $m, $feature, 'ok', self::estimate($prompt), self::estimate($answer), 0.0, $ms, $prompt);
    }

    public static function purge(): void
    {
        Repo::exec('DELETE FROM com_ai_usage WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [max(1, (int) self::setting('history_days', '365'))]);
        Repo::exec('DELETE FROM com_ai_messages WHERE conversation_id IN (SELECT id FROM com_ai_conversations WHERE deleted_at IS NOT NULL AND deleted_at < DATE_SUB(NOW(), INTERVAL 30 DAY))');
    }
}
