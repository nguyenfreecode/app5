<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Danh so chung tu (sys_sequence). Module nghiep vu goi:
 *   $code = Numbering::next('bsn001.orders', $nodeId);            // vd "PO-ABC-202612-00001"
 *   $code = Numbering::next('bsn001.orders', $nodeId, ['doc_id' => $id, 'date' => '2026-12-16']);
 * Goi trong cung giao dich voi viec tao chung tu: neu giao dich bi huy, so cung duoc tra lai (khong thung so).
 * Ma duy nhat theo tung quy tac (UNIQUE rule_id + code); bo dem tang nguyen tu bang INSERT ... ON DUPLICATE KEY UPDATE.
 */
final class Numbering
{
    /** Quy tac phu hop nhat: dang hoat dong, cung doc_type, pham vi bao trum node cua chung tu; node sau nhat thang, toan he thong thap nhat. */
    public static function resolve(string $docType, ?int $nodeId): ?array
    {
        $path = $nodeId ? (string) Repo::val('SELECT path FROM sys_org_nodes WHERE id = ? AND deleted_at IS NULL', [$nodeId]) : '';
        return Repo::one(
            "SELECT r.* FROM sys_sequence_rules r LEFT JOIN sys_org_nodes n ON n.id = r.node_id
              WHERE r.doc_type = ? AND r.status = 'active' AND r.deleted_at IS NULL
                AND (r.node_id IS NULL OR (n.deleted_at IS NULL AND ? <> '' AND ? LIKE CONCAT(n.path, '%')))
              ORDER BY (r.node_id IS NULL), n.level DESC, r.id LIMIT 1", [$docType, $path, $path]);
    }

    public static function periodKey(array $rule, string $date): string
    {
        $ts = strtotime($date) ?: time();
        return match ($rule['reset_period']) {'year' => date('Y', $ts), 'month' => date('Ym', $ts), 'day' => date('Ymd', $ts), default => ''};
    }

    /** Ghep ma tu quy tac. */
    public static function format(array $rule, int $seq, string $date, ?string $nodeCode = null): string
    {
        $ts = strtotime($date) ?: time();
        $d = strtr((string) $rule['date_format'], ['YYYY' => date('Y', $ts), 'YY' => date('y', $ts), 'MM' => date('m', $ts), 'DD' => date('d', $ts)]);
        $rep = fn(string $s) => str_replace('{NODE}', (string) $nodeCode, $s);
        $parts = [$rep((string) $rule['prefix']), $d, str_pad((string) $seq, (int) $rule['seq_length'], '0', STR_PAD_LEFT), $rep((string) $rule['suffix'])];
        return implode((string) $rule['separator_char'], array_filter($parts, fn($p) => $p !== ''));
    }

    /** Xem truoc (khong tang so). */
    public static function preview(array $rule, ?int $nodeId = null, ?string $date = null, ?int $seq = null): string
    {
        $code = $nodeId ? Repo::val('SELECT code FROM sys_org_nodes WHERE id = ?', [$nodeId]) : null;
        return self::format($rule, $seq ?? (int) $rule['start_no'], $date ?? date('Y-m-d'), $code ?: null);
    }

    /**
     * Cap so tiep theo theo quy tac phu hop. Nem RuntimeException neu khong co quy tac.
     * @param array{doc_id?:?int,date?:string,note?:?string,rule_id?:int,user_id?:?int} $opt
     */
    public static function next(string $docType, ?int $nodeId = null, array $opt = []): string
    {
        $rule = !empty($opt['rule_id']) ? Repo::find('sys_sequence_rules', (int) $opt['rule_id']) : self::resolve($docType, $nodeId);
        if (!$rule || $rule['status'] !== 'active') {
            throw new \RuntimeException(t('nr.err.no_rule', ['doc' => $docType]));
        }
        return self::issue($rule, $nodeId, $opt + ['doc_type' => $docType]);
    }

    public static function issue(array $rule, ?int $nodeId, array $opt = []): string
    {
        return Repo::tx(function () use ($rule, $nodeId, $opt): string {
            $date = (string) ($opt['date'] ?? date('Y-m-d'));
            $period = self::periodKey($rule, $date);
            $now = Repo::now();
            // tang nguyen tu: dong dem bi khoa den het giao dich -> hai nguoi dung dong thoi khong the nhan cung so
            Repo::exec('INSERT INTO sys_sequence_counters (rule_id, period_key, last_no, updated_at) VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE last_no = last_no + ?, updated_at = ?',
                [$rule['id'], $period, (int) $rule['start_no'], $now, (int) $rule['step_no'], $now]);
            $seq = (int) Repo::val('SELECT last_no FROM sys_sequence_counters WHERE rule_id = ? AND period_key = ?', [$rule['id'], $period]);
            $nodeCode = $nodeId ? Repo::val('SELECT code FROM sys_org_nodes WHERE id = ?', [$nodeId]) : null;
            $code = self::format($rule, $seq, $date, $nodeCode ?: null);
            try {
                Repo::insert('sys_sequence_issued', [
                    'rule_id' => $rule['id'], 'code' => $code, 'seq_no' => $seq, 'period_key' => $period, 'node_id' => $nodeId,
                    'doc_type' => $opt['doc_type'] ?? $rule['doc_type'], 'doc_id' => $opt['doc_id'] ?? null,
                    'note' => isset($opt['note']) ? mb_substr((string) $opt['note'], 0, 250) : null,
                    'issued_by' => $opt['user_id'] ?? Repo::uid(), 'issued_at' => $now,
                ], false, false);
            } catch (\PDOException $e) {
                if ($e->getCode() === '23000') {
                    throw new \RuntimeException(t('nr.err.duplicate', ['code' => $code]));
                }
                throw $e;
            }
            return $code;
        });
    }

    /** Kiem tra quy tac hop le; tra ve thong bao loi hoac null. */
    public static function validate(array $d): ?string
    {
        $df = (string) ($d['date_format'] ?? '');
        if ($df !== '' && !preg_match('/^(?:YYYY|YY|MM|DD|[\-\/.])+$/', $df)) {
            return t('nr.err.date_format');
        }
        $hasY = (bool) preg_match('/YY/', $df);
        $hasM = str_contains($df, 'MM');
        $hasD = str_contains($df, 'DD');
        // chu ky reset min hon phan ngay thang trong ma se sinh ma trung -> bat buoc ma co du thanh phan
        $need = ['none' => true, 'year' => $hasY, 'month' => $hasY && $hasM, 'day' => $hasY && $hasM && $hasD][$d['reset_period'] ?? 'none'] ?? false;
        if (!$need) {
            return t('nr.err.reset_vs_date');
        }
        if ((int) $d['seq_length'] < 1 || (int) $d['seq_length'] > 15) {
            return t('nr.err.seq_length');
        }
        if ((int) $d['step_no'] < 1) {
            return t('nr.err.step');
        }
        foreach (['prefix', 'suffix'] as $k) {
            if (!preg_match('/^[A-Za-z0-9_\-\/.]*$/', str_replace('{NODE}', '', (string) ($d[$k] ?? '')))) {
                return t('nr.err.affix');
            }
        }
        if (!preg_match('/^[\-\/._]{0,3}$/', (string) ($d['separator_char'] ?? ''))) {
            return t('nr.err.separator');
        }
        return null;
    }

    /** Dat so se cap tiep theo cho mot ky (khong duoc thap hon so da cap). */
    public static function setNext(int $ruleId, string $period, int $next): ?string
    {
        $rule = Repo::find('sys_sequence_rules', $ruleId);
        if (!$rule) {
            return t('msg.not_found');
        }
        $max = (int) Repo::val('SELECT COALESCE(MAX(seq_no), 0) FROM sys_sequence_issued WHERE rule_id = ? AND period_key = ?', [$ruleId, $period]);
        if ($next <= $max || $next < (int) $rule['start_no']) {
            return t('nr.err.next_too_low', ['min' => (string) max($max + 1, (int) $rule['start_no'])]);
        }
        if ($next - (int) $rule['step_no'] < 0) {
            return t('nr.err.next_too_low', ['min' => (string) max($max + 1, (int) $rule['start_no'], (int) $rule['step_no'])]);
        }
        Repo::tx(function () use ($ruleId, $period, $next, $rule) {
            Repo::exec('INSERT INTO sys_sequence_counters (rule_id, period_key, last_no, updated_at) VALUES (?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE last_no = VALUES(last_no), updated_at = VALUES(updated_at)',
                [$ruleId, $period, $next - (int) $rule['step_no'], Repo::now()]);
        });
        return null;
    }
}
