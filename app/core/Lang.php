<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Di\Di;

/**
 * Dich thuat: tu khoa o sys_lang_keys, noi dung o sys_lang_translations.
 * Thu tu chon ngon ngu: ngon ngu rieng cua user > ngon ngu da chon trong phien > mac dinh he thong.
 * Co cache file (storage/cache) - tu xoa khi sua tu dien.
 */
final class Lang
{
    private ?array $languages = null;
    private ?array $current = null;
    private array $messages = [];

    /** @return array<int,array> cac ngon ngu dang hoat dong, id => row */
    public function languages(): array
    {
        if ($this->languages === null) {
            $this->languages = [];
            try {
                foreach (Repo::all("SELECT * FROM sys_lang_languages WHERE deleted_at IS NULL AND status = 'active' ORDER BY sort_order, id") as $r) {
                    $this->languages[(int) $r['id']] = $r;
                }
            } catch (\Throwable $e) {
            }
        }
        return $this->languages;
    }

    public function defaultLanguage(): ?array
    {
        foreach ($this->languages() as $l) {
            if ((int) $l['is_default']) {
                return $l;
            }
        }
        return $this->languages() ? reset($this->languages) : null;
    }

    public function current(): array
    {
        if ($this->current !== null) {
            return $this->current;
        }
        $langs = $this->languages();
        $pick = null;
        $user = Di::getDefault()->getShared('auth')->user();
        if ($user && $user['language_id'] && isset($langs[(int) $user['language_id']])) {
            $pick = $langs[(int) $user['language_id']];
        }
        if (!$pick) {
            $code = Di::getDefault()->getShared('session')->get('lang');
            foreach ($langs as $l) {
                if ($l['code'] === $code) {
                    $pick = $l;
                }
            }
        }
        $pick ??= $this->defaultLanguage();
        return $this->current = $pick ?? [
            'code' => 'en', 'locale' => 'en_US', 'date_format' => 'Y-m-d', 'datetime_format' => 'Y-m-d H:i',
            'decimal_sep' => '.', 'thousand_sep' => ',', 'currency_symbol' => '$', 'currency_position' => 'before', 'currency_decimals' => 2,
        ];
    }

    public function code(): string
    {
        return (string) $this->current()['code'];
    }

    public function get(string $key, array $params = []): string
    {
        $text = $this->messages($this->code())[$key] ?? null;
        if ($text === null) {
            $def = $this->defaultLanguage();
            if ($def && $def['code'] !== $this->code()) {
                $text = $this->messages($def['code'])[$key] ?? null;
            }
        }
        $text ??= $key;
        foreach ($params as $k => $v) {
            $text = str_replace('{' . $k . '}', (string) $v, $text);
        }
        return $text;
    }

    /** Ban dich cua khoa theo mot ngon ngu bat ky (khong thay doi ngon ngu hien tai). */
    public function getIn(string $code, string $key): ?string
    {
        return $this->messages($code)[$key] ?? null;
    }

    private function messages(string $code): array
    {
        if (isset($this->messages[$code])) {
            return $this->messages[$code];
        }
        $file = BASE_PATH . '/storage/cache/lang_' . preg_replace('/[^A-Za-z0-9_-]/', '', $code) . '.php';
        $msgs = [];
        try {
            // dau van tay cua du lieu dich: doi (them/sua/xoa ke ca import SQL truc tiep) thi cache tu lam moi
            $fp = implode('|', (array) Repo::one(
                'SELECT COUNT(*) AS n, COALESCE(MAX(t.id), 0) AS mt, COALESCE(MAX(COALESCE(t.updated_at, t.created_at)), 0) AS ut, COALESCE(MAX(COALESCE(k.updated_at, k.created_at)), 0) AS uk
                   FROM sys_lang_translations t JOIN sys_lang_keys k ON k.id = t.key_id AND k.deleted_at IS NULL
                   JOIN sys_lang_languages l ON l.id = t.language_id WHERE l.code = ? AND t.deleted_at IS NULL', [$code]));
            if (is_file($file)) {
                $c = @include $file;
                if (is_array($c) && ($c['fp'] ?? null) === $fp) {
                    return $this->messages[$code] = (array) $c['m'];
                }
            }
            $rows = Repo::all(
                'SELECT k.key_code, t.content FROM sys_lang_translations t
                   JOIN sys_lang_keys k ON k.id = t.key_id AND k.deleted_at IS NULL
                   JOIN sys_lang_languages l ON l.id = t.language_id
                  WHERE l.code = ? AND t.deleted_at IS NULL', [$code]);
            foreach ($rows as $r) {
                $msgs[$r['key_code']] = $r['content'];
            }
            @file_put_contents($file, '<?php return ' . var_export(['fp' => $fp, 'm' => $msgs], true) . ';', LOCK_EX);
        } catch (\Throwable $e) {
        }
        return $this->messages[$code] = $msgs;
    }

    /** Xoa cache sau khi sua tu khoa / ngon ngu. */
    public static function flush(): void
    {
        foreach (glob(BASE_PATH . '/storage/cache/lang_*.php') ?: [] as $f) {
            @unlink($f);
        }
    }

    /** Doi ngon ngu: luu vao phien, va vao ho so neu da dang nhap. */
    public function switchTo(string $code): bool
    {
        foreach ($this->languages() as $l) {
            if ($l['code'] === $code) {
                Di::getDefault()->getShared('session')->set('lang', $code);
                $uid = Di::getDefault()->getShared('auth')->id();
                if ($uid) {
                    Repo::exec('UPDATE sys_user_users SET language_id = ? WHERE id = ?', [$l['id'], $uid]);
                }
                return true;
            }
        }
        return false;
    }
}
