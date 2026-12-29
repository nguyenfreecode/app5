<?php
declare(strict_types=1);

namespace App\Modules\Sys_sequence\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Numbering;
use App\Core\Repo;

/** Quy tac danh so: tien to/hau to, ngay thang nam, do dai so thu tu, pham vi cong ty/don vi, chu ky reset; xem truoc ma + bo dem. */
class RulesController extends CrudController
{
    protected string $table = 'sys_sequence_rules';
    protected string $permFunc = 'rules';
    protected string $titleKey = 'menu.numbering_rules';
    protected array $searchCols = ['t.code', 't.name', 't.doc_type', 't.prefix'];
    protected string $orderBy = 't.doc_type, t.code';
    protected array $actionPerm = ['counters' => 'view', 'set-next' => 'edit', 'preview' => 'view'];

    protected function scopeWhere(): array
    {
        return di('acl')->scopeSql($this->permCode($this->dispatcher->getActionName()), 't.node_id');
    }

    protected function selectSql(): string
    {
        return 't.*, n.code AS node_code, (SELECT COUNT(*) FROM sys_sequence_issued i WHERE i.rule_id = t.id) AS issued_count';
    }

    protected function fromSql(): string
    {
        return '`sys_sequence_rules` t LEFT JOIN sys_org_nodes n ON n.id = t.node_id';
    }

