<?php
declare(strict_types=1);

namespace App\Core\Io;

use App\Core\Numbering;
use App\Core\Repo;

/** sys_sequence - Quy tac danh so chung tu. Khong the sua loai chung tu khi da cap so (giong man hinh nhap tay). */
final class RulesEntity extends IoEntity
{
    public function key(): string { return 'sys_sequence.rules'; }
    public function labelKey(): string { return 'menu.numbering_rules'; }
    public function permBase(): string { return 'sys_sequence.rules'; }
    public function naturalKey(): string { return 'code'; }

    public function columns(): array
    {
        return [
            'code' => ['label' => 'field.code', 'type' => 'text', 'required' => true, 'max' => 50, 'sample' => 'PO-ABC'],
            'name' => ['label' => 'field.name', 'type' => 'text', 'required' => true, 'max' => 200, 'sample' => 'Đơn mua hàng'],
            'doc_type' => ['label' => 'field.doc_type', 'type' => 'text', 'required' => true, 'max' => 60, 'sample' => 'bsn001.purchase_orders'],
            'node_code' => ['label' => 'io.col.node_code', 'type' => 'text', 'max' => 50, 'sample' => 'ABC'],
            'prefix' => ['label' => 'nr.prefix', 'type' => 'text', 'max' => 40, 'sample' => 'PO'],
            'suffix' => ['label' => 'nr.suffix', 'type' => 'text', 'max' => 40],
            'date_format' => ['label' => 'nr.date_format', 'type' => 'text', 'max' => 20, 'sample' => 'YYYYMM'],
            'separator_char' => ['label' => 'nr.separator', 'type' => 'text', 'max' => 3, 'sample' => '-'],
            'seq_length' => ['label' => 'nr.seq_length', 'type' => 'number', 'sample' => '5'],
            'start_no' => ['label' => 'nr.start_no', 'type' => 'number', 'sample' => '1'],
            'step_no' => ['label' => 'nr.step_no', 'type' => 'number', 'sample' => '1'],
            'reset_period' => ['label' => 'nr.reset_period', 'type' => 'enum', 'enum' => ['none' => 'nr.reset.none', 'year' => 'nr.reset.year', 'month' => 'nr.reset.month', 'day' => 'nr.reset.day'], 'sample' => 'month'],
            'status' => ['label' => 'field.status', 'type' => 'enum', 'enum' => ['active' => 'status.active', 'inactive' => 'status.inactive'], 'sample' => 'active'],
        ];
    }

    public function load(array $filters, int $limit): array
    {
        [$sw, $sb] = di('acl')->scopeSql('sys_sequence.rules.view', 't.node_id');
        return Repo::all('SELECT t.code, t.name, t.doc_type, n.code AS node_code, t.prefix, t.suffix, t.date_format, t.separator_char, t.seq_length, t.start_no, t.step_no, t.reset_period, t.status
                            FROM sys_sequence_rules t LEFT JOIN sys_org_nodes n ON n.id = t.node_id WHERE t.deleted_at IS NULL AND ' . $sw . ' ORDER BY t.code LIMIT ' . (int) $limit, $sb);
    }

    public function find(string $key): ?array
    {
        $r = Repo::one('SELECT * FROM sys_sequence_rules WHERE code = ?', [$key]);
        if ($r) {
            $r['_deleted'] = $r['deleted_at'] !== null;
        }
        return $r;
    }

    public function check(array $row, ?array $existing, string $action, array &$ctx): ?string
    {
        $perm = $action === 'insert' ? 'sys_sequence.rules.add' : 'sys_sequence.rules.edit';
        $acl = di('acl');
        $nodeCode = array_key_exists('node_code', $row) ? strtoupper((string) $row['node_code']) : null;
        $nid = null;
        if ($nodeCode !== null && $nodeCode !== '') {
            $nid = (int) Repo::val('SELECT id FROM sys_org_nodes WHERE code = ? AND deleted_at IS NULL', [$nodeCode]);
            if (!$nid) {
                return t('io.err.node_not_found', ['code' => $nodeCode]);
            }
        } elseif ($nodeCode === null && $existing) {
            $nid = $existing['node_id'] ? (int) $existing['node_id'] : null;
        }
        if ($nid === null ? $acl->scope($perm) !== null : !$acl->canNode($perm, $nid)) {
            return t('msg.forbidden');
        }
        if ($existing) {
            $curNode = $existing['node_id'] ? (int) $existing['node_id'] : null;
            if ($curNode === null ? $acl->scope('sys_sequence.rules.edit') !== null : !$acl->canNode('sys_sequence.rules.edit', $curNode)) {
                return t('msg.forbidden');
            }
            if (Repo::val('SELECT COUNT(*) FROM sys_sequence_issued WHERE rule_id = ?', [$existing['id']])
                && ((isset($row['reset_period']) && $row['reset_period'] !== '' && $row['reset_period'] !== $existing['reset_period'])
                    || (isset($row['start_no']) && $row['start_no'] !== '' && (int) $row['start_no'] !== (int) $existing['start_no'])
                    || (isset($row['step_no']) && $row['step_no'] !== '' && (int) $row['step_no'] !== (int) $existing['step_no']))) {
                return t('nr.err.locked_after_issue');
            }
        }
        $merged = ($existing ?? ['reset_period' => 'none', 'seq_length' => 5, 'step_no' => 1, 'start_no' => 1, 'date_format' => '', 'prefix' => '', 'suffix' => '', 'separator_char' => '']);
        foreach ($row as $k => $v) {
            if ($v !== '' && $v !== null) {
                $merged[$k] = $v;
            }
        }
        return Numbering::validate($merged);
    }

    private function data(array $row): array
    {
        $d = [];
        foreach (['name', 'doc_type', 'prefix', 'suffix', 'date_format', 'separator_char', 'reset_period', 'status'] as $k) {
            if (array_key_exists($k, $row) && ($row[$k] !== '' || in_array($k, ['prefix', 'suffix', 'date_format', 'separator_char'], true))) {
                $d[$k] = $row[$k];
            }
        }
        foreach (['seq_length', 'start_no', 'step_no'] as $k) {
            if (isset($row[$k]) && $row[$k] !== '') {
                $d[$k] = (int) $row[$k];
            }
        }
        if (array_key_exists('node_code', $row)) {
            $d['node_id'] = $row['node_code'] !== '' ? (int) Repo::val('SELECT id FROM sys_org_nodes WHERE code = ? AND deleted_at IS NULL', [strtoupper((string) $row['node_code'])]) : null;
        }
        return $d;
    }

    public function insert(array $row): int
    {
        return Repo::insert('sys_sequence_rules', ['code' => $row['code']] + $this->data($row));
    }

    public function update(array $existing, array $row): void
    {
        $d = $this->data($row);
        if ($d) {
            Repo::update('sys_sequence_rules', (int) $existing['id'], $d);
        }
    }
}