    protected function fields(): array
    {
        $editing = $this->request->getPost('id') || ($this->dispatcher->getParams()[0] ?? null);
        [$sw, $sb] = di('acl')->scopeSql('sys_sequence.rules.' . ($editing ? 'edit' : 'add'), 'n.id');
        $nodes = [];
        foreach (Repo::all("SELECT n.id, n.code, n.name, n.level FROM sys_org_nodes n WHERE n.deleted_at IS NULL AND $sw ORDER BY n.path", $sb) as $n) {
            $nodes[$n['id']] = str_repeat('— ', max(0, (int) $n['level'] - 1)) . $n['code'] . ' · ' . $n['name'];
        }
        return [
            ['name' => 'code', 'label' => 'field.code', 'required' => true, 'unique' => true],
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'doc_type', 'label' => 'field.doc_type', 'required' => true, 'help' => 'help.nr_doc_type'],
            ['name' => 'node_id', 'label' => 'field.scope_node', 'type' => 'select', 'options' => $nodes, 'help' => 'help.nr_scope'],
            ['name' => 'prefix', 'label' => 'nr.prefix', 'help' => 'help.nr_affix'],
            ['name' => 'date_format', 'label' => 'nr.date_format', 'help' => 'help.nr_date_format'],
            ['name' => 'separator_char', 'label' => 'nr.separator', 'help' => 'help.nr_separator'],
            ['name' => 'seq_length', 'label' => 'nr.seq_length', 'type' => 'number', 'default' => 5, 'required' => true],
            ['name' => 'suffix', 'label' => 'nr.suffix'],
            ['name' => 'start_no', 'label' => 'nr.start_no', 'type' => 'number', 'default' => 1, 'required' => true],
            ['name' => 'step_no', 'label' => 'nr.step_no', 'type' => 'number', 'default' => 1, 'required' => true],
            ['name' => 'reset_period', 'label' => 'nr.reset_period', 'type' => 'select', 'required' => true, 'default' => 'none', 'help' => 'help.nr_reset',
                'options' => ['none' => t('nr.reset.none'), 'year' => t('nr.reset.year'), 'month' => t('nr.reset.month'), 'day' => t('nr.reset.day')]],
            ['name' => 'description', 'label' => 'field.description', 'type' => 'textarea', 'nullable' => true],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'select', 'required' => true, 'options' => ['active' => t('status.active'), 'inactive' => t('status.inactive')], 'default' => 'active'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'code', 'label' => 'field.code'],
            ['name' => 'name', 'label' => 'field.name'],
            ['name' => 'doc_type', 'label' => 'field.doc_type'],
            ['type' => 'html', 'label' => 'field.scope_node', 'fn' => fn(array $r) => $r['node_code'] ? e($r['node_code']) : '<span class="badge text-bg-light">' . e(t('common.all_system')) . '</span>'],
            ['type' => 'html', 'label' => 'nr.sample', 'fn' => fn(array $r) => '<code>' . e(Numbering::preview($r, $r['node_id'] ? (int) $r['node_id'] : null)) . '</code>'],
            ['type' => 'html', 'label' => 'nr.issued_count', 'fn' => fn(array $r) => (int) $r['issued_count']],
            ['name' => 'status', 'label' => 'field.status', 'type' => 'status'],
        ];
    }

    protected function rowActions(array $r): string
    {
        return '<a class="btn btn-sm btn-outline-info" href="' . e(url('sys_sequence/rules/counters/' . $r['id'])) . '" title="' . e(t('nr.counters')) . '"><i class="bi bi-speedometer"></i></a> ';
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        foreach (['code' => 50, 'doc_type' => 60] as $k => $max) {
            if (!preg_match('/^[A-Za-z0-9_.\-]{1,' . $max . '}$/', (string) ($data[$k] ?? ''))) {
                return t('msg.invalid_value') . " ($k)";
            }
        }
        $data['date_format'] = strtoupper(trim((string) $data['date_format']));
        foreach (['seq_length', 'start_no', 'step_no'] as $k) {
            if ((float) $data[$k] != (int) $data[$k] || (int) $data[$k] < 0) {
                return t('msg.invalid_number') . " ($k)";
            }
            $data[$k] = (int) $data[$k];
        }
        if ($err = Numbering::validate($data)) {
            return $err;
        }
        // doi cach ghep ma sau khi da cap so van duoc, nhung khong cho doi start_no/reset de tranh trung so cu
        if ($old && Repo::val('SELECT COUNT(*) FROM sys_sequence_issued WHERE rule_id = ?', [$old['id']])
            && ($data['reset_period'] !== $old['reset_period'] || (int) $data['start_no'] !== (int) $old['start_no'] || (int) $data['step_no'] !== (int) $old['step_no'])) {
            return t('nr.err.locked_after_issue');
        }
        $acl = di('acl');
        $perm = 'sys_sequence.rules.' . ($old ? 'edit' : 'add');
        $nid = !empty($data['node_id']) ? (int) $data['node_id'] : null;
        return ($nid === null ? $acl->scope($perm) !== null : !$acl->canNode($perm, $nid)) ? t('msg.forbidden') : null;
    }

    // ------------------------------------------------------------------ bo dem
    public function countersAction($id = null)
    {
        $r = $this->findScoped((int) $id);
        if (!$r || $r['deleted_at'] !== null) {
            return $this->notFound();
        }
        $counters = Repo::all('SELECT c.*, (SELECT COUNT(*) FROM sys_sequence_issued i WHERE i.rule_id = c.rule_id AND i.period_key = c.period_key) AS issued FROM sys_sequence_counters c WHERE c.rule_id = ? ORDER BY c.period_key DESC', [$r['id']]);
        $this->render('sys_sequence/rules/counters', ['title' => t('nr.counters') . ': ' . $r['name'], 'r' => $r, 'counters' => $counters, 'canEdit' => can('sys_sequence.rules.edit')]);
    }

    public function setNextAction()
    {
        $r = $this->request->isPost() ? $this->findScoped($this->request->getPost('rule_id', 'int')) : null;
        if (!$r || $r['deleted_at'] !== null) {
            return $this->notFound();
        }
        $period = (string) $this->request->getPost('period_key', 'string', '');
        $next = (string) $this->request->getPost('next_no');
        if (!preg_match('/^\d{0,8}$/', $period) || !ctype_digit($next)) {
            $this->flash('danger', t('msg.invalid_value'));
        } else {
            Logger::operation('update', 'numbering set next no rule#' . $r['id'] . " period '$period' = $next");
            $err = Numbering::setNext((int) $r['id'], $period, (int) $next);
            $this->flash($err ? 'danger' : 'success', $err ?: t('msg.saved'));
        }
        return $this->redirect('sys_sequence/rules/counters/' . $r['id']);
    }

    protected function canDelete(array $row): ?string
    {
        return null;
    }
}
